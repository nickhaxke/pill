<?php

namespace App\Http\Controllers;

use App\Models\AdmissionIntake;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\BillAdjustment;
use App\Models\Client;
use App\Models\ClientGuardian;
use App\Models\ClientInvoice;
use App\Models\Inquiry;
use App\Models\OpdConsultation;
use App\Models\ServiceTariff;
use App\Models\SystemLookup;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\BillingService;
use App\Services\CentreScopeService;
use App\Services\ResidentialIntakeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReceptionController extends Controller
{
    public function index(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('reception.manage'), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $activeCentre = count($scopedCentreIds) === 1
            ? $accessibleCentres->firstWhere('id', $scopedCentreIds[0])
            : null;

        $requestedTab = (string) $request->input('tab', session('active_tab', 'workspace'));
        if ($requestedTab === 'queue') {
            $requestedTab = 'workspace';
        } elseif ($requestedTab === 'intake') {
            $requestedTab = 'arrival';
        }
        $tab = in_array($requestedTab, ['workspace', 'arrival', 'inquiries'], true) ? $requestedTab : 'workspace';

        // Reception Dashboard KPIs (Maximum 4 KPI cards: Today's Arrivals, In Progress, Completed Handovers, Emergency Alerts)
        $stageCountsRaw = AdmissionIntake::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->selectRaw('intake_stage, COUNT(*) as cnt')
            ->groupBy('intake_stage')
            ->pluck('cnt', 'intake_stage');

        $draftCount = (int) ($stageCountsRaw[AdmissionIntake::STAGE_DRAFT] ?? 0) + (int) ($stageCountsRaw[AdmissionIntake::STAGE_PENDING_DOCUMENTATION] ?? 0);
        $inProgressDownstream = (int) ($stageCountsRaw[AdmissionIntake::STAGE_AWAITING_CLINICAL] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_PENDING_ASSESSMENT] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_CLINICAL_COMPLETED] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_AWAITING_RECOMMENDATION] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_AWAITING_GM_DECISION] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_READY_FOR_BED] ?? 0);
        $emergencyActiveCount = AdmissionIntake::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('emergency_flag', true)
            ->whereNotIn('intake_stage', AdmissionIntake::TERMINAL_STAGES)
            ->count();
        $completedHandoversCount = AdmissionIntake::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereNotNull('handed_over_at')
            ->count();
        $completedClosedCount = (int) ($stageCountsRaw[AdmissionIntake::STAGE_ADMITTED] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_NOT_APPROVED] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_WITHDRAWN] ?? 0)
            + (int) ($stageCountsRaw[AdmissionIntake::STAGE_EXTERNAL_REFERRAL] ?? 0);

        $pipelineCounts = [
            'today' => AdmissionIntake::whereIn('centre_id', $scopedCentreIds)->whereDate('arrival_at', today())->count(),
            'draft' => $draftCount,
            'in_progress' => $draftCount + $inProgressDownstream + (int) ($stageCountsRaw[AdmissionIntake::STAGE_EMERGENCY_HOLD] ?? 0),
            'handed_over' => $inProgressDownstream,
            'completed_handovers' => $completedHandoversCount,
            'completed_closed' => $completedClosedCount,
            'emergency_alerts' => $emergencyActiveCount,
            'new_inquiries' => Inquiry::whereIn('centre_id', $scopedCentreIds)->whereIn('status', ['new', 'follow_up'])->count(),
        ];

        // Screen A: Simplified Reception Queue (4 clean buckets + single search, ZERO clinical PHI loaded)
        $search = trim((string) $request->input('q', ''));
        $stageFilter = (string) $request->input('stage', 'all');
        $sort = 'arrival_at';
        $dir = 'desc';

        $intakes = AdmissionIntake::query()
            ->with(['client:id,client_code,full_name,alias_name,phone,gender', 'client.primaryGuardian:id,client_id,full_name,phone', 'centre:id,code,name', 'creator:id,name'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->when($stageFilter === 'today', fn ($q) => $q->whereDate('arrival_at', today()))
            ->when($stageFilter === 'draft' || $stageFilter === 'needs_action', fn ($q) => $q->whereIn('intake_stage', [AdmissionIntake::STAGE_DRAFT, AdmissionIntake::STAGE_PENDING_DOCUMENTATION]))
            ->when($stageFilter === 'in_progress', fn ($q) => $q->whereIn('intake_stage', [
                AdmissionIntake::STAGE_AWAITING_CLINICAL,
                AdmissionIntake::STAGE_PENDING_ASSESSMENT,
                AdmissionIntake::STAGE_CLINICAL_COMPLETED,
                AdmissionIntake::STAGE_AWAITING_RECOMMENDATION,
                AdmissionIntake::STAGE_AWAITING_GM_DECISION,
                AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE,
                AdmissionIntake::STAGE_READY_FOR_BED,
            ]))
            ->when($stageFilter === 'emergency' || $stageFilter === 'emergency_hold', fn ($q) => $q->where('emergency_flag', true)->whereNotIn('intake_stage', AdmissionIntake::TERMINAL_STAGES))
            ->when($stageFilter === 'completed' || $stageFilter === 'admitted', fn ($q) => $q->whereIn('intake_stage', AdmissionIntake::TERMINAL_STAGES))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('intake_ref', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($cq) use ($search) {
                            $cq->where('full_name', 'like', "%{$search}%")
                                ->orWhere('alias_name', 'like', "%{$search}%")
                                ->orWhere('client_code', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%")
                                ->orWhere('home_phone', 'like', "%{$search}%")
                                ->orWhere('secondary_phone', 'like', "%{$search}%")
                                ->orWhere('national_id', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy($sort, $dir)
            ->paginate(20)
            ->withQueryString();

        // Screen C: Inquiries Register (Separate from active residents)
        $inquiryStatusFilter = (string) $request->input('inq_status', 'all');
        $inquiries = Inquiry::query()
            ->with(['centre:id,code,name', 'handler:id,name', 'convertedIntake:id,intake_ref'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->when($inquiryStatusFilter !== 'all', fn ($q) => $q->where('status', $inquiryStatusFilter))
            ->latest()
            ->paginate(20, ['*'], 'inq_page')
            ->withQueryString();

        // Screen B prefill: Inquiry conversion OR Draft resume OR Existing returning client
        $selectedInquiry = null;
        if ($request->filled('inquiry_id')) {
            $selectedInquiry = Inquiry::whereIn('centre_id', $scopedCentreIds)->find((int) $request->input('inquiry_id'));
            if ($selectedInquiry && $selectedInquiry->status === 'converted') {
                $selectedInquiry = null;
            }
        }

        $resumeIntake = null;
        if ($request->filled('intake_id')) {
            $resumeIntake = AdmissionIntake::with(['client.primaryGuardian', 'client.sponsorGuardian'])
                ->whereIn('centre_id', $scopedCentreIds)
                ->find((int) $request->input('intake_id'));
            if ($resumeIntake && ! $resumeIntake->isEditableByReception()) {
                $resumeIntake = null;
            }
        }

        $selectedReturningClient = null;
        if ($request->filled('client_id') && ! $resumeIntake) {
            $candidate = Client::with(['primaryGuardian', 'sponsorGuardian'])->find((int) $request->input('client_id'));
            if ($candidate) {
                $cCentre = $candidate->currentCentreId();
                if ($cCentre === null || in_array($cCentre, $scopedCentreIds, true) || $user->isGlobalRole()) {
                    $selectedReturningClient = $candidate;
                }
            }
        }

        $lookups = [
            'regions' => SystemLookup::forGroup('region'),
            'substances' => SystemLookup::forGroup('substance')->reject(fn ($s) => $s->code === 'polydrug')->values(),
            'relationships' => SystemLookup::forGroup('guardian_relationship'),
            'referral_sources' => SystemLookup::forGroup('referral_source'),
            'marital_statuses' => SystemLookup::forGroup('marital_status'),
            'education_levels' => SystemLookup::forGroup('education_level'),
        ];

        return view('reception.index', compact(
            'tab',
            'activeCentre',
            'accessibleCentres',
            'pipelineCounts',
            'intakes',
            'inquiries',
            'selectedInquiry',
            'resumeIntake',
            'selectedReturningClient',
            'search',
            'stageFilter',
            'inquiryStatusFilter',
            'lookups',
        ));
    }

    /**
     * Live JSON duplicate detection & returning-client search across all scoped clients.
     */
    public function searchClients(Request $request, CentreScopeService $scope): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('reception.manage'), 403);

        $term = trim((string) $request->input('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $centreIds = $scope->activeScopeCentreIds($user);

        $clients = Client::query()
            ->with(['activeAdmission.centre:id,code,name', 'primaryGuardian:id,client_id,full_name,phone'])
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
                    ->orWhere('home_phone', 'like', "%{$term}%")
                    ->orWhere('secondary_phone', 'like', "%{$term}%")
                    ->orWhere('national_id', 'like', "%{$term}%")
                    ->orWhereHas('guardians', fn ($gq) => $gq
                        ->where('full_name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%"));
            })
            ->orderBy('full_name')
            ->limit(12)
            ->get();

        return response()->json($clients->map(fn (Client $c) => [
            'id' => $c->id,
            'client_code' => $c->client_code,
            'full_name' => $c->full_name,
            'alias_name' => $c->alias_name,
            'gender' => $c->gender,
            'phone' => $c->phone,
            'national_id' => $c->national_id,
            'status' => $c->status,
            'has_active_admission' => $c->activeAdmission !== null,
            'active_centre' => $c->activeAdmission?->centre?->name,
            'guardian_name' => $c->primaryGuardian?->full_name,
            'guardian_phone' => $c->primaryGuardian?->phone,
            'select_url' => route('reception.index', ['tab' => 'arrival', 'client_id' => $c->id]),
        ])->values());
    }

    /**
     * Screen D: Administrative Intake Detail & Timeline (ZERO clinical PHI exposed).
     */
    public function showIntake(Request $request, AdmissionIntake $intake, CentreScopeService $scope, \App\Services\AuthorizationService $authz): View
    {
        $user = $request->user();
        $hasOperationalAccess = $authz->hasAnyPermission($user, ['reception.manage', 'admissions.manage', 'admissions.approve', 'finance.billing', 'finance.approve']);
        $hasClinicalArrivalAccess = $authz->hasAnyPermission($user, ['clinical.doctor', 'clinical.nurse']);
        abort_unless($hasOperationalAccess || $hasClinicalArrivalAccess, 403);

        if ($hasOperationalAccess) {
            $scope->assertCanAccessCentre($user, (int) $intake->centre_id);
        } else {
            $authz->assertClinicalCentreScope($user, (int) $intake->centre_id);
        }

        $intake->load([
            'centre',
            'client.primaryGuardian',
            'client.sponsorGuardian',
            'inquiry',
            'creator',
            'handedOverBy',
            'doctorClearer',
            'recommender',
            'decider',
            'emergencyTriggerer',
            'emergencyResponder',
            'billingAgreement.invoices',
            'cautionDeposit',
            'admission.bed',
        ]);

        // Only non-clinical audit logs for this intake
        $auditLogs = AuditLog::query()
            ->with('user:id,name')
            ->where('auditable_type', AdmissionIntake::class)
            ->where('auditable_id', $intake->id)
            ->latest('id')
            ->limit(30)
            ->get();

        return view('reception.show', compact('intake', 'auditLogs'));
    }

    /**
     * Store new Residential Arrival (Save Draft, Hand Over to Clinical Team, or Immediate Emergency Alert).
     */
    public function storeIntake(Request $request, ResidentialIntakeService $svc): RedirectResponse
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

            return redirect()
                ->route('reception.intakes.show', $intake)
                ->with('success', "EMERGENCY ALERT triggered for {$intake->intake_ref}. Clinical Team notified immediately.");
        }

        if ($isHandover) {
            return redirect()
                ->route('reception.intakes.show', $intake)
                ->with('success', "Intake {$intake->intake_ref} handed over to Clinical Team.");
        }

        return redirect()
            ->route('reception.index', ['tab' => 'workspace', 'stage' => 'draft'])
            ->with('success', "Draft intake {$intake->intake_ref} saved cleanly.");
    }

    /**
     * Update / Resume Draft Residential Intake (blocked once handed to Clinical Team).
     */
    public function updateIntake(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): RedirectResponse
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

            return redirect()
                ->route('reception.intakes.show', $updated)
                ->with('success', "EMERGENCY ALERT triggered for {$updated->intake_ref}. Clinical Team notified.");
        }

        return redirect()
            ->route('reception.intakes.show', $updated)
            ->with('success', $isHandover
                ? "Intake {$updated->intake_ref} handed over to Clinical Team."
                : "Draft {$updated->intake_ref} updated.");
    }

    public function triggerEmergency(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): RedirectResponse
    {
        $data = $request->validate([
            'emergency_notes' => ['required', 'string', 'max:500'],
        ]);

        $svc->triggerEmergencyAlert($request->user(), $intake, $data['emergency_notes']);

        return redirect()
            ->route('reception.intakes.show', $intake)
            ->with('success', "Emergency Clinical Alert sent for {$intake->intake_ref}.");
    }

    public function authorizeEmergencyBypass(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): RedirectResponse
    {
        $data = $request->validate([
            'emergency_bypass_reason' => ['required', 'string', 'max:500'],
        ]);

        $svc->authorizeEmergencyBypass($request->user(), $intake, $data['emergency_bypass_reason']);

        return back()->with('success', "Controlled emergency bypass authorized for {$intake->intake_ref}. Case is ready for urgent bed allocation while Cashier follow-up remains required.");
    }

    public function withdrawIntake(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): RedirectResponse
    {
        $data = $request->validate([
            'withdrawn_reason' => ['required', 'string', 'max:500'],
        ]);

        $svc->withdrawIntake($request->user(), $intake, $data['withdrawn_reason']);

        return redirect()
            ->route('reception.intakes.show', $intake)
            ->with('success', "Intake {$intake->intake_ref} cancelled and archived for audit.");
    }

    public function recommendIntake(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): RedirectResponse
    {
        $data = $request->validate([
            'recommendation_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $svc->submitCentreRecommendation($request->user(), $intake, $data['recommendation_notes'] ?? null);

        return redirect()
            ->route('reception.intakes.show', $intake)
            ->with('success', "Centre operational recommendation submitted for {$intake->intake_ref}. Awaiting General Manager decision.");
    }

    public function decideIntake(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): RedirectResponse
    {
        $data = $request->validate([
            'decision_status' => ['required', 'in:approved,pending_assessment,pending_documentation,external_medical_referral,not_approved'],
            'decision_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $svc->recordFinalDecision($request->user(), $intake, $data['decision_status'], $data['decision_reason'] ?? null);

        return redirect()
            ->route('reception.intakes.show', $intake)
            ->with('success', "Final admission decision recorded for {$intake->intake_ref}.");
    }

    public function storeDocument(Request $request, AdmissionIntake $intake, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasAnyPermission(['reception.manage', 'admissions.manage']), 403);
        $scope->assertCanAccessCentre($user, (int) $intake->centre_id);

        if (! $user->hasPermission('admissions.manage') && ! $intake->isEditableByReception()) {
            abort(403, 'Reception may only upload supporting documents before handover to Clinical.');
        }

        $data = $request->validate([
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'label' => ['required', 'string', 'max:120'],
        ]);

        $file = $request->file('document');
        $docs = $intake->supporting_documents ?? [];
        $docs[] = [
            'path' => $file->store('intakes', 'local'),
            'label' => $data['label'],
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $user->id,
            'uploaded_at' => now()->toIso8601String(),
        ];

        $intake->update(['supporting_documents' => $docs, 'updated_by' => $user->id]);
        AuditLogger::record('intake.document_uploaded', $intake, (int) $intake->centre_id, null, [
            'label' => $data['label'],
            'original_name' => $file->getClientOriginalName(),
        ]);

        return back()->with('success', "Document '{$data['label']}' uploaded securely.");
    }

    public function storeInquiry(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('reception.manage'), 403);

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'caller_name' => ['required', 'string', 'max:191'],
            'caller_phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+\-\s()]{7,25}$/'],
            'relationship' => ['required', 'string', 'max:80'],
            'channel' => ['nullable', 'in:phone,walk_in,family,referral,whatsapp'],
            'client_alias' => ['nullable', 'string', 'max:191'],
            'substance_concern' => ['required', 'string', 'max:120'],
            'referral_source' => ['nullable', 'string', 'max:80'],
            'follow_up_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);

        $inquiry = Inquiry::create([
            'ref_code' => 'INQ-'.now()->format('Y').'-'.strtoupper(Str::random(4)),
            'centre_id' => $centreId,
            'caller_name' => $data['caller_name'],
            'caller_phone' => $data['caller_phone'],
            'relationship' => $data['relationship'],
            'channel' => $data['channel'] ?? 'phone',
            'client_alias' => $data['client_alias'] ?? null,
            'substance_concern' => $data['substance_concern'],
            'referral_source' => $data['referral_source'] ?? null,
            'status' => ! empty($data['follow_up_at']) ? 'follow_up' : 'new',
            'follow_up_at' => $data['follow_up_at'] ?? null,
            'handled_by' => $user->id,
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLogger::record('inquiry.created', $inquiry, $centreId, null, [
            'ref_code' => $inquiry->ref_code,
            'caller' => $inquiry->caller_name,
            'channel' => $inquiry->channel,
        ]);

        return redirect()
            ->route('reception.index', ['tab' => 'inquiries'])
            ->with('success', "Inquiry {$inquiry->ref_code} logged cleanly.");
    }

    public function updateInquiry(Request $request, Inquiry $inquiry, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('reception.manage'), 403);
        $scope->assertCanAccessCentre($user, (int) $inquiry->centre_id);

        if ($inquiry->status === 'converted') {
            abort(422, 'Converted inquiries cannot be edited.');
        }

        $data = $request->validate([
            'status' => ['required', 'in:new,follow_up,closed'],
            'follow_up_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'closed_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $old = $inquiry->only(['status', 'follow_up_at', 'notes']);
        $inquiry->update([
            'status' => $data['status'],
            'follow_up_at' => $data['follow_up_at'] ?? $inquiry->follow_up_at,
            'notes' => $data['notes'] ?? $inquiry->notes,
            'closed_reason' => $data['status'] === 'closed' ? ($data['closed_reason'] ?? 'Closed by Reception') : null,
            'handled_by' => $user->id,
        ]);

        AuditLogger::record('inquiry.updated', $inquiry, (int) $inquiry->centre_id, $old, $inquiry->only(['status', 'follow_up_at']));

        return redirect()
            ->route('reception.index', ['tab' => 'inquiries'])
            ->with('success', "Inquiry {$inquiry->ref_code} updated.");
    }

    public function closeInquiry(Request $request, Inquiry $inquiry, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('reception.manage'), 403);
        $scope->assertCanAccessCentre($user, (int) $inquiry->centre_id);

        $reason = trim((string) $request->input('closed_reason', 'Closed by Reception'));
        $inquiry->update(['status' => 'closed', 'closed_reason' => $reason]);
        AuditLogger::record('inquiry.closed', $inquiry, (int) $inquiry->centre_id, null, ['closed_reason' => $reason]);

        return redirect()
            ->route('reception.index', ['tab' => 'inquiries'])
            ->with('success', "Inquiry {$inquiry->ref_code} closed.");
    }

    /**
     * Reception Operational Reports (Arrivals, Inquiry Conversion, Pending Handovers, Rejections, Emergencies).
     */
    public function reports(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasAnyPermission(['reception.manage', 'admissions.manage', 'admissions.approve', 'reports.executive']), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $dateFrom = trim((string) $request->input('date_from', today()->startOfMonth()->toDateString()));
        $dateTo = trim((string) $request->input('date_to', today()->toDateString()));
        $centreFilter = $request->filled('centre_id') && in_array((int) $request->input('centre_id'), $scopedCentreIds, true)
            ? [(int) $request->input('centre_id')]
            : $scopedCentreIds;
        $modeFilter = (string) $request->input('arrival_mode', 'all');
        $statusFilter = (string) $request->input('stage', 'all');

        $baseIntakes = AdmissionIntake::query()
            ->with(['client:id,client_code,full_name', 'centre:id,code,name', 'creator:id,name'])
            ->whereIn('centre_id', $centreFilter)
            ->whereDate('arrival_at', '>=', $dateFrom)
            ->whereDate('arrival_at', '<=', $dateTo)
            ->when($modeFilter !== 'all', fn ($q) => $q->where('arrival_mode', $modeFilter))
            ->when($statusFilter !== 'all', fn ($q) => $q->where('intake_stage', $statusFilter));

        $intakes = (clone $baseIntakes)->orderByDesc('arrival_at')->get();

        $inquiries = Inquiry::query()
            ->whereIn('centre_id', $centreFilter)
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->get();

        $totalInq = $inquiries->count();
        $convertedInq = $inquiries->where('status', 'converted')->count();

        $returningCount = $intakes->filter(fn (AdmissionIntake $i) => AdmissionIntake::where('client_id', $i->client_id)->where('id', '<', $i->id)->exists()
            || $i->client?->admissions()->where('admitted_at', '<', $i->arrival_at?->toDateString())->exists())->count();

        $avgHandoverMins = (int) round($intakes
            ->filter(fn (AdmissionIntake $i) => $i->handed_over_at !== null && $i->arrival_at !== null)
            ->avg(fn (AdmissionIntake $i) => max(0, $i->arrival_at->diffInMinutes($i->handed_over_at))) ?? 0);

        $summary = [
            'daily_arrivals' => AdmissionIntake::whereIn('centre_id', $centreFilter)->whereDate('arrival_at', today())->count(),
            'weekly_arrivals' => AdmissionIntake::whereIn('centre_id', $centreFilter)->whereDate('arrival_at', '>=', today()->startOfWeek())->count(),
            'monthly_arrivals' => AdmissionIntake::whereIn('centre_id', $centreFilter)->whereDate('arrival_at', '>=', today()->startOfMonth())->count(),
            'period_arrivals' => $intakes->count(),
            'total_inquiries' => $totalInq,
            'converted_inquiries' => $convertedInq,
            'conversion_rate' => $totalInq > 0 ? round(($convertedInq / $totalInq) * 100, 1) : 0.0,
            'returning_clients' => $returningCount,
            'avg_handover_minutes' => $avgHandoverMins,
            'pending_handovers' => $intakes->whereNotIn('intake_stage', AdmissionIntake::TERMINAL_STAGES)->count(),
            'rejected_withdrawn' => $intakes->whereIn('intake_stage', [AdmissionIntake::STAGE_NOT_APPROVED, AdmissionIntake::STAGE_WITHDRAWN])->count(),
            'emergency_alerts' => $intakes->where('emergency_flag', true)->count(),
        ];

        $emergencyList = $intakes->where('emergency_flag', true)->values();
        $rejectedList = $intakes->whereIn('intake_stage', [AdmissionIntake::STAGE_NOT_APPROVED, AdmissionIntake::STAGE_WITHDRAWN, AdmissionIntake::STAGE_EXTERNAL_REFERRAL])->values();

        return view('reception.reports', compact(
            'accessibleCentres',
            'dateFrom',
            'dateTo',
            'modeFilter',
            'statusFilter',
            'summary',
            'intakes',
            'inquiries',
            'emergencyList',
            'rejectedList',
        ));
    }

    /**
     * LEGACY COMPATIBILITY ONLY: Preserved for existing historical OPD tests & records.
     * New residential arrivals MUST use storeIntake() (`POST /reception/intakes`).
     */
    public function storeWalkIn(Request $request, CentreScopeService $scope, BillingService $billingSvc): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('reception.manage'), 403);

        $data = $request->validate([
            'existing_client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'inquiry_id' => ['nullable', 'integer', 'exists:inquiries,id'],
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'first_name' => ['nullable', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'client_name' => ['required_without_all:existing_client_id,first_name', 'nullable', 'string', 'max:191'],
            'alias_name' => ['nullable', 'string', 'max:120'],
            'gender' => ['required_without:existing_client_id', 'nullable', 'in:Male,Female'],
            'dob' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:40'],
            'secondary_phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:191'],
            'national_id' => ['nullable', 'string', 'max:64'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'home_address' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:80'],
            'district_ward' => ['nullable', 'string', 'max:120'],
            'tribe' => ['nullable', 'string', 'max:80'],
            'religion' => ['nullable', 'string', 'max:60'],
            'marital_status' => ['nullable', 'string', 'max:40'],
            'children_count' => ['nullable', 'integer', 'min:0', 'max:30'],
            'education_level' => ['nullable', 'string', 'max:80'],
            'profession' => ['nullable', 'string', 'max:120'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'physical_disability' => ['nullable', 'string', 'max:191'],
            'referral_source' => ['nullable', 'string', 'max:80'],
            'legal_status' => ['nullable', 'string', 'max:80'],
            'criminal_record_flag' => ['nullable', 'boolean'],
            'criminal_record_notes' => ['nullable', 'string', 'max:500'],
            'substance_concern' => ['required_without_all:substances_used,existing_client_id', 'nullable', 'string', 'max:120'],
            'substances_used' => ['required_without_all:substance_concern,existing_client_id', 'nullable', 'array', 'min:1'],
            'substances_used.*' => ['string', 'max:120'],
            'primary_substance_choice' => ['nullable', 'string', 'max:120'],
            'substance_details' => ['nullable', 'array'],
            'secondary_substances' => ['nullable', 'string', 'max:191'],
            'substance_duration' => ['nullable', 'string', 'max:80'],
            'substance_route' => ['nullable', 'string', 'max:60'],
            'substance_frequency' => ['nullable', 'string', 'max:120'],
            'substance_dosage' => ['nullable', 'string', 'max:120'],
            'last_use_date' => ['nullable', 'date'],
            'prior_rehab_history' => ['nullable', 'string'],
            'prior_treatments' => ['nullable', 'array'],
            'relapse_reason' => ['nullable', 'string'],
            'motivation_notes' => ['nullable', 'string'],
            'allergies' => ['nullable', 'string', 'max:255'],
            'chronic_conditions' => ['nullable', 'string', 'max:255'],
            'medical_conditions_profile' => ['nullable', 'array'],
            'caller_name' => ['required_without:existing_client_id', 'nullable', 'string', 'max:191'],
            'caller_phone' => ['required_without:existing_client_id', 'nullable', 'string', 'max:40'],
            'kin_alt_phone' => ['nullable', 'string', 'max:40'],
            'relationship' => ['required_without:existing_client_id', 'nullable', 'string', 'max:80'],
            'guardian_email' => ['nullable', 'email', 'max:191'],
            'kin_street' => ['nullable', 'string', 'max:120'],
            'kin_ward' => ['nullable', 'string', 'max:120'],
            'kin_district' => ['nullable', 'string', 'max:120'],
            'kin_region' => ['nullable', 'string', 'max:120'],
            'sponsor_full_name' => ['nullable', 'string', 'max:191'],
            'sponsor_relationship' => ['nullable', 'string', 'max:80'],
            'sponsor_phone' => ['nullable', 'string', 'max:40'],
            'sponsor_alt_phone' => ['nullable', 'string', 'max:40'],
            'sponsor_email' => ['nullable', 'email', 'max:191'],
            'sponsor_street' => ['nullable', 'string', 'max:120'],
            'sponsor_ward' => ['nullable', 'string', 'max:120'],
            'sponsor_district' => ['nullable', 'string', 'max:120'],
            'sponsor_region' => ['nullable', 'string', 'max:120'],
            'consent_signed' => ['nullable', 'boolean'],
            'recommended_program_months' => ['nullable', 'integer', 'min:1', 'max:36'],
            'consultation_fee_amount' => ['nullable', 'numeric', 'min:0'],
            'collect_fee_now' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'in:cash,mpesa,mixx,airtel,bank'],
            'payment_reference' => ['nullable', 'string', 'max:80'],
            'same_day_tests' => ['nullable', 'array'],
            'followup_tests_ordered' => ['nullable', 'array'],
            'push_to_doctor' => ['nullable', 'boolean'],
            'doctor_push_reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'submit_action' => ['nullable', 'in:queue,admit_now'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);
        $resolved = ServiceTariff::resolveForCentre('TRF-CON01', $centreId, 50000);
        $consultTariff = $resolved['tariff'];
        $fee = array_key_exists('consultation_fee_amount', $data) && $data['consultation_fee_amount'] !== null
            ? (float) $data['consultation_fee_amount']
            : $resolved['price'];

        $collectNow = $request->boolean('collect_fee_now');
        if ($collectNow) {
            abort_unless($user->hasPermission('finance.billing'), 403, 'Payment collection requires finance.billing permission.');
        }

        $isZeroFee = $fee <= 0;
        if ($isZeroFee) {
            abort_unless(
                $user->roleEnum()->canManageGovernance() || $user->hasPermission('finance.approve'),
                403,
                'Only Manager or Top Director may authorize a zero-fee / waived OPD consultation.'
            );
        }

        $pushRequested = $request->boolean('push_to_doctor');
        $consentSigned = $request->boolean('consent_signed');
        $feeCleared = $isZeroFee || $collectNow;
        $photoPath = $request->hasFile('photo') ? $request->file('photo')->store('clients', 'local') : null;

        $existingClient = ! empty($data['existing_client_id']) ? Client::findOrFail((int) $data['existing_client_id']) : null;
        if ($existingClient) {
            $ecCentre = $existingClient->currentCentreId();
            if ($ecCentre !== null) {
                $scope->assertCanAccessCentre($user, $ecCentre);
            } elseif (! $user->isGlobalRole()) {
                abort(403, 'Selected client is outside your centre scope.');
            }
        }

        $selectedSubstances = array_values(array_unique(array_filter($data['substances_used'] ?? [])));
        $primarySubstance = ! empty($selectedSubstances)
            ? ($data['primary_substance_choice'] ?? $selectedSubstances[0])
            : ($data['substance_concern'] ?? ($existingClient?->primary_substance ?: 'Alcohol'));

        $substanceDetails = is_array($data['substance_details'] ?? null) ? $data['substance_details'] : [];
        $substanceProfile = [];
        foreach ($selectedSubstances as $subName) {
            $d = $substanceDetails[$subName] ?? [];
            $substanceProfile[] = [
                'substance' => $subName,
                'route' => $d['route'] ?? ($data['substance_route'] ?? null),
                'onset_age' => $d['onset_age'] ?? null,
                'duration' => $d['duration'] ?? ($data['substance_duration'] ?? null),
                'is_primary' => $subName === $primarySubstance,
            ];
        }
        $secondaryList = array_values(array_filter($selectedSubstances, fn ($s) => $s !== $primarySubstance));
        $secondaryStr = ! empty($secondaryList) ? implode(', ', $secondaryList) : ($data['secondary_substances'] ?? null);
        $primaryDetail = $substanceDetails[$primarySubstance] ?? [];

        $priorTreatments = array_values(array_filter(
            is_array($data['prior_treatments'] ?? null) ? $data['prior_treatments'] : [],
            fn ($row) => is_array($row) && count(array_filter($row, fn ($v) => trim((string) $v) !== '')) > 0
        ));

        $receiptPayment = null;

        $consultation = DB::transaction(function () use (
            $data,
            $centreId,
            $user,
            $fee,
            $isZeroFee,
            $collectNow,
            $feeCleared,
            $pushRequested,
            $consentSigned,
            $photoPath,
            $consultTariff,
            $billingSvc,
            $existingClient,
            $primarySubstance,
            $substanceProfile,
            $secondaryStr,
            $primaryDetail,
            $priorTreatments,
            $request,
            &$receiptPayment
        ) {
            $suffix = strtoupper(Str::random(4));
            $callerName = ($data['caller_name'] ?? null) ?: ($existingClient?->primaryGuardian?->full_name ?: 'Walk-In');
            $callerPhone = ($data['caller_phone'] ?? null) ?: ($existingClient?->primaryGuardian?->phone ?: 'N/A');
            $callerRelation = ($data['relationship'] ?? null) ?: 'Parent / Guardian';

            $nameParts = Client::resolveNameParts(
                $data['first_name'] ?? null,
                $data['middle_name'] ?? null,
                $data['last_name'] ?? null,
                $data['client_name'] ?? $existingClient?->full_name
            );

            $inquiry = null;
            if (! empty($data['inquiry_id'])) {
                $inquiry = Inquiry::find((int) $data['inquiry_id']);
                if ($inquiry) {
                    $inquiry->update([
                        'status' => 'consulted',
                        'handled_by' => $user->id,
                    ]);
                }
            } else {
                $inquiry = Inquiry::create([
                    'ref_code' => 'INQ-'.now()->format('Y').'-'.$suffix,
                    'centre_id' => $centreId,
                    'caller_name' => $callerName,
                    'caller_phone' => $callerPhone,
                    'relationship' => $callerRelation,
                    'client_alias' => ($data['alias_name'] ?? null) ?: $nameParts['full_name'],
                    'substance_concern' => Str::limit($primarySubstance, 115, ''),
                    'status' => 'consulted',
                    'handled_by' => $user->id,
                ]);
            }

            $client = $existingClient ?? Client::create([
                'client_code' => 'SH-OPD-'.now()->format('Y').'-'.$suffix,
                'first_name' => $nameParts['first_name'],
                'middle_name' => $nameParts['middle_name'],
                'last_name' => $nameParts['last_name'],
                'full_name' => $nameParts['full_name'],
                'alias_name' => $data['alias_name'] ?? null,
                'gender' => $data['gender'],
                'dob' => $data['dob'] ?? null,
                'phone' => $data['phone'] ?? null,
                'secondary_phone' => $data['secondary_phone'] ?? null,
                'email' => $data['email'] ?? null,
                'national_id' => $data['national_id'] ?? null,
                'photo_path' => $photoPath,
                'home_address' => $data['home_address'] ?? null,
                'region' => $data['region'] ?? null,
                'district_ward' => $data['district_ward'] ?? null,
                'tribe' => $data['tribe'] ?? null,
                'religion' => $data['religion'] ?? null,
                'marital_status' => $data['marital_status'] ?? null,
                'children_count' => $data['children_count'] ?? null,
                'education_level' => $data['education_level'] ?? null,
                'profession' => $data['profession'] ?? null,
                'occupation' => $data['occupation'] ?? null,
                'physical_disability' => $data['physical_disability'] ?? null,
                'referral_source' => $data['referral_source'] ?? null,
                'legal_status' => $data['legal_status'] ?? null,
                'criminal_record_flag' => $request->boolean('criminal_record_flag'),
                'criminal_record_notes' => $data['criminal_record_notes'] ?? null,
                'primary_substance' => $primarySubstance,
                'secondary_substances' => $secondaryStr,
                'substance_profile' => ! empty($substanceProfile) ? $substanceProfile : null,
                'substance_duration' => $primaryDetail['duration'] ?? ($data['substance_duration'] ?? null),
                'substance_route' => $primaryDetail['route'] ?? ($data['substance_route'] ?? null),
                'substance_frequency' => $data['substance_frequency'] ?? null,
                'substance_dosage' => $data['substance_dosage'] ?? null,
                'last_use_date' => $data['last_use_date'] ?? null,
                'prior_rehab_history' => $data['prior_rehab_history'] ?? null,
                'prior_treatments' => ! empty($priorTreatments) ? $priorTreatments : null,
                'relapse_reason' => $data['relapse_reason'] ?? null,
                'motivation_notes' => $data['motivation_notes'] ?? null,
                'allergies' => $data['allergies'] ?? null,
                'chronic_conditions' => $data['chronic_conditions'] ?? null,
                'medical_conditions_profile' => ! empty($data['medical_conditions_profile']) ? $data['medical_conditions_profile'] : null,
                'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                'emergency_contact_relation' => $data['emergency_contact_relation'] ?? null,
                'consent_signed' => $consentSigned,
                'status' => 'prospect',
                'created_by' => $user->id,
            ]);

            $hasSeparateSponsor = $request->boolean('has_separate_sponsor') || ! empty($data['sponsor_full_name']);
            if (! empty($data['caller_name']) && ! empty($data['caller_phone'])) {
                ClientGuardian::updateOrCreate(
                    ['client_id' => $client->id, 'is_primary' => true],
                    [
                        'role_type' => $hasSeparateSponsor ? 'next_of_kin' : 'both',
                        'full_name' => $data['caller_name'],
                        'relationship' => $callerRelation,
                        'phone' => $data['caller_phone'],
                        'alt_phone' => $data['kin_alt_phone'] ?? null,
                        'email' => $data['guardian_email'] ?? null,
                        'street' => $data['kin_street'] ?? null,
                        'ward' => $data['kin_ward'] ?? null,
                        'district' => $data['kin_district'] ?? null,
                        'region' => $data['kin_region'] ?? null,
                        'can_receive_reports' => true,
                        'can_authorize_discharge' => true,
                    ]
                );
            }

            if ($hasSeparateSponsor && ! empty($data['sponsor_full_name'])) {
                ClientGuardian::updateOrCreate(
                    ['client_id' => $client->id, 'role_type' => 'sponsor'],
                    [
                        'is_primary' => false,
                        'full_name' => $data['sponsor_full_name'],
                        'relationship' => $data['sponsor_relationship'] ?? 'Sponsor',
                        'phone' => $data['sponsor_phone'] ?? $callerPhone,
                        'alt_phone' => $data['sponsor_alt_phone'] ?? null,
                        'email' => $data['sponsor_email'] ?? null,
                        'street' => $data['sponsor_street'] ?? null,
                        'ward' => $data['sponsor_ward'] ?? null,
                        'district' => $data['sponsor_district'] ?? null,
                        'region' => $data['sponsor_region'] ?? null,
                        'can_receive_reports' => true,
                        'can_authorize_discharge' => false,
                    ]
                );
            }

            $visit = OpdConsultation::create([
                'visit_no' => 'OPD-'.now()->format('Y').'-'.$suffix,
                'centre_id' => $centreId,
                'client_id' => $client->id,
                'inquiry_id' => $inquiry?->id,
                'visit_date' => today()->toDateString(),
                'consultation_status' => $feeCleared ? ($pushRequested ? 'in_consultation' : 'triage_ready') : 'waiting_payment',
                'billing_clearance_status' => $isZeroFee ? 'waived' : ($collectNow ? 'paid' : 'unpaid'),
                'consultation_fee_amount' => $fee,
                'recommended_program_months' => $data['recommended_program_months'] ?? AppSetting::intVal('default_intake_months', 3),
                'same_day_tests' => ! empty($data['same_day_tests']) ? $data['same_day_tests'] : null,
                'followup_tests_ordered' => ! empty($data['followup_tests_ordered']) ? $data['followup_tests_ordered'] : null,
                'triage_notes' => $data['notes'] ?? null,
                'requires_doctor_review' => $pushRequested,
                'pushed_to_doctor_at' => ($feeCleared && $pushRequested) ? now() : null,
                'doctor_push_reason' => $data['doctor_push_reason'] ?? null,
                'created_by' => $user->id,
            ]);

            if ($fee > 0) {
                $item = $billingSvc->postBillItem($client, $centreId, $consultTariff?->name ?? 'OPD Consultation', 1, $fee, 'opd_consultation', $visit->id, $consultTariff);
                if ($collectNow) {
                    $receiptPayment = $billingSvc->recordPayment($client, $centreId, $fee, $data['payment_method'] ?? 'cash', $callerName, $item->invoice, $data['payment_reference'] ?? null);
                }
            }

            AuditLogger::record('opd.created', $visit, $centreId, null, [
                'visit_no' => $visit->visit_no,
                'client_id' => $client->id,
                'fee' => $fee,
                'cleared' => $feeCleared,
            ]);

            if ($feeCleared && $pushRequested) {
                AlertService::notifyCentreDoctors(
                    $centreId,
                    "OPD Patient Ready: {$client->full_name}",
                    $data['doctor_push_reason'] ?? "Legacy OPD {$visit->visit_no} pushed to Doctor.",
                    route('clinical.doctor', ['centre_id' => $centreId, 'opd_id' => $visit->id])
                );
            }

            return $visit;
        });

        if (($data['submit_action'] ?? 'queue') === 'admit_now') {
            return redirect()->route('admissions.create', ['opd_id' => $consultation->id]);
        }

        $redirect = redirect()->route('reception.index')
            ->with('active_tab', 'queue')
            ->with('success', "Legacy visit {$consultation->visit_no} recorded.");

        if ($receiptPayment) {
            $redirect->with('receipt_payment_id', $receiptPayment->id);
        }

        return $redirect;
    }

    public function updateConsultationStatus(Request $request, OpdConsultation $consultation, CentreScopeService $scope, BillingService $billingSvc): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('reception.manage'), 403);
        $scope->assertCanAccessCentre($user, (int) $consultation->centre_id);

        $data = $request->validate([
            'action' => ['required', 'in:mark_paid,waive_fee,push_to_doctor,advance_stage'],
            'payment_method' => ['nullable', 'in:cash,mpesa,mixx,airtel,bank'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'doctor_push_reason' => ['nullable', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($data['action'] === 'mark_paid') {
            abort_unless($user->hasPermission('finance.billing'), 403, 'Payment collection requires finance.billing permission.');
            $fee = (float) $consultation->consultation_fee_amount;
            $payment = null;
            if ($fee > 0 && $consultation->billing_clearance_status === 'unpaid') {
                $invoice = ClientInvoice::where('client_id', $consultation->client_id)->whereIn('status', ['draft', 'issued', 'partial'])->latest('id')->first();
                if ($invoice) {
                    $payment = $billingSvc->recordPayment($consultation->client, (int) $consultation->centre_id, $fee, $data['payment_method'] ?? 'cash', $consultation->client->full_name, $invoice, $data['reference_no'] ?? null);
                }
            }
            $updates = [
                'billing_clearance_status' => 'paid',
                'consultation_status' => $consultation->requires_doctor_review ? 'in_consultation' : 'triage_ready',
            ];
            if ($consultation->requires_doctor_review && ! $consultation->pushed_to_doctor_at) {
                $updates['pushed_to_doctor_at'] = now();
            }
            $consultation->update($updates);
            AuditLogger::record('opd.fee_paid', $consultation, (int) $consultation->centre_id, null, ['payment_id' => $payment?->id]);

            if ($consultation->requires_doctor_review) {
                AlertService::notifyCentreDoctors(
                    (int) $consultation->centre_id,
                    "OPD Patient Cleared: {$consultation->client->full_name}",
                    $consultation->doctor_push_reason ?? "Consultation {$consultation->visit_no} cleared for Doctor review.",
                    route('clinical.doctor', ['centre_id' => $consultation->centre_id, 'opd_id' => $consultation->id])
                );
            }

            $resp = back()->with('success', "Fee recorded for {$consultation->visit_no}.");
            if ($payment) {
                $resp->with('receipt_payment_id', $payment->id);
            }

            return $resp;
        }

        if ($data['action'] === 'waive_fee') {
            abort_unless($user->hasPermission('finance.approve'), 403);
            $reason = trim((string) ($data['reason'] ?? ''));
            abort_if($reason === '', 422, 'Waiver reason is mandatory.');
            $openInv = ClientInvoice::where('client_id', $consultation->client_id)->whereIn('status', ['draft', 'issued', 'partial'])->latest('id')->first();
            if ($openInv && $openInv->balanceDue() > 0) {
                BillAdjustment::create([
                    'invoice_id' => $openInv->id,
                    'client_id' => $consultation->client_id,
                    'adjustment_type' => 'waiver',
                    'amount' => $openInv->balanceDue(),
                    'reason' => "OPD Waiver: {$reason}",
                    'status' => 'approved',
                    'requested_by' => $user->id,
                    'approved_by' => $user->id,
                    'approved_at' => now(),
                ]);
                $billingSvc->recalculateInvoice($openInv);
            }
            $consultation->update([
                'billing_clearance_status' => 'waived',
                'consultation_status' => $consultation->requires_doctor_review ? 'in_consultation' : 'triage_ready',
                'pushed_to_doctor_at' => $consultation->requires_doctor_review ? ($consultation->pushed_to_doctor_at ?? now()) : null,
            ]);
            AuditLogger::record('opd.fee_waived', $consultation, (int) $consultation->centre_id, null, ['reason' => $reason], $reason);

            return back()->with('success', "Fee waived for {$consultation->visit_no}.");
        }

        if ($data['action'] === 'push_to_doctor') {
            if (AppSetting::boolVal('enforce_opd_payment_gate', true) && $consultation->billing_clearance_status === 'unpaid') {
                return back()->withErrors(['opd' => 'Consultation fee must be paid or waived before pushing to Doctor.']);
            }
            $consultation->update([
                'requires_doctor_review' => true,
                'pushed_to_doctor_at' => now(),
                'doctor_push_reason' => $data['doctor_push_reason'] ?? $consultation->doctor_push_reason,
                'consultation_status' => 'in_consultation',
            ]);
            AuditLogger::record('opd.pushed_to_doctor', $consultation, (int) $consultation->centre_id);

            return back()->with('success', "{$consultation->visit_no} pushed to Doctor.");
        }

        if (AppSetting::boolVal('enforce_opd_payment_gate', true) && $consultation->billing_clearance_status === 'unpaid') {
            return back()->withErrors(['opd' => 'Consultation fee must be paid or waived before advancing stage.']);
        }

        $consultation->update(['consultation_status' => 'completed']);

        return back()->with('success', "Visit {$consultation->visit_no} updated.");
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
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]{7,25}$/'],
            'home_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]{7,25}$/'],
            'secondary_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]{7,25}$/'],
            'email' => ['nullable', 'email', 'max:191'],
            'national_id' => ['nullable', 'string', 'max:64'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'home_address' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:80'],
            'district_ward' => ['nullable', 'string', 'max:120'],
            'ward' => ['nullable', 'string', 'max:120'],
            'tribe' => ['nullable', 'string', 'max:80'],
            'religion' => ['nullable', 'string', 'max:60'],
            'marital_status' => ['nullable', 'string', 'max:40'],
            'children_count' => ['nullable', 'integer', 'min:0', 'max:30'],
            'education_level' => ['nullable', 'string', 'max:80'],
            'profession' => ['nullable', 'string', 'max:120'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'physical_disability' => ['nullable', 'string', 'max:191'],
            'arrival_at' => ['nullable', 'date'],
            'arrival_mode' => ['required', 'in:with_guardian,institutional_referral,adult_self_referral'],
            'referring_institution' => ['nullable', 'string', 'max:191'],
            'referral_source' => ['nullable', 'string', 'max:80'],
            'reason_for_rehab' => [$isHandover ? 'required' : 'nullable', 'nullable', 'string', 'max:1000'],
            'primary_substance' => [$isHandover ? 'required' : 'nullable', 'nullable', 'string', 'max:120'],
            'prior_rehab_history' => ['nullable', 'string', 'max:1000'],
            'guardian_name' => [$requireGuardian ? 'required' : 'nullable', 'nullable', 'string', 'max:191'],
            'guardian_relationship' => ['nullable', 'string', 'max:80'],
            'guardian_phone' => [$requireGuardian ? 'required' : 'nullable', 'nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]{7,25}$/'],
            'guardian_alt_phone' => ['nullable', 'string', 'max:40'],
            'guardian_email' => ['nullable', 'email', 'max:191'],
            'guardian_street' => ['nullable', 'string', 'max:120'],
            'guardian_ward' => ['nullable', 'string', 'max:120'],
            'guardian_district' => ['nullable', 'string', 'max:120'],
            'guardian_region' => ['nullable', 'string', 'max:120'],
            'sponsor_full_name' => ['nullable', 'string', 'max:191'],
            'sponsor_relationship' => ['nullable', 'string', 'max:80'],
            'sponsor_phone' => ['nullable', 'string', 'max:40'],
            'sponsor_alt_phone' => ['nullable', 'string', 'max:40'],
            'sponsor_email' => ['nullable', 'email', 'max:191'],
            'sponsor_street' => ['nullable', 'string', 'max:120'],
            'sponsor_ward' => ['nullable', 'string', 'max:120'],
            'sponsor_district' => ['nullable', 'string', 'max:120'],
            'sponsor_region' => ['nullable', 'string', 'max:120'],
            'emergency_contact_name' => ['nullable', 'string', 'max:191'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:80'],
            'administrative_notes' => ['nullable', 'string', 'max:1000'],
            'emergency_notes' => [$isEmergency ? 'required' : 'nullable', 'nullable', 'string', 'max:500'],
            'supporting_documents' => ['nullable', 'array', 'max:5'],
            'supporting_documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'document_labels' => ['nullable', 'array'],
            'document_labels.*' => ['nullable', 'string', 'max:120'],
        ]);
    }
}
