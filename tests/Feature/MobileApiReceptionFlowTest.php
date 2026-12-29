<?php

namespace Tests\Feature;

use App\Models\AdmissionIntake;
use App\Models\Centre;
use App\Models\RoomBed;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileApiReceptionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_reception_workspace_inquiry_conversion_draft_and_clinical_handover(): void
    {
        $centre = Centre::firstOrFail();
        $director = User::where('email', 'director@shms.local')->firstOrFail();

        $token = $director->createToken('test-mobile')->plainTextToken;

        // 1. Workspace loads centres, lookups & KPIs
        $ws = $this->withToken($token)->getJson('/api/v1/reception/workspace');
        $ws->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['kpis', 'centres', 'lookups' => ['regions', 'substances', 'relationships'], 'intakes', 'inquiries']);
        $this->assertNotEmpty($ws->json('centres'));

        // 2. Log a new Inquiry
        $inqResp = $this->withToken($token)->postJson('/api/v1/reception/inquiries', [
            'centre_id' => $centre->id,
            'caller_name' => 'Mama Juma',
            'caller_phone' => '+255712345678',
            'relationship' => 'Mother',
            'channel' => 'phone',
            'client_alias' => 'Juma M.',
            'substance_concern' => 'Alcohol',
            'notes' => 'Bringing son tomorrow morning.',
        ]);
        $inqResp->assertCreated()->assertJsonPath('ok', true);
        $inquiryId = (int) $inqResp->json('id');

        // 3. Receive Client (Save Draft from Inquiry)
        $draftResp = $this->withToken($token)->postJson('/api/v1/reception/intakes', [
            'submit_action' => 'draft',
            'centre_id' => $centre->id,
            'inquiry_id' => $inquiryId,
            'first_name' => 'Juma',
            'middle_name' => 'Hassan',
            'last_name' => 'Mushi',
            'gender' => 'Male',
            'phone' => '+255713000111',
            'region' => 'Dar es Salaam',
            'arrival_mode' => 'with_guardian',
            'guardian_name' => 'Mama Juma',
            'guardian_relationship' => 'Mother',
            'guardian_phone' => '+255712345678',
            'primary_substance' => 'Alcohol',
            'reason_for_rehab' => 'Family requested 90-day recovery program.',
        ]);
        $draftResp->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('intake_stage', AdmissionIntake::STAGE_DRAFT);
        $intakeId = (int) $draftResp->json('id');

        // 4. Resume Draft and Hand Over to Clinical Team
        $handoverResp = $this->withToken($token)->putJson("/api/v1/reception/intakes/{$intakeId}", [
            'submit_action' => 'handover',
            'centre_id' => $centre->id,
            'arrival_mode' => 'with_guardian',
            'primary_substance' => 'Alcohol',
            'reason_for_rehab' => 'Confirmed residential recovery arrival with guardian.',
            'guardian_name' => 'Mama Juma',
            'guardian_relationship' => 'Mother',
            'guardian_phone' => '+255712345678',
        ]);
        $handoverResp->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('intake_stage', AdmissionIntake::STAGE_AWAITING_CLINICAL);

        // 5. Inspect Intake Detail & Duplicate Search
        $detail = $this->withToken($token)->getJson("/api/v1/reception/intakes/{$intakeId}");
        $detail->assertOk()
            ->assertJsonPath('intake.client_name', 'Juma Hassan Mushi')
            ->assertJsonPath('intake.guardian.full_name', 'Mama Juma')
            ->assertJsonPath('intake.permissions.can_edit', false);

        $search = $this->withToken($token)->getJson('/api/v1/reception/clients/search?q=Mushi');
        $search->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(1, 'clients');
    }

    public function test_reception_emergency_arrival_flags_crisis_immediately(): void
    {
        $centre = Centre::firstOrFail();
        $director = User::where('email', 'director@shms.local')->firstOrFail();

        $token = $director->createToken('test-mobile')->plainTextToken;

        $resp = $this->withToken($token)->postJson('/api/v1/reception/intakes', [
            'submit_action' => 'emergency',
            'centre_id' => $centre->id,
            'first_name' => 'Neema',
            'last_name' => 'Kileo',
            'gender' => 'Female',
            'arrival_mode' => 'with_guardian',
            'guardian_name' => 'Joseph Kileo',
            'guardian_phone' => '+255754000999',
            'emergency_notes' => 'Severe acute withdrawal symptoms on arrival.',
        ]);

        $resp->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('intake_stage', AdmissionIntake::STAGE_EMERGENCY_HOLD);
    }

    public function test_full_six_stage_pipeline_from_reception_through_doctor_finance_to_bed_admission(): void
    {
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $centre = $doctor->centres()->first() ?? Centre::firstOrFail();
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $bed = RoomBed::where('centre_id', $centre->id)->where('status', 'available')->firstOrFail();

        $dirToken = $director->createToken('pipe-dir')->plainTextToken;
        $docToken = $doctor->createToken('pipe-doc')->plainTextToken;

        // Stage 1: Reception creates intake & hands over to Clinical
        $intakeResp = $this->withToken($dirToken)->postJson('/api/v1/reception/intakes', [
            'submit_action' => 'handover',
            'centre_id' => $centre->id,
            'first_name' => 'Nickson',
            'middle_name' => 'Gasper',
            'last_name' => 'Mmary',
            'gender' => 'Male',
            'phone' => '0685215302',
            'arrival_mode' => 'with_guardian',
            'primary_substance' => 'Alcohol',
            'reason_for_rehab' => 'Voluntary 90-day recovery admission.',
            'guardian_name' => 'John Aule',
            'guardian_relationship' => 'Father',
            'guardian_phone' => '0714666390',
        ]);
        $intakeResp->assertCreated()->assertJsonPath('intake_stage', AdmissionIntake::STAGE_AWAITING_CLINICAL);
        $intakeId = (int) $intakeResp->json('id');

        app('auth')->forgetGuards();

        // Stage 2: Doctor sees Nickson in Clinical incoming_arrivals & submits Section R Medical Clearance
        $clinOverview = $this->withToken($docToken)->getJson('/api/v1/clinical/overview');
        $clinOverview->assertOk();
        $arrivalIds = collect($clinOverview->json('incoming_arrivals'))->pluck('id')->all();
        $this->assertContains($intakeId, $arrivalIds);

        $this->withToken($docToken)->postJson("/api/v1/clinical/intakes/{$intakeId}/section-r", [
            'submit_mode' => 'finalize',
            'clearance_status' => 'cleared',
            'clearance_summary' => 'Medically stable and cleared for residential program.',
            'withdrawal_risk_level' => 'mild',
            'bp_systolic' => 122,
            'bp_diastolic' => 78,
            'pulse' => 74,
            'temp_c' => 36.7,
        ])->assertOk()->assertJsonPath('ok', true);

        app('auth')->forgetGuards();

        // Stage 3 & 4: GM Final Decision = Approved -> approved_awaiting_finance
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $mgrToken = $manager->createToken('pipe-mgr')->plainTextToken;
        $this->withToken($mgrToken)->postJson("/api/v1/reception/intakes/{$intakeId}/decide", [
            'decision_status' => 'approved',
            'decision_reason' => 'Approved for residential stay.',
        ])->assertOk()->assertJsonPath('ok', true);

        app('auth')->forgetGuards();

        // Stage 5: Cashier sees intake in pending_finance_intakes & sets up billing agreement + payment plan
        $cashierOverview = $this->withToken($dirToken)->getJson('/api/v1/cashier/overview');
        $cashierOverview->assertOk();
        $pendingIds = collect($cashierOverview->json('pending_finance_intakes'))->pluck('id')->all();
        $this->assertContains($intakeId, $pendingIds);

        $this->withToken($dirToken)->postJson("/api/v1/cashier/intakes/{$intakeId}/setup-billing", [
            'payer_mode' => 'family',
            'monthly_agreed_fee' => 600000,
            'initial_payment_amount' => 700000,
            'payment_method' => 'mpesa',
            'payer_name' => 'John Aule',
            'agreement_notes' => 'Full initial kit + month 1 paid via M-Pesa.',
        ])->assertCreated()->assertJsonPath('intake_stage', AdmissionIntake::STAGE_READY_FOR_BED);

        // Stage 6: Admissions assigns bed -> ADMITTED
        $ready = $this->withToken($dirToken)->getJson('/api/v1/admissions/ready');
        $ready->assertOk();
        $this->assertContains($intakeId, collect($ready->json('ready_intakes'))->pluck('id')->all());

        $this->withToken($dirToken)->postJson('/api/v1/admissions/assign-bed', [
            'admission_intake_id' => $intakeId,
            'bed_id' => $bed->id,
            'planned_months' => 3,
        ])->assertCreated()->assertJsonPath('ok', true);

        $this->assertEquals(AdmissionIntake::STAGE_ADMITTED, AdmissionIntake::findOrFail($intakeId)->intake_stage);
    }
}
