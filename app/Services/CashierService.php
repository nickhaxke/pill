<?php

namespace App\Services;

use App\Models\AdmissionIntake;
use App\Models\CashierShift;
use App\Models\ClientCautionDeposit;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\PaymentRefund;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CashierService
{
    public function __construct(
        private readonly AuthorizationService $authz,
        private readonly CentreScopeService $scope,
        private readonly BillingService $billing,
        private readonly ResidentialIntakeService $intakes,
    ) {}

    /**
     * Convert monetary amount string/float cleanly to integer cents (avoids float drift).
     */
    private function toCents(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    public function activeShiftFor(User $user): ?CashierShift
    {
        return CashierShift::query()
            ->where('cashier_user_id', $user->id)
            ->where('status', 'open')
            ->latest('id')
            ->first();
    }

    /**
     * Open a single active Cashier Shift per cashier using row locking inside a transaction.
     */
    public function openShift(User $user, int $centreId, float $openingFloat, ?string $notes = null): CashierShift
    {
        abort_unless($this->authz->hasPermission($user, 'finance.billing'), 403);
        $resolvedCentreId = $this->scope->activeFormCentreId($user, $centreId);

        if ($this->toCents($openingFloat) < 0) {
            throw ValidationException::withMessages(['opening_cash' => 'Opening float cannot be negative.']);
        }

        return DB::transaction(function () use ($user, $resolvedCentreId, $openingFloat, $notes) {
            $existing = CashierShift::query()
                ->where('cashier_user_id', $user->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'shift' => "You already have an active open shift ({$existing->shift_no}). Close it before opening another.",
                ]);
            }

            $shift = CashierShift::create([
                'shift_no' => 'SHF-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'centre_id' => $resolvedCentreId,
                'cashier_user_id' => $user->id,
                'opened_at' => now(),
                'opening_cash' => $this->fromCents($this->toCents($openingFloat)),
                'opening_notes' => $notes,
                'cash_collected' => '0.00',
                'mobile_collected' => '0.00',
                'bank_collected' => '0.00',
                'cash_refunds' => '0.00',
                'counted_cash' => '0.00',
                'variance_amount' => '0.00',
                'status' => 'open',
            ]);

            AuditLogger::record('cashier.shift_opened', $shift, $resolvedCentreId, null, [
                'shift_no' => $shift->shift_no,
                'opening_cash' => $shift->opening_cash,
            ]);

            return $shift;
        });
    }

    /**
     * Collect an invoice payment strictly inside an active authorized Cashier Shift.
     * Enforces: finance.billing, active shift, centre match, amount <= balance, unique non-cash ref, auto-syncs intake clearance.
     */
    public function recordInvoicePayment(
        User $user,
        ClientInvoice $invoice,
        float $amount,
        string $paymentMethod,
        string $payerName,
        ?string $referenceNo = null,
        ?string $payerRelationship = null,
        ?string $notes = null,
    ): ClientPayment {
        abort_unless($this->authz->hasPermission($user, 'finance.billing'), 403);
        $this->scope->assertCanAccessCentre($user, (int) $invoice->centre_id);

        $amountCents = $this->toCents($amount);
        if ($amountCents <= 0) {
            throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
        }

        $refClean = $referenceNo !== null ? trim($referenceNo) : null;
        if ($paymentMethod !== 'cash' && ($refClean === null || $refClean === '')) {
            throw ValidationException::withMessages(['reference_no' => 'Transaction reference is mandatory for non-cash payments.']);
        }

        $payment = DB::transaction(function () use (
            $user,
            $invoice,
            $amountCents,
            $paymentMethod,
            $payerName,
            $refClean,
            $payerRelationship,
            $notes
        ) {
            $lockedShift = CashierShift::query()
                ->where('cashier_user_id', $user->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if (! $lockedShift) {
                throw ValidationException::withMessages([
                    'shift' => 'You must open an active Cashier Shift before recording payments.',
                ]);
            }

            if ($lockedShift->centre_id !== null && (int) $lockedShift->centre_id !== (int) $invoice->centre_id) {
                throw ValidationException::withMessages([
                    'shift' => 'Your active Cashier Shift belongs to a different centre than this invoice.',
                ]);
            }

            $lockedInvoice = ClientInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if (in_array($lockedInvoice->status, ['voided', 'waived', 'paid'], true)) {
                throw ValidationException::withMessages([
                    'invoice_id' => "Invoice {$lockedInvoice->invoice_no} is already {$lockedInvoice->status} and cannot accept payment.",
                ]);
            }

            $balanceCents = $this->toCents($lockedInvoice->balanceDue());
            if ($amountCents > $balanceCents) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment exceeds the outstanding invoice balance of '.number_format($balanceCents / 100, 2).'.',
                ]);
            }

            if ($refClean !== null && $refClean !== '') {
                $dupRef = ClientPayment::query()
                    ->where('payment_method', $paymentMethod)
                    ->where('reference_no', $refClean)
                    ->exists();
                if ($dupRef) {
                    throw ValidationException::withMessages([
                        'reference_no' => "Duplicate transaction reference '{$refClean}' already exists.",
                    ]);
                }
            }

            $amountStr = $this->fromCents($amountCents);

            // Prevent accidental double-click / replay duplicate payment submission within 60 seconds
            $recentDuplicate = ClientPayment::query()
                ->where('invoice_id', $lockedInvoice->id)
                ->where('payment_method', $paymentMethod)
                ->where('amount', $amountStr)
                ->where('payer_name', $payerName)
                ->where('received_by', $user->id)
                ->where('paid_at', '>=', now()->subSeconds(60))
                ->when($refClean !== null && $refClean !== '', fn ($q) => $q->where('reference_no', $refClean), fn ($q) => $q->whereNull('reference_no'))
                ->exists();
            if ($recentDuplicate) {
                throw ValidationException::withMessages([
                    'amount' => 'Duplicate payment blocked: an identical payment was already recorded for this invoice within the last 60 seconds.',
                ]);
            }
            $payment = ClientPayment::create([
                'receipt_no' => 'REC-'.now()->format('Y').'-'.strtoupper(Str::random(6)),
                'invoice_id' => $lockedInvoice->id,
                'client_id' => $lockedInvoice->client_id,
                'centre_id' => $lockedInvoice->centre_id,
                'cashier_shift_id' => $lockedShift->id,
                'amount' => $amountStr,
                'payment_method' => $paymentMethod,
                'reference_no' => $refClean ?: null,
                'payer_name' => $payerName,
                'payer_relationship' => $payerRelationship,
                'notes' => $notes,
                'paid_at' => now(),
                'received_by' => $user->id,
                'verification_status' => 'pending_hq',
            ]);

            $newPaidCents = $this->toCents($lockedInvoice->amount_paid) + $amountCents;
            $lockedInvoice->update(['amount_paid' => $this->fromCents($newPaidCents)]);
            $this->billing->recalculateInvoice($lockedInvoice);

            if ($paymentMethod === 'cash') {
                $lockedShift->update(['cash_collected' => $this->fromCents($this->toCents($lockedShift->cash_collected) + $amountCents)]);
            } elseif (in_array($paymentMethod, ['mpesa', 'mixx', 'airtel'], true)) {
                $lockedShift->update(['mobile_collected' => $this->fromCents($this->toCents($lockedShift->mobile_collected) + $amountCents)]);
            } else {
                $lockedShift->update(['bank_collected' => $this->fromCents($this->toCents($lockedShift->bank_collected) + $amountCents)]);
            }

            // Auto-sync linked residential intake financial clearance
            if ($lockedInvoice->agreement_id) {
                $linkedIntake = AdmissionIntake::where('billing_agreement_id', $lockedInvoice->agreement_id)->first();
                if ($linkedIntake) {
                    $this->intakes->recomputeFinancialClearance($linkedIntake);
                }
            }

            AuditLogger::record('cashier.payment_recorded', $payment, (int) $lockedInvoice->centre_id, null, [
                'receipt_no' => $payment->receipt_no,
                'invoice_no' => $lockedInvoice->invoice_no,
                'amount' => $amountStr,
                'method' => $paymentMethod,
                'shift_no' => $lockedShift->shift_no,
            ]);

            return $payment;
        });

        return $payment;
    }

    /**
     * Record a receipt reprint with DUPLICATE/REPRINT tracking and audit trail.
     */
    public function recordReceiptReprint(User $user, ClientPayment $payment): ClientPayment
    {
        abort_unless($this->authz->hasPermission($user, 'finance.billing'), 403);
        $this->scope->assertCanAccessCentre($user, (int) $payment->centre_id);

        $payment->increment('reprint_count');
        $payment->update([
            'last_reprinted_at' => now(),
            'last_reprinted_by' => $user->id,
        ]);

        AuditLogger::record('cashier.receipt_reprinted', $payment, (int) $payment->centre_id, null, [
            'receipt_no' => $payment->receipt_no,
            'reprint_count' => $payment->reprint_count,
        ]);

        return $payment->fresh();
    }

    /**
     * Refund Workflow Step 1: Request refund (validates refundable balance; never deletes original payment).
     */
    public function requestRefund(User $user, ClientPayment $payment, float $amount, string $method, string $reason): PaymentRefund
    {
        abort_unless($this->authz->hasPermission($user, 'finance.billing'), 403);
        $this->scope->assertCanAccessCentre($user, (int) $payment->centre_id);

        $reqCents = $this->toCents($amount);
        if ($reqCents <= 0) {
            throw ValidationException::withMessages(['amount' => 'Refund amount must be positive.']);
        }

        $refund = DB::transaction(function () use ($user, $payment, $reqCents, $method, $reason) {
            $lockedPayment = ClientPayment::query()->lockForUpdate()->findOrFail($payment->id);
            $availableCents = $this->toCents($lockedPayment->refundableBalance());

            if ($reqCents > $availableCents) {
                throw ValidationException::withMessages([
                    'amount' => 'Refund exceeds remaining refundable balance of '.number_format($availableCents / 100, 2).'.',
                ]);
            }

            $refund = PaymentRefund::create([
                'refund_ref' => 'RFN-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                'centre_id' => $lockedPayment->centre_id,
                'client_id' => $lockedPayment->client_id,
                'original_payment_id' => $lockedPayment->id,
                'invoice_id' => $lockedPayment->invoice_id,
                'amount' => $this->fromCents($reqCents),
                'payment_method' => $method,
                'reason' => $reason,
                'status' => 'pending',
                'requested_by' => $user->id,
            ]);

            AuditLogger::record('cashier.refund_requested', $refund, (int) $lockedPayment->centre_id, null, [
                'refund_ref' => $refund->refund_ref,
                'original_receipt' => $lockedPayment->receipt_no,
                'amount' => $refund->amount,
            ], $reason);

            return $refund;
        });

        AlertService::notifyCentreByPermissions(
            (int) $payment->centre_id,
            ['finance.approve'],
            'warning',
            'refund_requested',
            "Refund Approval Needed: {$refund->refund_ref}",
            "Refund of {$refund->amount} requested against receipt {$payment->receipt_no}.",
            route('approvals.index'),
            $user->id
        );

        return $refund;
    }

    /**
     * Refund Workflow Step 2: Independent Approval/Rejection (finance.approve + SoD).
     */
    public function decideRefund(User $user, PaymentRefund $refund, string $decision, string $decisionReason): PaymentRefund
    {
        abort_unless($this->authz->hasPermission($user, 'finance.approve'), 403, 'Independent financial approval (finance.approve) is required.');
        $this->scope->assertCanAccessCentre($user, (int) $refund->centre_id);

        if ((int) $refund->requested_by === (int) $user->id) {
            abort(403, 'Separation of Duties: You cannot approve or reject your own refund request.');
        }

        return DB::transaction(function () use ($user, $refund, $decision, $decisionReason) {
            $locked = PaymentRefund::query()->lockForUpdate()->findOrFail($refund->id);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['refund' => 'Only pending refunds can be decided.']);
            }

            $newStatus = $decision === 'approve' ? 'approved' : 'rejected';
            $locked->update([
                'status' => $newStatus,
                'approved_by' => $user->id,
                'approved_at' => now(),
                'decision_reason' => $decisionReason,
            ]);

            AuditLogger::record("cashier.refund_{$newStatus}", $locked, (int) $locked->centre_id, [
                'status' => 'pending',
            ], [
                'status' => $newStatus,
            ], $decisionReason);

            return $locked->fresh();
        });
    }

    /**
     * Refund Workflow Step 3: Cashier executes an approved refund inside an active shift.
     */
    public function executeRefund(User $user, PaymentRefund $refund, ?string $referenceNo = null): PaymentRefund
    {
        abort_unless($this->authz->hasPermission($user, 'finance.billing'), 403);
        $this->scope->assertCanAccessCentre($user, (int) $refund->centre_id);

        return DB::transaction(function () use ($user, $refund, $referenceNo) {
            $lockedShift = CashierShift::query()
                ->where('cashier_user_id', $user->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if (! $lockedShift) {
                throw ValidationException::withMessages(['shift' => 'An active Cashier Shift is required to execute a refund.']);
            }

            $locked = PaymentRefund::query()->lockForUpdate()->findOrFail($refund->id);
            if ($locked->status !== 'approved') {
                throw ValidationException::withMessages(['refund' => 'Only approved refunds can be executed.']);
            }

            $amtCents = $this->toCents($locked->amount);
            $locked->update([
                'status' => 'executed',
                'executed_by' => $user->id,
                'executed_at' => now(),
                'cashier_shift_id' => $lockedShift->id,
                'reference_no' => $referenceNo,
            ]);

            if ($locked->payment_method === 'cash') {
                $lockedShift->update([
                    'cash_refunds' => $this->fromCents($this->toCents($lockedShift->cash_refunds) + $amtCents),
                ]);
            }

            if ($locked->invoice_id) {
                $inv = ClientInvoice::query()->lockForUpdate()->find($locked->invoice_id);
                if ($inv) {
                    $newPaidCents = max(0, $this->toCents($inv->amount_paid) - $amtCents);
                    $inv->update(['amount_paid' => $this->fromCents($newPaidCents)]);
                    $this->billing->recalculateInvoice($inv);
                }
            }

            AuditLogger::record('cashier.refund_executed', $locked, (int) $locked->centre_id, [
                'status' => 'approved',
            ], [
                'status' => 'executed',
                'shift_no' => $lockedShift->shift_no,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Caution Deposit Liability: Receive refundable deposit (NEVER recorded in client_invoices revenue!).
     */
    public function receiveCautionDeposit(
        User $user,
        ClientCautionDeposit $deposit,
        float $amount,
        string $method,
        string $payerName,
        ?string $referenceNo = null,
    ): ClientCautionDeposit {
        abort_unless($this->authz->hasPermission($user, 'finance.billing'), 403);
        $this->scope->assertCanAccessCentre($user, (int) $deposit->centre_id);

        $amtCents = $this->toCents($amount);
        if ($amtCents <= 0) {
            throw ValidationException::withMessages(['amount' => 'Deposit amount must be positive.']);
        }

        return DB::transaction(function () use ($user, $deposit, $amtCents, $method, $payerName, $referenceNo) {
            $lockedShift = CashierShift::query()
                ->where('cashier_user_id', $user->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if (! $lockedShift) {
                throw ValidationException::withMessages(['shift' => 'Open an active Cashier Shift before receiving a caution deposit.']);
            }

            $locked = ClientCautionDeposit::query()->lockForUpdate()->findOrFail($deposit->id);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['deposit' => 'Duplicate deposit posting prevented: deposit is already '.$locked->status.'.']);
            }

            $amtStr = $this->fromCents($amtCents);
            $locked->update([
                'held_amount' => $amtStr,
                'status' => 'held',
                'receipt_no' => 'DEPR-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                'payment_method' => $method,
                'reference_no' => $referenceNo,
                'payer_name' => $payerName,
                'received_by' => $user->id,
                'received_at' => now(),
                'cashier_shift_id' => $lockedShift->id,
            ]);

            if ($method === 'cash') {
                $lockedShift->update(['cash_collected' => $this->fromCents($this->toCents($lockedShift->cash_collected) + $amtCents)]);
            } elseif (in_array($method, ['mpesa', 'mixx', 'airtel'], true)) {
                $lockedShift->update(['mobile_collected' => $this->fromCents($this->toCents($lockedShift->mobile_collected) + $amtCents)]);
            } else {
                $lockedShift->update(['bank_collected' => $this->fromCents($this->toCents($lockedShift->bank_collected) + $amtCents)]);
            }

            if ($locked->admission_intake_id) {
                $intake = AdmissionIntake::find($locked->admission_intake_id);
                if ($intake) {
                    $this->intakes->recomputeFinancialClearance($intake);
                }
            }

            AuditLogger::record('cashier.deposit_received', $locked, (int) $locked->centre_id, [
                'status' => 'pending',
            ], [
                'status' => 'held',
                'held_amount' => $amtStr,
                'receipt_no' => $locked->receipt_no,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Caution Deposit Refund / Forfeiture Request (Step 1).
     */
    public function requestDepositAction(User $user, ClientCautionDeposit $deposit, string $actionType, float $amount, string $reason): ClientCautionDeposit
    {
        abort_unless($this->authz->hasAnyPermission($user, ['finance.billing', 'admissions.manage']), 403);
        $this->scope->assertCanAccessCentre($user, (int) $deposit->centre_id);

        $reqCents = $this->toCents($amount);
        if ($reqCents <= 0) {
            throw ValidationException::withMessages(['amount' => 'Amount must be positive.']);
        }

        return DB::transaction(function () use ($user, $deposit, $actionType, $reqCents, $reason) {
            $locked = ClientCautionDeposit::query()->lockForUpdate()->findOrFail($deposit->id);
            $heldBalCents = $this->toCents($locked->currentHeldBalance());
            if ($locked->status !== 'held' || $reqCents > $heldBalCents) {
                throw ValidationException::withMessages(['amount' => 'Requested amount exceeds currently held deposit balance.']);
            }

            $nextStatus = $actionType === 'forfeit' ? 'forfeiture_requested' : 'refund_requested';
            $locked->update([
                'status' => $nextStatus,
                'requested_action_amount' => $this->fromCents($reqCents),
                'action_reason' => $reason,
                'action_requested_by' => $user->id,
                'action_requested_at' => now(),
            ]);

            AuditLogger::record("cashier.deposit_{$nextStatus}", $locked, (int) $locked->centre_id, ['status' => 'held'], [
                'status' => $nextStatus,
                'amount' => $locked->requested_action_amount,
            ], $reason);

            return $locked->fresh();
        });
    }

    /**
     * Caution Deposit Refund / Forfeiture Independent Approval (Step 2 — finance.approve + SoD).
     */
    public function decideDepositAction(User $user, ClientCautionDeposit $deposit, string $decision, string $decisionReason): ClientCautionDeposit
    {
        abort_unless($this->authz->hasPermission($user, 'finance.approve'), 403);
        $this->scope->assertCanAccessCentre($user, (int) $deposit->centre_id);

        if ((int) $deposit->action_requested_by === (int) $user->id) {
            abort(403, 'Separation of Duties: You cannot approve your own caution deposit request.');
        }

        return DB::transaction(function () use ($user, $deposit, $decision, $decisionReason) {
            $locked = ClientCautionDeposit::query()->lockForUpdate()->findOrFail($deposit->id);
            if (! in_array($locked->status, ['refund_requested', 'forfeiture_requested'], true)) {
                throw ValidationException::withMessages(['deposit' => 'Deposit has no pending refund or forfeiture request.']);
            }

            $old = $locked->status;
            if ($decision === 'reject') {
                $locked->update([
                    'status' => 'held',
                    'action_approved_by' => $user->id,
                    'action_approved_at' => now(),
                    'action_decision_reason' => $decisionReason,
                ]);
            } elseif ($old === 'refund_requested') {
                $locked->update([
                    'status' => 'refund_approved',
                    'action_approved_by' => $user->id,
                    'action_approved_at' => now(),
                    'action_decision_reason' => $decisionReason,
                ]);
            } else {
                // Approved forfeiture finalizes immediately
                $amtCents = $this->toCents($locked->requested_action_amount);
                $newForf = $this->fromCents($this->toCents($locked->forfeited_amount) + $amtCents);
                $locked->update([
                    'status' => 'forfeited',
                    'forfeited_amount' => $newForf,
                    'action_approved_by' => $user->id,
                    'action_approved_at' => now(),
                    'action_decision_reason' => $decisionReason,
                    'action_executed_by' => $user->id,
                    'action_executed_at' => now(),
                ]);
            }

            AuditLogger::record('cashier.deposit_decision', $locked, (int) $locked->centre_id, [
                'status' => $old,
            ], [
                'status' => $locked->status,
            ], $decisionReason);

            return $locked->fresh();
        });
    }

    /**
     * Caution Deposit Refund Execution by Cashier inside an active shift (Step 3).
     */
    public function executeDepositRefund(User $user, ClientCautionDeposit $deposit): ClientCautionDeposit
    {
        abort_unless($this->authz->hasPermission($user, 'finance.billing'), 403);
        $this->scope->assertCanAccessCentre($user, (int) $deposit->centre_id);

        return DB::transaction(function () use ($user, $deposit) {
            $lockedShift = CashierShift::query()
                ->where('cashier_user_id', $user->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if (! $lockedShift) {
                throw ValidationException::withMessages(['shift' => 'Open an active Cashier Shift before paying out a caution deposit refund.']);
            }

            $locked = ClientCautionDeposit::query()->lockForUpdate()->findOrFail($deposit->id);
            if ($locked->status !== 'refund_approved') {
                throw ValidationException::withMessages(['deposit' => 'Deposit refund must be independently approved before payout.']);
            }

            $amtCents = $this->toCents($locked->requested_action_amount);
            $newRefunded = $this->fromCents($this->toCents($locked->refunded_amount) + $amtCents);
            $locked->update([
                'status' => 'refunded',
                'refunded_amount' => $newRefunded,
                'action_executed_by' => $user->id,
                'action_executed_at' => now(),
            ]);

            $lockedShift->update([
                'cash_refunds' => $this->fromCents($this->toCents($lockedShift->cash_refunds) + $amtCents),
            ]);

            AuditLogger::record('cashier.deposit_refunded', $locked, (int) $locked->centre_id, [
                'status' => 'refund_approved',
            ], [
                'status' => 'refunded',
                'refunded_amount' => $newRefunded,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Close Cashier Shift: server computes expected cash and variance (Cashier cannot edit calculated totals).
     */
    public function closeShift(User $user, CashierShift $shift, float $countedCash, ?string $closingNotes = null, ?string $handoverNotes = null): CashierShift
    {
        abort_unless($this->authz->hasPermission($user, 'finance.billing'), 403);
        if ((int) $shift->cashier_user_id !== (int) $user->id) {
            abort(403, 'Only the cashier who owns this shift can close it.');
        }

        $closed = DB::transaction(function () use ($shift, $countedCash, $closingNotes, $handoverNotes) {
            $locked = CashierShift::query()->lockForUpdate()->findOrFail($shift->id);
            if ($locked->status !== 'open') {
                throw ValidationException::withMessages(['shift' => 'This shift is not open.']);
            }

            $expectedCents = $this->toCents($locked->expectedCashBalance());
            $countedCents = $this->toCents($countedCash);
            $varianceCents = $countedCents - $expectedCents;

            if ($varianceCents !== 0 && trim((string) $closingNotes) === '') {
                throw ValidationException::withMessages(['closing_notes' => 'A documented explanation is mandatory when cash variance is non-zero.']);
            }

            $locked->update([
                'closed_at' => now(),
                'counted_cash' => $this->fromCents($countedCents),
                'variance_amount' => $this->fromCents($varianceCents),
                'closing_notes' => $closingNotes,
                'handover_notes' => $handoverNotes,
                'status' => 'closed_pending_verify',
            ]);

            AuditLogger::record('cashier.shift_closed', $locked, $locked->centre_id, ['status' => 'open'], [
                'status' => 'closed_pending_verify',
                'expected_cash' => $this->fromCents($expectedCents),
                'counted_cash' => $locked->counted_cash,
                'variance_amount' => $locked->variance_amount,
            ], $closingNotes);

            return $locked->fresh();
        });

        if ($closed->centre_id) {
            AlertService::notifyCentreByPermissions(
                (int) $closed->centre_id,
                ['finance.approve'],
                'warning',
                'shift_pending_verify',
                "Cashier Shift Awaiting Verification: {$closed->shift_no}",
                "Shift {$closed->shift_no} closed with variance {$closed->variance_amount}.",
                route('cashier.shifts.show', $closed),
                $user->id
            );
        }

        return $closed;
    }

    /**
     * Independent Finance Verification or Rejection of a closed Cashier Shift (SoD enforced).
     */
    public function verifyOrRejectShift(User $user, CashierShift $shift, string $decision, ?string $reason = null): CashierShift
    {
        abort_unless($this->authz->hasPermission($user, 'finance.approve'), 403);
        if ($shift->centre_id) {
            $this->scope->assertCanAccessCentre($user, (int) $shift->centre_id);
        }
        if ((int) $shift->cashier_user_id === (int) $user->id) {
            abort(403, 'Separation of Duties: You cannot verify or reject your own cashier shift.');
        }

        return DB::transaction(function () use ($user, $shift, $decision, $reason) {
            $locked = CashierShift::query()->lockForUpdate()->findOrFail($shift->id);
            if ($locked->status !== 'closed_pending_verify') {
                throw ValidationException::withMessages(['shift' => 'Only closed shifts pending verification can be reviewed.']);
            }

            if ($decision === 'reject') {
                if (trim((string) $reason) === '') {
                    throw ValidationException::withMessages(['reason' => 'A documented reason is required when rejecting a cashier shift.']);
                }
                $locked->update([
                    'status' => 'open',
                    'rejected_by' => $user->id,
                    'rejected_at' => now(),
                    'rejection_reason' => $reason,
                ]);
                AuditLogger::record('cashier.shift_rejected', $locked, $locked->centre_id, ['status' => 'closed_pending_verify'], ['status' => 'open'], $reason);
            } else {
                $locked->update([
                    'status' => 'verified',
                    'verified_by' => $user->id,
                    'verified_at' => now(),
                ]);
                ClientPayment::where('cashier_shift_id', $locked->id)->update([
                    'verification_status' => 'verified',
                    'verified_by' => $user->id,
                ]);
                AuditLogger::record('cashier.shift_verified', $locked, $locked->centre_id, ['status' => 'closed_pending_verify'], ['status' => 'verified'], $reason);
            }

            return $locked->fresh();
        });
    }
}
