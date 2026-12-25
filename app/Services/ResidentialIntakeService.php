<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\BillAdjustment;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientAssessment;
use App\Models\ClientBillingAgreement;
use App\Models\ClientCautionDeposit;
use App\Models\ClientGuardian;
use App\Models\ClientInvoice;
use App\Models\Inquiry;
use App\Models\RoomBed;
use App\Models\ServiceTariff;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResidentialIntakeService
{
    public function __construct(
        private readonly AuthorizationService $authz,
        private readonly CentreScopeService $scope,
        private readonly BillingService $billing,
    ) {}

    /**
     * Save a new residential arrival as Draft OR hand over directly to Clinical Team.
     * Supports returning client reuse (zero duplicate Client creation) and adult self-referral.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $documents
     */
    public function createOrUpdateIntake(
        User $user,
        array $data,
        ?AdmissionIntake $existingIntake = null,
        ?UploadedFile $photo = null,
        array $documents = [],
        bool $handOverToClinical = false,
    ): AdmissionIntake {
        abort_unless($this->authz->hasPermission($user, 'reception.manage'), 403);

        if ($existingIntake !== null) {
            $this->scope->assertCanAccessCentre($user, (int) $existingIntake->centre_id);
            if (! $existingIntake->isEditableByReception()) {
                abort(403, 'Submitted administrative intakes cannot be edited by Reception after handover.');
            }
        }

        $centreId = $existingIntake
            ? (int) $existingIntake->centre_id
            : $this->scope->activeFormCentreId($user, (int) ($data['centre_id'] ?? 0));

        $photoPath = $photo ? $photo->store('clients', 'local') : null;
        $uploadedDocs = [];
        foreach ($documents as $idx => $file) {
            if ($file instanceof UploadedFile) {
                $docLabel = trim((string) ($data['document_labels'][$idx] ?? 'Supporting Document'));
                $uploadedDocs[] = [
                    'path' => $file->store('intakes', 'local'),
                    'label' => $docLabel !== '' ? $docLabel : 'Supporting Document',
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                    'uploaded_by' => $user->id,
                    'uploaded_at' => now()->toIso8601String(),
                ];
            }
        }

        $intake = DB::transaction(function () use (
            $user,
            $data,
            $existingIntake,
            $centreId,
            $photoPath,
            $uploadedDocs,
            $handOverToClinical
        ) {
            $linkedInquiry = null;
            if (! empty($data['inquiry_id']) && ! $existingIntake) {
                $linkedInquiry = Inquiry::query()->lockForUpdate()->findOrFail((int) $data['inquiry_id']);
                $this->scope->assertCanAccessCentre($user, (int) $linkedInquiry->centre_id);
                if ($linkedInquiry->converted_intake_id !== null || $linkedInquiry->status === 'converted') {
                    throw ValidationException::withMessages([
                        'inquiry_id' => 'This inquiry has already been converted into a residential arrival.',
                    ]);
                }
            }

            // Resolve or create single Client identity (never duplicate when resuming draft or reusing existing)
            $reusedExistingClient = false;
            if ($existingIntake) {
                $client = Client::query()->lockForUpdate()->findOrFail($existingIntake->client_id);
                $this->syncClientDetails($client, $data, $photoPath);
            } elseif (! empty($data['existing_client_id'])) {
                $client = Client::query()->lockForUpdate()->findOrFail((int) $data['existing_client_id']);
                $clientCentre = $client->currentCentreId();
                if ($clientCentre !== null) {
                    $this->scope->assertCanAccessCentre($user, $clientCentre);
                } elseif (! $user->isGlobalRole()) {
                    abort(403, 'Selected client is outside your centre scope.');
                }
                if ($client->admissions()->where('admission_status', 'active')->exists()) {
                    throw ValidationException::withMessages([
                        'existing_client_id' => 'This client already has an active residential admission.',
                    ]);
                }
                $openIntake = AdmissionIntake::query()
                    ->where('client_id', $client->id)
                    ->whereNotIn('intake_stage', AdmissionIntake::TERMINAL_STAGES)
                    ->first();
                if ($openIntake) {
                    throw ValidationException::withMessages([
                        'existing_client_id' => "This client already has an open admission case ({$openIntake->intake_ref}). Resume or complete it instead of creating a duplicate.",
                    ]);
                }
                $this->syncClientDetails($client, $data, $photoPath);
                $reusedExistingClient = true;
            } else {
                $cleanNida = trim((string) ($data['national_id'] ?? ''));
                if ($cleanNida !== '') {
                    $dupNida = Client::where('national_id', $cleanNida)->first();
                    if ($dupNida) {
                        throw ValidationException::withMessages([
                            'national_id' => "A client with National ID {$cleanNida} already exists ({$dupNida->client_code} — {$dupNida->full_name}). Search and reuse the existing client file instead of creating a duplicate.",
                        ]);
                    }
                }
                $nameParts = Client::resolveNameParts(
                    $data['first_name'] ?? null,
                    $data['middle_name'] ?? null,
                    $data['last_name'] ?? null,
                    $data['full_name'] ?? null
                );

                $client = Client::create([
                    'client_code' => 'SH-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                    'first_name' => $nameParts['first_name'],
                    'middle_name' => $nameParts['middle_name'],
                    'last_name' => $nameParts['last_name'],
                    'full_name' => $nameParts['full_name'],
                    'alias_name' => $data['alias_name'] ?? null,
                    'gender' => $data['gender'] ?? 'Male',
                    'dob' => $data['dob'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'home_phone' => $data['home_phone'] ?? null,
                    'secondary_phone' => $data['secondary_phone'] ?? null,
                    'email' => $data['email'] ?? null,
                    'national_id' => $data['national_id'] ?? null,
                    'photo_path' => $photoPath,
                    'home_address' => $data['home_address'] ?? null,
                    'region' => $data['region'] ?? null,
                    'district_ward' => $data['district_ward'] ?? null,
                    'ward' => $data['ward'] ?? null,
                    'tribe' => $data['tribe'] ?? null,
                    'religion' => $data['religion'] ?? null,
                    'marital_status' => $data['marital_status'] ?? null,
                    'children_count' => $data['children_count'] ?? null,
                    'education_level' => $data['education_level'] ?? null,
                    'profession' => $data['profession'] ?? null,
                    'occupation' => $data['occupation'] ?? null,
                    'physical_disability' => $data['physical_disability'] ?? null,
                    'referral_source' => $data['referral_source'] ?? null,
                    'legal_status' => $data['legal_status'] ?? null,
                    'criminal_record_flag' => ! empty($data['criminal_record_flag']),
                    'criminal_record_notes' => $data['criminal_record_notes'] ?? null,
                    'primary_substance' => $data['primary_substance'] ?? 'Pending Clinical Assessment',
                    'secondary_substances' => $data['secondary_substances'] ?? null,
                    'substance_duration' => $data['substance_duration'] ?? null,
                    'substance_route' => $data['substance_route'] ?? null,
                    'substance_frequency' => $data['substance_frequency'] ?? null,
                    'substance_dosage' => $data['substance_dosage'] ?? null,
                    'prior_rehab_history' => $data['prior_rehab_history'] ?? null,
                    'prior_treatments' => $this->normalizePriorTreatments($data['prior_treatments'] ?? []),
                    'relapse_reason' => $data['relapse_reason'] ?? null,
                    'motivation_notes' => $data['motivation_notes'] ?? null,
                    'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                    'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
                    'emergency_contact_relation' => $data['emergency_contact_relation'] ?? null,
                    'status' => 'prospect',
                    'created_by' => $user->id,
                ]);
            }

            // Guardian / Sponsor (NEVER invent guardian for adult_self_referral)
            $arrivalMode = (string) ($data['arrival_mode'] ?? 'with_guardian');
            $hasSeparateSponsor = ! empty($data['sponsor_full_name']) && ! empty($data['sponsor_phone']);

            if (! empty($data['guardian_name']) && ! empty($data['guardian_phone'])) {
                ClientGuardian::updateOrCreate(
                    ['client_id' => $client->id, 'is_primary' => true],
                    [
                        'role_type' => $hasSeparateSponsor ? 'next_of_kin' : 'both',
                        'full_name' => $data['guardian_name'],
                        'relationship' => ($data['guardian_relationship'] ?? null) ?: 'Parent / Guardian',
                        'phone' => $data['guardian_phone'],
                        'alt_phone' => $data['guardian_alt_phone'] ?? null,
                        'email' => $data['guardian_email'] ?? null,
                        'street' => $data['guardian_street'] ?? null,
                        'ward' => $data['guardian_ward'] ?? null,
                        'district' => $data['guardian_district'] ?? null,
                        'region' => $data['guardian_region'] ?? null,
                        'can_receive_reports' => true,
                        'can_authorize_discharge' => true,
                    ]
                );
            }

            if ($hasSeparateSponsor) {
                ClientGuardian::updateOrCreate(
                    ['client_id' => $client->id, 'role_type' => 'sponsor', 'is_primary' => false],
                    [
                        'full_name' => $data['sponsor_full_name'],
                        'relationship' => ($data['sponsor_relationship'] ?? null) ?: 'Sponsor',
                        'phone' => $data['sponsor_phone'],
                        'alt_phone' => $data['sponsor_alt_phone'] ?? null,
                        'email' => $data['sponsor_email'] ?? null,
                        'street' => $data['sponsor_street'] ?? null,
                        'ward' => $data['sponsor_ward'] ?? null,
                        'district' => $data['sponsor_district'] ?? null,
                        'region' => $data['sponsor_region'] ?? null,
                        'can_receive_reports' => true,
                        'can_authorize_discharge' => false,
                    ]
                );
            }

            $targetStage = $handOverToClinical
                ? AdmissionIntake::STAGE_AWAITING_CLINICAL
                : AdmissionIntake::STAGE_DRAFT;

            if ($existingIntake) {
                $mergedDocs = array_values(array_merge($existingIntake->supporting_documents ?? [], $uploadedDocs));
                $oldStage = $existingIntake->intake_stage;
                $existingIntake->update([
                    'arrival_at' => $data['arrival_at'] ?? $existingIntake->arrival_at,
                    'arrival_mode' => $arrivalMode,
                    'referring_institution' => $data['referring_institution'] ?? $existingIntake->referring_institution,
                    'reason_for_rehab' => $data['reason_for_rehab'] ?? $existingIntake->reason_for_rehab,
                    'administrative_notes' => $data['administrative_notes'] ?? $existingIntake->administrative_notes,
                    'supporting_documents' => $mergedDocs ?: null,
                    'intake_stage' => $targetStage,
                    'handed_over_by' => $handOverToClinical ? $user->id : $existingIntake->handed_over_by,
                    'handed_over_at' => $handOverToClinical ? now() : $existingIntake->handed_over_at,
                    'updated_by' => $user->id,
                ]);
                $intake = $existingIntake->fresh();

                AuditLogger::record(
                    $handOverToClinical ? 'intake.handed_over' : 'intake.draft_saved',
                    $intake,
                    $centreId,
                    ['intake_stage' => $oldStage],
                    ['intake_stage' => $intake->intake_stage, 'intake_ref' => $intake->intake_ref]
                );
            } else {
                $intake = AdmissionIntake::create([
                    'intake_ref' => 'INT-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                    'centre_id' => $centreId,
                    'client_id' => $client->id,
                    'inquiry_id' => $linkedInquiry?->id,
                    'arrival_at' => $data['arrival_at'] ?? now(),
                    'arrival_mode' => $arrivalMode,
                    'referring_institution' => $data['referring_institution'] ?? null,
                    'reason_for_rehab' => $data['reason_for_rehab'] ?? null,
                    'intake_stage' => $targetStage,
                    'administrative_notes' => $data['administrative_notes'] ?? null,
                    'supporting_documents' => $uploadedDocs ?: null,
                    'handed_over_by' => $handOverToClinical ? $user->id : null,
                    'handed_over_at' => $handOverToClinical ? now() : null,
                    'financial_clearance_status' => 'unpaid',
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);

                if ($linkedInquiry) {
                    $linkedInquiry->update([
                        'status' => 'converted',
                        'converted_intake_id' => $intake->id,
                        'handled_by' => $user->id,
                    ]);
                    AuditLogger::record('inquiry.converted', $linkedInquiry, $centreId, ['status' => 'new'], [
                        'status' => 'converted',
                        'intake_ref' => $intake->intake_ref,
                    ]);
                }

                if ($reusedExistingClient) {
                    AuditLogger::record('client.identity_reused', $client, $centreId, null, [
                        'client_code' => $client->client_code,
                        'intake_ref' => $intake->intake_ref,
                    ]);
                }

                AuditLogger::record(
                    $handOverToClinical ? 'intake.handed_over' : 'intake.created',
                    $intake,
                    $centreId,
                    null,
                    ['intake_ref' => $intake->intake_ref, 'intake_stage' => $intake->intake_stage, 'arrival_mode' => $arrivalMode]
                );
            }

            return $intake;
        });

        if ($handOverToClinical) {
            AlertService::notifyCentreByPermissions(
                $centreId,
                ['clinical.nurse', 'clinical.doctor', 'clinical.psychology', 'clinical.counselling'],
                'info',
                'intake_clinical_handover',
                "New Arrival Handed Over: {$intake->intake_ref}",
                "Administrative intake {$intake->intake_ref} is ready for clinical assessment.",
                route('clinical.nurse', ['centre_id' => $centreId, 'intake_id' => $intake->id])
            );
        }

        return $intake;
    }

    /**
     * Trigger immediate Emergency Clinical Alert (Stage 2/3).
     * Bypasses payment, notifies Clinical Team, NEVER creates an Admission or assigns a bed.
     */
    public function triggerEmergencyAlert(User $user, AdmissionIntake $intake, string $description): AdmissionIntake
    {
        abort_unless($this->authz->hasPermission($user, 'reception.manage'), 403);
        $this->scope->assertCanAccessCentre($user, (int) $intake->centre_id);

        if (in_array($intake->intake_stage, AdmissionIntake::TERMINAL_STAGES, true)) {
            throw ValidationException::withMessages(['emergency' => 'Cannot trigger emergency alert on a closed intake.']);
        }

        $intake = DB::transaction(function () use ($user, $intake, $description) {
            $locked = AdmissionIntake::query()->lockForUpdate()->findOrFail($intake->id);
            $old = ['intake_stage' => $locked->intake_stage, 'emergency_flag' => $locked->emergency_flag];

            $locked->update([
                'emergency_flag' => true,
                'emergency_notes' => $description,
                'emergency_triggered_by' => $user->id,
                'emergency_triggered_at' => now(),
                'intake_stage' => AdmissionIntake::STAGE_EMERGENCY_HOLD,
                'updated_by' => $user->id,
            ]);

            AuditLogger::record('intake.emergency_alert', $locked, (int) $locked->centre_id, $old, [
                'intake_stage' => $locked->intake_stage,
                'emergency_flag' => true,
            ], $description);

            return $locked->fresh();
        });

        AlertService::notifyCentreByPermissions(
            (int) $intake->centre_id,
            ['clinical.doctor', 'clinical.nurse'],
            'critical',
            'intake_emergency_alert',
            "URGENT Emergency Clinical Alert: {$intake->intake_ref}",
            "Immediate clinical triage required at Reception ({$intake->intake_ref}). Financial clearance bypassed.",
            route('clinical.doctor', ['centre_id' => $intake->centre_id, 'intake_id' => $intake->id])
        );

        return $intake;
    }

    /**
     * Stage 4A: Clinical Team (Nurse / Psychologist / Counsellor / Doctor) completes initial clinical assessment
     * and optionally acknowledges an active emergency alert. Cannot issue Section R Doctor Medical Clearance.
     */
    public function recordClinicalAssessment(User $user, AdmissionIntake $intake, array $data): AdmissionIntake
    {
        abort_unless(
            $this->authz->hasAnyPermission($user, ['clinical.nurse', 'clinical.doctor', 'clinical.psychology', 'clinical.counselling']),
            403,
            'Only authorized Clinical Team members can perform clinical assessments.'
        );
        $this->scope->assertCanAccessCentre($user, (int) $intake->centre_id);

        $intake = DB::transaction(function () use ($user, $intake, $data) {
            $locked = AdmissionIntake::query()->lockForUpdate()->findOrFail($intake->id);
            $oldStage = $locked->intake_stage;

            $assessment = ClientAssessment::firstOrNew(['client_id' => $locked->client_id]);
            if (! $assessment->exists) {
                $assessment->assessed_by = $user->id;
            }
            $assessment->centre_id = $locked->centre_id;
            $assessment->updated_by = $user->id;
            if (array_key_exists('withdrawal_risk_level', $data) && $data['withdrawal_risk_level']) {
                $assessment->withdrawal_risk_level = $data['withdrawal_risk_level'];
            }
            if (array_key_exists('suicide_risk_level', $data) && $data['suicide_risk_level']) {
                $assessment->suicide_risk_level = $data['suicide_risk_level'];
            }
            if (array_key_exists('clinical_impression', $data) && $data['clinical_impression']) {
                $assessment->clinical_impression = $data['clinical_impression'];
            }
            $assessment->save();

            $updates = [
                'client_assessment_id' => $assessment->id,
                'clinical_recommendation' => $data['clinical_recommendation'] ?? 'suitable_for_doctor_review',
                'clinical_assessed_by' => $user->id,
                'clinical_assessed_at' => now(),
                'updated_by' => $user->id,
            ];

            if ($locked->emergency_flag) {
                $updates['emergency_acknowledged_by'] = $locked->emergency_acknowledged_by ?? $user->id;
                $updates['emergency_acknowledged_at'] = $locked->emergency_acknowledged_at ?? now();
                $updates['emergency_responder_id'] = $user->id;
                $updates['emergency_action_status'] = $data['emergency_action_status'] ?? 'stabilized';
            }

            if (($data['emergency_action_status'] ?? null) === 'external_referral') {
                $updates['intake_stage'] = AdmissionIntake::STAGE_EXTERNAL_REFERRAL;
            } elseif (in_array($locked->intake_stage, [
                AdmissionIntake::STAGE_AWAITING_CLINICAL,
                AdmissionIntake::STAGE_EMERGENCY_HOLD,
                AdmissionIntake::STAGE_PENDING_ASSESSMENT,
            ], true)) {
                $updates['intake_stage'] = AdmissionIntake::STAGE_CLINICAL_COMPLETED;
            }

            $locked->update($updates);

            AuditLogger::record('intake.clinical_assessed', $locked, (int) $locked->centre_id, [
                'intake_stage' => $oldStage,
            ], [
                'intake_stage' => $locked->intake_stage,
                'clinical_recommendation' => $locked->clinical_recommendation,
            ]);

            return $locked->fresh();
        });

        if ($intake->intake_stage === AdmissionIntake::STAGE_CLINICAL_COMPLETED) {
            AlertService::notifyCentreDoctors(
                (int) $intake->centre_id,
                "Doctor Medical Clearance Required: {$intake->intake_ref}",
                "Clinical assessment completed for {$intake->intake_ref}. Section R medical clearance required.",
                route('clinical.doctor', ['centre_id' => $intake->centre_id, 'intake_id' => $intake->id])
            );
        }

        return $intake;
    }

    /**
     * Stage 4B: SOLE DOCTOR AUTHORITY for Section R Medical Clearance.
     * Nurses, Receptionists, Managers, and Top Director (Option A) are strictly blocked (403).
     */
    public function recordDoctorClearance(User $user, AdmissionIntake $intake, string $clearanceStatus, string $summary): AdmissionIntake
    {
        abort_unless(
            $this->authz->hasPermission($user, 'clinical.doctor'),
            403,
            'Only a Doctor (clinical.doctor) may issue Section R Medical Clearance.'
        );
        $this->scope->assertCanAccessCentre($user, (int) $intake->centre_id);

        $intake = DB::transaction(function () use ($user, $intake, $clearanceStatus, $summary) {
            $locked = AdmissionIntake::query()->lockForUpdate()->findOrFail($intake->id);
            $oldStage = $locked->intake_stage;

            $assessment = ClientAssessment::firstOrNew(['client_id' => $locked->client_id]);
            if (! $assessment->exists) {
                $assessment->assessed_by = $user->id;
            }
            $assessment->centre_id = $locked->centre_id;
            $assessment->medical_clearance_decision = $clearanceStatus;
            $assessment->medical_officer_comments = $summary;
            $assessment->cleared_by = $user->id;
            $assessment->cleared_at = now();
            $assessment->updated_by = $user->id;
            $assessment->save();

            if (in_array($clearanceStatus, ['cleared', 'detox_supervision'], true)) {
                if ($locked->hasValidAdmissionApproval() && ($locked->hasValidFinancialClearance() || $locked->hasValidEmergencyBypass())) {
                    $nextStage = AdmissionIntake::STAGE_READY_FOR_BED;
                } elseif ($locked->hasValidFinancialClearance()) {
                    $nextStage = AdmissionIntake::STAGE_AWAITING_GM_DECISION;
                } else {
                    $nextStage = AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE;
                }
            } elseif ($clearanceStatus === 'hospital_referral') {
                $nextStage = AdmissionIntake::STAGE_EXTERNAL_REFERRAL;
            } else {
                $nextStage = AdmissionIntake::STAGE_PENDING_ASSESSMENT;
            }

            $updates = [
                'client_assessment_id' => $assessment->id,
                'doctor_clearance_status' => $clearanceStatus,
                'doctor_clearance_summary' => $summary,
                'doctor_cleared_by' => $user->id,
                'doctor_cleared_at' => now(),
                'intake_stage' => $nextStage,
                'updated_by' => $user->id,
            ];

            if ($locked->emergency_flag) {
                $updates['emergency_doctor_confirmed_by'] = $user->id;
                $updates['emergency_doctor_confirmed_at'] = now();
                $updates['emergency_acknowledged_by'] = $locked->emergency_acknowledged_by ?? $user->id;
                $updates['emergency_acknowledged_at'] = $locked->emergency_acknowledged_at ?? now();
                $updates['emergency_responder_id'] = $user->id;
                $updates['emergency_action_status'] = $clearanceStatus === 'hospital_referral' ? 'external_referral' : 'stabilized';
            }

            $locked->update($updates);

            AuditLogger::record('intake.doctor_cleared', $locked, (int) $locked->centre_id, [
                'intake_stage' => $oldStage,
            ], [
                'intake_stage' => $nextStage,
                'doctor_clearance_status' => $clearanceStatus,
                'emergency_confirmed' => (bool) $locked->emergency_flag,
            ]);

            return $locked->fresh();
        });

        if ($intake->intake_stage === AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE) {
            AlertService::notifyCentreByPermissions(
                (int) $intake->centre_id,
                ['finance.billing'],
                'info',
                'intake_awaiting_cashier',
                "Clinically Cleared — Ready for Cashier: {$intake->intake_ref}",
                "Doctor Section R clearance completed for {$intake->intake_ref}. Proceed with admission invoicing and payment.",
                route('cashier.payments.create', ['intake_id' => $intake->id])
            );
            if ($intake->emergency_flag) {
                AlertService::notifyCentreByPermissions(
                    (int) $intake->centre_id,
                    ['admissions.approve'],
                    'critical',
                    'intake_emergency_bypass_ready',
                    "Doctor Confirmed Acute Emergency: {$intake->intake_ref}",
                    "Doctor confirmed acute emergency for {$intake->intake_ref}. Authorized approver may grant controlled emergency bypass if immediate bed placement is required.",
                    route('approvals.index')
                );
            }
        } elseif ($intake->intake_stage === AdmissionIntake::STAGE_AWAITING_GM_DECISION) {
            AlertService::notifyCentreByPermissions(
                (int) $intake->centre_id,
                ['admissions.approve'],
                'warning',
                'intake_awaiting_authorization',
                "Admission Authorization Needed: {$intake->intake_ref}",
                "Clinical and financial requirements are complete for {$intake->intake_ref}. Ready for final admission authorization.",
                route('approvals.index')
            );
        }

        return $intake;
    }

    /**
     * Stage 5A: Centre Operational Review & Recommendation (Head Supervisor / Centre Manager).
     */
    public function submitCentreRecommendation(User $user, AdmissionIntake $intake, ?string $notes = null): AdmissionIntake
    {
        abort_unless($this->authz->hasPermission($user, 'admissions.manage'), 403);
        $this->scope->assertCanAccessCentre($user, (int) $intake->centre_id);

        $intake = DB::transaction(function () use ($user, $intake, $notes) {
            $locked = AdmissionIntake::query()->lockForUpdate()->findOrFail($intake->id);
            if (! $locked->hasValidDoctorClearance()) {
                throw ValidationException::withMessages([
                    'intake' => 'Mandatory Doctor Section R Medical Clearance is required before centre recommendation.',
                ]);
            }

            $oldStage = $locked->intake_stage;
            $locked->update([
                'recommended_by' => $user->id,
                'recommended_at' => now(),
                'recommendation_notes' => $notes,
                'intake_stage' => AdmissionIntake::STAGE_AWAITING_GM_DECISION,
                'updated_by' => $user->id,
            ]);

            AuditLogger::record('intake.recommended', $locked, (int) $locked->centre_id, [
                'intake_stage' => $oldStage,
            ], [
                'intake_stage' => $locked->intake_stage,
                'recommended_by' => $user->id,
            ], $notes);

            return $locked->fresh();
        });

        AlertService::notifyCentreByPermissions(
            (int) $intake->centre_id,
            ['admissions.approve'],
            'warning',
            'intake_awaiting_gm',
            "Admission Decision Needed: {$intake->intake_ref}",
            "Centre recommendation submitted for {$intake->intake_ref}. Awaiting General Manager approval.",
            route('approvals.index'),
            $user->id
        );

        return $intake;
    }

    /**
     * Controlled Emergency Bypass: Doctor confirms acute clinical emergency, then an authorized
     * admission approver (admissions.approve) grants temporary financial bypass with mandatory reason & audit trail.
     * Preserves subsequent financial settlement (financial_clearance_status is NEVER falsified).
     */
    public function authorizeEmergencyBypass(User $user, AdmissionIntake $intake, string $reason): AdmissionIntake
    {
        abort_unless(
            $this->authz->hasPermission($user, 'admissions.approve'),
            403,
            'Only authorized admission approvers (admissions.approve) may authorize a controlled emergency bypass.'
        );
        $this->scope->assertCanAccessCentre($user, (int) $intake->centre_id);

        if (trim($reason) === '') {
            throw ValidationException::withMessages(['emergency_bypass_reason' => 'A mandatory reason is required to authorize an emergency bypass.']);
        }

        $intake = DB::transaction(function () use ($user, $intake, $reason) {
            $locked = AdmissionIntake::query()->lockForUpdate()->findOrFail($intake->id);

            if (! $locked->emergency_flag) {
                throw ValidationException::withMessages(['emergency' => 'Controlled emergency bypass is only permitted for flagged emergency arrivals.']);
            }

            if ($locked->emergency_doctor_confirmed_by === null || ! $locked->hasValidDoctorClearance()) {
                throw ValidationException::withMessages([
                    'emergency' => 'A Doctor (clinical.doctor) must confirm the acute clinical emergency and issue clinical clearance before emergency bypass can be authorized.',
                ]);
            }

            if (in_array($locked->intake_stage, AdmissionIntake::TERMINAL_STAGES, true)) {
                throw ValidationException::withMessages(['emergency' => 'Cannot authorize emergency bypass on a closed or already admitted case.']);
            }

            $oldStage = $locked->intake_stage;
            $locked->update([
                'emergency_bypass_approved' => true,
                'emergency_bypass_reason' => trim($reason),
                'emergency_bypass_by' => $user->id,
                'emergency_bypass_at' => now(),
                'decision_status' => 'approved',
                'decision_reason' => 'Controlled Emergency Bypass: '.trim($reason),
                'decided_by' => $user->id,
                'decided_at' => now(),
                'intake_stage' => AdmissionIntake::STAGE_READY_FOR_BED,
                'updated_by' => $user->id,
            ]);

            AuditLogger::record('intake.emergency_bypass_authorized', $locked, (int) $locked->centre_id, [
                'intake_stage' => $oldStage,
                'emergency_bypass_approved' => false,
            ], [
                'intake_stage' => AdmissionIntake::STAGE_READY_FOR_BED,
                'emergency_bypass_approved' => true,
                'financial_clearance_status' => $locked->financial_clearance_status,
                'authorized_by' => $user->id,
            ], trim($reason));

            return $locked->fresh();
        });

        AlertService::notifyCentreByPermissions(
            (int) $intake->centre_id,
            ['admissions.manage'],
            'critical',
            'intake_emergency_bed_ready',
            "Emergency Bypass Authorized — Ready for Bed: {$intake->intake_ref}",
            "Controlled emergency bypass authorized for {$intake->intake_ref}. Proceed with urgent bed allocation; Cashier financial settlement remains required.",
            route('admissions.create', ['intake_id' => $intake->id])
        );

        AlertService::notifyCentreByPermissions(
            (int) $intake->centre_id,
            ['finance.billing'],
            'warning',
            'intake_emergency_finance_followup',
            "Emergency Admission Pending Financial Settlement: {$intake->intake_ref}",
            "Controlled emergency bypass was authorized for {$intake->intake_ref}. Complete admission invoicing and payment follow-up.",
            route('cashier.payments.create', ['intake_id' => $intake->id])
        );

        return $intake;
    }

    /**
     * Final Residential Admission Authorization (Verified Authority Matrix: admissions.approve + SoD).
     */
    public function recordFinalDecision(User $user, AdmissionIntake $intake, string $decisionStatus, ?string $reason = null): AdmissionIntake
    {
        abort_unless(
            $this->authz->hasPermission($user, 'admissions.approve'),
            403,
            'Only authorized admission approvers (Centre Manager / Head Supervisor, Program Manager, or General Manager with admissions.approve) may issue final residential admission decisions.'
        );
        $this->scope->assertCanAccessCentre($user, (int) $intake->centre_id);

        if ($decisionStatus === 'not_approved' && trim((string) $reason) === '') {
            throw ValidationException::withMessages(['decision_reason' => 'A mandatory reason is required when rejecting an admission.']);
        }

        $intake = DB::transaction(function () use ($user, $intake, $decisionStatus, $reason) {
            $locked = AdmissionIntake::query()->lockForUpdate()->findOrFail($intake->id);

            if ($locked->recommended_by !== null && (int) $locked->recommended_by === (int) $user->id) {
                abort(403, 'Separation of Duties: You cannot give final admission approval on an intake you recommended yourself.');
            }

            if ($decisionStatus === 'approved' && ! $locked->hasValidDoctorClearance()) {
                throw ValidationException::withMessages([
                    'decision_status' => 'Cannot approve residential admission without Doctor Section R Medical Clearance.',
                ]);
            }

            $oldStage = $locked->intake_stage;
            $nextStage = match ($decisionStatus) {
                'approved' => ($locked->hasValidFinancialClearance() || $locked->hasValidEmergencyBypass())
                    ? AdmissionIntake::STAGE_READY_FOR_BED
                    : AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE,
                'pending_assessment' => AdmissionIntake::STAGE_PENDING_ASSESSMENT,
                'pending_documentation' => AdmissionIntake::STAGE_PENDING_DOCUMENTATION,
                'external_medical_referral' => AdmissionIntake::STAGE_EXTERNAL_REFERRAL,
                'not_approved' => AdmissionIntake::STAGE_NOT_APPROVED,
                default => throw ValidationException::withMessages(['decision_status' => 'Invalid decision status.']),
            };

            $locked->update([
                'decision_status' => $decisionStatus,
                'decision_reason' => $reason,
                'decided_by' => $user->id,
                'decided_at' => now(),
                'intake_stage' => $nextStage,
                'updated_by' => $user->id,
            ]);

            AuditLogger::record('intake.decision_recorded', $locked, (int) $locked->centre_id, [
                'intake_stage' => $oldStage,
            ], [
                'intake_stage' => $nextStage,
                'decision_status' => $decisionStatus,
            ], $reason);

            return $locked->fresh();
        });

        if ($intake->intake_stage === AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE) {
            AlertService::notifyCentreByPermissions(
                (int) $intake->centre_id,
                ['finance.billing'],
                'info',
                'intake_awaiting_finance',
                "Approved Intake Awaiting Finance: {$intake->intake_ref}",
                "General Manager approved {$intake->intake_ref}. Proceed with residential billing & clearance.",
                route('cashier.payments.create', ['intake_id' => $intake->id])
            );
        } elseif ($intake->intake_stage === AdmissionIntake::STAGE_READY_FOR_BED) {
            AlertService::notifyCentreByPermissions(
                (int) $intake->centre_id,
                ['admissions.manage'],
                'info',
                'intake_ready_for_bed',
                "Ready for Bed Assignment: {$intake->intake_ref}",
                "{$intake->intake_ref} has cleared all clinical, management, and financial gates.",
                route('admissions.create', ['intake_id' => $intake->id])
            );
        }

        return $intake;
    }

    /**
     * Cancel / withdraw an intake with mandatory reason (retained permanently for audit).
     */
    public function withdrawIntake(User $user, AdmissionIntake $intake, string $reason): AdmissionIntake
    {
        abort_unless($this->authz->hasAnyPermission($user, ['reception.manage', 'admissions.manage', 'admissions.approve']), 403);
        $this->scope->assertCanAccessCentre($user, (int) $intake->centre_id);

        $canManageDownstream = $this->authz->hasAnyPermission($user, ['admissions.manage', 'admissions.approve']);
        if (! $canManageDownstream && ! $intake->isEditableByReception()) {
            abort(403, 'Reception may only cancel draft arrivals before handover to Clinical.');
        }

        if ($intake->intake_stage === AdmissionIntake::STAGE_ADMITTED) {
            throw ValidationException::withMessages(['reason' => 'Admitted intakes cannot be withdrawn; use Discharge instead.']);
        }

        return DB::transaction(function () use ($user, $intake, $reason) {
            $locked = AdmissionIntake::query()->lockForUpdate()->findOrFail($intake->id);
            $oldStage = $locked->intake_stage;
            $locked->update([
                'intake_stage' => AdmissionIntake::STAGE_WITHDRAWN,
                'withdrawn_reason' => $reason,
                'withdrawn_by' => $user->id,
                'withdrawn_at' => now(),
                'updated_by' => $user->id,
            ]);

            AuditLogger::record('intake.withdrawn', $locked, (int) $locked->centre_id, [
                'intake_stage' => $oldStage,
            ], [
                'intake_stage' => AdmissionIntake::STAGE_WITHDRAWN,
            ], $reason);

            return $locked->fresh();
        });
    }

    /**
     * Setup Stage 6 residential billing agreement & charges (TRF-KIT01 + TRF-STD01/VIP01 + Separate Caution Deposit).
     * NEVER posts legacy TRF-CON01 OPD fee.
     */
    public function setupResidentialBilling(User $user, AdmissionIntake $intake, array $data): ClientBillingAgreement
    {
        abort_unless($this->authz->hasPermission($user, 'finance.billing'), 403);
        $this->scope->assertCanAccessCentre($user, (int) $intake->centre_id);

        if (! $intake->hasValidDoctorClearance() && ! $intake->emergency_flag) {
            throw ValidationException::withMessages(['intake' => 'Doctor Section R clinical clearance is required before setting up residential admission billing.']);
        }

        return DB::transaction(function () use ($user, $intake, $data) {
            $locked = AdmissionIntake::query()->lockForUpdate()->findOrFail($intake->id);
            $centre = Centre::findOrFail($locked->centre_id);
            $client = $locked->client;

            $kitResolved = ServiceTariff::resolveForCentre('TRF-KIT01', $centre->id, 100000);
            $stayResolved = ServiceTariff::resolveForCentre($centre->monthlyTariffCode(), $centre->id, $centre->monthlyFallbackFee());

            $monthlyFee = isset($data['monthly_agreed_fee']) && $data['monthly_agreed_fee'] !== ''
                ? (float) $data['monthly_agreed_fee']
                : $stayResolved['price'];
            $payerMode = (string) ($data['payer_mode'] ?? 'family');
            $sponsorShare = $payerMode === 'full_sponsor'
                ? $monthlyFee
                : ($payerMode === 'partial_sponsor' ? min($monthlyFee, (float) ($data['sponsor_monthly_share'] ?? 0)) : 0.0);
            $familyShare = max(0.0, round($monthlyFee - $sponsorShare, 2));

            $agreement = ClientBillingAgreement::updateOrCreate(
                ['admission_intake_id' => $locked->id],
                [
                    'client_id' => $client->id,
                    'payer_mode' => $payerMode,
                    'sponsor_name' => $data['sponsor_name'] ?? null,
                    'monthly_agreed_fee' => $monthlyFee,
                    'sponsor_monthly_share' => $sponsorShare,
                    'family_monthly_share' => $familyShare,
                    'billing_cycle_day' => now()->day,
                    'financial_clearance_status' => 'unpaid',
                    'agreement_notes' => $data['agreement_notes'] ?? null,
                    'created_by' => $user->id,
                ]
            );

            $period = now()->format('Y-m');
            $alreadyHasResidentialItems = ClientInvoice::query()
                ->where(function ($q) use ($agreement, $locked) {
                    $q->where('agreement_id', $agreement->id)
                        ->orWhereHas('items', fn ($iq) => $iq->whereIn('source_type', ['admission_kit', 'residential_stay'])->where('source_id', $locked->id));
                })
                ->whereNotIn('status', ['voided'])
                ->lockForUpdate()
                ->exists();

            if (! $alreadyHasResidentialItems) {
                if ($kitResolved['tariff'] && $kitResolved['price'] > 0) {
                    $kitPayer = $payerMode === 'full_sponsor' ? 'sponsor' : 'family';
                    $kitInv = $this->billing->getOrCreateOpenInvoice($client, $centre->id, $agreement->id, $kitPayer, $period);
                    $this->billing->postBillItem(
                        $client,
                        $centre->id,
                        $kitResolved['tariff']->name,
                        1,
                        $kitResolved['price'],
                        'admission_kit',
                        $locked->id,
                        $kitResolved['tariff'],
                        $kitInv,
                        $agreement->id
                    );
                }

                if ($familyShare > 0) {
                    $famInv = $this->billing->getOrCreateOpenInvoice($client, $centre->id, $agreement->id, 'family', $period);
                    $this->billing->postBillItem(
                        $client,
                        $centre->id,
                        ($stayResolved['tariff']?->name ?? 'Monthly Residential Care')." ({$period} — Family)",
                        1,
                        $familyShare,
                        'residential_stay',
                        $locked->id,
                        $stayResolved['tariff'],
                        $famInv,
                        $agreement->id
                    );
                }

                if ($sponsorShare > 0) {
                    $sponInv = $this->billing->getOrCreateOpenInvoice($client, $centre->id, $agreement->id, 'sponsor', $period);
                    $sLabel = $agreement->sponsor_name ?: 'Sponsor';
                    $this->billing->postBillItem(
                        $client,
                        $centre->id,
                        ($stayResolved['tariff']?->name ?? 'Monthly Residential Care')." ({$period} — {$sLabel})",
                        1,
                        $sponsorShare,
                        'residential_stay',
                        $locked->id,
                        $stayResolved['tariff'],
                        $sponInv,
                        $agreement->id
                    );
                }
            }

            // Separate Refundable Caution Deposit Liability (NEVER posted into client_invoices revenue!)
            $cautionRequired = max(0.0, (float) ($data['caution_money_amount'] ?? 0));
            if ($cautionRequired > 0) {
                ClientCautionDeposit::firstOrCreate(
                    ['admission_intake_id' => $locked->id],
                    [
                        'deposit_ref' => 'DEP-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                        'centre_id' => $centre->id,
                        'client_id' => $client->id,
                        'required_amount' => $cautionRequired,
                        'held_amount' => 0,
                        'status' => 'pending',
                    ]
                );
            }

            $locked->update([
                'billing_agreement_id' => $agreement->id,
                'updated_by' => $user->id,
            ]);

            $this->recomputeFinancialClearance($locked);

            AuditLogger::record('intake.billing_setup', $agreement, $centre->id, null, [
                'intake_ref' => $locked->intake_ref,
                'payer_mode' => $payerMode,
                'monthly_agreed_fee' => $monthlyFee,
                'caution_required' => $cautionRequired,
            ]);

            return $agreement->fresh();
        });
    }

    /**
     * Recompute Stage 6 financial_clearance_status from authoritative Finance records.
     * Strictly separates: unpaid, partially_paid, fully_paid, approved_payment_plan, fully_sponsored, formally_waived.
     */
    public function recomputeFinancialClearance(AdmissionIntake $intake): AdmissionIntake
    {
        $intake->loadMissing(['billingAgreement.invoices', 'cautionDeposit']);
        $agreement = $intake->billingAgreement;

        if (! $agreement) {
            return $intake;
        }

        $invoices = $agreement->invoices()->whereNotIn('status', ['voided'])->get();
        $totalNetCents = 0;
        $totalPaidCents = 0;
        $allWaived = $invoices->isNotEmpty();

        foreach ($invoices as $inv) {
            $totalNetCents += (int) round(((float) $inv->net_total) * 100);
            $totalPaidCents += (int) round(((float) $inv->amount_paid) * 100);
            if ($inv->status !== 'waived') {
                $allWaived = false;
            }
        }

        $deposit = $intake->cautionDeposit;
        $depositRequiredCents = $deposit ? (int) round(((float) $deposit->required_amount) * 100) : 0;
        $depositHeldCents = $deposit ? (int) round(((float) $deposit->held_amount) * 100) : 0;
        $depositSatisfied = $depositRequiredCents === 0 || $depositHeldCents >= $depositRequiredCents;

        $hasApprovedWaiver = BillAdjustment::query()
            ->whereIn('invoice_id', $invoices->pluck('id'))
            ->where('adjustment_type', 'waiver')
            ->where('status', 'approved')
            ->whereColumn('approved_by', '!=', 'requested_by')
            ->exists();

        if ($allWaived && $hasApprovedWaiver && $depositSatisfied) {
            $status = 'formally_waived';
        } elseif ($agreement->payer_mode === 'full_sponsor' && $agreement->sponsor_verified_at !== null && $agreement->sponsor_verified_by !== null && $depositSatisfied) {
            $status = 'fully_sponsored';
        } elseif ($agreement->credit_approved_by !== null && $agreement->credit_due_date !== null) {
            $status = 'approved_payment_plan';
        } elseif ($invoices->isNotEmpty() && $totalPaidCents >= $totalNetCents && $depositSatisfied) {
            $status = 'fully_paid';
        } elseif ($totalPaidCents > 0 || $depositHeldCents > 0) {
            $status = 'partially_paid';
        } else {
            $status = 'unpaid';
        }

        $oldStatus = $intake->financial_clearance_status;
        $oldStage = $intake->intake_stage;
        $nextStage = $oldStage;

        if ($oldStage === AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE
            && in_array($status, AdmissionIntake::CLEARED_FINANCIAL_STATUSES, true)) {
            $nextStage = $intake->hasValidAdmissionApproval()
                ? AdmissionIntake::STAGE_READY_FOR_BED
                : AdmissionIntake::STAGE_AWAITING_GM_DECISION;
        }

        $agreement->update(['financial_clearance_status' => $status]);
        $intake->update([
            'financial_clearance_status' => $status,
            'intake_stage' => $nextStage,
        ]);

        if ($oldStatus !== $status) {
            AuditLogger::record('intake.financial_status_changed', $intake, (int) $intake->centre_id, [
                'financial_clearance_status' => $oldStatus,
                'intake_stage' => $oldStage,
            ], [
                'financial_clearance_status' => $status,
                'intake_stage' => $nextStage,
            ]);
        }

        if ($oldStage !== AdmissionIntake::STAGE_AWAITING_GM_DECISION && $nextStage === AdmissionIntake::STAGE_AWAITING_GM_DECISION) {
            AlertService::notifyCentreByPermissions(
                (int) $intake->centre_id,
                ['admissions.approve'],
                'warning',
                'intake_awaiting_authorization',
                "Cashier Cleared — Admission Authorization Needed: {$intake->intake_ref}",
                "{$intake->intake_ref} cleared clinically and financially ({$status}). Ready for final admission authorization.",
                route('approvals.index')
            );
        } elseif ($oldStage !== AdmissionIntake::STAGE_READY_FOR_BED && $nextStage === AdmissionIntake::STAGE_READY_FOR_BED) {
            AlertService::notifyCentreByPermissions(
                (int) $intake->centre_id,
                ['admissions.manage'],
                'info',
                'intake_ready_for_bed',
                "Financial Clearance Complete — Ready for Bed: {$intake->intake_ref}",
                "{$intake->intake_ref} cleared financially ({$status}) and is ready for residential bed assignment.",
                route('admissions.create', ['intake_id' => $intake->id])
            );
        }

        return $intake->fresh();
    }

    /**
     * Authorize a financial clearance exception (Approved Payment Plan, Verified Full Sponsor, or Formal Waiver).
     * Strictly enforces finance.approve and Separation of Duties (approver !== requester).
     */
    public function applyFinancialException(User $user, AdmissionIntake $intake, string $type, string $reason, ?string $creditDueDate = null): AdmissionIntake
    {
        abort_unless($this->authz->hasPermission($user, 'finance.approve'), 403, 'Independent financial approval (finance.approve) is required.');
        $this->scope->assertCanAccessCentre($user, (int) $intake->centre_id);

        return DB::transaction(function () use ($user, $intake, $type, $reason, $creditDueDate) {
            $locked = AdmissionIntake::query()->lockForUpdate()->findOrFail($intake->id);
            $agreement = $locked->billingAgreement;
            if (! $agreement) {
                throw ValidationException::withMessages(['intake' => 'Billing agreement must be created before applying a financial exception.']);
            }
            if ((int) $agreement->created_by === (int) $user->id) {
                abort(403, 'Separation of Duties: You cannot approve a financial exception on a billing agreement you created yourself.');
            }

            if ($type === 'approved_payment_plan') {
                if (! $creditDueDate) {
                    throw ValidationException::withMessages(['credit_due_date' => 'Payment plan due date is mandatory.']);
                }
                $agreement->update([
                    'credit_approved_by' => $user->id,
                    'credit_due_date' => $creditDueDate,
                    'agreement_notes' => trim(($agreement->agreement_notes ? $agreement->agreement_notes."\n" : '')."Payment Plan Approved: {$reason}"),
                ]);
            } elseif ($type === 'fully_sponsored') {
                if ($agreement->payer_mode !== 'full_sponsor' || empty($agreement->sponsor_name)) {
                    throw ValidationException::withMessages(['type' => 'Agreement must be set to Full Sponsor with a verified sponsor name first.']);
                }
                $agreement->update([
                    'sponsor_verified_by' => $user->id,
                    'sponsor_verified_at' => now(),
                ]);
            } elseif ($type === 'formally_waived') {
                $invoices = $agreement->invoices()->whereNotIn('status', ['voided', 'waived'])->get();
                foreach ($invoices as $inv) {
                    $bal = $inv->balanceDue();
                    if ($bal > 0) {
                        BillAdjustment::create([
                            'invoice_id' => $inv->id,
                            'client_id' => $locked->client_id,
                            'adjustment_type' => 'waiver',
                            'amount' => $bal,
                            'reason' => "Formal Residential Waiver: {$reason}",
                            'status' => 'approved',
                            'requested_by' => $agreement->created_by ?: $locked->created_by,
                            'approved_by' => $user->id,
                            'approved_at' => now(),
                        ]);
                        $this->billing->recalculateInvoice($inv);
                    }
                }
            } else {
                throw ValidationException::withMessages(['type' => 'Unsupported financial exception type.']);
            }

            AuditLogger::record('intake.financial_exception_approved', $locked, (int) $locked->centre_id, null, [
                'exception_type' => $type,
                'approved_by' => $user->id,
            ], $reason);

            return $this->recomputeFinancialClearance($locked);
        });
    }

    /**
     * Validate all Stage 7 hard gates before bed assignment & residential admission creation.
     */
    public function assertReadyForBedAssignment(AdmissionIntake $intake, RoomBed $bed, int $centreId): void
    {
        if (! $intake->hasValidDoctorClearance()) {
            throw ValidationException::withMessages([
                'admission_intake_id' => 'Hard Gate Blocked: Mandatory Doctor Section R Medical Clearance is required before bed assignment.',
            ]);
        }

        if (! $intake->hasValidAdmissionApproval()) {
            throw ValidationException::withMessages([
                'admission_intake_id' => 'Hard Gate Blocked: Authorized admission approval (admissions.approve) is required before room/bed allocation.',
            ]);
        }

        if (! $intake->hasValidFinancialClearance() && ! $intake->hasValidEmergencyBypass()) {
            throw ValidationException::withMessages([
                'admission_intake_id' => "Hard Gate Blocked: Financial clearance is '{$intake->financial_clearance_status}'. Full payment, verified sponsorship, approved payment plan, formal waiver, or an authorized emergency bypass is required.",
            ]);
        }

        if ($intake->admission_id !== null || $intake->intake_stage === AdmissionIntake::STAGE_ADMITTED) {
            throw ValidationException::withMessages([
                'admission_intake_id' => 'This intake has already been admitted to a bed.',
            ]);
        }

        if ((int) $bed->centre_id !== $centreId || ! $bed->is_active || $bed->status !== 'available') {
            throw ValidationException::withMessages([
                'bed_id' => 'Selected bed is not available at the target centre.',
            ]);
        }

        if ($intake->client->admissions()->where('admission_status', 'active')->exists()) {
            throw ValidationException::withMessages([
                'admission_intake_id' => 'Duplicate active admission blocked: client already has an active residential stay.',
            ]);
        }
    }

    /**
     * Stage 8: Confirm Resident Onboarding completion (operations.write).
     */
    public function confirmOnboarding(User $user, Admission $admission): Admission
    {
        abort_unless($this->authz->hasPermission($user, 'operations.write'), 403);
        $this->scope->assertCanAccessCentre($user, (int) $admission->centre_id);

        $admission->update([
            'onboarded_at' => now(),
            'onboarded_by' => $user->id,
        ]);

        AuditLogger::record('admission.onboarded', $admission, (int) $admission->centre_id, null, [
            'admission_code' => $admission->admission_code,
            'onboarded_by' => $user->id,
        ]);

        return $admission->fresh();
    }

    private function syncClientDetails(Client $client, array $data, ?string $photoPath): void
    {
        $nameParts = Client::resolveNameParts(
            $data['first_name'] ?? $client->first_name,
            $data['middle_name'] ?? $client->middle_name,
            $data['last_name'] ?? $client->last_name,
            $data['full_name'] ?? $client->full_name
        );

        $priorRows = $this->normalizePriorTreatments($data['prior_treatments'] ?? []);

        $client->update([
            'first_name' => $nameParts['first_name'] ?: $client->first_name,
            'middle_name' => $nameParts['middle_name'] ?: $client->middle_name,
            'last_name' => $nameParts['last_name'] ?: $client->last_name,
            'full_name' => $nameParts['full_name'] ?: $client->full_name,
            'alias_name' => ($data['alias_name'] ?? null) ?: $client->alias_name,
            'gender' => ($data['gender'] ?? null) ?: $client->gender,
            'dob' => ($data['dob'] ?? null) ?: $client->dob,
            'phone' => ($data['phone'] ?? null) ?: $client->phone,
            'home_phone' => ($data['home_phone'] ?? null) ?: $client->home_phone,
            'secondary_phone' => ($data['secondary_phone'] ?? null) ?: $client->secondary_phone,
            'email' => ($data['email'] ?? null) ?: $client->email,
            'national_id' => ($data['national_id'] ?? null) ?: $client->national_id,
            'photo_path' => $photoPath ?: $client->photo_path,
            'home_address' => ($data['home_address'] ?? null) ?: $client->home_address,
            'region' => ($data['region'] ?? null) ?: $client->region,
            'district_ward' => ($data['district_ward'] ?? null) ?: $client->district_ward,
            'ward' => ($data['ward'] ?? null) ?: $client->ward,
            'tribe' => ($data['tribe'] ?? null) ?: $client->tribe,
            'religion' => ($data['religion'] ?? null) ?: $client->religion,
            'marital_status' => ($data['marital_status'] ?? null) ?: $client->marital_status,
            'children_count' => array_key_exists('children_count', $data) && $data['children_count'] !== null ? $data['children_count'] : $client->children_count,
            'education_level' => ($data['education_level'] ?? null) ?: $client->education_level,
            'profession' => ($data['profession'] ?? null) ?: $client->profession,
            'occupation' => ($data['occupation'] ?? null) ?: $client->occupation,
            'physical_disability' => ($data['physical_disability'] ?? null) ?: $client->physical_disability,
            'referral_source' => ($data['referral_source'] ?? null) ?: $client->referral_source,
            'legal_status' => ($data['legal_status'] ?? null) ?: $client->legal_status,
            'criminal_record_flag' => ! empty($data['criminal_record_flag']) || $client->criminal_record_flag,
            'criminal_record_notes' => ($data['criminal_record_notes'] ?? null) ?: $client->criminal_record_notes,
            'primary_substance' => ($data['primary_substance'] ?? null) ?: $client->primary_substance,
            'secondary_substances' => ($data['secondary_substances'] ?? null) ?: $client->secondary_substances,
            'substance_duration' => ($data['substance_duration'] ?? null) ?: $client->substance_duration,
            'substance_route' => ($data['substance_route'] ?? null) ?: $client->substance_route,
            'substance_frequency' => ($data['substance_frequency'] ?? null) ?: $client->substance_frequency,
            'substance_dosage' => ($data['substance_dosage'] ?? null) ?: $client->substance_dosage,
            'prior_rehab_history' => ($data['prior_rehab_history'] ?? null) ?: $client->prior_rehab_history,
            'prior_treatments' => ! empty($priorRows) ? $priorRows : $client->prior_treatments,
            'relapse_reason' => ($data['relapse_reason'] ?? null) ?: $client->relapse_reason,
            'motivation_notes' => ($data['motivation_notes'] ?? null) ?: $client->motivation_notes,
            'emergency_contact_name' => ($data['emergency_contact_name'] ?? null) ?: $client->emergency_contact_name,
            'emergency_contact_phone' => ($data['emergency_contact_phone'] ?? null) ?: $client->emergency_contact_phone,
            'emergency_contact_relation' => ($data['emergency_contact_relation'] ?? null) ?: $client->emergency_contact_relation,
        ]);
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array<int, array<string, mixed>>|null
     */
    private function normalizePriorTreatments(array $rows): ?array
    {
        $clean = collect($rows)
            ->filter(fn ($r) => is_array($r) && (! empty($r['place']) || ! empty($r['year']) || ! empty($r['treatment'])))
            ->values()
            ->all();

        return ! empty($clean) ? $clean : null;
    }
}
