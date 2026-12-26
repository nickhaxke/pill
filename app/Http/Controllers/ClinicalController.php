<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\AppSetting;
use App\Models\Client;
use App\Models\ClientAssessment;
use App\Models\ClinicalBreakGlassGrant;
use App\Models\ClinicalLabRecord;
use App\Models\ClinicalMedicalClosure;
use App\Models\ClinicalReferral;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\MedicalConsultation;
use App\Models\MedicationAdministration;
use App\Models\NursingVital;
use App\Models\OpdConsultation;
use App\Models\Prescription;
use App\Models\ServiceTariff;
use App\Models\SystemLookup;
use App\Models\TherapySession;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\BillingService;
use App\Services\CentreScopeService;
use App\Services\DoctorClinicalService;
use App\Services\InventoryService;
use App\Services\ResidentialIntakeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClinicalController extends Controller
{
    public function doctor(Request $request, CentreScopeService $scope, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.doctor'), 403);

        $clinicalCentreIds = $authz->accessibleClinicalCentreIds($user);
        abort_if(empty($clinicalCentreIds), 403, 'No clinical centre assigned to your account.');
        $accessibleCentres = $scope->accessibleCentres($user)->whereIn('id', $clinicalCentreIds)->values();

        $rawCentreParam = $request->input('centre_id');
        if ($rawCentreParam === 'all' && count($clinicalCentreIds) > 1) {
            $centreId = 0; // All assigned clinical centres
        } elseif (is_numeric($rawCentreParam) && (int) $rawCentreParam > 0) {
            $requestedCentreId = (int) $rawCentreParam;
            $authz->assertClinicalCentreScope($user, $requestedCentreId);
            $centreId = $requestedCentreId;
        } else {
            $sessionCentre = session('active_centre_id');
            if (is_numeric($sessionCentre) && in_array((int) $sessionCentre, $clinicalCentreIds, true)) {
                $centreId = (int) $sessionCentre;
            } elseif (count($clinicalCentreIds) > 1) {
                $centreId = 0; // Default multi-centre doctors to All My Centres so arrivals in any centre are never hidden
            } else {
                $centreId = $clinicalCentreIds[0];
            }
        }

        $scopedCentreIds = $centreId > 0 ? [$centreId] : $clinicalCentreIds;
        $otherCentresPendingArrivalsCount = ($centreId > 0 && count($clinicalCentreIds) > 1)
            ? AdmissionIntake::query()
                ->whereIn('centre_id', array_values(array_diff($clinicalCentreIds, [$centreId])))
                ->whereNull('doctor_cleared_at')
                ->whereIn('intake_stage', [
                    AdmissionIntake::STAGE_EMERGENCY_HOLD,
                    AdmissionIntake::STAGE_AWAITING_CLINICAL,
                    AdmissionIntake::STAGE_CLINICAL_COMPLETED,
                    AdmissionIntake::STAGE_PENDING_ASSESSMENT,
                ])
                ->count()
            : 0;

        $queueFilter = in_array((string) $request->input('filter'), ['all', 'arrivals', 'followups', 'labs'], true)
            ? (string) $request->input('filter')
            : 'all';

        $explicitView = (string) $request->input('view', '');
        $viewMode = match (true) {
            in_array($explicitView, ['attention', 'arrivals', 'all'], true) => $explicitView,
            $queueFilter === 'arrivals' => 'arrivals',
            $request->input('tab') === 'residents' => 'all',
            default => 'attention',
        };

        $explicitTab = in_array((string) $request->input('tab'), ['arrivals', 'residents', 'orders', 'referrals'], true)
            ? (string) $request->input('tab')
            : null;
        $activeTab = $explicitTab ?? 'arrivals';

        $search = trim((string) $request->input('q', ''));
        $obsFilter = trim((string) $request->input('obs', ''));
        $reviewFilter = trim((string) $request->input('review_filter', ''));

        $pushedOpdVisits = OpdConsultation::query()
            ->with(['client.primaryGuardian', 'client.latestAssessment', 'centre'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('requires_doctor_review', true)
            ->whereNotIn('consultation_status', ['waiting_payment', 'converted_to_admission'])
            ->orderByRaw('CASE WHEN doctor_reviewed_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('pushed_to_doctor_at')
            ->get();

        // ONLY arrivals NOT yet assessed/cleared by a Doctor (once assessed, they leave Waiting immediately!)
        $pendingResidentialIntakes = AdmissionIntake::query()
            ->with(['client.primaryGuardian', 'client.latestAssessment', 'client.nursingVitals', 'assessment', 'centre', 'creator'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereNull('doctor_cleared_at')
            ->whereIn('intake_stage', [
                AdmissionIntake::STAGE_EMERGENCY_HOLD,
                AdmissionIntake::STAGE_AWAITING_CLINICAL,
                AdmissionIntake::STAGE_CLINICAL_COMPLETED,
                AdmissionIntake::STAGE_PENDING_ASSESSMENT,
            ])
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('intake_ref', 'like', $like)
                        ->orWhereHas('client', fn ($cq) => $cq->where('full_name', 'like', $like)->orWhere('client_code', 'like', $like));
                });
            })
            ->orderByDesc('emergency_flag')
            ->orderByDesc('arrival_at')
            ->get();

        // Clients placed under Special Observation hold (post Day-1 check, still under Doctor monitoring)
        $observationHoldIntakes = AdmissionIntake::query()
            ->with(['client.primaryGuardian', 'assessment', 'centre'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereNotNull('doctor_cleared_at')
            ->whereNull('admission_id')
            ->where('intake_stage', AdmissionIntake::STAGE_PENDING_ASSESSMENT)
            ->orderByDesc('doctor_cleared_at')
            ->limit(15)
            ->get();

        // Active residents ONLY needing attention: scheduled review this week/overdue, high-watch/detox, abnormal vitals, pending labs, or open referral (OR explicit search!)
        $dueCutoff = today()->addDays(7)->toDateString();
        $attentionAdmissions = Admission::query()
            ->with(['client.latestAssessment', 'bed', 'centre'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('admission_status', 'active')
            ->where(function ($q) use ($dueCutoff, $search) {
                if ($search !== '') {
                    $like = '%'.$search.'%';
                    $q->where('admission_code', 'like', $like)
                        ->orWhereHas('client', fn ($cq) => $cq->where('full_name', 'like', $like)->orWhere('client_code', 'like', $like));
                } else {
                    $q->whereHas('client.medicalConsultations', fn ($mq) => $mq->whereNotNull('follow_up_date')->whereDate('follow_up_date', '<=', $dueCutoff))
                        ->orWhereHas('client.nursingVitals', fn ($vq) => $vq->where('is_abnormal_flagged', true)->whereNull('doctor_reviewed_at'))
                        ->orWhereHas('client.labRecords', fn ($lq) => $lq->whereNull('reviewed_at'))
                        ->orWhereHas('client.latestAssessment', fn ($aq) => $aq->whereIn('observation_status', ['detox_supervision', 'special_observation', 'high_watch']))
                        ->orWhereExists(function ($sub) {
                            $sub->selectRaw('1')
                                ->from('clinical_referrals')
                                ->whereColumn('clinical_referrals.admission_id', 'admissions.id')
                                ->whereIn('clinical_referrals.status', ClinicalReferral::OPEN_STATUSES);
                        });
                }
            })
            ->orderByDesc('updated_at')
            ->limit(30)
            ->get();

        $recentlyClearedIntakes = AdmissionIntake::query()
            ->with(['client:id,client_code,full_name,alias_name', 'centre:id,code,name', 'doctorClearer:id,name'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereNotNull('doctor_cleared_at')
            ->whereIn('intake_stage', [
                AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE,
                AdmissionIntake::STAGE_AWAITING_RECOMMENDATION,
                AdmissionIntake::STAGE_AWAITING_GM_DECISION,
                AdmissionIntake::STAGE_READY_FOR_BED,
                AdmissionIntake::STAGE_ADMITTED,
            ])
            ->where('doctor_cleared_at', '>=', now()->subDays(14))
            ->orderByDesc('doctor_cleared_at')
            ->limit(8)
            ->get();

        $activeAdmissionsQuery = Admission::query()
            ->with(['client.latestAssessment', 'bed', 'centre'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('admission_status', 'active')
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('admission_code', 'like', $like)
                        ->orWhereHas('client', fn ($cq) => $cq->where('full_name', 'like', $like)->orWhere('client_code', 'like', $like));
                });
            })
            ->when($obsFilter !== '', function ($q) use ($obsFilter) {
                $q->whereHas('client.latestAssessment', fn ($aq) => $aq->where('observation_status', $obsFilter));
            })
            ->when($reviewFilter === 'overdue', function ($q) {
                $q->whereHas('client.medicalConsultations', fn ($mq) => $mq->whereNotNull('follow_up_date')->whereDate('follow_up_date', '<', today()));
            })
            ->when($reviewFilter === 'due', function ($q) {
                $q->whereHas('client.medicalConsultations', fn ($mq) => $mq->whereNotNull('follow_up_date')->whereDate('follow_up_date', '<=', today()->addDays(3)));
            })
            ->orderBy('id');

        $activeAdmissions = (clone $activeAdmissionsQuery)->get();
        $activeAdmissionsPaginated = $activeAdmissionsQuery->paginate(15)->withQueryString();

        $selectedIntake = null;
        $selectedOpdVisit = null;
        $selectedClient = null;
        $selectedAdmission = null;
        $clientRelations = ['medicalConsultations.doctor', 'labRecords.reviewer', 'labRecords.orderer', 'prescriptions.doctor', 'prescriptions.inventoryItem', 'nursingVitals.nurse', 'nursingVitals.doctorReviewer', 'primaryGuardian', 'latestAssessment', 'admissions.bed', 'admissions.centre'];

        if ($request->filled('intake_id')) {
            $candidateIntake = AdmissionIntake::with(['client', 'centre', 'assessment', 'creator', 'doctorClearer', 'decider'])->findOrFail((int) $request->input('intake_id'));
            $authz->assertClinicalCentreScope($user, (int) $candidateIntake->centre_id);
            if (in_array((int) $candidateIntake->centre_id, $scopedCentreIds, true)) {
                $selectedIntake = $candidateIntake;
                $selectedClient = Client::with($clientRelations)->findOrFail($selectedIntake->client_id);
            }
        } elseif ($request->filled('admission_id')) {
            $candidateAdm = Admission::with(['client', 'bed', 'centre'])->findOrFail((int) $request->input('admission_id'));
            $authz->assertClinicalCentreScope($user, (int) $candidateAdm->centre_id);
            if (in_array((int) $candidateAdm->centre_id, $scopedCentreIds, true)) {
                $selectedAdmission = $candidateAdm;
                $selectedClient = Client::with($clientRelations)->findOrFail($selectedAdmission->client_id);
            }
        } elseif ($request->filled('opd_id')) {
            $selectedOpdVisit = OpdConsultation::with('client')->findOrFail((int) $request->input('opd_id'));
            $authz->assertClinicalCentreScope($user, (int) $selectedOpdVisit->centre_id);
            $selectedClient = Client::with($clientRelations)->findOrFail($selectedOpdVisit->client_id);
        } elseif ($request->filled('client_id')) {
            $selectedClient = Client::with($clientRelations)->findOrFail((int) $request->input('client_id'));
            $cCentre = $selectedClient->currentCentreId();
            $authz->assertClinicalCentreScope($user, $cCentre);
        }

        // Fallback when nothing selected OR previous selection belonged to another centre after topbar switch
        if (! $selectedIntake && ! $selectedAdmission && ! $selectedOpdVisit && ! $selectedClient) {
            if ($pendingResidentialIntakes->isNotEmpty()) {
                $selectedIntake = $pendingResidentialIntakes->first();
                $selectedClient = Client::with($clientRelations)->find($selectedIntake->client_id);
            } elseif ($observationHoldIntakes->isNotEmpty()) {
                $selectedIntake = $observationHoldIntakes->first();
                $selectedClient = Client::with($clientRelations)->find($selectedIntake->client_id);
            } elseif ($attentionAdmissions->isNotEmpty()) {
                $selectedAdmission = $attentionAdmissions->first();
                $selectedClient = Client::with($clientRelations)->find($selectedAdmission->client_id);
            }
        }

        if (! $selectedAdmission && $selectedClient) {
            $selectedAdmission = $selectedClient->activeAdmission ?? $selectedClient->latestAdmission;
        }

        // Pending results review queue, abnormal vitals, referrals & medical closures for scoped centres
        $pendingLabReviews = ClinicalLabRecord::query()
            ->with(['client', 'orderer', 'uploader'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereNull('reviewed_at')
            ->latest('id')
            ->limit(25)
            ->get();

        $flaggedVitals = NursingVital::query()
            ->with(['client', 'nurse'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('is_abnormal_flagged', true)
            ->whereNull('doctor_reviewed_at')
            ->latest('recorded_at')
            ->limit(20)
            ->get();

        $referrals = ClinicalReferral::query()
            ->with(['client', 'admission', 'intake', 'doctor', 'reassessor'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->latest('id')
            ->paginate(15, ['*'], 'ref_page')
            ->withQueryString();

        $openReferralsCount = ClinicalReferral::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereIn('status', ClinicalReferral::OPEN_STATUSES)
            ->count();

        $medicalClosures = ClinicalMedicalClosure::query()
            ->with(['client', 'admission', 'doctor'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->latest('closed_at')
            ->limit(20)
            ->get();

        $reviewsDueCount = MedicalConsultation::query()
            ->whereIn('centre_id', $scopedCentreIds)
            ->whereNotNull('follow_up_date')
            ->whereDate('follow_up_date', '<=', today()->addDays(3))
            ->whereHas('admission', fn ($q) => $q->where('admission_status', 'active'))
            ->count();

        $kpis = [
            'arrivals_awaiting' => $pendingResidentialIntakes->count(),
            'active_residents' => Admission::whereIn('centre_id', $scopedCentreIds)->where('admission_status', 'active')->count(),
            'pending_actions' => $pendingLabReviews->count() + $flaggedVitals->count() + $openReferralsCount,
            'reviews_due' => $reviewsDueCount,
        ];

        $breakGlassEnabled = AppSetting::getVal('clinical_break_glass_enabled', '0') === '1';
        $specialObsAllowsBed = AppSetting::getVal('clinical_special_observation_allows_bed', '0') === '1';
        $activeBreakGlassGrants = $selectedClient
            ? ClinicalBreakGlassGrant::query()
                ->where('client_id', $selectedClient->id)
                ->where('requested_by', $user->id)
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->latest('id')
                ->get()
            : collect();

        $linkedOpd = $selectedOpdVisit ?? ($selectedAdmission?->opd_consultation_id ? OpdConsultation::find($selectedAdmission->opd_consultation_id) : null);
        $orderedCodes = $linkedOpd?->followup_tests_ordered ?? [];
        $doneLabTypes = $selectedClient ? $selectedClient->labRecords->pluck('test_type')->all() : [];
        $pendingOrderedLabs = collect($orderedCodes)->reject(fn ($code) => in_array($code, $doneLabTypes, true))->values();

        $effectiveCentreId = (int) ($selectedIntake?->centre_id ?? $selectedAdmission?->centre_id ?? ($centreId > 0 ? $centreId : $clinicalCentreIds[0]));
        $labTests = SystemLookup::forGroup('screening_test');
        $pharmacyItems = InventoryItem::query()
            ->where('centre_id', $effectiveCentreId)
            ->where('store_category', 'pharmacy_medical')
            ->where('is_active', true)
            ->orderBy('item_name')
            ->get();

        $chargeableTariffs = ServiceTariff::query()
            ->where('is_active', true)
            ->whereIn('category', ['lab_screening', 'medication'])
            ->get();

        return view('clinical.doctor', compact(
            'accessibleCentres',
            'centreId',
            'otherCentresPendingArrivalsCount',
            'queueFilter',
            'viewMode',
            'activeTab',
            'search',
            'obsFilter',
            'reviewFilter',
            'kpis',
            'pushedOpdVisits',
            'pendingResidentialIntakes',
            'observationHoldIntakes',
            'attentionAdmissions',
            'recentlyClearedIntakes',
            'activeAdmissions',
            'activeAdmissionsPaginated',
            'selectedIntake',
            'selectedOpdVisit',
            'selectedClient',
            'selectedAdmission',
            'pendingOrderedLabs',
            'pendingLabReviews',
            'flaggedVitals',
            'referrals',
            'medicalClosures',
            'breakGlassEnabled',
            'specialObsAllowsBed',
            'activeBreakGlassGrants',
            'labTests',
            'pharmacyItems',
            'chargeableTariffs',
        ));
    }

    public function reviewOpd(Request $request, OpdConsultation $consultation, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.doctor'), 403);
        $authz->assertClinicalCentreScope($user, (int) $consultation->centre_id);

        $data = $request->validate([
            'chief_complaint' => ['required', 'string'],
            'clinical_findings' => ['nullable', 'string'],
            'diagnosis' => ['nullable', 'string', 'max:255'],
            'treatment_plan' => ['nullable', 'string'],
            'doctor_clearance_notes' => ['required', 'string'],
            'outcome' => ['required', 'in:ready_to_admit,outpatient_done'],
        ]);

        MedicalConsultation::create([
            'centre_id' => $consultation->centre_id,
            'opd_consultation_id' => $consultation->id,
            'client_id' => $consultation->client_id,
            'doctor_id' => $user->id,
            'consulted_at' => now(),
            'chief_complaint' => $data['chief_complaint'],
            'clinical_findings' => $data['clinical_findings'] ?? null,
            'diagnosis' => $data['diagnosis'] ?? null,
            'treatment_plan' => $data['treatment_plan'] ?? null,
            'parent_safe_note' => $data['doctor_clearance_notes'],
        ]);

        $consultation->update([
            'doctor_reviewed_at' => now(),
            'doctor_reviewed_by' => $user->id,
            'doctor_clearance_notes' => $data['doctor_clearance_notes'],
            'attending_user_id' => $user->id,
            'consultation_status' => 'completed',
        ]);

        AlertService::notifyLeadershipAndCentreHead(
            (int) $consultation->centre_id,
            'info',
            'doctor_opd_cleared',
            "Doctor Reviewed: {$consultation->visit_no}",
            "{$consultation->client->full_name} cleared by Dr. {$user->name}: {$data['doctor_clearance_notes']}",
            route('reception.index')
        );

        AuditLogger::record('clinical.opd_reviewed', $consultation, (int) $consultation->centre_id, null, [
            'consultation_id' => $consultation->id,
            'reviewed' => true,
        ]);

        return back()->with('success', "Doctor assessment completed for {$consultation->visit_no}.");
    }

    public function storeConsultation(Request $request, DoctorClinicalService $doctorSvc): RedirectResponse
    {
        $data = $request->validate([
            'admission_id' => ['nullable', 'required_without_all:admission_intake_id,opd_consultation_id', 'integer', 'exists:admissions,id'],
            'admission_intake_id' => ['nullable', 'integer', 'exists:admission_intakes,id'],
            'opd_consultation_id' => ['nullable', 'integer', 'exists:opd_consultations,id'],
            'review_date' => ['nullable', 'date'],
            'review_type' => ['nullable', 'in:day1_initial,routine_review,urgent_review,return_assessment,discharge_review'],
            'review_status' => ['nullable', 'in:draft,finalized'],
            'observation_status' => ['nullable', 'in:routine,detox_supervision,special_observation,high_watch'],
            'chief_complaint' => ['required', 'string'],
            'clinical_findings' => ['nullable', 'string'],
            'diagnosis' => ['nullable', 'string', 'max:255'],
            'treatment_plan' => ['nullable', 'string'],
            'hospital_referral_name' => ['nullable', 'string', 'max:191'],
            'parent_safe_note' => ['nullable', 'string'],
            'follow_up_date' => ['nullable', 'date'],
        ]);

        $doctorSvc->recordMedicalReview($request->user(), $data);

        return back()->with('success', 'Doctor clinical review recorded cleanly.');
    }

    public function storeLabRecord(Request $request, BillingService $billing, DoctorClinicalService $doctorSvc): RedirectResponse
    {
        $data = $request->validate([
            'admission_id' => ['nullable', 'required_without_all:admission_intake_id,opd_consultation_id', 'integer', 'exists:admissions,id'],
            'admission_intake_id' => ['nullable', 'integer', 'exists:admission_intakes,id'],
            'opd_consultation_id' => ['nullable', 'integer', 'exists:opd_consultations,id'],
            'test_type' => ['required', 'string', 'max:60'],
            'clinical_indication' => ['nullable', 'string', 'max:500'],
            'collection_status' => ['nullable', 'in:ordered,collected,result_received,cancelled'],
            'result_status' => ['nullable', 'in:pending,normal,abnormal,critical'],
            'facility_name' => ['nullable', 'string', 'max:191'],
            'tested_at' => ['nullable', 'date'],
            'result_summary' => ['nullable', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'post_charge_tariff_id' => ['nullable', 'integer', 'exists:service_tariffs,id'],
        ]);

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('labs', 'local')
            : null;

        $doctorSvc->storeInvestigationOrResult($request->user(), $data, $path, $billing);

        return back()->with('success', 'Laboratory investigation / result saved cleanly.');
    }

    public function reviewLabRecord(Request $request, ClinicalLabRecord $labRecord, DoctorClinicalService $doctorSvc): RedirectResponse
    {
        $data = $request->validate([
            'result_status' => ['required', 'in:normal,abnormal,critical'],
            'result_summary' => ['nullable', 'string', 'max:500'],
            'review_interpretation' => ['required', 'string', 'max:1000'],
            'follow_up_action' => ['nullable', 'string', 'max:500'],
        ]);

        $doctorSvc->reviewLabResult($request->user(), $labRecord, $data);

        return back()->with('success', 'Laboratory result clinically reviewed and signed.');
    }

    public function acknowledgeVital(Request $request, NursingVital $vital, DoctorClinicalService $doctorSvc): RedirectResponse
    {
        $data = $request->validate([
            'doctor_review_note' => ['required', 'string', 'max:500'],
        ]);

        $doctorSvc->acknowledgeVital($request->user(), $vital, $data['doctor_review_note']);

        return back()->with('success', 'Abnormal vital observation reviewed and acknowledged.');
    }

    public function storePrescription(Request $request, BillingService $billing, AuthorizationService $authz, DoctorClinicalService $doctorSvc): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.doctor'), 403);

        $data = $request->validate([
            'admission_id' => ['nullable', 'required_without:admission_intake_id', 'integer', 'exists:admissions,id'],
            'admission_intake_id' => ['nullable', 'integer', 'exists:admission_intakes,id'],
            'inventory_item_id' => ['nullable', 'integer', 'exists:inventory_items,id'],
            'drug_name' => ['required', 'string', 'max:191'],
            'strength' => ['nullable', 'string', 'max:80'],
            'dosage' => ['required', 'string', 'max:80'],
            'qty_per_dose' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'route' => ['required', 'string', 'max:40'],
            'frequency_text' => ['nullable', 'string', 'max:120'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'freq_morning' => ['nullable', 'boolean'],
            'freq_noon' => ['nullable', 'boolean'],
            'freq_evening' => ['nullable', 'boolean'],
            'freq_night' => ['nullable', 'boolean'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'instructions' => ['nullable', 'string', 'max:255'],
            'post_charge_tariff_id' => ['nullable', 'integer', 'exists:service_tariffs,id'],
            'interaction_acknowledge' => ['nullable', 'boolean'],
        ]);

        $admission = ! empty($data['admission_id']) ? Admission::with('client')->findOrFail((int) $data['admission_id']) : null;
        $intake = ! empty($data['admission_intake_id']) ? AdmissionIntake::with('client')->findOrFail((int) $data['admission_intake_id']) : null;
        $client = $admission?->client ?? $intake->client;

        $safetyWarnings = $this->prescriptionSafetyWarnings($client, (string) $data['drug_name'], (int) ($admission?->id ?? 0));
        if ($safetyWarnings !== [] && ! $request->boolean('interaction_acknowledge')) {
            return back()->withInput()->withErrors([
                'interaction_acknowledge' => __('shms.interaction_warning_title').': '.implode(' ', $safetyWarnings).' '.__('shms.interaction_acknowledge'),
            ]);
        }

        $rx = $doctorSvc->createPrescription($user, array_merge($data, [
            'freq_morning' => $request->boolean('freq_morning'),
            'freq_noon' => $request->boolean('freq_noon'),
            'freq_evening' => $request->boolean('freq_evening'),
            'freq_night' => $request->boolean('freq_night'),
        ]), $billing);

        return back()->with('success', "Prescription '{$rx->drug_name}' activated and sent to Nurse MAR Queue.");
    }

    public function discontinuePrescription(Request $request, Prescription $prescription, DoctorClinicalService $doctorSvc): RedirectResponse
    {
        $data = $request->validate([
            'discontinue_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $doctorSvc->discontinuePrescription($request->user(), $prescription, $data['discontinue_reason'] ?? null);

        return back()->with('success', 'Prescription discontinued.');
    }

    public function storeReferral(Request $request, DoctorClinicalService $doctorSvc): RedirectResponse
    {
        $data = $request->validate([
            'admission_id' => ['nullable', 'required_without:admission_intake_id', 'integer', 'exists:admissions,id'],
            'admission_intake_id' => ['nullable', 'integer', 'exists:admission_intakes,id'],
            'destination_hospital' => ['required', 'string', 'max:191'],
            'referral_reason' => ['required', 'string', 'max:500'],
            'clinical_indication' => ['required', 'string', 'max:1000'],
            'referral_date' => ['required', 'date'],
            'accompanying_staff' => ['nullable', 'string', 'max:191'],
        ]);

        $ref = $doctorSvc->createReferral($request->user(), $data);

        return back()->with('success', "External referral {$ref->referral_no} created.");
    }

    public function updateReferralStatus(Request $request, ClinicalReferral $referral, DoctorClinicalService $doctorSvc): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:requested,approved_arranged,sent_to_hospital,admitted_elsewhere,returned_to_centre,reassessed,cancelled,closed'],
            'return_date' => ['nullable', 'date'],
            'return_status' => ['nullable', 'string', 'max:120'],
            'return_assessment' => ['nullable', 'string', 'max:1500'],
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $doctorSvc->transitionReferral($request->user(), $referral, $data);

        return back()->with('success', "Referral {$referral->referral_no} status updated.");
    }

    public function storeMedicalClosure(Request $request, Admission $admission, DoctorClinicalService $doctorSvc): RedirectResponse
    {
        $data = $request->validate([
            'closure_type' => ['required', 'in:medical_discharge,ama,absconded'],
            'condition_at_closure' => ['required', 'string', 'max:255'],
            'clinical_assessment' => ['required', 'string', 'max:2000'],
            'medication_instructions' => ['nullable', 'string', 'max:1500'],
            'follow_up_recommendations' => ['nullable', 'string', 'max:1500'],
            'referral_notes' => ['nullable', 'string', 'max:1000'],
            'guardian_notified' => ['nullable', 'boolean'],
            'guardian_notification_notes' => ['nullable', 'string', 'max:500'],
            'incident_reference' => ['nullable', 'string', 'max:120'],
            'financial_handover_status' => ['nullable', 'in:pending_cashier,notified,cleared,unsettled_departed'],
        ]);

        $doctorSvc->recordMedicalClosure($request->user(), $admission, array_merge($data, [
            'guardian_notified' => $request->boolean('guardian_notified'),
        ]));

        return back()->with('success', 'Medical closure recorded and active prescriptions/MAR reconciled.');
    }

    public function activateBreakGlass(Request $request, Client $client, DoctorClinicalService $doctorSvc): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:60'],
        ]);

        $doctorSvc->activateBreakGlass($request->user(), $client, $data['reason'], (int) ($data['duration_minutes'] ?? 30));

        return back()->with('success', 'Time-limited emergency Break-Glass access activated and logged.');
    }

    public function revokeBreakGlass(Request $request, ClinicalBreakGlassGrant $grant, DoctorClinicalService $doctorSvc): RedirectResponse
    {
        $data = $request->validate([
            'revocation_reason' => ['required', 'string', 'max:500'],
        ]);

        $doctorSvc->revokeBreakGlass($request->user(), $grant, $data['revocation_reason']);

        return back()->with('success', 'Break-Glass access revoked immediately.');
    }

    public function nurse(Request $request, CentreScopeService $scope, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.nurse'), 403);

        $clinicalCentreIds = $authz->accessibleClinicalCentreIds($user);
        abort_if(empty($clinicalCentreIds), 403, 'No clinical centre assigned to your account.');
        $accessibleCentres = $scope->accessibleCentres($user)->whereIn('id', $clinicalCentreIds)->values();
        $requestedCentreId = $request->filled('centre_id') ? (int) $request->input('centre_id') : null;
        if ($requestedCentreId !== null) {
            $authz->assertClinicalCentreScope($user, $requestedCentreId);
            $centreId = $requestedCentreId;
        } else {
            $sessionCentre = session('active_centre_id');
            $centreId = (is_numeric($sessionCentre) && in_array((int) $sessionCentre, $clinicalCentreIds, true))
                ? (int) $sessionCentre
                : $clinicalCentreIds[0];
        }
        $date = $request->input('date', today()->toDateString());
        $slot = in_array($request->input('slot'), ['morning', 'noon', 'evening', 'night'], true)
            ? $request->input('slot')
            : 'morning';
        $viewMode = in_array((string) $request->input('view'), ['mar', 'arrivals', 'residents'], true)
            ? (string) $request->input('view')
            : 'mar';
        $search = trim((string) $request->input('q', ''));

        $slotColumn = "freq_{$slot}";

        $activeRxBase = Prescription::query()
            ->where('centre_id', $centreId)
            ->where('status', 'active')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date);

        $slotCounts = [
            'morning' => (clone $activeRxBase)->where('freq_morning', true)->count(),
            'noon' => (clone $activeRxBase)->where('freq_noon', true)->count(),
            'evening' => (clone $activeRxBase)->where('freq_evening', true)->count(),
            'night' => (clone $activeRxBase)->where('freq_night', true)->count(),
        ];

        $duePrescriptions = (clone $activeRxBase)
            ->with(['client', 'admission.bed', 'doctor'])
            ->where($slotColumn, true)
            ->orderBy('id')
            ->get();

        $administered = MedicationAdministration::query()
            ->where('centre_id', $centreId)
            ->whereDate('scheduled_date', $date)
            ->where('slot', $slot)
            ->get()
            ->keyBy('prescription_id');

        $activeAdmissions = Admission::query()
            ->with(['client', 'bed'])
            ->where('centre_id', $centreId)
            ->where('admission_status', 'active')
            ->orderBy('id')
            ->get();

        $activeAdmissionsPaginated = Admission::query()
            ->with(['client.nursingVitals', 'bed', 'centre'])
            ->where('centre_id', $centreId)
            ->where('admission_status', 'active')
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('admission_code', 'like', $like)
                        ->orWhereHas('client', fn ($cq) => $cq->where('full_name', 'like', $like)->orWhere('client_code', 'like', $like));
                });
            })
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $triageOpdVisits = OpdConsultation::query()
            ->with(['client', 'nursingVitals'])
            ->where('centre_id', $centreId)
            ->whereIn('consultation_status', ['triage_ready', 'in_consultation', 'completed'])
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $pendingResidentialIntakes = AdmissionIntake::query()
            ->with(['client.nursingVitals', 'centre'])
            ->where('centre_id', $centreId)
            ->whereNull('doctor_cleared_at')
            ->whereIn('intake_stage', [
                AdmissionIntake::STAGE_EMERGENCY_HOLD,
                AdmissionIntake::STAGE_AWAITING_CLINICAL,
                AdmissionIntake::STAGE_PENDING_ASSESSMENT,
            ])
            ->orderByDesc('emergency_flag')
            ->orderByDesc('arrival_at')
            ->get();

        $recentVitals = NursingVital::query()
            ->with(['client', 'nurse'])
            ->where('centre_id', $centreId)
            ->orderByDesc('recorded_at')
            ->limit(15)
            ->get();

        $lowStockPharmacy = InventoryItem::query()
            ->where('centre_id', $centreId)
            ->where('store_category', 'pharmacy_medical')
            ->where('is_active', true)
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->orderBy('item_name')
            ->limit(6)
            ->get();

        $expiringPharmacy = InventoryBatch::query()
            ->with('item')
            ->where('centre_id', $centreId)
            ->where('qty_remaining', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
            ->orderBy('expiry_date')
            ->limit(6)
            ->get();

        return view('clinical.nurse', compact(
            'accessibleCentres',
            'centreId',
            'date',
            'slot',
            'viewMode',
            'search',
            'slotCounts',
            'duePrescriptions',
            'administered',
            'activeAdmissions',
            'activeAdmissionsPaginated',
            'triageOpdVisits',
            'pendingResidentialIntakes',
            'recentVitals',
            'lowStockPharmacy',
            'expiringPharmacy',
        ));
    }

    public function storeMar(Request $request, CentreScopeService $scope, InventoryService $invSvc, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.nurse'), 403);

        $data = $request->validate([
            'prescription_id' => ['required', 'integer', 'exists:prescriptions,id'],
            'scheduled_date' => ['required', 'date'],
            'slot' => ['required', 'in:morning,noon,evening,night'],
            'status' => ['required', 'in:given,refused,held,missed'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $rx = Prescription::with(['client', 'inventoryItem'])->findOrFail((int) $data['prescription_id']);
        $authz->assertClinicalCentreScope($user, (int) $rx->centre_id);

        $mar = DB::transaction(function () use ($rx, $data, $user, $invSvc) {
            $existing = MedicationAdministration::query()
                ->where('prescription_id', $rx->id)
                ->whereDate('scheduled_date', $data['scheduled_date'])
                ->where('slot', $data['slot'])
                ->lockForUpdate()
                ->first();

            $deducted = (bool) ($existing?->stock_deducted ?? false);
            if ($data['status'] === 'given' && $rx->inventoryItem && ! $deducted) {
                $invSvc->recordMovement(
                    $rx->inventoryItem,
                    'clinical_issue_out',
                    (float) ($rx->qty_per_dose ?: 1),
                    null,
                    null,
                    null,
                    null,
                    null,
                    "MAR {$data['slot']} ({$rx->client->client_code})"
                );
                $deducted = true;
            }

            if ($existing) {
                $existing->update([
                    'status' => $data['status'],
                    'stock_deducted' => $deducted,
                    'administered_at' => now(),
                    'nurse_id' => $user->id,
                    'note' => $data['note'] ?? null,
                ]);

                return $existing;
            }

            return MedicationAdministration::create([
                'prescription_id' => $rx->id,
                'admission_id' => $rx->admission_id,
                'client_id' => $rx->client_id,
                'centre_id' => $rx->centre_id,
                'scheduled_date' => $data['scheduled_date'],
                'slot' => $data['slot'],
                'status' => $data['status'],
                'stock_deducted' => $deducted,
                'administered_at' => now(),
                'nurse_id' => $user->id,
                'note' => $data['note'] ?? null,
            ]);
        });

        AuditLogger::record('clinical.mar_recorded', $mar, (int) $rx->centre_id, null, [
            'client_id' => $rx->client_id,
            'prescription_id' => $rx->id,
            'slot' => $data['slot'],
            'status' => $data['status'],
        ]);

        return back()->with('success', "MAR updated: {$rx->drug_name} marked as {$data['status']}.");
    }

    public function storeVitals(Request $request, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clinical.nurse'), 403);

        $data = $request->validate([
            'admission_id' => ['nullable', 'required_without_all:admission_intake_id,opd_consultation_id', 'integer', 'exists:admissions,id'],
            'admission_intake_id' => ['nullable', 'integer', 'exists:admission_intakes,id'],
            'opd_consultation_id' => ['nullable', 'integer', 'exists:opd_consultations,id'],
            'bp_systolic' => ['nullable', 'integer', 'min:50', 'max:260'],
            'bp_diastolic' => ['nullable', 'integer', 'min:30', 'max:160'],
            'pulse' => ['nullable', 'integer', 'min:30', 'max:220'],
            'temp_c' => ['nullable', 'numeric', 'min:33', 'max:43'],
            'weight_kg' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'withdrawal_score' => ['nullable', 'integer', 'min:0', 'max:40'],
            'nursing_note' => ['nullable', 'string'],
            'is_abnormal_flagged' => ['nullable', 'boolean'],
        ]);

        $admission = ! empty($data['admission_id']) ? Admission::findOrFail((int) $data['admission_id']) : null;
        $intake = ! empty($data['admission_intake_id']) ? AdmissionIntake::findOrFail((int) $data['admission_intake_id']) : null;
        $opd = ! empty($data['opd_consultation_id']) ? OpdConsultation::findOrFail((int) $data['opd_consultation_id']) : null;

        $centreId = (int) ($admission?->centre_id ?? $intake?->centre_id ?? $opd->centre_id);
        $clientId = (int) ($admission?->client_id ?? $intake?->client_id ?? $opd->client_id);
        $authz->assertClinicalCentreScope($user, $centreId);

        $autoAbnormal = false;
        $sysMax = AppSetting::intVal('vital_alert_bp_sys_max', 160);
        $diaMax = AppSetting::intVal('vital_alert_bp_dia_max', 100);
        $pulseMax = AppSetting::intVal('vital_alert_pulse_max', 115);
        $tempMax = (float) AppSetting::getVal('vital_alert_temp_max', '38.0');
        $withdrawalMin = AppSetting::intVal('vital_alert_withdrawal_min', 15);

        if (
            (! empty($data['bp_systolic']) && (int) $data['bp_systolic'] >= $sysMax)
            || (! empty($data['bp_diastolic']) && (int) $data['bp_diastolic'] >= $diaMax)
            || (! empty($data['pulse']) && (int) $data['pulse'] >= $pulseMax)
            || (! empty($data['temp_c']) && (float) $data['temp_c'] >= $tempMax)
            || (! empty($data['withdrawal_score']) && (int) $data['withdrawal_score'] >= $withdrawalMin)
        ) {
            $autoAbnormal = true;
        }

        $vital = NursingVital::create([
            'centre_id' => $centreId,
            'admission_id' => $admission?->id ?? $intake?->admission_id,
            'admission_intake_id' => $intake?->id,
            'opd_consultation_id' => $opd?->id,
            'client_id' => $clientId,
            'nurse_id' => $user->id,
            'recorded_at' => now(),
            'bp_systolic' => $data['bp_systolic'] ?? null,
            'bp_diastolic' => $data['bp_diastolic'] ?? null,
            'pulse' => $data['pulse'] ?? null,
            'temp_c' => $data['temp_c'] ?? null,
            'weight_kg' => $data['weight_kg'] ?? null,
            'withdrawal_score' => $data['withdrawal_score'] ?? null,
            'nursing_note' => $data['nursing_note'] ?? null,
            'is_abnormal_flagged' => $request->boolean('is_abnormal_flagged') || $autoAbnormal,
        ]);

        AuditLogger::record($opd && ! $admission ? 'clinical.opd_triage_vitals' : 'clinical.vitals_recorded', $vital, $centreId);

        return back()->with('success', 'Client vitals recorded cleanly.');
    }

    public function psychologist(Request $request, CentreScopeService $scope, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($authz->canAccessPsychologyOrCounselling($user), 403);

        $clinicalCentreIds = $authz->accessibleClinicalCentreIds($user);
        abort_if(empty($clinicalCentreIds), 403, 'No clinical centre assigned to your account.');
        $accessibleCentres = $scope->accessibleCentres($user)->whereIn('id', $clinicalCentreIds)->values();
        $rawCentreParam = $request->input('centre_id');
        if ($rawCentreParam === 'all' && count($clinicalCentreIds) > 1) {
            $centreId = 0;
        } elseif (is_numeric($rawCentreParam) && (int) $rawCentreParam > 0) {
            $requestedCentreId = (int) $rawCentreParam;
            $authz->assertClinicalCentreScope($user, $requestedCentreId);
            $centreId = $requestedCentreId;
        } else {
            $sessionCentre = session('active_centre_id');
            if (is_numeric($sessionCentre) && in_array((int) $sessionCentre, $clinicalCentreIds, true)) {
                $centreId = (int) $sessionCentre;
            } elseif (count($clinicalCentreIds) > 1) {
                $centreId = 0;
            } else {
                $centreId = $clinicalCentreIds[0];
            }
        }
        $scopedCentreIds = $centreId > 0 ? [$centreId] : $clinicalCentreIds;

        $viewMode = in_array((string) $request->input('view'), ['attention', 'risk', 'all'], true)
            ? (string) $request->input('view')
            : 'attention';
        $search = trim((string) $request->input('q', ''));

        $activeAdmissions = Admission::query()
            ->with([
                'client.latestAssessment',
                'client.latestTreatmentPlan',
                'client.therapySessions' => fn ($q) => $q->latest('session_date')->latest('id'),
                'bed',
                'centre',
            ])
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('admission_status', 'active')
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('admission_code', 'like', $like)
                        ->orWhereHas('client', fn ($cq) => $cq->where('full_name', 'like', $like)->orWhere('client_code', 'like', $like));
                });
            })
            ->orderBy('id')
            ->get();

        $activeAdmissionsPaginated = Admission::query()
            ->with([
                'client.latestAssessment',
                'client.latestTreatmentPlan',
                'client.therapySessions' => fn ($q) => $q->latest('session_date')->latest('id'),
                'bed',
                'centre',
            ])
            ->whereIn('centre_id', $scopedCentreIds)
            ->where('admission_status', 'active')
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('admission_code', 'like', $like)
                        ->orWhereHas('client', fn ($cq) => $cq->where('full_name', 'like', $like)->orWhere('client_code', 'like', $like));
                });
            })
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $highRiskAdmissions = $activeAdmissions->filter(function (Admission $adm): bool {
            $assess = $adm->client?->latestAssessment;
            $latestSess = $adm->client?->therapySessions?->first();

            return ($assess && ($assess->isHighSuicideRisk() || $assess->isHighWithdrawalRisk()))
                || ($latestSess && strtolower((string) $latestSess->relapse_risk) === 'high');
        })->values();

        $fourteenDaysAgo = now()->subDays(14)->startOfDay();
        $attentionAdmissions = $activeAdmissions->filter(function (Admission $adm) use ($fourteenDaysAgo): bool {
            $assess = $adm->client?->latestAssessment;
            $itp = $adm->client?->latestTreatmentPlan;
            $latestSess = $adm->client?->therapySessions?->first();

            $isHighRisk = ($assess && ($assess->isHighSuicideRisk() || $assess->isHighWithdrawalRisk()))
                || ($latestSess && strtolower((string) $latestSess->relapse_risk) === 'high');
            $missingItp = $itp === null;
            $overdueSession = $latestSess === null || ($latestSess->session_date && $latestSess->session_date->lt($fourteenDaysAgo));

            return $isHighRisk || $missingItp || $overdueSession;
        })->sortByDesc(function (Admission $adm): int {
            $assess = $adm->client?->latestAssessment;
            if ($assess && $assess->isHighSuicideRisk()) {
                return 3;
            }
            $latestSess = $adm->client?->therapySessions?->first();
            if (($assess && $assess->isHighWithdrawalRisk()) || ($latestSess && strtolower((string) $latestSess->relapse_risk) === 'high')) {
                return 2;
            }

            return $adm->client?->latestTreatmentPlan === null ? 1 : 0;
        })->values();

        $explicitClientSelected = $request->filled('client_id');
        $selectedClient = null;
        $clientRelations = ['therapySessions.psychologist', 'latestAssessment'];
        if ($explicitClientSelected) {
            $selectedClient = Client::with($clientRelations)->findOrFail((int) $request->input('client_id'));
            $cCentre = $selectedClient->currentCentreId();
            $authz->assertClinicalCentreScope($user, $cCentre);
        }

        $canConfidential = $authz->canViewConfidentialPsychNotes($user);
        $isCounsellor = ! $canConfidential && ! $authz->hasPermission($user, 'clinical.psychology');

        if ($selectedClient && ! $canConfidential) {
            $selectedClient->therapySessions->each(function ($session) {
                $session->confidential_clinical_notes = null;
            });
        } elseif ($selectedClient && $canConfidential && $selectedClient->therapySessions->isNotEmpty()) {
            AuditLogger::record('clinical.confidential_notes_viewed', $selectedClient, $selectedClient->currentCentreId() ?? $clinicalCentreIds[0], null, [
                'client_id' => $selectedClient->id,
                'source' => 'psychology_workspace',
            ]);
        }

        $selectedAdmission = $selectedClient
            ? ($selectedClient->activeAdmission ?? $selectedClient->latestAdmission)
            : null;

        return view('clinical.psychologist', compact(
            'accessibleCentres',
            'centreId',
            'viewMode',
            'search',
            'activeAdmissions',
            'activeAdmissionsPaginated',
            'highRiskAdmissions',
            'attentionAdmissions',
            'explicitClientSelected',
            'selectedClient',
            'selectedAdmission',
            'canConfidential',
            'isCounsellor',
        ));
    }

    public function storeTherapy(Request $request, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->canAccessPsychologyOrCounselling($user), 403);

        $canConfidential = $authz->canViewConfidentialPsychNotes($user);

        $data = $request->validate([
            'admission_id' => ['required', 'integer', 'exists:admissions,id'],
            'session_date' => ['required', 'date'],
            'mode' => ['required', 'in:individual,group,family'],
            'mood_state' => ['required', 'string', 'max:60'],
            'relapse_risk' => ['required', 'in:low,medium,high'],
            'progress_score' => ['required', 'integer', 'min:1', 'max:5'],
            'triggers_noted' => ['nullable', 'string', 'max:255'],
            'confidential_clinical_notes' => $canConfidential ? ['required', 'string'] : ['nullable', 'string'],
            'parent_safe_summary' => ['required', 'string'],
            'next_goal' => ['nullable', 'string', 'max:255'],
        ]);

        $admission = Admission::with('client')->findOrFail((int) $data['admission_id']);
        $authz->assertClinicalCentreScope($user, (int) $admission->centre_id);

        // Phase 2A Confidentiality Boundary: Only users with explicit clinical.confidential may author
        // confidential psychotherapy notes. Counsellors save non-confidential sessions cleanly.
        $confidentialNotes = $canConfidential ? (string) ($data['confidential_clinical_notes'] ?? '') : '';

        $session = TherapySession::create([
            'centre_id' => $admission->centre_id,
            'admission_id' => $admission->id,
            'client_id' => $admission->client_id,
            'psychologist_id' => $user->id,
            'session_date' => $data['session_date'],
            'mode' => $data['mode'],
            'mood_state' => $data['mood_state'],
            'relapse_risk' => $data['relapse_risk'],
            'progress_score' => (int) $data['progress_score'],
            'triggers_noted' => $data['triggers_noted'] ?? null,
            'confidential_clinical_notes' => $confidentialNotes,
            'parent_safe_summary' => $data['parent_safe_summary'],
            'next_goal' => $data['next_goal'] ?? null,
        ]);

        if ($session->relapse_risk === 'high') {
            AlertService::notifyCentreByPermissions(
                (int) $admission->centre_id,
                ['clinical.doctor', 'clinical.psychology', 'clinical.counselling'],
                'warning',
                'high_relapse_risk',
                "High Relapse Risk Flag: {$admission->client->client_code}",
                "Clinician flagged High Relapse Risk on {$session->session_date->format('Y-m-d')}. Clinical follow-up recommended.",
                route('clients.show', ['client' => $admission->client_id, 'tab' => 'psychology'])
            );
        }

        AuditLogger::record('clinical.therapy_logged', $session, (int) $admission->centre_id, null, [
            'client_id' => $admission->client_id,
            'session_id' => $session->id,
            'mode' => $session->mode,
        ]);

        return back()->with('success', 'Counseling session saved with separated confidential & parent-safe summaries.');
    }

    /**
     * Lightweight clinical safety checks before a prescription is activated.
     *
     * @return array<int, string>
     */
    private function prescriptionSafetyWarnings(Client $client, string $drugName, int $admissionId): array
    {
        $warnings = [];
        $drug = strtolower(trim($drugName));

        foreach (preg_split('/[,;\/]+/', (string) $client->allergies) ?: [] as $allergen) {
            $allergen = strtolower(trim($allergen));
            if (strlen($allergen) >= 3 && str_contains($drug, $allergen)) {
                $warnings[] = __('shms.allergy_conflict', ['drug' => $drugName, 'allergy' => $allergen]);
            }
        }

        $activeNames = Prescription::query()
            ->where('admission_id', $admissionId)
            ->where('status', 'active')
            ->pluck('drug_name')
            ->map(fn ($name) => strtolower((string) $name))
            ->all();

        $interactionPairs = [
            [['tramadol', 'morphine', 'codeine', 'pethidine', 'fentanyl', 'oxycodone', 'methadone'], ['diazepam', 'lorazepam', 'clonazepam', 'alprazolam', 'phenobarbital', 'carbamazepine', 'zolpidem'], 'opioid + sedative (CNS depression)'],
            [['naltrexone'], ['tramadol', 'morphine', 'codeine', 'pethidine', 'fentanyl', 'oxycodone', 'methadone'], 'naltrexone + opioid (precipitated withdrawal)'],
            [['phenelzine', 'tranylcypromine', 'selegiline', 'isocarboxazid'], ['fluoxetine', 'sertraline', 'paroxetine', 'citalopram', 'escitalopram', 'fluvoxamine'], 'MAOI + SSRI (serotonin syndrome)'],
            [['warfarin'], ['ibuprofen', 'diclofenac', 'aspirin', 'naproxen'], 'warfarin + NSAID (bleeding risk)'],
        ];

        foreach ($interactionPairs as [$groupA, $groupB, $label]) {
            $drugInA = collect($groupA)->contains(fn ($k) => str_contains($drug, $k));
            $drugInB = collect($groupB)->contains(fn ($k) => str_contains($drug, $k));
            if (! $drugInA && ! $drugInB) {
                continue;
            }
            foreach ($activeNames as $existing) {
                $existingUpper = strtoupper($existing);
                if ($drugInA && collect($groupB)->contains(fn ($k) => str_contains($existing, $k))) {
                    $warnings[] = __('shms.interaction_warning_body', ['new' => $drugName, 'existing' => $existingUpper])." ({$label})";
                } elseif ($drugInB && collect($groupA)->contains(fn ($k) => str_contains($existing, $k))) {
                    $warnings[] = __('shms.interaction_warning_body', ['new' => $drugName, 'existing' => $existingUpper])." ({$label})";
                }
            }
        }

        return array_values(array_unique($warnings));
    }

    /**
     * Stage 4A: Clinical Team (Nurse / Psychologist / Counsellor / Doctor) intake assessment & emergency acknowledgement.
     */
    public function assessIntake(Request $request, AdmissionIntake $intake, ResidentialIntakeService $svc): RedirectResponse
    {
        $data = $request->validate([
            'withdrawal_risk_level' => ['nullable', 'in:low,moderate,high,severe'],
            'suicide_risk_level' => ['nullable', 'in:none,monitor,high_urgent,incomplete'],
            'clinical_recommendation' => ['required', 'string', 'max:64'],
            'clinical_impression' => ['nullable', 'string', 'max:1000'],
            'emergency_action_status' => ['nullable', 'in:stabilized,external_referral,escalated'],
        ]);

        $svc->recordClinicalAssessment($request->user(), $intake, $data);

        return back()->with('success', "Clinical assessment recorded for {$intake->intake_ref}.");
    }

    /**
     * Stage 4B: SOLE DOCTOR AUTHORITY for Section R Medical Clearance (Draft or Finalize).
     */
    public function doctorClearIntake(Request $request, AdmissionIntake $intake, DoctorClinicalService $doctorSvc): RedirectResponse
    {
        $data = $request->validate([
            'submit_mode' => ['nullable', 'in:draft,finalize'],
            'clearance_status' => ['required', 'in:cleared,special_observation,not_cleared,detox_supervision,hospital_referral,further_assessment'],
            'clearance_summary' => ['required', 'string', 'max:1000'],
            'presenting_problem' => ['nullable', 'string', 'max:1000'],
            'chief_complaint' => ['nullable', 'string', 'max:1000'],
            'clinical_findings' => ['nullable', 'string', 'max:2000'],
            'diagnosis' => ['nullable', 'string', 'max:255'],
            'treatment_plan' => ['nullable', 'string', 'max:2000'],
            'clinical_impression' => ['nullable', 'string', 'max:1000'],
            'withdrawal_risk_level' => ['nullable', 'in:low,moderate,high,severe'],
            'observation_status' => ['nullable', 'in:routine,detox_supervision,special_observation,high_watch'],
            'follow_up_date' => ['nullable', 'date'],
            'bp_systolic' => ['nullable', 'integer', 'min:50', 'max:260'],
            'bp_diastolic' => ['nullable', 'integer', 'min:30', 'max:160'],
            'pulse' => ['nullable', 'integer', 'min:30', 'max:220'],
            'temp_c' => ['nullable', 'numeric', 'min:33', 'max:43'],
            'weight_kg' => ['nullable', 'numeric', 'min:20', 'max:250'],
            'withdrawal_score' => ['nullable', 'integer', 'min:0', 'max:40'],
        ]);

        $updated = $doctorSvc->recordSectionR($request->user(), $intake, $data);

        $isDraft = ($data['submit_mode'] ?? 'finalize') === 'draft';
        $nextDept = $updated->nextResponsibleDepartment();

        if ($isDraft) {
            return back()->with('success', "Section R Day-1 assessment draft saved for {$updated->intake_ref}.");
        }

        // Once finalized, remove client from Waiting Arrivals and return cleanly to the Smart Doctor Queue!
        return redirect()->route('clinical.doctor')->with(
            'success',
            "Section R completed (" . strtoupper(str_replace('_', ' ', (string) $updated->doctor_clearance_status)) . ") for {$updated->client?->full_name} ({$updated->intake_ref}). Next step: {$nextDept}."
        );
    }
}
