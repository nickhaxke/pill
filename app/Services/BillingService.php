<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\AppSetting;
use App\Models\CashierShift;
use App\Models\Client;
use App\Models\ClientBillingAgreement;
use App\Models\ClientBillItem;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\ServiceTariff;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillingService
{
    public function getOrCreateOpenInvoice(Client $client, int $centreId, ?int $agreementId = null, string $payerType = 'family', ?string $billingPeriod = null): ClientInvoice
    {
        $period = $billingPeriod ?? now()->format('Y-m');

        $existing = ClientInvoice::query()
            ->where('client_id', $client->id)
            ->where('centre_id', $centreId)
            ->where('payer_type', $payerType)
            ->where('billing_period', $period)
            ->whereIn('status', ['draft', 'issued', 'partial'])
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        return ClientInvoice::create([
            'invoice_no' => 'INV-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
            'agreement_id' => $agreementId,
            'client_id' => $client->id,
            'centre_id' => $centreId,
            'payer_type' => $payerType,
            'billing_period' => $period,
            'subtotal' => 0,
            'discount_total' => 0,
            'net_total' => 0,
            'amount_paid' => 0,
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => 'issued',
            'issued_by' => Auth::id(),
        ]);
    }

    public function postSplitMonthlyCharge(
        Admission $admission,
        ClientBillingAgreement $agreement,
        string $billingPeriod,
        ?ServiceTariff $stayTariff = null,
    ): int {
        $alreadyBilled = ClientInvoice::query()
            ->where('client_id', $admission->client_id)
            ->where('billing_period', $billingPeriod)
            ->whereNotIn('status', ['voided', 'waived'])
            ->whereHas('items', fn ($q) => $q->where('source_type', 'admission_cycle')->where('source_id', $admission->id))
            ->exists();

        if ($alreadyBilled) {
            return 0;
        }

        $posted = 0;
        $desc = $stayTariff?->name ?? 'Monthly Residential Care';

        if ((float) $agreement->family_monthly_share > 0) {
            $famInv = $this->getOrCreateOpenInvoice($admission->client, (int) $admission->centre_id, $agreement->id, 'family', $billingPeriod);
            $this->postBillItem(
                $admission->client,
                (int) $admission->centre_id,
                "{$desc} ({$billingPeriod} — Family)",
                1,
                (float) $agreement->family_monthly_share,
                'admission_cycle',
                $admission->id,
                $stayTariff,
                $famInv,
                $agreement->id
            );
            $posted++;
        }

        if ((float) $agreement->sponsor_monthly_share > 0) {
            $sponInv = $this->getOrCreateOpenInvoice($admission->client, (int) $admission->centre_id, $agreement->id, 'sponsor', $billingPeriod);
            $sponsorLabel = $agreement->sponsor_name ?: 'Sponsor';
            $this->postBillItem(
                $admission->client,
                (int) $admission->centre_id,
                "{$desc} ({$billingPeriod} — {$sponsorLabel})",
                1,
                (float) $agreement->sponsor_monthly_share,
                'admission_cycle',
                $admission->id,
                $stayTariff,
                $sponInv,
                $agreement->id
            );
            $posted++;
        }

        return $posted;
    }

    public function postBillItem(
        Client $client,
        int $centreId,
        string $description,
        float $quantity,
        float $unitPrice,
        string $sourceType = 'manual',
        ?int $sourceId = null,
        ?ServiceTariff $tariff = null,
        ?ClientInvoice $invoice = null,
        ?int $agreementId = null,
    ): ClientBillItem {
        return DB::transaction(function () use (
            $client,
            $centreId,
            $description,
            $quantity,
            $unitPrice,
            $sourceType,
            $sourceId,
            $tariff,
            $invoice,
            $agreementId
        ) {
            $targetInvoice = $invoice ?? $this->getOrCreateOpenInvoice($client, $centreId, $agreementId);
            $lineTotal = round($quantity * $unitPrice, 2);

            $item = ClientBillItem::create([
                'invoice_id' => $targetInvoice->id,
                'client_id' => $client->id,
                'centre_id' => $centreId,
                'tariff_id' => $tariff?->id,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'description' => $description,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'posted_by' => Auth::id(),
            ]);

            $this->recalculateInvoice($targetInvoice);

            return $item;
        });
    }

    public function recalculateInvoice(ClientInvoice $invoice): ClientInvoice
    {
        $subtotal = (float) $invoice->items()->sum('line_total');
        $discount = (float) $invoice->adjustments()
            ->where('status', 'approved')
            ->whereIn('adjustment_type', ['discount', 'waiver', 'credit_note'])
            ->sum('amount');

        $hasApprovedVoid = $invoice->adjustments()
            ->where('status', 'approved')
            ->where('adjustment_type', 'void_reversal')
            ->exists();

        $net = max(0.0, round($subtotal - $discount, 2));
        $paid = (float) $invoice->amount_paid;

        $status = $invoice->status;
        if ($hasApprovedVoid) {
            $status = 'voided';
        } elseif ($net <= 0 && $discount > 0) {
            $status = 'waived';
        } elseif ($paid >= $net && $net > 0) {
            $status = 'paid';
        } elseif ($paid > 0) {
            $status = 'partial';
        } else {
            $status = 'issued';
        }

        $invoice->update([
            'subtotal' => $subtotal,
            'discount_total' => $discount,
            'net_total' => $net,
            'status' => $status,
        ]);

        return $invoice->fresh();
    }

    public function recordPayment(
        Client $client,
        int $centreId,
        float $amount,
        string $paymentMethod,
        string $payerName,
        ?ClientInvoice $invoice = null,
        ?string $referenceNo = null,
    ): ClientPayment {
        return DB::transaction(function () use ($client, $centreId, $amount, $paymentMethod, $payerName, $invoice, $referenceNo) {
            if ($invoice !== null) {
                $targetInvoice = $invoice;
                $openInvoices = collect([$invoice]);
            } else {
                $openInvoices = ClientInvoice::query()
                    ->where('client_id', $client->id)
                    ->where('centre_id', $centreId)
                    ->whereNotIn('status', ['voided', 'waived', 'paid'])
                    ->orderByRaw("CASE WHEN payer_type = 'family' THEN 0 ELSE 1 END")
                    ->orderBy('id')
                    ->get()
                    ->filter(fn (ClientInvoice $inv): bool => $inv->balanceDue() > 0)
                    ->values();

                $targetInvoice = $openInvoices->first() ?? $this->getOrCreateOpenInvoice($client, $centreId);
                if ($openInvoices->isEmpty()) {
                    $openInvoices = collect([$targetInvoice]);
                }
            }

            $openShift = CashierShift::query()
                ->where('cashier_user_id', Auth::id())
                ->where('status', 'open')
                ->latest('id')
                ->first();

            $payment = ClientPayment::create([
                'receipt_no' => 'REC-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                'invoice_id' => $targetInvoice->id,
                'client_id' => $client->id,
                'centre_id' => $centreId,
                'cashier_shift_id' => $openShift?->id,
                'amount' => round($amount, 2),
                'payment_method' => $paymentMethod,
                'reference_no' => $referenceNo,
                'payer_name' => $payerName,
                'paid_at' => now(),
                'received_by' => Auth::id(),
                'verification_status' => 'verified',
                'verified_by' => Auth::id(),
            ]);

            if ($openShift) {
                if ($paymentMethod === 'cash') {
                    $openShift->increment('cash_collected', $amount);
                } elseif (in_array($paymentMethod, ['mpesa', 'mixx', 'airtel'], true)) {
                    $openShift->increment('mobile_collected', $amount);
                } else {
                    $openShift->increment('bank_collected', $amount);
                }
            }

            if ($invoice !== null) {
                $targetInvoice->increment('amount_paid', $amount);
                $recalculated = $this->recalculateInvoice($targetInvoice->fresh());

                if ($recalculated->balanceDue() <= 0 && $recalculated->agreement) {
                    $recalculated->agreement->update(['financial_clearance_status' => 'cleared']);
                }
            } else {
                $remaining = round($amount, 2);
                $lastTouched = $targetInvoice;

                foreach ($openInvoices as $inv) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $due = round($inv->balanceDue(), 2);
                    $alloc = $due > 0 ? min($remaining, $due) : $remaining;

                    if ($alloc > 0) {
                        $inv->increment('amount_paid', $alloc);
                        $recalculated = $this->recalculateInvoice($inv->fresh());

                        if ($recalculated->balanceDue() <= 0 && $recalculated->agreement) {
                            $recalculated->agreement->update(['financial_clearance_status' => 'cleared']);
                        }

                        $remaining = round($remaining - $alloc, 2);
                        $lastTouched = $inv;
                    }
                }

                if ($remaining > 0) {
                    $lastTouched->increment('amount_paid', $remaining);
                    $recalculated = $this->recalculateInvoice($lastTouched->fresh());

                    if ($recalculated->balanceDue() <= 0 && $recalculated->agreement) {
                        $recalculated->agreement->update(['financial_clearance_status' => 'cleared']);
                    }
                }
            }

            if ($targetInvoice->agreement_id) {
                $linkedIntake = AdmissionIntake::where('billing_agreement_id', $targetInvoice->agreement_id)->first();
                if ($linkedIntake) {
                    app(ResidentialIntakeService::class)->recomputeFinancialClearance($linkedIntake);
                }
            }

            AuditLogger::record('billing.payment_recorded', $payment, $centreId, null, [
                'receipt_no' => $payment->receipt_no,
                'amount' => $amount,
                'method' => $paymentMethod,
                'invoice_no' => $targetInvoice->invoice_no,
            ]);

            return $payment;
        });
    }

    public function canDischargeClient(Admission $admission): array
    {
        if (! AppSetting::boolVal('discharge_requires_zero_balance', true)) {
            return ['allowed' => true, 'balance' => 0.0, 'status' => 'policy_open'];
        }

        $balance = $admission->client->outstandingBalance();
        $agreement = $admission->billingAgreement;

        if ($balance <= 0.01) {
            return ['allowed' => true, 'balance' => 0.0, 'status' => 'cleared'];
        }

        if ($agreement && $agreement->financial_clearance_status === 'credit_approved') {
            return ['allowed' => true, 'balance' => $balance, 'status' => 'credit_approved'];
        }

        return ['allowed' => false, 'balance' => $balance, 'status' => 'blocked_balance_due'];
    }
}
