<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\Centre;
use App\Models\Client;
use App\Models\RoomBed;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShmsPhaseTwoClientIntakeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_queue_first_reception_and_full_pillimissanah_intake_with_separate_kin_and_sponsor(): void
    {
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $centre = Centre::where('code', 'KIG-ME')->firstOrFail();

        // Default /reception opens Residential Workspace (no arrival intake form dumped)
        $this->actingAs($sup)->get(route('reception.index'))
            ->assertOk()
            ->assertDontSee('name="reason_for_rehab"', false);

        // ?tab=intake maps cleanly to Screen B (New Residential Arrival)
        $this->actingAs($sup)->get(route('reception.index', ['tab' => 'intake']))
            ->assertOk()
            ->assertSee('name="reason_for_rehab"', false);

        // Submit full Pillimissanah 5-step intake payload
        $this->actingAs($sup)->post(route('reception.walk-in'), [
            'centre_id' => $centre->id,
            'first_name' => 'Ramadhani',
            'middle_name' => 'Bakari',
            'last_name' => 'Msuya',
            'alias_name' => 'Rama',
            'gender' => 'Male',
            'dob' => '1997-04-12',
            'phone' => '+255712111222',
            'secondary_phone' => '+255754111222',
            'email' => 'rama@example.com',
            'marital_status' => 'Single',
            'children_count' => 2,
            'profession' => 'Electrician',
            'occupation' => 'Technician',
            'physical_disability' => 'Physically well',
            'caller_name' => 'Halima Msuya',
            'relationship' => 'Mother',
            'caller_phone' => '+255713000111',
            'kin_street' => 'Kibada',
            'kin_district' => 'Kigamboni',
            'has_separate_sponsor' => '1',
            'sponsor_full_name' => 'Eng. Omary Msuya',
            'sponsor_relationship' => 'Uncle',
            'sponsor_phone' => '+255784999888',
            'sponsor_region' => 'Dar es Salaam',
            'substances_used' => ['Alcohol', 'Heroin (Unga)'],
            'primary_substance_choice' => 'Heroin (Unga)',
            'substance_details' => [
                'Heroin (Unga)' => ['route' => 'Smoking / Inhaling', 'onset_age' => '21', 'duration' => '6 yrs'],
                'Alcohol' => ['route' => 'Oral / Drinking', 'onset_age' => '17', 'duration' => '10 yrs'],
            ],
            'substance_frequency' => '3 times daily',
            'substance_dosage' => '2 sachets',
            'prior_treatments' => [
                ['year' => '2024', 'place' => 'Muhimbili MAT', 'treatment' => 'Outpatient Detox', 'clean_time' => '4 months'],
            ],
            'relapse_reason' => 'Peer pressure after returning to old neighborhood',
            'motivation_notes' => 'Rebuild family trust and return to electrical work',
            'criminal_record_flag' => '1',
            'criminal_record_notes' => 'Brief police detention in 2023 (dismissed)',
            'medical_conditions_profile' => [
                'hiv_aids' => 'Negative (2025)',
                'hypertension' => 'Mild',
            ],
            'consultation_fee_amount' => 50000,
            'collect_fee_now' => '1',
            'consent_signed' => '1',
        ])->assertRedirect(route('reception.index'));

        $client = Client::where('full_name', 'Ramadhani Bakari Msuya')->firstOrFail();
        $this->assertEquals('Ramadhani', $client->first_name);
        $this->assertEquals('Bakari', $client->middle_name);
        $this->assertEquals('Msuya', $client->last_name);
        $this->assertEquals(2, $client->children_count);
        $this->assertEquals('Electrician', $client->profession);
        $this->assertTrue($client->criminal_record_flag);
        $this->assertCount(1, $client->prior_treatments);
        $this->assertEquals('Muhimbili MAT', $client->prior_treatments[0]['place']);

        // Verify distinct Next of Kin vs Sponsor rows
        $this->assertEquals(2, $client->guardians()->count());
        $this->assertEquals('Halima Msuya', $client->primaryGuardian->full_name);
        $this->assertEquals('next_of_kin', $client->primaryGuardian->role_type);
        $this->assertEquals('Eng. Omary Msuya', $client->sponsorGuardian->full_name);
        $this->assertEquals('sponsor', $client->sponsorGuardian->role_type);
    }

    public function test_admission_with_90_day_probation_caution_money_and_4_party_contract(): void
    {
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $centre = Centre::where('code', 'KIG-ME')->firstOrFail();
        $bed = RoomBed::where('centre_id', $centre->id)->where('status', 'available')->firstOrFail();

        $this->actingAs($sup)->post(route('admissions.store'), [
            'centre_id' => $centre->id,
            'bed_id' => $bed->id,
            'first_name' => 'Kelvin',
            'last_name' => 'Mwakasege',
            'gender' => 'Male',
            'primary_substance' => 'Alcohol',
            'guardian_name' => 'Grace Mwakasege',
            'guardian_phone' => '+255715888777',
            'admitted_at' => today()->toDateString(),
            'planned_months' => 6,
            'caution_money_amount' => 150000,
            'monthly_agreed_fee' => 500000,
            'generate_initial_bill' => '1',
            'initial_payment_amount' => 150000,
            'payment_method' => 'mpesa',
            'medical_certificate_submitted' => '1',
            'contract_signed' => '1',
            'contract_house_manager' => 'Hassan J.',
            'contract_witness' => 'Ibrahim T.',
            'contract_resident' => 'Kelvin Mwakasege',
            'contract_guardian' => 'Grace Mwakasege',
            'belongings_items' => "iPhone 13 (Held for 90 days)\nNIDA ID",
        ])->assertRedirect();

        $client = Client::where('full_name', 'Kelvin Mwakasege')->firstOrFail();
        $admission = Admission::where('client_id', $client->id)->firstOrFail();

        $this->assertTrue($admission->isInProbation());
        $this->assertEquals(today()->addDays(90)->toDateString(), $admission->probation_ends_at->toDateString());
        $this->assertEquals(150000.0, (float) $admission->caution_money_amount);
        $this->assertEquals('held', $admission->caution_money_status);
        $this->assertTrue($admission->medical_certificate_submitted);
        $this->assertEquals('Ibrahim T.', $admission->contract_signatures['witness']);

        // Refundable caution money is strictly a separate liability in client_caution_deposits (NEVER mixed into invoice revenue)
        $this->assertDatabaseHas('client_caution_deposits', [
            'client_id' => $client->id,
            'required_amount' => 150000,
        ]);
        $this->assertDatabaseMissing('client_bill_items', [
            'client_id' => $client->id,
            'source_type' => 'caution_money',
        ]);

        // Probation filter on Client Directory finds the resident cleanly
        $this->actingAs($sup)->get(route('clients.index', ['status' => 'probation']))
            ->assertOk()
            ->assertSee('Kelvin Mwakasege')
            ->assertSee('Probation 1/90d');
    }
}
