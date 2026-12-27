<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Admission;
use App\Models\AftercareFollowup;
use App\Models\AppSetting;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientGuardian;
use App\Models\Inquiry;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RoomBed;
use App\Models\SystemNotification;
use App\Models\User;
use Database\Seeders\OrganizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AftercareFollowupRegisterTest extends TestCase
{
    use RefreshDatabase;

    private Centre $kigMen;

    private Centre $mwzMen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kigMen = Centre::create([
            'code' => 'KIG-ME',
            'name' => 'Kigamboni Men Centre',
            'region' => 'Dar es Salaam',
            'address' => 'Kigamboni, Dar es Salaam',
            'gender_policy' => 'male',
            'tier' => 'standard',
            'is_active' => true,
        ]);

        $this->mwzMen = Centre::create([
            'code' => 'MWZ-ME',
            'name' => 'Mwanza Men Centre',
            'region' => 'Mwanza',
            'address' => 'Ilemela, Mwanza',
            'gender_policy' => 'male',
            'tier' => 'standard',
            'is_active' => true,
        ]);

        $this->seed(OrganizationSeeder::class);
    }

    private function createRoleUser(string $roleSlug, Centre $centre, string $email): User
    {
        $user = User::create([
            'name' => ucfirst(str_replace('_', ' ', $roleSlug)),
            'email' => $email,
            'password' => bcrypt('password'),
            'role' => UserRole::Cook->value, // non-global base enum; DB RBAC is authoritative
            'is_active' => true,
        ]);
        $user->centres()->sync([$centre->id]);
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user->roles()->sync([$role->id => ['centre_id' => $centre->id, 'is_primary' => true]]);

        return $user;
    }

    private function createDischargedAlumnus(Centre $centre, string $name, string $code, int $daysAgo = 35): array
    {
        $client = Client::create([
            'client_code' => $code,
            'full_name' => $name,
            'gender' => 'Male',
            'phone' => '+255712345678',
            'primary_substance' => 'SECRET_PHI_SUBSTANCE_XYZ',
            'allergies' => 'SECRET_PHI_ALLERGY_PENICILLIN',
            'chronic_conditions' => 'SECRET_PHI_CONDITION_DIABETES',
            'status' => 'aftercare',
        ]);

        ClientGuardian::create([
            'client_id' => $client->id,
            'role_type' => 'both',
            'full_name' => 'Mzee Guardian '.$code,
            'relationship' => 'Parent',
            'phone' => '+255765432109',
            'is_primary' => true,
        ]);

        $adm = Admission::create([
            'admission_code' => 'ADM-'.$code,
            'client_id' => $client->id,
            'centre_id' => $centre->id,
            'admitted_at' => today()->subDays($daysAgo + 90)->toDateString(),
            'expected_discharge_at' => today()->subDays($daysAgo)->toDateString(),
            'actual_discharge_at' => today()->subDays($daysAgo)->toDateString(),
            'admission_status' => 'graduated',
            'discharge_type' => 'graduated',
        ]);

        return [$client, $adm];
    }

    public function test_alumni_roster_displays_discharged_clients_with_contacts_and_zero_clinical_phi(): void
    {
        $coord = $this->createRoleUser('aftercare_coordinator', $this->kigMen, 'aft.kig@shms.test');
        [$kigClient] = $this->createDischargedAlumnus($this->kigMen, 'Juma Alumnus', 'SH-ALM-001', 35);
        [$mwzClient] = $this->createDischargedAlumnus($this->mwzMen, 'Mwanza Alumnus', 'SH-ALM-999', 40);

        $res = $this->actingAs($coord)->get(route('aftercare.index'));
        $res->assertOk();
        $res->assertSee('Juma Alumnus');
        $res->assertSee('SH-ALM-001');
        $res->assertSee('+255712345678');
        $res->assertSee('Mzee Guardian SH-ALM-001');
        $res->assertSee('Never Contacted');

        // Centre isolation: Mwanza alumnus MUST NOT appear
        $res->assertDontSee('Mwanza Alumnus');

        // PHI Firewall: Clinical fields MUST NEVER appear in HTML
        $res->assertDontSee('SECRET_PHI_SUBSTANCE_XYZ');
        $res->assertDontSee('SECRET_PHI_ALLERGY_PENICILLIN');
        $res->assertDontSee('SECRET_PHI_CONDITION_DIABETES');
    }

    public function test_logging_completed_checkin_saves_indicators_and_auto_schedules_next_reminder(): void
    {
        $coord = $this->createRoleUser('aftercare_coordinator', $this->kigMen, 'aft.log@shms.test');
        [$client] = $this->createDischargedAlumnus($this->kigMen, 'Bakari Clean', 'SH-ALM-002', 32);

        $nextDate = today()->addDays(30)->toDateString();

        $res = $this->actingAs($coord)->post(route('aftercare.store'), [
            'client_id' => $client->id,
            'followup_date' => today()->toDateString(),
            'milestone_stage' => 'month_1',
            'contact_channel' => 'whatsapp',
            'contact_person' => 'both',
            'sobriety_status' => 'sober',
            'risk_level' => 'low',
            'status' => 'completed',
            'ind_aa_na' => '1',
            'ind_family_support' => '1',
            'ind_employed_schooling' => '1',
            'notes' => 'Attending AA meetings 3x weekly and back at work.',
            'next_followup_date' => $nextDate,
            'auto_schedule_next' => '1',
        ]);

        $res->assertRedirect();

        $completed = AftercareFollowup::where('client_id', $client->id)->where('status', 'completed')->first();
        $this->assertNotNull($completed);
        $this->assertSame('month_1', $completed->milestone_stage);
        $this->assertSame('both', $completed->contact_person);
        $this->assertTrue($completed->recovery_indicators['attending_aa_na'] ?? false);

        // Next scheduled follow-up auto-created
        $scheduled = AftercareFollowup::where('client_id', $client->id)
            ->where('status', 'scheduled')
            ->whereDate('followup_date', $nextDate)
            ->first();
        $this->assertNotNull($scheduled);

        // Notes visible on Activity Log tab
        $logRes = $this->actingAs($coord)->get(route('aftercare.index', ['tab' => 'logs']));
        $logRes->assertOk();
        $logRes->assertSee('Attending AA meetings 3x weekly and back at work.');
        $logRes->assertSee('AA/NA');
    }

    public function test_completing_scheduled_checkin_as_relapsed_triggers_alert_and_missed_reschedules(): void
    {
        $coord = $this->createRoleUser('aftercare_coordinator', $this->kigMen, 'aft.comp@shms.test');
        User::create([
            'name' => 'HQ Manager Recipient',
            'email' => 'mgr.notif@shms.test',
            'password' => bcrypt('password'),
            'role_key' => UserRole::Manager->value,
            'is_active' => true,
        ]);
        [$client, $adm] = $this->createDischargedAlumnus($this->kigMen, 'Hassan Recovery', 'SH-ALM-003', 65);

        $scheduled1 = AftercareFollowup::create([
            'client_id' => $client->id,
            'admission_id' => $adm->id,
            'centre_id' => $this->kigMen->id,
            'assigned_to' => $coord->id,
            'followup_date' => today()->toDateString(),
            'milestone_stage' => 'month_3',
            'contact_channel' => 'phone',
            'contact_person' => 'client',
            'sobriety_status' => 'sober',
            'risk_level' => 'low',
            'status' => 'scheduled',
            'logged_by' => $coord->id,
        ]);

        // 1. Mark missed with reschedule
        $reschedDate = today()->addDays(5)->toDateString();
        $this->actingAs($coord)->post(route('aftercare.missed', $scheduled1), [
            'notes' => 'Phone switched off twice.',
            'reschedule_date' => $reschedDate,
        ])->assertRedirect();

        $this->assertSame('missed', $scheduled1->fresh()->status);
        $rescheduled = AftercareFollowup::where('client_id', $client->id)
            ->where('status', 'scheduled')
            ->whereDate('followup_date', $reschedDate)
            ->first();
        $this->assertNotNull($rescheduled);

        // 2. Complete the rescheduled check-in as relapsed -> must fire alert
        $this->actingAs($coord)->post(route('aftercare.complete', $rescheduled), [
            'sobriety_status' => 'relapsed',
            'risk_level' => 'high',
            'contact_channel' => 'family_call',
            'contact_person' => 'guardian_family',
            'notes' => 'Family reported relapse over weekend; requesting support.',
            'next_followup_date' => today()->addDays(7)->toDateString(),
            'auto_schedule_next' => '1',
        ])->assertRedirect();

        $this->assertSame('completed', $rescheduled->fresh()->status);
        $this->assertSame('relapsed', $rescheduled->fresh()->sobriety_status);
        $this->assertTrue(SystemNotification::where('category', 'aftercare_relapse_risk')->where('centre_id', $this->kigMen->id)->exists());
    }

    public function test_refer_readmission_creates_non_clinical_reception_inquiry_and_marks_timestamp(): void
    {
        $coord = $this->createRoleUser('aftercare_coordinator', $this->kigMen, 'aft.ref@shms.test');
        [$client, $adm] = $this->createDischargedAlumnus($this->kigMen, 'Salum Returning', 'SH-ALM-004', 90);

        $fu = AftercareFollowup::create([
            'client_id' => $client->id,
            'admission_id' => $adm->id,
            'centre_id' => $this->kigMen->id,
            'followup_date' => today()->toDateString(),
            'contact_channel' => 'family_call',
            'sobriety_status' => 'relapsed',
            'risk_level' => 'high',
            'status' => 'completed',
            'logged_by' => $coord->id,
        ]);

        $this->actingAs($coord)->post(route('aftercare.refer-readmission', $client), [
            'referral_note' => 'Family requested immediate re-admission intake.',
        ])->assertRedirect();

        $inquiry = Inquiry::where('centre_id', $this->kigMen->id)->latest('id')->first();
        $this->assertNotNull($inquiry);
        $this->assertSame('referral', $inquiry->channel);
        $this->assertSame('new', $inquiry->status);
        $this->assertStringContainsString('Salum Returning', (string) $inquiry->client_alias);
        $this->assertStringNotContainsString('SECRET_PHI_SUBSTANCE_XYZ', (string) $inquiry->substance_concern);
        $this->assertNotNull($fu->fresh()->readmission_referred_at);
    }

    public function test_discharge_auto_schedules_month_1_aftercare_checkin(): void
    {
        $manager = $this->createRoleUser('manager', $this->kigMen, 'mgr.dis@shms.test');
        AppSetting::updateOrCreate(
            ['key' => 'clinical_aftercare_default_interval_days'],
            ['value' => '21', 'value_type' => 'number', 'label' => 'Default Aftercare Check-In Interval (Days)']
        );
        AppSetting::updateOrCreate(
            ['key' => 'discharge_requires_zero_balance'],
            ['value' => '0', 'value_type' => 'bool', 'label' => 'Require Zero Balance at Discharge']
        );

        $bed = RoomBed::create([
            'centre_id' => $this->kigMen->id,
            'room_name' => 'Room 1',
            'bed_label' => 'Bed A',
            'status' => 'occupied',
        ]);
        $client = Client::create([
            'client_code' => 'SH-DIS-001',
            'full_name' => 'Neema Graduate',
            'gender' => 'Male',
            'status' => 'active',
        ]);
        $adm = Admission::create([
            'admission_code' => 'ADM-DIS-001',
            'client_id' => $client->id,
            'centre_id' => $this->kigMen->id,
            'bed_id' => $bed->id,
            'admitted_at' => today()->subDays(90)->toDateString(),
            'expected_discharge_at' => today()->toDateString(),
            'admission_status' => 'active',
        ]);

        $this->actingAs($manager)->post(route('admissions.discharge', $adm), [
            'discharge_type' => 'graduated',
            'reason' => 'Completed 90-day program cleanly.',
        ])->assertRedirect();

        $autoFu = AftercareFollowup::where('client_id', $client->id)->first();
        $this->assertNotNull($autoFu);
        $this->assertSame('scheduled', $autoFu->status);
        $this->assertSame('month_1', $autoFu->milestone_stage);
        $this->assertSame(today()->addDays(21)->toDateString(), $autoFu->followup_date->toDateString());
    }

    public function test_pdf_export_and_strict_rbac_and_centre_isolation(): void
    {
        $coordKig = $this->createRoleUser('aftercare_coordinator', $this->kigMen, 'aft.pdf@shms.test');
        $doctor = $this->createRoleUser('doctor', $this->kigMen, 'doc.aft@shms.test');
        [$kigClient] = $this->createDischargedAlumnus($this->kigMen, 'Kigamboni Grad', 'SH-PDF-001', 25);
        [$mwzClient, $mwzAdm] = $this->createDischargedAlumnus($this->mwzMen, 'Mwanza Grad', 'SH-PDF-002', 25);

        // Real PDF export works for authorized aftercare user
        $pdfRes = $this->actingAs($coordKig)->get(route('aftercare.pdf'));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        // Doctor is blocked from aftercare register & PDF
        $this->actingAs($doctor)->get(route('aftercare.index'))->assertForbidden();
        $this->actingAs($doctor)->get(route('aftercare.pdf'))->assertForbidden();

        // Cross-centre coordinator cannot store or refer Mwanza alumnus
        $this->actingAs($coordKig)->post(route('aftercare.store'), [
            'client_id' => $mwzClient->id,
            'followup_date' => today()->toDateString(),
            'contact_channel' => 'phone',
            'sobriety_status' => 'sober',
            'risk_level' => 'low',
            'status' => 'completed',
        ])->assertForbidden();
        $this->actingAs($coordKig)->post(route('aftercare.refer-readmission', $mwzClient))->assertForbidden();

        // View-only aftercare user can view register & PDF, cannot mutate
        $viewOnlyRole = Role::create(['slug' => 'aftercare_viewer_only', 'name' => 'Aftercare Viewer', 'tier_group' => 'ops', 'scope_mode' => 'single', 'is_active' => true]);
        $viewPerm = Permission::where('slug', 'aftercare.view')->firstOrFail();
        $viewOnlyRole->permissions()->sync([$viewPerm->id]);

        $viewer = User::create([
            'name' => 'Aftercare Viewer',
            'email' => 'aft.view@shms.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Cook->value,
            'is_active' => true,
        ]);
        $viewer->centres()->sync([$this->kigMen->id]);
        $viewer->roles()->sync([$viewOnlyRole->id => ['centre_id' => $this->kigMen->id, 'is_primary' => true]]);

        $viewRes = $this->actingAs($viewer)->get(route('aftercare.index'));
        $viewRes->assertOk();
        $viewRes->assertDontSee('id="checkinDrawerBackdrop"', false);
        $viewRes->assertDontSee('onclick="openCheckinDrawer(', false);
        $this->actingAs($viewer)->get(route('aftercare.pdf'))->assertOk();
        $this->actingAs($viewer)->post(route('aftercare.store'), [
            'client_id' => $kigClient->id,
            'followup_date' => today()->toDateString(),
            'contact_channel' => 'phone',
            'sobriety_status' => 'sober',
            'risk_level' => 'low',
            'status' => 'completed',
        ])->assertForbidden();
    }
}
