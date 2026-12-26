<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientAssessment;
use App\Models\ClientScreeningScore;
use App\Models\TreatmentPlan;
use App\Services\AlertService;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CentreScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientPimifoController extends Controller
{
    public function saveAssessment(Request $request, Client $client, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->canViewClinicalChart($user), 403, 'PIMIFO clinical assessment is restricted to authorized clinical staff.');

        $centreId = $client->currentCentreId();
        $authz->assertClinicalCentreScope($user, $centreId);

        $data = $request->validate([
            'section_group' => ['nullable', 'string', 'max:40'],
            'referred_by' => ['nullable', 'string', 'max:60'],
            'presenting_problem' => ['nullable', 'string'],
            'insight_level' => ['nullable', 'in:yes,partial,no'],
            'accepts_treatment' => ['nullable', 'in:yes,no,unsure'],
            'treatment_expectations' => ['nullable', 'string'],
            'readiness_stage' => ['nullable', 'string', 'max:40'],
            'behavioural_addictions' => ['nullable', 'array'],
            'behavioural_addictions.*' => ['string', 'max:60'],
            'behavioural_notes' => ['nullable', 'string'],
            'withdrawal_symptoms' => ['nullable', 'array'],
            'withdrawal_symptoms.*' => ['string', 'max:60'],
            'severe_withdrawal_history' => ['nullable', 'boolean'],
            'overdose_history' => ['nullable', 'boolean'],
            'withdrawal_risk_level' => ['nullable', 'in:low,moderate,high,severe'],
            'needle_sharing_history' => ['nullable', 'boolean'],
            'height_cm' => ['nullable', 'numeric', 'min:50', 'max:260'],
            'weight_kg' => ['nullable', 'numeric', 'min:15', 'max:350'],
            'spo2' => ['nullable', 'integer', 'min:40', 'max:100'],
            'respiratory_rate' => ['nullable', 'integer', 'min:5', 'max:80'],
            'medical_clearance_decision' => ['nullable', 'in:pending,cleared,detox_supervision,special_observation,hospital_referral,further_assessment'],
            'medical_officer_comments' => ['nullable', 'string'],
            'mental_health_flags' => ['nullable', 'array'],
            'mental_health_flags.*' => ['string', 'max:60'],
            'mse_profile' => ['nullable', 'array'],
            'mse_clinician_notes' => ['nullable', 'string'],
            'suicide_risk_level' => ['nullable', 'in:none,monitor,high_urgent,incomplete'],
            'suicide_ideation_now' => ['nullable', 'boolean'],
            'suicide_plan_now' => ['nullable', 'boolean'],
            'past_suicide_attempt' => ['nullable', 'boolean'],
            'safety_plan' => ['nullable', 'array'],
            'trauma_flags' => ['nullable', 'array'],
            'trauma_flags.*' => ['string', 'max:60'],
            'family_therapy_contact' => ['nullable', 'string', 'max:191'],
            'family_support_level' => ['nullable', 'string', 'max:80'],
            'social_needs' => ['nullable', 'array'],
            'social_needs.*' => ['string', 'max:60'],
            'relapse_triggers' => ['nullable', 'array'],
            'relapse_triggers.*' => ['string', 'max:60'],
            'coping_and_prevention_notes' => ['nullable', 'string'],
            'clinical_impression' => ['nullable', 'string'],
            'specialist_referral' => ['nullable', 'string', 'max:60'],
            'consent_confirmed' => ['nullable', 'boolean'],
        ]);

        $activeAdmission = $client->activeAdmission ?? $client->latestAdmission;
        $assessment = ClientAssessment::firstOrNew(['client_id' => $client->id]);
        if (! $assessment->exists) {
            $assessment->assessed_by = $user->id;
        }
        $assessment->admission_id = $activeAdmission?->id ?? $assessment->admission_id;
        $assessment->centre_id = $centreId ?? $assessment->centre_id;
        $assessment->updated_by = $user->id;

        $group = $data['section_group'] ?? 'all';

        if (in_array($group, ['all', 'triage'], true)) {
            $height = array_key_exists('height_cm', $data) && $data['height_cm'] !== null ? (float) $data['height_cm'] : $assessment->height_cm;
            $weight = array_key_exists('weight_kg', $data) && $data['weight_kg'] !== null ? (float) $data['weight_kg'] : $assessment->weight_kg;
            $bmi = ($height && $weight && $height > 0) ? round($weight / (($height / 100) ** 2), 1) : $assessment->bmi;

            $assessment->fill([
                'withdrawal_symptoms' => $request->has('withdrawal_symptoms_present') ? ($data['withdrawal_symptoms'] ?? []) : ($data['withdrawal_symptoms'] ?? $assessment->withdrawal_symptoms),
                'severe_withdrawal_history' => $request->has('severe_withdrawal_history') ? $request->boolean('severe_withdrawal_history') : (bool) $assessment->severe_withdrawal_history,
                'overdose_history' => $request->has('overdose_history') ? $request->boolean('overdose_history') : (bool) $assessment->overdose_history,
                'withdrawal_risk_level' => $data['withdrawal_risk_level'] ?? ($assessment->withdrawal_risk_level ?: 'low'),
                'needle_sharing_history' => $request->has('needle_sharing_history') ? $request->boolean('needle_sharing_history') : (bool) $assessment->needle_sharing_history,
                'height_cm' => $height,
                'weight_kg' => $weight,
                'bmi' => $bmi,
                'spo2' => $data['spo2'] ?? $assessment->spo2,
                'respiratory_rate' => $data['respiratory_rate'] ?? $assessment->respiratory_rate,
            ]);

            if (! empty($data['medical_clearance_decision']) && $data['medical_clearance_decision'] !== $assessment->medical_clearance_decision) {
                abort_unless($authz->hasPermission($user, 'clinical.doctor'), 403, 'Only an authorized Doctor (clinical.doctor) can issue Medical Clearance decisions.');
                abort_if((bool) $assessment->is_finalized, 422, 'Finalized Section R medical clearance cannot be silently overwritten.');
                $assessment->medical_clearance_decision = $data['medical_clearance_decision'];
                $assessment->cleared_by = $user->id;
                $assessment->cleared_at = now();
            }
            if (array_key_exists('medical_officer_comments', $data) && $authz->hasPermission($user, 'clinical.doctor')) {
                $assessment->medical_officer_comments = $data['medical_officer_comments'];
            }
        }

        if (in_array($group, ['all', 'psychosocial'], true)) {
            $assessment->fill([
                'referred_by' => $data['referred_by'] ?? $assessment->referred_by,
                'presenting_problem' => $data['presenting_problem'] ?? $assessment->presenting_problem,
                'insight_level' => $data['insight_level'] ?? $assessment->insight_level,
                'accepts_treatment' => $data['accepts_treatment'] ?? $assessment->accepts_treatment,
                'treatment_expectations' => $data['treatment_expectations'] ?? $assessment->treatment_expectations,
                'readiness_stage' => $data['readiness_stage'] ?? $assessment->readiness_stage,
                'behavioural_addictions' => $data['behavioural_addictions'] ?? ($request->has('behavioural_section') ? [] : $assessment->behavioural_addictions),
                'behavioural_notes' => $data['behavioural_notes'] ?? $assessment->behavioural_notes,
                'trauma_flags' => $data['trauma_flags'] ?? ($request->has('psychosocial_section') ? [] : $assessment->trauma_flags),
                'family_therapy_contact' => $data['family_therapy_contact'] ?? $assessment->family_therapy_contact,
                'family_support_level' => $data['family_support_level'] ?? $assessment->family_support_level,
                'social_needs' => $data['social_needs'] ?? ($request->has('psychosocial_section') ? [] : $assessment->social_needs),
                'relapse_triggers' => $data['relapse_triggers'] ?? ($request->has('psychosocial_section') ? [] : $assessment->relapse_triggers),
                'coping_and_prevention_notes' => $data['coping_and_prevention_notes'] ?? $assessment->coping_and_prevention_notes,
                'clinical_impression' => $data['clinical_impression'] ?? $assessment->clinical_impression,
                'specialist_referral' => $data['specialist_referral'] ?? $assessment->specialist_referral,
            ]);

            if ($request->has('consent_confirmed')) {
                $assessment->consent_confirmed = $request->boolean('consent_confirmed');
                $assessment->consent_confirmed_at = $assessment->consent_confirmed ? today()->toDateString() : null;
            }
        }

        if (in_array($group, ['all', 'mental_safety'], true)) {
            $mergedMse = array_merge($assessment->mse_profile ?? [], array_filter($data['mse_profile'] ?? [], fn ($v) => $v !== null && $v !== ''));
            $mergedSafety = array_merge($assessment->safety_plan ?? [], array_filter($data['safety_plan'] ?? [], fn ($v) => $v !== null && $v !== ''));

            $assessment->fill([
                'mental_health_flags' => $data['mental_health_flags'] ?? ($request->has('mental_section') ? [] : $assessment->mental_health_flags),
                'mse_profile' => ! empty($mergedMse) ? $mergedMse : null,
                'mse_clinician_notes' => $data['mse_clinician_notes'] ?? $assessment->mse_clinician_notes,
                'suicide_risk_level' => $data['suicide_risk_level'] ?? ($assessment->suicide_risk_level ?: 'none'),
                'suicide_ideation_now' => $request->has('suicide_ideation_now') ? $request->boolean('suicide_ideation_now') : (bool) $assessment->suicide_ideation_now,
                'suicide_plan_now' => $request->has('suicide_plan_now') ? $request->boolean('suicide_plan_now') : (bool) $assessment->suicide_plan_now,
                'past_suicide_attempt' => $request->has('past_suicide_attempt') ? $request->boolean('past_suicide_attempt') : (bool) $assessment->past_suicide_attempt,
                'safety_plan' => ! empty($mergedSafety) ? $mergedSafety : null,
            ]);
        }

        $assessment->save();

        if ($assessment->isHighSuicideRisk() && $centreId !== null) {
            AlertService::notifyCentreByPermissions(
                $centreId,
                ['clinical.doctor', 'clinical.psychology', 'clinical.counselling', 'clinical.nurse'],
                'critical',
                'suicide_risk_alert',
                "URGENT Clinical Safety Alert: {$client->client_code}",
                'High suicide/safety risk flagged on PIMIFO assessment. Immediate clinical Safety Plan review required.',
                route('clients.show', ['client' => $client->id, 'tab' => 'assessment'])
            );
        }

        AuditLogger::record('pimifo.assessment_saved', $assessment, $centreId, null, [
            'client_id' => $client->id,
            'assessment_id' => $assessment->id,
            'group' => $group,
        ]);

        return redirect()
            ->route('clients.show', ['client' => $client->id, 'tab' => 'assessment'])
            ->with('success', 'PIMIFO assessment updated.');
    }

    public function storeScore(Request $request, Client $client, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->canViewClinicalChart($user), 403, 'Standardized clinical screening scores are restricted to authorized clinical staff.');

        $centreId = $client->currentCentreId();
        $authz->assertClinicalCentreScope($user, $centreId);

        $data = $request->validate([
            'tool_code' => ['required', Rule::in(array_keys(ClientScreeningScore::TOOLS))],
            'screened_at' => ['required', 'date'],
            'score' => ['required', 'string', 'max:40'],
            'interpretation' => ['nullable', 'string', 'max:191'],
            'action_plan' => ['nullable', 'string', 'max:255'],
        ]);

        $activeAdmission = $client->activeAdmission ?? $client->latestAdmission;

        $scoreRow = ClientScreeningScore::create([
            'client_id' => $client->id,
            'admission_id' => $activeAdmission?->id,
            'centre_id' => $centreId,
            'tool_code' => $data['tool_code'],
            'screened_at' => $data['screened_at'],
            'score' => $data['score'],
            'interpretation' => $data['interpretation'] ?? null,
            'action_plan' => $data['action_plan'] ?? null,
            'recorded_by' => $user->id,
        ]);

        AuditLogger::record('pimifo.score_logged', $scoreRow, $centreId, null, [
            'client_id' => $client->id,
            'score_id' => $scoreRow->id,
        ]);

        return redirect()
            ->route('clients.show', ['client' => $client->id, 'tab' => 'assessment'])
            ->with('success', "{$scoreRow->tool_code} score recorded.");
    }

    public function saveTreatmentPlan(Request $request, Client $client, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        $canEditItp = $authz->canViewClinicalChart($user) || $authz->canSignProgramItp($user);
        abort_unless($canEditItp, 403, 'Treatment & Recovery Plan editing is restricted.');

        $centreId = $client->currentCentreId();
        if ($authz->canViewClinicalChart($user)) {
            $authz->assertClinicalCentreScope($user, $centreId);
        } elseif ($centreId !== null) {
            $scope->assertCanAccessCentre($user, $centreId);
        } elseif (! $user->isGlobalRole()) {
            abort(403, 'Client is outside your centre scope.');
        }

        $data = $request->validate([
            'plan_section' => ['nullable', 'in:itp,outcomes,discharge,all'],
            'domain_goals' => ['nullable', 'array'],
            'services_selected' => ['nullable', 'array'],
            'services_selected.*' => ['string', 'max:60'],
            'recommended_duration' => ['nullable', 'string', 'max:60'],
            'start_date' => ['nullable', 'date'],
            'review_date' => ['nullable', 'date'],
            'outcome_measurements' => ['nullable', 'array'],
            'outcome_clinician_notes' => ['nullable', 'string'],
            'discharge_plan' => ['nullable', 'array'],
        ]);

        $activeAdmission = $client->activeAdmission ?? $client->latestAdmission;
        $plan = TreatmentPlan::firstOrNew(['client_id' => $client->id]);
        if (! $plan->exists) {
            $plan->created_by = $user->id;
            $plan->lead_clinician_id = $user->id;
        }
        $plan->admission_id = $activeAdmission?->id ?? $plan->admission_id;
        $plan->centre_id = $centreId ?? $plan->centre_id;

        $sec = $data['plan_section'] ?? 'all';

        if (in_array($sec, ['all', 'itp'], true)) {
            $plan->domain_goals = array_merge($plan->domain_goals ?? [], $data['domain_goals'] ?? []);
            if ($request->has('services_present') || isset($data['services_selected'])) {
                $plan->services_selected = $data['services_selected'] ?? [];
            }
            $plan->recommended_duration = $data['recommended_duration'] ?? $plan->recommended_duration;
            $plan->start_date = $data['start_date'] ?? $plan->start_date;
            $plan->review_date = $data['review_date'] ?? $plan->review_date;
            $plan->lead_clinician_id = $user->id;
        }

        if (in_array($sec, ['all', 'outcomes'], true)) {
            $existingOutcomes = $plan->outcome_measurements ?? [];
            $incomingOutcomes = $data['outcome_measurements'] ?? [];
            $plan->outcome_measurements = array_replace_recursive($existingOutcomes, $incomingOutcomes);
            $plan->outcome_clinician_notes = $data['outcome_clinician_notes'] ?? $plan->outcome_clinician_notes;
        }

        if (in_array($sec, ['all', 'discharge'], true)) {
            $plan->discharge_plan = array_merge($plan->discharge_plan ?? [], $data['discharge_plan'] ?? []);
        }

        $plan->save();

        AuditLogger::record('pimifo.itp_saved', $plan, $centreId, null, [
            'client_id' => $client->id,
            'section' => $sec,
        ]);

        return redirect()
            ->route('clients.show', ['client' => $client->id, 'tab' => 'itp'])
            ->with('success', 'Treatment & Recovery Plan updated.');
    }

    public function signApproval(Request $request, Client $client, CentreScopeService $scope, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        $slot = TreatmentPlan::slotForUser($user, $authz);
        abort_if($slot === null, 403, 'Your role is not an authorized PIMIFO clinical/program signatory.');

        $centreId = $client->currentCentreId();
        if ($authz->canViewClinicalChart($user)) {
            $authz->assertClinicalCentreScope($user, $centreId);
        } elseif ($centreId !== null) {
            $scope->assertCanAccessCentre($user, $centreId);
        } elseif (! $user->isGlobalRole()) {
            abort(403, 'Client is outside your centre scope.');
        }

        $activeAdmission = $client->activeAdmission ?? $client->latestAdmission;
        $plan = TreatmentPlan::firstOrCreate(
            ['client_id' => $client->id],
            [
                'admission_id' => $activeAdmission?->id,
                'centre_id' => $centreId,
                'created_by' => $user->id,
                'lead_clinician_id' => $user->id,
            ]
        );

        $approvals = $plan->approvals ?? [];
        $approvals[$slot] = [
            'user_id' => $user->id,
            'name' => $user->name,
            'role' => TreatmentPlan::APPROVAL_SLOTS[$slot] ?? $user->roleLabel('en'),
            'signed_at' => now()->format('Y-m-d H:i'),
        ];

        $plan->approvals = $approvals;
        if ($slot === 'program_manager' || count($approvals) >= 5) {
            $plan->final_approved_at = now();
        }
        $plan->save();

        AuditLogger::record('pimifo.approval_signed', $plan, $centreId, null, [
            'slot' => $slot,
            'signed_by' => $user->name,
        ]);

        return redirect()
            ->route('clients.show', ['client' => $client->id, 'tab' => 'itp'])
            ->with('success', 'Professional sign-off recorded.');
    }
}
