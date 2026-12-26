<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Centre;
use App\Models\ProgramSession;
use App\Models\SessionAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecoverySessionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_counsellor_can_start_session_search_view_and_update_attendance_log(): void
    {
        $counsellor = User::where('email', 'counsellor@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $admissions = Admission::where('centre_id', $kigMen->id)
            ->where('admission_status', 'active')
            ->with('client')
            ->limit(2)
            ->get();
        $this->assertGreaterThanOrEqual(2, $admissions->count());
        $admA = $admissions[0];
        $admB = $admissions[1];

        // 1. Start new session -> redirects straight to live Session Workspace & Attendance Log
        $storeRes = $this->actingAs($counsellor)->post(route('operations.sessions.store'), [
            'centre_id' => $kigMen->id,
            'session_date' => today()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:30',
            'session_type' => 'aa_na_meeting',
            'topic' => 'Step 1 Cravings Management',
            'facilitator_name' => 'Peter S.',
            'summary_notes' => 'Initial check-in.',
            'attended' => [$admA->id => '1'],
            'participation' => [$admA->id => 'active'],
            'remark' => [$admA->id => 'Opened up well'],
        ]);

        $session = ProgramSession::where('topic', 'Step 1 Cravings Management')->firstOrFail();
        $storeRes->assertRedirect(route('operations.sessions.show', $session));

        // 2. Open session detail page -> sees residents, remarks, and session.logged audit entry
        $this->actingAs($counsellor)
            ->get(route('operations.sessions.show', $session))
            ->assertOk()
            ->assertSee('Step 1 Cravings Management')
            ->assertSee($admA->client->full_name)
            ->assertSee($admB->client->full_name)
            ->assertSee('Opened up well')
            ->assertSee('Session Created');

        // 3. Update attendance AFTER starting session (mark admB present with quiet + remark, update summary)
        $this->actingAs($counsellor)->put(route('operations.sessions.update', $session), [
            'topic' => 'Step 1 Cravings Management (Wrap-up)',
            'facilitator_name' => 'Peter S.',
            'start_time' => '10:00',
            'end_time' => '11:45',
            'summary_notes' => 'Strong participation from group.',
            'admission_ids' => [$admA->id, $admB->id],
            'attended' => [$admA->id => '1', $admB->id => '1'],
            'participation' => [$admA->id => 'active', $admB->id => 'quiet'],
            'remark' => [$admA->id => 'Shared relapse plan', $admB->id => 'Joined 10 mins late'],
        ])->assertRedirect(route('operations.sessions.show', $session));

        $attB = SessionAttendance::where('program_session_id', $session->id)
            ->where('admission_id', $admB->id)
            ->firstOrFail();
        $this->assertTrue($attB->attended);
        $this->assertSame('quiet', $attB->participation_level);
        $this->assertSame('Joined 10 mins late', $attB->remark);

        $this->actingAs($counsellor)
            ->get(route('operations.sessions.show', $session))
            ->assertOk()
            ->assertSee('Strong participation from group.')
            ->assertSee('Joined 10 mins late')
            ->assertSee('Attendance &amp; Session Notes Updated', false);

        // 4. Search sessions list by resident name finds the session
        $this->actingAs($counsellor)
            ->get(route('operations.sessions', ['q' => $admB->client->full_name]))
            ->assertOk()
            ->assertSee('Step 1 Cravings Management (Wrap-up)');
    }

    public function test_session_logs_enforce_operations_permission_and_centre_scope(): void
    {
        $counsellor = User::where('email', 'counsellor@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $mwanzaSup = User::where('email', 'sup.mwanza@shms.local')->first();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();

        $session = ProgramSession::create([
            'centre_id' => $kigMen->id,
            'session_date' => today(),
            'start_time' => '10:00',
            'end_time' => '11:00',
            'session_type' => 'aa_na_meeting',
            'topic' => 'Kigamboni Private Session',
            'facilitator_user_id' => $counsellor->id,
            'facilitator_name' => $counsellor->name,
            'logged_by' => $counsellor->id,
        ]);

        // Pure Doctor (no operations.write) cannot view or update session log
        $this->actingAs($doctor)->get(route('operations.sessions.show', $session))->assertForbidden();
        $this->actingAs($doctor)->put(route('operations.sessions.update', $session), [
            'topic' => 'Tampered',
            'facilitator_name' => 'Dr',
            'start_time' => '10:00',
            'end_time' => '11:00',
        ])->assertForbidden();

        if ($mwanzaSup) {
            // Cross-centre Mwanza supervisor cannot access Kigamboni Men session
            $this->actingAs($mwanzaSup)->get(route('operations.sessions.show', $session))->assertForbidden();
        }
    }
}
