<?php

namespace App\Http\Controllers;

use App\Models\AftercareFollowup;
use App\Models\AppSetting;
use App\Models\Client;
use App\Models\Inquiry;
use App\Models\User;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use App\Services\CompanyProfileService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AftercareController extends Controller
{
    public function index(Request $request, CentreScopeService $scope, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'aftercare.view'), 403, 'You do not have access to Aftercare Follow-Up.');

        $canManage = $authz->hasPermission($user, 'aftercare.manage');
        $scopedIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $defaultIntervalDays = max(7, AppSetting::intVal('clinical_aftercare_default_interval_days', 30));

        $tab = (string) $request->input('tab', 'roster');
        if (! in_array($tab, ['roster', 'logs'], true)) {
            $tab = 'roster';
        }
        $rosterFilter = (string) $request->input('filter', 'all');
        $statusFilter = (string) $request->input('status', 'all');
        $search = trim((string) $request->input('q', ''));

        // Strictly non-clinical alumni dataset (PHI firewall: no diagnoses, labs, vitals, MAR, substances, or psych notes)
        $allAlumni = $this->loadAlumniRoster($scopedIds, $defaultIntervalDays);

        // KPI metrics computed across the full centre-scoped alumni roster
        $trackedAlumni = $allAlumni->filter(fn (array $row) => $row['current_sobriety'] !== 'never_contacted');
        $soberCount = $trackedAlumni->filter(fn (array $row) => $row['current_sobriety'] === 'sober')->count();
        $atRiskCount = $allAlumni->filter(fn (array $row) => in_array($row['current_sobriety'], ['at_risk', 'relapsed'], true) || $row['current_risk'] === 'high')->count();
        $dueOrNeverCount = $allAlumni->filter(fn (array $row) => $row['needs_checkin'])->count();
        $neverContactedCount = $allAlumni->filter(fn (array $row) => $row['current_sobriety'] === 'never_contacted')->count();

        $scheduledCount = AftercareFollowup::whereIn('centre_id', $scopedIds)->where('status', 'scheduled')->count();
        $completedCount = AftercareFollowup::whereIn('centre_id', $scopedIds)->where('status', 'completed')->count();
        $missedCount = AftercareFollowup::whereIn('centre_id', $scopedIds)->where('status', 'missed')->count();

        $stats = [
            'alumni_count' => $allAlumni->count(),
            'due_count' => $dueOrNeverCount,
            'never_contacted' => $neverContactedCount,
            'sober_count' => $soberCount,
            'tracked_count' => $trackedAlumni->count(),
            'sober_rate' => $trackedAlumni->count() > 0 ? (int) round(($soberCount / $trackedAlumni->count()) * 100) : null,
            'at_risk_or_relapsed' => $atRiskCount,
            'scheduled' => $scheduledCount,
            'completed' => $completedCount,
            'missed' => $missedCount,
        ];

        // Filter & sort Alumni Roster (highest urgency first: relapsed/at-risk -> overdue -> never contacted -> due soon -> stable)
        $filteredAlumni = $allAlumni
            ->when($rosterFilter === 'due', fn (Collection $c) => $c->filter(fn (array $r) => $r['needs_checkin']))
            ->when($rosterFilter === 'never', fn (Collection $c) => $c->filter(fn (array $r) => $r['current_sobriety'] === 'never_contacted'))
            ->when($rosterFilter === 'at_risk', fn (Collection $c) => $c->filter(fn (array $r) => in_array($r['current_sobriety'], ['at_risk', 'relapsed'], true) || $r['current_risk'] === 'high'))
            ->when($rosterFilter === 'sober', fn (Collection $c) => $c->filter(fn (array $r) => $r['current_sobriety'] === 'sober'))
            ->when($search !== '' && $tab === 'roster', function (Collection $c) use ($search) {
                $needle = mb_strtolower($search);

                return $c->filter(function (array $r) use ($needle) {
                    $haystack = mb_strtolower(implode(' ', array_filter([
                        $r['name'],
                        $r['client_code'],
                        $r['phone'],
                        $r['guardian_name'],
                        $r['guardian_phone'],
                        $r['centre_code'],
                    ])));

                    return str_contains($haystack, $needle);
                });
            })
            ->sortBy([
                ['priority_rank', 'asc'],
                ['next_due_sort', 'asc'],
                ['name', 'asc'],
            ])
            ->values();

        $rosterPage = max(1, (int) $request->input('roster_page', 1));
        $rosterPerPage = 15;
        $rosterPaginator = new LengthAwarePaginator(
            $filteredAlumni->forPage($rosterPage, $rosterPerPage)->values(),
            $filteredAlumni->count(),
            $rosterPerPage,
            $rosterPage,
            [
                'path' => $request->url(),
                'pageName' => 'roster_page',
                'query' => $request->query(),
            ]
        );

        // Tab 2: Chronological Follow-Up Activity Log
        $followupsQuery = AftercareFollowup::query()
            ->with([
                'client:id,client_code,full_name,alias_name,phone,status',
                'client.primaryGuardian:id,client_id,full_name,relationship,phone,is_primary',
                'centre:id,code,name',
                'assignee:id,name',
                'logger:id,name',
            ])
            ->whereIn('centre_id', $scopedIds);

        if ($statusFilter === 'at_risk') {
            $followupsQuery->where(function ($q) {
                $q->whereIn('sobriety_status', ['at_risk', 'relapsed'])
                    ->orWhere('risk_level', 'high');
            });
        } elseif (in_array($statusFilter, ['scheduled', 'completed', 'missed'], true)) {
            $followupsQuery->where('status', $statusFilter);
        }

        if ($search !== '' && $tab === 'logs') {
            $followupsQuery->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('client_code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $followups = $followupsQuery
            ->orderByRaw("CASE WHEN status = 'scheduled' THEN 0 ELSE 1 END")
            ->orderByDesc('followup_date')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'log_page')
            ->withQueryString();

        // Compact searchable alumni payload for the Check-In & History drawers (ZERO clinical PHI)
        $alumniDrawerMap = [];
        foreach ($allAlumni as $row) {
            $alumniDrawerMap[$row['client_id']] = [
                'id' => $row['client_id'],
                'name' => $row['name'],
                'code' => $row['client_code'],
                'centre_code' => $row['centre_code'],
                'phone' => $row['phone'],
                'whatsapp_phone' => $row['whatsapp_phone'],
                'guardian_name' => $row['guardian_name'],
                'guardian_relation' => $row['guardian_relation'],
                'guardian_phone' => $row['guardian_phone'],
                'guardian_whatsapp' => $row['guardian_whatsapp'],
                'discharge_date' => $row['discharge_date_label'],
                'days_post_discharge' => $row['days_post_discharge'],
                'suggested_milestone' => $row['suggested_milestone'],
                'current_sobriety' => $row['current_sobriety'],
                'current_risk' => $row['current_risk'],
                'next_due_label' => $row['next_due_label'],
                'referred_at' => $row['referred_at_label'],
                'refer_url' => route('aftercare.refer-readmission', $row['client_id']),
                'history' => $row['history'],
            ];
        }

        // Centre-scoped active staff for optional assignment
        $staffList = User::query()
            ->where('is_active', true)
            ->where(function ($q) use ($scopedIds) {
                $q->whereHas('centres', fn ($cq) => $cq->whereIn('centres.id', $scopedIds))
                    ->orWhereHas('roles', fn ($rq) => $rq->whereIn('roles.slug', ['aftercare_coordinator', 'program_manager', 'manager', 'head_supervisor']));
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('aftercare.index', compact(
            'tab',
            'rosterFilter',
            'statusFilter',
            'search',
            'canManage',
            'defaultIntervalDays',
            'rosterPaginator',
            'allAlumni',
            'alumniDrawerMap',
            'followups',
            'accessibleCentres',
            'staffList',
            'stats',
        ));
    }

    public function store(Request $request, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'aftercare.manage'), 403, 'You do not have permission to log aftercare follow-ups.');

        $data = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'followup_date' => ['required', 'date'],
            'milestone_stage' => ['nullable', 'in:month_1,month_3,month_6,month_12,ad_hoc'],
            'contact_channel' => ['required', 'in:phone,visit,family_call,alumni_group,whatsapp'],
            'contact_person' => ['nullable', 'in:client,guardian_family,sponsor,both'],
            'sobriety_status' => ['required', 'in:sober,at_risk,relapsed,unreachable'],
            'risk_level' => ['required', 'in:low,moderate,high'],
            'status' => ['required', 'in:scheduled,completed,missed'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'next_followup_date' => ['nullable', 'date'],
            'auto_schedule_next' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'ind_aa_na' => ['nullable', 'boolean'],
            'ind_family_support' => ['nullable', 'boolean'],
            'ind_employed_schooling' => ['nullable', 'boolean'],
        ]);

        $client = Client::with('latestAdmission')->findOrFail((int) $data['client_id']);
        $centreId = $client->latestAdmission?->centre_id ?? $client->currentCentreId() ?? $scope->activeFormCentreId($user);
        $scope->assertCanAccessCentre($user, (int) $centreId);

        $milestone = $data['milestone_stage']
            ?? AftercareFollowup::suggestMilestone($client->latestAdmission?->actual_discharge_at);

        $indicators = null;
        if ($request->hasAny(['ind_aa_na', 'ind_family_support', 'ind_employed_schooling'])) {
            $indicators = [
                'attending_aa_na' => $request->boolean('ind_aa_na'),
                'family_support_stable' => $request->boolean('ind_family_support'),
                'employed_or_schooling' => $request->boolean('ind_employed_schooling'),
            ];
        }

        $followup = DB::transaction(function () use ($client, $centreId, $data, $milestone, $indicators, $user, $request) {
            $created = AftercareFollowup::create([
                'client_id' => $client->id,
                'admission_id' => $client->latestAdmission?->id,
                'centre_id' => (int) $centreId,
                'assigned_to' => $data['assigned_to'] ?? $user->id,
                'followup_date' => $data['followup_date'],
                'milestone_stage' => $milestone,
                'completed_at' => $data['status'] === 'completed' ? now() : null,
                'contact_channel' => $data['contact_channel'],
                'contact_person' => $data['contact_person'] ?? 'client',
                'sobriety_status' => $data['sobriety_status'],
                'risk_level' => $data['risk_level'],
                'recovery_indicators' => $indicators,
                'notes' => $data['notes'] ?? null,
                'next_followup_date' => $data['next_followup_date'] ?? null,
                'status' => $data['status'],
                'logged_by' => $user->id,
            ]);

            // Optional auto-scheduling of next follow-up reminder when completing a check-in
            if ($data['status'] === 'completed' && $request->boolean('auto_schedule_next') && ! empty($data['next_followup_date'])) {
                $this->scheduleNextFollowupIfMissing(
                    $client,
                    (int) $centreId,
                    (string) $data['next_followup_date'],
                    $data['contact_channel'],
                    $data['assigned_to'] ?? $user->id,
                    $user->id
                );
            }

            return $created;
        });

        $this->notifyIfHighRisk($followup, $client);

        AuditLogger::record('aftercare.followup_logged', $followup, (int) $centreId, null, [
            'client_id' => $client->id,
            'milestone_stage' => $followup->milestone_stage,
            'sobriety_status' => $followup->sobriety_status,
            'risk_level' => $followup->risk_level,
            'status' => $followup->status,
        ]);

        return redirect()->route('aftercare.index', ['tab' => $request->input('return_tab', 'roster')])
            ->with('success', "Aftercare check-in saved for {$client->displayName()}.");
    }

    public function complete(Request $request, AftercareFollowup $followup, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'aftercare.manage'), 403);
        $scope->assertCanAccessCentre($user, (int) $followup->centre_id);

        $data = $request->validate([
            'contact_channel' => ['nullable', 'in:phone,visit,family_call,alumni_group,whatsapp'],
            'contact_person' => ['nullable', 'in:client,guardian_family,sponsor,both'],
            'sobriety_status' => ['required', 'in:sober,at_risk,relapsed,unreachable'],
            'risk_level' => ['required', 'in:low,moderate,high'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'next_followup_date' => ['nullable', 'date'],
            'auto_schedule_next' => ['nullable', 'boolean'],
            'ind_aa_na' => ['nullable', 'boolean'],
            'ind_family_support' => ['nullable', 'boolean'],
            'ind_employed_schooling' => ['nullable', 'boolean'],
        ]);

        $indicators = $followup->recovery_indicators;
        if ($request->hasAny(['ind_aa_na', 'ind_family_support', 'ind_employed_schooling'])) {
            $indicators = [
                'attending_aa_na' => $request->boolean('ind_aa_na'),
                'family_support_stable' => $request->boolean('ind_family_support'),
                'employed_or_schooling' => $request->boolean('ind_employed_schooling'),
            ];
        }

        $client = $followup->client()->with('latestAdmission')->first();

        DB::transaction(function () use ($followup, $data, $indicators, $request, $client, $user) {
            $followup->update([
                'status' => 'completed',
                'completed_at' => now(),
                'contact_channel' => $data['contact_channel'] ?? $followup->contact_channel,
                'contact_person' => $data['contact_person'] ?? $followup->contact_person ?? 'client',
                'sobriety_status' => $data['sobriety_status'],
                'risk_level' => $data['risk_level'],
                'recovery_indicators' => $indicators,
                'notes' => $data['notes'] ?? $followup->notes,
                'next_followup_date' => $data['next_followup_date'] ?? $followup->next_followup_date,
            ]);

            if ($client && $request->boolean('auto_schedule_next') && ! empty($data['next_followup_date'])) {
                $this->scheduleNextFollowupIfMissing(
                    $client,
                    (int) $followup->centre_id,
                    (string) $data['next_followup_date'],
                    $followup->contact_channel,
                    $followup->assigned_to ?? $user->id,
                    $user->id
                );
            }
        });

        if ($client) {
            $this->notifyIfHighRisk($followup->fresh(), $client);
        }

        AuditLogger::record('aftercare.followup_completed', $followup, (int) $followup->centre_id, null, [
            'sobriety_status' => $followup->sobriety_status,
            'risk_level' => $followup->risk_level,
        ]);

        return redirect()->route('aftercare.index', ['tab' => $request->input('return_tab', 'logs')])
            ->with('success', 'Aftercare follow-up marked completed.');
    }

    public function markMissed(Request $request, AftercareFollowup $followup, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'aftercare.manage'), 403);
        $scope->assertCanAccessCentre($user, (int) $followup->centre_id);

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'reschedule_date' => ['nullable', 'date'],
        ]);

        $client = $followup->client()->with('latestAdmission')->first();

        DB::transaction(function () use ($followup, $data, $client, $user) {
            $followup->update([
                'status' => 'missed',
                'sobriety_status' => 'unreachable',
                'notes' => ! empty($data['notes']) ? $data['notes'] : ($followup->notes ?: 'No response / missed scheduled check-in.'),
                'next_followup_date' => $data['reschedule_date'] ?? $followup->next_followup_date,
            ]);

            if ($client && ! empty($data['reschedule_date'])) {
                $this->scheduleNextFollowupIfMissing(
                    $client,
                    (int) $followup->centre_id,
                    (string) $data['reschedule_date'],
                    $followup->contact_channel,
                    $followup->assigned_to ?? $user->id,
                    $user->id
                );
            }
        });

        AuditLogger::record('aftercare.followup_missed', $followup, (int) $followup->centre_id, null, [
            'status' => 'missed',
            'reschedule_date' => $data['reschedule_date'] ?? null,
        ]);

        return redirect()->route('aftercare.index', ['tab' => $request->input('return_tab', 'logs')])
            ->with('success', 'Follow-up marked as missed.');
    }

    public function referReadmission(Request $request, Client $client, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'aftercare.manage'), 403, 'You do not have permission to refer alumni for re-admission.');

        $client->load(['latestAdmission', 'primaryGuardian']);
        $centreId = (int) ($client->latestAdmission?->centre_id ?? $client->currentCentreId() ?? $scope->activeFormCentreId($user));
        $scope->assertCanAccessCentre($user, $centreId);

        $data = $request->validate([
            'referral_note' => ['nullable', 'string', 'max:500'],
        ]);

        $guardian = $client->primaryGuardian;
        $callerName = $guardian?->full_name ?: $client->displayName();
        $callerPhone = $guardian?->phone ?: ($client->phone ?: 'N/A');
        $relationship = $guardian?->relationship ?: 'Self / Alumni';

        $inquiry = DB::transaction(function () use ($client, $centreId, $callerName, $callerPhone, $relationship, $user, $data) {
            // Strictly non-clinical administrative handoff to Reception (no diagnoses/substances/PHI leaked)
            $inq = Inquiry::create([
                'ref_code' => 'INQ-'.now()->format('Y').'-'.strtoupper(Str::random(4)),
                'centre_id' => $centreId,
                'caller_name' => $callerName,
                'caller_phone' => $callerPhone,
                'relationship' => $relationship,
                'channel' => 'referral',
                'client_alias' => $client->displayName().' ('.$client->client_code.')',
                'substance_concern' => 'Returning Alumni — Aftercare Re-Admission Referral',
                'referral_source' => 'Aftercare Follow-Up Register',
                'status' => 'new',
                'follow_up_at' => today()->toDateString(),
                'handled_by' => $user->id,
                'notes' => trim('Referred from Aftercare Follow-Up Register for re-admission intake. '.($data['referral_note'] ?? '')),
            ]);

            $latestFu = AftercareFollowup::where('client_id', $client->id)->latest('id')->first();
            if ($latestFu) {
                $latestFu->update(['readmission_referred_at' => now()]);
            }

            return $inq;
        });

        AlertService::notifyLeadershipAndCentreHead(
            $centreId,
            'warning',
            'aftercare_readmission_referral',
            "Re-Admission Referral: {$client->displayName()} ({$client->client_code})",
            "Aftercare Coordinator referred returning alumnus to Reception (Inquiry {$inquiry->ref_code}).",
            route('reception.index', ['tab' => 'inquiries'])
        );

        AuditLogger::record('aftercare.readmission_referred', $inquiry, $centreId, null, [
            'client_id' => $client->id,
            'inquiry_ref' => $inquiry->ref_code,
        ]);

        return redirect()->route('aftercare.index', ['tab' => 'roster'])
            ->with('success', "Re-admission referral {$inquiry->ref_code} sent to Reception for {$client->displayName()}.");
    }

    public function exportPdf(Request $request, CentreScopeService $scope, AuthorizationService $authz, CompanyProfileService $companyProfile): Response
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'aftercare.view'), 403, 'You do not have access to Aftercare reports.');

        $scopedIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $defaultIntervalDays = max(7, AppSetting::intVal('clinical_aftercare_default_interval_days', 30));

        $allAlumni = $this->loadAlumniRoster($scopedIds, $defaultIntervalDays)
            ->sortBy([['priority_rank', 'asc'], ['name', 'asc']])
            ->values();

        $recentLogs = AftercareFollowup::query()
            ->with(['client:id,client_code,full_name', 'centre:id,code', 'logger:id,name'])
            ->whereIn('centre_id', $scopedIds)
            ->orderByDesc('followup_date')
            ->orderByDesc('id')
            ->limit(40)
            ->get();

        $tracked = $allAlumni->filter(fn (array $r) => $r['current_sobriety'] !== 'never_contacted');
        $sober = $tracked->filter(fn (array $r) => $r['current_sobriety'] === 'sober')->count();

        $stats = [
            'alumni_count' => $allAlumni->count(),
            'due_count' => $allAlumni->filter(fn (array $r) => $r['needs_checkin'])->count(),
            'sober_count' => $sober,
            'tracked_count' => $tracked->count(),
            'sober_rate' => $tracked->count() > 0 ? (int) round(($sober / $tracked->count()) * 100) : null,
            'at_risk_or_relapsed' => $allAlumni->filter(fn (array $r) => in_array($r['current_sobriety'], ['at_risk', 'relapsed'], true) || $r['current_risk'] === 'high')->count(),
        ];

        $profile = $companyProfile->get();
        $centreLabel = $accessibleCentres->count() === 1
            ? $accessibleCentres->first()->name
            : 'All Assigned Centres ('.$accessibleCentres->pluck('code')->implode(', ').')';

        $pdf = Pdf::loadView('aftercare.pdf-register', [
            'profile' => $profile,
            'centreLabel' => $centreLabel,
            'generatedBy' => $user->name,
            'generatedAt' => now()->format('d M Y, H:i'),
            'stats' => $stats,
            'alumni' => $allAlumni,
            'recentLogs' => $recentLogs,
        ])->setPaper('a4', 'portrait');

        $filename = 'Aftercare-FollowUp-Register-'.now()->format('Y-m-d').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Build the centre-scoped Alumni Roster using strictly non-clinical fields.
     *
     * @param  array<int, int>  $scopedIds
     * @return Collection<int, array<string, mixed>>
     */
    private function loadAlumniRoster(array $scopedIds, int $defaultIntervalDays): Collection
    {
        if (empty($scopedIds)) {
            return collect();
        }

        $clients = Client::query()
            ->select(['id', 'client_code', 'full_name', 'alias_name', 'phone', 'secondary_phone', 'gender', 'status'])
            ->where(function ($q) {
                $q->whereIn('status', ['aftercare', 'discharged'])
                    ->orWhereHas('admissions', fn ($aq) => $aq->whereIn('admission_status', ['graduated', 'discharged']));
            })
            ->whereDoesntHave('admissions', fn ($aq) => $aq->where('admission_status', 'active'))
            ->whereHas('admissions', fn ($aq) => $aq->whereIn('centre_id', $scopedIds))
            ->with([
                'primaryGuardian:id,client_id,full_name,relationship,phone,alt_phone,is_primary',
                'guardians:id,client_id,full_name,relationship,phone,is_primary',
                'latestAdmission' => fn ($q) => $q->select(['admissions.id', 'admissions.client_id', 'admissions.centre_id', 'admissions.admission_code', 'admissions.admission_status', 'admissions.discharge_type', 'admissions.admitted_at', 'admissions.actual_discharge_at', 'admissions.updated_at']),
                'latestAdmission.centre:id,code,name',
                'aftercareFollowups' => fn ($q) => $q->with(['logger:id,name', 'assignee:id,name'])->orderByDesc('followup_date')->orderByDesc('id'),
            ])
            ->orderBy('full_name')
            ->get();

        return $clients->map(function (Client $client) use ($defaultIntervalDays) {
            $adm = $client->latestAdmission;
            $guardian = $client->primaryGuardian ?? $client->guardians->first();
            $followups = $client->aftercareFollowups;

            $dischargeDate = $adm?->actual_discharge_at ?? $adm?->updated_at;
            $daysPostDischarge = $dischargeDate ? max(0, (int) $dischargeDate->diffInDays(today(), false)) : null;
            $suggestedMilestone = AftercareFollowup::suggestMilestone($dischargeDate);

            $latestCompleted = $followups->first(fn (AftercareFollowup $f) => $f->status === 'completed');
            $nextScheduled = $followups
                ->filter(fn (AftercareFollowup $f) => $f->status === 'scheduled')
                ->sortBy('followup_date')
                ->first();
            $latestAny = $followups->first();

            $currentSobriety = $latestCompleted?->sobriety_status
                ?? ($latestAny && $latestAny->status === 'missed' ? 'unreachable' : 'never_contacted');
            $currentRisk = $latestCompleted?->risk_level ?? ($latestAny?->risk_level ?? 'low');

            $nextDueDate = $nextScheduled?->followup_date
                ?? $latestCompleted?->next_followup_date
                ?? ($dischargeDate ? $dischargeDate->copy()->addDays($defaultIntervalDays) : today());

            $isOverdue = $nextDueDate && $nextDueDate->lt(today());
            $isDueSoon = $nextDueDate && $nextDueDate->lte(today()->addDays(7));
            $needsCheckin = $currentSobriety === 'never_contacted' || $isOverdue || $isDueSoon;

            $priorityRank = match (true) {
                $currentSobriety === 'relapsed' => 1,
                $currentSobriety === 'at_risk' || $currentRisk === 'high' => 2,
                $isOverdue => 3,
                $currentSobriety === 'never_contacted' => 4,
                $isDueSoon => 5,
                default => 6,
            };

            $referredAt = $followups->first(fn (AftercareFollowup $f) => $f->readmission_referred_at !== null)?->readmission_referred_at;

            return [
                'client_id' => $client->id,
                'client_code' => $client->client_code,
                'name' => $client->displayName(),
                'phone' => $client->phone,
                'whatsapp_phone' => $this->normalizeWhatsappPhone($client->phone),
                'guardian_name' => $guardian?->full_name,
                'guardian_relation' => $guardian?->relationship,
                'guardian_phone' => $guardian?->phone,
                'guardian_whatsapp' => $this->normalizeWhatsappPhone($guardian?->phone),
                'centre_id' => $adm?->centre_id,
                'centre_code' => $adm?->centre?->code ?? '—',
                'discharge_type' => $adm?->discharge_type ?? $adm?->admission_status ?? 'discharged',
                'discharge_date' => $dischargeDate,
                'discharge_date_label' => $dischargeDate ? $dischargeDate->format('d M Y') : '—',
                'days_post_discharge' => $daysPostDischarge,
                'suggested_milestone' => $suggestedMilestone,
                'suggested_milestone_label' => AftercareFollowup::milestoneLabel($suggestedMilestone),
                'current_sobriety' => $currentSobriety,
                'current_risk' => $currentRisk,
                'last_checkin_date' => $latestCompleted?->followup_date?->format('d M Y'),
                'last_checkin_channel' => $latestCompleted ? AftercareFollowup::channelLabel($latestCompleted->contact_channel) : null,
                'next_scheduled_id' => $nextScheduled?->id,
                'next_due_date' => $nextDueDate,
                'next_due_label' => $nextDueDate ? $nextDueDate->format('d M Y') : '—',
                'next_due_sort' => $nextDueDate ? $nextDueDate->format('Y-m-d') : '9999-12-31',
                'is_overdue' => $isOverdue,
                'is_due_soon' => $isDueSoon,
                'needs_checkin' => $needsCheckin,
                'priority_rank' => $priorityRank,
                'checkins_count' => $followups->count(),
                'referred_at_label' => $referredAt?->format('d M Y H:i'),
                'history' => $followups->take(15)->map(fn (AftercareFollowup $f) => [
                    'id' => $f->id,
                    'date' => $f->followup_date?->format('d M Y') ?? '—',
                    'milestone' => AftercareFollowup::milestoneLabel($f->milestone_stage),
                    'status' => $f->status,
                    'channel' => AftercareFollowup::channelLabel($f->contact_channel),
                    'contact_person' => AftercareFollowup::contactPersonLabel($f->contact_person),
                    'sobriety' => $f->sobriety_status,
                    'risk' => $f->risk_level,
                    'indicators' => $f->recovery_indicators ?? [],
                    'notes' => $f->notes,
                    'next_date' => $f->next_followup_date?->format('d M Y'),
                    'logged_by' => $f->logger?->name ?? 'System',
                    'referred_at' => $f->readmission_referred_at?->format('d M Y H:i'),
                ])->values()->all(),
            ];
        });
    }

    private function scheduleNextFollowupIfMissing(
        Client $client,
        int $centreId,
        string $nextDate,
        string $channel,
        int $assignedTo,
        int $loggedBy
    ): void {
        $exists = AftercareFollowup::query()
            ->where('client_id', $client->id)
            ->where('status', 'scheduled')
            ->whereDate('followup_date', $nextDate)
            ->exists();

        if ($exists) {
            return;
        }

        $dischargeDate = $client->latestAdmission?->actual_discharge_at;
        $milestone = AftercareFollowup::suggestMilestone($dischargeDate);

        AftercareFollowup::create([
            'client_id' => $client->id,
            'admission_id' => $client->latestAdmission?->id,
            'centre_id' => $centreId,
            'assigned_to' => $assignedTo,
            'followup_date' => $nextDate,
            'milestone_stage' => $milestone,
            'contact_channel' => $channel,
            'contact_person' => 'client',
            'sobriety_status' => 'sober',
            'risk_level' => 'low',
            'notes' => 'Auto-scheduled next aftercare check-in.',
            'status' => 'scheduled',
            'logged_by' => $loggedBy,
        ]);
    }

    private function notifyIfHighRisk(AftercareFollowup $followup, Client $client): void
    {
        if ($followup->sobriety_status === 'relapsed' || $followup->risk_level === 'high') {
            AlertService::notifyLeadershipAndCentreHead(
                (int) $followup->centre_id,
                'critical',
                'aftercare_relapse_risk',
                "Aftercare Alert: {$client->displayName()} ({$followup->sobriety_status})",
                $followup->notes ?: 'High relapse risk reported during aftercare check-in.',
                route('aftercare.index', ['tab' => 'roster', 'filter' => 'at_risk'])
            );
        }
    }

    private function normalizeWhatsappPhone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (! $digits || strlen($digits) < 9) {
            return null;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '255'.substr($digits, 1);
        }

        return $digits;
    }
}
