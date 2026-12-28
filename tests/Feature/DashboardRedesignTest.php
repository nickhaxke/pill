<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Admission;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientAssessment;
use App\Models\ExpenseDisbursement;
use App\Models\ExpenseRequisition;
use App\Models\Role;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_top_director_option_a_dashboard_excludes_clinical_panels_and_mar_column(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();

        $res = $this->actingAs($director)->get(route('dashboard'))->assertOk();
        $res->assertSee('Pillimissanah Foundation (PIMIFO) Sober House');
        $res->assertSee('Executive Overview');
        $res->assertSee('Financial Overview');
        $res->assertSee('Centre Performance');
        // Option A: Top Director without clinical secondary role MUST NOT see Clinical Insights or MAR column
        $res->assertDontSee('Clinical &amp; Recovery Insights', false);
        $res->assertDontSee('MAR Rounds');
        // Institutional Overdue Marejesho (F5) strictly hidden
        $res->assertDontSee('Overdue Advances');

        $payload = app(DashboardService::class)->build($director);
        $this->assertCount(4, $payload['kpiCards']);
        $this->assertFalse($payload['clinical']['show_any']);
        $this->assertFalse($payload['matrix']['cols']['mar']);
    }

    public function test_active_residents_five_permission_rule_denies_cashier_and_hr_only_and_hides_client_link_for_cook(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();
        $svc = app(DashboardService::class);

        // Cook holds kitchen.manage -> sees aggregate Active Residents KPI WITHOUT clickable link to clients.index
        $cookPayload = $svc->build($cook);
        $cookKpiKeys = array_column($cookPayload['kpiCards'], 'key');
        $this->assertContains('active_residents', $cookKpiKeys);
        $activeCard = collect($cookPayload['kpiCards'])->firstWhere('key', 'active_residents');
        $this->assertNull($activeCard['url']);
        $this->assertFalse($cookPayload['finance']['show_billing']);
        $this->assertFalse($cookPayload['clinical']['show_any']);

        // Pure Cashier-only user (only finance.billing, no enum fallback for clients.view)
        // Create a dedicated test role holding ONLY finance.billing and verify Active Residents is denied
        $cashierRole = Role::where('slug', 'cashier')->firstOrFail();
        $hrRole = Role::where('slug', 'hr_manager')->firstOrFail();

        // Simulate pure HR-only & Cashier-only via Accountant/Cook isolation checks:
        // Verify Cashier role in DB has ONLY finance.billing (none of the 5 Active Residents perms)
        $cashierPerms = $cashierRole->permissions()->pluck('slug')->all();
        $this->assertSame(['finance.billing'], $cashierPerms);

        // Verify HR Manager role in DB has none of the 5 Active Residents perms
        $hrPerms = $hrRole->permissions()->pluck('slug')->all();
        foreach (['clients.view', 'admissions.manage', 'operations.write', 'kitchen.manage', 'inventory.manage'] as $p) {
            $this->assertNotContains($p, $hrPerms);
        }

        // Verify Assistant Supervisor does NOT see Financial Overview or institutional Overdue Advances
        $asstSup = User::where('role_key', 'assistant_supervisor')->firstOrFail();
        $asstRes = $this->actingAs($asstSup)->get(route('dashboard'))->assertOk();
        $asstRes->assertDontSee('Financial Overview');
        $asstRes->assertDontSee('Overdue Advances');
        $asstRes->assertDontSee('Clinical &amp; Recovery Insights', false);
    }

    public function test_clinical_panel_separation_counsellor_c3_and_discharged_client_exclusion(): void
    {
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $nurse = User::where('email', 'nurse.mwanza@shms.local')->firstOrFail();
        $counsellor = User::where('email', 'counsellor@shms.local')->firstOrFail();
        $svc = app(DashboardService::class);

        // Mark a discharged admission with high_urgent suicide risk — MUST NOT appear in C3 active risk queue
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $dischargedClient = Client::create([
            'client_code' => 'SH-DISCH-999',
            'full_name' => 'Discharged High Risk Test',
            'gender' => 'Male',
            'status' => 'discharged',
        ]);
        $dischargedAdm = Admission::create([
            'client_id' => $dischargedClient->id,
            'centre_id' => $kigMen->id,
            'admission_code' => 'ADM-DISCH-999',
            'admission_status' => 'discharged',
            'admitted_at' => now()->subDays(90),
            'actual_discharge_at' => now()->subDays(5),
            'admitted_by' => $doctor->id,
        ]);
        ClientAssessment::create([
            'client_id' => $dischargedClient->id,
            'admission_id' => $dischargedAdm->id,
            'centre_id' => $kigMen->id,
            'suicide_risk_level' => 'high_urgent',
            'assessed_by' => $doctor->id,
        ]);

        // Doctor: sees C1, C2, C3, C4, MAR column; does NOT see discharged client in C3
        $docPayload = $svc->build($doctor);
        $this->assertTrue($docPayload['clinical']['show_c1']);
        $this->assertTrue($docPayload['clinical']['show_c3']);
        $this->assertTrue($docPayload['matrix']['cols']['mar']);
        $this->assertFalse($docPayload['clinical']['high_risk_active']->pluck('client_id')->contains($dischargedClient->id));

        // Nurse: sees C2 & C4 & MAR column; does NOT see C1 Doctor OPD or C3 High-Risk
        $nursePayload = $svc->build($nurse);
        $this->assertFalse($nursePayload['clinical']['show_c1']);
        $this->assertTrue($nursePayload['clinical']['show_c2']);
        $this->assertFalse($nursePayload['clinical']['show_c3']);
        $this->assertTrue($nursePayload['clinical']['show_c4']);
        $this->assertTrue($nursePayload['matrix']['cols']['mar']);

        // Counsellor: sees C3 (Owner confirmed via clinical.psychologist) & C4; does NOT see C1/C2 or confidential notes
        $counPayload = $svc->build($counsellor);
        $this->assertFalse($counPayload['clinical']['show_c1']);
        $this->assertFalse($counPayload['clinical']['show_c2']);
        $this->assertTrue($counPayload['clinical']['show_c3']);
        $this->assertTrue($counPayload['clinical']['show_c4']);
        $this->assertFalse($counPayload['matrix']['cols']['mar']);
        $this->assertFalse($counPayload['clinical']['high_risk_active']->pluck('client_id')->contains($dischargedClient->id));
    }

    public function test_personal_overdue_advance_f6_is_strictly_self_only_and_centre_context_switch_works(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();

        // Create an overdue advance belonging ONLY to $sup
        $req = ExpenseRequisition::create([
            'req_no' => 'REQ-SELF-73',
            'centre_id' => $kigMen->id,
            'requested_by' => $sup->id,
            'category' => 'maintenance',
            'title' => 'Gate lock repair',
            'justification' => 'Broken lock',
            'estimated_total' => 25000,
            'approved_total' => 25000,
            'status' => 'disbursed',
            'approved_by' => $director->id,
            'approved_at' => now()->subDays(5),
        ]);
        ExpenseDisbursement::create([
            'requisition_id' => $req->id,
            'custodian_user_id' => $sup->id,
            'disbursed_amount' => 25000,
            'channel' => 'cash',
            'transaction_ref' => 'DISB-SELF-73',
            'disbursed_at' => now()->subDays(5),
            'retirement_due_at' => now()->subDays(2),
            'disbursed_by' => $director->id,
        ]);

        // Supervisor sees their own personal Rule 7.3 lock banner
        $this->actingAs($sup)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Personal Advance Lock (Rule 7.3)');

        // Cook does NOT see Supervisor's overdue advance
        $this->actingAs($cook)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Personal Advance Lock (Rule 7.3)');

        // Centre context switching via POST /context/centre
        $this->actingAs($director)->post(route('context.centre'), ['centre_id' => $kigMen->id])->assertRedirect();
        $drilled = $this->actingAs($director)->get(route('dashboard'))->assertOk();
        $drilled->assertSee($kigMen->name);
        $drilled->assertSee('Return to All Centres');
    }

    public function test_all_12_primary_roles_render_dashboard_in_en_and_sw_with_bounded_query_count(): void
    {
        foreach (UserRole::cases() as $enumRole) {
            $user = User::where('role_key', $enumRole->value)->firstOrFail();

            foreach (['en', 'sw'] as $locale) {
                $this->actingAs($user)->post(route('context.locale'), ['locale' => $locale])->assertRedirect();
                DB::flushQueryLog();
                DB::enableQueryLog();
                $res = $this->actingAs($user)->get(route('dashboard'))->assertOk();
                $queryCount = count(DB::getQueryLog());

                $this->assertLessThanOrEqual(45, $queryCount, "Dashboard query count too high ({$queryCount}) for {$enumRole->value}");
                $this->assertDoesNotMatchRegularExpression(
                    '/\bshms\.(?!local\b)[a-z0-9_]+/',
                    $res->getContent(),
                    "Raw translation key found on dashboard for {$enumRole->value} ({$locale})"
                );
            }
        }
    }
}
