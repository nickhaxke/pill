<?php

namespace App\Services;

use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\AppSetting;
use App\Models\Client;
use App\Models\ClientAssessment;
use App\Models\ClinicalBreakGlassGrant;
use App\Models\ClinicalLabRecord;
use App\Models\ClinicalMedicalClosure;
use App\Models\ClinicalReferral;
use App\Models\InventoryItem;
use App\Models\MedicalConsultation;
use App\Models\NursingVital;
use App\Models\Prescription;
use App\Models\ServiceTariff;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DoctorClinicalService
{
    public function __construct(
        private readonly AuthorizationService $authz,
    ) {}

    /**
     * Authoritative Section R Day-1 Medical Assessment & Clearance write path.
     * Supports draft saving vs finalization, episode-scoped ClientAssessment (never overwrites prior episodes),
     * and respects DEC-02 policy gate for Special Observation.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordSectionR(User $doctor, AdmissionIntake $intake, array $data): AdmissionIntake
    {
        abort_unless($this->authz->hasPermission($doctor, 'clinical.doctor'), 403, 'Only a Doctor (clinical.doctor) may issue Section R Medical Clearance.');
        $this->authz->assertClinicalCentreScope($doctor, (int) $intake->centre_id);

        $submitMode = (string) ($data['submit_mode'] ?? 'finalize');
        $clearanceStatus = (string) ($data['clearance_status'] ?? 'cleared');
        $summary = trim((string) ($data['clearance_summary'] ?? ''));

        $updatedIntake = DB::transaction(function () use ($doctor, $intake, $data, $submitMode, $clearanceStatus, $summary) {
            $locked = AdmissionIntake::query()->lockForUpdate()->findOrFail($intake->id);
            $oldStage = $locked->intake_stage;

            // Episode-scoped assessment: strictly bound to this admission_intake_id (never overwrites prior episodes)
            $assessment = ClientAssessment::query()
                ->where('admission_intake_id', $locked->id)
                ->first();

            if (! $assessment && $locked->client_assessment_id) {
                $linked = ClientAssessment::find($locked->client_assessment_id);
                if ($linked && ($linked->admission_intake_id === null || (int) $linked->admission_intake_id === (int) $locked->id)) {
                    $assessment = $linked;
                }
            }

            if ($assessment && $assessment->is_finalized) {
                throw ValidationException::withMessages([
                    'clearance_status' => 'Section R assessment for this admission episode is already finalized and locked against silent edits.',
                ]);
            }

            if (! $assessment) {
                $assessment = new ClientAssessment([
                    'client_id' => $locked->client_id,
                    'admission_intake_id' => $locked->id,
                    'admission_id' => $locked->admission_id,
                    'centre_id' => $locked->centre_id,
                    'assessed_by' => $doctor->id,
                ]);
            }

            $assessment->centre_id = $locked->centre_id;
            $assessment->admission_intake_id = $locked->id;
            if (! empty($data['presenting_problem'])) {
                $assessment->presenting_problem = $data['presenting_problem'];
            }
            if (! empty($data['clinical_impression'])) {
                $assessment->clinical_impression = $data['clinical_impression'];
            }
            if (! empty($data['withdrawal_risk_level'])) {
                $assessment->withdrawal_risk_level = $data['withdrawal_risk_level'];
            }
            if (! empty($data['observation_status'])) {
                $assessment->observation_status = $data['observation_status'];
            } elseif ($clearanceStatus === 'special_observation') {
                $assessment->observation_status = 'special_observation';
            } elseif ($clearanceStatus === 'detox_supervision') {
                $assessment->observation_status = 'detox_supervision';
            }

            $assessment->medical_clearance_decision = $clearanceStatus;
            $assessment->medical_officer_comments = $summary;
            $assessment->updated_by = $doctor->id;

            if ($submitMode === 'finalize') {
                $assessment->cleared_by = $doctor->id;
                $assessment->cleared_at = now();
                $assessment->is_finalized = true;
                $assessment->finalized_by = $doctor->id;
                $assessment->finalized_at = now();
            }

            $assessment->save();

            // Optionally record Doctor-captured Day-1 baseline vitals if provided
            if (
                filled($data['bp_systolic'] ?? null)
                || filled($data['bp_diastolic'] ?? null)
                || filled($data['pulse'] ?? null)
                || filled($data['temp_c'] ?? null)
                || filled($data['weight_kg'] ?? null)
                || filled($data['withdrawal_score'] ?? null)
            ) {
                $sysMax = AppSetting::intVal('vital_alert_bp_sys_max', 160);
                $diaMax = AppSetting::intVal('vital_alert_bp_dia_max', 100);
                $pulseMax = AppSetting::intVal('vital_alert_pulse_max', 115);
                $tempMax = (float) AppSetting::getVal('vital_alert_temp_max', '38.0');
                $withdrawalMin = AppSetting::intVal('vital_alert_withdrawal_min', 15);
                $isAbn = (filled($data['bp_systolic'] ?? null) && (int) $data['bp_systolic'] >= $sysMax)
                    || (filled($data['bp_diastolic'] ?? null) && (int) $data['bp_diastolic'] >= $diaMax)
                    || (filled($data['pulse'] ?? null) && (int) $data['pulse'] >= $pulseMax)
                    || (filled($data['temp_c'] ?? null) && (float) $data['temp_c'] >= $tempMax)
                    || (filled($data['withdrawal_score'] ?? null) && (int) $data['withdrawal_score'] >= $withdrawalMin);

                NursingVital::create([
                    'centre_id' => $locked->centre_id,
                    'admission_id' => $locked->admission_id,
                    'admission_intake_id' => $locked->id,
                    'client_id' => $locked->client_id,
                    'nurse_id' => $doctor->id,
                    'recorded_at' => now(),
                    'bp_systolic' => filled($data['bp_systolic'] ?? null) ? (int) $data['bp_systolic'] : null,
                    'bp_diastolic' => filled($data['bp_diastolic'] ?? null) ? (int) $data['bp_diastolic'] : null,
                    'pulse' => filled($data['pulse'] ?? null) ? (int) $data['pulse'] : null,
                    'temp_c' => filled($data['temp_c'] ?? null) ? (float) $data['temp_c'] : null,
                    'weight_kg' => filled($data['weight_kg'] ?? null) ? (float) $data['weight_kg'] : null,
                    'withdrawal_score' => filled($data['withdrawal_score'] ?? null) ? (int) $data['withdrawal_score'] : null,
                    'nursing_note' => 'Day-1 baseline vitals recorded during Doctor assessment.',
                    'is_abnormal_flagged' => $isAbn,
                    'doctor_reviewed_by' => $doctor->id,
                    'doctor_reviewed_at' => now(),
                ]);
            }

            // Record Day-1 initial medical consultation if examination findings or diagnosis were captured
            if (filled($data['chief_complaint'] ?? null) || filled($data['clinical_findings'] ?? null) || filled($data['diagnosis'] ?? null)) {
                $existingDay1 = MedicalConsultation::query()
                    ->where('admission_intake_id', $locked->id)
                    ->where('review_type', 'day1_initial')
                    ->where('review_status', 'draft')
                    ->first();

                $consultPayload = [
                    'centre_id' => $locked->centre_id,
                    'admission_id' => $locked->admission_id,
                    'admission_intake_id' => $locked->id,
                    'client_id' => $locked->client_id,
                    'doctor_id' => $doctor->id,
                    'consulted_at' => now(),
                    'review_type' => 'day1_initial',
                    'review_status' => $submitMode === 'finalize' ? 'finalized' : 'draft',
                    'chief_complaint' => $data['chief_complaint'] ?? ($data['presenting_problem'] ?? 'Day-1 Initial Medical Assessment'),
                    'clinical_findings' => $data['clinical_findings'] ?? null,
                    'diagnosis' => $data['diagnosis'] ?? null,
                    'treatment_plan' => $data['treatment_plan'] ?? null,
                    'parent_safe_note' => $data['parent_safe_note'] ?? null,
                    'follow_up_date' => $data['follow_up_date'] ?? null,
                    'finalized_by' => $submitMode === 'finalize' ? $doctor->id : null,
                    'finalized_at' => $submitMode === 'finalize' ? now() : null,
                ];

                if ($existingDay1) {
                    $existingDay1->update($consultPayload);
                } else {
                    MedicalConsultation::create($consultPayload);
                }
            }

            if ($submitMode === 'draft') {
                $locked->update([
                    'client_assessment_id' => $assessment->id,
                    'updated_by' => $doctor->id,
                ]);

                AuditLogger::record('intake.doctor_section_r_draft_saved', $locked, (int) $locked->centre_id, null, [
                    'intake_id' => $locked->id,
                    'assessment_id' => $assessment->id,
                ]);

                return $locked->fresh();
            }

            // DEC-02 policy gate: Special Observation defaults to pre-admission hold unless explicitly configured
            $specialObsAllowsBed = AppSetting::getVal('clinical_special_observation_allows_bed', '0') === '1';
            $admittableDecisions = ['cleared', 'detox_supervision'];
            if ($specialObsAllowsBed) {
                $admittableDecisions[] = 'special_observation';
            }

            if (in_array($clearanceStatus, $admittableDecisions, true)) {
                // Owner-approved simplified flow: Doctor clinical clearance is the sole gate before Room/Bed allocation;
                // Cashier tracks billing & unpaid balances in parallel without trapping clients from getting a bed.
                $nextStage = AdmissionIntake::STAGE_READY_FOR_BED;
            } elseif ($clearanceStatus === 'hospital_referral') {
                $nextStage = AdmissionIntake::STAGE_EXTERNAL_REFERRAL;
            } elseif ($clearanceStatus === 'not_cleared') {
                $nextStage = AdmissionIntake::STAGE_NOT_APPROVED;
            } else {
                // special_observation (under DEC-02 hold) or further_assessment
                $nextStage = AdmissionIntake::STAGE_PENDING_ASSESSMENT;
            }

            $updates = [
                'client_assessment_id' => $assessment->id,
                'doctor_clearance_status' => $clearanceStatus,
                'doctor_clearance_summary' => $summary,
                'doctor_cleared_by' => $doctor->id,
                'doctor_cleared_at' => now(),
                'intake_stage' => $nextStage,
                'updated_by' => $doctor->id,
            ];

            if ($locked->emergency_flag) {
                $updates['emergency_doctor_confirmed_by'] = $doctor->id;
                $updates['emergency_doctor_confirmed_at'] = now();
                $updates['emergency_acknowledged_by'] = $locked->emergency_acknowledged_by ?? $doctor->id;
                $updates['emergency_acknowledged_at'] = $locked->emergency_acknowledged_at ?? now();
                $updates['emergency_responder_id'] = $doctor->id;
                $updates['emergency_action_status'] = $clearanceStatus === 'hospital_referral' ? 'external_referral' : 'stabilized';
            }

            $locked->update($updates);

            AuditLogger::record('intake.doctor_cleared', $locked, (int) $locked->centre_id, [
                'intake_stage' => $oldStage,
            ], [
                'intake_id' => $locked->id,
                'assessment_id' => $assessment->id,
                'intake_stage' => $nextStage,
                'finalized' => true,
                'emergency_confirmed' => (bool) $locked->emergency_flag,
            ]);

            return $locked->fresh();
        });

        // Post-commit operational notifications (ZERO clinical PHI in notification bodies)
        if ($submitMode === 'finalize') {
            if ($updatedIntake->intake_stage === AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE) {
                AlertService::notifyCentreByPermissions(
                    (int) $updatedIntake->centre_id,
                    ['finance.billing'],
                    'info',
                    'intake_awaiting_cashier',
                    "Clinically Cleared — Ready for Cashier: {$updatedIntake->intake_ref}",
                    "Doctor Section R clearance completed for {$updatedIntake->intake_ref}. Proceed with admission invoicing and payment.",
                    route('cashier.payments.create', ['intake_id' => $updatedIntake->id])
                );
                if ($updatedIntake->emergency_flag) {
                    AlertService::notifyCentreByPermissions(
                        (int) $updatedIntake->centre_id,
                        ['admissions.approve'],
                        'critical',
                        'intake_emergency_bypass_ready',
                        "Doctor Confirmed Acute Emergency: {$updatedIntake->intake_ref}",
                        "Doctor confirmed acute emergency for {$updatedIntake->intake_ref}. Authorized approver may grant controlled emergency bypass.",
                        route('approvals.index')
                    );
                }
            } elseif ($updatedIntake->intake_stage === AdmissionIntake::STAGE_AWAITING_GM_DECISION) {
                AlertService::notifyCentreByPermissions(
                    (int) $updatedIntake->centre_id,
                    ['admissions.approve'],
                    'warning',
                    'intake_awaiting_authorization',
                    "Admission Authorization Required: {$updatedIntake->intake_ref}",
                    "Clinical and financial requirements are satisfied for {$updatedIntake->intake_ref}. Final admission authorization required.",
                    route('approvals.index')
                );
            } elseif ($updatedIntake->intake_stage === AdmissionIntake::STAGE_READY_FOR_BED) {
                AlertService::notifyCentreByPermissions(
                    (int) $updatedIntake->centre_id,
                    ['admissions.manage'],
                    'info',
                    'intake_ready_for_bed',
                    "Doctor Cleared — Ready for Bed: {$updatedIntake->intake_ref}",
                    "Doctor completed Section R clearance for {$updatedIntake->intake_ref}. Proceed with room/bed allocation.",
                    route('admissions.create', ['intake_id' => $updatedIntake->id])
                );
                if (! $updatedIntake->hasValidFinancialClearance()) {
                    AlertService::notifyCentreByPermissions(
                        (int) $updatedIntake->centre_id,
                        ['finance.billing'],
                        'info',
                        'intake_awaiting_cashier',
                        "Unpaid Admission Client — Billing Ready: {$updatedIntake->intake_ref}",
                        "{$updatedIntake->intake_ref} cleared by Doctor and currently unpaid. Track debtor billing or collect payment.",
                        route('cashier.payments.create', ['intake_id' => $updatedIntake->id])
                    );
                }
            }
        }

        return $updatedIntake;
    }

    /**
     * Deterministically backfill pre-admission clinical records to the newly created Admission episode.
     * NEVER guesses or mutates ambiguous legacy records where admission_intake_id is null.
     */
    public function linkIntakeClinicalRecordsToAdmission(AdmissionIntake $intake, Admission $admission): void
    {
        foreach ([
            MedicalConsultation::class,
            ClinicalLabRecord::class,
            Prescription::class,
            NursingVital::class,
            ClientAssessment::class,
            ClinicalReferral::class,
        ] as $modelClass) {
            $modelClass::query()
                ->where('admission_intake_id', $intake->id)
                ->whereNull('admission_id')
                ->update(['admission_id' => $admission->id]);
        }
    }

    /**
     * Record a Doctor medical review / consultation for an active admission or pre-admission intake.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordMedicalReview(User $doctor, array $data): MedicalConsultation
    {
        abort_unless($this->authz->hasPermission($doctor, 'clinical.doctor'), 403);

        [$centreId, $clientId, $admissionId, $intakeId] = $this->resolveAndAuthorizeEpisode($doctor, $data);

        // 60-second duplicate submission guard
        $duplicate = MedicalConsultation::query()
            ->where('doctor_id', $doctor->id)
            ->where('client_id', $clientId)
            ->when($admissionId, fn ($q) => $q->where('admission_id', $admissionId))
            ->when($intakeId && ! $admissionId, fn ($q) => $q->where('admission_intake_id', $intakeId))
            ->where('chief_complaint', $data['chief_complaint'])
            ->where('created_at', '>=', now()->subSeconds(60))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'chief_complaint' => 'An identical clinical review was just recorded. Duplicate submission prevented.',
            ]);
        }

        $reviewStatus = ($data['review_status'] ?? 'finalized') === 'draft' ? 'draft' : 'finalized';

        return DB::transaction(function () use ($doctor, $data, $centreId, $clientId, $admissionId, $intakeId, $reviewStatus) {
            $consult = MedicalConsultation::create([
                'centre_id' => $centreId,
                'admission_id' => $admissionId,
                'admission_intake_id' => $intakeId,
                'opd_consultation_id' => $data['opd_consultation_id'] ?? null,
                'client_id' => $clientId,
                'doctor_id' => $doctor->id,
                'consulted_at' => ! empty($data['review_date']) ? $data['review_date'] : now(),
                'review_type' => $data['review_type'] ?? 'routine_review',
                'review_status' => $reviewStatus,
                'chief_complaint' => $data['chief_complaint'],
                'clinical_findings' => $data['clinical_findings'] ?? null,
                'diagnosis' => $data['diagnosis'] ?? null,
                'treatment_plan' => $data['treatment_plan'] ?? null,
                'hospital_referral_name' => $data['hospital_referral_name'] ?? null,
                'parent_safe_note' => $data['parent_safe_note'] ?? null,
                'follow_up_date' => $data['follow_up_date'] ?? null,
                'finalized_by' => $reviewStatus === 'finalized' ? $doctor->id : null,
                'finalized_at' => $reviewStatus === 'finalized' ? now() : null,
            ]);

            if (! empty($data['observation_status'])) {
                $episodeAssessment = ClientAssessment::query()
                    ->when($admissionId, fn ($q) => $q->where('admission_id', $admissionId))
                    ->when(! $admissionId && $intakeId, fn ($q) => $q->where('admission_intake_id', $intakeId))
                    ->latest('id')
                    ->first();

                if ($episodeAssessment) {
                    $episodeAssessment->update([
                        'observation_status' => $data['observation_status'],
                        'updated_by' => $doctor->id,
                    ]);
                } else {
                    ClientAssessment::create([
                        'client_id' => $clientId,
                        'admission_id' => $admissionId,
                        'admission_intake_id' => $intakeId,
                        'centre_id' => $centreId,
                        'observation_status' => $data['observation_status'],
                        'assessed_by' => $doctor->id,
                        'updated_by' => $doctor->id,
                    ]);
                }
            }

            AuditLogger::record('clinical.consultation_created', $consult, $centreId, null, [
                'client_id' => $clientId,
                'admission_id' => $admissionId,
                'admission_intake_id' => $intakeId,
                'consultation_id' => $consult->id,
                'review_type' => $consult->review_type,
                'review_status' => $reviewStatus,
                'has_diagnosis' => filled($consult->diagnosis),
            ]);

            return $consult;
        });
    }

    /**
     * Create a flexible Doctor prescription (supports admission_id OR pre-admission admission_intake_id).
     *
     * @param  array<string, mixed>  $data
     */
    public function createPrescription(User $doctor, array $data, BillingService $billing): Prescription
    {
        abort_unless($this->authz->hasPermission($doctor, 'clinical.doctor'), 403);

        [$centreId, $clientId, $admissionId, $intakeId] = $this->resolveAndAuthorizeEpisode($doctor, $data);

        $hasSlots = ! empty($data['freq_morning']) || ! empty($data['freq_noon']) || ! empty($data['freq_evening']) || ! empty($data['freq_night']);
        $frequencyText = trim((string) ($data['frequency_text'] ?? ''));

        if (! $hasSlots && $frequencyText === '') {
            throw ValidationException::withMessages([
                'frequency_text' => 'Provide a medication frequency (e.g. BD, TDS, PRN, STAT) or select administration time slots.',
            ]);
        }

        if (! empty($data['inventory_item_id'])) {
            $invItem = InventoryItem::findOrFail((int) $data['inventory_item_id']);
            abort_unless($invItem->store_category === 'pharmacy_medical', 422, 'Prescription item must belong to Pharmacy/Medical store.');
            if ($invItem->centre_id !== null) {
                abort_unless((int) $invItem->centre_id === $centreId, 403, 'Pharmacy item does not belong to this centre.');
            }
        }

        // Duplicate submission prevention (60s replay window)
        $duplicate = Prescription::query()
            ->where('client_id', $clientId)
            ->when($admissionId, fn ($q) => $q->where('admission_id', $admissionId))
            ->when($intakeId && ! $admissionId, fn ($q) => $q->where('admission_intake_id', $intakeId))
            ->whereRaw('LOWER(drug_name) = ?', [strtolower(trim((string) $data['drug_name']))])
            ->where('dosage', trim((string) $data['dosage']))
            ->where('status', 'active')
            ->where('created_at', '>=', now()->subSeconds(60))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'drug_name' => 'An identical active prescription was just created. Duplicate submission prevented.',
            ]);
        }

        $client = Client::findOrFail($clientId);

        return DB::transaction(function () use ($doctor, $data, $billing, $client, $centreId, $clientId, $admissionId, $intakeId, $frequencyText) {
            $rx = Prescription::create([
                'centre_id' => $centreId,
                'admission_id' => $admissionId,
                'admission_intake_id' => $intakeId,
                'client_id' => $clientId,
                'doctor_id' => $doctor->id,
                'inventory_item_id' => $data['inventory_item_id'] ?? null,
                'drug_name' => trim((string) $data['drug_name']),
                'strength' => filled($data['strength'] ?? null) ? trim((string) $data['strength']) : null,
                'dosage' => trim((string) $data['dosage']),
                'qty_per_dose' => (float) ($data['qty_per_dose'] ?? 1),
                'route' => trim((string) $data['route']),
                'frequency_text' => $frequencyText !== '' ? $frequencyText : null,
                'duration_days' => ! empty($data['duration_days']) ? (int) $data['duration_days'] : null,
                'freq_morning' => ! empty($data['freq_morning']),
                'freq_noon' => ! empty($data['freq_noon']),
                'freq_evening' => ! empty($data['freq_evening']),
                'freq_night' => ! empty($data['freq_night']),
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'instructions' => $data['instructions'] ?? null,
                'status' => 'active',
            ]);

            if (! empty($data['post_charge_tariff_id'])) {
                $tariff = ServiceTariff::with('centreOverrides')->findOrFail((int) $data['post_charge_tariff_id']);
                $billing->postBillItem(
                    $client,
                    $centreId,
                    "{$rx->drug_name} ({$rx->dosage}) — Rx by {$doctor->name}",
                    1,
                    $tariff->priceForCentre($centreId),
                    'prescription',
                    $rx->id,
                    $tariff
                );
            }

            AuditLogger::record('clinical.prescription_created', $rx, $centreId, null, [
                'client_id' => $clientId,
                'admission_id' => $admissionId,
                'admission_intake_id' => $intakeId,
                'prescription_id' => $rx->id,
            ]);

            return $rx;
        });
    }

    public function discontinuePrescription(User $doctor, Prescription $prescription, ?string $reason = null): Prescription
    {
        abort_unless($this->authz->hasPermission($doctor, 'clinical.doctor'), 403);
        $this->authz->assertClinicalCentreScope($doctor, (int) $prescription->centre_id);

        return DB::transaction(function () use ($doctor, $prescription, $reason) {
            $locked = Prescription::query()->lockForUpdate()->findOrFail($prescription->id);
            $locked->update([
                'status' => 'discontinued',
                'discontinued_by' => $doctor->id,
                'discontinued_at' => now(),
                'discontinue_reason' => $reason ?: 'Discontinued by prescribing clinician',
            ]);

            AuditLogger::record('clinical.prescription_discontinued', $locked, (int) $locked->centre_id, null, [
                'prescription_id' => $locked->id,
                'client_id' => $locked->client_id,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Order a laboratory investigation OR record a completed result (never auto-reviewed!).
     *
     * @param  array<string, mixed>  $data
     */
    public function storeInvestigationOrResult(User $doctor, array $data, ?string $attachmentPath, BillingService $billing): ClinicalLabRecord
    {
        abort_unless($this->authz->hasPermission($doctor, 'clinical.doctor'), 403);

        [$centreId, $clientId, $admissionId, $intakeId] = $this->resolveAndAuthorizeEpisode($doctor, $data);
        $client = Client::findOrFail($clientId);

        $hasResult = filled($data['result_summary'] ?? null);
        $collectionStatus = $data['collection_status'] ?? ($hasResult ? 'result_received' : 'ordered');
        $resultStatus = $data['result_status'] ?? ($hasResult ? 'pending' : 'pending');

        return DB::transaction(function () use ($doctor, $data, $attachmentPath, $billing, $client, $centreId, $clientId, $admissionId, $intakeId, $collectionStatus, $resultStatus) {
            $lab = ClinicalLabRecord::create([
                'centre_id' => $centreId,
                'admission_id' => $admissionId,
                'admission_intake_id' => $intakeId,
                'client_id' => $clientId,
                'ordered_by' => $doctor->id,
                'ordered_at' => now(),
                'test_type' => trim((string) $data['test_type']),
                'clinical_indication' => $data['clinical_indication'] ?? null,
                'collection_status' => $collectionStatus,
                'result_status' => $resultStatus,
                'facility_name' => $data['facility_name'] ?? 'Partner Hospital',
                'tested_at' => $data['tested_at'] ?? today()->toDateString(),
                'result_summary' => $data['result_summary'] ?? 'Pending laboratory result',
                'attachment_path' => $attachmentPath,
                'is_confidential' => true,
                'uploaded_by' => $doctor->id,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);

            if (! empty($data['post_charge_tariff_id'])) {
                $tariff = ServiceTariff::with('centreOverrides')->findOrFail((int) $data['post_charge_tariff_id']);
                $billing->postBillItem(
                    $client,
                    $centreId,
                    "{$tariff->name} (Ordered by {$doctor->name})",
                    1,
                    $tariff->priceForCentre($centreId),
                    'lab_order',
                    $lab->id,
                    $tariff
                );
            }

            AuditLogger::record('clinical.lab_uploaded', $lab, $centreId, null, [
                'client_id' => $clientId,
                'admission_id' => $admissionId,
                'admission_intake_id' => $intakeId,
                'lab_record_id' => $lab->id,
                'collection_status' => $collectionStatus,
                'is_confidential' => true,
            ]);

            return $lab;
        });
    }

    /**
     * Explicit Doctor clinical review of a laboratory/investigation result.
     *
     * @param  array<string, mixed>  $data
     */
    public function reviewLabResult(User $doctor, ClinicalLabRecord $lab, array $data): ClinicalLabRecord
    {
        abort_unless($this->authz->hasPermission($doctor, 'clinical.doctor'), 403);
        $this->authz->assertClinicalCentreScope($doctor, (int) $lab->centre_id);

        return DB::transaction(function () use ($doctor, $lab, $data) {
            $locked = ClinicalLabRecord::query()->lockForUpdate()->findOrFail($lab->id);
            $locked->update([
                'collection_status' => 'result_received',
                'result_status' => $data['result_status'],
                'result_summary' => filled($data['result_summary'] ?? null) ? $data['result_summary'] : $locked->result_summary,
                'reviewed_by' => $doctor->id,
                'reviewed_at' => now(),
                'review_interpretation' => $data['review_interpretation'],
                'follow_up_action' => $data['follow_up_action'] ?? null,
            ]);

            AuditLogger::record('clinical.lab_reviewed', $locked, (int) $locked->centre_id, null, [
                'client_id' => $locked->client_id,
                'lab_record_id' => $locked->id,
                'reviewed' => true,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Doctor acknowledgement and review of a flagged/abnormal nursing vital observation.
     */
    public function acknowledgeVital(User $doctor, NursingVital $vital, string $note): NursingVital
    {
        abort_unless($this->authz->hasPermission($doctor, 'clinical.doctor'), 403);
        $this->authz->assertClinicalCentreScope($doctor, (int) $vital->centre_id);

        $vital->update([
            'doctor_reviewed_by' => $doctor->id,
            'doctor_reviewed_at' => now(),
            'doctor_review_note' => trim($note),
        ]);

        AuditLogger::record('clinical.vital_reviewed', $vital, (int) $vital->centre_id, null, [
            'client_id' => $vital->client_id,
            'vital_id' => $vital->id,
        ]);

        return $vital->fresh();
    }

    /**
     * Create a traceable External Hospital Referral.
     *
     * @param  array<string, mixed>  $data
     */
    public function createReferral(User $doctor, array $data): ClinicalReferral
    {
        abort_unless($this->authz->hasPermission($doctor, 'clinical.doctor'), 403);
        [$centreId, $clientId, $admissionId, $intakeId] = $this->resolveAndAuthorizeEpisode($doctor, $data);

        return DB::transaction(function () use ($doctor, $data, $centreId, $clientId, $admissionId, $intakeId) {
            $refNo = 'REF-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));

            $referral = ClinicalReferral::create([
                'referral_no' => $refNo,
                'centre_id' => $centreId,
                'client_id' => $clientId,
                'admission_id' => $admissionId,
                'admission_intake_id' => $intakeId,
                'referred_by' => $doctor->id,
                'destination_hospital' => trim((string) $data['destination_hospital']),
                'referral_reason' => trim((string) $data['referral_reason']),
                'clinical_indication' => trim((string) $data['clinical_indication']),
                'referral_date' => $data['referral_date'],
                'accompanying_staff' => $data['accompanying_staff'] ?? null,
                'status' => ClinicalReferral::STATUS_REQUESTED,
            ]);

            AuditLogger::record('clinical.referral_created', $referral, $centreId, null, [
                'client_id' => $clientId,
                'referral_id' => $referral->id,
                'referral_no' => $refNo,
                'status' => $referral->status,
            ]);

            return $referral;
        });
    }

    /**
     * Transition an External Hospital Referral through its clinical lifecycle.
     * Enforces mandatory return reassessment before closing a returned client's referral.
     *
     * @param  array<string, mixed>  $data
     */
    public function transitionReferral(User $doctor, ClinicalReferral $referral, array $data): ClinicalReferral
    {
        abort_unless($this->authz->hasPermission($doctor, 'clinical.doctor'), 403);
        $this->authz->assertClinicalCentreScope($doctor, (int) $referral->centre_id);

        $targetStatus = (string) $data['status'];

        return DB::transaction(function () use ($doctor, $referral, $data, $targetStatus) {
            $locked = ClinicalReferral::query()->lockForUpdate()->findOrFail($referral->id);
            $oldStatus = $locked->status;

            if (in_array($oldStatus, [ClinicalReferral::STATUS_CLOSED, ClinicalReferral::STATUS_CANCELLED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This referral is already in a terminal state and cannot be modified.',
                ]);
            }

            if ($targetStatus === ClinicalReferral::STATUS_CANCELLED && blank($data['cancellation_reason'] ?? null)) {
                throw ValidationException::withMessages([
                    'cancellation_reason' => 'A cancellation reason is required to cancel a referral.',
                ]);
            }

            // Hard safety rule: returning client MUST be clinically reassessed before closure
            if ($targetStatus === ClinicalReferral::STATUS_CLOSED) {
                $wasReturned = $oldStatus === ClinicalReferral::STATUS_RETURNED_TO_CENTRE || $locked->return_date !== null;
                $hasAssessment = $locked->reassessed_at !== null || filled($data['return_assessment'] ?? null);
                if ($wasReturned && ! $hasAssessment) {
                    throw ValidationException::withMessages([
                        'return_assessment' => 'A returning resident must receive a documented return clinical reassessment before this referral can be closed.',
                    ]);
                }
            }

            if ($targetStatus === ClinicalReferral::STATUS_REASSESSED && blank($data['return_assessment'] ?? null)) {
                throw ValidationException::withMessages([
                    'return_assessment' => 'Return clinical assessment notes are required to mark a referral as reassessed.',
                ]);
            }

            $updates = ['status' => $targetStatus];
            if (! empty($data['return_date'])) {
                $updates['return_date'] = $data['return_date'];
            }
            if (! empty($data['return_status'])) {
                $updates['return_status'] = $data['return_status'];
            }
            if (! empty($data['return_assessment'])) {
                $updates['return_assessment'] = $data['return_assessment'];
                $updates['reassessed_by'] = $doctor->id;
                $updates['reassessed_at'] = now();
            }
            if ($targetStatus === ClinicalReferral::STATUS_CANCELLED) {
                $updates['cancellation_reason'] = $data['cancellation_reason'];
            }
            if ($targetStatus === ClinicalReferral::STATUS_CLOSED) {
                $updates['closed_by'] = $doctor->id;
                $updates['closed_at'] = now();
            }

            $locked->update($updates);

            AuditLogger::record('clinical.referral_updated', $locked, (int) $locked->centre_id, [
                'status' => $oldStatus,
            ], [
                'referral_id' => $locked->id,
                'status' => $targetStatus,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Record Medical Discharge, AMA, or Absconded Clinical Closure.
     * Automatically reconciles/discontinues active prescriptions & stamps MAR closure,
     * while NEVER bypassing administrative/financial discharge or auto-releasing beds (DEC-03).
     *
     * @param  array<string, mixed>  $data
     */
    public function recordMedicalClosure(User $doctor, Admission $admission, array $data): ClinicalMedicalClosure
    {
        abort_unless($this->authz->hasPermission($doctor, 'clinical.doctor'), 403);
        $this->authz->assertClinicalCentreScope($doctor, (int) $admission->centre_id);

        return DB::transaction(function () use ($doctor, $admission, $data) {
            $lockedAdm = Admission::query()->lockForUpdate()->findOrFail($admission->id);

            $closureType = (string) $data['closure_type'];
            $now = now();

            // Reconcile & close all active prescriptions for this admission episode (MAR closure)
            $discontinuedCount = Prescription::query()
                ->where('admission_id', $lockedAdm->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'discontinued',
                    'discontinued_by' => $doctor->id,
                    'discontinued_at' => $now,
                    'discontinue_reason' => 'Clinical closure ('.strtoupper($closureType).')',
                ]);

            $closure = ClinicalMedicalClosure::create([
                'centre_id' => $lockedAdm->centre_id,
                'client_id' => $lockedAdm->client_id,
                'admission_id' => $lockedAdm->id,
                'closure_type' => $closureType,
                'condition_at_closure' => trim((string) $data['condition_at_closure']),
                'clinical_assessment' => trim((string) $data['clinical_assessment']),
                'medication_instructions' => $data['medication_instructions'] ?? null,
                'mar_closed_at' => $now,
                'follow_up_recommendations' => $data['follow_up_recommendations'] ?? null,
                'referral_notes' => $data['referral_notes'] ?? null,
                'guardian_notified' => ! empty($data['guardian_notified']),
                'guardian_notification_notes' => $data['guardian_notification_notes'] ?? null,
                'incident_reference' => $data['incident_reference'] ?? null,
                'financial_handover_status' => $data['financial_handover_status'] ?? 'pending_cashier',
                'doctor_id' => $doctor->id,
                'closed_at' => $now,
            ]);

            AuditLogger::record('clinical.medical_closure_recorded', $closure, (int) $lockedAdm->centre_id, null, [
                'client_id' => $lockedAdm->client_id,
                'admission_id' => $lockedAdm->id,
                'closure_id' => $closure->id,
                'closure_type' => $closureType,
                'discontinued_rx_count' => $discontinuedCount,
            ]);

            return $closure;
        });
    }

    /**
     * Governed, time-limited Break-Glass activation (disabled by default until institutional policy activates it).
     */
    public function activateBreakGlass(User $doctor, Client $client, string $reason, int $durationMinutes = 30): ClinicalBreakGlassGrant
    {
        abort_unless($this->authz->hasPermission($doctor, 'clinical.confidential.break_glass'), 403, 'Break-Glass authorization permission required.');
        abort_unless(
            AppSetting::getVal('clinical_break_glass_enabled', '0') === '1',
            403,
            'Emergency Break-Glass activation is currently disabled pending institutional policy activation.'
        );

        $centreId = $client->currentCentreId();
        $this->authz->assertClinicalCentreScope($doctor, $centreId);

        $minutes = max(5, min(60, $durationMinutes));
        $now = now();

        $grant = ClinicalBreakGlassGrant::create([
            'centre_id' => $centreId,
            'client_id' => $client->id,
            'requested_by' => $doctor->id,
            'scope' => ClinicalBreakGlassGrant::SCOPE_CONFIDENTIAL_PSYCH,
            'reason' => trim($reason),
            'activated_at' => $now,
            'expires_at' => $now->copy()->addMinutes($minutes),
        ]);

        AuditLogger::record('clinical.break_glass_activated', $grant, $centreId, null, [
            'client_id' => $client->id,
            'grant_id' => $grant->id,
            'duration_minutes' => $minutes,
            'expires_at' => $grant->expires_at->toIso8601String(),
        ]);

        return $grant;
    }

    public function revokeBreakGlass(User $actor, ClinicalBreakGlassGrant $grant, string $reason): ClinicalBreakGlassGrant
    {
        abort_unless(
            (int) $grant->requested_by === (int) $actor->id
            || $this->authz->hasAnyPermission($actor, ['clinical.confidential', 'settings.security']),
            403
        );
        if (! $this->authz->hasPermission($actor, 'settings.security')) {
            $this->authz->assertClinicalCentreScope($actor, (int) $grant->centre_id);
        }

        $grant->update([
            'revoked_by' => $actor->id,
            'revoked_at' => now(),
            'revocation_reason' => trim($reason),
        ]);

        AuditLogger::record('clinical.break_glass_revoked', $grant, (int) $grant->centre_id, null, [
            'client_id' => $grant->client_id,
            'grant_id' => $grant->id,
        ]);

        return $grant->fresh();
    }

    public function hasActiveBreakGlass(User $user, int $clientId): bool
    {
        if (! $this->authz->hasPermission($user, 'clinical.confidential.break_glass')) {
            return false;
        }
        if (AppSetting::getVal('clinical_break_glass_enabled', '0') !== '1') {
            return false;
        }

        return ClinicalBreakGlassGrant::query()
            ->where('requested_by', $user->id)
            ->where('client_id', $clientId)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->exists();
    }

    /**
     * Resolve and validate episode ownership & centre scope from request input (never trusting browser IDs).
     *
     * @param  array<string, mixed>  $data
     * @return array{0: int, 1: int, 2: ?int, 3: ?int} [$centreId, $clientId, $admissionId, $intakeId]
     */
    private function resolveAndAuthorizeEpisode(User $user, array $data): array
    {
        $admission = ! empty($data['admission_id']) ? Admission::findOrFail((int) $data['admission_id']) : null;
        $intake = ! empty($data['admission_intake_id']) ? AdmissionIntake::findOrFail((int) $data['admission_intake_id']) : null;

        if ($admission && $intake) {
            abort_unless((int) $admission->client_id === (int) $intake->client_id, 422, 'Admission and intake do not belong to the same resident.');
            abort_unless((int) $admission->centre_id === (int) $intake->centre_id, 422, 'Admission and intake centre mismatch.');
        }

        if ($admission) {
            $centreId = (int) $admission->centre_id;
            $clientId = (int) $admission->client_id;
            $this->authz->assertClinicalCentreScope($user, $centreId);

            return [$centreId, $clientId, $admission->id, $intake?->id];
        }

        if ($intake) {
            $centreId = (int) $intake->centre_id;
            $clientId = (int) $intake->client_id;
            $this->authz->assertClinicalCentreScope($user, $centreId);

            return [$centreId, $clientId, $intake->admission_id, $intake->id];
        }

        if (! empty($data['opd_consultation_id'])) {
            $opd = \App\Models\OpdConsultation::findOrFail((int) $data['opd_consultation_id']);
            $centreId = (int) $opd->centre_id;
            $this->authz->assertClinicalCentreScope($user, $centreId);

            return [$centreId, (int) $opd->client_id, null, null];
        }

        throw ValidationException::withMessages([
            'admission_id' => 'A valid admission episode or residential arrival intake is required.',
        ]);
    }
}
