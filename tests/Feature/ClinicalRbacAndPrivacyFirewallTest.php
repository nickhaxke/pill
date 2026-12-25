<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Admission;
use App\Models\AdmissionIntake;
use App\Models\AuditLog;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClinicalLabRecord;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SystemNotification;
use App\Models\TherapySession;
use App\Models\User;
use App\Services\AuthorizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClinicalRbacAndPrivacyFirewallTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createScopedRoleUser(string $roleSlug, Centre $centre, string $fallbackRoleKey = 'assistant_supervisor'): User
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

    public function test_pure_doctor_boundaries_and_confidential_psychotherapy_isolation(): void
    {
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $psych = User::where('email', 'psych@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $client = $admission->client;

        $secretNote = 'CONFIDENTIAL_TRAUMA_DISCLOSURE_SENTINEL_9911';
        TherapySession::create([
            'centre_id' => $kigMen->id,
            'admission_id' => $admission->id,
            'client_id' => $client->id,
            'psychologist_id' => $psych->id,
            'session_date' => today()->toDateString(),
            'mode' => 'individual',
            'mood_state' => 'Reflective',
            'relapse_risk' => 'low',
            'progress_score' => 4,
            'confidential_clinical_notes' => $secretNote,
            'parent_safe_summary' => 'Client participated constructively in today session.',
        ]);

        // 1, 2, 3: Pure Doctor cannot access Nurse, Psychology, or Aftercare workspaces
        $this->actingAs($doctor)->get(route('clinical.nurse'))->assertForbidden();
        $this->actingAs($doctor)->post(route('clinical.nurse.vitals.store'), [
            'admission_id' => $admission->id,
            'bp_systolic' => 120,
        ])->assertForbidden();
        $this->actingAs($doctor)->get(route('clinical.psychologist'))->assertForbidden();
        $this->actingAs($doctor)->post(route('clinical.psychologist.store'), [
            'admission_id' => $admission->id,
            'session_date' => today()->toDateString(),
            'mode' => 'individual',
            'mood_state' => 'Calm',
            'relapse_risk' => 'low',
            'progress_score' => 4,
            'parent_safe_summary' => 'Attempt',
        ])->assertForbidden();
        $this->actingAs($doctor)->get(route('aftercare.index'))->assertForbidden();
        $this->actingAs($doctor)->post(route('aftercare.store'), [
            'client_id' => $client->id,
            'followup_date' => today()->toDateString(),
            'contact_channel' => 'phone',
            'sobriety_status' => 'sober',
            'risk_level' => 'low',
            'status' => 'scheduled',
        ])->assertForbidden();

        // 4: Doctor holds clinical.confidential.break_glass boundary ONLY — NEVER reads confidential notes by default
        $authz = app(AuthorizationService::class);
        $this->assertTrue($doctor->hasPermission('clinical.confidential.break_glass'));
        $this->assertFalse($doctor->hasPermission('clinical.confidential'));
        $this->assertFalse($authz->canViewConfidentialPsychNotes($doctor));

        $docPsychTab = $this->actingAs($doctor)
            ->get(route('clients.show', ['client' => $client->id, 'tab' => 'psychology']))
            ->assertOk();
        $docPsychTab->assertSee('Client participated constructively in today session.');
        $docPsychTab->assertDontSee($secretNote);

        // Even on a dedicated role holding ONLY clients.view + clinical.doctor + clinical.confidential.break_glass,
        // confidential notes remain completely inaccessible across every clinical route and RPT-10
        $bgRole = Role::create([
            'slug' => 'break_glass_only_test',
            'name' => 'Break Glass Boundary Test',
            'tier_group' => 'clinical',
            'scope_mode' => 'single',
            'is_system' => false,
            'is_active' => true,
        ]);
        $bgRole->permissions()->sync(
            Permission::whereIn('slug', ['clients.view', 'clinical.doctor', 'clinical.confidential.break_glass'])->pluck('id')->all()
        );
        $bgUser = User::factory()->create(['role_key' => UserRole::Doctor->value, 'scope_mode' => 'single', 'is_active' => true]);
        $bgUser->centres()->sync([$kigMen->id => ['is_primary' => true]]);
        $bgUser->roles()->sync([$bgRole->id => ['centre_id' => $kigMen->id, 'is_primary' => true]]);

        $this->assertTrue($bgUser->hasPermission('clinical.confidential.break_glass'));
        $this->assertFalse($authz->canViewConfidentialPsychNotes($bgUser));
        $this->actingAs($bgUser)->get(route('clients.show', ['client' => $client->id, 'tab' => 'psychology']))
            ->assertOk()->assertDontSee($secretNote);
        $this->actingAs($bgUser)->get(route('clinical.psychologist'))->assertForbidden();
        $this->actingAs($bgUser)->get(route('reports.show', 'RPT-10'))->assertOk()->assertDontSee($secretNote);
    }

    public function test_nurse_cannot_access_doctor_only_actions(): void
    {
        $nurse = User::where('email', 'nurse.mwanza@shms.local')->firstOrFail();
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $mwanza->id)->where('admission_status', 'active')->firstOrFail();
        $client = $admission->client;

        // 5: Nurse blocked from Doctor workspace, consultations, prescriptions, labs, and Section R clearance
        $this->actingAs($nurse)->get(route('clinical.doctor'))->assertForbidden();
        $this->actingAs($nurse)->post(route('clinical.doctor.consultations.store'), [
            'admission_id' => $admission->id,
            'chief_complaint' => 'Headache',
        ])->assertForbidden();
        $this->actingAs($nurse)->post(route('clinical.doctor.prescriptions.store'), [
            'admission_id' => $admission->id,
            'drug_name' => 'Paracetamol',
            'dosage' => '500mg',
            'route' => 'Oral',
            'freq_morning' => true,
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(3)->toDateString(),
        ])->assertForbidden();
        $this->actingAs($nurse)->post(route('clients.pimifo.assessment.save', $client), [
            'section_group' => 'triage',
            'medical_clearance_decision' => 'cleared',
        ])->assertForbidden();
        $this->actingAs($nurse)->get(route('clinical.psychologist'))->assertForbidden();
        $this->actingAs($nurse)->get(route('aftercare.index'))->assertForbidden();
    }

    public function test_counsellor_vs_psychologist_confidentiality_and_non_confidential_session_logging(): void
    {
        $psych = User::where('email', 'psych@shms.local')->firstOrFail();
        $counsellor = User::where('email', 'counsellor@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $client = $admission->client;

        $secretNote = 'PSYCH_ONLY_SECRET_CLINICAL_NOTE_7744';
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
            'parent_safe_summary' => 'Working on healthy stress management.',
        ]);

        // Strict separation: Psychologist holds clinical.psychology + clinical.confidential ONLY (NO clinical.counselling);
        // Counsellor holds clinical.counselling ONLY (NO clinical.psychology, NO clinical.confidential).
        $this->assertTrue($psych->hasPermission('clinical.psychology'));
        $this->assertTrue($psych->hasPermission('clinical.confidential'));
        $this->assertFalse($psych->hasPermission('clinical.counselling'));
        $this->assertTrue($counsellor->hasPermission('clinical.counselling'));
        $this->assertFalse($counsellor->hasPermission('clinical.psychology'));
        $this->assertFalse($counsellor->hasPermission('clinical.confidential'));
        $this->actingAs($counsellor)
            ->get(route('clinical.psychologist', ['centre_id' => $kigMen->id, 'client_id' => $client->id]))
            ->assertOk()
            ->assertSee('Working on healthy stress management.')
            ->assertDontSee($secretNote)
            ->assertDontSee('name="confidential_clinical_notes"', false);

        $this->actingAs($counsellor)
            ->get(route('clients.show', ['client' => $client->id, 'tab' => 'psychology']))
            ->assertOk()
            ->assertDontSee($secretNote);

        // 7: Counsellor can record a normal counselling session WITHOUT confidential notes (and injected note is stripped)
        $this->actingAs($counsellor)->post(route('clinical.psychologist.store'), [
            'admission_id' => $admission->id,
            'session_date' => today()->toDateString(),
            'mode' => 'group',
            'mood_state' => 'Motivated',
            'relapse_risk' => 'low',
            'progress_score' => 5,
            'confidential_clinical_notes' => 'SHOULD_NOT_BE_SAVED_BY_COUNSELLOR',
            'parent_safe_summary' => 'Active participation in relapse-prevention group.',
            'next_goal' => 'Complete trigger worksheet',
        ])->assertRedirect();

        $saved = TherapySession::where('psychologist_id', $counsellor->id)->latest('id')->firstOrFail();
        $this->assertSame('', $saved->confidential_clinical_notes);
        $this->assertSame('Active participation in relapse-prevention group.', $saved->parent_safe_summary);

        // 8: Psychologist CAN read authorized confidential notes & triggers audit log
        $this->actingAs($psych)
            ->get(route('clinical.psychologist', ['centre_id' => $kigMen->id, 'client_id' => $client->id]))
            ->assertOk()
            ->assertSee($secretNote);

        $this->actingAs($psych)
            ->get(route('clients.show', ['client' => $client->id, 'tab' => 'psychology']))
            ->assertOk()
            ->assertSee($secretNote);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $psych->id,
            'action' => 'clinical.confidential_notes_viewed',
            'auditable_id' => $client->id,
        ]);
    }

    public function test_non_clinical_roles_are_strictly_isolated_from_clinical_phi(): void
    {
        Storage::fake('local');

        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $client = $admission->client;
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();

        $labPath = UploadedFile::fake()->create('secret_hiv.pdf', 50, 'application/pdf')->store('labs', 'local');
        $lab = ClinicalLabRecord::create([
            'centre_id' => $kigMen->id,
            'admission_id' => $admission->id,
            'client_id' => $client->id,
            'test_type' => 'hiv',
            'facility_name' => 'Muhimbili Lab',
            'tested_at' => today()->toDateString(),
            'result_summary' => 'Confidential test result',
            'attachment_path' => $labPath,
            'is_confidential' => true,
            'uploaded_by' => $doctor->id,
        ]);

        // 9, 10, 11, 12, 13, 14: Program Manager, Top Director, Manager, Head Supervisor, Receptionist, Cashier, Aftercare Coordinator
        $programMgr = User::where('email', 'program@shms.local')->firstOrFail();
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $headSup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $receptionist = $this->createScopedRoleUser('receptionist', $kigMen);
        $cashier = $this->createScopedRoleUser('cashier', $kigMen);
        $aftercareCoord = $this->createScopedRoleUser('aftercare_coordinator', $kigMen);

        $nonClinicalUsers = [
            'program_manager' => $programMgr,
            'top_director' => $director,
            'manager' => $manager,
            'head_supervisor' => $headSup,
            'receptionist' => $receptionist,
            'cashier' => $cashier,
            'aftercare_coordinator' => $aftercareCoord,
        ];

        foreach ($nonClinicalUsers as $label => $u) {
            // Direct URL blocks across all clinical workspaces, clinical client tabs, clinical reports, and lab files
            $this->actingAs($u)->get(route('clinical.doctor'))->assertForbidden();
            $this->actingAs($u)->get(route('clinical.nurse'))->assertForbidden();
            $this->actingAs($u)->get(route('clinical.psychologist'))->assertForbidden();

            foreach (['assessment', 'vitals', 'doctor', 'psychology'] as $clinicalTab) {
                $this->actingAs($u)
                    ->get(route('clients.show', ['client' => $client->id, 'tab' => $clinicalTab]))
                    ->assertForbidden();
            }

            foreach (['RPT-08', 'RPT-09', 'RPT-10'] as $clinicalReport) {
                $this->actingAs($u)->get(route('reports.show', $clinicalReport))->assertForbidden();
                $this->actingAs($u)->get(route('reports.csv', $clinicalReport))->assertForbidden();
            }

            $this->actingAs($u)->get(route('files.lab', $lab))->assertForbidden();
        }

        // Program Manager can still view & sign non-confidential ITP (tab=itp) without clinical PHI
        $this->actingAs($programMgr)
            ->get(route('clients.show', ['client' => $client->id, 'tab' => 'itp']))
            ->assertOk();

        // Receptionist & Aftercare Coordinator are ALSO blocked from RPT-06, RPT-07, sessions & behavior tabs
        foreach ([$receptionist, $aftercareCoord] as $restrictedUser) {
            $this->actingAs($restrictedUser)->get(route('reports.show', 'RPT-06'))->assertForbidden();
            $this->actingAs($restrictedUser)->get(route('reports.show', 'RPT-07'))->assertForbidden();
            $this->actingAs($restrictedUser)->get(route('clients.show', ['client' => $client->id, 'tab' => 'sessions']))->assertForbidden();
            $this->actingAs($restrictedUser)->get(route('clients.show', ['client' => $client->id, 'tab' => 'behavior']))->assertForbidden();
        }

        // Authorized Doctor streaming lab file succeeds AND writes clinical.lab_viewed audit record
        $this->actingAs($doctor)->get(route('files.lab', $lab))->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $doctor->id,
            'action' => 'clinical.lab_viewed',
            'auditable_id' => $lab->id,
        ]);
    }

    public function test_operations_write_alone_and_aftercare_view_alone_never_grant_clinical_access(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $client = $admission->client;

        $clientsViewId = Permission::where('slug', 'clients.view')->value('id');
        $opsWriteId = Permission::where('slug', 'operations.write')->value('id');
        $aftercareViewId = Permission::where('slug', 'aftercare.view')->value('id');

        // 15: Synthetic role with ONLY clients.view + operations.write
        $opsOnlyRole = Role::create([
            'slug' => 'ops_only_test',
            'name' => 'Ops Only Test',
            'tier_group' => 'ops',
            'scope_mode' => 'single',
            'is_system' => false,
            'is_active' => true,
        ]);
        $opsOnlyRole->permissions()->sync([$clientsViewId, $opsWriteId]);

        $opsUser = User::factory()->create(['role_key' => UserRole::Doctor->value, 'scope_mode' => 'single', 'is_active' => true]);
        $opsUser->centres()->sync([$kigMen->id => ['is_primary' => true]]);
        $opsUser->roles()->sync([$opsOnlyRole->id => ['centre_id' => $kigMen->id, 'is_primary' => true]]);

        $authz = app(AuthorizationService::class);
        $this->assertTrue($authz->canViewHouseOps($opsUser));
        $this->assertFalse($authz->canViewClinicalChart($opsUser));
        $this->actingAs($opsUser)->get(route('clients.show', ['client' => $client->id, 'tab' => 'sessions']))->assertOk();
        $this->actingAs($opsUser)->get(route('clients.show', ['client' => $client->id, 'tab' => 'assessment']))->assertForbidden();
        $this->actingAs($opsUser)->get(route('clients.show', ['client' => $client->id, 'tab' => 'doctor']))->assertForbidden();
        $this->actingAs($opsUser)->get(route('clients.show', ['client' => $client->id, 'tab' => 'vitals']))->assertForbidden();
        $this->actingAs($opsUser)->get(route('reports.show', 'RPT-08'))->assertForbidden();

        // 16: Synthetic role with ONLY clients.view + aftercare.view
        $aftOnlyRole = Role::create([
            'slug' => 'aftercare_only_test',
            'name' => 'Aftercare Only Test',
            'tier_group' => 'clinical',
            'scope_mode' => 'single',
            'is_system' => false,
            'is_active' => true,
        ]);
        $aftOnlyRole->permissions()->sync([$clientsViewId, $aftercareViewId]);

        $aftUser = User::factory()->create(['role_key' => UserRole::Doctor->value, 'scope_mode' => 'single', 'is_active' => true]);
        $aftUser->centres()->sync([$kigMen->id => ['is_primary' => true]]);
        $aftUser->roles()->sync([$aftOnlyRole->id => ['centre_id' => $kigMen->id, 'is_primary' => true]]);

        $this->assertFalse($authz->canViewClinicalChart($aftUser));
        $this->actingAs($aftUser)->get(route('aftercare.index'))->assertOk();
        $this->actingAs($aftUser)->get(route('clients.show', ['client' => $client->id, 'tab' => 'assessment']))->assertForbidden();
        $this->actingAs($aftUser)->get(route('clients.show', ['client' => $client->id, 'tab' => 'psychology']))->assertForbidden();
        $this->actingAs($aftUser)->get(route('reports.show', 'RPT-10'))->assertForbidden();

        // Deny-by-default: user with ZERO DB roles gets zero permissions regardless of legacy role_key
        $noRoleUser = User::factory()->create(['role_key' => UserRole::TopDirector->value, 'scope_mode' => 'global', 'is_active' => true]);
        $this->assertFalse($authz->hasPermission($noRoleUser, 'clients.view'));
        $this->actingAs($noRoleUser)->get(route('clients.index'))->assertForbidden();
    }

    public function test_multi_role_explicit_union_and_cross_centre_clinical_isolation(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $kigAdmission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $mwanzaAdmission = Admission::where('centre_id', $mwanza->id)->where('admission_status', 'active')->firstOrFail();

        // 17 & 18: Global Program Manager explicitly assigned secondary psychologist role scoped ONLY to KIG-ME
        // MUST get psychology access in KIG-ME, MUST NOT bypass clinical centre scope into MZA-ME,
        // and MUST NOT receive Doctor or Nurse permissions.
        $programMgr = User::where('email', 'program@shms.local')->firstOrFail();
        $psychRole = Role::where('slug', 'psychologist')->firstOrFail();
        $programMgr->roles()->syncWithoutDetaching([
            $psychRole->id => ['centre_id' => $kigMen->id, 'is_primary' => false],
        ]);
        $programMgr = $programMgr->fresh();

        $this->assertTrue($programMgr->hasPermission('clinical.psychology'));
        $this->assertTrue($programMgr->hasPermission('clinical.confidential'));
        $this->assertFalse($programMgr->hasPermission('clinical.doctor'));
        $this->assertFalse($programMgr->hasPermission('clinical.nurse'));

        $this->actingAs($programMgr)
            ->get(route('clinical.psychologist', ['centre_id' => $kigMen->id, 'client_id' => $kigAdmission->client_id]))
            ->assertOk();

        // Global primary role CANNOT bypass clinical centre scope into unassigned Mwanza centre
        $this->actingAs($programMgr)
            ->get(route('clinical.psychologist', ['centre_id' => $mwanza->id]))
            ->assertForbidden();
        $this->actingAs($programMgr)
            ->get(route('clients.show', ['client' => $mwanzaAdmission->client_id, 'tab' => 'assessment']))
            ->assertForbidden();

        // Standard Kigamboni Doctor cannot access Mwanza clinical chart
        $kigDoctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $this->actingAs($kigDoctor)
            ->get(route('clinical.doctor', ['centre_id' => $mwanza->id]))
            ->assertForbidden();
        $this->actingAs($kigDoctor)
            ->get(route('clients.show', ['client' => $mwanzaAdmission->client_id, 'tab' => 'doctor']))
            ->assertForbidden();
    }

    public function test_authorized_centre_doctor_and_nurse_can_read_reception_arrival_summary_only(): void
    {
        Storage::fake('local');

        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $kigDoctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $mwanzaNurse = User::where('email', 'nurse.mwanza@shms.local')->firstOrFail();
        $kigNurse = $this->createScopedRoleUser('nurse', $kigMen, 'nurse');
        $receptionist = $this->createScopedRoleUser('receptionist', $kigMen);

        $client = Client::create([
            'client_code' => 'SH-2026-ARR99',
            'full_name' => 'Arrival Summary Test Client',
            'gender' => 'Male',
            'primary_substance' => 'Alcohol',
            'status' => 'prospect',
            'created_by' => $receptionist->id,
        ]);

        $docPath = UploadedFile::fake()->create('referral.pdf', 40, 'application/pdf')->store('intakes', 'local');
        $intake = AdmissionIntake::create([
            'intake_ref' => 'INT-2026-ARR99',
            'centre_id' => $kigMen->id,
            'client_id' => $client->id,
            'arrival_at' => now(),
            'arrival_mode' => 'with_guardian',
            'intake_stage' => AdmissionIntake::STAGE_AWAITING_CLINICAL,
            'supporting_documents' => [[
                'path' => $docPath,
                'label' => 'Referral Letter',
                'original_name' => 'referral.pdf',
            ]],
            'created_by' => $receptionist->id,
            'updated_by' => $receptionist->id,
        ]);

        // 19: Assigned centre Doctor & Nurse can read arrival summary and uploaded intake document
        $this->actingAs($kigDoctor)->get(route('reception.intakes.show', $intake))->assertOk()->assertSee('INT-2026-ARR99');
        $this->actingAs($kigDoctor)->get(route('files.intake.document', ['intake' => $intake->id, 'index' => 0]))->assertOk();
        $this->actingAs($kigNurse)->get(route('reception.intakes.show', $intake))->assertOk();
        $this->actingAs($kigNurse)->get(route('files.intake.document', ['intake' => $intake->id, 'index' => 0]))->assertOk();

        // Unrelated centre Nurse is denied; Doctor & Nurse cannot open full Reception workspace
        $this->actingAs($mwanzaNurse)->get(route('reception.intakes.show', $intake))->assertForbidden();
        $this->actingAs($mwanzaNurse)->get(route('files.intake.document', ['intake' => $intake->id, 'index' => 0]))->assertForbidden();
        $this->actingAs($kigDoctor)->get(route('reception.index'))->assertForbidden();
        $this->actingAs($kigNurse)->get(route('reception.index'))->assertForbidden();
    }

    public function test_rpt10_never_renders_confidential_psychotherapy_notes_for_any_role(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $psych = User::where('email', 'psych@shms.local')->firstOrFail();
        $counsellor = User::where('email', 'counsellor@shms.local')->firstOrFail();
        $kigNurse = $this->createScopedRoleUser('nurse', $kigMen, 'nurse');

        $secretMarker = 'RPT10_MUST_NEVER_LEAK_SECRET_NOTE_5522';
        TherapySession::create([
            'centre_id' => $kigMen->id,
            'admission_id' => $admission->id,
            'client_id' => $admission->client_id,
            'psychologist_id' => $psych->id,
            'session_date' => today()->toDateString(),
            'mode' => 'individual',
            'mood_state' => 'Stable',
            'relapse_risk' => 'low',
            'progress_score' => 4,
            'confidential_clinical_notes' => $secretMarker,
            'parent_safe_summary' => 'Safe recovery summary for RPT-10 verification.',
        ]);

        // 20: RPT-10 NEVER exposes confidential_clinical_notes to Psychologist, Doctor, Counsellor, or Nurse
        foreach ([$psych, $doctor, $counsellor, $kigNurse] as $clinicalUser) {
            $res = $this->actingAs($clinicalUser)->get(route('reports.show', 'RPT-10'))->assertOk();
            $res->assertSee('Safe recovery summary for RPT-10 verification.');
            $res->assertDontSee($secretMarker);
        }
    }

    public function test_suicide_risk_alerts_never_notify_top_director_or_manager(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $client = $admission->client;

        $psych = User::where('email', 'psych@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $programMgr = User::where('email', 'program@shms.local')->firstOrFail();

        SystemNotification::where('category', 'suicide_risk_alert')->delete();

        // 21: High suicide risk alert goes strictly to centre clinical staff, NEVER Top Director/Manager/Program Manager
        $this->actingAs($psych)->post(route('clients.pimifo.assessment.save', $client), [
            'section_group' => 'mental_safety',
            'mental_section' => '1',
            'suicide_risk_level' => 'high_urgent',
            'suicide_ideation_now' => '1',
        ])->assertRedirect();

        $notifiedUserIds = SystemNotification::where('category', 'suicide_risk_alert')
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->assertContains((int) $doctor->id, $notifiedUserIds);
        $this->assertContains((int) $psych->id, $notifiedUserIds);
        $this->assertNotContains((int) $director->id, $notifiedUserIds);
        $this->assertNotContains((int) $manager->id, $notifiedUserIds);
        $this->assertNotContains((int) $programMgr->id, $notifiedUserIds);
    }
}
