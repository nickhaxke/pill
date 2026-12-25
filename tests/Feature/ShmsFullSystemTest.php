<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\BillAdjustment;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientGuardian;
use App\Models\ExpenseRequisition;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\MaintenanceTicket;
use App\Models\OpdConsultation;
use App\Models\Prescription;
use App\Models\RoomBed;
use App\Models\ServiceTariff;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShmsFullSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_doctor_rx_feeds_nurse_mar_queue_and_nurse_records_vitals(): void
    {
        Storage::fake('public');

        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $nurse = User::where('email', 'nurse.mwanza@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $nurse->centres()->syncWithoutDetaching([$kigMen->id]);

        $juma = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();
        $adm = $juma->activeAdmission;
        $labTariff = ServiceTariff::where('code', 'TRF-LAB01')->firstOrFail();

        $balanceBefore = $juma->outstandingBalance();

        // Doctor posts Consultation, Lab Record (with tariff billing charge), and Night e-Prescription
        $this->actingAs($doctor)->post(route('clinical.doctor.consultations.store'), [
            'admission_id' => $adm->id,
            'chief_complaint' => 'Evening headache and mild cravings.',
            'clinical_findings' => 'BP stable, coherent.',
            'diagnosis' => 'Mild PAWS headache',
            'treatment_plan' => 'Hydration and Paracetamol night dose.',
            'parent_safe_note' => 'Doing well physically and sleeping better.',
        ])->assertRedirect();

        $this->actingAs($doctor)->post(route('clinical.doctor.labs.store'), [
            'admission_id' => $adm->id,
            'test_type' => 'urinalysis_tox',
            'facility_name' => 'Vijibweni Hospital Lab',
            'tested_at' => now()->toDateString(),
            'result_summary' => 'All panel substances NEGATIVE.',
            'attachment' => UploadedFile::fake()->create('tox_report.pdf', 120),
            'post_charge_tariff_id' => $labTariff->id,
        ])->assertRedirect();

        // Lab tariff should have auto-posted onto Client Folio!
        $this->assertGreaterThan($balanceBefore, $juma->fresh()->outstandingBalance());

        $this->actingAs($doctor)->post(route('clinical.doctor.prescriptions.store'), [
            'admission_id' => $adm->id,
            'drug_name' => 'Melatonin Recovery',
            'dosage' => '5mg',
            'route' => 'Oral',
            'freq_night' => 1,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'instructions' => 'Before sleep at 21:00',
        ])->assertRedirect();

        $rx = Prescription::where('drug_name', 'Melatonin Recovery')->firstOrFail();

        // Nurse opens Night MAR queue for KIG-ME -> immediately sees Doctor's Rx!
        $this->actingAs($nurse)
            ->get(route('clinical.nurse', ['centre_id' => $kigMen->id, 'slot' => 'night']))
            ->assertOk()
            ->assertSee('Melatonin Recovery');

        // Nurse administers 1-Tap MAR & logs Vitals
        $this->actingAs($nurse)->post(route('clinical.nurse.mar.store'), [
            'prescription_id' => $rx->id,
            'scheduled_date' => now()->toDateString(),
            'slot' => 'night',
            'status' => 'given',
            'note' => 'Taken cleanly with water.',
        ])->assertRedirect();

        $this->actingAs($nurse)->post(route('clinical.nurse.vitals.store'), [
            'admission_id' => $adm->id,
            'bp_systolic' => 120,
            'bp_diastolic' => 78,
            'pulse' => 74,
            'temp_c' => 36.6,
            'weight_kg' => 69.0,
            'withdrawal_score' => 0,
            'nursing_note' => 'Quiet and resting comfortably.',
        ])->assertRedirect();

        $this->assertDatabaseHas('medication_administrations', [
            'prescription_id' => $rx->id,
            'slot' => 'night',
            'status' => 'given',
        ]);
    }

    public function test_psychologist_confidentiality_shield_and_parent_report_whitelist(): void
    {
        $psych = User::where('email', 'psych@shms.local')->firstOrFail();
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $director = User::where('email', 'director@shms.local')->firstOrFail();

        $juma = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();
        $adm = $juma->activeAdmission;
        $secretPhrase = 'TOP_SECRET_CHILDHOOD_TRAUMA_DETAIL';

        // Psychologist logs therapy session with secret confidential note + safe guardian summary
        $this->actingAs($psych)->post(route('clinical.psychologist.store'), [
            'admission_id' => $adm->id,
            'session_date' => now()->toDateString(),
            'mode' => 'individual',
            'mood_state' => 'Open & Calm',
            'relapse_risk' => 'low',
            'progress_score' => 5,
            'triggers_noted' => 'Weekend stress',
            'confidential_clinical_notes' => $secretPhrase,
            'parent_safe_summary' => 'Demonstrating strong accountability and positive weekly goals.',
            'next_goal' => 'Maintain morning reflections.',
        ])->assertRedirect();

        // Head Supervisor CANNOT open psychologist workspace, CANNOT see secret note in EMR 360 or Parent Report!
        $this->actingAs($sup)->get(route('clinical.psychologist'))->assertForbidden();
        $this->actingAs($sup)->get(route('clients.show', $juma))->assertOk()->assertDontSee($secretPhrase);
        $this->actingAs($sup)->get(route('reports.parent', $juma))
            ->assertOk()
            ->assertSee('Demonstrating strong accountability')
            ->assertDontSee($secretPhrase);

        // Top Director (Option A) CANNOT open psychologist workspace or see confidential notes without clinical role;
        // Psychologist CAN see confidential notes in Psychologist workspace
        $this->actingAs($director)->get(route('clinical.psychologist', ['client_id' => $juma->id]))
            ->assertForbidden();
        $this->actingAs($psych)->get(route('clinical.psychologist', ['client_id' => $juma->id]))
            ->assertOk()
            ->assertSee($secretPhrase);

        // Rule 4.1 Recipient Whitelist: Non-authorized guardian MUST be blocked (403)
        $unauthorizedGuardian = ClientGuardian::create([
            'client_id' => $juma->id,
            'full_name' => 'Unauthorized Uncle',
            'relationship' => 'Uncle',
            'phone' => '+255700000999',
            'is_primary_payer' => false,
            'can_receive_reports' => false,
        ]);

        $this->actingAs($sup)->post(route('reports.parent.dispatch', $juma), [
            'guardian_id' => $unauthorizedGuardian->id,
            'channel' => 'whatsapp_share',
            'include_fees' => 1,
        ])->assertForbidden();

        // Authorized guardian dispatch succeeds & logs dispatch history
        $authorizedGuardian = $juma->guardians()->where('can_receive_reports', true)->firstOrFail();
        $this->actingAs($sup)->post(route('reports.parent.dispatch', $juma), [
            'guardian_id' => $authorizedGuardian->id,
            'channel' => 'whatsapp_share',
            'include_fees' => 1,
        ])->assertRedirect()->assertSessionHas('whatsapp_url');

        $this->assertDatabaseHas('report_dispatch_logs', [
            'client_id' => $juma->id,
            'guardian_id' => $authorizedGuardian->id,
            'channel' => 'whatsapp_share',
        ]);
    }

    public function test_billing_no_silent_edits_and_rule_5_4_discharge_financial_clearance_gate(): void
    {
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $juma = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();
        $adm = $juma->activeAdmission;
        $pendingAdj = BillAdjustment::where('client_id', $juma->id)->where('status', 'pending')->firstOrFail();

        // Supervisor CANNOT silently approve a waiver/discount (403)
        $this->actingAs($sup)->post(route('billing.adjustments.decide', $pendingAdj), [
            'decision' => 'approved',
        ])->assertForbidden();

        // Manager approves pending adjustment cleanly
        $this->actingAs($manager)->post(route('billing.adjustments.decide', $pendingAdj), [
            'decision' => 'approved',
        ])->assertRedirect();
        $this->assertEquals('approved', $pendingAdj->fresh()->status);

        // Rule 5.4: Juma still has unpaid balance (770k - 420k - 150k = 200k), so discharge MUST be blocked!
        // Approved Authority Matrix: Assistant Supervisor lacks admissions.approve (403); Head Supervisor is blocked by Rule 5.4 unpaid balance
        $this->assertGreaterThan(0, $juma->fresh()->outstandingBalance());
        $asstSup = User::where('role_key', 'assistant_supervisor')->firstOrFail();
        $this->actingAs($asstSup)->post(route('admissions.discharge', $adm), [
            'discharge_type' => 'graduated',
            'discharge_notes' => 'Assistant supervisor lacks admissions.approve.',
        ])->assertForbidden();
        $this->actingAs($sup)->post(route('admissions.discharge', $adm), [
            'discharge_type' => 'graduated',
            'discharge_notes' => 'Attempting discharge while owing balance.',
        ])->assertSessionHasErrors('discharge');

        $this->actingAs($manager)->post(route('admissions.discharge', $adm), [
            'discharge_type' => 'graduated',
            'discharge_notes' => 'Attempting discharge while owing balance.',
        ])->assertSessionHasErrors('discharge');
        $this->assertEquals('active', $adm->fresh()->admission_status);

        // Supervisor tries recording payment & issuing receipt, leaving 0 or using HQ Credit Clearance
        $this->actingAs($sup)->post(route('billing.payments.store', $juma), [
            'amount' => 50000,
            'payment_method' => 'cash',
            'payer_name' => 'Mama Juma',
        ])->assertRedirect();

        $latestPayment = $juma->payments()->latest('id')->firstOrFail();
        $this->actingAs($sup)->get(route('billing.receipt', $latestPayment))
            ->assertOk()
            ->assertSee($latestPayment->receipt_no);

        // Manager grants HQ Promissory Credit Clearance -> now discharge SUCCEEDS & releases bed!
        $this->actingAs($manager)->post(route('billing.credit-clearance', $adm), [
            'credit_due_date' => now()->addDays(14)->toDateString(),
        ])->assertRedirect();

        $this->actingAs($manager)->post(route('admissions.discharge', $adm), [
            'discharge_type' => 'graduated',
            'discharge_notes' => 'Graduated cleanly with HQ credit clearance.',
        ])->assertRedirect();

        $this->assertEquals('discharged', $adm->fresh()->admission_status);
    }

    public function test_inventory_expiry_lock_maintenance_and_marejesho_72h_overdue_lock(): void
    {
        Storage::fake('public');

        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();

        // Cook logs lunch meal successfully
        $this->actingAs($cook)->post(route('kitchen.meals.store'), [
            'centre_id' => $kigMen->id,
            'meal_date' => today()->toDateString(),
            'meal_slot' => 'lunch',
            'menu_description' => 'Ugali, Maharage & Mchicha',
            'portions_served' => 3,
        ])->assertRedirect();
        $this->assertDatabaseHas('daily_meal_logs', ['centre_id' => $kigMen->id, 'meal_slot' => 'lunch']);

        // Rule 6.1: Expired batch lock prevents clinical dispensing if only expired batch exists
        $expiredItem = InventoryItem::create([
            'sku' => 'MED-EXP-99',
            'centre_id' => $kigMen->id,
            'store_category' => 'pharmacy_medical',
            'item_name' => 'Expired Syrup Test',
            'unit' => 'bottles',
            'current_stock' => 5,
            'reorder_level' => 2,
            'unit_avg_cost' => 5000,
            'tracks_expiry' => true,
        ]);
        InventoryBatch::create([
            'inventory_item_id' => $expiredItem->id,
            'centre_id' => $kigMen->id,
            'batch_no' => 'EXP-OLD-01',
            'expiry_date' => now()->subDays(10)->toDateString(),
            'qty_remaining' => 5,
            'unit_cost' => 5000,
        ]);

        $this->actingAs($sup)->post(route('inventory.movements.store', $expiredItem), [
            'movement_type' => 'clinical_issue_out',
            'quantity' => 2,
            'note' => 'Trying expired stock',
        ])->assertSessionHasErrors('quantity');
        $this->assertEquals(5.0, (float) $expiredItem->fresh()->current_stock);

        // Maintenance Ticket with before-photo & auto-estimated requisition works
        $this->actingAs($sup)->post(route('maintenance.tickets.store'), [
            'centre_id' => $kigMen->id,
            'title' => 'Dormitory Sink Pipe Leak',
            'description' => 'PVC elbow leaking in bathroom.',
            'urgency' => 'medium',
            'before_photo' => UploadedFile::fake()->create('sink_leak.jpg', 75),
        ])->assertRedirect();
        $this->assertDatabaseHas('maintenance_tickets', ['title' => 'Dormitory Sink Pipe Leak']);

        // Rule 7.3: sup.kigmen has seeded overdue advance REQ-2026-104 (>72h), so new requisition is blocked!
        $this->actingAs($sup)->post(route('requisitions.store'), [
            'centre_id' => $kigMen->id,
            'category' => 'utilities',
            'title' => 'LUKU Tokens',
            'justification' => 'Blocked while overdue Marejesho exists',
            'item_name' => 'Electricity',
            'quantity' => 1,
            'unit_price' => 50000,
        ])->assertSessionHasErrors('requisition');

        // Submit Marejesho + Verify on REQ-2026-104 -> unlocks sup.kigmen to submit new requisitions!
        $overdueReq = ExpenseRequisition::where('req_no', 'REQ-2026-104')->firstOrFail();
        $this->actingAs($sup)->post(route('requisitions.retire', $overdueReq), [
            'actual_spent' => 180000,
            'receipt_photo' => UploadedFile::fake()->create('welding_receipt.jpg', 80),
            'after_work_photo' => UploadedFile::fake()->create('gate_fixed.jpg', 90),
            'notes' => 'Welding finished; returning 5,000 TZS change.',
        ])->assertRedirect();

        $this->assertEquals('retired_pending_verify', $overdueReq->fresh()->status);

        $this->actingAs($manager)->post(route('requisitions.verify', $overdueReq))->assertRedirect();
        $this->assertEquals('closed', $overdueReq->fresh()->status);

        // Now sup.kigmen can submit a fresh requisition cleanly!
        $this->actingAs($sup)->post(route('requisitions.store'), [
            'centre_id' => $kigMen->id,
            'category' => 'utilities',
            'title' => 'LUKU Tokens Unlocked',
            'justification' => 'All Marejesho retired.',
            'item_name' => 'Electricity Units',
            'quantity' => 1,
            'unit_price' => 50000,
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_all_20_reports_access_control_csv_and_full_route_smoke_render(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $psych = User::where('email', 'psych@shms.local')->firstOrFail();

        // Cook cannot open Billing, DCEA Executive, or Clinical reports
        $this->actingAs($cook)->get(route('reports.show', 'RPT-12'))->assertForbidden();
        $this->actingAs($cook)->get(route('reports.show', 'RPT-20'))->assertForbidden();
        $this->actingAs($cook)->get(route('reports.show', 'RPT-08'))->assertForbidden();
        $this->actingAs($cook)->get(route('reports.show', 'RPT-16'))->assertOk();

        // Top Director Option A: non-clinical executive blocked from clinical workspaces & RPT-08/09/10
        foreach ([
            route('clinical.doctor'),
            route('clinical.nurse'),
            route('clinical.psychologist'),
            route('reports.show', 'RPT-08'),
            route('reports.show', 'RPT-09'),
            route('reports.show', 'RPT-10'),
        ] as $clinicalUrl) {
            $this->actingAs($director)->get($clinicalUrl)->assertForbidden();
        }

        // Director accesses all authorized non-clinical workspaces & reports cleanly without 500 errors
        foreach ([
            route('billing.index'),
            route('billing.tariffs'),
            route('kitchen.meals'),
            route('inventory.index'),
            route('maintenance.index'),
            route('requisitions.index'),
            route('reports.hub'),
            route('settings.index'),
        ] as $url) {
            $this->actingAs($director)->get($url)->assertOk();
        }

        foreach (['RPT-02', 'RPT-03', 'RPT-04', 'RPT-05', 'RPT-06', 'RPT-07', 'RPT-11', 'RPT-12', 'RPT-13', 'RPT-14', 'RPT-15', 'RPT-16', 'RPT-17', 'RPT-18', 'RPT-19', 'RPT-20'] as $code) {
            $this->actingAs($director)->get(route('reports.show', $code))->assertOk();
        }
        foreach (['RPT-08', 'RPT-09', 'RPT-10'] as $clinCode) {
            $this->actingAs($doctor)->get(route('reports.show', $clinCode))->assertOk();
        }

        // CSV Export works
        $this->actingAs($director)->get(route('reports.csv', 'RPT-16'))->assertOk();
        $this->actingAs($doctor)->get(route('clinical.doctor'))->assertOk();
        $this->actingAs($psych)->get(route('clinical.psychologist'))->assertOk();
    }

    public function test_settings_rehab_mapokezi_payment_gate_push_to_doctor_and_auto_admission_bill(): void
    {
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $availableBed = RoomBed::where('centre_id', $kigMen->id)->where('status', 'available')->firstOrFail();

        // 1. Governance Settings access control & dynamic lookup creation
        $this->actingAs($sup)->get(route('settings.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('settings.index'))->assertOk();

        $this->actingAs($manager)->post(route('settings.lookups.store'), [
            'group_key' => 'tribe',
            'label_en' => 'Kurya',
            'label_sw' => 'Mkurya',
        ])->assertRedirect();

        $this->actingAs($manager)->post(route('settings.lookups.store'), [
            'group_key' => 'session_type',
            'code' => 'family_reunion',
            'label_en' => 'Family Dialogue Circle',
            'label_sw' => 'Kikao cha Familia',
        ])->assertRedirect();

        $this->assertDatabaseHas('system_lookups', ['group_key' => 'tribe', 'label_en' => 'Kurya']);

        // 2. Reception registers full rehab intake (Region, Tribe from Settings, Same-Day vs Lab Tests, 6 Months, Push to Doctor)
        $this->actingAs($sup)->post(route('reception.walk-in'), [
            'centre_id' => $kigMen->id,
            'client_name' => 'Musa Chacha',
            'gender' => 'Male',
            'region' => 'Dar es Salaam',
            'tribe' => 'Kurya',
            'national_id' => '19950202-14111-00001-12',
            'substance_concern' => 'Alcohol',
            'substance_duration' => '6 Years',
            'chronic_conditions' => 'Mild Gastritis',
            'caller_name' => 'Mwita Chacha',
            'caller_phone' => '+255755111222',
            'relationship' => 'Father',
            'recommended_program_months' => 6,
            'consultation_fee_amount' => 50000,
            'same_day_tests' => ['urine_tox' => 'negative', 'alcohol_breath' => 'positive', 'hiv_rapid' => 'negative'],
            'followup_tests_ordered' => ['hep_b', 'lft'],
            'push_to_doctor' => '1',
            'doctor_push_reason' => 'Acute alcohol withdrawal tremor check',
        ])->assertRedirect(route('reception.index'));

        $client = Client::where('full_name', 'Musa Chacha')->firstOrFail();
        $opd = OpdConsultation::where('client_id', $client->id)->firstOrFail();

        $this->assertEquals('Kurya', $client->tribe);
        $this->assertEquals(6, $opd->recommended_program_months);
        $this->assertEquals(50000.0, $client->outstandingBalance());
        $this->assertEquals('waiting_payment', $opd->consultation_status);

        // 3. Prepaid Gate blocks advancing/pushing before Consultation Fee is paid or waived
        $this->actingAs($sup)->post(route('reception.consultation.status', $opd), [
            'action' => 'advance_stage',
        ])->assertSessionHasErrors('opd');

        // 4. Reception records Consultation Payment -> Generates Receipt AND pushes client directly to Doctor Queue!
        $this->actingAs($sup)->post(route('reception.consultation.status', $opd), [
            'action' => 'mark_paid',
            'payment_method' => 'mpesa',
            'reference_no' => 'MP-990011',
        ])->assertRedirect()->assertSessionHas('receipt_payment_id');

        $opd->refresh();
        $this->assertEquals('paid', $opd->billing_clearance_status);
        $this->assertEquals('in_consultation', $opd->consultation_status);
        $this->assertNotNull($opd->pushed_to_doctor_at);
        $this->assertEquals(0.0, $client->fresh()->outstandingBalance());

        // 5. Doctor sees pushed Mapokezi client + full intake tests & clears for Admission
        $this->actingAs($doctor)
            ->get(route('clinical.doctor', ['centre_id' => $kigMen->id, 'opd_id' => $opd->id]))
            ->assertOk()
            ->assertSee('Musa Chacha')
            ->assertSee('Acute alcohol withdrawal tremor check')
            ->assertSee('Kurya');

        $this->actingAs($doctor)->post(route('clinical.doctor.opd.review', $opd), [
            'chief_complaint' => 'Tremors and gastritis.',
            'clinical_findings' => 'Mild tremor, vitals stable.',
            'diagnosis' => 'Alcohol dependence syndrome',
            'treatment_plan' => 'Thiamine 100mg BD and hydration.',
            'doctor_clearance_notes' => 'Cleared for Standard Men 6-month residential admission.',
            'outcome' => 'ready_to_admit',
        ])->assertRedirect();

        $opd->refresh();
        $this->assertEquals('completed', $opd->consultation_status);
        $this->assertNotNull($opd->doctor_reviewed_at);

        // 6. Reception admits cleared client into Bed with auto-generated Intake Kit + Month 1 Invoice + upfront payment!
        $this->actingAs($sup)->post(route('admissions.store'), [
            'opd_consultation_id' => $opd->id,
            'existing_client_id' => $client->id,
            'centre_id' => $kigMen->id,
            'bed_id' => $availableBed->id,
            'admitted_at' => today()->toDateString(),
            'planned_months' => 6,
            'belongings_items' => "Samsung Phone\nWatch",
            'generate_initial_bill' => '1',
            'payer_mode' => 'partial_sponsor',
            'sponsor_name' => 'Family Trust',
            'sponsor_monthly_share' => 200000,
            'initial_payment_amount' => 150000,
            'payment_method' => 'mpesa',
        ])->assertRedirect(route('clients.show', $client->id));

        $this->assertEquals('converted_to_admission', $opd->fresh()->consultation_status);
        // TRF-KIT01 (100,000) + TRF-STD01 (500,000) - 150,000 upfront payment = 450,000 balance!
        $this->assertEquals(450000.0, $client->fresh()->outstandingBalance());

        // 7. Sessions accept dynamic session_type created in Settings
        $this->actingAs($sup)->post(route('operations.sessions.store'), [
            'centre_id' => $kigMen->id,
            'session_date' => today()->toDateString(),
            'start_time' => '11:00',
            'end_time' => '12:00',
            'session_type' => 'family_reunion',
            'topic' => 'Family Trust Alignment',
            'facilitator_name' => $sup->name,
        ])->assertRedirect();

        $this->assertDatabaseHas('program_sessions', ['session_type' => 'family_reunion']);
    }

    public function test_connected_flows_centre_tariff_mar_stock_split_billing_monthly_open_shift_transfers_and_belongings(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $nurse = User::where('email', 'nurse.mwanza@shms.local')->firstOrFail();
        $supKig = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $supMwz = User::where('email', 'sup.mwanza@shms.local')->firstOrFail();

        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $nurse->centres()->syncWithoutDetaching([$kigMen->id]);

        // 1. Per-Centre Tariff Override in Settings: Set Mwanza Consult Fee = 30,000 while Kigamboni remains 50,000
        $conTariff = ServiceTariff::where('code', 'TRF-CON01')->firstOrFail();
        $this->actingAs($manager)->post(route('settings.policies.update'), [
            'policies' => ['enforce_opd_payment_gate' => '1', 'manager_requisition_limit_tzs' => '300000', 'discharge_requires_zero_balance' => '1'],
            'centre_tariffs' => [$conTariff->id => [$mwanza->id => 30000]],
        ])->assertRedirect();

        $this->assertEquals(30000.0, ServiceTariff::resolveForCentre('TRF-CON01', $mwanza->id)['price']);
        $this->assertEquals(50000.0, ServiceTariff::resolveForCentre('TRF-CON01', $kigMen->id)['price']);

        // 2. Pharmacy Stock Linked e-Prescription -> Nurse MAR deducts pharmacy inventory safely
        $pharmaItem = InventoryItem::create([
            'sku' => 'PHM-B1-LINK',
            'centre_id' => $kigMen->id,
            'store_category' => 'pharmacy_medical',
            'item_name' => 'Oral Detox B1 Caps',
            'unit' => 'tablets',
            'current_stock' => 20,
            'reorder_level' => 5,
            'unit_avg_cost' => 500,
            'tracks_expiry' => false,
        ]);

        $juma = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();
        $jumaAdm = $juma->activeAdmission;

        $this->actingAs($doctor)->post(route('clinical.doctor.prescriptions.store'), [
            'admission_id' => $jumaAdm->id,
            'inventory_item_id' => $pharmaItem->id,
            'drug_name' => 'Oral Detox B1 Caps',
            'dosage' => '2 Caps',
            'qty_per_dose' => 2,
            'route' => 'Oral',
            'freq_noon' => 1,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
        ])->assertRedirect();

        $linkedRx = Prescription::where('inventory_item_id', $pharmaItem->id)->firstOrFail();

        $this->actingAs($nurse)->post(route('clinical.nurse.mar.store'), [
            'prescription_id' => $linkedRx->id,
            'scheduled_date' => now()->toDateString(),
            'slot' => 'noon',
            'status' => 'given',
        ])->assertRedirect();

        $this->assertEquals(18.0, (float) $pharmaItem->fresh()->current_stock);

        // 3. Split Billing (Partial Sponsor = 2 separate invoices) + Monthly Cycle Generation + Open Cashier Shift
        $bed = RoomBed::where('centre_id', $kigMen->id)->where('status', 'available')->firstOrFail();
        $this->actingAs($supKig)->post(route('admissions.store'), [
            'centre_id' => $kigMen->id,
            'bed_id' => $bed->id,
            'full_name' => 'Split Billing Client',
            'gender' => 'Male',
            'primary_substance' => 'Alcohol',
            'guardian_name' => 'Mama Split',
            'guardian_phone' => '+255711999888',
            'admitted_at' => today()->toDateString(),
            'planned_months' => 6,
            'belongings_items' => "Passport\nWallet",
            'generate_initial_bill' => '1',
            'payer_mode' => 'partial_sponsor',
            'sponsor_name' => 'Care NGO',
            'sponsor_monthly_share' => 200000,
        ])->assertRedirect();

        $splitClient = Client::where('full_name', 'Split Billing Client')->firstOrFail();
        $this->assertEquals(1, $splitClient->invoices()->where('payer_type', 'family')->count());
        $this->assertEquals(1, $splitClient->invoices()->where('payer_type', 'sponsor')->count());
        $this->assertEquals(400000.0, (float) $splitClient->invoices()->where('payer_type', 'family')->first()->net_total);
        $this->assertEquals(200000.0, (float) $splitClient->invoices()->where('payer_type', 'sponsor')->first()->net_total);

        // Next month billing cycle
        $this->actingAs($manager)->post(route('billing.generate-monthly'), ['billing_period' => '2027-01'])->assertRedirect();
        $this->assertEquals(2, $splitClient->invoices()->where('billing_period', '2027-01')->count());

        // Open Cashier Shift -> Collect Payment -> Close Shift
        $this->actingAs($manager)->post(route('billing.shift.open'), [
            'centre_id' => $kigMen->id,
            'opening_cash' => 100000,
        ])->assertRedirect();
        $this->actingAs($manager)->post(route('billing.payments.store', $splitClient), [
            'amount' => 600000,
            'payment_method' => 'cash',
            'payer_name' => 'Mama Split',
        ])->assertRedirect();

        // 4. Rule 7.1 Evidence before cash + HQ Approval Threshold: Manager blocked above 300k, TopDirector approves!
        $this->actingAs($supMwz)->post(route('maintenance.tickets.store'), [
            'centre_id' => $mwanza->id,
            'title' => 'Solar Inverter Failure',
            'description' => 'Backup inverter burnt out.',
            'urgency' => 'critical',
        ])->assertRedirect();
        $mwzTicket = MaintenanceTicket::where('title', 'Solar Inverter Failure')->firstOrFail();

        $this->actingAs($supMwz)->post(route('requisitions.store'), [
            'centre_id' => $mwanza->id,
            'category' => 'maintenance',
            'maintenance_ticket_id' => $mwzTicket->id,
            'title' => 'Solar Inverter Replacement',
            'justification' => 'Backup power needed.',
            'item_name' => '3KVA Inverter',
            'quantity' => 1,
            'unit_price' => 450000,
        ])->assertRedirect();

        $bigReq = ExpenseRequisition::where('title', 'Solar Inverter Replacement')->firstOrFail();
        $this->actingAs($manager)->post(route('requisitions.decide', $bigReq), [
            'decision' => 'approve_disburse',
            'approved_total' => 450000,
        ])->assertForbidden();

        $this->actingAs($director)->post(route('requisitions.decide', $bigReq), [
            'decision' => 'approve_disburse',
            'approved_total' => 450000,
            'channel' => 'bank',
        ])->assertRedirect();
        $this->assertEquals('disbursed', $bigReq->fresh()->status);

        // 5. Inter-Centre Stock Transfer Dispatch (KIG-ME -> MWZ-ME) & Verify Received
        $riceKig = InventoryItem::where('sku', 'FOOD-KIG-001')->firstOrFail();
        $riceBefore = (float) $riceKig->current_stock;
        $this->actingAs($manager)->post(route('inventory.transfers.dispatch'), [
            'inventory_item_id' => $riceKig->id,
            'to_centre_id' => $mwanza->id,
            'quantity' => 15,
            'notes' => 'Monthly Mwanza supply',
        ])->assertRedirect();

        $this->assertEquals($riceBefore - 15, (float) $riceKig->fresh()->current_stock);
        $transfer = StockTransfer::latest('id')->firstOrFail();
        $this->actingAs($supMwz)->post(route('inventory.transfers.receive', $transfer))->assertRedirect();
        $this->assertEquals('received_verified', $transfer->fresh()->status);
        $this->assertDatabaseHas('inventory_items', ['centre_id' => $mwanza->id, 'item_name' => $riceKig->item_name, 'current_stock' => 15]);

        // 6. Belongings Return Checklist enforces checking all held items before discharge
        $splitAdm = $splitClient->activeAdmission;
        $this->actingAs($manager)->post(route('billing.credit-clearance', $splitAdm), [
            'credit_due_date' => now()->addDays(10)->toDateString(),
        ])->assertRedirect();

        // Missing checklist ticks -> blocked! (General Manager executes discharge under Phase 1.2)
        $this->actingAs($manager)->post(route('admissions.discharge', $splitAdm), [
            'discharge_type' => 'graduated',
            'confirm_belongings_checklist' => '1',
            'returned_belonging_ids' => [],
        ])->assertSessionHasErrors('belongings');

        // All belongings checked -> succeeds!
        $allBelongingIds = $splitAdm->belongings()->pluck('id')->all();
        $this->actingAs($manager)->post(route('admissions.discharge', $splitAdm), [
            'discharge_type' => 'graduated',
            'confirm_belongings_checklist' => '1',
            'returned_belonging_ids' => $allBelongingIds,
        ])->assertRedirect();
        $this->assertEquals('discharged', $splitAdm->fresh()->admission_status);
    }

    public function test_mapokezi_two_tabs_and_multi_substance_bangi_plus_cocaine(): void
    {
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();

        // Both tabs render cleanly (Screen B Residential Arrival + Screen A Main Workspace)
        $this->actingAs($sup)->get(route('reception.index', ['tab' => 'intake']))
            ->assertOk()
            ->assertSee('primary_substance');
        $this->actingAs($sup)->get(route('reception.index', ['tab' => 'queue']))->assertOk();

        // Client arrives using BOTH Cannabis (Bangi) AND Cocaine with individual routes & durations
        $this->actingAs($sup)->post(route('reception.walk-in'), [
            'centre_id' => $kigMen->id,
            'client_name' => 'Salim Juma Dual',
            'gender' => 'Male',
            'region' => 'Dar es Salaam',
            'tribe' => 'Zaramo',
            'substances_used' => ['Cannabis (Bangi)', 'Cocaine'],
            'primary_substance_choice' => 'Cocaine',
            'substance_details' => [
                'Cannabis (Bangi)' => ['route' => 'Smoking / Inhaling', 'duration' => '5 Years'],
                'Cocaine' => ['route' => 'Snorting / Nasal', 'duration' => '1 Year'],
            ],
            'caller_name' => 'Asha Juma',
            'caller_phone' => '+255712333444',
            'relationship' => 'Mother',
            'emergency_contact_name' => 'Hassan Juma',
            'emergency_contact_phone' => '+255712555666',
            'emergency_contact_relation' => 'Brother',
            'consent_signed' => '1',
            'prior_rehab_history' => 'Attended outpatient clinic in 2024',
            'consultation_fee_amount' => 50000,
            'collect_fee_now' => '1',
            'push_to_doctor' => '1',
            'doctor_push_reason' => 'Dual stimulant & cannabis craving management',
        ])->assertRedirect(route('reception.index'))->assertSessionHas('active_tab', 'queue');

        $client = Client::where('full_name', 'Salim Juma Dual')->firstOrFail();
        $this->assertEquals('Cocaine', $client->primary_substance);
        $this->assertEquals('Cannabis (Bangi)', $client->secondary_substances);
        $this->assertTrue($client->consent_signed);
        $this->assertCount(2, $client->substance_profile);
        $this->assertEquals('Cocaine + Cannabis (Bangi)', $client->substancesSummary());

        // Supervisor sees client identity on Client 360 (clinical substance profile shielded from non-clinical Ops);
        // Doctor sees full multi-substance clinical profile in Client 360 AND Doctor workspace
        $this->actingAs($sup)->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('Salim Juma Dual');

        $this->actingAs($doctor)->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('Salim Juma Dual')
            ->assertSee('Cocaine + Cannabis (Bangi)');

        $opd = OpdConsultation::where('client_id', $client->id)->firstOrFail();
        $this->actingAs($doctor)->get(route('clinical.doctor', ['centre_id' => $kigMen->id, 'opd_id' => $opd->id]))
            ->assertOk()
            ->assertSee('Cocaine + Cannabis (Bangi)')
            ->assertSee('Snorting / Nasal');
    }

    public function test_qa_audit_fixes_staff_active_guardian_whitelist_handover_billing_tariffs_and_belongings(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $kigVip = Centre::where('code', 'KIG-VIP')->firstOrFail();

        // 1. Staff Directory is_active toggle works for non-self (including global role) and prevents self-lockout
        $this->actingAs($director)->post(route('admin.users.centres', $manager), [
            'is_active' => '0',
        ])->assertRedirect();
        $this->assertFalse((bool) $manager->fresh()->is_active);

        $this->actingAs($director)->post(route('admin.users.centres', $manager), [
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertTrue((bool) $manager->fresh()->is_active);

        $this->actingAs($director)->post(route('admin.users.centres', $director), [
            'is_active' => '0',
        ])->assertRedirect();
        $this->assertTrue((bool) $director->fresh()->is_active);

        // 2. Client 360: Add guardian, toggle RPT-01 whitelist (403 when restricted, redirect when authorized), editable belonging qty
        $juma = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();
        $this->actingAs($sup)->post(route('clients.guardians.store', $juma), [
            'full_name' => 'Mariam Mwinyi',
            'relationship' => 'Aunt',
            'phone' => '+255719888777',
            'email' => 'mariam@example.tz',
            'can_receive_reports' => '0',
        ])->assertRedirect();

        $mariam = ClientGuardian::where('client_id', $juma->id)->where('full_name', 'Mariam Mwinyi')->firstOrFail();
        $this->assertFalse((bool) $mariam->can_receive_reports);

        // Restricted guardian gets 403 on RPT-01 dispatch
        $this->actingAs($sup)->post(route('reports.parent.dispatch', $juma), [
            'guardian_id' => $mariam->id,
            'channel' => 'whatsapp_share',
        ])->assertForbidden();

        // Toggle authorize -> dispatch succeeds
        $this->actingAs($sup)->post(route('guardians.toggle-reports', $mariam))->assertRedirect();
        $this->assertTrue((bool) $mariam->fresh()->can_receive_reports);
        $this->actingAs($sup)->post(route('reports.parent.dispatch', $juma), [
            'guardian_id' => $mariam->id,
            'channel' => 'whatsapp_share',
        ])->assertRedirect();

        // Belonging quantity respected
        $this->actingAs($sup)->post(route('belongings.store', $juma->activeAdmission), [
            'item_name' => 'Passport Photos',
            'quantity' => 4,
        ])->assertRedirect();
        $this->assertDatabaseHas('client_belongings', [
            'admission_id' => $juma->activeAdmission->id,
            'item_name' => 'Passport Photos',
            'quantity' => 4,
        ]);

        // 3. Clients directory renders multi-substance summary cleanly & show page renders full intake metadata
        $this->actingAs($sup)->get(route('clients.index'))->assertOk()->assertSee('clients');
        $this->actingAs($sup)->get(route('clients.show', $juma))->assertOk()->assertSee('Mariam Mwinyi');

        // 4. Handover pre-fills existing handover for log_date
        $today = today()->toDateString();
        $this->actingAs($sup)->post(route('operations.handover.store'), [
            'centre_id' => $kigMen->id,
            'log_date' => $today,
            'summary_notes' => 'Evening lights out peaceful, zero incidents.',
            'urgent_flags' => 'Check water pump tomorrow',
        ])->assertRedirect();
        $this->actingAs($sup)->get(route('operations.handover', ['centre_id' => $kigMen->id, 'log_date' => $today]))
            ->assertOk()
            ->assertSee('Evening lights out peaceful, zero incidents.')
            ->assertSee('Check water pump tomorrow');

        // 5. Billing folio passes VIP vs Standard fee & flashes receipt_payment_id after payment
        $vipClient = Client::whereHas('admissions', fn ($q) => $q->where('centre_id', $kigVip->id))->first();
        if ($vipClient) {
            $this->actingAs($director)->get(route('billing.index', ['client_id' => $vipClient->id]))
                ->assertOk()
                ->assertSee('value="1200000"', false);
        }

        $this->actingAs($director)->post(route('billing.payments.store', $juma), [
            'amount' => 10000,
            'payment_method' => 'cash',
            'payer_name' => 'Juma Family',
        ])->assertRedirect()->assertSessionHas('receipt_payment_id');
    }
}
