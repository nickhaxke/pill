<?php

namespace Database\Seeders;

use App\Models\Admission;
use App\Models\BillAdjustment;
use App\Models\CashierShift;
use App\Models\Centre;
use App\Models\ClientBillingAgreement;
use App\Models\ClientBillItem;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\ClinicalLabRecord;
use App\Models\DailyMealLog;
use App\Models\ExpenseDisbursement;
use App\Models\ExpenseRequisition;
use App\Models\ExpenseRequisitionItem;
use App\Models\FacilityAsset;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\MaintenanceTicket;
use App\Models\MedicalConsultation;
use App\Models\NursingVital;
use App\Models\Prescription;
use App\Models\ServiceTariff;
use App\Models\TherapySession;
use App\Models\User;
use Illuminate\Database\Seeder;

class PhaseTwoSeeder extends Seeder
{
    public function run(): void
    {
        $director = User::where('email', 'director@shms.local')->first();
        $manager = User::where('email', 'manager@shms.local')->first();
        $doctor = User::where('email', 'doctor@shms.local')->first();
        $nurseMwanza = User::where('email', 'nurse.mwanza@shms.local')->first();
        $psych = User::where('email', 'psych@shms.local')->first();
        $supKigMen = User::where('email', 'sup.kigmen@shms.local')->first();
        $cookKigMen = User::where('email', 'cook.kigmen@shms.local')->first();

        $kigMen = Centre::where('code', 'KIG-ME')->first();
        $kigVip = Centre::where('code', 'KIG-VIP')->first();
        $mwanza = Centre::where('code', 'MWZ-ME')->first();

        if (! $kigMen || ! $doctor || ! $supKigMen) {
            return;
        }

        // 1. Service Tariffs
        $tariffs = [
            ['code' => 'TRF-CON01', 'tier_scope' => 'all', 'category' => 'consultation', 'name' => 'Doctor Consultation & Medical Assessment', 'default_price' => 50000],
            ['code' => 'TRF-KIT01', 'tier_scope' => 'all', 'category' => 'intake_kit', 'name' => 'Admission & Intake Kit Fee', 'default_price' => 100000],
            ['code' => 'TRF-STD01', 'tier_scope' => 'standard', 'category' => 'monthly_stay', 'name' => 'Monthly Residential Stay (Standard House)', 'default_price' => 500000],
            ['code' => 'TRF-VIP01', 'tier_scope' => 'vip', 'category' => 'monthly_stay', 'name' => 'Monthly Residential Suite (Kigamboni VIP)', 'default_price' => 1200000],
            ['code' => 'TRF-LAB01', 'tier_scope' => 'all', 'category' => 'lab_screening', 'name' => 'Partner Hospital Screening (HIV / Hep-B / Tox)', 'default_price' => 85000],
            ['code' => 'TRF-MED01', 'tier_scope' => 'all', 'category' => 'medication', 'name' => 'Detox & Prescribed Medication Supply', 'default_price' => 65000],
            ['code' => 'TRF-DAM01', 'tier_scope' => 'all', 'category' => 'damage_fee', 'name' => 'Facility Property Damage Assessment', 'default_price' => 35000],
        ];

        $tariffModels = [];
        foreach ($tariffs as $t) {
            $tariffModels[$t['code']] = ServiceTariff::updateOrCreate(
                ['code' => $t['code']],
                array_merge($t, ['currency' => 'TZS', 'is_active' => true])
            );
        }

        // 2. Clinical Records + Billing for Juma M. (KIG-ME)
        $jumaAdm = Admission::whereHas('client', fn ($q) => $q->where('client_code', 'SH-KIG-2026-014'))->first();
        $aliAdm = Admission::whereHas('client', fn ($q) => $q->where('client_code', 'SH-KIG-2026-022'))->first();
        $emmanuelAdm = Admission::whereHas('client', fn ($q) => $q->where('client_code', 'SH-MWZ-2026-011'))->first();

        if ($jumaAdm && MedicalConsultation::where('client_id', $jumaAdm->client_id)->count() === 0) {
            $consult = MedicalConsultation::create([
                'centre_id' => $kigMen->id,
                'admission_id' => $jumaAdm->id,
                'client_id' => $jumaAdm->client_id,
                'doctor_id' => $doctor->id,
                'consulted_at' => now()->subDays(3),
                'chief_complaint' => 'Mild evening insomnia and residual anxiety during early recovery.',
                'clinical_findings' => 'BP 118/76, Alert & oriented, hydration good, no acute withdrawal tremor.',
                'diagnosis' => 'Post-acute alcohol/cannabis recovery insomnia',
                'treatment_plan' => 'Continue B-Complex support, sleep hygiene, and evening 12-Step circle.',
                'hospital_referral_name' => 'Kigamboni Vijibweni Partner Hospital',
                'parent_safe_note' => 'Physical health is stable; vitals are normal and sleep is steadily improving.',
            ]);

            ClinicalLabRecord::create([
                'centre_id' => $kigMen->id,
                'admission_id' => $jumaAdm->id,
                'client_id' => $jumaAdm->client_id,
                'consultation_id' => $consult->id,
                'test_type' => 'hep_b',
                'facility_name' => 'Vijibweni Partner Lab',
                'tested_at' => now()->subDays(40)->toDateString(),
                'result_summary' => 'Hep-B Negative; General Blood & Liver Panel within normal limits.',
                'is_confidential' => true,
                'uploaded_by' => $doctor->id,
            ]);

            Prescription::create([
                'centre_id' => $kigMen->id,
                'admission_id' => $jumaAdm->id,
                'client_id' => $jumaAdm->client_id,
                'consultation_id' => $consult->id,
                'doctor_id' => $doctor->id,
                'drug_name' => 'Thiamine (Vitamin B1)',
                'dosage' => '100mg',
                'route' => 'Oral',
                'freq_morning' => true,
                'freq_noon' => false,
                'freq_evening' => true,
                'freq_night' => false,
                'start_date' => now()->subDays(3)->toDateString(),
                'end_date' => now()->addDays(11)->toDateString(),
                'instructions' => 'Take after breakfast and dinner.',
                'status' => 'active',
            ]);

            NursingVital::create([
                'centre_id' => $kigMen->id,
                'admission_id' => $jumaAdm->id,
                'client_id' => $jumaAdm->client_id,
                'nurse_id' => $doctor->id,
                'recorded_at' => now()->subHours(5),
                'bp_systolic' => 118,
                'bp_diastolic' => 76,
                'pulse' => 72,
                'temp_c' => 36.7,
                'weight_kg' => 68.5,
                'withdrawal_score' => 1,
                'nursing_note' => 'Calm and eating well.',
            ]);

            if ($psych) {
                TherapySession::create([
                    'centre_id' => $kigMen->id,
                    'admission_id' => $jumaAdm->id,
                    'client_id' => $jumaAdm->client_id,
                    'psychologist_id' => $psych->id,
                    'session_date' => now()->subDay()->toDateString(),
                    'mode' => 'individual',
                    'mood_state' => 'Calm / Reflective',
                    'relapse_risk' => 'low',
                    'progress_score' => 4,
                    'triggers_noted' => 'Social Peer Pressure, Work Stress',
                    'confidential_clinical_notes' => 'Disclosed deep childhood resentment toward estranged uncle; processed coping boundaries safely in session.',
                    'parent_safe_summary' => 'Juma is showing strong insight, actively taking responsibility in group circles, and learning healthy stress-coping strategies.',
                    'next_goal' => 'Prepare structured family dialogue session next week.',
                ]);
            }
        }

        if ($emmanuelAdm && $nurseMwanza && Prescription::where('centre_id', $mwanza->id)->count() === 0) {
            Prescription::create([
                'centre_id' => $mwanza->id,
                'admission_id' => $emmanuelAdm->id,
                'client_id' => $emmanuelAdm->client_id,
                'doctor_id' => $director->id,
                'drug_name' => 'Multivitamin & B-Complex',
                'dosage' => '1 Tab',
                'route' => 'Oral',
                'freq_morning' => true,
                'freq_noon' => false,
                'freq_evening' => false,
                'freq_night' => false,
                'start_date' => now()->subDays(2)->toDateString(),
                'end_date' => now()->addDays(14)->toDateString(),
                'instructions' => 'Morning round with breakfast.',
                'status' => 'active',
            ]);
        }

        // 3. Billing Agreements, Invoices, Payments & Cashier Shift
        if ($jumaAdm && ClientInvoice::count() === 0) {
            $agreement = ClientBillingAgreement::create([
                'admission_id' => $jumaAdm->id,
                'client_id' => $jumaAdm->client_id,
                'payer_mode' => 'partial_sponsor',
                'sponsor_name' => 'PIMIFO Care Subsidy (40%)',
                'monthly_agreed_fee' => 500000,
                'sponsor_monthly_share' => 200000,
                'family_monthly_share' => 300000,
                'billing_cycle_day' => 21,
                'financial_clearance_status' => 'open',
                'created_by' => $manager->id,
            ]);

            $shift = CashierShift::create([
                'shift_no' => 'SHF-'.now()->format('Ymd').'-01',
                'centre_id' => $kigMen->id,
                'cashier_user_id' => $supKigMen->id,
                'opened_at' => now()->startOfDay()->addHours(8),
                'opening_cash' => 100000,
                'cash_collected' => 0,
                'mobile_collected' => 420000,
                'bank_collected' => 0,
                'status' => 'open',
            ]);

            $inv = ClientInvoice::create([
                'invoice_no' => 'INV-2026-0412',
                'agreement_id' => $agreement->id,
                'client_id' => $jumaAdm->client_id,
                'centre_id' => $kigMen->id,
                'payer_type' => 'family',
                'billing_period' => now()->format('Y-m'),
                'subtotal' => 770000,
                'discount_total' => 0,
                'net_total' => 770000,
                'amount_paid' => 420000,
                'due_date' => now()->addDays(5)->toDateString(),
                'status' => 'partial',
                'issued_by' => $manager->id,
            ]);

            ClientBillItem::create([
                'invoice_id' => $inv->id,
                'client_id' => $jumaAdm->client_id,
                'centre_id' => $kigMen->id,
                'tariff_id' => $tariffModels['TRF-CON01']->id,
                'source_type' => 'opd_consultation',
                'description' => 'Consultation & Assessment Fee (OPD)',
                'quantity' => 1,
                'unit_price' => 50000,
                'line_total' => 50000,
                'posted_by' => $supKigMen->id,
            ]);
            ClientBillItem::create([
                'invoice_id' => $inv->id,
                'client_id' => $jumaAdm->client_id,
                'centre_id' => $kigMen->id,
                'tariff_id' => $tariffModels['TRF-KIT01']->id,
                'source_type' => 'admission_cycle',
                'description' => 'Admission & Intake Kit Fee',
                'quantity' => 1,
                'unit_price' => 100000,
                'line_total' => 100000,
                'posted_by' => $supKigMen->id,
            ]);
            ClientBillItem::create([
                'invoice_id' => $inv->id,
                'client_id' => $jumaAdm->client_id,
                'centre_id' => $kigMen->id,
                'tariff_id' => $tariffModels['TRF-STD01']->id,
                'source_type' => 'admission_cycle',
                'description' => 'Monthly Residential Package (Standard Men)',
                'quantity' => 1,
                'unit_price' => 500000,
                'line_total' => 500000,
                'posted_by' => $manager->id,
            ]);
            ClientBillItem::create([
                'invoice_id' => $inv->id,
                'client_id' => $jumaAdm->client_id,
                'centre_id' => $kigMen->id,
                'tariff_id' => $tariffModels['TRF-LAB01']->id,
                'source_type' => 'lab_order',
                'description' => 'Partner Hospital Lab Screening (Hep-B & Tox)',
                'quantity' => 1,
                'unit_price' => 85000,
                'line_total' => 85000,
                'posted_by' => $doctor->id,
            ]);
            ClientBillItem::create([
                'invoice_id' => $inv->id,
                'client_id' => $jumaAdm->client_id,
                'centre_id' => $kigMen->id,
                'tariff_id' => $tariffModels['TRF-DAM01']->id,
                'source_type' => 'damage_incident',
                'description' => 'Broken Window Pane Damage Fee',
                'quantity' => 1,
                'unit_price' => 35000,
                'line_total' => 35000,
                'posted_by' => $supKigMen->id,
            ]);

            ClientPayment::create([
                'receipt_no' => 'REC-2026-0081',
                'invoice_id' => $inv->id,
                'client_id' => $jumaAdm->client_id,
                'centre_id' => $kigMen->id,
                'cashier_shift_id' => $shift->id,
                'amount' => 420000,
                'payment_method' => 'mpesa',
                'reference_no' => 'MPESA-8J19K22',
                'payer_name' => 'Mama Juma',
                'paid_at' => now()->subDays(5),
                'received_by' => $supKigMen->id,
                'verified_by' => $manager->id,
                'verification_status' => 'verified',
            ]);

            BillAdjustment::create([
                'invoice_id' => $inv->id,
                'client_id' => $jumaAdm->client_id,
                'adjustment_type' => 'waiver',
                'amount' => 150000,
                'reason' => 'Family experienced temporary hardship; requesting partial sponsorship credit note.',
                'status' => 'pending',
                'requested_by' => $supKigMen->id,
            ]);
        }

        // 4. Kitchen Meals & 4-Store Inventory
        if (InventoryItem::count() === 0) {
            $rice = InventoryItem::create([
                'sku' => 'FOOD-KIG-001',
                'centre_id' => $kigMen->id,
                'store_category' => 'kitchen_food',
                'item_name' => 'Rice (Mchele Mbeya)',
                'unit' => 'kg',
                'current_stock' => 120,
                'reorder_level' => 30,
                'unit_avg_cost' => 2800,
                'tracks_expiry' => false,
            ]);
            $oil = InventoryItem::create([
                'sku' => 'FOOD-KIG-002',
                'centre_id' => $kigMen->id,
                'store_category' => 'kitchen_food',
                'item_name' => 'Cooking Oil (Mafuta)',
                'unit' => 'liters',
                'current_stock' => 4,
                'reorder_level' => 10,
                'unit_avg_cost' => 5500,
                'tracks_expiry' => false,
            ]);
            $toxKits = InventoryItem::create([
                'sku' => 'MED-KIG-001',
                'centre_id' => $kigMen->id,
                'store_category' => 'pharmacy_medical',
                'item_name' => 'Multi-Drug Urinalysis Test Kits',
                'unit' => 'kits',
                'current_stock' => 25,
                'reorder_level' => 10,
                'unit_avg_cost' => 12000,
                'tracks_expiry' => true,
            ]);
            $b1Stock = InventoryItem::create([
                'sku' => 'MED-MWZ-001',
                'centre_id' => $mwanza->id,
                'store_category' => 'pharmacy_medical',
                'item_name' => 'Thiamine B1 100mg Tablets',
                'unit' => 'tablets',
                'current_stock' => 180,
                'reorder_level' => 50,
                'unit_avg_cost' => 300,
                'tracks_expiry' => true,
            ]);
            InventoryItem::create([
                'sku' => 'HSK-KIG-001',
                'centre_id' => $kigMen->id,
                'store_category' => 'housekeeping_supplies',
                'item_name' => 'Washing Soap & Detergent',
                'unit' => 'kg',
                'current_stock' => 18,
                'reorder_level' => 8,
                'unit_avg_cost' => 3500,
                'tracks_expiry' => false,
            ]);
            InventoryItem::create([
                'sku' => 'MNT-KIG-001',
                'centre_id' => $kigMen->id,
                'store_category' => 'maintenance_spares',
                'item_name' => 'Heavy-Duty Security Padlocks',
                'unit' => 'pieces',
                'current_stock' => 3,
                'reorder_level' => 2,
                'unit_avg_cost' => 25000,
                'tracks_expiry' => false,
            ]);

            InventoryBatch::create([
                'inventory_item_id' => $toxKits->id,
                'centre_id' => $kigMen->id,
                'batch_no' => 'TOX-2026-A1',
                'expiry_date' => now()->addDays(20)->toDateString(), // Expiring soon alert!
                'qty_remaining' => 25,
                'unit_cost' => 12000,
                'source_type' => 'purchase',
            ]);
            InventoryBatch::create([
                'inventory_item_id' => $b1Stock->id,
                'centre_id' => $mwanza->id,
                'batch_no' => 'B1-MWZ-09',
                'expiry_date' => now()->addMonths(8)->toDateString(),
                'qty_remaining' => 180,
                'unit_cost' => 300,
                'source_type' => 'hq_transfer',
            ]);

            InventoryMovement::create([
                'inventory_item_id' => $rice->id,
                'centre_id' => $kigMen->id,
                'movement_type' => 'purchase_in',
                'quantity' => 120,
                'unit_cost' => 2800,
                'note' => 'Initial monthly rice stock',
                'recorded_by' => $cookKigMen?->id ?? $supKigMen->id,
            ]);

            DailyMealLog::updateOrCreate(
                ['centre_id' => $kigMen->id, 'meal_date' => today()->toDateString(), 'meal_slot' => 'breakfast'],
                [
                    'menu_description' => 'Tea, Uji wa Lishe, Mandazi & Fresh Pawpaw',
                    'active_headcount' => 3,
                    'portions_served' => 3,
                    'logged_by' => $cookKigMen?->id ?? $supKigMen->id,
                ]
            );
        }

        // 5. Facility Assets, Broken Gate Maintenance Ticket & Requisition -> Marejesho Flow
        if (MaintenanceTicket::count() === 0) {
            $gate = FacilityAsset::create([
                'centre_id' => $kigMen->id,
                'asset_code' => 'AST-KIG-GATE01',
                'name' => 'Main Steel Security Gate (Geti Kuu)',
                'category' => 'gate_security',
                'condition_status' => 'needs_repair',
            ]);
            FacilityAsset::create([
                'centre_id' => $kigMen->id,
                'asset_code' => 'AST-KIG-PUMP01',
                'name' => 'Borehole Water Pump',
                'category' => 'plumbing',
                'condition_status' => 'good',
            ]);

            $ticket = MaintenanceTicket::create([
                'ticket_no' => 'MNT-2026-031',
                'centre_id' => $kigMen->id,
                'asset_id' => $gate->id,
                'title' => 'Main Steel Gate Hinge Broken',
                'description' => 'Bottom hinge cracked; gate cannot lock cleanly at night and needs urgent welding.',
                'urgency' => 'critical',
                'status' => 'in_progress',
                'reported_by' => $supKigMen->id,
            ]);

            $req = ExpenseRequisition::create([
                'req_no' => 'REQ-2026-104',
                'centre_id' => $kigMen->id,
                'category' => 'maintenance',
                'maintenance_ticket_id' => $ticket->id,
                'title' => 'Emergency Main Gate Welding Repair',
                'justification' => 'Security risk at night; verified photo attached.',
                'estimated_total' => 185000,
                'approved_total' => 185000,
                'status' => 'disbursed',
                'requested_by' => $supKigMen->id,
                'endorsed_by' => $supKigMen->id,
                'approved_by' => $manager->id,
                'endorsed_at' => now()->subDays(4),
                'approved_at' => now()->subDays(4),
            ]);

            ExpenseRequisitionItem::create([
                'requisition_id' => $req->id,
                'item_name' => 'Heavy-duty Steel Hinges & Welding Rods',
                'quantity' => 1,
                'unit_price' => 145000,
                'line_total' => 145000,
            ]);
            ExpenseRequisitionItem::create([
                'requisition_id' => $req->id,
                'item_name' => 'Welder Technician Labor',
                'quantity' => 1,
                'unit_price' => 40000,
                'line_total' => 40000,
            ]);

            ExpenseDisbursement::create([
                'requisition_id' => $req->id,
                'custodian_user_id' => $supKigMen->id,
                'disbursed_amount' => 185000,
                'channel' => 'mpesa',
                'transaction_ref' => 'MPESA-REQ-104',
                'disbursed_at' => now()->subDays(4),
                'retirement_due_at' => now()->subDay(), // >72h overdue for HQ visibility demo!
                'disbursed_by' => $manager->id,
            ]);
        }
    }
}
