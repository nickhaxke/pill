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

    public function test_approved_kitchen_requisition_converts_into_store_stock_once_and_blocks_double_receive(): void
    {
        $cook = $this->createRoleUser('cook', 'cook.conv@shms.test');

        $rice = InventoryItem::create([
            'sku' => 'KIT-RICE2',
            'centre_id' => $this->kigMen->id,
            'store_category' => 'kitchen_food',
            'item_name' => 'Rice',
            'unit' => 'kg',
            'current_stock' => 10,
            'reorder_level' => 15,
            'unit_avg_cost' => 2800,
        ]);

        // 1. Cook submits kitchen requisition picking Rice (linked) + a brand new item (Cooking Salt)
        $this->actingAs($cook)->post(route('requisitions.store'), [
            'centre_id' => $this->kigMen->id,
            'category' => 'kitchen_food',
            'title' => 'Weekly Market Restock',
            'justification' => 'Low stock replenishment',
            'items' => [
                ['inventory_item_id' => $rice->id, 'item_name' => 'Rice', 'quantity' => 50, 'unit_price' => 2900],
                ['inventory_item_id' => '', 'item_name' => 'Cooking Salt', 'quantity' => 10, 'unit_price' => 1500],
            ],
        ])->assertRedirect();

        $req = ExpenseRequisition::with('items')->where('title', 'Weekly Market Restock')->firstOrFail();

        // Cannot receive before disbursement
        $this->actingAs($cook)->post(route('requisitions.receive-stock', $req))->assertStatus(422);

        // Simulate HQ approval & disbursement
        $req->update(['status' => 'disbursed', 'approved_total' => 160000]);

        // 2. Cook clicks "Receive into Store"
        $this->actingAs($cook)->post(route('requisitions.receive-stock', $req))->assertRedirect();

        $this->assertEquals(60.0, (float) $rice->fresh()->current_stock);
        $this->assertDatabaseHas('inventory_items', [
            'centre_id' => $this->kigMen->id,
            'store_category' => 'kitchen_food',
            'item_name' => 'Cooking Salt',
            'current_stock' => 10,
        ]);
        $this->assertDatabaseHas('inventory_movements', [
            'inventory_item_id' => $rice->id,
            'movement_type' => 'purchase_in',
            'reference_requisition_id' => $req->id,
            'quantity' => 50,
        ]);
        $this->assertNotNull($req->fresh()->received_into_stock_at);

        // 3. Second receive attempt MUST be blocked (zero double-stocking!)
        $this->actingAs($cook)->post(route('requisitions.receive-stock', $req))->assertStatus(422);
        $this->assertEquals(60.0, (float) $rice->fresh()->current_stock);
    }

    public function test_logging_meal_auto_deducts_pantry_ingredients_and_rolls_back_on_insufficient_stock(): void
    {
        $cook = $this->createRoleUser('cook', 'cook.meal@shms.test');

        $rice = InventoryItem::create([
            'sku' => 'KIT-RC3',
            'centre_id' => $this->kigMen->id,
            'store_category' => 'kitchen_food',
            'item_name' => 'Rice',
            'unit' => 'kg',
            'current_stock' => 30,
            'reorder_level' => 10,
            'unit_avg_cost' => 3000,
        ]);
        $beans = InventoryItem::create([
            'sku' => 'KIT-BN3',
            'centre_id' => $this->kigMen->id,
            'store_category' => 'kitchen_food',
            'item_name' => 'Beans',
            'unit' => 'kg',
            'current_stock' => 12,
            'reorder_level' => 5,
            'unit_avg_cost' => 3500,
        ]);

        // 1. Log Lunch + deduct 8 kg Rice & 4 kg Beans in ONE step
        $this->actingAs($cook)->post(route('kitchen.meals.store'), [
            'centre_id' => $this->kigMen->id,
            'meal_date' => today()->toDateString(),
            'meal_slot' => 'lunch',
            'menu_description' => 'Wali na Maharage',
            'portions_served' => 40,
            'ingredients' => [
                ['inventory_item_id' => $rice->id, 'quantity' => 8],
                ['inventory_item_id' => $beans->id, 'quantity' => 4],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('daily_meal_logs', [
            'centre_id' => $this->kigMen->id,
            'meal_slot' => 'lunch',
            'menu_description' => 'Wali na Maharage',
        ]);
        $this->assertEquals(22.0, (float) $rice->fresh()->current_stock);
        $this->assertEquals(8.0, (float) $beans->fresh()->current_stock);
        $this->assertDatabaseHas('inventory_movements', [
            'inventory_item_id' => $rice->id,
            'movement_type' => 'meal_issue_out',
            'quantity' => 8,
        ]);

        // 2. Trying to deduct more than available rolls back BOTH meal log and stock cleanly
        $this->actingAs($cook)->post(route('kitchen.meals.store'), [
            'centre_id' => $this->kigMen->id,
            'meal_date' => today()->toDateString(),
            'meal_slot' => 'dinner',
            'menu_description' => 'Pilau',
            'portions_served' => 40,
            'ingredients' => [
                ['inventory_item_id' => $rice->id, 'quantity' => 5],
                ['inventory_item_id' => $beans->id, 'quantity' => 99], // exceeds 8 kg available!
            ],
        ])->assertSessionHasErrors('quantity');

        $this->assertDatabaseMissing('daily_meal_logs', [
            'centre_id' => $this->kigMen->id,
            'meal_slot' => 'dinner',
        ]);
        $this->assertEquals(22.0, (float) $rice->fresh()->current_stock);
        $this->assertEquals(8.0, (float) $beans->fresh()->current_stock);
    }

    public function test_approving_kitchen_requisition_auto_converts_into_store_and_cook_ui_stays_clean(): void
    {
        $cook = $this->createRoleUser('cook', 'cook.auto@shms.test');
        $manager = $this->createRoleUser('manager', 'mgr.auto@shms.test');

        $rice = InventoryItem::create([
            'sku' => 'KIT-AUTO1',
            'centre_id' => $this->kigMen->id,
            'store_category' => 'kitchen_food',
            'item_name' => 'Rice',
            'unit' => 'kg',
            'current_stock' => 20,
            'reorder_level' => 15,
            'unit_avg_cost' => 3000,
        ]);

        // 1. Cook submits Kitchen Request
        $this->actingAs($cook)->post(route('requisitions.store'), [
            'centre_id' => $this->kigMen->id,
            'category' => 'kitchen_food',
            'title' => 'Monthly Rice Supply',
            'justification' => 'Replenish kitchen store',
            'items' => [
                ['inventory_item_id' => $rice->id, 'item_name' => 'Rice', 'quantity' => 40, 'unit_price' => 3000],
            ],
        ])->assertRedirect();

        $req = ExpenseRequisition::where('title', 'Monthly Rice Supply')->firstOrFail();

        // 2. Manager approves & confirms -> MUST auto-convert into Kitchen Store immediately!
        $this->actingAs($manager)->post(route('requisitions.decide', $req), [
            'decision' => 'approve_disburse',
            'approved_total' => 120000,
            'channel' => 'mpesa',
        ])->assertRedirect();

        $this->assertEquals(60.0, (float) $rice->fresh()->current_stock);
        $this->assertNotNull($req->fresh()->received_into_stock_at);

        // 3. Dedicated Kitchen Usage Pop-Up endpoint deducts stock cleanly
        $this->actingAs($cook)->post(route('kitchen.usage.store'), [
            'centre_id' => $this->kigMen->id,
            'meal_date' => today()->toDateString(),
            'meal_slot' => 'lunch',
            'note' => 'Afternoon cooking',
            'ingredients' => [
                ['inventory_item_id' => $rice->id, 'quantity' => 10],
            ],
        ])->assertRedirect();

        $this->assertEquals(50.0, (float) $rice->fresh()->current_stock);

        // 4. Verify Cook's 3 clean screens:
        // Store = List + Reconcile ONLY (no - Issue / + In buttons)
        $invRes = $this->actingAs($cook)->get(route('inventory.index'));
        $invRes->assertOk();
        $invRes->assertSee('Reconcile');
        $invRes->assertDontSee('onclick="openStockMoveDrawer(', false);

        // Requisitions = Clean Cook KPIs (no Active Cash in Hand / Rule 7.3)
        $reqRes = $this->actingAs($cook)->get(route('requisitions.index'));
        $reqRes->assertOk();
        $reqRes->assertSee('Confirmed &amp; In Store', false);
        $reqRes->assertDontSee('Active Cash in Hand');
        $reqRes->assertDontSee('Rule 7.3');

        // Meal Service = Record Kitchen Usage Pop-Up + Today's Usage Log
        $mealRes = $this->actingAs($cook)->get(route('kitchen.meals'));
        $mealRes->assertOk();
        $mealRes->assertSee('Record Kitchen Usage');
        $mealRes->assertSee('Used for Lunch');
    }
}
