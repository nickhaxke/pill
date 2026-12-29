<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileApiPhaseFourTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_hr_clock_in_out_leave_and_reports_hub(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $token = $director->createToken('dir-p4')->plainTextToken;

        // 1. HR Overview + Clock-In + Clock-Out + Leave Request
        $this->withToken($token)
            ->getJson('/api/v1/hr/overview')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('today_attendance.checked_in', false);

        $this->withToken($token)
            ->postJson('/api/v1/hr/attendance/clock', ['action' => 'clock_in'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->withToken($token)
            ->postJson('/api/v1/hr/attendance/clock', ['action' => 'clock_out'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->withToken($token)
            ->postJson('/api/v1/hr/leave', [
                'leave_type' => 'annual',
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(7)->toDateString(),
                'reason' => 'Family travel',
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true);

        // 2. Reports Hub
        $rpt = $this->withToken($token)
            ->getJson('/api/v1/reports/hub')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['kpis', 'reports']);
        $this->assertNotEmpty($rpt->json('reports'));
    }

    public function test_settings_create_centre_add_beds_and_assign_user(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $staff = User::where('email', 'doctor@shms.local')->firstOrFail();
        $token = $director->createToken('dir-settings-p4')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/settings/overview')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['centres', 'users', 'company']);

        // Create a brand new Centre
        $cResp = $this->withToken($token)
            ->postJson('/api/v1/settings/centres', [
                'code' => 'SHM-MBY',
                'name' => 'PIMIFO Mbeya House',
                'tier' => 'standard',
                'region' => 'Mbeya',
                'address' => 'Uyole, Mbeya',
                'bed_capacity' => 25,
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true);
        $centreId = (int) $cResp->json('id');

        // Add 3 beds in Room A
        $this->withToken($token)
            ->postJson("/api/v1/settings/centres/{$centreId}/beds", [
                'room_name' => 'Room A',
                'bed_label' => 'Bed',
                'quantity' => 3,
            ])
            ->assertCreated()
            ->assertJsonPath('created_count', 3);

        // Assign staff user to the new centre
        $this->withToken($token)
            ->postJson("/api/v1/settings/users/{$staff->id}/centres", [
                'centre_ids' => [$centreId],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertTrue($staff->fresh()->centres()->where('centres.id', $centreId)->exists());

        // Create a brand new Staff User (Cook) and verify Cook can view Kitchen & submit Food Requisition
        $newStaff = $this->withToken($token)
            ->postJson('/api/v1/settings/users', [
                'name' => 'Mama Mwajuma Cook',
                'email' => 'mwajuma.cook@pimifo.test',
                'role_key' => 'cook',
                'password' => 'Pimifo@2026',
                'centre_ids' => [$centreId],
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true);
        $cookUser = User::findOrFail((int) $newStaff->json('id'));

        app('auth')->forgetGuards();

        $cookToken = $cookUser->createToken('cook-test')->plainTextToken;
        $this->withToken($cookToken)
            ->getJson('/api/v1/inventory/overview')
            ->assertOk()
            ->assertJsonPath('is_cook', true);

        $this->withToken($cookToken)
            ->postJson('/api/v1/requisitions', [
                'category' => 'kitchen',
                'title' => 'Rice 50kg & Beans 25kg',
                'justification' => 'Weekly resident meal plan.',
                'estimated_total' => 185000,
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true);

        // Cook sees their own request in /approvals (my_requests) instead of 403!
        $this->withToken($cookToken)
            ->getJson('/api/v1/approvals')
            ->assertOk()
            ->assertJsonPath('can_approve', false)
            ->assertJsonCount(1, 'my_requests');

        // Phone-number login works!
        $cookUser->update(['phone' => '0712888999']);
        app('auth')->forgetGuards();
        $this->postJson('/api/v1/auth/login', [
            'email' => '0712888999',
            'password' => 'Pimifo@2026',
        ])->assertOk()->assertJsonPath('ok', true);

        // Recovery Sessions / Bi. Pill's Lessons API
        app('auth')->forgetGuards();
        $this->withToken($token)
            ->postJson('/api/v1/operations/sessions', [
                'centre_id' => $centreId,
                'session_type' => 'founder_talk',
                'topic' => 'Forgiveness & Rebuilding Trust with Family',
                'facilitator_name' => 'Bi. Pill (Founder)',
                'summary_notes' => 'Recovery begins with honesty, discipline, and daily gratitude.',
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true);

        $sessResp = $this->withToken($token)
            ->getJson('/api/v1/operations/sessions')
            ->assertOk()
            ->assertJsonPath('ok', true);
        $this->assertGreaterThanOrEqual(1, count($sessResp->json('sessions')));
    }
}
