<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientAssessment;
use App\Models\TreatmentPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShmsPhaseThreePimifoChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pimifo_triage_mse_suicide_alert_screening_scores_itp_and_5_role_approvals(): void
    {
        $client = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $psych = User::where('email', 'psych@shms.local')->firstOrFail();
        $counsellor = User::where('email', 'counsellor@shms.local')->firstOrFail();
        $houseMgr = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $progMgr = User::where('email', 'program@shms.local')->firstOrFail();
        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();

        // 1. Counsellor cannot issue Doctor medical clearance decision
        $this->actingAs($counsellor)->post(route('clients.pimifo.assessment.save', $client), [
            'section_group' => 'triage',
            'height_cm' => 175,
            'weight_kg' => 70,
            'medical_clearance_decision' => 'cleared',
        ])->assertForbidden();

        // 2. Doctor records baseline triage + withdrawal risk + medical clearance
        $this->actingAs($doctor)->post(route('clients.pimifo.assessment.save', $client), [
            'section_group' => 'triage',
            'withdrawal_symptoms_present' => '1',
            'height_cm' => 175,
            'weight_kg' => 70,
            'spo2' => 98,
            'respiratory_rate' => 18,
            'withdrawal_symptoms' => ['Tremors', 'Sweating'],
            'withdrawal_risk_level' => 'high',
            'medical_clearance_decision' => 'detox_supervision',
            'medical_officer_comments' => 'Monitor CIWA-Ar every 4 hours during detox.',
        ])->assertRedirect();

        $assessment = ClientAssessment::where('client_id', $client->id)->firstOrFail();
        $this->assertEquals(22.9, (float) $assessment->bmi);
        $this->assertEquals('detox_supervision', $assessment->medical_clearance_decision);

        // 3. Psychologist records MSE & Urgent Suicide Safety Plan -> triggers critical alert & banner badge
        $this->actingAs($psych)->post(route('clients.pimifo.assessment.save', $client), [
            'section_group' => 'mental_safety',
            'mental_section' => '1',
            'mental_health_flags' => ['Depression', 'Insomnia'],
            'mse_profile' => [
                'appearance' => 'Clean',
                'mood' => 'Depressed',
                'orientation' => 'x3 Intact',
                'insight' => 'Partial',
            ],
            'suicide_risk_level' => 'high_urgent',
            'suicide_ideation_now' => '1',
            'safety_plan' => [
                'warning_signs' => 'Social isolation and severe insomnia',
                'coping_strategies' => 'Immediate 1-on-1 check-in with night supervisor',
                'support_contacts' => 'Mother (Mama Juma)',
                'safety_actions' => 'Remove sharps and assign supervised dorm bed',
                'emergency_referral' => 'Muhimbili Psychiatric Emergency Unit',
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('system_notifications', [
            'category' => 'suicide_risk_alert',
            'severity' => 'critical',
        ]);

        // Sticky EMR Banner displays HIGH SUICIDE RISK & WITHDRAWAL: HIGH
        $this->actingAs($counsellor)->get(route('clients.show', ['client' => $client->id, 'tab' => 'assessment']))
            ->assertOk()
            ->assertSee('HIGH SUICIDE RISK')
            ->assertSee('WITHDRAWAL: HIGH')
            ->assertSee('Muhimbili Psychiatric Emergency Unit');

        // 4. Counsellor logs Psychosocial assessment + Standardized AUDIT & CIWA-Ar scores
        $this->actingAs($counsellor)->post(route('clients.pimifo.assessment.save', $client), [
            'section_group' => 'psychosocial',
            'behavioural_section' => '1',
            'psychosocial_section' => '1',
            'referred_by' => 'Family',
            'insight_level' => 'partial',
            'readiness_stage' => 'ready',
            'presenting_problem' => 'Escalating alcohol & sports betting dependence',
            'behavioural_addictions' => ['Gambling / Betting'],
            'relapse_triggers' => ['Stress', 'Peers'],
            'social_needs' => ['Family Counselling', 'Life Skills'],
            'clinical_impression' => 'Co-occurring alcohol dependence and gambling disorder',
            'consent_confirmed' => '1',
        ])->assertRedirect();

        $this->actingAs($counsellor)->post(route('clients.pimifo.scores.store', $client), [
            'tool_code' => 'AUDIT',
            'screened_at' => today()->toDateString(),
            'score' => '26 / 40',
            'interpretation' => 'High Alcohol Dependence',
            'action_plan' => 'Residential 90-day program + CBT',
        ])->assertRedirect();

        $this->assertDatabaseHas('client_screening_scores', [
            'client_id' => $client->id,
            'tool_code' => 'AUDIT',
            'score' => '26 / 40',
        ]);

        // 5. Counsellor authors 6-Domain ITP, Outcome Scores & Discharge Plan
        $this->actingAs($counsellor)->post(route('clients.pimifo.itp.save', $client), [
            'plan_section' => 'all',
            'services_present' => '1',
            'recommended_duration' => '6 Months',
            'services_selected' => ['CBT', 'NA/AA 12 Steps', 'Family Therapy', 'Relapse Prevention'],
            'domain_goals' => [
                'medical' => ['goal' => 'Safe alcohol detox', 'strategy' => 'Daily vitals & thiamine'],
                'recovery' => ['goal' => '90 meetings in 90 days', 'strategy' => 'Daily NA/AA attendance'],
            ],
            'outcome_measurements' => [
                'cravings' => ['baseline' => '1', 'review' => '4'],
                'motivation' => ['baseline' => '2', 'review' => '5'],
            ],
            'discharge_plan' => [
                'departure_reason' => 'Completed Program',
                'na_aa_plan' => 'Attend Kigamboni NA home group 4x/week',
                'relapse_prevention_plan' => 'Avoid betting shops and carry sponsor emergency card',
            ],
        ])->assertRedirect();

        // 6. All 5 Multi-Disciplinary Professionals sign off in 1 click each
        foreach ([$counsellor, $psych, $doctor, $houseMgr, $progMgr] as $signer) {
            $this->actingAs($signer)->post(route('clients.pimifo.approve', $client))->assertRedirect();
        }

        $plan = TreatmentPlan::where('client_id', $client->id)->firstOrFail();
        $this->assertEquals(5, $plan->signedCount());
        $this->assertNotNull($plan->final_approved_at);

        // 7. Accountant is strictly blocked from PIMIFO clinical tabs and endpoints
        $this->actingAs($accountant)->get(route('clients.show', ['client' => $client->id, 'tab' => 'assessment']))->assertForbidden();
        $this->actingAs($accountant)->get(route('clients.show', ['client' => $client->id, 'tab' => 'itp']))->assertForbidden();
        $this->actingAs($accountant)->post(route('clients.pimifo.approve', $client))->assertForbidden();
    }
}
