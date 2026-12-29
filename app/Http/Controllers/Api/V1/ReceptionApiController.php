<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\AuditLog;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientBillingAgreement;
use App\Models\Inquiry;
use App\Models\RoomBed;
use App\Models\ServiceTariff;
use App\Models\SystemLookup;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\BillingService;
use App\Services\CentreScopeService;
use App\Services\ResidentialIntakeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReceptionApiController extends Controller
{
    public function workspace(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['reception.manage', 'admissions.manage', 'admissions.approve']), 403, 'Unauthorized to access Reception.');

        $accessibleCentres = $scope->accessibleCentres($user);
        $scopedCentreIds = $accessibleCentres->pluck('id')->map(fn ($id) => (int) $id)->all();

        $requestedCentre = $request->filled('centre_id') && is_numeric($request->query('centre_id'))
            ? (int) $request->query('centre_id')
            : null;
        if ($requestedCentre !== null && in_array($requestedCentre, $scopedCentreIds, true)) {
            $scopedCentreIds = [$requestedCentre];
        }

        if (empty($scopedCentreIds)) {
            return response()->json([
                'ok' => true,
                'kpis' => [
                    'today' => 0,
                    'draft' => 0,
                    'in_progress' => 0,
                    'completed_handovers' => 0,
                    'emergency_alerts' => 0,
                    'new_inquiries' => 0,
                ],
                'centres' => [],
                'lookups' => $this->lookupsPayload(),
                'intakes' => [],
                'inquiries' => [],
            ]);
        }

        $stageCountsRaw = AdmissionIntake::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->selectRaw('intake_stage, COUNT(*) as cnt')
            ->groupBy('intake_stage')
            ->pluck('cnt', 'intake_stage');

        $draftCount = (int) ($stageCountsRaw[AdmissionIntake::STAGE_DRAFT] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_PENDING_DOCUMENTATION] ?? 0);
        $inProgressDownstream = (int) ($stageCountsRaw[AdmissionIntake::STAGE_AWAITING_CLINICAL] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_PENDING_ASSESSMENT] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_CLINICAL_COMPLETED] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_AWAITING_RECOMMENDATION] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_AWAITING_GM_DECISION] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_READY_FOR_BED] ?? 0);

        $kpis = [
            'today' => AdmissionIntake::whereIn('centre_id', $scopedCentreIds)->whereDate('arrival_at', today())->count(),
            'draft' => $draftCount,
            'in_progress' => $draftCount + $inProgressDownstream + (int) ($stageCountsRaw[AdmissionIntake::STAGE_EMERGENCY_HOLD] ?? 0),
            'completed_handovers' => AdmissionIntake::whereIn('centre_id', $scopedCentreIds)->whereNotNull('handed_over_at')->count(),
            'emergency_alerts' => AdmissionIntake::whereIn('centre_id', $scopedCentreIds)
                ->where('emergency_flag', true)
                ->whereNotIn('intake_stage', AdmissionIntake::TERMINAL_STAGES)
                ->count(),
            'new_inquiries' => Inquiry::whereIn('centre_id', $scopedCentreIds)->whereIn('status', ['new', 'follow_up'])->count(),
        ];

        $search = trim((string) $request->query('q', ''));
        $stageFilter = (string) $request->query('stage', 'all');

        $intakes = AdmissionIntake::query()
            ->with([
                'client:id,client_code,full_name,first_name,middle_name,last_name,alias_name,phone,gender,dob,region,district_ward,home_address,national_id,marital_status,education_level,occupation,referral_source,primary_substance,prior_rehab_history',
                'client.primaryGuardian:id,client_id,full_name,relationship,phone,alt_phone,email,street,ward,district,region',
                'centre:id,code,name',
                'creator:id,name',
            ])
            ->whereIn('centre_id', $scopedCentreIds)
            ->when($stageFilter === 'today', fn ($q) => $q->whereDate('arrival_at', today()))
            ->when($stageFilter === 'draft' || $stageFilter === 'needs_action', fn ($q) => $q->whereIn('intake_stage', [
                AdmissionIntake::STAGE_DRAFT,
                AdmissionIntake::STAGE_PENDING_DOCUMENTATION,
            ]))
            ->when($stageFilter === 'in_progress', fn ($q) => $q->whereIn('intake_stage', [
                AdmissionIntake::STAGE_AWAITING_CLINICAL,
                AdmissionIntake::STAGE_PENDING_ASSESSMENT,
                AdmissionIntake::STAGE_CLINICAL_COMPLETED,
                AdmissionIntake::STAGE_AWAITING_RECOMMENDATION,
                AdmissionIntake::STAGE_AWAITING_GM_DECISION,
                AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE,
                AdmissionIntake::STAGE_READY_FOR_BED,
            ]))
            ->when($stageFilter === 'emergency', fn ($q) => $q->where('emergency_flag', true)->whereNotIn('intake_stage', AdmissionIntake::TERMINAL_STAGES))
            ->when($stageFilter === 'completed', fn ($q) => $q->whereIn('intake_stage', AdmissionIntake::TERMINAL_STAGES))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('intake_ref', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($cq) use ($search) {
                            $cq->where('full_name', 'like', "%{$search}%")
                                ->orWhere('alias_name', 'like', "%{$search}%")
                                ->orWhere('client_code', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%")
                                ->orWhere('national_id', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('arrival_at')
            ->limit(50)
            ->get()
            ->map(fn (AdmissionIntake $i) => $this->serializeIntakeSummary($i))
            ->values();

        $inquiries = Inquiry::query()
            ->with(['centre:id,code,name', 'convertedIntake:id,intake_ref'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (Inquiry $inq) => [
                'id' => (int) $inq->id,
                'ref_code' => (string) $inq->ref_code,
                'centre_id' => (int) $inq->centre_id,
                'centre_code' => (string) ($inq->centre?->code ?? '—'),
                'centre_name' => (string) ($inq->centre?->name ?? '—'),
                'caller_name' => (string) $inq->caller_name,
                'caller_phone' => (string) $inq->caller_phone,
                'relationship' => (string) ($inq->relationship ?? ''),
                'channel' => (string) ($inq->channel ?? 'phone'),
                'client_alias' => (string) ($inq->client_alias ?? ''),
                'substance_concern' => (string) ($inq->substance_concern ?? ''),
                'referral_source' => (string) ($inq->referral_source ?? ''),
                'status' => (string) $inq->status,
                'can_convert' => ! in_array($inq->status, ['converted', 'closed'], true),
                'converted_intake_ref' => (string) ($inq->convertedIntake?->intake_ref ?? ''),
                'notes' => (string) ($inq->notes ?? ''),
                'created_at' => $inq->created_at?->diffForHumans() ?? '',
            ])
            ->values();

        return response()->json([
            'ok' => true,
            'kpis' => $kpis,
            'centres' => $accessibleCentres->map(fn ($c) => [
                'id' => (int) $c->id,
                'code' => (string) $c->code,
                'name' => (string) $c->name,
            ])->values(),
            'lookups' => $this->lookupsPayload(),
            'intakes' => $intakes,
            'inquiries' => $inquiries,
        ]);
    }

    public function searchClients(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['reception.manage', 'admissions.manage']), 403);

        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json(['ok' => true, 'clients' => []]);
        }

        $centreIds = $scope->activeScopeCentreIds($user);

        $clients = Client::query()
            ->with(['activeAdmission.centre:id,code,name', 'primaryGuardian:id,client_id,full_name,relationship,phone'])
            ->when(! $user->isGlobalRole(), function ($q) use ($centreIds) {
                $q->where(function ($sub) use ($centreIds) {
                    $sub->whereHas('admissions', fn ($a) => $a->whereIn('centre_id', $centreIds))
                        ->orWhereHas('admissionIntakes', fn ($i) => $i->whereIn('centre_id', $centreIds))
                        ->orWhereHas('opdConsultations', fn ($o) => $o->whereIn('centre_id', $centreIds));
                });
            })
            ->where(function ($q) use ($term) {
                $q->where('full_name', 'like', "%{$term}%")
                    ->orWhere('alias_name', 'like', "%{$term}%")
                    ->orWhere('client_code', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('national_id', 'like', "%{$term}%")
                    ->orWhereHas('guardians', fn ($gq) => $gq
                        ->where('full_name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%"));
            })
            ->orderBy('full_name')
            ->limit(12)
            ->get();

        return response()->json([
            'ok' => true,
            'clients' => $clients->map(fn (Client $c) => [
                'id' => (int) $c->id,
                'client_code' => (string) $c->client_code,
                'full_name' => (string) $c->full_name,
                'first_name' => (string) ($c->first_name ?? ''),
                'middle_name' => (string) ($c->middle_name ?? ''),
                'last_name' => (string) ($c->last_name ?? ''),
                'alias_name' => (string) ($c->alias_name ?? ''),
                'gender' => (string) ($c->gender ?? ''),
                'phone' => (string) ($c->phone ?? ''),
                'region' => (string) ($c->region ?? ''),
                'status' => (string) $c->status,
                'has_active_admission' => $c->activeAdmission !== null,
                'active_centre' => (string) ($c->activeAdmission?->centre?->name ?? ''),
                'guardian_name' => (string) ($c->primaryGuardian?->full_name ?? ''),
                'guardian_relationship' => (string) ($c->primaryGuardian?->relationship ?? ''),
                'guardian_phone' => (string) ($c->primaryGuardian?->phone ?? ''),
            ])->values(),
        ]);
    }

    public function showIntake(Request $request, AdmissionIntake $intake, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        $hasOperationalAccess = $authz->hasAnyPermission($user, ['reception.manage', 'admissions.manage', 'admissions.approve', 'finance.billing', 'finance.approve']);
        $hasClinicalAccess = $authz->hasAnyPermission($user, ['clinical.doctor', 'clinical.nurse']);
        abort_unless($hasOperationalAccess || $hasClinicalAccess, 403);

        if ($hasOperationalAccess) {
            $scope->assertCanAccessCentre($user, (int) $intake->centre_id);
        } else {
            $authz->assertClinicalCentreScope($user, (int) $intake->centre_id);
        }

        $intake->load([
            'centre:id,code,name',
            'client.primaryGuardian',
            'client.sponsorGuardian',
            'creator:id,name',
            'handedOverBy:id,name',
            'doctorClearer:id,name',
            'recommender:id,name',
            'decider:id,name',
            'admission.bed',
        ]);

        $auditLogs = AuditLog::query()
            ->with('user:id,name')
            ->where('auditable_type', AdmissionIntake::class)
            ->where('auditable_id', $intake->id)
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => (int) $log->id,
                'action' => (string) $log->action,
                'actor' => (string) ($log->user?->name ?? 'System'),
                'created_at' => $log->created_at?->format('d M Y, H:i') ?? '',
            ])
            ->values();

        $c = $intake->client;
        $g = $c?->primaryGuardian;
        $s = $c?->sponsorGuardian;

        return response()->json([
            'ok' => true,
            'intake' => array_merge($this->serializeIntakeSummary($intake), [
                'arrival_mode' => (string) ($intake->arrival_mode ?? 'with_guardian'),
                'referring_institution' => (string) ($intake->referring_institution ?? ''),
                'reason_for_rehab' => (string) ($intake->reason_for_rehab ?? ''),
                'administrative_notes' => (string) ($intake->administrative_notes ?? ''),
                'emergency_notes' => (string) ($intake->emergency_notes ?? ''),
                'handed_over_by' => (string) ($intake->handedOverBy?->name ?? ''),
                'handed_over_at' => $intake->handed_over_at?->format('d M Y, H:i'),
                'doctor_clearance_status' => (string) ($intake->doctor_clearance_status ?? ''),
                'doctor_clearer' => (string) ($intake->doctorClearer?->name ?? ''),
                'recommendation_notes' => (string) ($intake->recommendation_notes ?? ''),
                'recommender' => (string) ($intake->recommender?->name ?? ''),
                'decision_status' => (string) ($intake->decision_status ?? ''),
                'decision_reason' => (string) ($intake->decision_reason ?? ''),
                'decider' => (string) ($intake->decider?->name ?? ''),
                'financial_clearance_status' => (string) ($intake->financial_clearance_status ?? ''),
                'withdrawn_reason' => (string) ($intake->withdrawn_reason ?? ''),
                'client_details' => $c ? [
                    'id' => (int) $c->id,
                    'client_code' => (string) $c->client_code,
                    'first_name' => (string) ($c->first_name ?? ''),
                    'middle_name' => (string) ($c->middle_name ?? ''),
                    'last_name' => (string) ($c->last_name ?? ''),
                    'full_name' => (string) $c->full_name,
                    'alias_name' => (string) ($c->alias_name ?? ''),
                    'gender' => (string) ($c->gender ?? ''),
                    'dob' => $c->dob?->toDateString() ?? '',
                    'phone' => (string) ($c->phone ?? ''),
                    'national_id' => (string) ($c->national_id ?? ''),
                    'region' => (string) ($c->region ?? ''),
                    'district_ward' => (string) ($c->district_ward ?? ''),
                    'home_address' => (string) ($c->home_address ?? ''),
                    'marital_status' => (string) ($c->marital_status ?? ''),
                    'education_level' => (string) ($c->education_level ?? ''),
                    'occupation' => (string) ($c->occupation ?? ''),
                    'referral_source' => (string) ($c->referral_source ?? ''),
                    'primary_substance' => (string) ($c->primary_substance ?? ''),
                    'prior_rehab_history' => (string) ($c->prior_rehab_history ?? ''),
                ] : null,
                'guardian' => $g ? [
                    'full_name' => (string) $g->full_name,
                    'relationship' => (string) ($g->relationship ?? ''),
                    'phone' => (string) ($g->phone ?? ''),
                    'alt_phone' => (string) ($g->alt_phone ?? ''),
                    'email' => (string) ($g->email ?? ''),
                    'street' => (string) ($g->street ?? ''),
                    'district' => (string) ($g->district ?? ''),
                    'region' => (string) ($g->region ?? ''),
                ] : null,
                'sponsor' => $s ? [
                    'full_name' => (string) $s->full_name,
                    'relationship' => (string) ($s->relationship ?? ''),
                    'phone' => (string) ($s->phone ?? ''),
                    'email' => (string) ($s->email ?? ''),
                ] : null,
                'permissions' => [
                    'can_edit' => $intake->isEditableByReception() && $authz->hasPermission($user, 'reception.manage'),
                    'can_emergency' => ! $intake->emergency_flag
                        && ! in_array($intake->intake_stage, AdmissionIntake::TERMINAL_STAGES, true)
                        && $authz->hasAnyPermission($user, ['reception.manage', 'admissions.manage']),
                    'can_recommend' => in_array($intake->intake_stage, [AdmissionIntake::STAGE_CLINICAL_COMPLETED, AdmissionIntake::STAGE_AWAITING_RECOMMENDATION], true)
                        && $authz->hasPermission($user, 'admissions.manage'),
                    'can_decide' => in_array($intake->intake_stage, [AdmissionIntake::STAGE_AWAITING_GM_DECISION, AdmissionIntake::STAGE_AWAITING_RECOMMENDATION, AdmissionIntake::STAGE_CLINICAL_COMPLETED], true)
                        && $authz->hasPermission($user, 'admissions.approve'),
                    'can_withdraw' => ! in_array($intake->intake_stage, AdmissionIntake::TERMINAL_STAGES, true)
                        && $authz->hasAnyPermission($user, ['reception.manage', 'admissions.manage']),
                ],
                'timeline' => $auditLogs,
            ]),
        ]);
    }

    public function storeIntake(Request $request, ResidentialIntakeService $svc): JsonResponse
    {
        $action = (string) $request->input('submit_action', 'draft');
        $isHandover = $action === 'handover';
        $isEmergency = $action === 'emergency';

        $data = $this->validateIntakePayload($request, $isHandover, $isEmergency);

        $intake = $svc->createOrUpdateIntake(
            $request->user(),
            $data,
            null,
            $request->file('photo'),
            $request->file('supporting_documents', []),
            $isHandover
        );

        if ($isEmergency) {
            $reason = trim((string) ($data['emergency_notes'] ?? '')) ?: 'Immediate medical crisis reported at Reception arrival.';
            $svc->triggerEmergencyAlert($request->user(), $intake, $reason);
            $intake->refresh();
        }

        return response()->json([
            'ok' => true,
            'id' => (int) $intake->id,
            'intake_ref' => (string) $intake->intake_ref,
            'intake_stage' => (string) $intake->intake_stage,
            'message' => match (true) {
                $isEmergency => "EMERGENCY ALERT triggered for {$intake->intake_ref}. Clinical Team notified immediately.",
                $isHandover => "Client intake {$intake->intake_ref} handed over to Clinical Team.",
                default => "Draft intake {$intake->intake_ref} saved cleanly.",
            },
        ], 201);
    }

    public function updateIntake(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): JsonResponse
    {
        $action = (string) $request->input('submit_action', 'draft');
        $isHandover = $action === 'handover';
        $isEmergency = $action === 'emergency';

        $data = $this->validateIntakePayload($request, $isHandover, $isEmergency, $intake);

        $updated = $svc->createOrUpdateIntake(
            $request->user(),
            $data,
            $intake,
            $request->file('photo'),
            $request->file('supporting_documents', []),
            $isHandover
        );

        if ($isEmergency) {
            $reason = trim((string) ($data['emergency_notes'] ?? '')) ?: 'Immediate medical crisis reported during Reception screening.';
            $svc->triggerEmergencyAlert($request->user(), $updated, $reason);
            $updated->refresh();
        }

        return response()->json([
            'ok' => true,
            'id' => (int) $updated->id,
            'intake_ref' => (string) $updated->intake_ref,
            'intake_stage' => (string) $updated->intake_stage,
            'message' => match (true) {
                $isEmergency => "EMERGENCY ALERT triggered for {$updated->intake_ref}.",
                $isHandover => "Intake {$updated->intake_ref} handed over to Clinical Team.",
                default => "Draft {$updated->intake_ref} updated.",
            },
        ]);
    }

    public function triggerEmergency(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): JsonResponse
    {
        $data = $request->validate([
            'emergency_notes' => ['required', 'string', 'max:500'],
        ]);

        $svc->triggerEmergencyAlert($request->user(), $intake, $data['emergency_notes']);

        return response()->json([
            'ok' => true,
            'message' => "Emergency Clinical Alert sent for {$intake->intake_ref}.",
        ]);
    }

    public function withdrawIntake(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): JsonResponse
    {
        $data = $request->validate([
            'withdrawn_reason' => ['required', 'string', 'max:500'],
        ]);

        $svc->withdrawIntake($request->user(), $intake, $data['withdrawn_reason']);

        return response()->json([
            'ok' => true,
            'message' => "Intake {$intake->intake_ref} withdrawn.",
        ]);
    }

    public function recommendIntake(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): JsonResponse
    {
        $data = $request->validate([
            'recommendation_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $svc->submitCentreRecommendation($request->user(), $intake, $data['recommendation_notes'] ?? null);

        return response()->json([
            'ok' => true,
            'message' => "Centre recommendation submitted for {$intake->intake_ref}.",
        ]);
    }

    public function decideIntake(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): JsonResponse
    {
        $data = $request->validate([
            'decision_status' => ['required', 'in:approved,pending_assessment,pending_documentation,external_medical_referral,not_approved'],
            'decision_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $svc->recordFinalDecision($request->user(), $intake, $data['decision_status'], $data['decision_reason'] ?? null);

        return response()->json([
            'ok' => true,
            'message' => "Final decision recorded for {$intake->intake_ref}.",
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
            'channel' => ['nullable', 'in:phone,walk_in,family,referral,whatsapp'],
            'client_alias' => ['nullable', 'string', 'max:191'],
            'substance_concern' => ['nullable', 'string', 'max:120'],
            'referral_source' => ['nullable', 'string', 'max:80'],
            'follow_up_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $centreId = $scope->activeFormCentreId($user, isset($data['centre_id']) ? (int) $data['centre_id'] : null);

        $inq = Inquiry::create([
            'ref_code' => 'INQ-'.now()->format('Y').'-'.strtoupper(Str::random(4)),
            'centre_id' => $centreId,
            'caller_name' => trim($data['caller_name']),
            'caller_phone' => trim($data['caller_phone']),
            'relationship' => trim((string) ($data['relationship'] ?? 'Family')),
            'channel' => $data['channel'] ?? 'phone',
            'client_alias' => $data['client_alias'] ?? null,
            'substance_concern' => $data['substance_concern'] ?? 'General Recovery',
            'referral_source' => $data['referral_source'] ?? null,
            'status' => ! empty($data['follow_up_at']) ? 'follow_up' : 'new',
            'follow_up_at' => $data['follow_up_at'] ?? null,
            'handled_by' => $user->id,
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLogger::record('api.reception.inquiry_created', $inq, $centreId);

        return response()->json([
            'ok' => true,
            'id' => (int) $inq->id,
            'ref_code' => (string) $inq->ref_code,
        ], 201);
    }

    public function closeInquiry(Request $request, Inquiry $inquiry, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'reception.manage'), 403);
        $scope->assertCanAccessCentre($user, (int) $inquiry->centre_id);

        $reason = trim((string) $request->input('closed_reason', 'Closed by Reception'));
        $inquiry->update(['status' => 'closed', 'closed_reason' => $reason]);
        AuditLogger::record('api.reception.inquiry_closed', $inquiry, (int) $inquiry->centre_id, null, ['closed_reason' => $reason]);

        return response()->json(['ok' => true, 'message' => "Inquiry {$inquiry->ref_code} closed."]);
    }

    public function readyForBed(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'admissions.manage'), 403);

        $centreIds = $scope->activeScopeCentreIds($user);
        $intakes = AdmissionIntake::with(['client:id,client_code,full_name,gender', 'centre:id,code,name'])
            ->whereIn('centre_id', $centreIds)
            ->whereNull('admission_id')
            ->whereIn('intake_stage', [AdmissionIntake::STAGE_READY_FOR_BED, AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE])
            ->latest('id')
            ->get()
            ->filter(fn (AdmissionIntake $i) => $i->intake_stage === AdmissionIntake::STAGE_READY_FOR_BED || $i->emergency_bypass_approved)
            ->map(fn (AdmissionIntake $i) => [
                'id' => (int) $i->id,
                'intake_ref' => (string) $i->intake_ref,
                'centre_id' => (int) $i->centre_id,
                'centre_code' => (string) ($i->centre?->code ?? '—'),
                'client_id' => (int) $i->client_id,
                'client_code' => (string) ($i->client?->client_code ?? ''),
                'client_name' => (string) ($i->client?->full_name ?? 'Client'),
                'stage_label' => ucwords(str_replace('_', ' ', (string) $i->intake_stage)),
            ])->values();

        $beds = RoomBed::whereIn('centre_id', $centreIds)
            ->where('is_active', true)
            ->where('status', 'available')
            ->orderBy('room_name')
            ->orderBy('bed_label')
            ->get()
            ->map(fn (RoomBed $b) => [
                'id' => (int) $b->id,
                'centre_id' => (int) $b->centre_id,
                'label' => "{$b->room_name} · {$b->bed_label}",
            ])->values();

        return response()->json([
            'ok' => true,
            'ready_intakes' => $intakes,
            'available_beds' => $beds,
        ]);
    }

    public function assignBed(Request $request, CentreScopeService $scope, AuthorizationService $authz, ResidentialIntakeService $intakeSvc): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'admissions.manage'), 403);

        $data = $request->validate([
            'admission_intake_id' => ['required', 'integer', 'exists:admission_intakes,id'],
            'bed_id' => ['required', 'integer', 'exists:rooms_beds,id'],
            'planned_months' => ['nullable', 'integer', 'min:1', 'max:36'],
            'intake_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $admission = DB::transaction(function () use ($data, $user, $scope, $intakeSvc) {
            $intake = AdmissionIntake::with('client')->lockForUpdate()->findOrFail((int) $data['admission_intake_id']);
            $scope->assertCanAccessCentre($user, (int) $intake->centre_id);

            $bed = RoomBed::lockForUpdate()->findOrFail((int) $data['bed_id']);
            $intakeSvc->assertReadyForBedAssignment($intake, $bed, (int) $intake->centre_id);

            $months = (int) ($data['planned_months'] ?? 3);
            $admittedAt = today();

            $adm = Admission::create([
                'admission_code' => 'ADM-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                'client_id' => $intake->client_id,
                'centre_id' => $intake->centre_id,
                'bed_id' => $bed->id,
                'admitted_at' => $admittedAt,
                'expected_discharge_at' => $admittedAt->copy()->addMonths($months),
                'admission_status' => 'active',
                'admitted_by' => $user->id,
                'intake_notes' => $data['intake_notes'] ?? null,
            ]);

            $bed->update(['status' => 'occupied']);
            $intake->client->update(['status' => 'active']);
            $intake->update([
                'admission_id' => $adm->id,
                'intake_stage' => AdmissionIntake::STAGE_ADMITTED,
                'updated_by' => $user->id,
            ]);

            // Match Web AdmissionController: auto-generate initial Kit + Month 1 invoice if Cashier hasn't billed yet
            if ($intake->billing_agreement_id === null) {
                $centre = Centre::findOrFail($intake->centre_id);
                $stayResolved = ServiceTariff::resolveForCentre(
                    $centre->monthlyTariffCode(),
                    $centre->id,
                    $centre->monthlyFallbackFee()
                );
                $kitResolved = ServiceTariff::resolveForCentre('TRF-KIT01', $centre->id, 100000);
                $billingSvc = app(BillingService::class);
                $agreement = ClientBillingAgreement::create([
                    'admission_intake_id' => $intake->id,
                    'client_id' => $intake->client_id,
                    'payer_mode' => 'family',
                    'monthly_agreed_fee' => $stayResolved['price'],
                    'sponsor_monthly_share' => 0,
                    'family_monthly_share' => $stayResolved['price'],
                    'billing_cycle_day' => now()->day,
                    'financial_clearance_status' => 'unpaid',
                    'created_by' => $user->id,
                ]);
                $period = now()->format('Y-m');
                if ($kitResolved['tariff'] && $kitResolved['price'] > 0) {
                    $kitInv = $billingSvc->getOrCreateOpenInvoice($intake->client, $centre->id, $agreement->id, 'family', $period);
                    $billingSvc->postBillItem(
                        $intake->client,
                        $centre->id,
                        $kitResolved['tariff']->name,
                        1,
                        $kitResolved['price'],
                        'admission_kit',
                        $intake->id,
                        $kitResolved['tariff'],
                        $kitInv,
                        $agreement->id
                    );
                }
                $billingSvc->postSplitMonthlyCharge($adm, $agreement, $period, $stayResolved['tariff']);
                $intake->update(['billing_agreement_id' => $agreement->id]);
            }

            AuditLogger::record('api.admission.bed_assigned', $adm, (int) $intake->centre_id);

            return $adm;
        });

        return response()->json([
            'ok' => true,
            'admission_id' => (int) $admission->id,
            'admission_code' => (string) $admission->admission_code,
            'message' => "Bed assigned! Client is now ADMITTED ({$admission->admission_code}).",
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeIntakeSummary(AdmissionIntake $i): array
    {
        return [
            'id' => (int) $i->id,
            'intake_ref' => (string) $i->intake_ref,
            'centre_id' => (int) $i->centre_id,
            'centre_code' => (string) ($i->centre?->code ?? '—'),
            'centre_name' => (string) ($i->centre?->name ?? '—'),
            'client_id' => (int) $i->client_id,
            'client_code' => (string) ($i->client?->client_code ?? ''),
            'client_name' => (string) ($i->client?->full_name ?? 'Client'),
            'client_gender' => (string) ($i->client?->gender ?? ''),
            'client_phone' => (string) ($i->client?->phone ?? ''),
            'guardian_name' => (string) ($i->client?->primaryGuardian?->full_name ?? ''),
            'guardian_phone' => (string) ($i->client?->primaryGuardian?->phone ?? ''),
            'intake_stage' => (string) $i->intake_stage,
            'stage_label' => ucwords(str_replace('_', ' ', (string) $i->intake_stage)),
            'emergency_flag' => (bool) $i->emergency_flag,
            'is_editable' => $i->isEditableByReception(),
            'arrival_at' => $i->arrival_at?->format('d M Y, H:i') ?? '',
            'created_by' => (string) ($i->creator?->name ?? ''),
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function lookupsPayload(): array
    {
        $map = fn (string $group) => SystemLookup::forGroup($group)
            ->map(fn (SystemLookup $s) => $s->label('en'))
            ->filter()
            ->values()
            ->all();

        $substances = SystemLookup::forGroup('substance')
            ->reject(fn ($s) => $s->code === 'polydrug')
            ->map(fn (SystemLookup $s) => $s->label('en'))
            ->filter()
            ->values()
            ->all();

        return [
            'regions' => $map('region') ?: ['Dar es Salaam', 'Arusha', 'Mwanza', 'Dodoma', 'Mbeya', 'Morogoro', 'Tanga', 'Kilimanjaro', 'Zanzibar'],
            'substances' => $substances ?: ['Alcohol', 'Heroin', 'Cannabis / Bhang', 'Cocaine', 'Crystal Meth', 'Prescription Opioids', 'Other'],
            'relationships' => $map('guardian_relationship') ?: ['Father', 'Mother', 'Spouse', 'Sibling', 'Uncle / Aunt', 'Sponsor', 'Friend', 'Other'],
            'referral_sources' => $map('referral_source') ?: ['Family / Relative', 'Walk-In', 'Hospital / Clinic', 'Church / Mosque', 'Police / Court', 'Employer', 'Social Media'],
            'marital_statuses' => $map('marital_status') ?: ['Single', 'Married', 'Divorced', 'Separated', 'Widowed'],
            'education_levels' => $map('education_level') ?: ['Primary', 'Secondary (O-Level)', 'High School (A-Level)', 'Certificate / Diploma', 'University Degree', 'Postgraduate', 'None'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateIntakePayload(Request $request, bool $isHandover, bool $isEmergency, ?AdmissionIntake $existing = null): array
    {
        $isReturning = $existing !== null || $request->filled('existing_client_id');
        $arrivalMode = (string) $request->input('arrival_mode', 'with_guardian');
        $requireGuardian = $isHandover && $arrivalMode === 'with_guardian' && ! $isReturning;

        return $request->validate([
            'existing_client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'inquiry_id' => ['nullable', 'integer', 'exists:inquiries,id'],
            'centre_id' => [$existing ? 'nullable' : 'required', 'integer', 'exists:centres,id'],
            'first_name' => [$isReturning ? 'nullable' : 'required_without:full_name', 'nullable', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => [$isReturning ? 'nullable' : ($isEmergency ? 'nullable' : 'required_without:full_name'), 'nullable', 'string', 'max:80'],
            'full_name' => ['nullable', 'string', 'max:191'],
            'alias_name' => ['nullable', 'string', 'max:120'],
            'gender' => [$isReturning || $isEmergency ? 'nullable' : 'required', 'nullable', 'in:Male,Female'],
            'dob' => ['nullable', 'date', 'before_or_equal:today'],
            'phone' => ['nullable', 'string', 'max:40'],
            'home_phone' => ['nullable', 'string', 'max:40'],
            'secondary_phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:191'],
            'national_id' => ['nullable', 'string', 'max:64'],
            'home_address' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:80'],
            'district_ward' => ['nullable', 'string', 'max:120'],
            'ward' => ['nullable', 'string', 'max:120'],
            'marital_status' => ['nullable', 'string', 'max:40'],
            'education_level' => ['nullable', 'string', 'max:80'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'arrival_at' => ['nullable', 'date'],
            'arrival_mode' => ['required', 'in:with_guardian,institutional_referral,adult_self_referral'],
            'referring_institution' => ['nullable', 'string', 'max:191'],
            'referral_source' => ['nullable', 'string', 'max:80'],
            'reason_for_rehab' => [$isHandover ? 'required' : 'nullable', 'nullable', 'string', 'max:1000'],
            'primary_substance' => [$isHandover ? 'required' : 'nullable', 'nullable', 'string', 'max:120'],
            'prior_rehab_history' => ['nullable', 'string', 'max:1000'],
            'guardian_name' => [$requireGuardian ? 'required' : 'nullable', 'nullable', 'string', 'max:191'],
            'guardian_relationship' => ['nullable', 'string', 'max:80'],
            'guardian_phone' => [$requireGuardian ? 'required' : 'nullable', 'nullable', 'string', 'max:40'],
            'guardian_alt_phone' => ['nullable', 'string', 'max:40'],
            'guardian_email' => ['nullable', 'email', 'max:191'],
            'guardian_street' => ['nullable', 'string', 'max:120'],
            'guardian_district' => ['nullable', 'string', 'max:120'],
            'guardian_region' => ['nullable', 'string', 'max:120'],
            'sponsor_full_name' => ['nullable', 'string', 'max:191'],
            'sponsor_relationship' => ['nullable', 'string', 'max:80'],
            'sponsor_phone' => ['nullable', 'string', 'max:40'],
            'sponsor_email' => ['nullable', 'email', 'max:191'],
            'administrative_notes' => ['nullable', 'string', 'max:1000'],
            'emergency_notes' => [$isEmergency ? 'required' : 'nullable', 'nullable', 'string', 'max:500'],
        ]);
    }
}
