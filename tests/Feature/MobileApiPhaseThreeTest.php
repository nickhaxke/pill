<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\ClientInvoice;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileApiPhaseThreeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_clinical_option_a_guard_vitals_consultation_and_aftercare(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $admission = Admission::where('admission_status', 'active')->firstOrFail();

        // Option A: Top Director CANNOT access Clinical chart overview
        $dirToken = $director->createToken('dir-p3')->plainTextToken;
        $this->withToken($dirToken)
            ->getJson('/api/v1/clinical/overview')
            ->assertForbidden();

        app('auth')->forgetGuards();

        // Doctor accesses Clinical overview, records abnormal vitals, consultation & aftercare
        $docToken = $doctor->createToken('doc-p3')->plainTextToken;
        $this->withToken($docToken)
            ->getJson('/api/v1/clinical/overview')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['kpis', 'residents', 'vitals', 'mar_prescriptions', 'consultations', 'aftercare']);

        $this->withToken($docToken)
            ->postJson('/api/v1/clinical/vitals', [
                'admission_id' => $admission->id,
                'bp_systolic' => 172,
                'bp_diastolic' => 104,
                'pulse' => 110,
                'temp_c' => 38.4,
                'nursing_note' => 'Elevated BP & fever during evening rounds.',
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('is_abnormal', true);

        $this->withToken($docToken)
            ->postJson('/api/v1/clinical/consultations', [
                'admission_id' => $admission->id,
                'chief_complaint' => 'Headache and insomnia',
                'diagnosis' => 'Acute withdrawal hypertension',
                'treatment_plan' => 'Monitor BP q4h and continue detox protocol.',
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true);

        $this->withToken($docToken)
            ->postJson('/api/v1/clinical/aftercare', [
                'client_id' => $admission->client_id,
                'milestone_stage' => 'month_1',
                'contact_channel' => 'phone',
                'sobriety_status' => 'sober',
                'risk_level' => 'low',
                'notes' => 'Doing well with family support.',
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true);
    }

    public function test_cashier_billing_inventory_and_maintenance_endpoints(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $token = $director->createToken('dir-ops-p3')->plainTextToken;

        // 1. Cashier overview & payment collection
        $this->withToken($token)
            ->getJson('/api/v1/cashier/overview')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['kpis', 'invoices', 'recent_payments']);

        $invoice = ClientInvoice::whereNotIn('status', ['voided', 'waived'])->firstOrFail();
        $this->withToken($token)
            ->postJson('/api/v1/cashier/payments', [
                'invoice_id' => $invoice->id,
                'amount' => 50000,
                'payment_method' => 'mpesa',
                'payer_name' => 'Guardian M-Pesa',
                'reference_no' => 'MPESA12345',
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['id', 'receipt_no', 'receipt_url']);

        // 2. Inventory overview & stock movement
        $this->withToken($token)
            ->getJson('/api/v1/inventory/overview')
            ->assertOk()
            ->assertJsonPath('ok', true);

        $item = InventoryItem::where('is_active', true)->first();
        if ($item) {
            $oldStock = (float) $item->current_stock;
            $movResp = $this->withToken($token)
                ->postJson('/api/v1/inventory/movements', [
                    'inventory_item_id' => $item->id,
                    'movement_type' => 'stock_in',
                    'quantity' => 5,
                    'note' => 'Mobile restock delivery',
                ])
                ->assertCreated();
            $this->assertEquals($oldStock + 5, (float) $movResp->json('new_stock'));
        }

        // 3. Maintenance ticket create, resolve & requisition submit
        $this->withToken($token)
            ->getJson('/api/v1/maintenance/overview')
            ->assertOk()
            ->assertJsonPath('ok', true);

        $ticketResp = $this->withToken($token)
            ->postJson('/api/v1/maintenance/tickets', [
                'title' => 'Water pump leaking in dorm wing',
                'description' => 'Pipe joint dripping near main tank.',
                'urgency' => 'high',
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true);

        $ticketId = (int) $ticketResp->json('id');
        $this->withToken($token)
            ->postJson("/api/v1/maintenance/tickets/{$ticketId}/resolve")
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->withToken($token)
            ->postJson('/api/v1/requisitions', [
                'category' => 'maintenance',
                'title' => 'Replacement PVC Pipe & Sealant',
                'justification' => 'Needed urgently to stop water pump leak.',
                'estimated_total' => 45000,
            ])
            ->assertCreated()
            ->assertJsonPath('ok', true);
    }
}
