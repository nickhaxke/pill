<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\AppSetting;
use App\Models\DailyRollCall;
use App\Models\MobileDeviceToken;
use App\Models\NursingVital;
use App\Models\OpdConsultation;
use App\Models\User;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use App\Services\CompanyProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MobileAppController extends Controller
{
    /**
     * Public dynamic PWA Web App Manifest using live institutional branding.
     */
    public function manifest(CompanyProfileService $companyProfile): JsonResponse
    {
        $brand = $companyProfile->brandSummary();
        $name = $brand['name'] !== '' ? $brand['name'] : 'SHMS';

        $icons = [
            [
                'src' => url('/icons/icon-192.png'),
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ],
            [
                'src' => url('/icons/icon-512.png'),
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ],
        ];

        return response()->json([
            'name' => $name.' — SHMS',
            'short_name' => 'SHMS',
            'description' => 'Sober House Management System — Operations, Clinical Care, Finance & Governance',
            'start_url' => '/dashboard',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'background_color' => '#0F172A',
            'theme_color' => '#0F172A',
            'icons' => $icons,
        ])->header('Content-Type', 'application/manifest+json');
    }

    /**
     * Lightweight connectivity & CSRF refresh endpoint for PWA and Flutter WebView offline sync.
     */
    public function ping(Request $request): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'user_id' => $request->user()?->id,
            'csrf_token' => csrf_token(),
            'server_time' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Poll unread notifications (Approvals, Critical Alerts, Handovers) for local Android/PWA push alerts.
     */
    public function pollNotifications(Request $request): JsonResponse
    {
        $user = $request->user();
        $sinceId = max(0, (int) $request->query('since_id', 0));

        $items = $user->systemNotifications()
            ->whereNull('read_at')
            ->when($sinceId > 0, fn ($q) => $q->where('id', '>', $sinceId))
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(fn ($n) => [
                'id' => (int) $n->id,
                'severity' => (string) $n->severity,
                'category' => (string) $n->category,
                'title' => (string) $n->title,
                'message' => (string) $n->message,
                'action_url' => $n->action_url ? (string) $n->action_url : '/dashboard',
                'created_at' => $n->created_at?->toIso8601String(),
            ])
            ->values();

        $unreadCount = $user->systemNotifications()->whereNull('read_at')->count();

        return response()->json([
            'ok' => true,
            'unread_count' => $unreadCount,
            'latest_id' => (int) ($items->max('id') ?? $sinceId),
            'notifications' => $items,
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Register or refresh a mobile device push token for the authenticated user.
     */
    public function registerDeviceToken(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'token' => ['required', 'string', 'min:10', 'max:255'],
            'platform' => ['nullable', 'in:android,ios,web'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $record = MobileDeviceToken::updateOrCreate(
            ['token' => trim($data['token'])],
            [
                'user_id' => $user->id,
                'platform' => $data['platform'] ?? 'android',
                'device_name' => $data['device_name'] ?? null,
                'is_active' => true,
                'last_seen_at' => now(),
            ]
        );

        return response()->json([
            'ok' => true,
            'id' => $record->id,
            'platform' => $record->platform,
        ]);
    }

    /**
     * Deactivate a device push token (e.g. on sign out).
     */
    public function unregisterDeviceToken(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = trim((string) $request->input('token', ''));

        if ($token !== '') {
            MobileDeviceToken::where('user_id', $user->id)
                ->where('token', $token)
                ->update(['is_active' => false]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Process queued offline submissions (Roll Call & Nursing Vitals) safely under full RBAC & transactions.
     */
    public function offlineSync(
        Request $request,
        CentreScopeService $scope,
        AuthorizationService $authz
    ): JsonResponse {
        $user = $request->user();

        $validated = $request->validate([
            'type' => ['required', 'in:roll_call,nursing_vitals'],
            'payload' => ['required', 'array'],
            'queued_at' => ['nullable', 'string', 'max:60'],
        ]);

        if ($validated['type'] === 'roll_call') {
            return $this->syncRollCall($user, $validated['payload'], $scope);
        }

        return $this->syncNursingVitals($user, $validated['payload'], $authz);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function syncRollCall(User $user, array $payload, CentreScopeService $scope): JsonResponse
    {
        abort_unless($user->hasPermission('operations.write'), 403, 'Unauthorized to record roll calls.');

        $validator = validator($payload, [
            'centre_id' => ['required', 'integer', 'exists:centres,id'],
            'roll_date' => ['required', 'date'],
            'shift' => ['required', 'in:morning,evening'],
            'statuses' => ['required', 'array', 'min:1'],
            'statuses.*' => ['required', 'in:present,sick,hospital,authorized_leave,absent_missing'],
            'notes' => ['nullable', 'array'],
            'override_reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        $centreId = $scope->activeFormCentreId($user, (int) $data['centre_id']);

        $alreadySubmitted = DailyRollCall::query()
            ->where('centre_id', $centreId)
            ->whereDate('roll_date', $data['roll_date'])
            ->where('shift', $data['shift'])
            ->exists();

        if ($alreadySubmitted) {
            if (! $user->hasPermission('operations.override')) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Roll call for this date/shift is already submitted & locked.',
                ], 403);
            }
            if (trim((string) ($data['override_reason'] ?? '')) === '') {
                $data['override_reason'] = 'Synced from offline mobile queue';
            }
        }

        $missingNames = [];
        $count = 0;

        DB::transaction(function () use ($data, $centreId, $user, &$missingNames, &$count) {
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

                $attrs = [
                    'centre_id' => $centreId,
                    'client_id' => $adm->client_id,
                    'status' => $status,
                    'note' => $data['notes'][$admissionId] ?? null,
                    'recorded_by' => $user->id,
                ];

                if ($record) {
                    $record->update($attrs);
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
                'Resident Missing / Absent Alert (Offline Sync)',
                'Absent/Missing reported in '.$data['shift'].' roll call ('.$data['roll_date'].'): '.implode(', ', $missingNames),
                route('operations.rollcall', ['centre_id' => $centreId, 'date' => $data['roll_date']])
            );
        }

        AuditLogger::record('operations.rollcall_offline_synced', DailyRollCall::class, $centreId, null, [
            'roll_date' => $data['roll_date'],
            'shift' => $data['shift'],
            'records' => $count,
        ]);

        return response()->json([
            'ok' => true,
            'type' => 'roll_call',
            'synced_count' => $count,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function syncNursingVitals(User $user, array $payload, AuthorizationService $authz): JsonResponse
    {
        abort_unless($authz->hasPermission($user, 'clinical.nurse'), 403, 'Unauthorized to record nursing vitals.');

        $validator = validator($payload, [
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

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        $admission = ! empty($data['admission_id']) ? Admission::findOrFail((int) $data['admission_id']) : null;
        $intake = ! empty($data['admission_intake_id']) ? AdmissionIntake::findOrFail((int) $data['admission_intake_id']) : null;
        $opd = ! empty($data['opd_consultation_id']) ? OpdConsultation::findOrFail((int) $data['opd_consultation_id']) : null;

        $centreId = (int) ($admission?->centre_id ?? $intake?->centre_id ?? $opd->centre_id);
        $clientId = (int) ($admission?->client_id ?? $intake?->client_id ?? $opd->client_id);
        $authz->assertClinicalCentreScope($user, $centreId);

        $sysMax = AppSetting::intVal('vital_alert_bp_sys_max', 160);
        $diaMax = AppSetting::intVal('vital_alert_bp_dia_max', 100);
        $pulseMax = AppSetting::intVal('vital_alert_pulse_max', 115);
        $tempMax = (float) AppSetting::getVal('vital_alert_temp_max', '38.0');
        $withdrawalMin = AppSetting::intVal('vital_alert_withdrawal_min', 15);

        $autoAbnormal = (! empty($data['bp_systolic']) && (int) $data['bp_systolic'] >= $sysMax)
            || (! empty($data['bp_diastolic']) && (int) $data['bp_diastolic'] >= $diaMax)
            || (! empty($data['pulse']) && (int) $data['pulse'] >= $pulseMax)
            || (! empty($data['temp_c']) && (float) $data['temp_c'] >= $tempMax)
            || (! empty($data['withdrawal_score']) && (int) $data['withdrawal_score'] >= $withdrawalMin);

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
            'is_abnormal_flagged' => ! empty($data['is_abnormal_flagged']) || $autoAbnormal,
        ]);

        if ($vital->is_abnormal_flagged) {
            AlertService::notifyCentreDoctors(
                $centreId,
                'Abnormal Vitals Alert (Offline Sync)',
                'Abnormal nursing vitals recorded for client #'.$clientId.' (BP '.($vital->bp_systolic ?? '-').'/'.($vital->bp_diastolic ?? '-').', Temp '.($vital->temp_c ?? '-').'C).',
                route('clinical.doctor')
            );
        }

        AuditLogger::record('clinical.vitals_offline_synced', $vital, $centreId);

        return response()->json([
            'ok' => true,
            'type' => 'nursing_vitals',
            'vital_id' => $vital->id,
            'is_abnormal_flagged' => (bool) $vital->is_abnormal_flagged,
        ]);
    }
}
