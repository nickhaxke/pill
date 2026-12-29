<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\BillingService;
use App\Services\CentreScopeService;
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

        return response()->json([
            'ok' => true,
            'can_collect' => $authz->hasPermission($user, 'finance.billing'),
            'kpis' => [
                'today_collected' => round($todayCollected, 2),
                'month_collected' => round($monthCollected, 2),
                'total_receivables' => round($totalReceivables, 2),
                'open_invoices_count' => $openCount,
            ],
            'invoices' => $invoices,
            'recent_payments' => $recentPayments,
        ]);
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
