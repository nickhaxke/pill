<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Centre;
use App\Models\ExpenseRequisition;
use App\Models\InventoryItem;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\OrganizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CookInventoryAndRequisitionsTest extends TestCase
{
    use RefreshDatabase;

    private Centre $kigMen;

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

        $this->seed(OrganizationSeeder::class);
    }

    private function createRoleUser(string $roleSlug, string $email): User
    {
        $user = User::create([
            'name' => ucfirst(str_replace('_', ' ', $roleSlug)),
            'email' => $email,
            'password' => bcrypt('password'),
            'role' => UserRole::Cook->value,
            'is_active' => true,
        ]);
        $user->centres()->sync([$this->kigMen->id]);
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user->roles()->sync([$role->id => ['centre_id' => $this->kigMen->id, 'is_primary' => true]]);

        return $user;
    }

    public function test_cook_only_sees_kitchen_food_store_and_cannot_mutate_pharmacy_or_maintenance_stock(): void
    {
        $cook = $this->createRoleUser('cook', 'cook.inv@shms.test');

        $rice = InventoryItem::create([
            'sku' => 'KIT-RICE1',
            'centre_id' => $this->kigMen->id,
            'store_category' => 'kitchen_food',
            'item_name' => 'Basmati Rice',
            'unit' => 'kg',
            'current_stock' => 20,
            'reorder_level' => 10,
            'unit_avg_cost' => 3000,
        ]);

        $med = InventoryItem::create([
            'sku' => 'PHM-PARA1',
            'centre_id' => $this->kigMen->id,
            'store_category' => 'pharmacy_medical',
            'item_name' => 'Paracetamol 500mg',
            'unit' => 'tabs',
            'current_stock' => 100,
            'reorder_level' => 20,
            'unit_avg_cost' => 100,
        ]);

        $res = $this->actingAs($cook)->get(route('inventory.index'));
        $res->assertOk();
        $res->assertSee('Kitchen Food Store');
        $res->assertSee('Basmati Rice');
        $res->assertDontSee('Paracetamol 500mg');
        $res->assertDontSee('Value (TZS)');

        // Cook cannot create pharmacy item or record movement on pharmacy item
        $this->actingAs($cook)->post(route('inventory.items.store'), [
            'centre_id' => $this->kigMen->id,
            'store_category' => 'pharmacy_medical',
            'item_name' => 'Unauthorized Med',
            'unit' => 'tabs',
            'reorder_level' => 5,
            'unit_avg_cost' => 500,
        ])->assertForbidden();

        $this->actingAs($cook)->post(route('inventory.movements.store', $med), [
            'movement_type' => 'clinical_issue_out',
            'quantity' => 2,
        ])->assertForbidden();

        // Cook CAN issue kitchen_food stock
        $this->actingAs($cook)->post(route('inventory.movements.store', $rice), [
            'movement_type' => 'meal_issue_out',
            'quantity' => 5,
            'note' => 'Lunch cooking',
        ])->assertRedirect();

        $this->assertEquals(15.0, (float) $rice->fresh()->current_stock);
    }

    public function test_cook_only_sees_kitchen_requisitions_and_no_maintenance_button(): void
    {
        $cook = $this->createRoleUser('cook', 'cook.req@shms.test');
        $sup = $this->createRoleUser('head_supervisor', 'sup.req@shms.test');

        ExpenseRequisition::create([
            'req_no' => 'REQ-KIT-01',
            'centre_id' => $this->kigMen->id,
            'category' => 'kitchen_food',
            'title' => 'Cooking Gas & Fresh Vegetables',
            'justification' => 'Weekly kitchen supply',
            'estimated_total' => 250000,
            'status' => 'submitted',
            'requested_by' => $cook->id,
        ]);

        ExpenseRequisition::create([
            'req_no' => 'REQ-UTL-99',
            'centre_id' => $this->kigMen->id,
            'category' => 'utilities',
            'title' => 'LUKU Electricity Bill',
            'justification' => 'Monthly power tokens',
            'estimated_total' => 280000,
            'status' => 'disbursed',
            'requested_by' => $sup->id,
        ]);

        $res = $this->actingAs($cook)->get(route('requisitions.index'));
        $res->assertOk();
        $res->assertSee('Kitchen Requisitions');
        $res->assertSee('Cooking Gas &amp; Fresh Vegetables', false);
        $res->assertDontSee('LUKU Electricity Bill');
        $res->assertDontSee(route('maintenance.index'));

        // Cook cannot submit utilities/maintenance requisition
        $this->actingAs($cook)->post(route('requisitions.store'), [
            'centre_id' => $this->kigMen->id,
            'category' => 'utilities',
            'title' => 'Unauthorized Utility',
            'justification' => 'Blocked',
            'item_name' => 'LUKU',
            'quantity' => 1,
            'unit_price' => 50000,
        ])->assertForbidden();

        // Cook CAN submit kitchen_food requisition
        $this->actingAs($cook)->post(route('requisitions.store'), [
            'centre_id' => $this->kigMen->id,
            'category' => 'kitchen_food',
            'title' => 'Fresh Tomatoes & Onions',
            'justification' => 'Daily meal prep',
            'item_name' => 'Tomatoes Crate',
            'quantity' => 2,
            'unit_price' => 35000,
        ])->assertRedirect();

        $this->assertDatabaseHas('expense_requisitions', [
            'title' => 'Fresh Tomatoes & Onions',
            'category' => 'kitchen_food',
            'requested_by' => $cook->id,
        ]);
    }
}
