<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Centre;
use App\Models\RoomBed;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CompanyProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SettingsApiController extends Controller
{
    public function overview(Request $request, AuthorizationService $authz, CompanyProfileService $companyProfile): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['settings.centres', 'settings.users', 'settings.general', 'admissions.manage']), 403, 'Unauthorized to access Settings Center.');

        $centres = Centre::with(['beds' => fn ($q) => $q->orderBy('room_name')->orderBy('bed_label')])
            ->orderBy('id')
            ->get()
            ->map(fn (Centre $c) => [
                'id' => (int) $c->id,
                'code' => (string) $c->code,
                'name' => (string) $c->name,
                'tier' => (string) $c->tier,
                'region' => (string) ($c->region ?? ''),
                'address' => (string) ($c->address ?? ''),
                'phone' => (string) ($c->phone ?? ''),
                'bed_capacity' => (int) $c->bed_capacity,
                'is_active' => (bool) $c->is_active,
                'beds_count' => $c->beds->count(),
                'available_beds_count' => $c->beds->where('status', 'available')->where('is_active', true)->count(),
                'beds' => $c->beds->map(fn (RoomBed $b) => [
                    'id' => (int) $b->id,
                    'room_name' => (string) $b->room_name,
                    'bed_label' => (string) $b->bed_label,
                    'status' => (string) $b->status,
                ])->values(),
            ])->values();

        $users = User::with('centres:id,code,name')
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(100)
            ->get()
            ->map(fn (User $u) => [
                'id' => (int) $u->id,
                'name' => (string) $u->name,
                'email' => (string) $u->email,
                'role_label' => $u->roleLabel('en'),
                'is_global' => $u->isGlobalRole(),
                'centre_ids' => $u->centres->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                'centre_codes' => $u->centres->pluck('code')->values()->all(),
            ])->values();

        return response()->json([
            'ok' => true,
            'can_manage_settings' => $authz->hasAnyPermission($user, ['settings.centres', 'settings.general']),
            'centres' => $centres,
            'users' => $users,
            'company' => $companyProfile->brandSummary(),
        ]);
    }

    public function storeCentre(Request $request, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.centres'), 403, 'Unauthorized to create centres.');

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:centres,code'],
            'name' => ['required', 'string', 'max:191'],
            'tier' => ['required', 'in:standard,vip'],
            'region' => ['required', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'bed_capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $centre = Centre::create([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'tier' => $data['tier'],
            'region' => trim($data['region']),
            'address' => trim((string) ($data['address'] ?? '')) ?: trim($data['region']),
            'phone' => $data['phone'] ?? null,
            'bed_capacity' => (int) ($data['bed_capacity'] ?? 20),
            'is_active' => true,
        ]);

        AuditLogger::record('api.settings.centre_created', $centre, (int) $centre->id);

        return response()->json([
            'ok' => true,
            'id' => (int) $centre->id,
            'message' => "Centre {$centre->code} ({$centre->name}) created.",
        ], 201);
    }

    public function storeBeds(Request $request, Centre $centre, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['settings.centres', 'admissions.manage']), 403, 'Unauthorized to add beds.');

        $data = $request->validate([
            'room_name' => ['required', 'string', 'max:80'],
            'bed_label' => ['required', 'string', 'max:80'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $qty = (int) ($data['quantity'] ?? 1);
        $room = trim($data['room_name']);
        $baseLabel = trim($data['bed_label']);
        $created = [];

        DB::transaction(function () use ($centre, $room, $baseLabel, $qty, &$created) {
            for ($i = 1; $i <= $qty; $i++) {
                $label = $qty === 1 ? $baseLabel : "{$baseLabel} {$i}";
                $bed = RoomBed::create([
                    'centre_id' => $centre->id,
                    'room_name' => $room,
                    'bed_label' => $label,
                    'status' => 'available',
                    'is_active' => true,
                ]);
                $created[] = (int) $bed->id;
            }
        });

        AuditLogger::record('api.settings.beds_added', $centre, (int) $centre->id, null, [
            'room_name' => $room,
            'count' => count($created),
        ]);

        return response()->json([
            'ok' => true,
            'created_count' => count($created),
            'message' => count($created)." bed(s) added to {$centre->code} ({$room}).",
        ], 201);
    }

    public function syncUserCentres(Request $request, User $staffUser, AuthorizationService $authz): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['settings.users', 'settings.centres', 'settings.security']), 403, 'Unauthorized to assign centres.');

        $data = $request->validate([
            'centre_ids' => ['present', 'array'],
            'centre_ids.*' => ['integer', 'exists:centres,id'],
        ]);

        $syncPayload = [];
        foreach (array_values(array_unique($data['centre_ids'])) as $idx => $cid) {
            $syncPayload[(int) $cid] = ['is_primary' => $idx === 0];
        }
        $staffUser->centres()->sync($syncPayload);

        AuditLogger::record('api.settings.user_centres_synced', $staffUser, null, null, [
            'centre_ids' => array_keys($syncPayload),
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Assigned centres updated for {$staffUser->name}.",
        ]);
    }

    public function uploadLogo(Request $request, AuthorizationService $authz, CompanyProfileService $companyProfile): JsonResponse
    {
        $user = $request->user();
        abort_unless($authz->hasAnyPermission($user, ['settings.general', 'settings.centres']), 403, 'Unauthorized to update institution logo.');

        $request->validate([
            'logo' => ['required', 'image', 'max:5120'],
        ]);

        $path = $request->file('logo')->store('branding', 'local');
        AppSetting::updateOrCreate(
            ['setting_key' => 'company_logo_path'],
            ['setting_value' => $path, 'group_name' => 'company_profile']
        );
        Cache::forget('company_profile.brand_summary');
        AuditLogger::record('api.settings.logo_uploaded', $user, null, null, ['path' => $path]);

        return response()->json([
            'ok' => true,
            'company' => $companyProfile->brandSummary(),
            'message' => 'Institution logo updated successfully.',
        ]);
    }
}
