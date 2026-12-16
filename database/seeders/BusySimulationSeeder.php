<?php

namespace Database\Seeders;

use App\Models\Admission;
use App\Models\BehaviorIncident;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientAssessment;
use App\Models\ClientGuardian;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\ClientPocketTransaction;
use App\Models\ClientScreeningScore;
use App\Models\ClinicalLabRecord;
use App\Models\DailyCentreHandover;
use App\Models\DailyRollCall;
use App\Models\ExpenseDisbursement;
use App\Models\ExpenseRequisition;
use App\Models\ExpenseRequisitionItem;
use App\Models\ExpenseRetirement;
use App\Models\InventoryItem;
use App\Models\DailyMealLog;
use App\Models\MedicalConsultation;
use App\Models\MedicationAdministration;
use App\Models\NursingVital;
use App\Models\OpdConsultation;
use App\Models\Prescription;
use App\Models\ProgramSession;
use App\Models\ResidentVisitPass;
use App\Models\RoomBed;
use App\Models\SessionAttendance;
use App\Models\TherapySession;
use App\Models\TreatmentPlan;
use App\Models\User;
use App\Services\BillingService;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusySimulationSeeder extends Seeder
{
    public function run(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->first() ?? $director;
        $nurse = User::where('email', 'nurse.mwanza@shms.local')->first() ?? $director;
        $psych = User::where('email', 'psych@shms.local')->first() ?? $director;
        $counsellor = User::where('email', 'counsellor@shms.local')->first() ?? $psych;
        $programMgr = User::where('email', 'program@shms.local')->first() ?? $director;
        $accountant = User::where('email', 'accountant@shms.local')->first() ?? $director;
        $cook = User::where('email', 'cook.kigmen@shms.local')->first() ?? $director;
        $supervisor = User::where('email', 'sup.kigmen@shms.local')->first() ?? $director;

        Auth::login($director);

        /** @var InventoryService $invSvc */
        $invSvc = app(InventoryService::class);
        /** @var BillingService $billSvc */
        $billSvc = app(BillingService::class);

        $maleFirst = [
            'Juma', 'Hassan', 'Baraka', 'Kelvin', 'Amani', 'Musa', 'Joseph', 'Emmanuel', 'Salum', 'Omari',
            'Deogratius', 'Frank', 'Daniel', 'Ibrahim', 'Rashid', 'Ally', 'Mohamed', 'Peter', 'John', 'David',
            'Godfrey', 'Steven', 'Yusuph', 'Said', 'Hamisi', 'Bakari', 'Ramadhani', 'Erick', 'Patrick', 'Charles',
            'Michael', 'George', 'Denis', 'Fredrick', 'Samwel', 'Elias', 'Paulo', 'Lukas', 'Simon', 'Andrew',
        ];
        $femaleFirst = [
            'Neema', 'Amina', 'Fatuma', 'Grace', 'Zainabu', 'Rehema', 'Halima', 'Mariam', 'Sarah', 'Esther',
            'Rose', 'Beatrice', 'Agnes', 'Mwajuma', 'Asha', 'Hadija', 'Mwanaisha', 'Janeth', 'Joyce', 'Upendo',
            'Farida', 'Salma', 'Zuhura', 'Lightness', 'Irene', 'Jackline', 'Happy', 'Glory', 'Lilian', 'Doris',
        ];
        $lastNames = [
            'Mwakipesile', 'Chacha', 'Kilonzo', 'Mushi', 'Massawe', 'Ngowi', 'Mbwana', 'Khamis', 'Bakari', 'Mwamba',
            'Nchimbi', 'Msangi', 'Mrema', 'Swai', 'Lyimo', 'Kapinga', 'Mbise', 'Komba', 'Mallya', 'Ndege',
            'Mhina', 'Shayo', 'Mtui', 'Sanga', 'Kibona', 'Mwaipopo', 'Lema', 'Kimaro', 'Makundi', 'Ndossi',
            'Maginga', 'Msigwa', 'Mbena', 'Mligo', 'Mwasote', 'Nyarobi', 'Maganga', 'Kessy', 'Temba', 'Mkumbo',
        ];
        $regions = ['Dar es Salaam', 'Mwanza', 'Arusha', 'Dodoma', 'Mbeya', 'Morogoro', 'Tanga', 'Kilimanjaro', 'Zanzibar', 'Iringa'];
        $tribes = ['Chagga', 'Sukuma', 'Haya', 'Nyakyusa', 'Zaramo', 'Kurya', 'Hehe', 'Pare', 'Gogo', 'Makonde'];
        $substances = [
            [['name' => 'Alcohol', 'route' => 'Oral', 'duration' => '6 yrs']],
            [['name' => 'Heroin', 'route' => 'Smoking / Chasing', 'duration' => '4 yrs'], ['name' => 'Cannabis', 'route' => 'Smoking', 'duration' => '7 yrs']],
            [['name' => 'Cannabis', 'route' => 'Smoking', 'duration' => '5 yrs'], ['name' => 'Alcohol', 'route' => 'Oral', 'duration' => '8 yrs']],
            [['name' => 'Cocaine', 'route' => 'Snorting / Nasal', 'duration' => '3 yrs'], ['name' => 'Alcohol', 'route' => 'Oral', 'duration' => '5 yrs']],
            [['name' => 'Khat (Mirungi)', 'route' => 'Chewing', 'duration' => '4 yrs']],
        ];

        $pharmacyCatalog = [
            ['sku' => 'PHM-THM100', 'name' => 'Thiamine (Vitamin B1) 100mg Tabs', 'unit' => 'tabs', 'open' => 1200, 'reorder' => 250, 'cost' => 150],
            ['sku' => 'PHM-DZP05', 'name' => 'Diazepam 5mg Tabs', 'unit' => 'tabs', 'open' => 800, 'reorder' => 150, 'cost' => 200],
            ['sku' => 'PHM-BCOMP', 'name' => 'Vitamin B-Complex Tabs', 'unit' => 'tabs', 'open' => 1500, 'reorder' => 300, 'cost' => 100],
            ['sku' => 'PHM-PCM500', 'name' => 'Paracetamol 500mg Tabs', 'unit' => 'tabs', 'open' => 1000, 'reorder' => 200, 'cost' => 80],
            ['sku' => 'PHM-OMP20', 'name' => 'Omeprazole 20mg Caps', 'unit' => 'caps', 'open' => 600, 'reorder' => 120, 'cost' => 250],
            ['sku' => 'PHM-ORS01', 'name' => 'Oral Rehydration Salts (ORS)', 'unit' => 'sachets', 'open' => 400, 'reorder' => 80, 'cost' => 500],
            ['sku' => 'PHM-HLP05', 'name' => 'Haloperidol 5mg Tabs', 'unit' => 'tabs', 'open' => 500, 'reorder' => 100, 'cost' => 300],
        ];

        $kitchenCatalog = [
            ['sku' => 'KIT-RICE', 'name' => 'Rice (Mchele Grade 1)', 'unit' => 'kg', 'open' => 800, 'reorder' => 150, 'cost' => 2800],
            ['sku' => 'KIT-BEANS', 'name' => 'Beans (Maharage)', 'unit' => 'kg', 'open' => 400, 'reorder' => 80, 'cost' => 3200],
            ['sku' => 'KIT-SEMBE', 'name' => 'Maize Flour (Unga wa Sembe)', 'unit' => 'kg', 'open' => 600, 'reorder' => 120, 'cost' => 1800],
            ['sku' => 'KIT-OIL', 'name' => 'Cooking Oil (Mafuta)', 'unit' => 'L', 'open' => 200, 'reorder' => 40, 'cost' => 5500],
            ['sku' => 'KIT-SUGAR', 'name' => 'Sugar (Sukari)', 'unit' => 'kg', 'open' => 180, 'reorder' => 40, 'cost' => 3000],
            ['sku' => 'KIT-TEA', 'name' => 'Tea Leaves (Majani ya Chai)', 'unit' => 'kg', 'open' => 45, 'reorder' => 10, 'cost' => 9000],
        ];

        $centres = Centre::orderBy('id')->get();
        $today = now()->toDateString();
        $period = now()->format('Y-m');

        foreach ($centres as $centre) {
            $this->command?->info("Simulating centre: {$centre->code} ({$centre->name})...");

            // 1. Ensure 105 beds exist per centre so 85+ active residents fit cleanly
            $centre->update(['bed_capacity' => max((int) $centre->bed_capacity, 105)]);
            $existingBeds = RoomBed::where('centre_id', $centre->id)->count();
            for ($b = $existingBeds + 1; $b <= 105; $b++) {
                $roomName = $centre->code === 'KIG-VIP' ? sprintf('Suite %03d', $b) : 'Room '.(int) ceil($b / 2);
                $bedLabel = $centre->code === 'KIG-VIP' ? 'Private Bed' : ($b % 2 === 1 ? 'Bed A' : 'Bed B');
                RoomBed::firstOrCreate(
                    ['centre_id' => $centre->id, 'room_name' => $roomName, 'bed_label' => $bedLabel],
                    ['status' => 'available', 'is_active' => true]
                );
            }

            // 2. Stock Pharmacy & Kitchen Inventory with real purchase_in movements
            $pharmacyItems = [];
            foreach ($pharmacyCatalog as $p) {
                $sku = $centre->code.'-'.$p['sku'];
                $item = InventoryItem::firstOrCreate(
                    ['centre_id' => $centre->id, 'sku' => $sku],
                    [
                        'item_name' => $p['name'],
                        'store_category' => 'pharmacy_medical',
                        'unit' => $p['unit'],
                        'current_stock' => 0,
                        'reorder_level' => $p['reorder'],
                        'unit_avg_cost' => $p['cost'],
                        'tracks_expiry' => true,
                        'is_active' => true,
                    ]
                );
                if ((float) $item->current_stock < $p['reorder'] * 2) {
                    $invSvc->recordMovement(
                        $item,
                        'purchase_in',
                        $p['open'],
                        $p['cost'],
                        'BCH-'.$centre->code.'-'.now()->format('Ym'),
                        now()->addMonths(14)->toDateString(),
                        null,
                        null,
                        'Monthly Pharmacy Stock Replenishment'
                    );
                    $item->refresh();
                }
                $pharmacyItems[] = $item;
            }

            $kitchenItems = [];
            foreach ($kitchenCatalog as $k) {
                $sku = $centre->code.'-'.$k['sku'];
                $item = InventoryItem::firstOrCreate(
                    ['centre_id' => $centre->id, 'sku' => $sku],
                    [
                        'item_name' => $k['name'],
                        'store_category' => 'kitchen_food',
                        'unit' => $k['unit'],
                        'current_stock' => 0,
                        'reorder_level' => $k['reorder'],
                        'unit_avg_cost' => $k['cost'],
                        'tracks_expiry' => false,
                        'is_active' => true,
                    ]
                );
                if ((float) $item->current_stock < $k['reorder'] * 2) {
                    $invSvc->recordMovement(
                        $item,
                        'purchase_in',
                        $k['open'],
                        $k['cost'],
                        null,
                        null,
                        null,
                        null,
                        'Monthly Kitchen Pantry Stock Replenishment'
                    );
                    $item->refresh();
                }
                $kitchenItems[] = $item;
            }

            // 3. Seed 100 realistic clients for this centre (idempotent via firstOrCreate)
            $freeBeds = RoomBed::where('centre_id', $centre->id)->where('status', 'available')->orderBy('id')->get()->values();
            $bedCursor = 0;

            $activeAdmissions = collect();
            $monthlyFee = $centre->tier === 'vip' ? 1200000 : 500000;

            for ($i = 1; $i <= 100; $i++) {
                $isFemale = $centre->tier === 'standard_women' || ($centre->tier === 'vip' && $i % 3 === 0);
                $fName = $isFemale
                    ? $femaleFirst[($i + $centre->id * 7) % count($femaleFirst)]
                    : $maleFirst[($i + $centre->id * 5) % count($maleFirst)];
                $lName = $lastNames[($i * 3 + $centre->id * 11) % count($lastNames)];
                $fullName = "{$fName} {$lName}";
                $code = sprintf('SIM-%s-%03d', $centre->code, $i);
                $subProfile = $substances[($i + $centre->id) % count($substances)];

                $status = $i <= 85 ? 'admitted' : ($i <= 95 ? 'discharged' : 'opd_intake');

                $client = Client::firstOrCreate(
                    ['client_code' => $code],
                    [
                        'first_name' => $fName,
                        'last_name' => $lName,
                        'full_name' => $fullName,
                        'gender' => $isFemale ? 'Female' : 'Male',
                        'dob' => now()->subYears(20 + ($i % 28))->subDays($i * 3)->toDateString(),
                        'phone' => sprintf('+255 7%02d %03d %03d', 10 + ($centre->id * 10) + ($i % 9), 100 + $i, 200 + ($i * 3 % 700)),
                        'region' => $regions[($i + $centre->id) % count($regions)],
                        'tribe' => $tribes[($i * 2 + $centre->id) % count($tribes)],
                        'substance_profile' => $subProfile,
                        'primary_substance' => $subProfile[0]['name'] ?? 'Alcohol',
                        'status' => $status,
                    ]
                );

                ClientGuardian::firstOrCreate(
                    ['client_id' => $client->id, 'is_primary' => true],
                    [
                        'full_name' => ($isFemale ? 'Bi. ' : 'Mzee ').$lastNames[($i + 5) % count($lastNames)],
                        'relationship' => $i % 2 === 0 ? 'Parent' : 'Sibling',
                        'role_type' => $i % 3 === 0 ? 'both' : 'next_of_kin',
                        'phone' => sprintf('+255 6%02d %03d %03d', 50 + ($i % 30), 300 + $i, 400 + ($i % 500)),
                    ]
                );

                if ($status === 'admitted') {
                    $bed = $freeBeds->get($bedCursor++);
                    $daysAgo = match (true) {
                        $i <= 12 => 2 + ($i % 10),         // Detox <= 14d
                        $i <= 55 => 15 + ($i % 70),        // Probation <= 90d
                        default => 92 + ($i % 65),         // Post-90d
                    };
                    $admittedAt = now()->subDays($daysAgo);

                    $adm = Admission::firstOrCreate(
                        ['client_id' => $client->id, 'centre_id' => $centre->id, 'admission_status' => 'active'],
                        [
                            'admission_code' => sprintf('ADM-%s-%04d', $centre->code, $i),
                            'bed_id' => $bed?->id,
                            'admitted_at' => $admittedAt,
                            'planned_months' => 6,
                            'expected_discharge_at' => $admittedAt->copy()->addMonths(6),
                            'probation_ends_at' => $admittedAt->copy()->addDays(90),
                            'caution_money_amount' => 100000,
                            'caution_money_status' => 'held',
                            'medical_certificate_submitted' => true,
                            'admitted_by' => $supervisor->id,
                        ]
                    );

                    if ($bed) {
                        $bed->update(['status' => 'occupied']);
                    }
                    $activeAdmissions->push($adm);

                    // Billing Invoice + Payment (60% paid, 25% partial, 15% unpaid)
                    $inv = $billSvc->getOrCreateOpenInvoice($client, $centre->id, null, 'family', $period);
                    $billSvc->postBillItem($client, $centre->id, "Monthly Residential Care ({$period})", 1, $monthlyFee, 'admission_cycle', $adm->id, null, $inv);

                    if ($i <= 51) {
                        $billSvc->recordPayment($client, $centre->id, $monthlyFee, $i % 3 === 0 ? 'bank' : 'mpesa', $client->full_name, $inv, 'TXN-'.strtoupper(Str::random(6)));
                    } elseif ($i <= 72) {
                        $billSvc->recordPayment($client, $centre->id, $monthlyFee * 0.5, 'mpesa', $client->full_name, $inv, 'TXN-'.strtoupper(Str::random(6)));
                    }

                    // Pocket Money for 25 residents per centre
                    if ($i <= 25) {
                        ClientPocketTransaction::create([
                            'client_id' => $client->id,
                            'centre_id' => $centre->id,
                            'txn_type' => 'deposit',
                            'amount' => 50000,
                            'balance_after' => 50000,
                            'description' => 'Family pocket money deposit',
                            'recorded_by' => $accountant->id,
                        ]);
                        ClientPocketTransaction::create([
                            'client_id' => $client->id,
                            'centre_id' => $centre->id,
                            'txn_type' => 'spend',
                            'amount' => 12000,
                            'balance_after' => 38000,
                            'description' => 'Toiletries & soap',
                            'recorded_by' => $accountant->id,
                        ]);
                    }
                } elseif ($status === 'discharged') {
                    Admission::firstOrCreate(
                        ['client_id' => $client->id, 'centre_id' => $centre->id, 'admission_status' => 'graduated'],
                        [
                            'admission_code' => sprintf('ADM-%s-G%03d', $centre->code, $i),
                            'admitted_at' => now()->subDays(200),
                            'planned_months' => 6,
                            'actual_discharge_at' => now()->subDays(10 + ($i % 15)),
                            'admitted_by' => $supervisor->id,
                        ]
                    );
                } else {
                    // Pending OPD visit pushed to Doctor Queue
                    OpdConsultation::firstOrCreate(
                        ['visit_no' => sprintf('OPD-%s-%03d', $centre->code, $i)],
                        [
                            'client_id' => $client->id,
                            'centre_id' => $centre->id,
                            'visit_date' => now()->toDateString(),
                            'consultation_status' => 'in_consultation',
                            'billing_clearance_status' => 'paid',
                            'requires_doctor_review' => true,
                            'pushed_to_doctor_at' => now()->subHours($i % 6),
                            'doctor_push_reason' => 'Detox screening & admission clearance needed',
                            'attending_user_id' => $doctor->id,
                        ]
                    );
                }
            }

            // If seeder was re-run, load existing active admissions for this centre
            if ($activeAdmissions->isEmpty()) {
                $activeAdmissions = Admission::where('centre_id', $centre->id)
                    ->where('admission_status', 'active')
                    ->with('client')
                    ->limit(85)
                    ->get();
            }

            // 4. Simulate Prescriptions + MAR + REAL Pharmacy Stock Deduction!
            $rxTarget = $activeAdmissions->take(35);
            foreach ($rxTarget as $idx => $adm) {
                $medItem = $pharmacyItems[$idx % count($pharmacyItems)];
                $rx = Prescription::firstOrCreate(
                    [
                        'centre_id' => $centre->id,
                        'admission_id' => $adm->id,
                        'drug_name' => $medItem->item_name,
                    ],
                    [
                        'client_id' => $adm->client_id,
                        'doctor_id' => $doctor->id,
                        'inventory_item_id' => $medItem->id,
                        'dosage' => '1 '.$medItem->unit,
                        'qty_per_dose' => 1,
                        'route' => 'Oral',
                        'freq_morning' => true,
                        'freq_noon' => $idx % 2 === 0,
                        'freq_evening' => true,
                        'freq_night' => $idx % 3 === 0,
                        'start_date' => now()->subDays(4)->toDateString(),
                        'end_date' => now()->addDays(10)->toDateString(),
                        'instructions' => 'Take after meals with water',
                        'status' => 'active',
                    ]
                );

                // Administer yesterday morning/evening + today morning (deducting real pharmacy stock!)
                $marSchedule = [
                    [now()->subDay()->toDateString(), 'morning'],
                    [now()->subDay()->toDateString(), 'evening'],
                    [$today, 'morning'],
                ];
                foreach ($marSchedule as [$mDate, $mSlot]) {
                    $exists = MedicationAdministration::where('prescription_id', $rx->id)
                        ->whereDate('scheduled_date', $mDate)
                        ->where('slot', $mSlot)
                        ->exists();
                    if (! $exists) {
                        $medItem->refresh();
                        $deducted = false;
                        if ((float) $medItem->current_stock >= 1) {
                            $invSvc->recordMovement(
                                $medItem,
                                'clinical_issue_out',
                                1,
                                null,
                                null,
                                null,
                                null,
                                null,
                                "MAR {$mSlot} ({$adm->client->client_code})"
                            );
                            $deducted = true;
                        }

                        MedicationAdministration::create([
                            'centre_id' => $centre->id,
                            'admission_id' => $adm->id,
                            'prescription_id' => $rx->id,
                            'client_id' => $adm->client_id,
                            'scheduled_date' => $mDate,
                            'slot' => $mSlot,
                            'status' => 'given',
                            'stock_deducted' => $deducted,
                            'administered_at' => now()->subHours(2),
                            'nurse_id' => $nurse->id,
                            'note' => 'Taken cleanly under supervision',
                        ]);
                    }
                }
            }

            // 5. Simulate Nursing Vitals (including High CIWA Detox cases)
            foreach ($activeAdmissions->take(30) as $idx => $adm) {
                if (! NursingVital::where('admission_id', $adm->id)->exists()) {
                    $ciwa = $idx < 6 ? 13 + ($idx % 6) : 2 + ($idx % 6);
                    NursingVital::create([
                        'centre_id' => $centre->id,
                        'admission_id' => $adm->id,
                        'client_id' => $adm->client_id,
                        'nurse_id' => $nurse->id,
                        'recorded_at' => now()->subHours($idx % 8),
                        'bp_systolic' => 115 + ($idx % 25),
                        'bp_diastolic' => 72 + ($idx % 15),
                        'pulse' => 68 + ($idx % 24),
                        'temp_c' => 36.5 + (($idx % 8) * 0.1),
                        'weight_kg' => 58 + ($idx % 25),
                        'withdrawal_score' => $ciwa,
                        'nursing_note' => $ciwa >= 12 ? 'Moderate-severe withdrawal tremor; monitoring closely' : 'Stable vitals',
                    ]);
                }
            }

            // 6. Doctor Consultations, Labs & PIMIFO Assessments / ITPs
            foreach ($activeAdmissions->take(20) as $idx => $adm) {
                if (! MedicalConsultation::where('admission_id', $adm->id)->exists()) {
                    MedicalConsultation::create([
                        'centre_id' => $centre->id,
                        'admission_id' => $adm->id,
                        'client_id' => $adm->client_id,
                        'doctor_id' => $doctor->id,
                        'consulted_at' => now()->subDays($idx % 5),
                        'chief_complaint' => 'Routine residential medical review & sleep evaluation',
                        'clinical_findings' => 'Alert, oriented, cooperative, hydration adequate',
                        'diagnosis' => 'Substance Use Disorder — in residential stabilization',
                        'treatment_plan' => 'Continue Thiamine, nutrition support, and daily group therapy',
                        'parent_safe_note' => 'Client is stable and progressing well in recovery.',
                    ]);
                }

                if (! ClinicalLabRecord::where('admission_id', $adm->id)->exists()) {
                    ClinicalLabRecord::create([
                        'centre_id' => $centre->id,
                        'admission_id' => $adm->id,
                        'client_id' => $adm->client_id,
                        'test_type' => $idx % 2 === 0 ? 'urine_drug_screen' : 'hiv_rapid',
                        'facility_name' => 'SHMS Partner Lab',
                        'tested_at' => now()->subDays(2)->toDateString(),
                        'result_summary' => $idx % 2 === 0 ? 'Negative (Clean)' : 'Non-Reactive',
                        'is_confidential' => true,
                        'uploaded_by' => $doctor->id,
                    ]);
                }

                if (! ClientAssessment::where('client_id', $adm->client_id)->exists()) {
                    ClientAssessment::create([
                        'client_id' => $adm->client_id,
                        'admission_id' => $adm->id,
                        'centre_id' => $centre->id,
                        'presenting_problem' => 'Chronic substance dependence seeking 6-month structured residential rehabilitation.',
                        'insight_level' => 'partial',
                        'accepts_treatment' => true,
                        'readiness_stage' => 'action',
                        'withdrawal_risk_level' => $idx < 4 ? 'high' : ($idx < 10 ? 'moderate' : 'low'),
                    ]);

                    ClientScreeningScore::create([
                        'client_id' => $adm->client_id,
                        'admission_id' => $adm->id,
                        'centre_id' => $centre->id,
                        'tool_code' => $idx % 2 === 0 ? 'ASSIST' : 'AUDIT',
                        'score' => 14 + ($idx % 18),
                        'interpretation' => $idx < 4 ? 'High Risk' : 'Moderate Risk',
                        'screened_at' => now()->subDays(3)->toDateString(),
                        'recorded_by' => $psych->id,
                    ]);

                    TreatmentPlan::create([
                        'client_id' => $adm->client_id,
                        'admission_id' => $adm->id,
                        'centre_id' => $centre->id,
                        'recommended_duration' => '6 months',
                        'start_date' => $adm->admitted_at->toDateString(),
                        'review_date' => now()->addDays(30)->toDateString(),
                        'lead_clinician_id' => $counsellor->id,
                        'final_approved_at' => $idx < 12 ? now()->subDay() : null,
                        'created_by' => $counsellor->id,
                    ]);
                }
            }

            // 7. House Ops: Morning Roll Call, Group Sessions, Visitors, Incidents, Handover
            foreach ($activeAdmissions as $idx => $adm) {
                DailyRollCall::firstOrCreate(
                    [
                        'centre_id' => $centre->id,
                        'admission_id' => $adm->id,
                        'roll_date' => $today,
                        'shift' => 'morning',
                    ],
                    [
                        'client_id' => $adm->client_id,
                        'status' => match (true) {
                            $idx === 0 => 'sick',
                            $idx === 1 => 'hospital',
                            $idx === 2 => 'authorized_leave',
                            default => 'present',
                        },
                        'recorded_by' => $supervisor->id,
                    ]
                );
            }

            if (ProgramSession::where('centre_id', $centre->id)->whereDate('session_date', $today)->doesntExist()) {
                $ps = ProgramSession::create([
                    'centre_id' => $centre->id,
                    'session_type' => 'aa_na_meeting',
                    'topic' => 'Step 1: Honesty & Relapse Triggers',
                    'facilitator_name' => $counsellor->name,
                    'session_date' => $today,
                    'start_time' => '09:30',
                    'end_time' => '11:00',
                    'summary_notes' => 'High engagement across all peer groups.',
                ]);
                foreach ($activeAdmissions->take(60) as $adm) {
                    SessionAttendance::create([
                        'program_session_id' => $ps->id,
                        'admission_id' => $adm->id,
                        'client_id' => $adm->client_id,
                        'attended' => true,
                        'participation_level' => 'active',
                    ]);
                }
            }

            // Kitchen Meals (Breakfast & Lunch logged today + real pantry stock deductions!)
            $mealsToday = [
                ['slot' => 'breakfast', 'menu' => 'Uji wa Lishe, Chai ya Maziwa & Mandazi', 'diet' => 'Low sugar tea for 4 diabetic residents'],
                ['slot' => 'lunch', 'menu' => 'Wali Maharage, Mboga za Majani & Matunda', 'diet' => 'Soft diet for 3 detox residents'],
            ];
            foreach ($mealsToday as $m) {
                $created = DailyMealLog::firstOrCreate(
                    ['centre_id' => $centre->id, 'meal_date' => $today, 'meal_slot' => $m['slot']],
                    [
                        'menu_description' => $m['menu'],
                        'portions_served' => $activeAdmissions->count(),
                        'special_diet_notes' => $m['diet'],
                        'logged_by' => $cook->id,
                    ]
                );
                if ($created->wasRecentlyCreated && count($kitchenItems) >= 4) {
                    $deductMap = [0 => 22, 1 => 12, 2 => 18, 3 => 5];
                    foreach ($deductMap as $kIdx => $qty) {
                        $ki = $kitchenItems[$kIdx]->refresh();
                        if ((float) $ki->current_stock >= $qty) {
                            $invSvc->recordMovement($ki, 'meal_issue_out', $qty, null, null, null, null, null, "Kitchen {$m['slot']} ({$activeAdmissions->count()} portions)");
                        }
                    }
                }
            }

            // Visitors, Incidents & Handover
            if (ResidentVisitPass::where('centre_id', $centre->id)->count() < 3 && $activeAdmissions->count() >= 3) {
                foreach ($activeAdmissions->take(3) as $vIdx => $adm) {
                    ResidentVisitPass::create([
                        'centre_id' => $centre->id,
                        'client_id' => $adm->client_id,
                        'admission_id' => $adm->id,
                        'entry_type' => $vIdx === 0 ? 'family_visit' : 'medical_escort',
                        'visitor_or_escort_name' => 'Family Guardian '.($vIdx + 1),
                        'relationship' => 'Parent',
                        'phone' => '+255 712 445 00'.$vIdx,
                        'contraband_cleared' => true,
                        'is_overnight' => false,
                        'started_at' => now()->subHours(1),
                    ]);
                }
            }

            DailyCentreHandover::firstOrCreate(
                ['centre_id' => $centre->id, 'log_date' => $today],
                [
                    'summary_notes' => 'All '.$activeAdmissions->count().' residents accounted for. Morning MAR & meals completed on schedule.',
                    'urgent_flags' => 'Monitor 6 detox residents on CIWA protocol overnight.',
                    'submitted_by' => $supervisor->id,
                ]
            );

            // Expense Requisitions (Submitted + Disbursed)
            if (ExpenseRequisition::where('centre_id', $centre->id)->where('req_no', 'like', "SIM-REQ-{$centre->code}-%")->doesntExist()) {
                $req1 = ExpenseRequisition::create([
                    'req_no' => "SIM-REQ-{$centre->code}-01",
                    'centre_id' => $centre->id,
                    'requested_by' => $supervisor->id,
                    'category' => 'kitchen_food',
                    'title' => 'Fresh Vegetables, Fruits & Cooking Gas Refill',
                    'justification' => 'Weekly kitchen supply for '.$activeAdmissions->count().' active residents',
                    'estimated_total' => 450000,
                    'status' => 'submitted',
                ]);
                ExpenseRequisitionItem::create([
                    'requisition_id' => $req1->id,
                    'item_name' => 'Cooking Gas Cylinders + Fresh Produce',
                    'quantity' => 1,
                    'unit_price' => 450000,
                    'line_total' => 450000,
                ]);

                $req2 = ExpenseRequisition::create([
                    'req_no' => "SIM-REQ-{$centre->code}-02",
                    'centre_id' => $centre->id,
                    'requested_by' => $supervisor->id,
                    'category' => 'utilities',
                    'title' => 'LUKU Electricity & Water Bill',
                    'justification' => 'Monthly centre utility recharge',
                    'estimated_total' => 280000,
                    'approved_total' => 280000,
                    'status' => 'disbursed',
                    'approved_by' => $director->id,
                    'approved_at' => now()->subHours(10),
                ]);
                ExpenseRequisitionItem::create([
                    'requisition_id' => $req2->id,
                    'item_name' => 'LUKU Tokens + Water',
                    'quantity' => 1,
                    'unit_price' => 280000,
                    'line_total' => 280000,
                ]);
                ExpenseDisbursement::create([
                    'requisition_id' => $req2->id,
                    'custodian_user_id' => $supervisor->id,
                    'disbursed_by' => $accountant->id,
                    'disbursed_amount' => 280000,
                    'channel' => 'mpesa',
                    'transaction_ref' => 'MPESA-'.strtoupper(Str::random(6)),
                    'disbursed_at' => now()->subHours(10),
                    'retirement_due_at' => now()->addHours(62),
                ]);
            }
        }
    }
}
