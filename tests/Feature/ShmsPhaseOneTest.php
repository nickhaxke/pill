<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\AuditLog;
use App\Models\Centre;
use App\Models\Client;
use App\Models\DailyCentreHandover;
use App\Models\OpdConsultation;
use App\Models\RoomBed;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShmsPhaseOneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guest_is_redirected_to_login_and_staff_can_sign_in_and_switch_language(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => 'sup.kigmen@shms.local',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $this->post('/context/locale', ['locale' => 'en'])->assertRedirect();
        $this->assertEquals('en', User::where('email', 'sup.kigmen@shms.local')->first()->preferred_lang);

        $this->post('/context/locale', ['locale' => 'sw'])->assertRedirect();
        $this->assertEquals('sw', User::where('email', 'sup.kigmen@shms.local')->first()->preferred_lang);
    }

    public function test_strict_single_centre_and_multi_centre_clinical_isolation(): void
    {
        $supKigMen = User::where('email', 'sup.kigmen@shms.local')->first();
        $doctor = User::where('email', 'doctor@shms.local')->first(); // Assigned KIG-VIP & KIG-ME
        $director = User::where('email', 'director@shms.local')->first();

        $kigMenClient = Client::where('client_code', 'SH-KIG-2026-014')->first();
        $kigVipClient = Client::where('client_code', 'SH-VIP-2026-004')->first();
        $mwanzaClient = Client::where('client_code', 'SH-MWZ-2026-011')->first();
        $mwanzaCentre = Centre::where('code', 'MWZ-ME')->first();

        // Single-centre supervisor can view own centre client, blocked on other centres & governance
        $this->actingAs($supKigMen)->get("/clients/{$kigMenClient->id}")->assertOk();
        $this->actingAs($supKigMen)->get("/clients/{$mwanzaClient->id}")->assertForbidden();
        $this->actingAs($supKigMen)->get('/admin/users')->assertForbidden();
        $this->actingAs($supKigMen)->post('/context/centre', ['centre_id' => $mwanzaCentre->id])->assertForbidden();
        $this->actingAs($supKigMen)->post('/context/centre', ['centre_id' => 'all'])->assertForbidden();

        // Multi-centre rotating doctor can access both KIG-VIP and KIG-ME, blocked on Mwanza
        $this->actingAs($doctor)->get("/clients/{$kigVipClient->id}")->assertOk();
        $this->actingAs($doctor)->get("/clients/{$kigMenClient->id}")->assertOk();
        $this->actingAs($doctor)->get("/clients/{$mwanzaClient->id}")->assertForbidden();
        $this->actingAs($doctor)->post('/context/centre', ['centre_id' => 'all'])->assertRedirect();

        // Top Director sees everything including governance
        $this->actingAs($director)->get('/dashboard')->assertOk();
        $this->actingAs($director)->get("/clients/{$mwanzaClient->id}")->assertOk();
        $this->actingAs($director)->get('/admin/users')->assertOk();
    }

    public function test_opd_walk_in_consultation_and_fee_waiver_governance(): void
    {
        $supKigMen = User::where('email', 'sup.kigmen@shms.local')->first();
        $manager = User::where('email', 'manager@shms.local')->first();
        $kigMen = Centre::where('code', 'KIG-ME')->first();

        $this->actingAs($supKigMen)->post('/reception/walk-in', [
            'centre_id' => $kigMen->id,
            'client_name' => 'Test Client Walkin',
            'gender' => 'Male',
            'substance_concern' => 'Alcohol',
            'caller_name' => 'Mama Test',
            'caller_phone' => '+255 712 000 999',
            'relationship' => 'Mother',
            'consultation_fee_amount' => 50000,
        ])->assertRedirect('/reception');

        $visit = OpdConsultation::latest('id')->first();
        $this->assertEquals('waiting_payment', $visit->consultation_status);

        // Head Supervisor cannot waive consultation fee
        $this->actingAs($supKigMen)->post("/reception/consultations/{$visit->id}/status", [
            'action' => 'waive_fee',
            'reason' => 'Family unable to pay',
        ])->assertForbidden();

        // Manager CAN waive with mandatory reason and writes AuditLog
        $this->actingAs($manager)->post("/reception/consultations/{$visit->id}/status", [
            'action' => 'waive_fee',
            'reason' => 'Approved humanitarian sponsorship',
        ])->assertRedirect();

        $visit->refresh();
        $this->assertEquals('waived', $visit->billing_clearance_status);
        $this->assertEquals('triage_ready', $visit->consultation_status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'opd.fee_waived', 'auditable_id' => $visit->id]);
    }

    public function test_admission_bed_integrity_and_discharge_releases_bed(): void
    {
        $supKigMen = User::where('email', 'sup.kigmen@shms.local')->first();
        $kigMen = Centre::where('code', 'KIG-ME')->first();
        $availableBed = RoomBed::where('centre_id', $kigMen->id)->where('status', 'available')->first();

        $this->actingAs($supKigMen)->post('/admissions', [
            'centre_id' => $kigMen->id,
            'bed_id' => $availableBed->id,
            'full_name' => 'Bed Test Resident',
            'gender' => 'Male',
            'primary_substance' => 'Cannabis',
            'guardian_name' => 'Guardian Bed',
            'guardian_phone' => '+255 715 111 222',
            'admitted_at' => today()->toDateString(),
            'planned_months' => 3,
            'screening_hiv' => 'done',
            'screening_hep_b' => 'pending',
            'screening_tb_general' => 'done',
            'belongings_items' => "Phone\nID Card",
        ])->assertRedirect();

        $availableBed->refresh();
        $this->assertEquals('occupied', $availableBed->status);

        // Double booking the exact same bed must fail
        $this->actingAs($supKigMen)->post('/admissions', [
            'centre_id' => $kigMen->id,
            'bed_id' => $availableBed->id,
            'full_name' => 'Duplicate Bed Attempt',
            'gender' => 'Male',
            'primary_substance' => 'Alcohol',
            'guardian_name' => 'Guardian Two',
            'guardian_phone' => '+255 715 333 444',
            'admitted_at' => today()->toDateString(),
            'planned_months' => 3,
            'screening_hiv' => 'pending',
            'screening_hep_b' => 'pending',
            'screening_tb_general' => 'pending',
        ])->assertSessionHasErrors('bed_id');

        // Approved Authorization Matrix: Assistant Supervisor lacks admissions.approve (403); Head Supervisor (own centre) approves & releases bed
        $admission = Admission::where('bed_id', $availableBed->id)->where('admission_status', 'active')->first();
        $asstSup = User::where('role_key', 'assistant_supervisor')->firstOrFail();

        $this->actingAs($asstSup)->post("/admissions/{$admission->id}/discharge", [
            'discharge_type' => 'graduated',
            'reason' => 'Assistant supervisor lacks admissions.approve',
        ])->assertForbidden();

        $this->actingAs($supKigMen)->post("/admissions/{$admission->id}/discharge", [
            'discharge_type' => 'graduated',
            'reason' => 'Completed 3 months cleanly',
        ])->assertRedirect();

        $availableBed->refresh();
        $this->assertEquals('available', $availableBed->status);
    }

    public function test_roll_call_missing_alert_and_time_window_lock_rules(): void
    {
        $supKigMen = User::where('email', 'sup.kigmen@shms.local')->first();
        $asstSup = User::where('email', 'asst.sup@shms.local')->first();
        $kigMen = Centre::where('code', 'KIG-ME')->first();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->first();

        // Today's evening roll call marking missing triggers critical notification to HQ & Head Sup
        $this->actingAs($asstSup)->post('/operations/roll-call', [
            'centre_id' => $kigMen->id,
            'roll_date' => today()->toDateString(),
            'shift' => 'evening',
            'statuses' => [$admission->id => 'absent_missing'],
        ])->assertRedirect();

        $this->assertDatabaseHas('system_notifications', [
            'centre_id' => $kigMen->id,
            'severity' => 'critical',
            'category' => 'roll_call_missing',
        ]);

        // Submit handover for today -> locks today's roll call
        $this->actingAs($supKigMen)->post('/operations/handover', [
            'centre_id' => $kigMen->id,
            'log_date' => today()->toDateString(),
            'summary_notes' => 'Day closed.',
        ])->assertRedirect();

        $this->assertTrue(DailyCentreHandover::where('centre_id', $kigMen->id)->whereDate('log_date', today())->exists());

        // Assistant supervisor cannot override locked date
        $this->actingAs($asstSup)->post('/operations/roll-call', [
            'centre_id' => $kigMen->id,
            'roll_date' => today()->toDateString(),
            'shift' => 'evening',
            'statuses' => [$admission->id => 'present'],
        ])->assertForbidden();

        // Head supervisor CAN override locked date when providing mandatory reason
        $this->actingAs($supKigMen)->post('/operations/roll-call', [
            'centre_id' => $kigMen->id,
            'roll_date' => today()->toDateString(),
            'shift' => 'evening',
            'statuses' => [$admission->id => 'present'],
            'override_reason' => 'Client returned with security escort from clinic.',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'roll_call.locked_override',
            'reason' => 'Client returned with security escort from clinic.',
        ]);
    }

    public function test_sessions_incidents_and_all_phase_one_views_render_cleanly(): void
    {
        $director = User::where('email', 'director@shms.local')->first();
        $supKigMen = User::where('email', 'sup.kigmen@shms.local')->first();
        $kigMen = Centre::where('code', 'KIG-ME')->first();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->first();

        // Log 12-Step session
        $this->actingAs($supKigMen)->post('/operations/sessions', [
            'centre_id' => $kigMen->id,
            'session_date' => today()->toDateString(),
            'start_time' => '14:00',
            'end_time' => '15:00',
            'session_type' => 'life_skills',
            'topic' => 'Healthy Routines & Emotional Balance',
            'facilitator_name' => $supKigMen->name,
            'attended' => [$admission->id => '1'],
            'participation' => [$admission->id => 'active'],
        ])->assertRedirect();

        $this->assertDatabaseHas('program_sessions', ['topic' => 'Healthy Routines & Emotional Balance']);
        $this->assertDatabaseHas('session_attendances', ['admission_id' => $admission->id, 'attended' => true]);

        // Log critical incident -> creates alert
        $this->actingAs($supKigMen)->post('/operations/incidents', [
            'admission_id' => $admission->id,
            'category' => 'contraband_alert',
            'severity' => 'critical',
            'title' => 'Contraband Check Flag',
            'description' => 'Unauthorized item found during locker check.',
            'notify_hq' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('system_notifications', [
            'centre_id' => $kigMen->id,
            'severity' => 'critical',
            'category' => 'behavior_alert',
        ]);

        // Smoke-check all Phase 1 Blade views render 200 OK
        $routes = [
            '/dashboard',
            '/reception',
            '/admissions/create',
            '/clients',
            "/clients/{$admission->client_id}",
            '/operations/roll-call',
            '/operations/sessions',
            '/operations/incidents',
            '/operations/handover',
            '/admin/users',
            '/admin/audit-logs',
        ];

        foreach ($routes as $url) {
            $this->actingAs($director)->get($url)->assertOk();
        }
    }
}
