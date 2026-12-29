<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileApiPhaseTwoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_clients_directory_client_360_option_a_and_reception_inquiries(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $client = Client::whereHas('activeAdmission')->firstOrFail();

        // 1. Director sees clients list & Client 360 WITHOUT clinical PHI (Option A)
        $dirToken = $director->createToken('dir-p2')->plainTextToken;
        $this->withToken($dirToken)
            ->getJson('/api/v1/clients')
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->withToken($dirToken)
            ->getJson("/api/v1/clients/{$client->id}")
            ->assertOk()
            ->assertJsonPath('client.clinical_summary', null);

        // 2. Doctor sees Client 360 WITH clinical summary
        app('auth')->forgetGuards();
        $docToken = $doctor->createToken('doc-p2')->plainTextToken;
        $this->withToken($docToken)
            ->getJson("/api/v1/clients/{$client->id}")
            ->assertOk()
            ->assertJsonStructure(['client' => ['clinical_summary' => ['primary_substance', 'allergies']]]);

        // 3. Reception inquiry creation works cleanly
        app('auth')->forgetGuards();
        $this->withToken($dirToken)
            ->postJson('/api/v1/reception/inquiries', [
                'caller_name' => 'Mariam Juma',
                'caller_phone' => '+255712345678',
                'relationship' => 'Mother',
                'channel' => 'phone',
                'notes' => 'Asking about Kigamboni intake',
            ])
            ->assertStatus(201)
            ->assertJsonPath('ok', true);

        $this->withToken($dirToken)
            ->getJson('/api/v1/reception/inquiries')
            ->assertOk()
            ->assertJsonFragment(['caller_name' => 'Mariam Juma']);
    }

    public function test_roll_call_handover_and_kitchen_meals_apis(): void
    {
        $supervisor = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $supToken = $supervisor->createToken('sup-p2')->plainTextToken;
        $centreId = $supervisor->accessibleCentreIds()[0];
        $adm = Admission::where('centre_id', $centreId)->where('admission_status', 'active')->firstOrFail();

        // 1. Roll Call GET + POST
        $this->withToken($supToken)
            ->getJson("/api/v1/operations/roll-call?centre_id={$centreId}&shift=morning")
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->withToken($supToken)
            ->postJson('/api/v1/operations/roll-call', [
                'centre_id' => $centreId,
                'roll_date' => '2026-12-29',
                'shift' => 'morning',
                'statuses' => [(string) $adm->id => 'present'],
            ])
            ->assertOk()
            ->assertJsonPath('synced_count', 1);

        // 2. Shift Handover POST + GET
        $this->withToken($supToken)
            ->postJson('/api/v1/operations/handovers', [
                'centre_id' => $centreId,
                'shift_type' => 'day',
                'summary_notes' => 'All residents calm and attended morning group.',
            ])
            ->assertStatus(201);

        $this->withToken($supToken)
            ->getJson('/api/v1/operations/handovers')
            ->assertOk()
            ->assertJsonFragment(['summary_notes' => 'All residents calm and attended morning group.']);

        // 3. Kitchen Meal Log POST + GET
        $this->withToken($supToken)
            ->postJson('/api/v1/operations/meals', [
                'centre_id' => $centreId,
                'meal_slot' => 'lunch',
                'menu_description' => 'Wali Maharage & Mboga',
                'portions_served' => 45,
            ])
            ->assertStatus(201);

        $this->withToken($supToken)
            ->getJson('/api/v1/operations/meals')
            ->assertOk()
            ->assertJsonFragment(['menu_description' => 'Wali Maharage & Mboga']);
    }
}
