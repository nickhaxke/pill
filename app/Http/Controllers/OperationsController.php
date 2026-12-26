<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\AuditLog;
use App\Models\BehaviorIncident;
use App\Models\DailyCentreHandover;
use App\Models\DailyRollCall;
use App\Models\MaintenanceTicket;
use App\Models\ProgramSession;
use App\Models\ResidentVisitPass;
use App\Models\ServiceTariff;
use App\Models\SessionAttendance;
use App\Models\SystemLookup;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\BillingService;
use App\Services\CentreScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OperationsController extends Controller
{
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
            ->where('centre_id', $centreId)
            ->whereDate('roll_date', $rollDate)
            ->where('shift', $shift)
            ->get()
            ->keyBy('admission_id');

        $isTimeLocked = $this->isRollDateLocked($centreId, $rollDate);

        return view('operations.roll-call', compact(
            'accessibleCentres',
            'centreId',
            'rollDate',
            'shift',
            'admissions',
            'existingLogs',
            'isTimeLocked',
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
        $isLocked = $this->isRollDateLocked($centreId, $data['roll_date']);

        if ($isLocked) {
            abort_unless($user->roleEnum()->canOverrideDailyLock(), 403, 'Daily log is locked (>24h or handover submitted). Supervisor/Manager override required.');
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

        return back()->with('success', 'Roll call saved cleanly.');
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

        $admissions = Admission::query()
            ->with('client')
            ->where('centre_id', $centreId)
            ->where('admission_status', 'active')
            ->get();

        $incidents = BehaviorIncident::query()
            ->with(['client', 'centre', 'reporter', 'reviewer', 'maintenanceTicket'])
            ->whereIn('centre_id', $scopedIds)
            ->orderByDesc('occurred_at')
            ->limit(25)
            ->get();

        $incidentCategories = SystemLookup::forGroup('incident_category');

        return view('operations.incidents', compact('accessibleCentres', 'centreId', 'admissions', 'incidents', 'incidentCategories'));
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

    public function handover(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $accessibleCentres = $scope->accessibleCentres($user);
        $centreId = $scope->activeFormCentreId($user, $request->filled('centre_id') ? (int) $request->input('centre_id') : null);
        $logDate = $request->input('log_date', today()->toDateString());

        $todayMetrics = [
            'active_count' => Admission::where('centre_id', $centreId)->where('admission_status', 'active')->count(),
            'am_roll' => DailyRollCall::where('centre_id', $centreId)->whereDate('roll_date', $logDate)->where('shift', 'morning')->count(),
            'pm_roll' => DailyRollCall::where('centre_id', $centreId)->whereDate('roll_date', $logDate)->where('shift', 'evening')->count(),
            'sessions' => ProgramSession::where('centre_id', $centreId)->whereDate('session_date', $logDate)->count(),
            'incidents' => BehaviorIncident::where('centre_id', $centreId)->whereDate('occurred_at', $logDate)->count(),
        ];

        $existingHandover = DailyCentreHandover::query()
            ->where('centre_id', $centreId)
            ->whereDate('log_date', $logDate)
            ->first();

        $handovers = DailyCentreHandover::query()
            ->with(['centre', 'submitter'])
            ->whereIn('centre_id', $scope->activeScopeCentreIds($user))
            ->orderByDesc('log_date')
            ->limit(15)
            ->get();

        return view('operations.handover', compact('accessibleCentres', 'centreId', 'logDate', 'todayMetrics', 'existingHandover', 'handovers'));
    }

    public function storeHandover(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'log_date' => ['required', 'date'],
            'summary_notes' => ['required', 'string'],
            'urgent_flags' => ['nullable', 'string'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);

        $handover = DailyCentreHandover::query()
            ->where('centre_id', $centreId)
            ->whereDate('log_date', $data['log_date'])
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
                'summary_notes' => $data['summary_notes'],
                'urgent_flags' => $data['urgent_flags'] ?? null,
                'submitted_by' => $user->id,
                'submitted_at' => now(),
            ]);
        }

        AuditLogger::record('handover.submitted', $handover, $centreId, null, ['log_date' => $data['log_date']]);

        return back()->with('success', 'End-of-day centre handover submitted.');
    }

    public function visitors(Request $request, CentreScopeService $scope): View
    {
        $user = $request->user();
        abort_unless($user->hasPermission('operations.write'), 403);

        $accessibleCentres = $scope->accessibleCentres($user);
        $centreId = $scope->activeFormCentreId($user, $request->filled('centre_id') ? (int) $request->input('centre_id') : null);
        $filterType = (string) $request->input('type', 'all');

        $admissions = Admission::query()
            ->with(['client', 'bed'])
            ->where('centre_id', $centreId)
            ->where('admission_status', 'active')
            ->orderBy('id')
            ->get();

        $visits = ResidentVisitPass::query()
            ->with(['client', 'admission', 'centre', 'logger'])
            ->whereIn('centre_id', $scope->activeScopeCentreIds($user))
            ->when($filterType !== 'all', fn ($q) => $q->where('entry_type', $filterType))
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('started_at')
            ->limit(60)
            ->get();

        return view('operations.visitors', compact('accessibleCentres', 'centreId', 'admissions', 'visits', 'filterType'));
    }

    public function storeVisitorPass(Request $request, CentreScopeService $scope): RedirectResponse
    {
        $user = $request->user();
        $role = $user->roleEnum();
        abort_unless($role->canWriteDailyOps(), 403);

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

        if ($data['entry_type'] === 'visitor' && ! $contrabandCleared) {
            return back()->withInput()->withErrors([
                'contraband_cleared' => 'All visitor items must be inspected and cleared of contraband before entry.',
            ]);
        }

        if ($inProbation && $isOvernight) {
            abort_unless($role->canOverrideDailyLock(), 403, '90-Day Probation Rule: Overnight off-premise stays require House Manager / HQ approval.');
            if (! $overrideApproved || $overrideReason === '') {
                return back()->withInput()->withErrors([
                    'override_reason' => '90-Day Probation Rule: Overnight pass during first 90 days requires an explicit House Manager override reason.',
                ]);
            }
        }

        if ($inProbation) {
            abort_unless($role->canOverrideDailyLock(), 403, '90-Day Probation Rule: Visits and passes during the first 90 days require House Manager approval.');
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
