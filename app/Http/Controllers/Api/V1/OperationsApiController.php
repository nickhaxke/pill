<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\BehaviorIncident;
use App\Models\DailyCentreHandover;
use App\Models\DailyMealLog;
use App\Models\DailyRollCall;
use App\Models\ProgramSession;
use App\Models\SessionAttendance;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsApiController extends Controller
{
    public function rollCallIndex(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['operations.write', 'operations.override', 'clients.view']), 403);

        $accessibleIds = $user->accessibleCentreIds();
        if (empty($accessibleIds)) {
            return response()->json([
                'ok' => true,
                'centre_id' => null,
                'roll_date' => now()->toDateString(),
                'shift' => now()->hour < 14 ? 'morning' : 'evening',
                'already_submitted' => false,
                'residents' => [],
            ]);
        }

        $centreId = $request->filled('centre_id') && is_numeric($request->query('centre_id'))
            ? $scope->activeFormCentreId($user, (int) $request->query('centre_id'))
            : $accessibleIds[0];

        $rollDate = (string) ($request->query('date') ?: now()->toDateString());
        $shift = in_array($request->query('shift'), ['morning', 'evening'], true)
            ? (string) $request->query('shift')
            : (now()->hour < 14 ? 'morning' : 'evening');

        $admissions = Admission::with(['client', 'bed'])
            ->where('centre_id', $centreId)
            ->where('admission_status', 'active')
            ->orderBy('id')
            ->get();

        $existing = DailyRollCall::where('centre_id', $centreId)
            ->whereDate('roll_date', $rollDate)
            ->where('shift', $shift)
            ->get()
            ->keyBy('admission_id');

        $residents = $admissions->map(function (Admission $adm) use ($existing): array {
            $rec = $existing->get($adm->id);

            return [
                'admission_id' => (int) $adm->id,
                'client_id' => (int) $adm->client_id,
                'client_code' => (string) ($adm->client?->client_code ?? ''),
                'full_name' => (string) ($adm->client?->full_name ?? 'Resident'),
                'room_bed' => $adm->bed ? ($adm->bed->room_name.' · '.$adm->bed->bed_label) : 'No bed',
                'status' => (string) ($rec?->status ?? 'present'),
                'note' => (string) ($rec?->note ?? ''),
            ];
        })->values();

        return response()->json([
            'ok' => true,
            'centre_id' => $centreId,
            'roll_date' => $rollDate,
            'shift' => $shift,
            'already_submitted' => $existing->isNotEmpty(),
            'residents' => $residents,
        ]);
    }

    public function rollCallStore(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'operations.write'), 403, 'Unauthorized to submit roll calls.');

        $data = $request->validate([
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'roll_date' => ['required', 'date'],
            'shift' => ['required', 'in:morning,evening'],
            'statuses' => ['required', 'array', 'min:1'],
            'statuses.*' => ['required', 'in:present,sick,hospital,authorized_leave,absent_missing'],
            'notes' => ['nullable', 'array'],
            'override_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);

        $already = DailyRollCall::where('centre_id', $centreId)
            ->whereDate('roll_date', $data['roll_date'])
            ->where('shift', $data['shift'])
            ->exists();

        if ($already && ! $authz->hasPermission($user, 'operations.override')) {
            return response()->json([
                'ok' => false,
                'message' => 'Roll call for this shift is already submitted and locked.',
            ], 403);
        }

        $missingNames = [];
        $count = 0;

        DB::transaction(function () use ($data, $centreId, $user, &$missingNames, &$count) {
            $admissions = Admission::with('client')
                ->where('centre_id', $centreId)
                ->whereIn('id', array_keys($data['statuses']))
                ->get()
                ->keyBy('id');

            foreach ($data['statuses'] as $admId => $status) {
                $adm = $admissions->get((int) $admId);
                if (! $adm) {
                    continue;
                }

                $rec = DailyRollCall::where('admission_id', $adm->id)
                    ->whereDate('roll_date', $data['roll_date'])
                    ->where('shift', $data['shift'])
                    ->first();

                $attrs = [
                    'centre_id' => $centreId,
                    'client_id' => $adm->client_id,
                    'status' => $status,
                    'note' => $data['notes'][$admId] ?? null,
                    'recorded_by' => $user->id,
                ];

                if ($rec) {
                    $rec->update($attrs);
                } else {
                    DailyRollCall::create(array_merge($attrs, [
                        'admission_id' => $adm->id,
                        'roll_date' => $data['roll_date'],
                        'shift' => $data['shift'],
                    ]));
                }

                if ($status === 'absent_missing' && $adm->client) {
                    $missingNames[] = $adm->client->full_name;
                }
                $count++;
            }
        });

        if (! empty($missingNames)) {
            AlertService::notifyLeadershipAndCentreHead(
                $centreId,
                'critical',
                'roll_call_missing',
                'Resident Missing / Absent Alert',
                'Missing in '.$data['shift'].' roll call ('.$data['roll_date'].'): '.implode(', ', $missingNames),
                '/operations/roll-call'
            );
        }

        AuditLogger::record('api.operations.rollcall_submitted', DailyRollCall::class, $centreId, null, [
            'roll_date' => $data['roll_date'],
            'shift' => $data['shift'],
            'records' => $count,
        ]);

        return response()->json([
            'ok' => true,
            'synced_count' => $count,
        ]);
    }

    public function handoversIndex(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['operations.write', 'operations.override', 'clients.view']), 403);

        $centreIds = $user->accessibleCentreIds();
        $items = empty($centreIds)
            ? collect()
            : DailyCentreHandover::with(['centre', 'submitter'])
                ->whereIn('centre_id', $centreIds)
                ->latest('id')
                ->limit(25)
                ->get()
                ->map(fn (DailyCentreHandover $h) => [
                    'id' => (int) $h->id,
                    'centre_code' => (string) ($h->centre?->code ?? '—'),
                    'log_date' => $h->log_date?->toDateString() ?? (string) $h->log_date,
                    'shift_type' => (string) $h->shift_type,
                    'summary_notes' => (string) $h->summary_notes,
                    'urgent_flags' => (string) ($h->urgent_flags ?? ''),
                    'submitted_by' => (string) ($h->submitter?->name ?? 'Supervisor'),
                    'created_at' => $h->created_at?->diffForHumans() ?? '',
                ])->values();

        return response()->json(['ok' => true, 'handovers' => $items]);
    }

    public function handoversStore(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'operations.write'), 403);

        $data = $request->validate([
            'centre_id' => ['nullable', 'integer', 'exists:centres,id'],
            'shift_type' => ['required', 'in:day,night,morning,evening'],
            'summary_notes' => ['required', 'string', 'max:2000'],
            'urgent_flags' => ['nullable', 'string', 'max:1000'],
        ]);

        $centreId = $scope->activeFormCentreId($user, isset($data['centre_id']) ? (int) $data['centre_id'] : null);

        $handover = DailyCentreHandover::create([
            'centre_id' => $centreId,
            'log_date' => now()->toDateString(),
            'shift_type' => $data['shift_type'],
            'summary_notes' => trim($data['summary_notes']),
            'urgent_flags' => ! empty($data['urgent_flags']) ? trim((string) $data['urgent_flags']) : null,
            'submitted_by' => $user->id,
            'submitted_at' => now(),
        ]);

        AlertService::notifyLeadershipAndCentreHead(
            $centreId,
            ! empty($handover->urgent_flags) ? 'warning' : 'info',
            'shift_handover',
            'Shift Handover Submitted',
            ucfirst($handover->shift_type).' shift handover submitted by '.$user->name.'.',
            '/operations/handover'
        );

        AuditLogger::record('api.operations.handover_created', $handover, $centreId);

        return response()->json(['ok' => true, 'id' => $handover->id], 201);
    }

    public function mealsIndex(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['kitchen.manage', 'operations.write', 'operations.override']), 403);

        $centreIds = $user->accessibleCentreIds();
        $items = empty($centreIds)
            ? collect()
            : DailyMealLog::with(['centre', 'logger'])
                ->whereIn('centre_id', $centreIds)
                ->latest('id')
                ->limit(25)
                ->get()
                ->map(fn (DailyMealLog $m) => [
                    'id' => (int) $m->id,
                    'centre_code' => (string) ($m->centre?->code ?? '—'),
                    'meal_date' => $m->meal_date?->toDateString() ?? (string) $m->meal_date,
                    'meal_slot' => (string) $m->meal_slot,
                    'menu_description' => (string) $m->menu_description,
                    'portions_served' => (int) $m->portions_served,
                    'logged_by' => (string) ($m->logger?->name ?? 'Kitchen'),
                ])->values();

        return response()->json(['ok' => true, 'meals' => $items]);
    }

    public function mealsStore(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['kitchen.manage', 'operations.write']), 403);

        $data = $request->validate([
            'centre_id' => ['nullable', 'integer', 'exists:centres,id'],
            'meal_slot' => ['required', 'in:breakfast,lunch,dinner,snack'],
            'menu_description' => ['required', 'string', 'max:500'],
            'portions_served' => ['required', 'integer', 'min:1', 'max:1000'],
            'special_diet_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $centreId = $scope->activeFormCentreId($user, isset($data['centre_id']) ? (int) $data['centre_id'] : null);
        $headcount = Admission::where('centre_id', $centreId)->where('admission_status', 'active')->count();

        $meal = DailyMealLog::create([
            'centre_id' => $centreId,
            'meal_date' => now()->toDateString(),
            'meal_slot' => $data['meal_slot'],
            'menu_description' => trim($data['menu_description']),
            'active_headcount' => max($headcount, (int) $data['portions_served']),
            'portions_served' => (int) $data['portions_served'],
            'special_diet_notes' => $data['special_diet_notes'] ?? null,
            'logged_by' => $user->id,
        ]);

        AuditLogger::record('api.kitchen.meal_logged', $meal, $centreId);

        return response()->json(['ok' => true, 'id' => $meal->id], 201);
    }

    public function incidentsStore(Request $request, CentreScopeService $scope, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'operations.write'), 403);

        $data = $request->validate([
            'admission_id' => ['required', 'integer', 'exists:admissions,id'],
            'category' => ['required', 'string', 'max:60'],
            'severity' => ['required', 'in:low,medium,high,critical'],
            'title' => ['required', 'string', 'max:191'],
            'description' => ['required', 'string', 'max:2000'],
            'action_taken' => ['nullable', 'string', 'max:1000'],
        ]);

        $adm = Admission::findOrFail((int) $data['admission_id']);
        $centreId = $scope->activeFormCentreId($user, (int) $adm->centre_id);

        $incident = BehaviorIncident::create([
            'centre_id' => $centreId,
            'admission_id' => $adm->id,
            'client_id' => $adm->client_id,
            'occurred_at' => now(),
            'category' => $data['category'],
            'severity' => $data['severity'],
            'title' => trim($data['title']),
            'description' => trim($data['description']),
            'action_taken' => $data['action_taken'] ?? null,
            'reported_by' => $user->id,
        ]);

        if (in_array($incident->severity, ['high', 'critical'], true)) {
            AlertService::notifyLeadershipAndCentreHead(
                $centreId,
                'critical',
                'behavior_incident',
                'Urgent Incident: '.$incident->title,
                $incident->description,
                '/operations'
            );
        }

        AuditLogger::record('api.operations.incident_reported', $incident, $centreId);

        return response()->json(['ok' => true, 'id' => $incident->id], 201);
    }

    public function sessionsIndex(Request $request, CentreScopeService $scope): JsonResponse
    {
        $user = $request->user();
        $centres = $scope->accessibleCentres($user);
        $centreIds = $centres->pluck('id')->map(fn ($id) => (int) $id)->all();

        $sessions = empty($centreIds)
            ? collect()
            : ProgramSession::with(['centre:id,code,name', 'facilitator:id,name', 'logger:id,name'])
                ->withCount(['attendances as attended_count' => fn ($q) => $q->where('attended', true)])
                ->whereIn('centre_id', $centreIds)
                ->latest('session_date')
                ->latest('id')
                ->limit(40)
                ->get()
                ->map(fn (ProgramSession $s) => [
                    'id' => (int) $s->id,
                    'centre_id' => (int) $s->centre_id,
                    'centre_code' => (string) ($s->centre?->code ?? '—'),
                    'centre_name' => (string) ($s->centre?->name ?? '—'),
                    'session_date' => $s->session_date?->format('d M Y') ?? '',
                    'start_time' => (string) ($s->start_time ?? ''),
                    'end_time' => (string) ($s->end_time ?? ''),
                    'session_type' => (string) ($s->session_type ?? 'founder_talk'),
                    'type_label' => ucwords(str_replace('_', ' ', (string) ($s->session_type ?? 'founder_talk'))),
                    'topic' => (string) $s->topic,
                    'facilitator_name' => (string) ($s->facilitator_name ?: ($s->facilitator?->name ?? $s->logger?->name ?? 'Facilitator')),
                    'summary_notes' => (string) ($s->summary_notes ?? ''),
                    'attended_count' => (int) ($s->attended_count ?? 0),
                ])->values();

        $residents = empty($centreIds)
            ? collect()
            : Admission::with('client:id,client_code,full_name')
                ->whereIn('centre_id', $centreIds)
                ->where('admission_status', 'active')
                ->orderBy('id')
                ->limit(80)
                ->get()
                ->map(fn (Admission $a) => [
                    'admission_id' => (int) $a->id,
                    'client_id' => (int) $a->client_id,
                    'centre_id' => (int) $a->centre_id,
                    'full_name' => (string) ($a->client?->full_name ?? 'Resident'),
                ])->values();

        return response()->json([
            'ok' => true,
            'centres' => $centres->map(fn ($c) => ['id' => (int) $c->id, 'code' => (string) $c->code, 'name' => (string) $c->name])->values(),
            'sessions' => $sessions,
            'residents' => $residents,
        ]);
    }

    public function sessionsStore(Request $request, CentreScopeService $scope): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'centre_id' => ['nullable', 'integer', 'exists:centres,id'],
            'session_date' => ['nullable', 'date'],
            'start_time' => ['nullable', 'string', 'max:10'],
            'end_time' => ['nullable', 'string', 'max:10'],
            'session_type' => ['required', 'string', 'max:60'],
            'topic' => ['required', 'string', 'max:191'],
            'facilitator_name' => ['nullable', 'string', 'max:191'],
            'summary_notes' => ['required', 'string', 'max:4000'],
            'attended_admission_ids' => ['nullable', 'array'],
            'attended_admission_ids.*' => ['integer', 'exists:admissions,id'],
        ]);

        $centreId = $scope->activeFormCentreId($user, isset($data['centre_id']) ? (int) $data['centre_id'] : null);

        $session = DB::transaction(function () use ($data, $centreId, $user) {
            $ps = ProgramSession::create([
                'centre_id' => $centreId,
                'session_date' => $data['session_date'] ?? today()->toDateString(),
                'start_time' => $data['start_time'] ?? now()->format('H:i'),
                'end_time' => $data['end_time'] ?? now()->addHour()->format('H:i'),
                'session_type' => $data['session_type'],
                'topic' => trim($data['topic']),
                'facilitator_user_id' => $user->id,
                'facilitator_name' => trim((string) ($data['facilitator_name'] ?? '')) ?: $user->name,
                'summary_notes' => trim($data['summary_notes']),
                'logged_by' => $user->id,
            ]);

            $attendedIds = $data['attended_admission_ids'] ?? [];
            if (! empty($attendedIds)) {
                $admissions = Admission::whereIn('id', $attendedIds)->get();
                foreach ($admissions as $adm) {
                    SessionAttendance::create([
                        'program_session_id' => $ps->id,
                        'admission_id' => $adm->id,
                        'client_id' => $adm->client_id,
                        'attended' => true,
                        'participation_level' => 'active',
                    ]);
                }
            }

            return $ps;
        });

        AlertService::notifyLeadershipAndCentreHead(
            $centreId,
            'info',
            'recovery_session',
            'New Recovery Lesson: '.$session->topic,
            "Published by {$session->facilitator_name}."
        );

        AuditLogger::record('api.operations.session_created', $session, $centreId);

        return response()->json([
            'ok' => true,
            'id' => (int) $session->id,
            'message' => "Recovery session '{$session->topic}' published.",
        ], 201);
    }
}
