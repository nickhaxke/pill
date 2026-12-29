<?php

namespace Tests\Feature;

use App\Models\AdmissionIntake;
use App\Models\Centre;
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
}
