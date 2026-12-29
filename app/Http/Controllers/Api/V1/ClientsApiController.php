<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdmissionIntake;
use App\Models\Client;
use App\Models\ClientInvoice;
use App\Models\Inquiry;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientsApiController extends Controller
{
    public function index(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clients.view'), 403, 'Unauthorized to view clients.');

        $centreIds = $user->accessibleCentreIds();
        $requestedCentre = $request->filled('centre_id') && is_numeric($request->query('centre_id'))
            ? (int) $request->query('centre_id')
            : null;
        if ($requestedCentre !== null) {
            abort_unless(in_array($requestedCentre, $centreIds, true), 403);
            $centreIds = [$requestedCentre];
        }

        $q = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $query = Client::query()
            ->with(['activeAdmission.centre', 'activeAdmission.bed', 'admissionIntakes' => fn ($q) => $q->with('centre')->latest('id')])
            ->when(! $user->isGlobalRole(), function ($builder) use ($centreIds) {
                if (empty($centreIds)) {
                    $builder->whereRaw('1 = 0');

                    return;
                }
                $builder->where(function ($sub) use ($centreIds) {
                    $sub->whereHas('admissions', fn ($aq) => $aq->whereIn('centre_id', $centreIds))
                        ->orWhereHas('admissionIntakes', fn ($iq) => $iq->whereIn('centre_id', $centreIds));
                });
            })
            ->when($requestedCentre !== null, fn ($b) => $b->whereHas('admissions', fn ($aq) => $aq->where('centre_id', $requestedCentre)))
            ->when($status !== '' && $status !== 'all', fn ($b) => $b->where('status', $status))
            ->when($q !== '', function ($b) use ($q) {
                $b->where(function ($inner) use ($q) {
                    $inner->where('full_name', 'like', "%{$q}%")
                        ->orWhere('client_code', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                });
            })
            ->latest('id')
            ->limit(60)
            ->get();

        $clientIds = $query->pluck('id')->all();
        $balances = empty($clientIds)
            ? collect()
            : ClientInvoice::whereIn('client_id', $clientIds)
                ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                ->get(['client_id', 'net_total', 'amount_paid'])
                ->groupBy('client_id')
                ->map(fn ($rows) => round((float) $rows->sum(fn ($r) => max(0, (float) $r->net_total - (float) $r->amount_paid)), 2));

        $items = $query->map(function (Client $c) use ($balances): array {
            $adm = $c->activeAdmission;
            $latestIntake = $c->admissionIntakes->first();
            $bal = (float) ($balances[$c->id] ?? 0.0);
            $centre = $adm?->centre ?? $latestIntake?->centre;

            return [
                'id' => (int) $c->id,
                'client_code' => (string) $c->client_code,
                'full_name' => (string) $c->full_name,
                'gender' => (string) ($c->gender ?? ''),
                'phone' => (string) ($c->phone ?? ''),
                'status' => (string) $c->status,
                'centre_id' => $centre?->id ? (int) $centre->id : null,
                'centre_code' => (string) ($centre?->code ?? '—'),
                'centre_name' => (string) ($centre?->name ?? 'Unassigned'),
                'room_bed' => $adm?->bed
                    ? ($adm->bed->room_name.' · '.$adm->bed->bed_label)
                    : ($latestIntake ? ucwords(str_replace('_', ' ', (string) $latestIntake->intake_stage)) : 'No bed'),
                'balance' => $bal,
                'is_cleared' => $bal <= 0,
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'count' => $items->count(),
            'clients' => $items,
        ]);
    }

    public function show(Request $request, Client $client, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clients.view'), 403);

        $client->load(['activeAdmission.centre', 'activeAdmission.bed', 'guardians']);
        $adm = $client->activeAdmission;
        $latestIntake = AdmissionIntake::with('centre')
            ->where('client_id', $client->id)
            ->latest('id')
            ->first();

        $effectiveCentre = $adm?->centre ?? $latestIntake?->centre;
        $uniqueGuardians = $client->guardians
            ->unique(fn ($g) => strtolower(trim((string) $g->full_name)).'|'.preg_replace('/\D+/', '', (string) $g->phone))
            ->values();

        if (! $user->isGlobalRole() && $adm && ! $user->canAccessCentre((int) $adm->centre_id)) {
            abort(403, 'Unauthorized centre access for this client.');
        }

        $invoices = ClientInvoice::where('client_id', $client->id)
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn ($inv) => [
                'id' => (int) $inv->id,
                'invoice_no' => (string) $inv->invoice_no,
                'billing_period' => (string) ($inv->billing_period ?? ''),
                'net_total' => (float) $inv->net_total,
                'amount_paid' => (float) $inv->amount_paid,
                'balance' => max(0.0, (float) $inv->net_total - (float) $inv->amount_paid),
                'status' => (string) $inv->status,
            ])->values();

        $totalBalance = (float) $invoices->sum('balance');
        $canViewClinical = $authz->canViewClinicalChart($user);

        return response()->json([
            'ok' => true,
            'client' => [
                'id' => (int) $client->id,
                'client_code' => (string) $client->client_code,
                'full_name' => (string) $client->full_name,
                'gender' => (string) ($client->gender ?? ''),
                'phone' => (string) ($client->phone ?? ''),
                'status' => (string) $client->status,
                'region' => (string) ($client->region ?? ''),
                'home_address' => (string) ($client->home_address ?? ''),
                'emergency_contact_name' => (string) ($client->emergency_contact_name ?? ''),
                'emergency_contact_phone' => (string) ($client->emergency_contact_phone ?? ''),
                'centre_code' => (string) ($effectiveCentre?->code ?? '—'),
                'centre_name' => (string) ($effectiveCentre?->name ?? 'Unassigned'),
                'latest_intake' => $latestIntake ? [
                    'id' => (int) $latestIntake->id,
                    'intake_ref' => (string) $latestIntake->intake_ref,
                    'intake_stage' => (string) $latestIntake->intake_stage,
                    'stage_label' => ucwords(str_replace('_', ' ', (string) $latestIntake->intake_stage)),
                    'emergency_flag' => (bool) $latestIntake->emergency_flag,
                ] : null,
                'admission' => $adm ? [
                    'id' => (int) $adm->id,
                    'admission_code' => (string) $adm->admission_code,
                    'centre_code' => (string) ($adm->centre?->code ?? '—'),
                    'centre_name' => (string) ($adm->centre?->name ?? '—'),
                    'room_bed' => $adm->bed ? ($adm->bed->room_name.' · '.$adm->bed->bed_label) : 'No bed',
                    'admitted_at' => $adm->admitted_at?->toDateString(),
                    'expected_discharge_at' => $adm->expected_discharge_at?->toDateString(),
                    'status' => (string) $adm->admission_status,
                ] : null,
                'guardians' => $uniqueGuardians->map(fn ($g) => [
                    'id' => (int) $g->id,
                    'full_name' => (string) $g->full_name,
                    'relationship' => (string) ($g->relationship ?? ''),
                    'phone' => (string) ($g->phone ?? ''),
                    'is_primary' => (bool) $g->is_primary,
                ])->values(),
                'billing' => [
                    'total_balance' => round($totalBalance, 2),
                    'is_cleared' => $totalBalance <= 0,
                    'recent_invoices' => $invoices,
                ],
                // Option A PHI Guard: clinical substance/allergy fields ONLY returned to clinical roles
                'clinical_summary' => $canViewClinical ? [
                    'primary_substance' => (string) ($client->primary_substance ?? 'Not recorded'),
                    'allergies' => (string) ($client->allergies ?? 'None recorded'),
                    'chronic_conditions' => (string) ($client->chronic_conditions ?? 'None recorded'),
                ] : null,
            ],
        ]);
    }

    public function inquiries(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['reception.manage', 'admissions.manage', 'clients.view']), 403);

        $centreIds = $user->accessibleCentreIds();
        $items = empty($centreIds)
            ? collect()
            : Inquiry::with('centre')
                ->whereIn('centre_id', $centreIds)
                ->latest('id')
                ->limit(40)
                ->get()
                ->map(fn (Inquiry $inq) => [
                    'id' => (int) $inq->id,
                    'ref_code' => (string) $inq->ref_code,
                    'centre_code' => (string) ($inq->centre?->code ?? '—'),
                    'caller_name' => (string) $inq->caller_name,
                    'caller_phone' => (string) $inq->caller_phone,
                    'relationship' => (string) ($inq->relationship ?? ''),
                    'channel' => (string) ($inq->channel ?? 'phone'),
                    'client_alias' => (string) ($inq->client_alias ?? ''),
                    'status' => (string) $inq->status,
                    'notes' => (string) ($inq->notes ?? ''),
                    'created_at' => $inq->created_at?->diffForHumans() ?? '',
                ])->values();

        return response()->json([
            'ok' => true,
            'inquiries' => $items,
        ]);
    }

    public function storeInquiry(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['reception.manage', 'admissions.manage']), 403);

        $data = $request->validate([
            'centre_id' => ['nullable', 'integer', 'exists:centres,id'],
            'caller_name' => ['required', 'string', 'max:191'],
            'caller_phone' => ['required', 'string', 'max:40'],
            'relationship' => ['nullable', 'string', 'max:80'],
            'channel' => ['nullable', 'in:phone,walk_in,whatsapp,referral,website'],
            'client_alias' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $centreId = $scope->activeFormCentreId($user, isset($data['centre_id']) ? (int) $data['centre_id'] : null);
        $refCode = 'INQ-'.now()->format('Ymd').'-'.str_pad((string) (Inquiry::max('id') + 1), 4, '0', STR_PAD_LEFT);

        $inq = Inquiry::create([
            'ref_code' => $refCode,
            'centre_id' => $centreId,
            'caller_name' => trim($data['caller_name']),
            'caller_phone' => trim($data['caller_phone']),
            'relationship' => $data['relationship'] ?? 'Family',
            'channel' => $data['channel'] ?? 'phone',
            'client_alias' => $data['client_alias'] ?? null,
            'status' => 'new',
            'handled_by' => $user->id,
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLogger::record('api.reception.inquiry_created', $inq, $centreId);

        return response()->json([
            'ok' => true,
            'id' => $inq->id,
            'ref_code' => $inq->ref_code,
        ], 201);
    }
}
