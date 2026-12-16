<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\BehaviorIncident;
use App\Models\CashierShift;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientBelonging;
use App\Models\ClientBillItem;
use App\Models\ClientInvoice;
use App\Models\FacilityAsset;
use App\Models\Inquiry;
use App\Models\InventoryItem;
use App\Models\MaintenanceTicket;
use App\Models\OpdConsultation;
use App\Models\RoomBed;
use App\Models\StockTake;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShmsEndToEndImprovementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_inquiry_conversion_returning_client_intake_immediate_fee_and_admit_redirect(): void
    {
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $centre = Centre::where('code', 'KIG-ME')->firstOrFail();
        $existingClient = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();

        // 1. Log phone inquiry
        $this->actingAs($sup)->post(route('reception.inquiries.store'), [
            'centre_id' => $centre->id,
            'caller_name' => 'Mama Juma Inquiry',
            'caller_phone' => '+255712000999',
            'relationship' => 'Mother',
            'client_alias' => $existingClient->full_name,
            'substance_concern' => 'Alcohol',
            'notes' => 'Follow-up after relocation',
        ])->assertRedirect(route('reception.index', ['tab' => 'inquiries']));

        $inquiry = Inquiry::where('caller_phone', '+255712000999')->firstOrFail();
        $this->assertEquals('new', $inquiry->status);

        $clientCountBefore = Client::count();

        // 2. Submit returning client intake converting inquiry, paying OPD fee immediately, and proceeding to admission
        $response = $this->actingAs($sup)->post(route('reception.walk-in'), [
            'existing_client_id' => $existingClient->id,
            'inquiry_id' => $inquiry->id,
            'centre_id' => $centre->id,
            'substance_concern' => 'Alcohol',
            'consultation_fee_amount' => 50000,
            'collect_fee_now' => 1,
            'payment_method' => 'mpesa',
            'payment_reference' => 'MP-RET-998',
            'submit_action' => 'admit_now',
        ]);

        $response->assertRedirectContains('/admissions/create');
        $this->assertEquals($clientCountBefore, Client::count(), 'Returning client intake must not create duplicate client rows.');

        $inquiry->refresh();
        $this->assertEquals('consulted', $inquiry->status);

        $latestOpd = OpdConsultation::where('client_id', $existingClient->id)->latest('id')->firstOrFail();
        $this->assertEquals($inquiry->id, $latestOpd->inquiry_id);
        $this->assertEquals('paid', $latestOpd->billing_clearance_status);
    }

    public function test_client_master_file_edit_photo_belongings_and_printable_rpt02_rpt03_rpt11(): void
    {
        Storage::fake('public');

        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $client = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();
        $admission = $client->activeAdmission()->firstOrFail();

        // Update profile with photo upload
        $this->actingAs($sup)->put(route('clients.update', $client), [
            'full_name' => $client->full_name,
            'alias_name' => 'Simba',
            'gender' => $client->gender,
            'phone' => '+255713111222',
            'primary_substance' => 'Alcohol',
            'risk_triggers_summary' => 'Weekend stress & peer pressure',
            'photo' => UploadedFile::fake()->image('client-avatar.jpg'),
        ])->assertRedirect();

        $client->refresh();
        $this->assertEquals('Simba', $client->alias_name);
        $this->assertNotNull($client->photo_path);
        Storage::disk('public')->assertExists($client->photo_path);

        // Belonging custody status update
        $belonging = ClientBelonging::create([
            'admission_id' => $admission->id,
            'item_name' => 'Nokia Keypad Phone',
            'quantity' => 1,
            'condition_notes' => 'Intact',
            'custody_status' => 'held_in_safe',
        ]);

        $this->actingAs($sup)->post(route('belongings.status', $belonging), [
            'custody_status' => 'returned_at_discharge',
        ])->assertRedirect();

        $belonging->refresh();
        $this->assertEquals('returned_at_discharge', $belonging->custody_status);
        $this->assertEquals($sup->id, $belonging->returned_by);

        // Printable client documents RPT-02, RPT-03, RPT-11 + role guards
        $this->actingAs($sup)->get(route('reports.client.intake', $admission))->assertOk()->assertSee('RPT-02');
        $this->actingAs($sup)->get(route('reports.client.clearance', $admission))->assertOk()->assertSee('RPT-03');
        $this->actingAs($cook)->get(route('reports.client.intake', $admission))->assertForbidden();

        $this->actingAs($manager)->get(route('reports.client.statement', $client))->assertOk()->assertSee('RPT-11');
        $this->actingAs($cook)->get(route('reports.client.statement', $client))->assertForbidden();
    }

    public function test_nurse_can_record_opd_triage_vitals_and_supervisor_can_log_and_review_incident_with_photo(): void
    {
        Storage::fake('public');

        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $nurse = User::where('email', 'nurse.mwanza@shms.local')->firstOrFail();
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();

        $mwanzaClient = Client::where('client_code', 'SH-MWZ-2026-011')->firstOrFail();
        $opdVisit = OpdConsultation::create([
            'visit_no' => 'OPD-TEST-901',
            'client_id' => $mwanzaClient->id,
            'centre_id' => $mwanza->id,
            'visit_date' => today(),
            'attending_user_id' => $nurse->id,
            'created_by' => $nurse->id,
            'consultation_fee_amount' => 50000,
            'billing_clearance_status' => 'paid',
            'consultation_status' => 'in_consultation',
        ]);

        // Nurse logs OPD triage vitals without an admission_id
        $this->actingAs($nurse)->post(route('clinical.nurse.vitals.store'), [
            'opd_consultation_id' => $opdVisit->id,
            'bp_systolic' => 126,
            'bp_diastolic' => 82,
            'pulse' => 78,
            'temp_c' => 36.8,
            'weight_kg' => 69.5,
            'withdrawal_score' => 5,
            'nursing_note' => 'Stable triage vitals at reception.',
        ])->assertRedirect();

        $this->assertDatabaseHas('nursing_vitals', [
            'opd_consultation_id' => $opdVisit->id,
            'client_id' => $mwanzaClient->id,
            'bp_systolic' => 126,
        ]);

        // Supervisor logs incident with photo & reviews it
        $kigAdmission = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail()->activeAdmission()->firstOrFail();
        $this->actingAs($sup)->post(route('operations.incidents.store'), [
            'admission_id' => $kigAdmission->id,
            'category' => 'behavior',
            'severity' => 'low',
            'title' => 'Minor Room Argument Resolved',
            'description' => 'Counseling mediated quickly between two residents.',
            'action_taken' => 'Reconciled during evening reflection.',
            'photo' => UploadedFile::fake()->image('incident.jpg'),
        ])->assertRedirect();

        $incident = BehaviorIncident::where('title', 'Minor Room Argument Resolved')->firstOrFail();
        $this->assertNotNull($incident->photo_path);
        Storage::disk('public')->assertExists($incident->photo_path);

        $this->actingAs($sup)->post(route('operations.incidents.review', $incident))->assertRedirect();
        $incident->refresh();
        $this->assertEquals($sup->id, $incident->reviewed_by);
        $this->assertNotNull($incident->reviewed_at);
    }

    public function test_settings_beds_toggle_assets_ticket_resolve_multiline_req_and_stock_take_approval(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $kigCentre = Centre::where('code', 'KIG-ME')->firstOrFail();

        // Kitchen view renders localized title without literal translation key
        $this->actingAs($sup)->get(route('kitchen.meals'))->assertOk()->assertDontSee('shms.nav_meals');

        // Director creates bed using bed_label & toggles maintenance <-> available
        $this->actingAs($director)->post(route('settings.beds.store', $kigCentre), [
            'room_name' => 'Room Omega',
            'bed_label' => 'Bed OM-01',
        ])->assertRedirect();

        $bed = RoomBed::where('centre_id', $kigCentre->id)->where('bed_label', 'Bed OM-01')->firstOrFail();
        $this->assertEquals('available', $bed->status);

        $this->actingAs($director)->post(route('settings.beds.toggle', $bed))->assertRedirect();
        $this->assertEquals('maintenance', $bed->fresh()->status);

        $this->actingAs($director)->get(route('settings.index'))->assertOk();

        // Facility asset + ticket + resolveTicket restores condition to good
        $this->actingAs($sup)->post(route('maintenance.assets.store'), [
            'centre_id' => $kigCentre->id,
            'name' => 'Main Gate Interlock',
            'category' => 'gate_security',
            'condition_status' => 'needs_repair',
        ])->assertRedirect();

        $asset = FacilityAsset::where('name', 'Main Gate Interlock')->firstOrFail();

        $this->actingAs($sup)->post(route('maintenance.tickets.store'), [
            'centre_id' => $kigCentre->id,
            'asset_id' => $asset->id,
            'title' => 'Gate hinge loose',
            'description' => 'Needs welding reinforcement.',
            'urgency' => 'medium',
            'estimated_cost' => 45000,
        ])->assertRedirect();

        $ticket = MaintenanceTicket::where('title', 'Gate hinge loose')->firstOrFail();
        $this->actingAs($sup)->post(route('maintenance.tickets.resolve', $ticket))->assertRedirect();

        $this->assertEquals('verified_closed', $ticket->fresh()->status);
        $this->assertEquals('good', $asset->fresh()->condition_status);

        // Multi-line expense requisition (submitted by manager who has no seeded overdue advance lock)
        $this->actingAs($manager)->post(route('requisitions.store'), [
            'centre_id' => $kigCentre->id,
            'category' => 'maintenance',
            'maintenance_ticket_id' => $ticket->id,
            'title' => 'Welding & Hinges Kit',
            'justification' => 'Gate security reinforcement',
            'items' => [
                ['item_name' => 'Heavy Gate Hinges', 'quantity' => 2, 'unit_price' => 15000],
                ['item_name' => 'Welding Rods Pack', 'quantity' => 1, 'unit_price' => 20000],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('expense_requisitions', [
            'title' => 'Welding & Hinges Kit',
            'estimated_total' => 50000.00,
        ]);

        // Stock-take submission & HQ Manager approval
        $item = InventoryItem::where('centre_id', $kigCentre->id)->firstOrFail();
        $this->actingAs($sup)->post(route('inventory.stock-take.store', $item), [
            'physical_qty' => 27.5,
            'reason' => 'Physical monthly shelf count',
        ])->assertRedirect();

        $take = StockTake::where('inventory_item_id', $item->id)->latest('id')->firstOrFail();
        $this->assertEquals('submitted', $take->status);

        $this->actingAs($manager)->post(route('inventory.stock-take.approve', $take))->assertRedirect();
        $this->assertEquals('approved_hq', $take->fresh()->status);
        $this->assertEquals(27.5, (float) $item->fresh()->current_stock);
    }

    public function test_shift_verify_sequential_payment_allocation_admin_user_update_and_dcea_csv(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();
        $kigCentre = Centre::where('code', 'KIG-ME')->firstOrFail();

        // 1. Supervisor closes shift -> closed_pending_verify; Manager verifies -> verified
        $this->actingAs($sup)->post(route('billing.shift.open'), [
            'centre_id' => $kigCentre->id,
            'opening_cash' => 10000,
        ])->assertRedirect();

        $this->actingAs($sup)->post(route('billing.shift.close'), [
            'centre_id' => $kigCentre->id,
            'counted_cash' => 10000,
        ])->assertRedirect();

        $shift = CashierShift::where('cashier_user_id', $sup->id)->latest('id')->firstOrFail();
        $this->assertEquals('closed_pending_verify', $shift->status);

        $this->actingAs($manager)->post(route('billing.shift.verify', $shift))->assertRedirect();
        $this->assertEquals('verified', $shift->fresh()->status);

        // 2. Sequential payment allocation across multiple open invoices
        $client = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();
        $inv1 = ClientInvoice::create([
            'invoice_no' => 'INV-SEQ-001',
            'client_id' => $client->id,
            'centre_id' => $kigCentre->id,
            'payer_type' => 'family',
            'payer_name' => 'Guardian Seq',
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'due_date' => now()->addDays(7),
            'subtotal' => 100000,
            'net_total' => 100000,
            'amount_paid' => 0,
            'status' => 'issued',
        ]);
        ClientBillItem::create([
            'invoice_id' => $inv1->id,
            'client_id' => $client->id,
            'centre_id' => $kigCentre->id,
            'source_type' => 'manual',
            'description' => 'Month 1 Program Fee',
            'quantity' => 1,
            'unit_price' => 100000,
            'line_total' => 100000,
            'posted_by' => $manager->id,
        ]);
        $inv2 = ClientInvoice::create([
            'invoice_no' => 'INV-SEQ-002',
            'client_id' => $client->id,
            'centre_id' => $kigCentre->id,
            'payer_type' => 'family',
            'payer_name' => 'Guardian Seq',
            'period_start' => now()->startOfMonth(),
            'period_end' => now()->endOfMonth(),
            'due_date' => now()->addDays(14),
            'subtotal' => 50000,
            'net_total' => 50000,
            'amount_paid' => 0,
            'status' => 'issued',
        ]);
        ClientBillItem::create([
            'invoice_id' => $inv2->id,
            'client_id' => $client->id,
            'centre_id' => $kigCentre->id,
            'source_type' => 'manual',
            'description' => 'Medical Screening Fee',
            'quantity' => 1,
            'unit_price' => 50000,
            'line_total' => 50000,
            'posted_by' => $manager->id,
        ]);

        // Settle any older seeded invoices for this client first so our test targets inv1 + inv2 deterministically
        ClientInvoice::where('client_id', $client->id)
            ->whereNotIn('id', [$inv1->id, $inv2->id])
            ->update(['status' => 'paid']);

        $this->actingAs($manager)->post(route('billing.payments.store', $client), [
            'centre_id' => $kigCentre->id,
            'amount' => 130000,
            'payment_method' => 'bank',
            'payer_name' => 'Guardian Seq',
            'reference_no' => 'CRDB-SEQ-130K',
        ])->assertRedirect();

        $this->assertEquals('paid', $inv1->fresh()->status);
        $this->assertEquals(100000.0, (float) $inv1->fresh()->amount_paid);
        $this->assertEquals('partial', $inv2->fresh()->status);
        $this->assertEquals(30000.0, (float) $inv2->fresh()->amount_paid);

        // 3. Top Director edits staff profile & filters audit log
        $this->actingAs($director)->put(route('admin.users.update', $cook), [
            'name' => 'Kigamboni Head Chef',
            'phone' => '+255719000111',
            'role_key' => $cook->roleEnum()->value,
            'preferred_lang' => 'sw',
        ])->assertRedirect();
        $this->assertEquals('Kigamboni Head Chef', $cook->fresh()->name);

        $this->actingAs($director)->get(route('admin.audit', ['action' => 'billing']))->assertOk();

        // 4. CSV RBAC guard & RPT-20 DCEA export
        $this->actingAs($cook)->get(route('reports.csv', 'RPT-12'))->assertForbidden();
        $this->actingAs($cook)->get(route('reports.csv', 'RPT-20'))->assertForbidden();

        $csvRes = $this->actingAs($manager)->get(route('reports.csv', 'RPT-20'));
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('GENDER', $csvContent);
        $this->assertStringContainsString('SUBSTANCE', $csvContent);
    }
}
