<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Admission;
use App\Models\Centre;
use App\Models\DailyCentreHandover;
use App\Models\ExpenseRequisition;
use App\Models\HouseRoomInspection;
use App\Models\ResidentVisitPass;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HouseOperationsRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_house_operations_hub_renders_kpis_routine_checklist_and_enforces_rbac(): void
    {
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();

        $this->actingAs($sup)
            ->get(route('operations.hub'))
            ->assertOk()
            ->assertSee('House Operations Hub')
            ->assertSee('Residents On-Site')
            ->assertSee('Gate &amp; Home Passes', false)
            ->assertSee('Safety &amp; Dorm Sweeps', false)
            ->assertSee('Facility &amp; House Funds', false)
            ->assertSee('1. AM Roll Call')
            ->assertSee('2. Dorm &amp; Contraband Sweep', false)
            ->assertSee('6. Shift Handover');

        // Doctor without operations.write is strictly denied
        $this->actingAs($doctor)
            ->get(route('operations.hub'))
            ->assertForbidden();
    }

    public function test_dormitory_contraband_sweep_logs_room_escalates_contraband_and_auto_creates_maintenance_ticket(): void
    {
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();

        $this->actingAs($sup)
            ->post(route('operations.inspections.store'), [
                'centre_id' => $kigMen->id,
                'room_label' => 'Room 3',
                'inspection_date' => today()->toDateString(),
                'cleanliness_status' => 'needs_attention',
                'contraband_status' => 'found',
                'safety_status' => 'repair_needed',
                'notes' => 'Broken window latch & concealed cigarettes found behind mattress.',
                'create_maintenance_ticket' => '1',
            ])
            ->assertRedirect(route('operations.incidents', ['tab' => 'sweeps']));

        $sweep = HouseRoomInspection::where('centre_id', $kigMen->id)->where('room_label', 'Room 3')->firstOrFail();
        $this->assertEquals('found', $sweep->contraband_status);
        $this->assertNotNull($sweep->maintenance_ticket_id);

        $this->assertDatabaseHas('system_notifications', [
            'centre_id' => $kigMen->id,
            'category' => 'contraband_sweep_alert',
        ]);

        // Sweeps tab renders cleanly
        $this->actingAs($sup)
            ->get(route('operations.incidents', ['tab' => 'sweeps']))
            ->assertOk()
            ->assertSee('Room 3')
            ->assertSee('CONTRABAND FOUND');
    }

    public function test_overnight_home_pass_overdue_is_detected_escalated_and_printed_cleanly_using_db_rbac(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $adm = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();

        // Multi-role user with base role Cook + secondary role assistant_supervisor (DB operations.write) can log visitor pass cleanly (proves BUG-1 legacy roleEnum fix!)
        $asstRole = Role::where('slug', 'assistant_supervisor')->firstOrFail();
        $multiUser = User::factory()->create([
            'role_key' => UserRole::Cook->value,
            'scope_mode' => 'single',
            'is_active' => true,
        ]);
        $multiUser->centres()->sync([$kigMen->id => ['is_primary' => true]]);
        $multiUser->roles()->sync([$asstRole->id => ['centre_id' => $kigMen->id, 'is_primary' => true]]);

        // Make admission post-probation (>90d) so operations.write alone suffices
        $adm->update(['admitted_at' => now()->subDays(120)->toDateString()]);

        $this->actingAs($multiUser)
            ->post(route('operations.visitors.store'), [
                'admission_id' => $adm->id,
                'entry_type' => 'home_pass',
                'visitor_or_escort_name' => 'Uncle Juma',
                'relationship' => 'Uncle',
                'phone' => '+255712345678',
                'is_overnight' => '1',
                'contraband_cleared' => '1',
                'expected_return_at' => now()->subHours(5)->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        $pass = ResidentVisitPass::where('admission_id', $adm->id)->latest('id')->firstOrFail();

        // BUG-2 FIXED: Overnight overdue pass appears in Overdue filter and flags Alert HQ!
        $this->actingAs($sup)
            ->get(route('operations.visitors', ['type' => 'overdue']))
            ->assertOk()
            ->assertSee($adm->client->displayName())
            ->assertSee('Alert HQ');

        // Escalate overdue alert
        $this->actingAs($sup)
            ->post(route('operations.visitors.escalate', $pass))
            ->assertRedirect();

        $this->assertDatabaseHas('system_notifications', [
            'centre_id' => $kigMen->id,
            'category' => 'overdue_home_pass',
        ]);

        // Direct printable Gate Pass renders cleanly
        $this->actingAs($sup)
            ->get(route('operations.visitors.print', $pass))
            ->assertOk()
            ->assertSee('OFFICIAL HOME PASS')
            ->assertSee('Uncle Juma');
    }

    public function test_day_and_night_shift_handovers_preserve_both_shifts_and_enforce_incoming_signoff_sod(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $asst = User::where('role_key', UserRole::AssistantSupervisor->value)
            ->whereHas('centres', fn ($q) => $q->where('centres.id', $kigMen->id))
            ->firstOrFail();
        $today = today()->toDateString();

        // 1. Submit DAY shift handover
        $this->actingAs($sup)
            ->post(route('operations.handover.store'), [
                'centre_id' => $kigMen->id,
                'log_date' => $today,
                'shift_type' => 'day',
                'summary_notes' => 'Day shift calm, all morning sessions done.',
                'urgent_flags' => 'Watch Room 2 resident fever.',
            ])
            ->assertRedirect();

        // 2. Submit NIGHT shift handover on SAME date -> must NOT overwrite Day shift!
        $this->actingAs($asst)
            ->post(route('operations.handover.store'), [
                'centre_id' => $kigMen->id,
                'log_date' => $today,
                'shift_type' => 'night',
                'summary_notes' => 'Night shift quiet, all doors locked at 22:00.',
            ])
            ->assertRedirect();

        $dayHo = DailyCentreHandover::where('centre_id', $kigMen->id)->whereDate('log_date', $today)->where('shift_type', 'day')->firstOrFail();
        $nightHo = DailyCentreHandover::where('centre_id', $kigMen->id)->whereDate('log_date', $today)->where('shift_type', 'night')->firstOrFail();
        $this->assertNotEquals($dayHo->id, $nightHo->id);

        // 3. Self-acknowledgment blocked by Separation of Duties
        $this->actingAs($sup)
            ->post(route('operations.handover.acknowledge', $dayHo), [
                'acknowledgment_notes' => 'Self sign attempt',
            ])
            ->assertForbidden();

        // 4. Incoming supervisor (asst) acknowledges Day shift cleanly
        $this->actingAs($asst)
            ->post(route('operations.handover.acknowledge', $dayHo), [
                'acknowledgment_notes' => 'Keys & Room 2 watch noted.',
            ])
            ->assertRedirect();

        $dayHo->refresh();
        $this->assertEquals($asst->id, (int) $dayHo->acknowledged_by);
        $this->assertNotNull($dayHo->acknowledged_at);
    }

    public function test_house_funds_dashboard_kpis_and_official_payment_voucher_pdf_download(): void
    {
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();

        $req = ExpenseRequisition::where('centre_id', $kigMen->id)->firstOrFail();

        $this->actingAs($sup)
            ->get(route('requisitions.index'))
            ->assertOk()
            ->assertSee('Disbursed (This Month)')
            ->assertSee('Active Cash in Hand')
            ->assertSee('Overdue Marejesho')
            ->assertSee('Voucher PDF');

        // Real A4 Payment Voucher PDF downloads cleanly
        $pdfRes = $this->actingAs($sup)->get(route('requisitions.pdf', $req));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Unauthorized clinical role blocked
        $this->actingAs($doctor)->get(route('requisitions.pdf', $req))->assertForbidden();
    }

    public function test_roll_call_shows_not_submitted_before_saving_then_locks_into_clean_readonly_summary_report(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $asst = User::where('email', 'asst.sup@shms.local')->firstOrFail();
        $adm = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $today = today()->toDateString();

        // 1. Before submission -> shows "Not Yet Submitted" checklist mode (not falsely submitted)
        $this->actingAs($asst)
            ->get(route('operations.roll-call', ['centre_id' => $kigMen->id, 'roll_date' => $today, 'shift' => 'evening']))
            ->assertOk()
            ->assertSee('Not Yet Submitted')
            ->assertSee('Save &amp; Lock Roll Call', false);

        // 2. Submit PM Roll Call
        $this->actingAs($asst)
            ->post(route('operations.roll-call.store'), [
                'centre_id' => $kigMen->id,
                'roll_date' => $today,
                'shift' => 'evening',
                'statuses' => [$adm->id => 'sick'],
                'notes' => [$adm->id => 'Mild fever reported'],
            ])
            ->assertRedirect(route('operations.roll-call', ['centre_id' => $kigMen->id, 'roll_date' => $today, 'shift' => 'evening']));

        // 3. Re-opening PM Roll Call now renders Clean Read-Only Submitted & Locked Report with Exceptions Spotlight!
        $this->actingAs($asst)
            ->get(route('operations.roll-call', ['centre_id' => $kigMen->id, 'roll_date' => $today, 'shift' => 'evening']))
            ->assertOk()
            ->assertSee('Submitted &amp; Locked', false)
            ->assertSee($asst->name)
            ->assertSee('Exceptions Requiring Attention')
            ->assertSee('Mild fever reported');

        // 4. Assistant Supervisor cannot silently edit submitted Roll Call -> 403 Forbidden!
        $this->actingAs($asst)
            ->post(route('operations.roll-call.store'), [
                'centre_id' => $kigMen->id,
                'roll_date' => $today,
                'shift' => 'evening',
                'statuses' => [$adm->id => 'present'],
            ])
            ->assertForbidden();

        // 5. Head Supervisor CAN amend with mandatory audit reason
        $this->actingAs($sup)
            ->post(route('operations.roll-call.store'), [
                'centre_id' => $kigMen->id,
                'roll_date' => $today,
                'shift' => 'evening',
                'statuses' => [$adm->id => 'present'],
                'override_reason' => 'Nurse cleared resident fever; returned to dorm.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'roll_call.locked_override',
            'reason' => 'Nurse cleared resident fever; returned to dorm.',
        ]);
    }
}
