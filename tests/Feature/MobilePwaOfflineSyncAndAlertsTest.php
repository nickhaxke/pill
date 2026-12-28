<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Centre;
use App\Models\Client;
use App\Models\RoomBed;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\AlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobilePwaOfflineSyncAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pwa_manifest_ping_and_device_token_registration(): void
    {
        // 1. Public PWA manifest loads cleanly with icons & standalone display
        $this->get(route('pwa.manifest'))
            ->assertOk()
            ->assertJsonPath('short_name', 'SHMS')
            ->assertJsonPath('display', 'standalone');

        $director = User::where('email', 'director@shms.local')->firstOrFail();

        // 2. Ping returns CSRF token & server time
        $this->actingAs($director)
            ->getJson(route('mobile.ping'))
            ->assertOk()
            ->assertJsonStructure(['ok', 'user_id', 'csrf_token', 'server_time']);

        // 3. Register and unregister Android push device token
        $this->actingAs($director)
            ->postJson(route('mobile.device-tokens.store'), [
                'token' => 'fcm-android-device-token-1234567890',
                'platform' => 'android',
                'device_name' => 'Samsung Galaxy A54',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('platform', 'android');

        $this->assertDatabaseHas('mobile_device_tokens', [
            'user_id' => $director->id,
            'token' => 'fcm-android-device-token-1234567890',
            'is_active' => 1,
        ]);

        $this->actingAs($director)
            ->deleteJson(route('mobile.device-tokens.destroy'), [
                'token' => 'fcm-android-device-token-1234567890',
            ])
            ->assertOk();

        $this->assertDatabaseHas('mobile_device_tokens', [
            'token' => 'fcm-android-device-token-1234567890',
            'is_active' => 0,
        ]);
    }

    public function test_mobile_notifications_poll_returns_new_unread_alerts(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $centre = Centre::firstOrFail();

        AlertService::notifyLeadershipAndCentreHead(
            $centre->id,
            'critical',
            'emergency_incident',
            'Dharura: Critical Incident',
            'Urgent security review needed at centre.',
            '/operations'
        );

        $latest = SystemNotification::where('user_id', $director->id)->latest('id')->firstOrFail();

        $this->actingAs($director)
            ->getJson(route('mobile.notifications.poll', ['since_id' => max(0, $latest->id - 1)]))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonFragment(['title' => 'Dharura: Critical Incident']);
    }

    public function test_offline_sync_records_roll_call_and_nursing_vitals_with_rbac(): void
    {
        $supervisor = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $nurse = User::where('email', 'nurse.mwanza@shms.local')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();

        $supCentreId = $supervisor->accessibleCentreIds()[0];
        $bed = RoomBed::where('centre_id', $supCentreId)->firstOrFail();
        $client = Client::create([
            'client_code' => 'SHMS-MOB-001',
            'full_name' => 'Offline Test Resident',
            'gender' => 'male',
            'phone' => '+255700000111',
            'status' => 'admitted',
        ]);
        $admission = Admission::create([
            'admission_code' => 'ADM-MOB-001',
            'client_id' => $client->id,
            'centre_id' => $supCentreId,
            'bed_id' => $bed->id,
            'admitted_at' => now()->toDateString(),
            'expected_discharge_at' => now()->addMonths(3)->toDateString(),
            'admission_status' => 'active',
            'admitted_by' => $supervisor->id,
        ]);

        // 1. Cook cannot sync roll calls (403 RBAC enforced!)
        $this->actingAs($cook)
            ->postJson(route('mobile.offline-sync'), [
                'type' => 'roll_call',
                'payload' => [
                    'centre_id' => $supCentreId,
                    'roll_date' => '2026-12-28',
                    'shift' => 'morning',
                    'statuses' => [(string) $admission->id => 'present'],
                ],
            ])
            ->assertForbidden();

        // 2. Supervisor syncs queued offline Roll Call cleanly
        $this->actingAs($supervisor)
            ->postJson(route('mobile.offline-sync'), [
                'type' => 'roll_call',
                'payload' => [
                    'centre_id' => $supCentreId,
                    'roll_date' => '2026-12-28',
                    'shift' => 'morning',
                    'statuses' => [(string) $admission->id => 'present'],
                    'notes' => [(string) $admission->id => 'Synced offline'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('synced_count', 1);

        $this->assertDatabaseHas('daily_roll_calls', [
            'admission_id' => $admission->id,
            'shift' => 'morning',
            'status' => 'present',
        ]);

        // 3. Nurse syncs queued offline Nursing Vitals (with abnormal BP auto-flagging)
        $nurseCentreId = $nurse->accessibleCentreIds()[0];
        $nurseBed = RoomBed::where('centre_id', $nurseCentreId)->firstOrFail();
        $nurseAdm = Admission::create([
            'admission_code' => 'ADM-MOB-002',
            'client_id' => $client->id,
            'centre_id' => $nurseCentreId,
            'bed_id' => $nurseBed->id,
            'admitted_at' => now()->toDateString(),
            'expected_discharge_at' => now()->addMonths(3)->toDateString(),
            'admission_status' => 'active',
            'admitted_by' => $nurse->id,
        ]);

        $this->actingAs($nurse)
            ->postJson(route('mobile.offline-sync'), [
                'type' => 'nursing_vitals',
                'payload' => [
                    'admission_id' => $nurseAdm->id,
                    'bp_systolic' => 175,
                    'bp_diastolic' => 105,
                    'pulse' => 98,
                    'temp_c' => 37.2,
                    'nursing_note' => 'Captured offline during power outage',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('is_abnormal_flagged', true);

        $this->assertDatabaseHas('nursing_vitals', [
            'admission_id' => $nurseAdm->id,
            'bp_systolic' => 175,
            'is_abnormal_flagged' => 1,
        ]);
    }
}
