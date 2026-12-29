<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\MobileDeviceToken;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\OrgStructureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class OrgAndAppApiController extends Controller
{
    public function orgStructure(Request $request, OrgStructureService $orgService, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        $departmentId = $request->filled('department_id') ? (int) $request->query('department_id') : null;
        $centreId = $request->filled('centre_id') ? (int) $request->query('centre_id') : null;

        $data = $orgService->buildTree($departmentId, $centreId, false);

        return response()->json([
            'ok' => true,
            'can_manage' => $authz->hasAnyPermission($user, ['settings.organization', 'settings.users']),
            'summary' => $data['summary'],
            'roots' => $data['roots'],
            'flat' => $data['flat']->values()->all(),
        ]);
    }

    public function updateReporting(
        Request $request,
        User $staffMember,
        OrgStructureService $orgService,
        AuthorizationService $authz
    ): JsonResponse {
        $actor = $request->user();
        abort_unless($authz->hasAnyPermission($actor, ['settings.organization', 'settings.users']), 403);

        $data = $request->validate([
            'reports_to_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'position_id' => ['nullable', 'integer', 'exists:positions,id'],
        ]);

        $reportsTo = ! empty($data['reports_to_user_id']) ? (int) $data['reports_to_user_id'] : null;

        if ($orgService->wouldCreateCycle($staffMember->id, $reportsTo)) {
            return response()->json([
                'ok' => false,
                'message' => 'Circular reporting chain detected: a staff member cannot report to themselves or a subordinate.',
            ], 422);
        }

        $staffMember->update([
            'reports_to_user_id' => $reportsTo,
            'department_id' => array_key_exists('department_id', $data) ? $data['department_id'] : $staffMember->department_id,
            'position_id' => array_key_exists('position_id', $data) ? $data['position_id'] : $staffMember->position_id,
        ]);

        DB::table('user_org_assignments')
            ->where('user_id', $staffMember->id)
            ->update([
                'reports_to_user_id' => $reportsTo,
                'department_id' => $staffMember->department_id,
                'position_id' => $staffMember->position_id,
                'updated_at' => now(),
            ]);

        AuditLogger::record('api.organization.reporting_updated', $staffMember, null, null, [
            'reports_to_user_id' => $reportsTo,
        ]);

        return response()->json(['ok' => true, 'message' => "Updated reporting line for {$staffMember->name}."]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = $user->systemNotifications()
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (SystemNotification $n) => [
                'id' => (int) $n->id,
                'severity' => (string) $n->severity,
                'category' => (string) $n->category,
                'title' => (string) $n->title,
                'message' => (string) $n->message,
                'action_url' => (string) ($n->action_url ?? '/dashboard'),
                'is_read' => $n->read_at !== null,
                'created_at' => $n->created_at?->diffForHumans() ?? '',
            ])
            ->values();

        return response()->json([
            'ok' => true,
            'unread_count' => $user->systemNotifications()->whereNull('read_at')->count(),
            'notifications' => $items,
        ]);
    }

    public function markNotificationRead(Request $request, SystemNotification $notification): JsonResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->id, 403);
        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json(['ok' => true]);
    }

    public function registerDeviceToken(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'min:10', 'max:255'],
            'platform' => ['nullable', 'in:android,ios,web'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $record = MobileDeviceToken::updateOrCreate(
            ['token' => trim($data['token'])],
            [
                'user_id' => $request->user()->id,
                'platform' => $data['platform'] ?? 'android',
                'device_name' => $data['device_name'] ?? null,
                'is_active' => true,
                'last_seen_at' => now(),
            ]
        );

        return response()->json(['ok' => true, 'id' => $record->id]);
    }

    /**
     * Public 1-Click In-App OTA Auto-Updater version endpoint.
     * Reads live latest GitHub Release (cached 5 min) with DB fallback settings.
     */
    public function appVersion(): JsonResponse
    {
        $fallbackVersion = (string) (AppSetting::getVal('mobile_latest_version', '1.0.0') ?: '1.0.0');
        $fallbackBuild = max(1, (int) AppSetting::getVal('mobile_latest_build', '1'));
        $fallbackUrl = (string) (AppSetting::getVal('mobile_apk_url', 'https://github.com/nickhaxke/pill/releases/latest/download/SHMS-Mobile.apk') ?: 'https://github.com/nickhaxke/pill/releases/latest/download/SHMS-Mobile.apk');
        $fallbackNotes = (string) (AppSetting::getVal('mobile_release_notes', 'SHMS Mobile Native Release — Executive Dashboard, Approvals, Live Org Chart & 1-Click Updates.') ?: '');

        $resolved = Cache::remember('shms.mobile_ota_release', 300, function () use ($fallbackVersion, $fallbackBuild, $fallbackUrl, $fallbackNotes): array {
            try {
                $resp = Http::timeout(4)
                    ->withHeaders(['Accept' => 'application/vnd.github+json', 'User-Agent' => 'SHMS-Mobile-OTA'])
                    ->get('https://api.github.com/repos/nickhaxke/pill/releases/latest');

                if ($resp->ok()) {
                    $json = $resp->json();
                    $tag = ltrim((string) ($json['tag_name'] ?? ''), 'vV');
                    $apkAsset = collect($json['assets'] ?? [])
                        ->first(fn ($a) => str_ends_with(strtolower((string) ($a['name'] ?? '')), '.apk'));

                    $build = $fallbackBuild;
                    if (preg_match('/(\d+)\.(\d+)\.(\d+)/', $tag, $m)) {
                        $build = ((int) $m[1] * 10000) + ((int) $m[2] * 100) + (int) $m[3];
                    }

                    return [
                        'latest_version' => $tag !== '' ? $tag : $fallbackVersion,
                        'latest_build' => $build,
                        'apk_url' => (string) ($apkAsset['browser_download_url'] ?? $fallbackUrl),
                        'apk_size_bytes' => (int) ($apkAsset['size'] ?? 0),
                        'release_notes' => trim((string) ($json['body'] ?? $fallbackNotes)),
                    ];
                }
            } catch (\Throwable) {
                // Fallback cleanly if server has no outbound internet or no release published yet
            }

            return [
                'latest_version' => $fallbackVersion,
                'latest_build' => $fallbackBuild,
                'apk_url' => $fallbackUrl,
                'apk_size_bytes' => 0,
                'release_notes' => $fallbackNotes,
            ];
        });

        return response()->json(array_merge([
            'ok' => true,
            'force_update' => false,
        ], $resolved));
    }
}
