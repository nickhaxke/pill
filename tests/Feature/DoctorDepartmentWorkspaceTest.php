<?php

namespace Tests\Feature;

use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientAssessment;
use App\Models\ClinicalBreakGlassGrant;
use App\Models\ClinicalLabRecord;
use App\Models\ClinicalMedicalClosure;
use App\Models\ClinicalReferral;
use App\Models\MedicalConsultation;
use App\Models\MedicationAdministration;
use App\Models\NursingVital;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\TherapySession;
use App\Models\User;
use App\Services\DoctorClinicalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorDepartmentWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createScopedUser(string $roleSlug, Centre $centre, string $fallbackRoleKey = 'assistant_supervisor'): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create([
            'role_key' => $fallbackRoleKey,
            'scope_mode' => 'single',
            'is_active' => true,
        ]);
        $user->centres()->sync([$centre->id => ['is_primary' => true]]);
        $user->roles()->sync([$role->id => ['centre_id' => $centre->id, 'is_primary' => true]]);

        return $user->fresh();
    }

    private function createArrivalIntake(Centre $centre, User $receptionist): AdmissionIntake
    {
        $client = Client::create([
            'client_code' => 'SHMS-DOC-' . random_int(10000, 99999),
            'full_name' => 'Juma Resident ' . random_int(100, 999),
            'gender' => 'male',
            'status' => 'pending_intake',
        ]);

        return AdmissionIntake::create([
            'intake_ref' => 'INT-' . date('Ymd') . '-' . random_int(1000, 9999),
            'centre_id' => $centre->id,
            'client_id' => $client->id,
            'arrival_at' => now(),
            'arrival_mode' => 'family_accompanied',
            'reason_for_rehab' => 'Family brought resident for residential alcohol recovery.',
            'administrative_notes' => 'Family brought resident for residential alcohol recovery.',
            'intake_stage' => AdmissionIntake::STAGE_AWAITING_CLINICAL,
            'handed_over_by' => $receptionist->id,
            'handed_over_at' => now(),
            'created_by' => $receptionist->id,
        ]);
    }

    public function test_tab1_arrivals_section_r_draft_finalize_and_dec02_gate(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $nurse = $this->createScopedUser('nurse', $kigMen);
        $receptionist = $this->createScopedUser('receptionist', $kigMen);

        $intake = $this->createArrivalIntake($kigMen, $receptionist);

        // Pre-admission Nurse vitals linked to intake
        $this->actingAs($nurse)->post(route('clinical.nurse.vitals.store'), [
            'admission_intake_id' => $intake->id,
            'bp_systolic' => 138,
            'bp_diastolic' => 88,
            'pulse' => 92,
            'temp_c' => 36.8,
            'withdrawal_score' => 9,
            'nursing_note' => 'Mild tremor on arrival.',
        ])->assertRedirect();

        $vital = NursingVital::where('admission_intake_id', $intake->id)->first();
        $this->assertNotNull($vital);
        $this->assertSame($intake->client_id, $vital->client_id);

        // Doctor opens /clinical/doctor with NO query params (multi-centre default All My Centres)
        // and immediately sees the KIG-ME arrival in Tab 1 instead of being hidden behind KIG-VIP!
        $this->actingAs($doctor)
            ->get(route('clinical.doctor'))
            ->assertOk()
            ->assertSee($intake->intake_ref)
            ->assertSee('Family brought resident for residential alcohol recovery.')
            ->assertSee('138/88')
            ->assertSee('All My Centres');

        // Even when filtered to KIG-VIP (centre 1), Doctor receives an explicit alert about arrivals in KIG-ME
        $kigVip = Centre::where('code', 'KIG-VIP')->firstOrFail();
        $this->actingAs($doctor)
            ->get(route('clinical.doctor', ['centre_id' => $kigVip->id]))
            ->assertOk()
            ->assertSee('awaiting Doctor review in your other assigned centre(s)');

        // Doctor opens Tab 1 with intake_id and sees Reception handover + Nurse vitals
        $this->actingAs($doctor)
            ->get(route('clinical.doctor', ['tab' => 'arrivals', 'intake_id' => $intake->id]))
            ->assertOk()
            ->assertSee($intake->intake_ref)
            ->assertSee('Family brought resident for residential alcohol recovery.')
            ->assertSee('138/88');

        // 1. Draft save does NOT finalize or lock or advance stage
        $this->actingAs($doctor)->post(route('clinical.intakes.doctor-clearance', $intake), [
            'submit_mode' => 'draft',
            'chief_complaint' => 'Alcohol dependence with morning tremor',
            'clinical_findings' => 'Mild diaphoresis, oriented x3',
            'diagnosis' => 'Alcohol Use Disorder (F10.2)',
            'treatment_plan' => 'Hydration, thiamine, withdrawal monitoring',
            'clearance_status' => 'cleared',
            'withdrawal_risk_level' => 'moderate',
            'clearance_summary' => 'Draft assessment in progress.',
        ])->assertRedirect();

        $intake->refresh();
        $this->assertSame(AdmissionIntake::STAGE_AWAITING_CLINICAL, $intake->intake_stage);
        $this->assertFalse($intake->hasValidDoctorClearance());

        $draftAssessment = ClientAssessment::where('admission_intake_id', $intake->id)->first();
        $this->assertNotNull($draftAssessment);
        $this->assertFalse((bool) $draftAssessment->is_finalized);

        // 2. Finalize as special_observation -> DEC-02 default clinical_special_observation_allows_bed=0 holds bed allocation
        $this->actingAs($doctor)->post(route('clinical.intakes.doctor-clearance', $intake), [
            'submit_mode' => 'finalize',
            'chief_complaint' => 'Alcohol dependence with tremor',
            'clinical_findings' => 'Needs close 48h observation',
            'diagnosis' => 'Alcohol Withdrawal Syndrome',
            'treatment_plan' => 'Close nursing vitals q4h',
            'clearance_status' => 'special_observation',
            'withdrawal_risk_level' => 'high',
            'clearance_summary' => 'Hold for clinical observation.',
        ])->assertRedirect();

        $intake->refresh();
        $this->assertSame(AdmissionIntake::STAGE_PENDING_ASSESSMENT, $intake->intake_stage);
        $this->assertSame('special_observation', $intake->doctor_clearance_status);
        $this->assertFalse($intake->hasValidDoctorClearance());

        // 3. Finalized assessment lock prevents silent overwrite via both Section R and PIMIFO routes
        $this->actingAs($doctor)->post(route('clinical.intakes.doctor-clearance', $intake), [
            'submit_mode' => 'finalize',
            'chief_complaint' => 'Attempted overwrite',
            'clearance_status' => 'cleared',
            'clearance_summary' => 'Should be blocked.',
        ])->assertSessionHasErrors('clearance_status');

        $this->actingAs($doctor)->post(route('clients.pimifo.assessment.save', $intake->client_id), [
            'admission_intake_id' => $intake->id,
            'medical_clearance_decision' => 'cleared',
            'withdrawal_risk_level' => 'low',
            'suicide_risk_level' => 'none',
        ])->assertStatus(422);

        // 4. DEC-02 configurable policy gate: if Clinical Owner enables setting = '1', special_observation allows bed
        AppSetting::updateOrCreate(['key' => 'clinical_special_observation_allows_bed'], ['value' => '1', 'value_type' => 'boolean', 'label' => 'DEC-02']);
        $this->assertTrue($intake->fresh()->hasValidDoctorClearance());
        AppSetting::updateOrCreate(['key' => 'clinical_special_observation_allows_bed'], ['value' => '0', 'value_type' => 'boolean', 'label' => 'DEC-02']);
        $this->assertFalse($intake->fresh()->hasValidDoctorClearance());

        // 5. Cleared intake advances to approved_awaiting_finance and logs non-PHI audit entry
        $intake2 = $this->createArrivalIntake($kigMen, $receptionist);
        $this->actingAs($doctor)->post(route('clinical.intakes.doctor-clearance', $intake2), [
            'submit_mode' => 'finalize',
            'chief_complaint' => 'Opioid recovery admission',
            'clinical_findings' => 'SECRET_DIAGNOSIS_TEXT_9988',
            'diagnosis' => 'SECRET_DIAGNOSIS_LABEL_7766',
            'clearance_status' => 'cleared',
            'withdrawal_risk_level' => 'low',
            'clearance_summary' => 'Medically stable for residential programme.',
        ])->assertRedirect();

        $intake2->refresh();
        $this->assertSame(AdmissionIntake::STAGE_APPROVED_AWAITING_FINANCE, $intake2->intake_stage);
        $this->assertTrue($intake2->hasValidDoctorClearance());

        $audit = AuditLog::where('action', 'intake.doctor_cleared')
            ->where('auditable_id', $intake2->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($audit);
        $encodedAudit = json_encode($audit->new_values);
        $this->assertStringNotContainsString('SECRET_DIAGNOSIS_TEXT_9988', $encodedAudit);
        $this->assertStringNotContainsString('SECRET_DIAGNOSIS_LABEL_7766', $encodedAudit);

        // 6. Not Cleared transitions to not_approved and never satisfies clearance
        $intake3 = $this->createArrivalIntake($kigMen, $receptionist);
        $this->actingAs($doctor)->post(route('clinical.intakes.doctor-clearance', $intake3), [
            'submit_mode' => 'finalize',
            'chief_complaint' => 'Acute unstable medical emergency',
            'clearance_status' => 'not_cleared',
            'withdrawal_risk_level' => 'severe',
            'clearance_summary' => 'Refer to Muhimbili immediately.',
        ])->assertRedirect();

        $intake3->refresh();
        $this->assertSame(AdmissionIntake::STAGE_NOT_APPROVED, $intake3->intake_stage);
        $this->assertFalse($intake3->hasValidDoctorClearance());
    }

    public function test_deterministic_episode_backfill_and_returning_resident_history(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $nurse = $this->createScopedUser('nurse', $kigMen);
        $receptionist = $this->createScopedUser('receptionist', $kigMen);

        $intake = $this->createArrivalIntake($kigMen, $receptionist);

        // Create pre-admission vital, Section R consultation + assessment, pre-admission lab, and pre-admission Rx
        $this->actingAs($nurse)->post(route('clinical.nurse.vitals.store'), [
            'admission_intake_id' => $intake->id,
            'bp_systolic' => 122,
            'bp_diastolic' => 80,
            'pulse' => 76,
        ])->assertRedirect();

        $this->actingAs($doctor)->post(route('clinical.intakes.doctor-clearance', $intake), [
            'submit_mode' => 'finalize',
            'chief_complaint' => 'Pre-admission exam',
            'clearance_status' => 'cleared',
            'withdrawal_risk_level' => 'low',
            'clearance_summary' => 'Cleared for admission.',
        ])->assertRedirect();

        $this->actingAs($doctor)->post(route('clinical.doctor.labs.store'), [
            'admission_intake_id' => $intake->id,
            'test_type' => 'urinalysis_tox',
            'tested_at' => today()->toDateString(),
            'clinical_indication' => 'Baseline toxicology screen',
            'collection_status' => 'ordered',
            'result_status' => 'pending',
        ])->assertRedirect();

        $this->actingAs($doctor)->post(route('clinical.doctor.prescriptions.store'), [
            'admission_intake_id' => $intake->id,
            'drug_name' => 'Thiamine',
            'strength' => '100mg',
            'dosage' => '1 tab',
            'route' => 'Oral',
            'frequency_text' => 'OD (Once daily)',
            'duration_days' => 14,
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(14)->toDateString(),
        ])->assertRedirect();

        $this->assertDatabaseHas('prescriptions', [
            'admission_intake_id' => $intake->id,
            'admission_id' => null,
            'drug_name' => 'Thiamine',
        ]);

        // Create Episode 1 admission and trigger deterministic backfill
        $admission1 = Admission::create([
            'admission_code' => 'ADM-EP1-' . random_int(1000, 9999),
            'centre_id' => $kigMen->id,
            'client_id' => $intake->client_id,
            'admitted_at' => today()->toDateString(),
            'admission_status' => 'active',
            'admitted_by' => $receptionist->id,
        ]);

        app(DoctorClinicalService::class)->linkIntakeClinicalRecordsToAdmission($intake->fresh(), $admission1);

        $this->assertSame($admission1->id, MedicalConsultation::where('admission_intake_id', $intake->id)->first()->admission_id);
        $this->assertSame($admission1->id, ClientAssessment::where('admission_intake_id', $intake->id)->first()->admission_id);
        $this->assertSame($admission1->id, ClinicalLabRecord::where('admission_intake_id', $intake->id)->first()->admission_id);
        $this->assertSame($admission1->id, Prescription::where('admission_intake_id', $intake->id)->first()->admission_id);
        $this->assertSame($admission1->id, NursingVital::where('admission_intake_id', $intake->id)->first()->admission_id);

        // Returning resident Episode 2 preserves Episode 1 assessment untouched
        $intake2 = AdmissionIntake::create([
            'intake_ref' => 'INT-RET-' . random_int(1000, 9999),
            'centre_id' => $kigMen->id,
            'client_id' => $intake->client_id,
            'arrival_at' => now()->addDay(),
            'arrival_mode' => 'self_walk_in',
            'reason_for_rehab' => 'Readmission episode 2.',
            'intake_stage' => AdmissionIntake::STAGE_AWAITING_CLINICAL,
            'handed_over_by' => $receptionist->id,
            'handed_over_at' => now()->addDay(),
            'created_by' => $receptionist->id,
        ]);

        $this->actingAs($doctor)->post(route('clinical.intakes.doctor-clearance', $intake2), [
            'submit_mode' => 'finalize',
            'chief_complaint' => 'Episode 2 readmission exam',
            'clearance_status' => 'cleared',
            'withdrawal_risk_level' => 'moderate',
            'clearance_summary' => 'Cleared for Episode 2.',
        ])->assertRedirect();

        $this->assertSame(2, ClientAssessment::where('client_id', $intake->client_id)->count());
        $ep1Assessment = ClientAssessment::where('admission_id', $admission1->id)->first();
        $this->assertSame('low', $ep1Assessment->withdrawal_risk_level);
    }

    public function test_tab2_watchlist_filters_medical_review_duplicate_guard_and_vital_ack(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $nurse = $this->createScopedUser('nurse', $kigMen);
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();

        // Tab 2 renders cleanly with search and filter params
        $this->actingAs($doctor)
            ->get(route('clinical.doctor', [
                'tab' => 'residents',
                'q' => $admission->client->client_code,
                'admission_id' => $admission->id,
            ]))
            ->assertOk()
            ->assertSee($admission->client->full_name);

        // Medical review submission succeeds
        $this->actingAs($doctor)->post(route('clinical.doctor.consultations.store'), [
            'admission_id' => $admission->id,
            'chief_complaint' => 'Day 3 follow-up check',
            'clinical_findings' => 'Sleep improving, appetite good',
            'diagnosis' => 'Alcohol recovery stable',
            'treatment_plan' => 'Continue vitamins and counselling',
            'follow_up_date' => today()->addDays(7)->toDateString(),
            'review_status' => 'finalized',
        ])->assertRedirect();

        $this->assertDatabaseHas('medical_consultations', [
            'admission_id' => $admission->id,
            'chief_complaint' => 'Day 3 follow-up check',
            'review_status' => 'finalized',
        ]);

        // Duplicate submission within 60s is blocked
        $countBefore = MedicalConsultation::where('admission_id', $admission->id)->count();
        $this->actingAs($doctor)->post(route('clinical.doctor.consultations.store'), [
            'admission_id' => $admission->id,
            'chief_complaint' => 'Day 3 follow-up check',
            'clinical_findings' => 'Sleep improving, appetite good',
        ])->assertSessionHasErrors('chief_complaint');
        $this->assertSame($countBefore, MedicalConsultation::where('admission_id', $admission->id)->count());

        // Nurse logs abnormal vital -> auto-flagged -> Doctor acknowledges
        $this->actingAs($nurse)->post(route('clinical.nurse.vitals.store'), [
            'admission_id' => $admission->id,
            'bp_systolic' => 176,
            'bp_diastolic' => 104,
            'pulse' => 118,
            'withdrawal_score' => 16,
            'nursing_note' => 'Elevated BP and withdrawal symptoms.',
        ])->assertRedirect();

        $flaggedVital = NursingVital::where('admission_id', $admission->id)
            ->where('is_abnormal_flagged', true)
            ->latest('id')
            ->first();
        $this->assertNotNull($flaggedVital);
        $this->assertNull($flaggedVital->doctor_reviewed_at);

        $this->actingAs($doctor)->post(route('clinical.doctor.vitals.acknowledge', $flaggedVital), [
            'doctor_review_note' => 'Reviewed at bedside; hydration and repeat BP in 2h ordered.',
        ])->assertRedirect();

        $flaggedVital->refresh();
        $this->assertSame($doctor->id, $flaggedVital->doctor_reviewed_by);
        $this->assertNotNull($flaggedVital->doctor_reviewed_at);
    }

    public function test_tab3_flexible_prescriptions_mar_idempotency_and_explicit_lab_review(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $nurse = $this->createScopedUser('nurse', $kigMen);
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();

        // Flexible frequency without forcing 3 fixed slots
        $this->actingAs($doctor)->post(route('clinical.doctor.prescriptions.store'), [
            'admission_id' => $admission->id,
            'drug_name' => 'Vitamin B Complex',
            'strength' => '100mg',
            'dosage' => '1 tablet',
            'route' => 'Oral',
            'frequency_text' => 'BD — every 12 hours',
            'duration_days' => 10,
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(10)->toDateString(),
            'instructions' => 'Take after meals.',
        ])->assertRedirect();

        $rx = Prescription::where('admission_id', $admission->id)
            ->where('drug_name', 'Vitamin B Complex')
            ->first();
        $this->assertNotNull($rx);
        $this->assertSame('BD — every 12 hours', $rx->frequency_text);
        $this->assertSame('100mg', $rx->strength);

        // Duplicate Rx guard within 60s
        $rxCountBefore = Prescription::where('admission_id', $admission->id)->count();
        $this->actingAs($doctor)->post(route('clinical.doctor.prescriptions.store'), [
            'admission_id' => $admission->id,
            'drug_name' => 'Vitamin B Complex',
            'dosage' => '1 tablet',
            'route' => 'Oral',
            'frequency_text' => 'BD — every 12 hours',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(10)->toDateString(),
        ])->assertSessionHasErrors('drug_name');
        $this->assertSame($rxCountBefore, Prescription::where('admission_id', $admission->id)->count());

        // Nurse MAR idempotency on same prescription/date/slot
        $this->actingAs($nurse)->post(route('clinical.nurse.mar.store'), [
            'prescription_id' => $rx->id,
            'scheduled_date' => today()->toDateString(),
            'slot' => 'morning',
            'status' => 'given',
            'note' => 'Given with breakfast.',
        ])->assertRedirect();

        $this->actingAs($nurse)->post(route('clinical.nurse.mar.store'), [
            'prescription_id' => $rx->id,
            'scheduled_date' => today()->toDateString(),
            'slot' => 'morning',
            'status' => 'given',
            'note' => 'Replay submission.',
        ])->assertRedirect();

        $this->assertSame(1, MedicationAdministration::where('prescription_id', $rx->id)
            ->whereDate('scheduled_date', today()->toDateString())
            ->where('slot', 'morning')
            ->count());

        // Reasoned discontinuation
        $this->actingAs($doctor)->post(route('clinical.doctor.prescriptions.discontinue', $rx), [
            'discontinue_reason' => 'Course adjusted after medical review.',
        ])->assertRedirect();

        $rx->refresh();
        $this->assertSame('discontinued', $rx->status);
        $this->assertSame($doctor->id, $rx->discontinued_by);
        $this->assertSame('Course adjusted after medical review.', $rx->discontinue_reason);

        // Lab investigation order -> unreviewed queue -> explicit Doctor review
        $this->actingAs($doctor)->post(route('clinical.doctor.labs.store'), [
            'admission_id' => $admission->id,
            'test_type' => 'general',
            'facility_name' => 'Muhimbili Lab',
            'tested_at' => today()->toDateString(),
            'clinical_indication' => 'Check liver enzymes',
            'collection_status' => 'result_received',
            'result_status' => 'abnormal',
            'result_summary' => 'ALT 48 U/L, AST 52 U/L',
        ])->assertRedirect();

        $lab = ClinicalLabRecord::where('admission_id', $admission->id)
            ->where('clinical_indication', 'Check liver enzymes')
            ->first();
        $this->assertNotNull($lab);
        $this->assertNull($lab->reviewed_at);

        // Explicit Doctor review
        $this->actingAs($doctor)->post(route('clinical.doctor.labs.review', $lab), [
            'result_status' => 'abnormal',
            'review_interpretation' => 'Mildly elevated transaminases consistent with recent alcohol use.',
            'follow_up_action' => 'Repeat LFT in 4 weeks.',
        ])->assertRedirect();

        $lab->refresh();
        $this->assertSame($doctor->id, $lab->reviewed_by);
        $this->assertNotNull($lab->reviewed_at);
    }

    public function test_tab4_referral_lifecycle_and_medical_discharge_ama_absconded(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();

        // Create external hospital referral
        $this->actingAs($doctor)->post(route('clinical.doctor.referrals.store'), [
            'admission_id' => $admission->id,
            'destination_hospital' => 'Muhimbili National Hospital',
            'referral_reason' => 'Persistent chest pain evaluation',
            'clinical_indication' => 'ECG and cardiac enzyme rule-out',
            'referral_date' => today()->toDateString(),
            'accompanying_staff' => 'Nurse Grace',
        ])->assertRedirect();

        $referral = ClinicalReferral::where('admission_id', $admission->id)->latest('id')->first();
        $this->assertNotNull($referral);
        $this->assertSame(ClinicalReferral::STATUS_REQUESTED, $referral->status);

        // Advance to sent_to_hospital -> returned_to_centre
        $this->actingAs($doctor)->post(route('clinical.doctor.referrals.status', $referral), [
            'status' => ClinicalReferral::STATUS_SENT_TO_HOSPITAL,
        ])->assertRedirect();

        $this->actingAs($doctor)->post(route('clinical.doctor.referrals.status', $referral), [
            'status' => ClinicalReferral::STATUS_RETURNED_TO_CENTRE,
            'return_status' => 'Discharged from ER, ECG normal',
        ])->assertRedirect();

        // Closing directly from returned_to_centre without return_assessment is BLOCKED
        $this->actingAs($doctor)->post(route('clinical.doctor.referrals.status', $referral), [
            'status' => ClinicalReferral::STATUS_CLOSED,
        ])->assertSessionHasErrors('return_assessment');

        // Reassess then close succeeds
        $this->actingAs($doctor)->post(route('clinical.doctor.referrals.status', $referral), [
            'status' => ClinicalReferral::STATUS_REASSESSED,
            'return_assessment' => 'Stable on return, normal vitals, cleared to resume programme.',
        ])->assertRedirect();

        $this->actingAs($doctor)->post(route('clinical.doctor.referrals.status', $referral), [
            'status' => ClinicalReferral::STATUS_CLOSED,
        ])->assertRedirect();

        $this->assertSame(ClinicalReferral::STATUS_CLOSED, $referral->fresh()->status);

        // Create an active Rx to confirm medical closure auto-reconciles & closes MAR without releasing bed (DEC-03)
        $activeRx = Prescription::create([
            'centre_id' => $kigMen->id,
            'admission_id' => $admission->id,
            'client_id' => $admission->client_id,
            'doctor_id' => $doctor->id,
            'drug_name' => 'Folic Acid',
            'dosage' => '5mg',
            'route' => 'Oral',
            'frequency_text' => 'OD',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(14)->toDateString(),
            'status' => 'active',
        ]);

        $this->actingAs($doctor)->post(route('clinical.doctor.medical-closure.store', $admission), [
            'closure_type' => ClinicalMedicalClosure::TYPE_AMA,
            'condition_at_closure' => 'Alert and oriented; insists on leaving programme early.',
            'clinical_assessment' => 'Risks of early departure explained in detail; client declined further stay.',
            'medication_instructions' => 'Active prescriptions stopped; no take-home sedatives issued.',
            'guardian_notified' => '1',
            'guardian_notification_notes' => 'Informed mother by phone at 14:30.',
            'financial_handover_status' => 'pending_cashier',
        ])->assertRedirect();

        $closure = ClinicalMedicalClosure::where('admission_id', $admission->id)->latest('id')->first();
        $this->assertNotNull($closure);
        $this->assertNotNull($closure->mar_closed_at);
        $this->assertSame('discontinued', $activeRx->fresh()->status);
        // DEC-03: Medical closure NEVER automatically releases bed or mutates administrative admission_status
        $this->assertSame('active', $admission->fresh()->admission_status);
    }

    public function test_governed_break_glass_and_strict_rbac_cross_centre_isolation(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $psych = User::where('email', 'psych@shms.local')->firstOrFail();
        $mwanzaDoctor = $this->createScopedUser('doctor', $mwanza, 'doctor');

        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $client = $admission->client;

        $secretNote = 'CONFIDENTIAL_BG_SENTINEL_4455';
        TherapySession::create([
            'centre_id' => $kigMen->id,
            'admission_id' => $admission->id,
            'client_id' => $client->id,
            'psychologist_id' => $psych->id,
            'session_date' => today()->toDateString(),
            'mode' => 'individual',
            'mood_state' => 'Anxious',
            'relapse_risk' => 'medium',
            'progress_score' => 3,
            'confidential_clinical_notes' => $secretNote,
            'parent_safe_summary' => 'Attended individual session.',
        ]);

        // 1. Break-Glass disabled by default -> 403 and secret note hidden
        $this->actingAs($doctor)->post(route('clinical.doctor.break-glass.activate', $client), [
            'reason' => 'Acute medical safety assessment required for overdose risk.',
            'duration_minutes' => 30,
        ])->assertForbidden();

        $this->actingAs($doctor)
            ->get(route('clients.show', ['client' => $client->id, 'tab' => 'psychology']))
            ->assertOk()
            ->assertDontSee($secretNote);

        // 2. When institutional policy enables Break-Glass, Doctor can activate time-limited grant
        AppSetting::updateOrCreate(['key' => 'clinical_break_glass_enabled'], ['value' => '1', 'value_type' => 'boolean', 'label' => 'Break-Glass']);
        $this->actingAs($doctor)->post(route('clinical.doctor.break-glass.activate', $client), [
            'reason' => 'Acute medical safety assessment required for overdose risk.',
            'duration_minutes' => 30,
        ])->assertRedirect();

        $grant = ClinicalBreakGlassGrant::where('requested_by', $doctor->id)
            ->where('client_id', $client->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($grant);
        $this->assertNull($grant->revoked_at);
        $this->assertTrue($grant->expires_at->isFuture());

        // Doctor sees confidential note ONLY for that client, and read access is audited
        $this->actingAs($doctor)
            ->get(route('clients.show', ['client' => $client->id, 'tab' => 'psychology']))
            ->assertOk()
            ->assertSee($secretNote);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'clinical.break_glass_notes_viewed',
            'user_id' => $doctor->id,
            'auditable_id' => $client->id,
        ]);

        // Revoking grant immediately re-blocks confidential notes
        $this->actingAs($doctor)->post(route('clinical.doctor.break-glass.revoke', $grant), [
            'revocation_reason' => 'Medical safety review complete.',
        ])->assertRedirect();

        $this->actingAs($doctor)
            ->get(route('clients.show', ['client' => $client->id, 'tab' => 'psychology']))
            ->assertOk()
            ->assertDontSee($secretNote);

        AppSetting::updateOrCreate(['key' => 'clinical_break_glass_enabled'], ['value' => '0', 'value_type' => 'boolean', 'label' => 'Break-Glass']);

        // 3. Cross-centre Doctor is strictly blocked (403)
        $this->actingAs($mwanzaDoctor)->post(route('clinical.doctor.consultations.store'), [
            'admission_id' => $admission->id,
            'chief_complaint' => 'Unauthorized cross-centre review',
        ])->assertForbidden();

        $this->actingAs($mwanzaDoctor)->post(route('clinical.doctor.referrals.store'), [
            'admission_id' => $admission->id,
            'destination_hospital' => 'Bugando',
            'referral_reason' => 'Cross-centre tamper attempt',
            'clinical_indication' => 'Cross-centre',
            'referral_date' => today()->toDateString(),
        ])->assertForbidden();

        // 4. Non-Doctor roles strictly receive 403 on Doctor workspace & actions
        $nonDoctors = [
            $this->createScopedUser('nurse', $kigMen),
            $this->createScopedUser('receptionist', $kigMen),
            User::where('email', 'director@shms.local')->firstOrFail(),
            $this->createScopedUser('manager', $kigMen),
            $this->createScopedUser('cashier', $kigMen),
            $this->createScopedUser('aftercare_coordinator', $kigMen),
            $this->createScopedUser('counsellor', $kigMen),
        ];

        foreach ($nonDoctors as $u) {
            $this->actingAs($u)->get(route('clinical.doctor'))->assertForbidden();
            $this->actingAs($u)->post(route('clinical.doctor.referrals.store'), [
                'admission_id' => $admission->id,
                'destination_hospital' => 'Test',
                'referral_reason' => 'Unauthorized',
                'clinical_indication' => 'Unauthorized',
                'referral_date' => today()->toDateString(),
            ])->assertForbidden();
            $this->actingAs($u)->post(route('clinical.doctor.medical-closure.store', $admission), [
                'closure_type' => ClinicalMedicalClosure::TYPE_MEDICAL_DISCHARGE,
                'condition_at_closure' => 'Unauthorized',
                'clinical_assessment' => 'Unauthorized',
            ])->assertForbidden();
        }
    }
}
