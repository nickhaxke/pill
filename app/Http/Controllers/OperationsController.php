<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\AuditLog;
use App\Models\BehaviorIncident;
use App\Models\DailyCentreHandover;
use App\Models\DailyMealLog;
use App\Models\DailyRollCall;
use App\Models\ExpenseDisbursement;
use App\Models\HouseRoomInspection;
use App\Models\MaintenanceTicket;
use App\Models\ProgramSession;
use App\Models\ResidentVisitPass;
use App\Models\RoomBed;
use App\Models\ServiceTariff;
use App\Models\SessionAttendance;
use App\Models\SystemLookup;
use App\Services\AccountabilityService;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\BillingService;
use App\Services\CentreScopeService;
use App\Services\CompanyProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OperationsController extends Controller
{
    /**
     * Unified House Operations Hub (/operations) — Single Daily Command Center
     */
    public function hub(Request $request, CentreScopeService $scope, AccountabilityService $acc): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $scopedIds = $scope->activeScopeCentreIds($user);
        $accessibleCentres = $scope->accessibleCentres($user);
        $today = today()->toDateString();

        $activeResidentsCount = Admission::whereIn('centre_id', $scopedIds)->where('admission_status', 'active')->count();
        $totalBeds = RoomBed::whereIn('centre_id', $scopedIds)->count();
        $occupiedBeds = RoomBed::whereIn('centre_id', $scopedIds)->where('status', 'occupied')->count();

        $amRollLogs = DailyRollCall::whereIn('centre_id', $scopedIds)->whereDate('roll_date', $today)->where('shift', 'morning')->get();
        $pmRollLogs = DailyRollCall::whereIn('centre_id', $scopedIds)->whereDate('roll_date', $today)->where('shift', 'evening')->get();
        $latestRoll = $pmRollLogs->isNotEmpty() ? $pmRollLogs : $amRollLogs;
        $presentToday = $latestRoll->where('status', 'present')->count();
        $missingToday = DailyRollCall::with(['client', 'centre'])
            ->whereIn('centre_id', $scopedIds)
            ->whereDate('roll_date', $today)
            ->where('status', 'absent_missing')
            ->get();
        $sickOrHospitalToday = $latestRoll->whereIn('status', ['sick', 'hospital'])->count();

        $activeVisits = ResidentVisitPass::with(['client', 'centre'])
            ->whereIn('centre_id', $scopedIds)
            ->where('status', 'active')
            ->orderByDesc('started_at')
            ->get();
        $activeVisitorsCount = $activeVisits->where('entry_type', 'visitor')->count();
        $activeHomePasses = $activeVisits->where('entry_type', 'home_pass');
        $overdueHomePasses = $activeHomePasses->filter(
            fn (ResidentVisitPass $vp) => $vp->expected_return_at && $vp->expected_return_at->isPast()
        )->values();

        $openIncidents = BehaviorIncident::with(['client', 'centre', 'reporter'])
            ->whereIn('centre_id', $scopedIds)
            ->whereNull('reviewed_at')
            ->orderByRaw("CASE WHEN severity = 'critical' THEN 0 WHEN severity = 'medium' THEN 1 ELSE 2 END")
            ->orderByDesc('occurred_at')
            ->limit(10)
            ->get();
        $openIncidentsCount = BehaviorIncident::whereIn('centre_id', $scopedIds)->whereNull('reviewed_at')->count();

        $todaySweepsCount = HouseRoomInspection::whereIn('centre_id', $scopedIds)->whereDate('inspection_date', $today)->count();
        $todaySweepsIssues = HouseRoomInspection::whereIn('centre_id', $scopedIds)
            ->whereDate('inspection_date', $today)
            ->where(fn ($q) => $q->where('contraband_status', 'found')->orWhere('safety_status', 'repair_needed')->orWhere('cleanliness_status', 'needs_attention'))
            ->count();

        $todayMealsCount = DailyMealLog::whereIn('centre_id', $scopedIds)->whereDate('meal_date', $today)->count();
        $todaySessionsCount = ProgramSession::whereIn('centre_id', $scopedIds)->whereDate('session_date', $today)->count();

        $todayHandovers = DailyCentreHandover::with(['centre', 'submitter', 'acknowledger'])
            ->whereIn('centre_id', $scopedIds)
            ->whereDate('log_date', $today)
            ->get();
        $unacknowledgedHandovers = DailyCentreHandover::with(['centre', 'submitter'])
            ->whereIn('centre_id', $scopedIds)
            ->whereNull('acknowledged_at')
            ->orderByDesc('log_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $openTickets = MaintenanceTicket::with(['centre', 'reporter'])
            ->whereIn('centre_id', $scopedIds)
            ->where('status', '!=', 'verified_closed')
            ->orderByRaw("CASE WHEN urgency = 'critical' THEN 0 WHEN urgency = 'medium' THEN 1 ELSE 2 END")
            ->latest('id')
            ->limit(8)
            ->get();
        $openTicketsCount = MaintenanceTicket::whereIn('centre_id', $scopedIds)->where('status', '!=', 'verified_closed')->count();

        $activeAdvances = ExpenseDisbursement::with(['requisition.centre', 'custodian'])
            ->whereHas('requisition', fn ($q) => $q->whereIn('centre_id', $scopedIds)->where('status', 'disbursed'))
            ->get();
        $activeCashHeld = (float) $activeAdvances->sum('disbursed_amount');
        $overdueAdvances = $acc->overdueUnretiredDisbursements()
            ->filter(fn ($d) => $d->requisition && in_array((int) $d->requisition->centre_id, $scopedIds, true))
            ->values();

        $recentSweeps = HouseRoomInspection::with(['centre', 'inspector'])
            ->whereIn('centre_id', $scopedIds)
            ->orderByDesc('inspection_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $checklist = [
            [
                'step' => '1. AM Roll Call',
                'status' => $amRollLogs->count() >= max(1, $activeResidentsCount) ? 'done' : ($amRollLogs->isNotEmpty() ? 'partial' : 'pending'),
                'meta' => $amRollLogs->count().'/'.$activeResidentsCount,
                'url' => route('operations.roll-call', ['shift' => 'morning']),
            ],
            [
                'step' => '2. Dorm & Contraband Sweep',
                'status' => $todaySweepsCount > 0 ? ($todaySweepsIssues > 0 ? 'alert' : 'done') : 'pending',
                'meta' => $todaySweepsCount > 0 ? $todaySweepsCount.' room(s)' : 'Not done',
                'url' => route('operations.incidents', ['tab' => 'sweeps']),
            ],
            [
                'step' => '3. Daily Meals',
                'status' => $todayMealsCount >= 3 ? 'done' : ($todayMealsCount > 0 ? 'partial' : 'pending'),
                'meta' => $todayMealsCount.' logged',
                'url' => $user->hasPermission('kitchen.manage') ? route('kitchen.meals') : route('operations.hub'),
            ],
            [
                'step' => '4. Recovery Sessions',
                'status' => $todaySessionsCount > 0 ? 'done' : 'pending',
                'meta' => $todaySessionsCount.' today',
                'url' => route('operations.sessions'),
            ],
            [
                'step' => '5. PM Roll Call',
                'status' => $pmRollLogs->count() >= max(1, $activeResidentsCount) ? 'done' : ($pmRollLogs->isNotEmpty() ? 'partial' : 'pending'),
                'meta' => $pmRollLogs->count().'/'.$activeResidentsCount,
                'url' => route('operations.roll-call', ['shift' => 'evening']),
            ],
            [
                'step' => '6. Shift Handover',
                'status' => $todayHandovers->isNotEmpty() ? 'done' : 'pending',
                'meta' => $todayHandovers->count().' submitted',
                'url' => route('operations.handover'),
            ],
        ];

        return view('operations.hub', compact(
            'accessibleCentres',
            'activeResidentsCount',
            'totalBeds',
            'occupiedBeds',
            'amRollLogs',
            'pmRollLogs',
            'presentToday',
            'missingToday',
            'sickOrHospitalToday',
            'activeVisitorsCount',
            'activeHomePasses',
            'overdueHomePasses',
            'openIncidents',
            'openIncidentsCount',
            'todaySweepsCount',
            'todaySweepsIssues',
            'recentSweeps',
            'unacknowledgedHandovers',
            'openTickets',
            'openTicketsCount',
            'activeCashHeld',
            'overdueAdvances',
            'checklist',
        ));
    }

    public function rollCall(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $accessibleCentres = $scope->accessibleCentres($user);
        $centreId = $scope->activeFormCentreId($user, $request->filled('centre_id') ? (int) $request->input('centre_id') : null);
        $rollDate = $request->input('roll_date', today()->toDateString());
        $shift = in_array($request->input('shift'), ['morning', 'evening'], true) ? $request->input('shift') : 'morning';

        $admissions = Admission::query()
            ->with(['client', 'bed'])
            ->where('centre_id', $centreId)
            ->where('admission_status', 'active')
            ->orderBy('id')
            ->get();

        $existingLogs = DailyRollCall::query()
            ->with('recorder:id,name')
            ->where('centre_id', $centreId)
            ->whereDate('roll_date', $rollDate)
            ->where('shift', $shift)
            ->get()
            ->keyBy('admission_id');

        // Auto-detect residents currently out on an active Home Pass so Roll Call pre-highlights Authorized Leave!
        $activeHomePasses = ResidentVisitPass::query()
            ->where('centre_id', $centreId)
            ->where('entry_type', 'home_pass')
            ->where('status', 'active')
            ->get()
            ->keyBy('admission_id');

        $admissionsByRoom = $admissions->groupBy(function (Admission $adm) {
            return $adm->bed?->room_name ?: 'Unassigned Room';
        })->sortKeys();

        $isSubmitted = $existingLogs->isNotEmpty();
        $isTimeLocked = $isSubmitted || $this->isRollDateLocked($centreId, $rollDate);
        $editMode = $request->boolean('edit') && $user->hasPermission('operations.override');

        $latestLogMeta = $existingLogs->sortByDesc('updated_at')->first();
        $rollSummary = [
            'total' => $admissions->count(),
            'present' => $existingLogs->where('status', 'present')->count(),
            'sick' => $existingLogs->where('status', 'sick')->count(),
            'hospital' => $existingLogs->where('status', 'hospital')->count(),
            'authorized_leave' => $existingLogs->where('status', 'authorized_leave')->count(),
            'absent_missing' => $existingLogs->where('status', 'absent_missing')->count(),
            'recorded_by' => $latestLogMeta?->recorder?->name,
            'recorded_at' => $latestLogMeta?->updated_at,
        ];

        $exceptionRows = $admissions->filter(function (Admission $adm) use ($existingLogs) {
            $log = $existingLogs->get($adm->id);

            return $log && $log->status !== 'present';
        })->values();

        return view('operations.roll-call', compact(
            'accessibleCentres',
            'centreId',
            'rollDate',
            'shift',
            'admissions',
            'admissionsByRoom',
            'existingLogs',
            'activeHomePasses',
            'isSubmitted',
            'isTimeLocked',
            'editMode',
            'rollSummary',
            'exceptionRows',
        ));
    }

    public function storeRollCall(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'roll_date' => ['required', 'date'],
            'shift' => ['required', 'in:morning,evening'],
            'statuses' => ['required', 'array'],
            'statuses.*' => ['required', 'in:present,sick,hospital,authorized_leave,absent_missing'],
            'notes' => ['nullable', 'array'],
            'override_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);
        $alreadySubmitted = DailyRollCall::query()
            ->where('centre_id', $centreId)
            ->whereDate('roll_date', $data['roll_date'])
            ->where('shift', $data['shift'])
            ->exists();
        $isLocked = $alreadySubmitted || $this->isRollDateLocked($centreId, $data['roll_date']);

        if ($isLocked) {
            abort_unless($user->hasPermission('operations.override'), 403, 'Roll call is submitted & locked. Supervisor/Manager override required to amend.');
            if (trim((string) ($data['override_reason'] ?? '')) === '') {
                return back()->withInput()->withErrors(['override_reason' => __('shms.override_reason')]);
            }
        }

        $missingNames = [];

        DB::transaction(function () use ($data, $centreId, $user, $isLocked, &$missingNames) {
            $admissions = Admission::query()
                ->with('client')
                ->where('centre_id', $centreId)
                ->whereIn('id', array_keys($data['statuses']))
                ->get()
                ->keyBy('id');

            foreach ($data['statuses'] as $admissionId => $status) {
                $adm = $admissions->get((int) $admissionId);
                if (! $adm) {
                    continue;
                }

                $record = DailyRollCall::query()
                    ->where('admission_id', $adm->id)
                    ->whereDate('roll_date', $data['roll_date'])
                    ->where('shift', $data['shift'])
                    ->first();

                if ($record) {
                    $record->update([
                        'centre_id' => $centreId,
                        'client_id' => $adm->client_id,
                        'status' => $status,
                        'note' => $data['notes'][$admissionId] ?? null,
                        'recorded_by' => $user->id,
                    ]);
                } else {
                    $record = DailyRollCall::create([
                        'centre_id' => $centreId,
                        'admission_id' => $adm->id,
                        'client_id' => $adm->client_id,
                        'roll_date' => $data['roll_date'],
                        'shift' => $data['shift'],
                        'status' => $status,
                        'note' => $data['notes'][$admissionId] ?? null,
                        'recorded_by' => $user->id,
                    ]);
                }

                if ($status === 'absent_missing') {
                    $missingNames[] = $adm->client->displayName()." ({$adm->client->client_code})";
                }

                if ($isLocked) {
                    AuditLogger::record(
                        'roll_call.locked_override',
                        $record,
                        $centreId,
                        null,
                        ['status' => $status, 'roll_date' => $data['roll_date'], 'shift' => $data['shift']],
                        $data['override_reason']
                    );
                }
            }
        });

        if (! empty($missingNames)) {
            $list = implode(', ', $missingNames);
            AlertService::notifyLeadershipAndCentreHead(
                $centreId,
                'critical',
                'roll_call_missing',
                "MISSING CLIENT ALERT ({$data['shift']} Roll Call)",
                "Marked Absent / Missing on {$data['roll_date']}: {$list}",
                route('operations.roll-call', ['centre_id' => $centreId, 'roll_date' => $data['roll_date'], 'shift' => $data['shift']])
            );
            AuditLogger::record('roll_call.missing_alert', DailyRollCall::class, $centreId, null, ['missing' => $missingNames]);
        }

        return redirect()
            ->route('operations.roll-call', ['centre_id' => $centreId, 'roll_date' => $data['roll_date'], 'shift' => $data['shift']])
            ->with('success', $alreadySubmitted ? 'Roll call correction saved & audit-logged.' : 'Roll call submitted and locked cleanly.');
    }

    public function sessions(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $accessibleCentres = $scope->accessibleCentres($user);
        $scopedCentreIds = $scope->activeScopeCentreIds($user);
        $centreId = $scope->activeFormCentreId($user, $request->filled('centre_id') ? (int) $request->input('centre_id') : null);
        $search = trim((string) $request->input('q', ''));
        $typeFilter = trim((string) $request->input('type', ''));

        $admissions = Admission::query()
            ->with(['client', 'bed'])
            ->where('centre_id', $centreId)
            ->where('admission_status', 'active')
            ->orderBy('id')
            ->get();

        $recentSessions = ProgramSession::query()
            ->with(['centre', 'logger', 'attendances'])
            ->whereIn('centre_id', $scopedCentreIds)
            ->when($typeFilter !== '', fn ($q) => $q->where('session_type', $typeFilter))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('topic', 'like', $like)
                        ->orWhere('facilitator_name', 'like', $like)
                        ->orWhere('summary_notes', 'like', $like)
                        ->orWhereHas('attendances.client', fn ($cq) => $cq->where('full_name', 'like', $like)->orWhere('client_code', 'like', $like));
                });
            })
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $sessionTypes = SystemLookup::forGroup('session_type');
        $sessionTopics = SystemLookup::forGroup('session_topic');

        return view('operations.sessions', compact(
            'accessibleCentres',
            'centreId',
            'admissions',
            'recentSessions',
            'sessionTypes',
            'sessionTopics',
            'search',
            'typeFilter',
        ));
    }

    public function showSession(Request $request, ProgramSession $session, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);
        $scope->assertCanAccessCentre($user, (int) $session->centre_id);

        $session->load([
            'centre',
            'logger',
            'facilitator',
            'attendances.client',
            'attendances.admission.bed',
        ]);

        $existingAdmissionIds = $session->attendances->pluck('admission_id')->all();
        $missingAdmissions = Admission::query()
            ->with(['client', 'bed'])
            ->where('centre_id', $session->centre_id)
            ->where('admission_status', 'active')
            ->when(! empty($existingAdmissionIds), fn ($q) => $q->whereNotIn('id', $existingAdmissionIds))
            ->orderBy('id')
            ->get();

        $sessionLogs = AuditLog::query()
            ->with('user:id,name')
            ->where('auditable_type', ProgramSession::class)
            ->where('auditable_id', $session->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $sessionTypes = SystemLookup::forGroup('session_type');
        $sessionTopics = SystemLookup::forGroup('session_topic');

        return view('operations.session-show', compact(
            'session',
            'missingAdmissions',
            'sessionLogs',
            'sessionTypes',
            'sessionTopics',
        ));
    }

    public function storeSession(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'session_date' => ['required', 'date'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['required', 'string', 'max:10'],
            'session_type' => ['required', 'string', 'max:60'],
            'topic' => ['required', 'string', 'max:255'],
            'facilitator_name' => ['required', 'string', 'max:191'],
            'summary_notes' => ['nullable', 'string'],
            'attended' => ['nullable', 'array'],
            'participation' => ['nullable', 'array'],
            'remark' => ['nullable', 'array'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);

        $session = DB::transaction(function () use ($data, $centreId, $user) {
            $session = ProgramSession::create([
                'centre_id' => $centreId,
                'session_date' => $data['session_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'session_type' => $data['session_type'],
                'topic' => $data['topic'],
                'facilitator_user_id' => $user->id,
                'facilitator_name' => $data['facilitator_name'],
                'summary_notes' => $data['summary_notes'] ?? null,
                'logged_by' => $user->id,
            ]);

            $admissions = Admission::where('centre_id', $centreId)->where('admission_status', 'active')->get();
            $attendedIds = array_map('intval', array_keys($data['attended'] ?? []));

            foreach ($admissions as $adm) {
                $wasPresent = in_array($adm->id, $attendedIds, true);
                $remarkText = trim((string) ($data['remark'][$adm->id] ?? ''));
                SessionAttendance::create([
                    'program_session_id' => $session->id,
                    'admission_id' => $adm->id,
                    'client_id' => $adm->client_id,
                    'attended' => $wasPresent,
                    'participation_level' => $wasPresent
                        ? ($data['participation'][$adm->id] ?? 'active')
                        : 'absent',
                    'remark' => $remarkText !== '' ? mb_substr($remarkText, 0, 255) : null,
                ]);
            }

            AuditLogger::record('session.logged', $session, $centreId, null, [
                'topic' => $session->topic,
                'attended_count' => count($attendedIds),
                'total_residents' => $admissions->count(),
            ]);

            return $session;
        });

        return redirect()
            ->route('operations.sessions.show', $session)
            ->with('success', "Session '{$session->topic}' started and saved. You can search residents, update attendance, or add remarks below.");
    }

    public function updateSession(Request $request, ProgramSession $session, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);
        $scope->assertCanAccessCentre($user, (int) $session->centre_id);

        $data = $request->validate([
            'topic' => ['required', 'string', 'max:255'],
            'facilitator_name' => ['required', 'string', 'max:191'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['required', 'string', 'max:10'],
            'summary_notes' => ['nullable', 'string'],
            'attended' => ['nullable', 'array'],
            'participation' => ['nullable', 'array'],
            'remark' => ['nullable', 'array'],
            'admission_ids' => ['nullable', 'array'],
        ]);

        DB::transaction(function () use ($session, $data) {
            $session->update([
                'topic' => $data['topic'],
                'facilitator_name' => $data['facilitator_name'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'summary_notes' => $data['summary_notes'] ?? null,
            ]);

            $attendedIds = array_map('intval', array_keys($data['attended'] ?? []));
            $submittedAdmissionIds = array_values(array_unique(array_map('intval', $data['admission_ids'] ?? [])));

            $existingByAdm = $session->attendances()->get()->keyBy('admission_id');
            $validAdmissions = Admission::query()
                ->where('centre_id', $session->centre_id)
                ->whereIn('id', $submittedAdmissionIds)
                ->get()
                ->keyBy('id');

            $presentCount = 0;
            $absentCount = 0;

            foreach ($submittedAdmissionIds as $admId) {
                $wasPresent = in_array($admId, $attendedIds, true);
                $level = $wasPresent ? ($data['participation'][$admId] ?? 'active') : 'absent';
                if (! in_array($level, ['active', 'quiet', 'resistant', 'absent'], true)) {
                    $level = $wasPresent ? 'active' : 'absent';
                }
                $remarkText = trim((string) ($data['remark'][$admId] ?? ''));
                $remarkVal = $remarkText !== '' ? mb_substr($remarkText, 0, 255) : null;

                if ($existingByAdm->has($admId)) {
                    $existingByAdm->get($admId)->update([
                        'attended' => $wasPresent,
                        'participation_level' => $level,
                        'remark' => $remarkVal,
                    ]);
                } elseif ($validAdmissions->has($admId)) {
                    $adm = $validAdmissions->get($admId);
                    SessionAttendance::create([
                        'program_session_id' => $session->id,
                        'admission_id' => $adm->id,
                        'client_id' => $adm->client_id,
                        'attended' => $wasPresent,
                        'participation_level' => $level,
                        'remark' => $remarkVal,
                    ]);
                }

                if ($wasPresent) {
                    $presentCount++;
                } else {
                    $absentCount++;
                }
            }

            AuditLogger::record('session.updated', $session, (int) $session->centre_id, null, [
                'topic' => $session->topic,
                'attended_count' => $presentCount,
                'absent_count' => $absentCount,
            ]);
        });

        return redirect()
            ->route('operations.sessions.show', $session)
            ->with('success', "Attendance & session log updated for '{$session->topic}'.");
    }

    public function incidents(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $accessibleCentres = $scope->accessibleCentres($user);
        $centreId = $scope->activeFormCentreId($user, $request->filled('centre_id') ? (int) $request->input('centre_id') : null);
        $scopedIds = $scope->activeScopeCentreIds($user);

        $tab = $request->input('tab') === 'sweeps' ? 'sweeps' : 'incidents';
        $search = trim((string) $request->input('q', ''));
        $severityFilter = in_array((string) $request->input('severity'), ['info', 'low', 'medium', 'critical'], true)
            ? (string) $request->input('severity')
            : '';
        $reviewFilter = in_array((string) $request->input('review'), ['open', 'reviewed'], true)
            ? (string) $request->input('review')
            : '';

        $admissions = Admission::query()
            ->with(['client', 'bed'])
            ->where('centre_id', $centreId)
            ->where('admission_status', 'active')
            ->orderBy('id')
            ->get();

        $incidents = BehaviorIncident::query()
            ->with(['client', 'centre', 'reporter', 'reviewer', 'maintenanceTicket'])
            ->whereIn('centre_id', $scopedIds)
            ->when($severityFilter !== '', fn ($q) => $q->where('severity', $severityFilter))
            ->when($reviewFilter === 'open', fn ($q) => $q->whereNull('reviewed_at'))
            ->when($reviewFilter === 'reviewed', fn ($q) => $q->whereNotNull('reviewed_at'))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhereHas('client', fn ($cq) => $cq->where('full_name', 'like', $like)->orWhere('client_code', 'like', $like));
                });
            })
            ->orderByDesc('occurred_at')
            ->paginate(20)
            ->withQueryString();

        $rooms = RoomBed::query()
            ->where('centre_id', $centreId)
            ->select('room_name')
            ->distinct()
            ->orderBy('room_name')
            ->pluck('room_name')
            ->filter()
            ->values();

        $roomInspections = HouseRoomInspection::query()
            ->with(['centre', 'inspector', 'incident', 'maintenanceTicket'])
            ->whereIn('centre_id', $scopedIds)
            ->orderByDesc('inspection_date')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'sweeps_page')
            ->withQueryString();

        $incidentCategories = SystemLookup::forGroup('incident_category');

        return view('operations.incidents', compact(
            'accessibleCentres',
            'centreId',
            'admissions',
            'incidents',
            'incidentCategories',
            'tab',
            'search',
            'severityFilter',
            'reviewFilter',
            'rooms',
            'roomInspections',
        ));
    }

    public function storeRoomInspection(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'room_label' => ['required', 'string', 'max:80'],
            'inspection_date' => ['required', 'date'],
            'cleanliness_status' => ['required', 'in:pass,needs_attention'],
            'contraband_status' => ['required', 'in:clear,found'],
            'safety_status' => ['required', 'in:ok,repair_needed'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'create_maintenance_ticket' => ['nullable', 'boolean'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);

        $inspection = DB::transaction(function () use ($data, $centreId, $user, $request) {
            $ticketId = null;
            if ($data['safety_status'] === 'repair_needed' && $request->boolean('create_maintenance_ticket')) {
                $ticket = MaintenanceTicket::create([
                    'ticket_no' => 'MNT-'.now()->format('Y').'-'.strtoupper(Str::random(4)),
                    'centre_id' => $centreId,
                    'title' => "Dormitory Sweep Safety Issue: {$data['room_label']}",
                    'description' => $data['notes'] ?: "Safety / fixture repair flagged during dormitory sweep of {$data['room_label']}.",
                    'urgency' => 'medium',
                    'status' => 'reported',
                    'reported_by' => $user->id,
                ]);
                $ticketId = $ticket->id;
            }

            $inspection = HouseRoomInspection::create([
                'centre_id' => $centreId,
                'room_label' => $data['room_label'],
                'inspection_date' => $data['inspection_date'],
                'cleanliness_status' => $data['cleanliness_status'],
                'contraband_status' => $data['contraband_status'],
                'safety_status' => $data['safety_status'],
                'notes' => $data['notes'] ?? null,
                'maintenance_ticket_id' => $ticketId,
                'inspected_by' => $user->id,
            ]);

            if ($data['contraband_status'] === 'found') {
                AlertService::notifyLeadershipAndCentreHead(
                    $centreId,
                    'critical',
                    'contraband_sweep_alert',
                    "CONTRABAND FOUND — Dormitory Sweep ({$data['room_label']})",
                    $data['notes'] ?: "Contraband detected during room sweep of {$data['room_label']} by {$user->name}.",
                    route('operations.incidents', ['tab' => 'sweeps'])
                );
            }

            AuditLogger::record('operations.room_sweep_logged', $inspection, $centreId, null, [
                'room' => $inspection->room_label,
                'cleanliness' => $inspection->cleanliness_status,
                'contraband' => $inspection->contraband_status,
                'safety' => $inspection->safety_status,
            ]);

            return $inspection;
        });

        return redirect()
            ->route('operations.incidents', ['tab' => 'sweeps'])
            ->with('success', "Dormitory sweep logged for {$inspection->room_label}.");
    }

    public function storeIncident(Request $request, CentreScopeService $scope, BillingService $billing): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $data = $request->validate([
            'admission_id' => ['required', 'integer', 'exists:admissions,id'],
            'category' => ['required', 'string', 'max:40'],
            'severity' => ['required', 'in:info,low,medium,critical'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'action_taken' => ['nullable', 'string'],
            'damage_fee_amount' => ['nullable', 'numeric', 'min:0'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'create_maintenance_ticket' => ['nullable', 'boolean'],
            'share_with_parent' => ['nullable', 'boolean'],
            'notify_hq' => ['nullable', 'boolean'],
        ]);

        $admission = Admission::with('client')->findOrFail((int) $data['admission_id']);
        $scope->assertCanAccessCentre($user, (int) $admission->centre_id);

        $ticketId = null;
        if ($request->boolean('create_maintenance_ticket')) {
            $ticket = MaintenanceTicket::create([
                'ticket_no' => 'MNT-'.now()->format('Y').'-'.strtoupper(Str::random(4)),
                'centre_id' => $admission->centre_id,
                'title' => "Incident Damage: {$data['title']}",
                'description' => $data['description'],
                'urgency' => $data['severity'] === 'critical' ? 'critical' : 'medium',
                'status' => 'reported',
                'reported_by' => $user->id,
            ]);
            $ticketId = $ticket->id;
        }

        $damageFee = (float) ($data['damage_fee_amount'] ?? 0);
        $photoPath = $request->hasFile('photo') ? $request->file('photo')->store('incidents', 'local') : null;

        $incident = BehaviorIncident::create([
            'centre_id' => $admission->centre_id,
            'admission_id' => $admission->id,
            'client_id' => $admission->client_id,
            'occurred_at' => now(),
            'category' => $data['category'],
            'severity' => $data['severity'],
            'title' => $data['title'],
            'description' => $data['description'],
            'action_taken' => $data['action_taken'] ?? null,
            'maintenance_ticket_id' => $ticketId,
            'damage_fee_amount' => $damageFee > 0 ? $damageFee : null,
            'share_with_parent' => $request->boolean('share_with_parent'),
            'photo_path' => $photoPath,
            'reported_by' => $user->id,
        ]);

        if ($damageFee > 0) {
            $damTariff = ServiceTariff::where('code', 'TRF-DAM01')->first();
            $billing->postBillItem(
                $admission->client,
                (int) $admission->centre_id,
                "Damage Charge: {$data['title']}",
                1,
                $damageFee,
                'damage_incident',
                $incident->id,
                $damTariff
            );
        }

        AuditLogger::record('incident.logged', $incident, (int) $admission->centre_id, null, [
            'category' => $incident->category,
            'severity' => $incident->severity,
            'client_id' => $admission->client_id,
        ]);

        if (in_array($incident->severity, ['critical'], true) || $incident->category === 'contraband_alert' || $request->boolean('notify_hq')) {
            AlertService::notifyLeadershipAndCentreHead(
                (int) $admission->centre_id,
                $incident->severity === 'critical' ? 'critical' : 'warning',
                'behavior_alert',
                "Behavior Alert: {$admission->client->displayName()}",
                "{$incident->title} — {$incident->description}",
                route('clients.show', $admission->client_id)
            );
        }

        return back()->with('success', 'Behavior / Incident log recorded cleanly.');
    }

    public function reviewIncident(Request $request, BehaviorIncident $incident, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.override'), 403);
        $scope->assertCanAccessCentre($user, (int) $incident->centre_id);

        $incident->update([
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        AuditLogger::record('incident.reviewed', $incident, (int) $incident->centre_id);

        return back()->with('success', 'Incident marked as reviewed.');
    }

    public function handover(Request $request, CentreScopeService $scope, AccountabilityService $acc): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $accessibleCentres = $scope->accessibleCentres($user);
        $centreId = $scope->activeFormCentreId($user, $request->filled('centre_id') ? (int) $request->input('centre_id') : null);
        $logDate = $request->input('log_date', today()->toDateString());
        $shiftType = in_array((string) $request->input('shift_type'), ['day', 'night'], true)
            ? (string) $request->input('shift_type')
            : (now()->hour >= 18 ? 'night' : 'day');

        $activePasses = ResidentVisitPass::where('centre_id', $centreId)
            ->where('entry_type', 'home_pass')
            ->where('status', 'active')
            ->get();

        $todayMetrics = [
            'active_count' => Admission::where('centre_id', $centreId)->where('admission_status', 'active')->count(),
            'am_roll' => DailyRollCall::where('centre_id', $centreId)->whereDate('roll_date', $logDate)->where('shift', 'morning')->count(),
            'pm_roll' => DailyRollCall::where('centre_id', $centreId)->whereDate('roll_date', $logDate)->where('shift', 'evening')->count(),
            'sessions' => ProgramSession::where('centre_id', $centreId)->whereDate('session_date', $logDate)->count(),
            'incidents' => BehaviorIncident::where('centre_id', $centreId)->whereDate('occurred_at', $logDate)->count(),
            'meals_logged' => DailyMealLog::where('centre_id', $centreId)->whereDate('meal_date', $logDate)->count(),
            'sweeps_done' => HouseRoomInspection::where('centre_id', $centreId)->whereDate('inspection_date', $logDate)->count(),
            'active_passes' => $activePasses->count(),
            'overdue_passes' => $activePasses->filter(fn ($p) => $p->expected_return_at && $p->expected_return_at->isPast())->count(),
            'critical_tickets' => MaintenanceTicket::where('centre_id', $centreId)->where('urgency', 'critical')->where('status', '!=', 'verified_closed')->count(),
            'overdue_marejesho' => $acc->overdueUnretiredDisbursements()->filter(fn ($d) => (int) ($d->requisition?->centre_id ?? 0) === $centreId)->count(),
        ];

        $existingHandover = DailyCentreHandover::query()
            ->where('centre_id', $centreId)
            ->whereDate('log_date', $logDate)
            ->where('shift_type', $shiftType)
            ->first();

        $handovers = DailyCentreHandover::query()
            ->with(['centre', 'submitter', 'acknowledger'])
            ->whereIn('centre_id', $scope->activeScopeCentreIds($user))
            ->orderByDesc('log_date')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return view('operations.handover', compact('accessibleCentres', 'centreId', 'logDate', 'shiftType', 'todayMetrics', 'existingHandover', 'handovers'));
    }

    public function storeHandover(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'log_date' => ['required', 'date'],
            'shift_type' => ['nullable', 'in:day,night'],
            'summary_notes' => ['required', 'string'],
            'urgent_flags' => ['nullable', 'string'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);
        $shiftType = $data['shift_type'] ?? 'day';

        $handover = DailyCentreHandover::query()
            ->where('centre_id', $centreId)
            ->whereDate('log_date', $data['log_date'])
            ->where('shift_type', $shiftType)
            ->first();

        if ($handover) {
            $handover->update([
                'summary_notes' => $data['summary_notes'],
                'urgent_flags' => $data['urgent_flags'] ?? null,
                'submitted_by' => $user->id,
                'submitted_at' => now(),
            ]);
        } else {
            $handover = DailyCentreHandover::create([
                'centre_id' => $centreId,
                'log_date' => $data['log_date'],
                'shift_type' => $shiftType,
                'summary_notes' => $data['summary_notes'],
                'urgent_flags' => $data['urgent_flags'] ?? null,
                'submitted_by' => $user->id,
                'submitted_at' => now(),
            ]);
        }

        AuditLogger::record('handover.submitted', $handover, $centreId, null, [
            'log_date' => $data['log_date'],
            'shift_type' => $shiftType,
        ]);

        return back()->with('success', ucfirst($shiftType).' shift handover submitted cleanly.');
    }

    public function acknowledgeHandover(Request $request, DailyCentreHandover $handover, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);
        $scope->assertCanAccessCentre($user, (int) $handover->centre_id);

        if ((int) $handover->submitted_by === (int) $user->id && ! $user->hasPermission('settings.roles')) {
            abort(403, 'Separation of Duties: The incoming shift supervisor (a different staff member) must acknowledge this handover.');
        }

        $data = $request->validate([
            'acknowledgment_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $handover->update([
            'acknowledged_by' => $user->id,
            'acknowledged_at' => now(),
            'acknowledgment_notes' => $data['acknowledgment_notes'] ?? null,
        ]);

        AuditLogger::record('handover.acknowledged', $handover, (int) $handover->centre_id, null, [
            'shift_type' => $handover->shift_type,
            'acknowledged_by' => $user->id,
        ]);

        return back()->with('success', 'Shift handover acknowledged and accepted.');
    }

    public function visitors(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $accessibleCentres = $scope->accessibleCentres($user);
        $centreId = $scope->activeFormCentreId($user, $request->filled('centre_id') ? (int) $request->input('centre_id') : null);
        $scopedIds = $scope->activeScopeCentreIds($user);
        $filterType = in_array((string) $request->input('type', 'all'), ['all', 'visitor', 'home_pass', 'overdue'], true)
            ? (string) $request->input('type', 'all')
            : 'all';
        $search = trim((string) $request->input('q', ''));

        $admissions = Admission::query()
            ->with(['client', 'bed'])
            ->where('centre_id', $centreId)
            ->where('admission_status', 'active')
            ->orderBy('id')
            ->get();

        $overdueCount = ResidentVisitPass::query()
            ->whereIn('centre_id', $scopedIds)
            ->where('entry_type', 'home_pass')
            ->where('status', 'active')
            ->whereNotNull('expected_return_at')
            ->where('expected_return_at', '<', now())
            ->count();

        $visits = ResidentVisitPass::query()
            ->with(['client', 'admission', 'centre', 'logger'])
            ->whereIn('centre_id', $scopedIds)
            ->when($filterType === 'visitor', fn ($q) => $q->where('entry_type', 'visitor'))
            ->when($filterType === 'home_pass', fn ($q) => $q->where('entry_type', 'home_pass'))
            ->when($filterType === 'overdue', fn ($q) => $q->where('entry_type', 'home_pass')->where('status', 'active')->whereNotNull('expected_return_at')->where('expected_return_at', '<', now()))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('visitor_or_escort_name', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhereHas('client', fn ($cq) => $cq->where('full_name', 'like', $like)->orWhere('client_code', 'like', $like));
                });
            })
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('started_at')
            ->paginate(25)
            ->withQueryString();

        return view('operations.visitors', compact('accessibleCentres', 'centreId', 'admissions', 'visits', 'filterType', 'search', 'overdueCount'));
    }

    public function storeVisitorPass(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $data = $request->validate([
            'admission_id' => ['required', 'integer', 'exists:admissions,id'],
            'entry_type' => ['required', 'in:visitor,home_pass'],
            'visitor_or_escort_name' => ['required', 'string', 'max:191'],
            'relationship' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'items_brought' => ['nullable', 'string', 'max:255'],
            'contraband_cleared' => ['nullable', 'boolean'],
            'is_overnight' => ['nullable', 'boolean'],
            'probation_override_approved' => ['nullable', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:255'],
            'expected_return_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $admission = Admission::with('client')->findOrFail((int) $data['admission_id']);
        $scope->assertCanAccessCentre($user, (int) $admission->centre_id);

        $inProbation = $admission->isInProbation();
        $isOvernight = $request->boolean('is_overnight');
        $contrabandCleared = $request->boolean('contraband_cleared');
        $overrideApproved = $request->boolean('probation_override_approved');
        $overrideReason = trim((string) ($data['override_reason'] ?? ''));
        $canOverride = $user->hasPermission('operations.override');

        if ($data['entry_type'] === 'visitor' && ! $contrabandCleared) {
            return back()->withInput()->withErrors([
                'contraband_cleared' => 'All visitor items must be inspected and cleared of contraband before entry.',
            ]);
        }

        if ($inProbation && $isOvernight) {
            abort_unless($canOverride, 403, '90-Day Probation Rule: Overnight off-premise stays require House Manager / HQ approval.');
            if (! $overrideApproved || $overrideReason === '') {
                return back()->withInput()->withErrors([
                    'override_reason' => '90-Day Probation Rule: Overnight pass during first 90 days requires an explicit House Manager override reason.',
                ]);
            }
        }

        if ($inProbation) {
            abort_unless($canOverride, 403, '90-Day Probation Rule: Visits and passes during the first 90 days require House Manager approval.');
        }

        $record = ResidentVisitPass::create([
            'centre_id' => $admission->centre_id,
            'admission_id' => $admission->id,
            'client_id' => $admission->client_id,
            'entry_type' => $data['entry_type'],
            'visitor_or_escort_name' => $data['visitor_or_escort_name'],
            'relationship' => $data['relationship'],
            'phone' => $data['phone'] ?? null,
            'items_brought' => $data['items_brought'] ?? null,
            'contraband_cleared' => $contrabandCleared,
            'is_overnight' => $isOvernight,
            'probation_override_approved' => $inProbation ? true : $overrideApproved,
            'override_reason' => $overrideReason !== '' ? $overrideReason : ($inProbation ? 'House Manager Probation Approval' : null),
            'started_at' => now(),
            'expected_return_at' => ! empty($data['expected_return_at']) ? $data['expected_return_at'] : null,
            'status' => 'active',
            'notes' => $data['notes'] ?? null,
            'logged_by' => $user->id,
        ]);

        AuditLogger::record('operations.visitor_pass_logged', $record, (int) $admission->centre_id, null, [
            'type' => $record->entry_type,
            'in_probation' => $inProbation,
            'overnight' => $isOvernight,
        ], $record->override_reason);

        return back()->with('success', ucfirst(str_replace('_', ' ', $record->entry_type)).' logged.');
    }

    public function escalateOverduePass(Request $request, ResidentVisitPass $visitPass, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);
        $scope->assertCanAccessCentre($user, (int) $visitPass->centre_id);

        $visitPass->loadMissing(['client', 'centre']);
        AlertService::notifyLeadershipAndCentreHead(
            (int) $visitPass->centre_id,
            'critical',
            'overdue_home_pass',
            "OVERDUE HOME PASS ALERT: {$visitPass->client?->displayName()}",
            "Resident {$visitPass->client?->displayName()} ({$visitPass->client?->client_code}) was due back on {$visitPass->expected_return_at?->format('d M Y H:i')}. Escort: {$visitPass->visitor_or_escort_name} ({$visitPass->phone}). Escalated by {$user->name}.",
            route('operations.visitors', ['type' => 'overdue'])
        );

        AuditLogger::record('operations.visitor_pass_overdue_escalated', $visitPass, (int) $visitPass->centre_id);

        return back()->with('success', "Critical overdue alert dispatched to Leadership for {$visitPass->client?->displayName()}.");
    }

    public function printVisitorPass(Request $request, ResidentVisitPass $visitPass, CentreScopeService $scope, CompanyProfileService $profileSvc): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);
        $scope->assertCanAccessCentre($user, (int) $visitPass->centre_id);

        $visitPass->load(['client', 'admission.bed', 'centre', 'logger']);
        $companyProfile = $profileSvc->get();

        return view('operations.visitor-pass-print', compact('visitPass', 'companyProfile'));
    }

    public function completeVisitorPass(Request $request, ResidentVisitPass $visitPass, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);
        $scope->assertCanAccessCentre($user, (int) $visitPass->centre_id);

        $visitPass->update([
            'status' => 'completed',
            'ended_at' => now(),
        ]);

        AuditLogger::record('operations.visitor_pass_completed', $visitPass, (int) $visitPass->centre_id);

        return back()->with('success', 'Check-out / return recorded.');
    }

    private function isRollDateLocked(int $centreId, string $rollDate): bool
    {
        if ($rollDate < today()->toDateString()) {
            return true;
        }

        return DailyCentreHandover::query()
            ->where('centre_id', $centreId)
            ->whereDate('log_date', $rollDate)
            ->exists();
    }
}
