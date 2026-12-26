<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\AppSetting;
use App\Models\Client;
use App\Models\ClientBelonging;
use App\Models\ClientGuardian;
use App\Models\ClinicalMedicalClosure;
use App\Models\ClinicalReferral;
use App\Models\InventoryItem;
use App\Models\RoomBed;
use App\Models\SystemLookup;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('clients.view'), 403);

        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $search = trim((string) $request->input('q', ''));
        $statusFilter = (string) $request->input('status', 'all');
        $centreFilter = $request->filled('centre_id') ? (int) $request->input('centre_id') : null;
        if ($centreFilter !== null && in_array($centreFilter, $scopedCentreIds, true)) {
            $filterCentreIds = [$centreFilter];
        } else {
            $centreFilter = null;
            $filterCentreIds = $scopedCentreIds;
        }
        $substanceFilter = trim((string) $request->input('substance', ''));
        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 15;
        }
        $sort = in_array($request->input('sort'), ['client_code', 'full_name', 'balance', 'centre'], true)
            ? $request->input('sort')
            : 'client_code';
        $dir = in_array(strtolower($request->input('dir', 'asc')), ['asc', 'desc'], true)
            ? strtolower($request->input('dir', 'asc'))
            : 'asc';

        $baseScope = Client::query()->where(function ($query) use ($filterCentreIds) {
            $query->whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $filterCentreIds))
                ->orWhereHas('admissionIntakes', fn ($q) => $q->whereIn('centre_id', $filterCentreIds))
                ->orWhereHas('opdConsultations', fn ($q) => $q->whereIn('centre_id', $filterCentreIds));
        });

        $probationCutoff = today()->subDays(89)->toDateString();

        $statusCounts = [
            'all' => (clone $baseScope)->count(),
            'active' => (clone $baseScope)->whereIn('status', ['active', 'admitted'])->count(),
            'probation' => (clone $baseScope)->whereIn('status', ['active', 'admitted'])
                ->whereHas('admissions', fn ($q) => $q->where('admission_status', 'active')->whereDate('admitted_at', '>=', $probationCutoff))
                ->count(),
            'post_90' => (clone $baseScope)->whereIn('status', ['active', 'admitted'])
                ->whereHas('admissions', fn ($q) => $q->where('admission_status', 'active')->whereDate('admitted_at', '<', $probationCutoff))
                ->count(),
            'prospect' => (clone $baseScope)->whereIn('status', ['prospect', 'opd_intake'])->count(),
            'aftercare' => (clone $baseScope)->where('status', 'aftercare')->count(),
            'discharged' => (clone $baseScope)->where('status', 'discharged')->count(),
        ];

        $clients = (clone $baseScope)
            ->with([
                'activeAdmission.centre',
                'activeAdmission.bed',
                'activeAdmission.sessionAttendances',
                'latestAdmission.centre',
                'latestAdmission.bed',
                'latestIntake.centre',
                'primaryGuardian',
                'sponsorGuardian',
                'invoices',
                'opdConsultations',
            ])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('alias_name', 'like', "%{$search}%")
                        ->orWhere('client_code', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('national_id', 'like', "%{$search}%")
                        ->orWhereHas('guardians', function ($gq) use ($search) {
                            $gq->where('full_name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                });
            })
            ->when($statusFilter === 'active', fn ($q) => $q->whereIn('status', ['active', 'admitted']))
            ->when($statusFilter === 'prospect', fn ($q) => $q->whereIn('status', ['prospect', 'opd_intake']))
            ->when($statusFilter === 'probation', function ($q) use ($probationCutoff) {
                $q->whereIn('status', ['active', 'admitted'])
                    ->whereHas('admissions', fn ($aq) => $aq->where('admission_status', 'active')->whereDate('admitted_at', '>=', $probationCutoff));
            })
            ->when($statusFilter === 'post_90', function ($q) use ($probationCutoff) {
                $q->whereIn('status', ['active', 'admitted'])
                    ->whereHas('admissions', fn ($aq) => $aq->where('admission_status', 'active')->whereDate('admitted_at', '<', $probationCutoff));
            })
            ->when(! in_array($statusFilter, ['all', 'active', 'prospect', 'probation', 'post_90'], true), fn ($q) => $q->where('status', $statusFilter))
            ->when($substanceFilter !== '', function ($q) use ($substanceFilter) {
                $q->where(function ($sq) use ($substanceFilter) {
                    $sq->where('primary_substance', 'like', "%{$substanceFilter}%")
                        ->orWhere('secondary_substances', 'like', "%{$substanceFilter}%");
                });
            });

        // Apply sorting directly on the filtered query
        if ($sort === 'client_code') {
            $clients->orderBy('client_code', $dir);
        } elseif ($sort === 'full_name') {
            $clients->orderBy('full_name', $dir);
        } else {
            $clients->orderByDesc('updated_at');
        }

        $clients = $clients
            ->paginate($perPage)
            ->withQueryString();

        $substances = SystemLookup::forGroup('substance')->reject(fn ($s) => $s->code === 'polydrug')->values();
        $authz = app(AuthorizationService::class);
        $canViewClinicalChart = $authz->canViewClinicalChart($user);
        $canViewBillingTab = $authz->hasPermission($user, 'finance.billing');
        $canWriteDailyOps = $authz->hasPermission($user, 'operations.write');
        $canOverrideDailyLock = $authz->hasPermission($user, 'operations.override');
        $canManageAdmissions = $authz->hasPermission($user, 'admissions.manage');
        $canDoctorWorkspace = $authz->hasPermission($user, 'clinical.doctor');

        return view('clients.index', compact(
            'clients',
            'search',
            'statusFilter',
            'centreFilter',
            'substanceFilter',
            'perPage',
            'sort',
            'dir',
            'accessibleCentres',
            'substances',
            'statusCounts',
            'canViewClinicalChart',
            'canViewBillingTab',
            'canManageAdmissions',
            'canDoctorWorkspace',
        ));
    }

    /**
     * Lightweight JSON lookup for the global omni-search dropdown.
     */
    public function lookup(Request $request, CentreScopeService $scope)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('clients.view'), 403);

        $term = trim((string) $request->input('q', ''));
        if (strlen($term) < 2) {
            return response()->json([]);
        }

        $centreIds = $scope->activeScopeCentreIds($user);

        $clients = Client::query()
            ->where(function ($query) use ($centreIds) {
                $query->whereHas('admissions', fn ($q) => $q->whereIn('centre_id', $centreIds))
                    ->orWhereHas('admissionIntakes', fn ($q) => $q->whereIn('centre_id', $centreIds))
                    ->orWhereHas('opdConsultations', fn ($q) => $q->whereIn('centre_id', $centreIds));
            })
            ->where(function ($query) use ($term) {
                $query->where('full_name', 'like', "%{$term}%")
                    ->orWhere('alias_name', 'like', "%{$term}%")
                    ->orWhere('client_code', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('national_id', 'like', "%{$term}%");
            })
            ->orderBy('full_name')
            ->limit(8)
            ->get(['id', 'full_name', 'client_code', 'phone']);

        return response()->json($clients->map(fn (Client $client) => [
            'name' => $client->full_name,
            'code' => $client->client_code,
            'phone' => $client->phone,
            'url' => route('clients.show', $client),
        ])->values());
    }

    public function show(Request $request, Client $client, CentreScopeService $scope, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'clients.view'), 403);

        $clientCentreId = $this->assertClientScope($scope, $user, $client);

        $canViewClinicalChart = $authz->canViewClinicalChart($user);
        $canViewHouseOps = $authz->canViewHouseOps($user);
        $canViewProgramItp = $authz->canViewProgramItp($user);
        $canViewClinical = $canViewClinicalChart;
        $canViewDoctorLabTab = $canViewClinicalChart;
        $hasActiveBreakGlass = $canViewClinicalChart
            && app(\App\Services\DoctorClinicalService::class)->hasActiveBreakGlass($user, $client->id);
        $canViewConfidentialPsych = $authz->canViewConfidentialPsychNotes($user) || $hasActiveBreakGlass;
        $canAccessDoctorWorkspace = $authz->hasPermission($user, 'clinical.doctor');
        $canAccessNurseWorkspace = $authz->hasPermission($user, 'clinical.nurse');
        $canAccessPsychOrCounselling = $authz->canAccessPsychologyOrCounselling($user);
        $canEditItp = $canViewClinicalChart || $authz->canSignProgramItp($user);
        $myItpApprovalSlot = \App\Models\TreatmentPlan::slotForUser($user, $authz);
        $canViewBillingTab = $authz->hasPermission($user, 'finance.billing');
        $canWriteDailyOps = $authz->hasPermission($user, 'operations.write');
        $canOverrideDailyLock = $authz->hasPermission($user, 'operations.override');
        $canManageAdmissions = $authz->hasPermission($user, 'admissions.manage');
        $canApproveAdmissions = $authz->hasPermission($user, 'admissions.approve');
        $canDispatchParentReports = $authz->hasPermission($user, 'reports.parent');

        // Enforce strict clinical centre scope whenever clinical PHI is loaded (global roles cannot bypass)
        if ($canViewClinicalChart && $clientCentreId !== null) {
            $authz->assertClinicalCentreScope($user, $clientCentreId);
        }

        $relations = [
            'guardians',
            'admissions.centre',
            'admissions.bed',
            'admissions.belongings.logger',
            'admissions.transfers.fromCentre',
            'admissions.transfers.toCentre',
            'admissionIntakes.centre',
            'admissionIntakes.creator',
            'admissionIntakes.assessment',
            'admissionIntakes.doctorClearer',
            'opdConsultations.centre',
        ];
        if ($canViewProgramItp) {
            $relations[] = 'latestTreatmentPlan.leadClinician';
        }
        if ($canViewClinicalChart) {
            $relations = array_merge($relations, [
                'prescriptions.doctor',
                'medicationAdministrations.prescription',
                'medicationAdministrations.nurse',
                'nursingVitals.nurse',
                'therapySessions.psychologist',
                'latestAssessment.clearer',
                'latestAssessment.assessor',
                'screeningScores.recorder',
                'medicalConsultations.doctor',
                'labRecords.uploader',
                'labRecords.reviewer',
            ]);
        }
        if ($canViewBillingTab) {
            $relations = array_merge($relations, [
                'admissions.billingAgreement',
                'invoices.items',
                'invoices.adjustments',
                'payments.receiver',
            ]);
        }
        $client->load($relations);

        // Strip confidential psychotherapy notes server-side unless user explicitly holds clinical.confidential
        if ($canViewClinicalChart && ! $canViewConfidentialPsych) {
            $client->therapySessions->each(function ($session) {
                $session->confidential_clinical_notes = null;
            });
        }

        $activeAdmission = $client->activeAdmission ?? $client->latestAdmission;
        $latestIntake = $client->admissionIntakes->first();
        $latestOpd = $client->opdConsultations->first();

        $canSeeOpsRecords = $canViewHouseOps || $canViewClinicalChart;
        $rollCalls = $canSeeOpsRecords
            ? $client->rollCalls()->with('recorder', 'centre')->orderByDesc('roll_date')->orderByDesc('id')->get()
            : collect();
        $sessionAttendances = $canSeeOpsRecords
            ? $client->sessionAttendances()->with('session.centre')->latest('id')->get()
            : collect();
        $incidents = $canSeeOpsRecords
            ? $client->behaviorIncidents()->with(['reporter', 'reviewer', 'centre', 'maintenanceTicket'])->orderByDesc('occurred_at')->get()
            : collect();

        // Unified Chronological Timeline ("Faili Moja") — Strictly permission-separated
        $timeline = collect();

        foreach ($client->admissionIntakes as $ai) {
            $timeline->push([
                'date' => $ai->arrival_at ?? $ai->created_at ?? now(),
                'group' => 'ops',
                'title' => "Admission Case Registered ({$ai->intake_ref})",
                'meta' => ($ai->centre?->name ?? '').' • Status: '.$ai->stageLabel(),
                'body' => 'Registered by '.($ai->creator?->name ?? 'Reception').' • Next: '.$ai->nextResponsibleDepartment(),
                'badge' => 'Reception',
                'color' => $ai->emergency_flag ? 'red' : 'teal',
            ]);
        }

        foreach ($client->admissions as $adm) {
            $timeline->push([
                'date' => $adm->admitted_at->startOfDay(),
                'group' => 'ops',
                'title' => "Admitted to {$adm->centre->name} ({$adm->admission_code})",
                'meta' => 'Bed: '.($adm->bed?->displayLabel() ?? 'Unassigned')." • Planned {$adm->planned_months} mos",
                'body' => $adm->intake_notes ?: 'Formal intake completed.',
                'badge' => 'Admission',
                'color' => 'teal',
            ]);
            if ($adm->actual_discharge_at) {
                $timeline->push([
                    'date' => $adm->actual_discharge_at->endOfDay(),
                    'group' => 'ops',
                    'title' => "Discharged ({$adm->discharge_type})",
                    'meta' => $adm->centre->name,
                    'body' => 'Stay concluded and bed released.',
                    'badge' => 'Discharge',
                    'color' => 'navy',
                ]);
            }
        }

        foreach ($client->opdConsultations as $opd) {
            $timeline->push([
                'date' => $opd->visit_date->startOfDay()->addHours(9),
                'group' => 'ops',
                'title' => "Historical Visit ({$opd->visit_no})",
                'meta' => ($opd->centre?->name ?? '').' • Status: '.strtoupper(str_replace('_', ' ', $opd->consultation_status)),
                'body' => $canViewClinical ? ($opd->doctor_clearance_notes ?: ($opd->triage_notes ?: 'Registered at Reception.')) : 'Registered at Reception.',
                'badge' => 'Reception',
                'color' => 'teal',
            ]);
        }

        if ($canSeeOpsRecords) {
            foreach ($sessionAttendances->take(30) as $att) {
                if (! $att->session) {
                    continue;
                }
                $timeline->push([
                    'date' => $att->session->session_date->setTimeFromTimeString($att->session->start_time.':00'),
                    'group' => 'ops',
                    'title' => "{$att->session->topic} ({$att->session->session_type})",
                    'meta' => "Facilitator: {$att->session->facilitator_name} • Participation: {$att->participation_level}",
                    'body' => $att->attended ? 'Attended full session.' : 'Missed session.',
                    'badge' => 'Session',
                    'color' => $att->attended ? 'emerald' : 'amber',
                ]);
            }

            foreach ($incidents->take(30) as $inc) {
                $timeline->push([
                    'date' => $inc->occurred_at,
                    'group' => 'ops',
                    'title' => $inc->title,
                    'meta' => 'Logged by '.($inc->reporter?->name ?? 'Staff')." • Severity: {$inc->severity}",
                    'body' => $inc->description,
                    'badge' => ucfirst($inc->category),
                    'color' => $inc->severity === 'critical' ? 'red' : ($inc->category === 'milestone' ? 'emerald' : 'amber'),
                ]);
            }
        }

        if ($canViewDoctorLabTab) {
            foreach ($client->medicalConsultations as $mc) {
                $timeline->push([
                    'date' => $mc->consulted_at,
                    'group' => 'clinical',
                    'title' => 'Doctor Consultation: '.($mc->diagnosis ?: 'Clinical Review'),
                    'meta' => 'By '.($mc->doctor?->name ?? 'Doctor'),
                    'body' => $mc->treatment_plan ?: $mc->chief_complaint,
                    'badge' => 'Doctor',
                    'color' => 'teal',
                ]);
            }
        }

        if ($canViewClinical) {
            foreach ($client->nursingVitals->take(20) as $vt) {
                $timeline->push([
                    'date' => $vt->recorded_at,
                    'group' => 'clinical',
                    'title' => "Nursing Vitals: BP {$vt->bp_systolic}/{$vt->bp_diastolic}, Pulse {$vt->pulse}",
                    'meta' => 'By '.($vt->nurse?->name ?? 'Nurse')." • Temp {$vt->temp_c}°C",
                    'body' => $vt->nursing_note ?: 'Vital signs recorded.',
                    'badge' => 'Vitals',
                    'color' => 'teal',
                ]);
            }

            foreach ($client->therapySessions as $ts) {
                $timeline->push([
                    'date' => $ts->session_date->setTime(15, 0),
                    'group' => 'clinical',
                    'title' => ucfirst($ts->mode)." Therapy Session (Score {$ts->progress_score}/5)",
                    'meta' => 'By '.($ts->psychologist?->name ?? 'Psychologist'),
                    'body' => $ts->parent_safe_summary,
                    'badge' => 'Psychology',
                    'color' => 'emerald',
                ]);
            }

            if ($client->latestAssessment) {
                $as = $client->latestAssessment;
                $timeline->push([
                    'date' => $as->updated_at ?? now(),
                    'group' => 'clinical',
                    'title' => 'PIMIFO Assessment — '.$as->clearanceLabel('en'),
                    'meta' => 'Withdrawal: '.strtoupper($as->withdrawal_risk_level).' • Suicide Risk: '.strtoupper($as->suicide_risk_level),
                    'body' => $as->clinical_impression ?: ($as->medical_officer_comments ?: 'Comprehensive clinical & psychosocial assessment updated.'),
                    'badge' => 'PIMIFO',
                    'color' => $as->isHighSuicideRisk() ? 'red' : 'teal',
                ]);
            }

            foreach ($client->screeningScores->take(10) as $sc) {
                $timeline->push([
                    'date' => $sc->screened_at->setTime(11, 0),
                    'group' => 'clinical',
                    'title' => "{$sc->tool_code} Screening: {$sc->score}",
                    'meta' => 'By '.($sc->recorder?->name ?? 'Clinician'),
                    'body' => collect([$sc->interpretation, $sc->action_plan])->filter()->implode(' — ') ?: 'Standardized tool score recorded.',
                    'badge' => $sc->tool_code,
                    'color' => 'teal',
                ]);
            }
        }

        if ($canViewBillingTab) {
            foreach ($client->payments as $pay) {
                $timeline->push([
                    'date' => $pay->paid_at,
                    'group' => 'billing',
                    'title' => 'Payment Received: TZS '.number_format((float) $pay->amount)." ({$pay->receipt_no})",
                    'meta' => strtoupper($pay->payment_method)." • Payer: {$pay->payer_name}",
                    'body' => $pay->reference_no ? "Ref: {$pay->reference_no}" : 'Recorded at counter.',
                    'badge' => 'Billing',
                    'color' => 'emerald',
                ]);
            }
        }

        if ($canSeeOpsRecords) {
            foreach ($rollCalls->take(30) as $rc) {
                $timeline->push([
                    'date' => $rc->roll_date->setTime($rc->shift === 'morning' ? 7 : 20, 0),
                    'group' => 'ops',
                    'title' => ucfirst($rc->shift).' Roll Call: '.strtoupper(str_replace('_', ' ', $rc->status)),
                    'meta' => 'Recorded by '.($rc->recorder?->name ?? 'Supervisor'),
                    'body' => $rc->note ?: 'Daily roll call verification.',
                    'badge' => 'Roll Call',
                    'color' => $rc->status === 'absent_missing' ? 'red' : ($rc->status === 'present' ? 'emerald' : 'amber'),
                ]);
            }
        }

        $timelineFilter = in_array($request->input('tfilter', 'all'), ['all', 'ops', 'clinical', 'billing'], true)
            ? $request->input('tfilter', 'all')
            : 'all';

        $timeline = $timeline
            ->when($timelineFilter !== 'all', fn ($c) => $c->where('group', $timelineFilter))
            ->sortByDesc('date')
            ->values();

        $totalRolls = $rollCalls->count();
        $presentRolls = $rollCalls->where('status', 'present')->count();
        $attendanceRate = $totalRolls > 0 ? (int) round(($presentRolls / $totalRolls) * 100) : 100;
        $balanceDue = $canViewBillingTab ? $client->outstandingBalance() : 0.0;

        $accessibleCentres = $scope->accessibleCentres($user);
        $availableBedsByCentre = $canApproveAdmissions
            ? RoomBed::query()
                ->with('centre')
                ->whereIn('centre_id', $accessibleCentres->pluck('id'))
                ->where('status', 'available')
                ->where('is_active', true)
                ->get()
                ->groupBy('centre_id')
            : collect();

        $defaultTab = ! $canViewClinicalChart && ! $canSeeOpsRecords && $canViewBillingTab ? 'billing' : 'timeline';
        $activeTab = $request->input('tab', $defaultTab);
        if (! $canViewClinicalChart && in_array($activeTab, ['assessment', 'vitals', 'doctor', 'psychology'], true)) {
            abort(403, 'Clinical medical, assessment, vitals and therapy records are restricted to authorized clinical staff.');
        }
        if ($activeTab === 'itp' && ! $canViewProgramItp) {
            abort(403, 'Treatment & Recovery Plan access is restricted.');
        }
        if (! $canSeeOpsRecords && in_array($activeTab, ['sessions', 'behavior'], true)) {
            abort(403, 'House operations attendance and incident logs are restricted.');
        }
        if ($activeTab === 'billing' && ! $canViewBillingTab) {
            abort(403, 'Client billing records are restricted.');
        }
        if ($activeTab === 'psychology' && $canViewClinicalChart && $canViewConfidentialPsych && $client->therapySessions->isNotEmpty()) {
            AuditLogger::record(
                $hasActiveBreakGlass && ! $authz->canViewConfidentialPsychNotes($user)
                    ? 'clinical.break_glass_notes_viewed'
                    : 'clinical.confidential_notes_viewed',
                $client,
                $clientCentreId,
                null,
                [
                    'client_id' => $client->id,
                    'source' => 'client_360_psychology_tab',
                    'break_glass' => $hasActiveBreakGlass && ! $authz->canViewConfidentialPsychNotes($user),
                ]
            );
        }
        $dischargeReasons = SystemLookup::forGroup('discharge_reason');
        $guardianRelationships = SystemLookup::forGroup('guardian_relationship');
        $incidentCategories = SystemLookup::forGroup('incident_category');

        $editLookups = [
            'regions' => SystemLookup::forGroup('region'),
            'tribes' => SystemLookup::forGroup('tribe'),
            'substances' => SystemLookup::forGroup('substance')->reject(fn ($s) => $s->code === 'polydrug')->values(),
            'substance_routes' => SystemLookup::forGroup('substance_route'),
            'marital_statuses' => SystemLookup::forGroup('marital_status'),
            'education_levels' => SystemLookup::forGroup('education_level'),
            'occupations' => SystemLookup::forGroup('occupation'),
            'religions' => SystemLookup::forGroup('religion'),
        ];

        $doctorPendingLabs = $canAccessDoctorWorkspace
            ? $client->labRecords->whereNull('reviewed_at')->values()
            : collect();
        $doctorFlaggedVitals = $canAccessDoctorWorkspace
            ? $client->nursingVitals->where('is_abnormal_flagged', true)->whereNull('doctor_reviewed_at')->values()
            : collect();
        $doctorReferrals = $canAccessDoctorWorkspace
            ? ClinicalReferral::query()->where('client_id', $client->id)->with(['doctor', 'reassessor'])->latest('id')->get()
            : collect();
        $doctorClosures = $canAccessDoctorWorkspace
            ? ClinicalMedicalClosure::query()->where('client_id', $client->id)->with('doctor')->latest('closed_at')->get()
            : collect();
        $doctorPharmacyItems = ($canAccessDoctorWorkspace && $clientCentreId !== null)
            ? InventoryItem::query()
                ->where('centre_id', $clientCentreId)
                ->where('store_category', 'pharmacy_medical')
                ->where('is_active', true)
                ->orderBy('item_name')
                ->get()
            : collect();
        $doctorLabTests = $canAccessDoctorWorkspace ? SystemLookup::forGroup('screening_test') : collect();
        $doctorSpecialObsAllowsBed = AppSetting::getVal('clinical_special_observation_allows_bed', '0') === '1';

        return view('clients.show', compact(
            'client',
            'activeAdmission',
            'latestIntake',
            'latestOpd',
            'timeline',
            'timelineFilter',
            'rollCalls',
            'sessionAttendances',
            'incidents',
            'attendanceRate',
            'balanceDue',
            'accessibleCentres',
            'availableBedsByCentre',
            'activeTab',
            'dischargeReasons',
            'guardianRelationships',
            'incidentCategories',
            'editLookups',
            'canViewClinical',
            'canViewClinicalChart',
            'canViewHouseOps',
            'canViewProgramItp',
            'canViewDoctorLabTab',
            'canViewConfidentialPsych',
            'canAccessDoctorWorkspace',
            'canAccessNurseWorkspace',
            'canAccessPsychOrCounselling',
            'canEditItp',
            'myItpApprovalSlot',
            'canViewBillingTab',
            'canWriteDailyOps',
            'canOverrideDailyLock',
            'canManageAdmissions',
            'canApproveAdmissions',
            'canDispatchParentReports',
            'doctorPendingLabs',
            'doctorFlaggedVitals',
            'doctorReferrals',
            'doctorClosures',
            'doctorPharmacyItems',
            'doctorLabTests',
            'doctorSpecialObsAllowsBed',
        ));
    }

    /** @var array<int, string> */
    private const CLINICAL_PROFILE_FIELDS = [
        'primary_substance',
        'secondary_substances',
        'substance_duration',
        'substance_route',
        'substance_frequency',
        'substance_dosage',
        'last_use_date',
        'prior_rehab_history',
        'relapse_reason',
        'motivation_notes',
        'allergies',
        'chronic_conditions',
        'physical_disability',
        'criminal_record_flag',
        'criminal_record_notes',
    ];

    public function update(Request $request, Client $client, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('admissions.manage'), 403);
        $clientCentreId = $this->assertClientScope($scope, $user, $client);

        $canEditClinicalFields = $authz->canViewClinicalChart($user)
            && $clientCentreId !== null
            && in_array($clientCentreId, $authz->accessibleClinicalCentreIds($user), true);

        if (! $canEditClinicalFields) {
            foreach (self::CLINICAL_PROFILE_FIELDS as $clinicalField) {
                if ($request->exists($clinicalField)) {
                    abort(403, 'Clinical medical and substance fields can only be modified by authorized clinical staff.');
                }
            }
        }

        $rules = [
            'first_name' => ['nullable', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'full_name' => ['required_without:first_name', 'nullable', 'string', 'max:191'],
            'alias_name' => ['nullable', 'string', 'max:120'],
            'gender' => ['required', 'in:Male,Female'],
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
            'emergency_contact_name' => ['nullable', 'string', 'max:191'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:40'],
            'emergency_contact_relation' => ['nullable', 'string', 'max:80'],
            'consent_signed' => ['nullable', 'boolean'],
        ];

        if ($canEditClinicalFields) {
            $rules = array_merge($rules, [
                'physical_disability' => ['nullable', 'string', 'max:191'],
                'criminal_record_flag' => ['nullable', 'boolean'],
                'criminal_record_notes' => ['nullable', 'string', 'max:500'],
                'primary_substance' => ['sometimes', 'required', 'string', 'max:120'],
                'secondary_substances' => ['nullable', 'string', 'max:191'],
                'substance_duration' => ['nullable', 'string', 'max:80'],
                'substance_route' => ['nullable', 'string', 'max:60'],
                'substance_frequency' => ['nullable', 'string', 'max:120'],
                'substance_dosage' => ['nullable', 'string', 'max:120'],
                'last_use_date' => ['nullable', 'date'],
                'prior_rehab_history' => ['nullable', 'string'],
                'relapse_reason' => ['nullable', 'string'],
                'motivation_notes' => ['nullable', 'string'],
                'allergies' => ['nullable', 'string', 'max:255'],
                'chronic_conditions' => ['nullable', 'string', 'max:255'],
            ]);
        }

        $data = $request->validate($rules);

        $old = $client->only(['full_name', 'phone', 'national_id', 'consent_signed']);

        $nameParts = Client::resolveNameParts(
            $data['first_name'] ?? null,
            $data['middle_name'] ?? null,
            $data['last_name'] ?? null,
            $data['full_name'] ?? $client->full_name
        );

        $payload = array_merge(collect($data)->except(['photo', 'consent_signed', 'criminal_record_flag'])->all(), $nameParts);
        $payload['consent_signed'] = $request->boolean('consent_signed');
        if ($canEditClinicalFields && $request->has('criminal_record_flag')) {
            $payload['criminal_record_flag'] = $request->boolean('criminal_record_flag');
        }
        if (! $canEditClinicalFields) {
            $payload = collect($payload)->except(self::CLINICAL_PROFILE_FIELDS)->all();
        }

        if ($request->hasFile('photo')) {
            $payload['photo_path'] = $request->file('photo')->store('clients', 'local');
        }

        $clinicalChanged = $canEditClinicalFields && collect(self::CLINICAL_PROFILE_FIELDS)
            ->contains(fn (string $f) => array_key_exists($f, $payload));

        $client->update($payload);

        $newAudit = $client->only(['full_name', 'phone', 'national_id', 'consent_signed']);
        if ($clinicalChanged) {
            $newAudit['clinical_profile_updated'] = true;
        }

        AuditLogger::record(
            'client.updated',
            $client,
            $clientCentreId,
            $old,
            $newAudit
        );

        return back()->with('success', "Client master file ({$client->client_code}) updated.");
    }

    public function storeGuardian(Request $request, Client $client, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('admissions.manage'), 403);
        $clientCentreId = $this->assertClientScope($scope, $user, $client);

        $data = $request->validate([
            'role_type' => ['nullable', 'in:next_of_kin,sponsor,both'],
            'full_name' => ['required', 'string', 'max:191'],
            'relationship' => ['required', 'string', 'max:60'],
            'phone' => ['required', 'string', 'max:32'],
            'alt_phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:191'],
            'street' => ['nullable', 'string', 'max:120'],
            'ward' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:120'],
            'can_receive_reports' => ['nullable', 'boolean'],
        ]);

        $guardian = ClientGuardian::create([
            'client_id' => $client->id,
            'role_type' => $data['role_type'] ?? 'both',
            'full_name' => $data['full_name'],
            'relationship' => $data['relationship'],
            'phone' => $data['phone'],
            'alt_phone' => $data['alt_phone'] ?? null,
            'email' => $data['email'] ?? null,
            'street' => $data['street'] ?? null,
            'ward' => $data['ward'] ?? null,
            'district' => $data['district'] ?? null,
            'region' => $data['region'] ?? null,
            'is_primary' => $client->guardians()->doesntExist(),
            'can_receive_reports' => $request->boolean('can_receive_reports'),
            'can_authorize_discharge' => ($data['role_type'] ?? 'both') !== 'sponsor',
        ]);

        AuditLogger::record('guardian.created', $guardian, $clientCentreId, null, $guardian->only(['full_name', 'relationship', 'can_receive_reports']));

        return back()->with('success', "Guardian {$guardian->full_name} added.");
    }

    public function toggleGuardianReports(Request $request, ClientGuardian $guardian, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasAnyPermission(['admissions.manage', 'reports.parent']), 403);
        $client = $guardian->client;
        $clientCentreId = $this->assertClientScope($scope, $user, $client);

        $old = (bool) $guardian->can_receive_reports;
        $guardian->update(['can_receive_reports' => ! $old]);

        AuditLogger::record(
            'guardian.reports_toggled',
            $guardian,
            $clientCentreId,
            ['can_receive_reports' => $old],
            ['can_receive_reports' => (bool) $guardian->can_receive_reports]
        );

        return back()->with('success', "Updated RPT-01 whitelist for {$guardian->full_name}.");
    }

    public function storeBelonging(Request $request, Admission $admission, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('admissions.manage'), 403);
        $scope->assertCanAccessCentre($user, (int) $admission->centre_id);

        $data = $request->validate([
            'item_name' => ['required', 'string', 'max:191'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'condition_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $belonging = ClientBelonging::create([
            'admission_id' => $admission->id,
            'item_name' => $data['item_name'],
            'quantity' => $data['quantity'],
            'condition_notes' => $data['condition_notes'] ?? null,
            'custody_status' => 'held_in_safe',
            'logged_by' => $user->id,
        ]);

        AuditLogger::record('belonging.logged', $belonging, (int) $admission->centre_id, null, $belonging->only(['item_name', 'quantity']));

        return back()->with('success', 'Belonging item added to safe custody.');
    }

    public function updateBelongingStatus(Request $request, ClientBelonging $belonging, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('admissions.manage'), 403);
        $admission = $belonging->admission;
        $scope->assertCanAccessCentre($user, (int) $admission->centre_id);

        $data = $request->validate([
            'custody_status' => ['required', 'in:held_in_safe,with_client,returned_at_discharge'],
        ]);

        $old = $belonging->custody_status;
        $belonging->update([
            'custody_status' => $data['custody_status'],
            'returned_by' => $data['custody_status'] !== 'held_in_safe' ? $user->id : null,
            'returned_at' => $data['custody_status'] !== 'held_in_safe' ? now() : null,
        ]);

        AuditLogger::record(
            'belonging.status_updated',
            $belonging,
            (int) $admission->centre_id,
            ['custody_status' => $old],
            ['custody_status' => $data['custody_status']]
        );

        return back()->with('success', "Updated custody status for {$belonging->item_name}.");
    }

    private function assertClientScope(CentreScopeService $scope, User $user, Client $client): ?int
    {
        $clientCentreId = $client->currentCentreId();
        if ($clientCentreId !== null) {
            $scope->assertCanAccessCentre($user, $clientCentreId);
        } elseif (! $user->isGlobalRole()) {
            abort(403);
        }

        return $clientCentreId;
    }
}
