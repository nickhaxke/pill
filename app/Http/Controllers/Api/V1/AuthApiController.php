<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use App\Services\CompanyProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthApiController extends Controller
{
    public function login(
        Request $request,
        AuthorizationService $authz,
        CentreScopeService $scope,
        CompanyProfileService $companyProfile
    ): JsonResponse {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:191'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $identifier = strtolower(trim($data['email']));
        $digitsOnly = preg_replace('/\D+/', '', $identifier);

        $user = User::where('email', $identifier)->first();
        if (! $user && $digitsOnly !== '' && strlen($digitsOnly) >= 7) {
            $tail = substr($digitsOnly, -9);
            $user = User::where('phone', $identifier)
                ->orWhere('phone', 'like', "%{$tail}")
                ->first();
        }

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'ok' => false,
                'message' => 'Invalid email/phone or password.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'ok' => false,
                'message' => 'This staff account has been deactivated. Contact administration.',
            ], 403);
        }

        $deviceName = trim((string) ($data['device_name'] ?? 'shms-android-native'));
        $token = $user->createToken($deviceName !== '' ? $deviceName : 'shms-android-native')->plainTextToken;

        AuditLogger::record('api.auth.login', $user, null, null, ['device' => $deviceName]);

        return response()->json([
            'ok' => true,
            'token' => $token,
            'user' => $this->formatUserPayload($user, $authz, $scope),
            'branding' => $companyProfile->brandSummary(),
        ]);
    }

    public function me(
        Request $request,
        AuthorizationService $authz,
        CentreScopeService $scope,
        CompanyProfileService $companyProfile
    ): JsonResponse {
        $user = $request->user();

        return response()->json([
            'ok' => true,
            'user' => $this->formatUserPayload($user, $authz, $scope),
            'branding' => $companyProfile->brandSummary(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->currentAccessToken()?->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Signed out cleanly.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUserPayload(User $user, AuthorizationService $authz, CentreScopeService $scope): array
    {
        $perms = array_keys($authz->effectivePermissions($user));
        $centres = $scope->accessibleCentres($user)->map(fn ($c) => [
            'id' => (int) $c->id,
            'code' => (string) $c->code,
            'name' => (string) $c->name,
            'tier' => (string) $c->tier,
            'region' => (string) $c->region,
            'bed_capacity' => (int) $c->bed_capacity,
        ])->values()->all();

        return [
            'id' => (int) $user->id,
            'name' => (string) $user->name,
            'email' => (string) $user->email,
            'phone' => (string) ($user->phone ?? ''),
            'role_key' => $user->roleEnum()->value,
            'role_label' => $user->roleLabel('en'),
            'scope_mode' => (string) $user->scope_mode,
            'is_global' => $user->isGlobalRole(),
            'can_view_clinical' => $authz->canViewClinicalChart($user),
            'permissions' => $perms,
            'centres' => $centres,
        ];
    }
}
