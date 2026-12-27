<?php

namespace Tests\Feature;

use App\Models\Centre;
use App\Models\Client;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\MaintenanceTicket;
use App\Models\Position;
use App\Models\Role;
use App\Models\RoomBed;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShmsStabilizationSprintOneTest extends TestCase
{
    use RefreshDatabase;

    public function test_accountant_is_blocked_from_inventory_dispatch_transfer(): void
    {
        $this->seed();
        $accountant = User::where('role_key', 'accountant')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwz = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $item = InventoryItem::where('centre_id', $kigMen->id)->firstOrFail();

        $this->actingAs($accountant)->post(route('inventory.transfers.dispatch'), [
            'inventory_item_id' => $item->id,
            'to_centre_id' => $mwz->id,
            'quantity' => 1,
        ])->assertForbidden();
    }

    public function test_opd_zero_fee_self_waiver_is_blocked_for_supervisors_but_allowed_for_manager(): void
    {
        $this->seed();
        $asstSup = User::where('role_key', 'assistant_supervisor')->firstOrFail();
        $manager = User::where('role_key', 'manager')->firstOrFail();
        $centreId = $asstSup->primaryCentreId();

        $payload = [
            'centre_id' => $centreId,
            'client_name' => 'Zero Fee Attempt',
            'gender' => 'Male',
            'substance_concern' => 'Alcohol',
            'caller_name' => 'Test Guardian',
            'caller_phone' => '+255700123456',
            'relationship' => 'Father',
            'consultation_fee_amount' => 0,
        ];

        $this->actingAs($asstSup)->post(route('reception.walk-in'), $payload)->assertForbidden();
        $this->actingAs($manager)->post(route('reception.walk-in'), $payload)->assertRedirect();
    }

    public function test_cross_centre_admission_existing_client_idor_is_blocked(): void
    {
        $this->seed();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwz = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $headSupKigMen = User::where('role_key', 'head_supervisor')
            ->whereHas('centres', fn ($q) => $q->where('centres.id', $kigMen->id))
            ->firstOrFail();

        $mwzClient = Client::whereHas('admissions', fn ($q) => $q->where('centre_id', $mwz->id))->firstOrFail();
        // Mark mwzClient's admission discharged so active-stay check does not mask the centre-scope guard
        $mwzClient->admissions()->update(['admission_status' => 'discharged']);
        $bed = RoomBed::where('centre_id', $kigMen->id)->where('status', 'available')->firstOrFail();

        $this->actingAs($headSupKigMen)->post(route('admissions.store'), [
            'centre_id' => $kigMen->id,
            'bed_id' => $bed->id,
            'existing_client_id' => $mwzClient->id,
            'admitted_at' => today()->toDateString(),
            'planned_months' => 3,
        ])->assertForbidden();
    }

    public function test_pimifo_null_centre_client_is_blocked_for_non_global_clinician(): void
    {
        $this->seed();
        $doctor = User::where('role_key', 'doctor')->firstOrFail();

        $unassignedClient = Client::create([
            'client_code' => 'SH-UNASSIGNED-01',
            'full_name' => 'Unassigned Prospect',
            'gender' => 'Male',
            'primary_substance' => 'Alcohol',
            'status' => 'prospect',
        ]);

        $this->actingAs($doctor)->post(route('clients.pimifo.assessment.save', $unassignedClient), [
            'presenting_problem' => 'Unauthorized access test',
        ])->assertForbidden();

        $this->actingAs($doctor)->post(route('clients.pimifo.scores.store', $unassignedClient), [
            'tool_code' => 'AUDIT',
            'screened_at' => today()->toDateString(),
            'score' => '15',
        ])->assertForbidden();

        $this->actingAs($doctor)->post(route('clients.pimifo.itp.save', $unassignedClient), [
            'plan_section' => 'itp',
            'recommended_duration' => '3 Months',
        ])->assertForbidden();

        $this->actingAs($doctor)->post(route('clients.pimifo.approve', $unassignedClient))
            ->assertForbidden();
    }

    public function test_secondary_role_in_user_role_grants_legacy_controller_access_without_escalating_approvals(): void
    {
        $this->seed();
        $asstSup = User::where('role_key', 'assistant_supervisor')->firstOrFail();
        $cashierRole = Role::where('slug', 'cashier')->firstOrFail();

        // Initially Assistant Supervisor cannot access Billing
        $this->actingAs($asstSup)->get(route('billing.index'))->assertForbidden();

        // Assign secondary Cashier role (finance.billing) via user_role
        $asstSup->roles()->syncWithoutDetaching([
            $cashierRole->id => ['centre_id' => $asstSup->primaryCentreId(), 'is_primary' => false],
        ]);

        // Now Billing index is accessible, but HQ approval routes (tariffs.store) remain 403
        $this->actingAs($asstSup->fresh())->get(route('billing.index'))->assertOk();
        $this->actingAs($asstSup->fresh())->post(route('billing.tariffs.store'), [
            'code' => 'TRF-ESC',
            'category' => 'consultation',
            'tier_scope' => 'all',
            'name' => 'Escalation Attempt',
            'default_price' => 10000,
        ])->assertForbidden();
    }

    public function test_private_maintenance_photo_streams_for_authorized_user_and_blocks_cross_centre(): void
    {
        $this->seed();
        Storage::fake('local');

        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwz = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $kigSup = User::where('role_key', 'head_supervisor')
            ->whereHas('centres', fn ($q) => $q->where('centres.id', $kigMen->id))
            ->firstOrFail();
        $mwzSup = User::where('role_key', 'head_supervisor')
            ->whereHas('centres', fn ($q) => $q->where('centres.id', $mwz->id))
            ->firstOrFail();

        $photo = UploadedFile::fake()->image('broken_door.jpg');

        $this->actingAs($kigSup)->post(route('maintenance.tickets.store'), [
            'centre_id' => $kigMen->id,
            'title' => 'Private Photo Ticket',
            'description' => 'Door lock broken',
            'urgency' => 'medium',
            'before_photo' => $photo,
        ])->assertRedirect();

        $ticket = MaintenanceTicket::where('title', 'Private Photo Ticket')->firstOrFail();
        Storage::disk('local')->assertExists($ticket->before_photo_path);

        $this->actingAs($kigSup)
            ->get(route('files.maintenance.photo', [$ticket, 'before']))
            ->assertOk();

        $this->actingAs($mwzSup)
            ->get(route('files.maintenance.photo', [$ticket, 'before']))
            ->assertForbidden();
    }

    public function test_settings_center_org_crud_and_system_role_protection(): void
    {
        $this->seed();
        $director = User::where('role_key', 'top_director')->firstOrFail();

        // Create, update & toggle a department with no staff
        $this->actingAs($director)->post(route('settings.center.departments.store'), [
            'code' => 'TEMP',
            'name' => 'Temporary Dept',
            'scope_type' => 'centre',
        ])->assertRedirect();

        $dept = Department::where('code', 'TEMP')->firstOrFail();
        $this->actingAs($director)->put(route('settings.center.departments.update', $dept), [
            'name' => 'Updated Dept Name',
            'scope_type' => 'hq',
        ])->assertRedirect();
        $this->assertSame('Updated Dept Name', $dept->fresh()->name);

        $this->actingAs($director)->post(route('settings.center.departments.toggle', $dept))->assertRedirect();
        $this->assertFalse($dept->fresh()->is_active);

        // Department with active staff cannot be deactivated
        $execDept = Department::where('code', 'EXEC')->firstOrFail();
        $this->actingAs($director)->post(route('settings.center.departments.toggle', $execDept))
            ->assertSessionHasErrors('department');
        $this->assertTrue($execDept->fresh()->is_active);

        // Position update & toggle
        $pos = Position::create([
            'code' => 'POS-TMP',
            'title' => 'Temp Role',
            'department_id' => $dept->id,
            'hierarchy_level' => 'staff',
            'is_active' => true,
        ]);
        $this->actingAs($director)->put(route('settings.center.positions.update', $pos), [
            'title' => 'Temp Role Updated',
            'department_id' => $dept->id,
            'hierarchy_level' => 'supervision',
        ])->assertRedirect();
        $this->assertSame('Temp Role Updated', $pos->fresh()->title);

        $this->actingAs($director)->post(route('settings.center.positions.toggle', $pos))->assertRedirect();
        $this->assertFalse($pos->fresh()->is_active);

        // System role cannot be deactivated; custom role can
        $systemRole = Role::where('slug', 'top_director')->firstOrFail();
        $this->actingAs($director)->post(route('settings.center.roles.toggle', $systemRole))->assertForbidden();

        $customRole = Role::where('slug', 'storekeeper')->firstOrFail();
        $this->actingAs($director)->post(route('settings.center.roles.toggle', $customRole))->assertRedirect();
        $this->assertFalse($customRole->fresh()->is_active);
    }

    public function test_data_integrity_blocks_centre_deletion_and_soft_delete_migration_is_reversible(): void
    {
        $this->seed();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();

        $this->assertTrue(Schema::hasColumn('centres', 'deleted_at'));
        $this->assertTrue(Schema::hasColumn('client_guardians', 'deleted_at'));
        $this->assertTrue(Schema::hasColumn('inventory_items', 'deleted_at'));
        $this->assertTrue(Schema::hasColumn('clinical_lab_records', 'deleted_at'));

        // Hard-deleting a centre with historical admissions is blocked by model guard
        $this->expectException(\RuntimeException::class);
        $kigMen->delete();
    }

    public function test_hardening_migration_rolls_back_and_reapplies_cleanly(): void
    {
        $this->assertTrue(Schema::hasColumn('centres', 'deleted_at'));
        $this->assertTrue(Schema::hasTable('admission_intakes'));
        $this->assertTrue(Schema::hasColumn('admission_intakes', 'emergency_bypass_approved'));
        $this->assertTrue(Schema::hasTable('clinical_referrals'));
        $this->assertTrue(Schema::hasTable('house_room_inspections'));
        $this->assertTrue(Schema::hasColumn('aftercare_followups', 'milestone_stage'));
        $this->assertTrue(Schema::hasColumn('expense_requisitions', 'received_into_stock_at'));
        Artisan::call('migrate:rollback', ['--step' => 8]);
        $this->assertFalse(Schema::hasColumn('expense_requisitions', 'received_into_stock_at'));
        $this->assertFalse(Schema::hasColumn('aftercare_followups', 'milestone_stage'));
        $this->assertFalse(Schema::hasTable('house_room_inspections'));
        $this->assertFalse(Schema::hasTable('clinical_referrals'));
        $this->assertFalse(Schema::hasTable('admission_intakes'));
        $this->assertFalse(Schema::hasColumn('centres', 'deleted_at'));
        Artisan::call('migrate');
        $this->assertTrue(Schema::hasColumn('centres', 'deleted_at'));
        $this->assertTrue(Schema::hasTable('admission_intakes'));
        $this->assertTrue(Schema::hasColumn('admission_intakes', 'emergency_bypass_approved'));
        $this->assertTrue(Schema::hasTable('clinical_referrals'));
        $this->assertTrue(Schema::hasTable('house_room_inspections'));
        $this->assertTrue(Schema::hasColumn('aftercare_followups', 'milestone_stage'));
        $this->assertTrue(Schema::hasColumn('expense_requisitions', 'received_into_stock_at'));
    }
}
