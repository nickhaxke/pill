<?php

namespace Tests\Feature;

use App\Models\Centre;
use App\Models\ExpenseRequisition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MobileApiPhaseOneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_sanctum_login_me_dashboard_org_and_logout_flow(): void
    {
        // 1. Invalid credentials return 401 JSON
        $this->postJson('/api/v1/auth/login', [
            'email' => 'director@shms.local',
            'password' => 'wrong-pass',
        ])->assertStatus(401);

        // 2. Valid login returns Bearer token + user permissions + centres
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'director@shms.local',
            'password' => 'password',
            'device_name' => 'Pixel 8 Test',
        ])->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('user.role_key', 'top_director')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'permissions', 'centres'], 'branding']);

        $token = (string) $login->json('token');

        // 3. /auth/me works with Bearer token
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'director@shms.local');

        // 4. /dashboard returns complete Executive Dashboard JSON (and enforces Option A: clinical_visible = false for Top Director)
        $this->withToken($token)
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('pulse.clinical_visible', false)
            ->assertJsonStructure([
                'census' => ['active_residents', 'total_beds', 'occupancy_pct'],
                'roll_call' => ['present', 'sick', 'missing'],
                'finance' => ['today_cash', 'month_revenue', 'debtors_total', 'monthly_trend'],
                'pulse',
                'pending_approvals',
            ]);

        // 5. /organization/structure returns live hierarchy tree
        $this->withToken($token)
            ->getJson('/api/v1/organization/structure')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('can_manage', true)
            ->assertJsonStructure(['summary', 'roots', 'flat']);

        // 6. Logout revokes token
        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();
    }

    public function test_approvals_api_lists_and_approves_requisition_with_rbac(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $supervisor = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();
        $centre = Centre::firstOrFail();

        $req = ExpenseRequisition::create([
            'req_no' => 'REQ-API-001',
            'centre_id' => $centre->id,
            'category' => 'kitchen',
            'title' => 'Rice & Beans Weekly Stock',
            'justification' => 'Weekly kitchen supply',
            'estimated_total' => 250000,
            'status' => 'submitted',
            'requested_by' => $supervisor->id,
        ]);

        // Cook sees My Requests only (can_approve = false, items = []) and cannot decide (403)
        $cookToken = $cook->createToken('cook-test')->plainTextToken;
        $this->withToken($cookToken)
            ->getJson('/api/v1/approvals')
            ->assertOk()
            ->assertJsonPath('can_approve', false)
            ->assertJsonCount(0, 'items');
        $this->withToken($cookToken)
            ->postJson("/api/v1/approvals/requisition/{$req->id}/decide", ['decision' => 'approve'])
            ->assertForbidden();
        app('auth')->forgetGuards();

        // Director sees and approves requisition via 1-tap API
        $dirToken = $director->createToken('dir-test')->plainTextToken;
        $this->withToken($dirToken)
            ->getJson('/api/v1/approvals')
            ->assertOk()
            ->assertJsonFragment(['code' => 'REQ-API-001']);

        $this->withToken($dirToken)
            ->postJson("/api/v1/approvals/requisition/{$req->id}/decide", [
                'decision' => 'approve',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'approved');

        $this->assertSame('approved', $req->fresh()->status);
    }

    public function test_public_app_version_endpoint_returns_ota_metadata(): void
    {
        Http::fake([
            'api.github.com/*' => Http::response([
                'tag_name' => 'v1.1.0',
                'body' => 'Phase 1 Native Flutter Release',
                'assets' => [
                    [
                        'name' => 'SHMS-Mobile.apk',
                        'size' => 22850000,
                        'browser_download_url' => 'https://github.com/nickhaxke/pill/releases/download/v1.1.0/SHMS-Mobile.apk',
                    ],
                ],
            ], 200),
        ]);

        $this->getJson('/api/v1/app/version')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('latest_version', '1.1.0')
            ->assertJsonPath('latest_build', 10100)
            ->assertJsonPath('apk_url', 'https://github.com/nickhaxke/pill/releases/download/v1.1.0/SHMS-Mobile.apk');
    }
}
