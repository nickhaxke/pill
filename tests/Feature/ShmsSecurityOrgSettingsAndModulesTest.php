<?php

namespace Tests\Feature;

use App\Http\Controllers\SettingsCenterController;
use App\Models\Admission;
use App\Models\AppSetting;
use App\Models\Centre;
use App\Models\CentreSetting;
use App\Models\Client;
use App\Models\ClinicalLabRecord;
use App\Models\Department;
use App\Models\ExpenseRequisition;
use App\Models\HrLeaveRequest;
use App\Models\HrPayrollRun;
use App\Models\InventoryItem;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShmsSecurityOrgSettingsAndModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_deactivated_user_is_blocked_immediately_from_active_session(): void
    {
        $this->seed();
        $staff = User::where('role_key', 'assistant_supervisor')->firstOrFail();
        $staff->update(['is_active' => false]);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_private_lab_file_streaming_enforces_clinical_role_and_centre_scope(): void
    {
        $this->seed();
        Storage::fake('local');

        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();

        $file = UploadedFile::fake()->create('confidential_lab.pdf', 120, 'application/pdf');

        $this->actingAs($doctor)->post(route('clinical.doctor.labs.store'), [
            'admission_id' => $admission->id,
            'test_type' => 'urinalysis_tox',
            'facility_name' => 'Muhimbili Lab',
            'tested_at' => today()->toDateString(),
            'result_summary' => 'Negative panel',
            'attachment' => $file,
        ])->assertRedirect();

        $lab = ClinicalLabRecord::latest('id')->firstOrFail();
        $this->assertNotNull($lab->attachment_path);
        Storage::disk('local')->assertExists($lab->attachment_path);

        // Authorized doctor can stream the private file
        $this->actingAs($doctor)
            ->get(route('files.lab', $lab))
            ->assertOk();

        // Unauthorized finance & kitchen roles are blocked
        $this->actingAs($accountant)->get(route('files.lab', $lab))->assertForbidden();
        $this->actingAs($cook)->get(route('files.lab', $lab))->assertForbidden();
    }

    public function test_inventory_and_report_rbac_blocks_accountant_and_cook(): void
    {
        $this->seed();

        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $item = InventoryItem::where('centre_id', $kigMen->id)->firstOrFail();

        // Accountant cannot create items, record movements, or export RPT-16 CSV
        $this->actingAs($accountant)->post(route('inventory.items.store'), [
            'centre_id' => $kigMen->id,
            'store_category' => 'pharmacy_medical',
            'item_name' => 'Unauthorized Drug',
            'unit' => 'tablets',
            'reorder_level' => 5,
            'unit_avg_cost' => 1000,
        ])->assertForbidden();

        $this->actingAs($accountant)->post(route('inventory.movements.store', $item), [
            'movement_type' => 'purchase_in',
            'quantity' => 5,
        ])->assertForbidden();

        $this->actingAs($accountant)->get(route('reports.show', 'RPT-07'))->assertForbidden();
        $this->actingAs($accountant)->get(route('reports.csv', 'RPT-16'))->assertForbidden();

        // Cook cannot create pharmacy items or view RPT-07 / RPT-19
        $this->actingAs($cook)->post(route('inventory.items.store'), [
            'centre_id' => $kigMen->id,
            'store_category' => 'pharmacy_medical',
            'item_name' => 'Cook Pharmacy Test',
            'unit' => 'boxes',
            'reorder_level' => 2,
            'unit_avg_cost' => 5000,
        ])->assertForbidden();

        $this->actingAs($cook)->get(route('reports.show', 'RPT-07'))->assertForbidden();
        $this->actingAs($cook)->get(route('reports.show', 'RPT-19'))->assertForbidden();
    }

    public function test_client_directory_search_actually_filters_results(): void
    {
        $this->seed();
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $target = Client::orderBy('id')->firstOrFail();

        $response = $this->actingAs($director)->get(route('clients.index', ['q' => $target->client_code]));
        $response->assertOk()->assertSee($target->client_code);

        $emptyResponse = $this->actingAs($director)->get(route('clients.index', ['q' => 'NONEXISTENT-XYZ-99999']));
        $emptyResponse->assertOk()->assertDontSee($target->client_code);
    }

    public function test_marejesho_custodian_and_state_machine_security(): void
    {
        $this->seed();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();
        $req = ExpenseRequisition::where('status', 'disbursed')->firstOrFail();

        // Cook is not the custodian and must be blocked from tampering with someone else's retirement
        $this->actingAs($cook)->post(route('requisitions.retire', $req), [
            'actual_spent' => 1000,
        ])->assertForbidden();
    }

    public function test_enterprise_12_category_settings_center_and_multi_role_org_structure(): void
    {
        $this->seed();
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();

        // Unauthorized staff cannot open Settings Center
        $this->actingAs($cook)->get(route('settings.center'))->assertForbidden();

        // Top Director sees the 12-card grid and every category loads cleanly
        $this->actingAs($director)->get(route('settings.center'))
            ->assertOk()
            ->assertSee('General Settings')
            ->assertSee('Organization Settings')
            ->assertSee('Roles & Permissions')
            ->assertSee('System & Maintenance');

        foreach (array_keys(SettingsCenterController::categories()) as $cat) {
            $this->actingAs($director)->get(route('settings.center.show', $cat))->assertOk();
        }

        // Save global & centre-specific settings and confirm DB persistence
        $this->actingAs($director)->post(route('settings.center.update', 'general'), [
            'settings' => [
                'institution_name' => 'PIMIFO Sober House Tanzania',
                'default_currency' => 'TZS',
            ],
        ])->assertRedirect();
        $this->assertSame('PIMIFO Sober House Tanzania', AppSetting::getVal('institution_name'));

        $this->actingAs($director)->post(route('settings.center.update', 'general'), [
            'centre_id' => $kigMen->id,
            'settings' => [
                'institution_phone' => '+255 700 111 222',
            ],
        ])->assertRedirect();
        $this->assertSame('+255 700 111 222', CentreSetting::getForCentre($kigMen->id, 'institution_phone'));

        // Create Department & Position
        $this->actingAs($director)->post(route('settings.center.departments.store'), [
            'code' => 'QUAL',
            'name' => 'Quality Assurance',
            'scope_type' => 'hq',
        ])->assertRedirect();
        $dept = Department::where('code', 'QUAL')->firstOrFail();

        $this->actingAs($director)->post(route('settings.center.positions.store'), [
            'code' => 'POS-QA',
            'title' => 'Quality Auditor',
            'department_id' => $dept->id,
            'hierarchy_level' => 'department_management',
        ])->assertRedirect();
        $this->assertDatabaseHas('positions', ['code' => 'POS-QA']);

        // Multi-role assignment: assign Centre Manager + Cashier + HR Manager to Head Supervisor
        $headSup = User::where('role_key', 'head_supervisor')->firstOrFail();
        $hrRole = Role::where('slug', 'hr_manager')->firstOrFail();
        $cashierRole = Role::where('slug', 'cashier')->firstOrFail();

        $this->actingAs($director)->post(route('settings.center.users.assign', $headSup), [
            'department_id' => $dept->id,
            'role_ids' => [$hrRole->id, $cashierRole->id],
        ])->assertRedirect();

        $this->assertTrue($headSup->fresh()->hasPermission('hr.manage'));
        $this->assertTrue($headSup->fresh()->hasPermission('finance.billing'));
    }

    public function test_hr_module_and_separation_of_duties_and_aftercare_workflow(): void
    {
        $this->seed();
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();

        // HR Attendance
        $this->actingAs($manager)->post(route('hr.attendance.store'), [
            'work_date' => today()->toDateString(),
            'centre_id' => $kigMen->id,
            'statuses' => [$manager->id => 'present'],
        ])->assertRedirect();
        $this->assertDatabaseHas('hr_attendances', ['user_id' => $manager->id, 'status' => 'present']);

        // HR Leave + Separation of Duties (Manager cannot approve own leave; Director can)
        $this->actingAs($manager)->post(route('hr.leave.store'), [
            'leave_type' => 'annual',
            'start_date' => today()->addDays(5)->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
            'reason' => 'Annual rest',
        ])->assertRedirect();
        $leave = HrLeaveRequest::latest('id')->firstOrFail();

        $this->actingAs($manager)->post(route('hr.leave.decide', $leave), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($director)->post(route('hr.leave.decide', $leave), ['decision' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $leave->fresh()->status);

        // HR Payroll + Separation of Duties (Manager generates; Manager cannot self-approve; Director approves)
        $this->actingAs($manager)->post(route('hr.payroll.generate'), [
            'payroll_month' => now()->format('Y-m'),
        ])->assertRedirect();
        $run = HrPayrollRun::latest('id')->firstOrFail();

        $this->actingAs($manager)->post(route('hr.payroll.approve', $run))->assertForbidden();
        $this->actingAs($director)->post(route('hr.payroll.approve', $run))->assertRedirect();
        $this->assertSame('approved', $run->fresh()->status);

        // Aftercare Follow-up
        $client = Client::orderBy('id')->firstOrFail();
        $client->update(['status' => 'aftercare']);

        $this->actingAs($director)->get(route('aftercare.index'))->assertOk();
        $this->actingAs($director)->post(route('aftercare.store'), [
            'client_id' => $client->id,
            'followup_date' => today()->toDateString(),
            'contact_channel' => 'phone',
            'sobriety_status' => 'relapsed',
            'risk_level' => 'high',
            'status' => 'completed',
            'notes' => 'Needs immediate re-admission support.',
        ])->assertRedirect();

        $this->assertDatabaseHas('aftercare_followups', [
            'client_id' => $client->id,
            'sobriety_status' => 'relapsed',
        ]);
    }
}
