<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientBillItem;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\Role;
use App\Models\ServiceTariff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierInvoicesReceiptsAndDebtorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_official_a4_invoice_renders_for_authorized_cashier_and_blocks_unauthorized_and_cross_centre(): void
    {
        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();

        $invoice = ClientInvoice::where('centre_id', $kigMen->id)->with('items')->firstOrFail();
        if ($invoice->items->isEmpty()) {
            ClientBillItem::create([
                'invoice_id' => $invoice->id,
                'client_id' => $invoice->client_id,
                'centre_id' => $invoice->centre_id,
                'source_type' => 'consultation',
                'description' => 'Doctor Consultation & Medical Assessment',
                'quantity' => 1,
                'unit_price' => 30000,
                'line_total' => 30000,
                'posted_by' => $accountant->id,
            ]);
        }

        // Authorized Accountant/Cashier can view official A4 invoice
        $this->actingAs($accountant)
            ->get(route('cashier.invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Official Institutional Invoice')
            ->assertSee($invoice->invoice_no)
            ->assertSee($invoice->client->full_name)
            ->assertSee('Print / Save PDF (A4)');

        // Doctor (no finance.billing) is strictly blocked
        $this->actingAs($doctor)
            ->get(route('cashier.invoices.show', $invoice))
            ->assertForbidden();

        // Cross-centre Cashier scoped strictly to Mwanza cannot view Kigamboni invoice
        $cashierRole = Role::where('slug', 'cashier')->firstOrFail();
        $mwanzaCashier = User::factory()->create([
            'role_key' => UserRole::Cook->value,
            'scope_mode' => 'single',
            'is_active' => true,
        ]);
        $mwanzaCashier->centres()->sync([$mwanza->id => ['is_primary' => true]]);
        $mwanzaCashier->roles()->sync([$cashierRole->id => ['centre_id' => $mwanza->id, 'is_primary' => true]]);

        $this->actingAs($mwanzaCashier)
            ->get(route('cashier.invoices.show', $invoice))
            ->assertForbidden();
    }

    public function test_receipt_view_supports_thermal_80mm_58mm_and_a5_with_reprint_tracking(): void
    {
        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();
        $payment = ClientPayment::with(['invoice', 'client'])->firstOrFail();

        $this->actingAs($accountant)
            ->get(route('cashier.receipts.show', $payment))
            ->assertOk()
            ->assertSee($payment->receipt_no)
            ->assertSee('Thermal 80mm')
            ->assertSee('Thermal 58mm')
            ->assertSee('Official A5')
            ->assertSee('OFFICIAL RECEIPT')
            ->assertSee('AMOUNT PAID');

        // Trigger reprint audit and verify DUPLICATE COPY stamp
        $this->actingAs($accountant)
            ->post(route('cashier.receipts.reprint', $payment))
            ->assertRedirect(route('cashier.receipts.show', ['payment' => $payment, 'reprint' => 1]));

        $payment->refresh();
        $this->assertGreaterThanOrEqual(1, (int) $payment->reprint_count);

        $this->actingAs($accountant)
            ->get(route('cashier.receipts.show', $payment))
            ->assertOk()
            ->assertSee('DUPLICATE COPY');
    }

    public function test_cashier_dashboard_supports_search_and_debtor_aging_filters(): void
    {
        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $client = Client::whereHas('activeAdmission', fn ($q) => $q->where('centre_id', $kigMen->id))->firstOrFail();

        // Create a 45-day overdue invoice so overdue_30 filter has deterministic data
        ClientInvoice::create([
            'invoice_no' => 'INV-AGE-TEST-001',
            'client_id' => $client->id,
            'centre_id' => $kigMen->id,
            'payer_type' => 'family',
            'billing_period' => 'Overdue Aging Test',
            'subtotal' => 250000,
            'discount_total' => 0,
            'net_total' => 250000,
            'amount_paid' => 0,
            'status' => 'overdue',
            'due_date' => now()->subDays(45)->toDateString(),
            'issued_by' => $accountant->id,
        ]);

        // Default view
        $this->actingAs($accountant)
            ->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee('Total Unpaid (Madeni)')
            ->assertSee('Overdue (31');

        // Filter overdue_30 shows our 45-day debtor
        $this->actingAs($accountant)
            ->get(route('cashier.dashboard', ['filter' => 'overdue_30']))
            ->assertOk()
            ->assertSee($client->full_name);

        // Search by client name filters cleanly
        $this->actingAs($accountant)
            ->get(route('cashier.dashboard', ['q' => $client->full_name]))
            ->assertOk()
            ->assertSee($client->full_name);

        // Clean check for other filter modes
        foreach (['not_invoiced', 'current', 'overdue_60', 'payment_plan'] as $mode) {
            $this->actingAs($accountant)
                ->get(route('cashier.dashboard', ['filter' => $mode]))
                ->assertOk();
        }
    }

    public function test_cashier_can_add_doctor_consultation_charge_to_client_invoice(): void
    {
        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $client = Client::whereHas('activeAdmission', fn ($q) => $q->where('centre_id', $kigMen->id))->firstOrFail();
        $consultTariff = ServiceTariff::where('code', 'TRF-CON01')->firstOrFail();

        $this->assertStringNotContainsString('(OPD)', $consultTariff->name);

        $invoice = ClientInvoice::create([
            'invoice_no' => 'INV-CON-TEST-001',
            'client_id' => $client->id,
            'centre_id' => $kigMen->id,
            'payer_type' => 'family',
            'billing_period' => 'Consultation Charge Test',
            'subtotal' => 0,
            'discount_total' => 0,
            'net_total' => 0,
            'amount_paid' => 0,
            'status' => 'issued',
            'due_date' => now()->addDays(7)->toDateString(),
            'issued_by' => $accountant->id,
        ]);

        // Payment collection screen shows active consultation tariff cleanly
        $this->actingAs($accountant)
            ->get(route('cashier.payments.create', ['client_id' => $client->id]))
            ->assertOk()
            ->assertSee('Add Service / Consultation')
            ->assertSee($consultTariff->name);

        // Post consultation charge directly onto invoice
        $this->actingAs($accountant)
            ->post(route('cashier.charges.store', $client), [
                'tariff_id' => $consultTariff->id,
                'invoice_id' => $invoice->id,
                'description' => $consultTariff->name,
                'quantity' => 1,
                'unit_price' => 30000,
            ])
            ->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(30000.0, (float) $invoice->net_total);
        $this->assertDatabaseHas('client_bill_items', [
            'invoice_id' => $invoice->id,
            'tariff_id' => $consultTariff->id,
            'description' => $consultTariff->name,
            'line_total' => 30000,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'cashier.charge_posted',
            'user_id' => $accountant->id,
        ]);
    }

    public function test_tariff_price_and_centre_override_editing_enforces_finance_approve_segregation(): void
    {
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();
        $kigVip = Centre::where('code', 'KIG-VIP')->firstOrFail();
        $consultTariff = ServiceTariff::where('code', 'TRF-CON01')->firstOrFail();

        // Accountant / Cashier (no finance.approve) is strictly blocked from editing prices
        $this->actingAs($accountant)
            ->put(route('billing.tariffs.update', $consultTariff), [
                'name' => 'Unauthorized Tamper',
                'category' => 'consultation',
                'tier_scope' => 'all',
                'default_price' => 1000,
                'is_active' => 1,
            ])
            ->assertForbidden();

        // Manager (has finance.approve) can update base price + VIP centre override cleanly
        $this->actingAs($manager)
            ->put(route('billing.tariffs.update', $consultTariff), [
                'name' => 'Doctor Consultation & Medical Assessment',
                'category' => 'consultation',
                'tier_scope' => 'all',
                'default_price' => 35000,
                'is_active' => 1,
                'centre_overrides' => [
                    $kigVip->id => 60000,
                ],
            ])
            ->assertRedirect();

        $consultTariff->refresh();
        $this->assertEquals(35000.0, (float) $consultTariff->default_price);
        $this->assertEquals(60000.0, $consultTariff->priceForCentre($kigVip->id));
        $this->assertDatabaseHas('centre_tariffs', [
            'service_tariff_id' => $consultTariff->id,
            'centre_id' => $kigVip->id,
            'price' => 60000,
        ]);
        $this->assertTrue(
            AuditLog::where('action', 'billing.tariff_updated')
                ->where('user_id', $manager->id)
                ->exists()
        );
    }

    public function test_service_tariffs_live_in_settings_center_grid_and_duplicate_billing_desk_removed_from_sidebar(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();

        // Settings Center grid includes dedicated Service Tariffs & Pricing card
        $this->actingAs($director)
            ->get(route('settings.center'))
            ->assertOk()
            ->assertSee('Service Tariffs &amp; Pricing', false)
            ->assertSee(route('settings.center.show', 'tariffs'), false);

        // Settings Center Tariffs page renders master price list & Edit Price for approvers
        $this->actingAs($director)
            ->get(route('settings.center.show', 'tariffs'))
            ->assertOk()
            ->assertSee('Master Service Tariffs')
            ->assertSee('TRF-CON01')
            ->assertSee('Doctor Consultation &amp; Medical Assessment', false)
            ->assertSee('Edit Price');

        // Accountant sidebar under Finance & Cashier shows Cashier Desk, Receipts & Shifts — NO duplicate Billing Desk or Tariffs
        $this->actingAs($accountant)
            ->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee(route('cashier.dashboard'), false)
            ->assertSee(route('cashier.receipts.index'), false)
            ->assertSee(route('cashier.shifts.index'), false)
            ->assertDontSee('href="'.route('billing.index').'"', false)
            ->assertDontSee('href="'.route('billing.tariffs').'"', false);
    }

    public function test_recording_payment_stays_on_page_and_shows_confirmed_receipt_popup_with_receiver_details(): void
    {
        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $client = Client::whereHas('activeAdmission', fn ($q) => $q->where('centre_id', $kigMen->id))->firstOrFail();

        // Open cashier shift
        $this->actingAs($accountant)->post(route('cashier.shifts.open'), [
            'centre_id' => $kigMen->id,
            'opening_cash' => 50000,
        ])->assertRedirect();

        $invoice = ClientInvoice::create([
            'invoice_no' => 'INV-POPUP-001',
            'client_id' => $client->id,
            'centre_id' => $kigMen->id,
            'payer_type' => 'family',
            'billing_period' => 'Popup Receipt Test',
            'subtotal' => 120000,
            'discount_total' => 0,
            'net_total' => 120000,
            'amount_paid' => 0,
            'status' => 'issued',
            'due_date' => now()->addDays(7)->toDateString(),
            'issued_by' => $accountant->id,
        ]);

        // Pay directly from /cashier -> stays right on /cashier with confirmed_payment_id!
        $payResponse = $this->actingAs($accountant)
            ->from(route('cashier.dashboard'))
            ->post(route('cashier.payments.store'), [
                'invoice_id' => $invoice->id,
                'amount' => 120000,
                'payment_method' => 'cash',
                'payer_name' => 'Mama Test',
            ]);

        $payResponse->assertRedirect(route('cashier.dashboard'));
        $payResponse->assertSessionHas('confirmed_payment_id');

        $payment = ClientPayment::where('invoice_id', $invoice->id)->latest('id')->firstOrFail();

        // Following redirect on /cashier displays the Payment Confirmed popup with receiver accountability & print/download buttons
        $this->actingAs($accountant)
            ->withSession(['confirmed_payment_id' => $payment->id])
            ->get(route('cashier.dashboard'))
            ->assertOk()
            ->assertSee('Payment Confirmed')
            ->assertSee($accountant->name)
            ->assertSee($payment->receipt_no)
            ->assertSee('PAID IN FULL')
            ->assertSee('Print Receipt')
            ->assertSee('shmsDirectPrintReceipt')
            ->assertSee('shmsDirectPrintInvoice')
            ->assertSee('Print / Save PDF Invoice (A4)');
    }
}
