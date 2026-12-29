<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdmissionIntake;
use App\Models\Client;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\BillingService;
use App\Services\CentreScopeService;
use App\Services\ResidentialIntakeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinanceApiController extends Controller
{
    public function overview(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['finance.billing', 'finance.approve', 'reports.executive']), 403, 'Unauthorized to access Cashier & Billing.');

        $centreIds = $user->accessibleCentreIds();
        if (empty($centreIds)) {
            return response()->json([
                'ok' => true,
                'kpis' => [
                    'today_collected' => 0,
                    'month_collected' => 0,
                    'total_receivables' => 0,
                    'open_invoices_count' => 0,
                ],
                'invoices' => [],
                'recent_payments' => [],
                'pending_finance_intakes' => [],
            ]);
        }

        $todayCollected = (float) ClientPayment::whereIn('centre_id', $centreIds)
            ->whereNull('reversed_payment_id')
            ->whereDate('paid_at', today())
            ->sum('amount');

        $monthCollected = (float) ClientPayment::whereIn('centre_id', $centreIds)
            ->whereNull('reversed_payment_id')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount');

        $openInvoicesRaw = ClientInvoice::with(['client:id,client_code,full_name,phone', 'centre:id,code,name'])
            ->whereIn('centre_id', $centreIds)
            ->whereNotIn('status', ['voided', 'waived'])
            ->latest('id')
            ->limit(60)
            ->get();

        $totalReceivables = 0.0;
        $openCount = 0;
        $invoices = $openInvoicesRaw->map(function (ClientInvoice $inv) use (&$totalReceivables, &$openCount): array {
            $bal = $inv->balanceDue();
            if ($bal > 0) {
                $totalReceivables += $bal;
                $openCount++;
            }

            return [
                'id' => (int) $inv->id,
                'invoice_no' => (string) $inv->invoice_no,
                'client_id' => (int) $inv->client_id,
                'client_name' => (string) ($inv->client?->full_name ?? 'Client'),
                'client_code' => (string) ($inv->client?->client_code ?? ''),
                'client_phone' => (string) ($inv->client?->phone ?? ''),
                'centre_id' => (int) $inv->centre_id,
                'centre_code' => (string) ($inv->centre?->code ?? '—'),
                'billing_period' => (string) ($inv->billing_period ?? ''),
                'net_total' => round((float) $inv->net_total, 2),
                'amount_paid' => round((float) $inv->amount_paid, 2),
                'balance' => round($bal, 2),
                'status' => (string) $inv->status,
                'due_date' => $inv->due_date?->format('d M Y') ?? '',
            ];
        })->values();

        $recentPayments = ClientPayment::with(['client:id,client_code,full_name', 'invoice:id,invoice_no', 'receiver:id,name'])
            ->whereIn('centre_id', $centreIds)
            ->whereNull('reversed_payment_id')
            ->latest('paid_at')
            ->limit(35)
            ->get()
            ->map(fn (ClientPayment $p) => [
                'id' => (int) $p->id,
                'receipt_no' => (string) $p->receipt_no,
                'invoice_no' => (string) ($p->invoice?->invoice_no ?? '—'),
                'client_name' => (string) ($p->client?->full_name ?? 'Client'),
                'amount' => round((float) $p->amount, 2),
                'payment_method' => strtoupper((string) $p->payment_method),
                'reference_no' => (string) ($p->reference_no ?? ''),
                'payer_name' => (string) ($p->payer_name ?? ''),
                'received_by' => (string) ($p->receiver?->name ?? ''),
                'paid_at' => $p->paid_at?->format('d M Y, H:i') ?? '',
                'receipt_url' => url("/cashier/payments/{$p->id}/receipt"),
            ])->values();

        // Match Web CashierController: show ALL active/registered intakes that are not yet invoiced or unpaid
        $pendingFinanceIntakes = AdmissionIntake::with(['client:id,client_code,full_name', 'centre:id,code,name,tier'])
            ->whereIn('centre_id', $centreIds)
            ->whereNotIn('intake_stage', [
                AdmissionIntake::STAGE_EXTERNAL_REFERRAL,
                AdmissionIntake::STAGE_NOT_APPROVED,
                AdmissionIntake::STAGE_WITHDRAWN,
            ])
            ->where(function ($q) {
                $q->whereNull('billing_agreement_id')
                    ->orWhereIn('financial_clearance_status', ['unpaid', 'partially_paid']);
            })
            ->latest('id')
            ->limit(40)
            ->get()
            ->map(fn (AdmissionIntake $i) => [
                'id' => (int) $i->id,
                'intake_ref' => (string) $i->intake_ref,
                'client_name' => (string) ($i->client?->full_name ?? 'Client'),
                'client_code' => (string) ($i->client?->client_code ?? ''),
                'centre_code' => (string) ($i->centre?->code ?? '—'),
                'centre_name' => (string) ($i->centre?->name ?? '—'),
                'stage_label' => ucwords(str_replace('_', ' ', (string) $i->intake_stage)),
                'default_monthly_fee' => (float) ($i->centre?->monthlyFallbackFee() ?? 600000),
                'financial_clearance_status' => (string) ($i->financial_clearance_status ?? 'unpaid'),
                'has_agreement' => $i->billing_agreement_id !== null,
            ])->values();

        return response()->json([
            'ok' => true,
            'can_collect' => $authz->hasPermission($user, 'finance.billing'),
            'kpis' => [
                'today_collected' => round($todayCollected, 2),
                'month_collected' => round($monthCollected, 2),
                'total_receivables' => round($totalReceivables, 2),
                'open_invoices_count' => $openCount,
            ],
            'pending_finance_intakes' => $pendingFinanceIntakes,
            'invoices' => $invoices,
            'recent_payments' => $recentPayments,
        ]);
    }

    public function setupIntakeBilling(Request $request, AdmissionIntake $intake, ResidentialIntakeService $intakeSvc, BillingService $billing): JsonResponse
    {
        $data = $request->validate([
            'payer_mode' => ['required', 'in:family,partial_sponsor,full_sponsor'],
            'monthly_agreed_fee' => ['nullable', 'numeric', 'min:0'],
            'sponsor_name' => ['nullable', 'string', 'max:191'],
            'sponsor_monthly_share' => ['nullable', 'numeric', 'min:0'],
            'agreement_notes' => ['nullable', 'string', 'max:500'],
            'initial_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'in:cash,mpesa,mixx,airtel,bank'],
            'payer_name' => ['nullable', 'string', 'max:191'],
            'reference_no' => ['nullable', 'string', 'max:80'],
        ]);

        $agreement = $intakeSvc->setupResidentialBilling($request->user(), $intake, $data);

        if (! empty($data['initial_payment_amount']) && (float) $data['initial_payment_amount'] > 0) {
            $billing->recordPayment(
                $intake->client,
                (int) $intake->centre_id,
                (float) $data['initial_payment_amount'],
                (string) ($data['payment_method'] ?? 'cash'),
                trim((string) ($data['payer_name'] ?? $intake->client->full_name)),
                null,
                $data['reference_no'] ?? null
            );
            $intakeSvc->recomputeFinancialClearance($intake->fresh());
        }

        $fresh = $intake->fresh();

        return response()->json([
            'ok' => true,
            'agreement_id' => (int) $agreement->id,
            'intake_stage' => (string) $fresh->intake_stage,
            'financial_clearance_status' => (string) ($fresh->financial_clearance_status ?? ''),
            'message' => "Billing agreement created for {$fresh->intake_ref}.",
        ], 201);
    }

    public function storePayment(Request $request, CentreScopeService $scope, AuthorizationService $authz, BillingService $billing): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'finance.billing'), 403, 'Unauthorized to collect payments.');

        $data = $request->validate([
            'invoice_id' => ['required', 'integer', 'exists:client_invoices,id'],
            'amount' => ['required', 'numeric', 'min:100'],
            'payment_method' => ['required', 'in:cash,mpesa,mixx,airtel,bank'],
            'payer_name' => ['required', 'string', 'max:191'],
            'reference_no' => ['nullable', 'string', 'max:80'],
        ]);

        $invoice = ClientInvoice::with('client')->findOrFail((int) $data['invoice_id']);
        $scope->assertCanAccessCentre($user, (int) $invoice->centre_id);

        /** @var Client $client */
        $client = $invoice->client;
        $payment = $billing->recordPayment(
            $client,
            (int) $invoice->centre_id,
            (float) $data['amount'],
            (string) $data['payment_method'],
            trim((string) $data['payer_name']),
            $invoice,
            $data['reference_no'] ?? null
        );

        AuditLogger::record('api.cashier.payment_recorded', $payment, (int) $invoice->centre_id);

        return response()->json([
            'ok' => true,
            'id' => (int) $payment->id,
            'receipt_no' => (string) $payment->receipt_no,
            'receipt_url' => url("/cashier/payments/{$payment->id}/receipt"),
            'message' => "Payment received. Receipt {$payment->receipt_no} issued.",
        ], 201);
    }
}
