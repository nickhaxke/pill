<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Admission;
use App\Models\AuditLog;
use App\Models\Centre;
use App\Models\Client;
use App\Models\MedicalConsultation;
use App\Models\NursingVital;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2a1MicroHardeningSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function createScopedUser(string $roleSlug, Centre $centre, string $roleKey = 'assistant_supervisor'): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create([
            'role_key' => $roleKey,
            'scope_mode' => 'single',
            'is_active' => true,
        ]);
        $user->centres()->sync([$centre->id => ['is_primary' => true]]);
        $user->roles()->sync([$role->id => ['centre_id' => $centre->id, 'is_primary' => true]]);

        return $user->fresh();
    }

    public function test_sec01_rpt02_intake_sheet_isolates_clinical_phi_from_non_clinical_roles(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $client = $admission->client;

        $client->update([
            'primary_substance' => 'SENTINEL_HEROIN_93',
            'secondary_substances' => 'SENTINEL_KHAT_94',
            'allergies' => 'SENTINEL_ALLERGY_SULFA_91',
            'chronic_conditions' => 'SENTINEL_ASTHMA_92',
        ]);
        $admission->update([
            'screening_hiv' => 'positive',
            'screening_hep_b' => 'positive',
            'screening_tb_general' => 'suspected',
        ]);

        // Cashier has no clients.view -> direct RPT-02 URL is strictly 403 Forbidden
        $cashier = $this->createScopedUser('cashier', $kigMen);
        $this->actingAs($cashier)->get(route('reports.client.intake', $admission))->assertForbidden();

        // Non-clinical roles holding clients.view can print administrative intake sheet, NEVER clinical PHI
        $nonClinicalUsers = [
            $this->createScopedUser('receptionist', $kigMen),
            $this->createScopedUser('aftercare_coordinator', $kigMen),
            User::where('email', 'sup.kigmen@shms.local')->firstOrFail(),
            User::where('email', 'manager@shms.local')->firstOrFail(),
            User::where('email', 'director@shms.local')->firstOrFail(),
            User::where('email', 'program@shms.local')->firstOrFail(),
        ];

        foreach ($nonClinicalUsers as $u) {
            $res = $this->actingAs($u)->get(route('reports.client.intake', $admission))->assertOk();
            $res->assertSee($admission->admission_code)
                ->assertSee($client->full_name)
                ->assertDontSee('SENTINEL_HEROIN_93')
                ->assertDontSee('SENTINEL_KHAT_94')
                ->assertDontSee('SENTINEL_ALLERGY_SULFA_91')
                ->assertDontSee('SENTINEL_ASTHMA_92')
                ->assertDontSee('POSITIVE / POSITIVE / SUSPECTED');
        }

        // Authorized clinical staff in the assigned centre CAN view clinical intake screening details
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $kigNurse = $this->createScopedUser('nurse', $kigMen, 'nurse');
        $psych = User::where('email', 'psych@shms.local')->firstOrFail();

        foreach ([$doctor, $kigNurse, $psych] as $clinician) {
            $this->actingAs($clinician)
                ->get(route('reports.client.intake', $admission))
                ->assertOk()
                ->assertSee('SENTINEL_HEROIN_93')
                ->assertSee('SENTINEL_ALLERGY_SULFA_91')
                ->assertSee('SENTINEL_ASTHMA_92')
                ->assertSee('POSITIVE / POSITIVE / SUSPECTED');
        }

        // Cross-centre clinician is blocked by centre scope
        $mwzNurse = User::where('email', 'nurse.mwanza@shms.local')->firstOrFail();
        $this->actingAs($mwzNurse)->get(route('reports.client.intake', $admission))->assertForbidden();

        // Global non-clinical user assigned secondary clinical role ONLY to Mwanza must NOT see Kigamboni clinical PHI on RPT-02
        $programMgr = User::where('email', 'program@shms.local')->firstOrFail();
        $psychRole = Role::where('slug', 'psychologist')->firstOrFail();
        $programMgr->roles()->syncWithoutDetaching([$psychRole->id => ['centre_id' => $mwanza->id, 'is_primary' => false]]);
        $this->actingAs($programMgr->fresh())
            ->get(route('reports.client.intake', $admission))
            ->assertOk()
            ->assertDontSee('SENTINEL_ALLERGY_SULFA_91')
            ->assertDontSee('POSITIVE / POSITIVE / SUSPECTED');
    }

    public function test_sec02_edit_client_drawer_hides_clinical_fields_in_dom_for_non_clinical_staff(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $client = $admission->client;
        $client->update([
            'primary_substance' => 'SENTINEL_SUBSTANCE_DOM_66',
            'secondary_substances' => 'SENTINEL_SECONDARY_DOM_67',
            'allergies' => 'SENTINEL_ALLERGY_DOM_77',
            'chronic_conditions' => 'SENTINEL_CHRONIC_DOM_88',
        ]);

        $nonClinicalAdmissionsUsers = [
            User::where('email', 'sup.kigmen@shms.local')->firstOrFail(),
            User::where('email', 'manager@shms.local')->firstOrFail(),
            User::where('email', 'director@shms.local')->firstOrFail(),
        ];

        foreach ($nonClinicalAdmissionsUsers as $u) {
            $res = $this->actingAs($u)->get(route('clients.show', $client))->assertOk();
            $res->assertSee('id="editClientDrawer"', false)
                ->assertSee('name="full_name"', false)
                ->assertDontSee('name="primary_substance"', false)
                ->assertDontSee('name="secondary_substances"', false)
                ->assertDontSee('name="allergies"', false)
                ->assertDontSee('name="chronic_conditions"', false)
                ->assertDontSee('SENTINEL_SUBSTANCE_DOM_66')
                ->assertDontSee('SENTINEL_SECONDARY_DOM_67')
                ->assertDontSee('SENTINEL_ALLERGY_DOM_77')
                ->assertDontSee('SENTINEL_CHRONIC_DOM_88');
        }

        // Authorized clinical + admissions multi-role user DOES see clinical profile edit fields in assigned centre
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $headSupRole = Role::where('slug', 'head_supervisor')->firstOrFail();
        $doctor->roles()->syncWithoutDetaching([$headSupRole->id => ['centre_id' => $kigMen->id, 'is_primary' => false]]);

        $this->actingAs($doctor->fresh())
            ->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('name="allergies"', false)
            ->assertSee('SENTINEL_ALLERGY_DOM_77');
    }

    public function test_sec02_direct_put_clinical_field_modification_is_blocked_server_side(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $client = $admission->client;
        $client->update([
            'primary_substance' => 'Alcohol',
            'secondary_substances' => 'Cannabis',
            'allergies' => 'Penicillin',
            'chronic_conditions' => 'Hypertension',
        ]);

        $nonClinicalAdmissionsUsers = [
            User::where('email', 'sup.kigmen@shms.local')->firstOrFail(),
            User::where('email', 'manager@shms.local')->firstOrFail(),
            User::where('email', 'director@shms.local')->firstOrFail(),
        ];

        foreach ($nonClinicalAdmissionsUsers as $u) {
            foreach ([
                ['allergies' => 'Tampered Allergy'],
                ['chronic_conditions' => 'Tampered Condition'],
                ['primary_substance' => 'Tampered Substance'],
                ['secondary_substances' => 'Tampered Secondary'],
            ] as $tamperPayload) {
                $this->actingAs($u)->put(route('clients.update', $client), array_merge([
                    'full_name' => $client->full_name,
                    'gender' => $client->gender,
                ], $tamperPayload))->assertForbidden();
            }
        }

        // Roles without admissions.manage are blocked outright
        foreach ([
            $this->createScopedUser('receptionist', $kigMen),
            $this->createScopedUser('cashier', $kigMen),
            $this->createScopedUser('aftercare_coordinator', $kigMen),
            User::where('email', 'program@shms.local')->firstOrFail(),
        ] as $blockedUser) {
            $this->actingAs($blockedUser)->put(route('clients.update', $client), [
                'full_name' => 'Unauthorized Edit',
                'gender' => 'Male',
            ])->assertForbidden();
        }

        $client->refresh();
        $this->assertSame('Penicillin', $client->allergies);
        $this->assertSame('Hypertension', $client->chronic_conditions);
        $this->assertSame('Alcohol', $client->primary_substance);
        $this->assertSame('Cannabis', $client->secondary_substances);

        // Legitimate administrative update by Head Supervisor succeeds without clinical fields
        $headSup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $this->actingAs($headSup)->put(route('clients.update', $client), [
            'full_name' => $client->full_name,
            'alias_name' => 'Verified Admin Alias',
            'gender' => $client->gender,
            'phone' => '+255711223344',
        ])->assertRedirect();

        $client->refresh();
        $this->assertSame('Verified Admin Alias', $client->alias_name);
        $this->assertSame('+255711223344', $client->phone);
        $this->assertSame('Penicillin', $client->allergies);

        // Authorized clinical + admissions user CAN update clinical profile fields without leaking them into audit_logs
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $headSupRole = Role::where('slug', 'head_supervisor')->firstOrFail();
        $doctor->roles()->syncWithoutDetaching([$headSupRole->id => ['centre_id' => $kigMen->id, 'is_primary' => false]]);

        $this->actingAs($doctor->fresh())->put(route('clients.update', $client), [
            'full_name' => $client->full_name,
            'gender' => $client->gender,
            'allergies' => 'UPDATED_CLINICAL_ALLERGY_LATEX',
            'chronic_conditions' => 'UPDATED_CLINICAL_CONDITION_DIABETES',
        ])->assertRedirect();

        $client->refresh();
        $this->assertSame('UPDATED_CLINICAL_ALLERGY_LATEX', $client->allergies);

        $latestClientAudit = AuditLog::where('action', 'client.updated')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('UPDATED_CLINICAL_ALLERGY_LATEX', json_encode($latestClientAudit->new_values));
        $this->assertStringNotContainsString('UPDATED_CLINICAL_CONDITION_DIABETES', json_encode($latestClientAudit->new_values));
        $this->assertTrue($latestClientAudit->new_values['clinical_profile_updated'] ?? false);
    }

    public function test_sec03_new_clinical_audit_logs_and_csv_export_never_expose_phi(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $client = $admission->client;

        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();

        $this->actingAs($doctor)->post(route('clinical.doctor.consultations.store'), [
            'admission_id' => $admission->id,
            'chief_complaint' => 'Severe anxiety and tremor',
            'diagnosis' => 'SENTINEL_DIAGNOSIS_DELIRIUM_44',
            'treatment_plan' => 'Monitor closely',
        ])->assertRedirect();

        $this->actingAs($doctor)->post(route('clinical.doctor.labs.store'), [
            'admission_id' => $admission->id,
            'test_type' => 'SENTINEL_HIV_TEST_55',
            'tested_at' => today()->toDateString(),
            'result_summary' => 'Reactive',
        ])->assertRedirect();

        $this->actingAs($doctor)->post(route('clinical.doctor.prescriptions.store'), [
            'admission_id' => $admission->id,
            'drug_name' => 'SENTINEL_DRUG_HALOPERIDOL_66',
            'dosage' => '5mg',
            'route' => 'Oral',
            'freq_morning' => true,
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(5)->toDateString(),
        ])->assertRedirect();

        $this->actingAs($doctor)->post(route('clients.pimifo.assessment.save', $client), [
            'section_group' => 'mental_safety',
            'mental_section' => '1',
            'suicide_risk_level' => 'high_urgent',
            'suicide_ideation_now' => '1',
        ])->assertRedirect();

        // Newly written DB audit payloads must NOT contain raw diagnosis, drug, test_type, or suicide_risk
        $consultAudit = AuditLog::where('action', 'clinical.consultation_created')->latest('id')->firstOrFail();
        $this->assertArrayNotHasKey('diagnosis', $consultAudit->new_values ?? []);
        $this->assertArrayHasKey('consultation_id', $consultAudit->new_values ?? []);

        $labAudit = AuditLog::where('action', 'clinical.lab_uploaded')->latest('id')->firstOrFail();
        $this->assertArrayNotHasKey('test_type', $labAudit->new_values ?? []);
        $this->assertArrayHasKey('lab_record_id', $labAudit->new_values ?? []);

        $rxAudit = AuditLog::where('action', 'clinical.prescription_created')->latest('id')->firstOrFail();
        $this->assertArrayNotHasKey('drug', $rxAudit->new_values ?? []);
        $this->assertArrayHasKey('prescription_id', $rxAudit->new_values ?? []);

        $assessAudit = AuditLog::where('action', 'pimifo.assessment_saved')->latest('id')->firstOrFail();
        $this->assertArrayNotHasKey('suicide_risk', $assessAudit->new_values ?? []);
        $this->assertArrayHasKey('assessment_id', $assessAudit->new_values ?? []);

        // Top Director & Manager viewing UI and exporting CSV see events without PHI
        foreach ([$director, $manager] as $auditor) {
            $htmlRes = $this->actingAs($auditor)->get(route('admin.audit'))->assertOk();
            $htmlRes->assertSee('clinical.consultation_created')
                ->assertDontSee('SENTINEL_DIAGNOSIS_DELIRIUM_44')
                ->assertDontSee('SENTINEL_HIV_TEST_55')
                ->assertDontSee('SENTINEL_DRUG_HALOPERIDOL_66')
                ->assertDontSee('high_urgent');

            $csvRes = $this->actingAs($auditor)->get(route('admin.audit.export'))->assertOk();
            $csvContent = $csvRes->streamedContent();
            $this->assertStringContainsString('clinical.consultation_created', $csvContent);
            $this->assertStringNotContainsString('SENTINEL_DIAGNOSIS_DELIRIUM_44', $csvContent);
            $this->assertStringNotContainsString('SENTINEL_HIV_TEST_55', $csvContent);
            $this->assertStringNotContainsString('SENTINEL_DRUG_HALOPERIDOL_66', $csvContent);
            $this->assertStringNotContainsString('high_urgent', $csvContent);
        }
    }

    public function test_sec03_historical_audit_logs_containing_phi_are_redacted_without_destroying_forensic_rows(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();

        $histConsult = AuditLog::create([
            'user_id' => $doctor->id,
            'role_key' => 'doctor',
            'centre_id' => $kigMen->id,
            'action' => 'clinical.consultation_created',
            'auditable_type' => MedicalConsultation::class,
            'auditable_id' => 1,
            'new_values' => ['client_id' => 1, 'diagnosis' => 'HISTORICAL_BIPOLAR_99'],
            'reason' => 'HISTORICAL_CLINICAL_REASON_66',
        ]);

        $histMar = AuditLog::create([
            'user_id' => $doctor->id,
            'role_key' => 'nurse',
            'centre_id' => $kigMen->id,
            'action' => 'clinical.mar_recorded',
            'auditable_type' => Client::class,
            'auditable_id' => 1,
            'new_values' => ['drug' => 'HISTORICAL_DIAZEPAM_88', 'slot' => 'morning', 'status' => 'given'],
        ]);

        $histAssessment = AuditLog::create([
            'user_id' => $doctor->id,
            'role_key' => 'psychologist',
            'centre_id' => $kigMen->id,
            'action' => 'pimifo.assessment_saved',
            'auditable_type' => Client::class,
            'auditable_id' => 1,
            'new_values' => ['client_id' => 1, 'suicide_risk' => 'HISTORICAL_HIGH_URGENT_77', 'clearance' => 'hospital_referral'],
        ]);

        $histClientUpdate = AuditLog::create([
            'user_id' => $doctor->id,
            'role_key' => 'head_supervisor',
            'centre_id' => $kigMen->id,
            'action' => 'client.updated',
            'auditable_type' => Client::class,
            'auditable_id' => 1,
            'old_values' => ['full_name' => 'Test Client', 'allergies' => 'HISTORICAL_PENICILLIN_55'],
            'new_values' => ['full_name' => 'Test Client', 'allergies' => 'HISTORICAL_SULFA_56'],
        ]);

        // Legitimate non-clinical audit row remains visible
        AuditLog::create([
            'user_id' => $director->id,
            'role_key' => 'top_director',
            'centre_id' => $kigMen->id,
            'action' => 'billing.charge_posted',
            'auditable_type' => Client::class,
            'auditable_id' => 1,
            'new_values' => ['description' => 'VISIBLE_MONTHLY_FEE_2026', 'line_total' => 500000],
        ]);

        foreach ([$director, $manager] as $auditor) {
            $page = $this->actingAs($auditor)->get(route('admin.audit', ['per_page' => 100]))->assertOk();
            $page->assertSee('[REDACTED_CLINICAL_PHI]')
                ->assertSee('VISIBLE_MONTHLY_FEE_2026')
                ->assertDontSee('HISTORICAL_BIPOLAR_99')
                ->assertDontSee('HISTORICAL_CLINICAL_REASON_66')
                ->assertDontSee('HISTORICAL_DIAZEPAM_88')
                ->assertDontSee('HISTORICAL_HIGH_URGENT_77')
                ->assertDontSee('HISTORICAL_PENICILLIN_55')
                ->assertDontSee('HISTORICAL_SULFA_56');

            // Search side-channel on clinical reason text must not expose clinical log rows
            $this->actingAs($auditor)
                ->get(route('admin.audit', ['q' => 'HISTORICAL_CLINICAL_REASON_66']))
                ->assertOk()
                ->assertDontSee('clinical.consultation_created');

            // CSV export also redacts historical PHI while preserving legitimate security logs
            $csv = $this->actingAs($auditor)->get(route('admin.audit.export'))->assertOk()->streamedContent();
            $this->assertStringContainsString('[REDACTED_CLINICAL_PHI]', $csv);
            $this->assertStringContainsString('VISIBLE_MONTHLY_FEE_2026', $csv);
            $this->assertStringNotContainsString('HISTORICAL_BIPOLAR_99', $csv);
            $this->assertStringNotContainsString('HISTORICAL_CLINICAL_REASON_66', $csv);
            $this->assertStringNotContainsString('HISTORICAL_DIAZEPAM_88', $csv);
            $this->assertStringNotContainsString('HISTORICAL_HIGH_URGENT_77', $csv);
            $this->assertStringNotContainsString('HISTORICAL_PENICILLIN_55', $csv);
            $this->assertStringNotContainsString('HISTORICAL_SULFA_56', $csv);
        }

        // Underlying historical forensic database rows MUST remain untouched (zero silent deletion/mutation)
        $this->assertSame('HISTORICAL_BIPOLAR_99', $histConsult->fresh()->new_values['diagnosis']);
        $this->assertSame('HISTORICAL_DIAZEPAM_88', $histMar->fresh()->new_values['drug']);
        $this->assertSame('HISTORICAL_HIGH_URGENT_77', $histAssessment->fresh()->new_values['suicide_risk']);
        $this->assertSame('HISTORICAL_PENICILLIN_55', $histClientUpdate->fresh()->old_values['allergies']);
    }

    public function test_sec04_empty_role_ids_submission_revokes_all_roles_immediately(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $receptionist = $this->createScopedUser('receptionist', $kigMen);

        // Confirm Settings Users form renders the hidden submission marker
        $this->actingAs($director)
            ->get(route('settings.center.show', 'users'))
            ->assertOk()
            ->assertSee('name="role_ids_submitted" value="1"', false);

        // Positive path before revocation
        $this->actingAs($receptionist)->get(route('clients.index'))->assertOk();
        $this->actingAs($receptionist)->get(route('reception.index'))->assertOk();

        // Uncheck ALL roles (browser omits role_ids[], sends only role_ids_submitted=1)
        $this->actingAs($director)->post(route('settings.center.users.assign', $receptionist), [
            'role_ids_submitted' => '1',
        ])->assertRedirect(route('settings.center.show', 'users'));

        $this->assertDatabaseMissing('user_role', ['user_id' => $receptionist->id]);

        // Immediate revocation on the very next HTTP request
        $receptionist = $receptionist->fresh();
        $this->actingAs($receptionist)->get(route('clients.index'))->assertForbidden();
        $this->actingAs($receptionist)->get(route('reception.index'))->assertForbidden();

        // Self-lockout guard prevents admin from wiping all of their own roles
        $this->actingAs($director)->post(route('settings.center.users.assign', $director), [
            'role_ids_submitted' => '1',
        ])->assertSessionHasErrors('role_ids');
        $this->assertTrue($director->fresh()->roles()->exists());
    }

    public function test_sec05_custom_role_deactivation_and_permission_revocation_work_immediately(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();

        $aftercareViewId = Permission::where('slug', 'aftercare.view')->value('id');
        $clientsViewId = Permission::where('slug', 'clients.view')->value('id');

        // Create custom role via Settings Center
        $this->actingAs($director)->post(route('settings.center.roles.store'), [
            'name' => 'Recovery Liaison',
            'tier_group' => 'ops',
            'scope_mode' => 'single',
            'permission_ids' => [$aftercareViewId, $clientsViewId],
        ])->assertRedirect(route('settings.center.show', 'roles'));

        $customRole = Role::where('slug', 'recovery_liaison')->firstOrFail();
        $staff = User::factory()->create([
            'role_key' => UserRole::AssistantSupervisor->value,
            'scope_mode' => 'single',
            'is_active' => true,
        ]);
        $staff->centres()->sync([$kigMen->id => ['is_primary' => true]]);
        $staff->roles()->sync([$customRole->id => ['centre_id' => $kigMen->id, 'is_primary' => true]]);

        // Active custom role grants access
        $this->actingAs($staff->fresh())->get(route('aftercare.index'))->assertOk();
        $this->actingAs($staff->fresh())->get(route('clients.index'))->assertOk();

        // Deactivate custom role -> immediate revocation
        $this->actingAs($director)->post(route('settings.center.roles.toggle', $customRole))
            ->assertRedirect(route('settings.center.show', 'roles'));
        $this->assertFalse((bool) $customRole->fresh()->is_active);
        $this->actingAs($staff->fresh())->get(route('aftercare.index'))->assertForbidden();
        $this->actingAs($staff->fresh())->get(route('clients.index'))->assertForbidden();

        // Re-activate custom role -> access returns
        $this->actingAs($director)->post(route('settings.center.roles.toggle', $customRole))
            ->assertRedirect(route('settings.center.show', 'roles'));
        $this->actingAs($staff->fresh())->get(route('aftercare.index'))->assertOk();

        // Revoke aftercare.view from custom role via Settings -> immediate revocation of aftercare only
        $this->actingAs($director)->post(route('settings.center.roles.permissions', $customRole), [
            'permission_ids' => [$clientsViewId],
        ])->assertRedirect(route('settings.center.show', 'roles'));

        $this->actingAs($staff->fresh())->get(route('aftercare.index'))->assertForbidden();
        $this->actingAs($staff->fresh())->get(route('clients.index'))->assertOk();

        // SEC-05: Legacy roleEnum()->canManageGovernance() fallback removed from GovernanceController::users()
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $managerRole = Role::where('slug', 'manager')->firstOrFail();
        $settingsUsersId = Permission::where('slug', 'settings.users')->value('id');
        $remainingManagerPerms = $managerRole->permissions()->where('permissions.id', '!=', $settingsUsersId)->pluck('permissions.id')->all();

        $this->actingAs($director)->post(route('settings.center.roles.permissions', $managerRole), [
            'permission_ids' => $remainingManagerPerms,
        ])->assertRedirect();

        $this->actingAs($manager->fresh())->get(route('admin.users'))->assertForbidden();
    }

    public function test_sec05_option_a_blocks_clinical_permissions_on_top_director_and_preserves_multi_role_centres(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $topDirectorRole = Role::where('slug', 'top_director')->firstOrFail();
        $existingIds = $topDirectorRole->permissions()->pluck('permissions.id')->all();

        foreach (['clinical.doctor', 'clinical.nurse', 'clinical.psychology', 'clinical.counselling', 'clinical.confidential', 'clinical.confidential.break_glass'] as $clinicalSlug) {
            $clinicalPermId = Permission::where('slug', $clinicalSlug)->value('id');
            $this->actingAs($director)->post(route('settings.center.roles.permissions', $topDirectorRole), [
                'permission_ids' => array_merge($existingIds, [$clinicalPermId]),
            ])->assertForbidden();
        }

        // Top Director still has ZERO clinical.* permissions in DB
        $this->assertSame(
            0,
            $topDirectorRole->fresh()->permissions()->where('slug', 'like', 'clinical.%')->count()
        );

        // Authorized global Program Manager with secondary Psychologist role scoped to KIG-ME keeps multi-role & centre controls
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $programMgr = User::where('email', 'program@shms.local')->firstOrFail();
        $psychRole = Role::where('slug', 'psychologist')->firstOrFail();
        $programRole = Role::where('slug', 'program_manager')->firstOrFail();

        $this->actingAs($director)->post(route('settings.center.users.assign', $programMgr), [
            'role_ids_submitted' => '1',
            'role_ids' => [$programRole->id, $psychRole->id],
        ])->assertRedirect();

        // Assign explicit clinical centre KIG-ME to global user via updateUserCentres
        $this->actingAs($director)->post(route('admin.users.centres', $programMgr), [
            'centre_ids' => [$kigMen->id],
            'is_active' => 1,
        ])->assertRedirect();

        $this->actingAs($programMgr->fresh())
            ->get(route('clinical.psychologist', ['centre_id' => $kigMen->id]))
            ->assertOk();
        $this->actingAs($programMgr->fresh())
            ->get(route('clinical.psychologist', ['centre_id' => $mwanza->id]))
            ->assertForbidden();

        // Updating user profile role_key cleanly detaches old primary role without erasing unrelated secondary role
        $this->actingAs($director)->put(route('admin.users.update', $programMgr), [
            'name' => $programMgr->name,
            'role_key' => UserRole::Manager->value,
            'preferred_lang' => 'en',
        ])->assertRedirect();

        $updatedRoleSlugs = $programMgr->fresh()->roles()->pluck('slug')->all();
        $this->assertContains('manager', $updatedRoleSlugs);
        $this->assertContains('psychologist', $updatedRoleSlugs);
        $this->assertNotContains('program_manager', $updatedRoleSlugs);

        // Revoking KIG-ME clinical centre via updateUserCentres immediately revokes KIG-ME clinical access
        $this->actingAs($director)->post(route('admin.users.centres', $programMgr), [
            'centre_ids' => [],
            'is_active' => 1,
        ])->assertRedirect();

        $this->actingAs($programMgr->fresh())
            ->get(route('clinical.psychologist', ['centre_id' => $kigMen->id]))
            ->assertForbidden();
    }

    public function test_sec08_rpt01_parent_report_hides_raw_vitals_from_non_clinical_viewers(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $admission = Admission::where('centre_id', $kigMen->id)->where('admission_status', 'active')->firstOrFail();
        $client = $admission->client;
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $kigNurse = $this->createScopedUser('nurse', $kigMen, 'nurse');

        NursingVital::create([
            'centre_id' => $kigMen->id,
            'admission_id' => $admission->id,
            'client_id' => $client->id,
            'nurse_id' => $kigNurse->id,
            'recorded_at' => now(),
            'bp_systolic' => 147,
            'bp_diastolic' => 93,
            'pulse' => 89,
            'temp_c' => 37.8,
            'weight_kg' => 71.4,
            'nursing_note' => 'Routine nursing check',
        ]);

        MedicalConsultation::create([
            'centre_id' => $kigMen->id,
            'admission_id' => $admission->id,
            'client_id' => $client->id,
            'doctor_id' => $doctor->id,
            'consulted_at' => now(),
            'chief_complaint' => 'Routine check',
            'diagnosis' => 'SENTINEL_PRIVATE_DIAGNOSIS_RPT01',
            'parent_safe_note' => 'SENTINEL_APPROVED_WELLNESS_SUMMARY_2026',
        ]);

        // Non-clinical roles holding reports.parent see wellness summary & programme progress, NEVER raw vitals
        foreach ([
            User::where('email', 'director@shms.local')->firstOrFail(),
            User::where('email', 'manager@shms.local')->firstOrFail(),
            User::where('email', 'program@shms.local')->firstOrFail(),
            User::where('email', 'sup.kigmen@shms.local')->firstOrFail(),
        ] as $parentReportViewer) {
            $res = $this->actingAs($parentReportViewer)->get(route('reports.parent', $client))->assertOk();
            $res->assertSee('SENTINEL_APPROVED_WELLNESS_SUMMARY_2026')
                ->assertDontSee('147/93')
                ->assertDontSee('89 bpm')
                ->assertDontSee('37.8')
                ->assertDontSee('71.4 kg')
                ->assertDontSee('SENTINEL_PRIVATE_DIAGNOSIS_RPT01');
        }

        // Clinical vitals remain fully accessible to authorized clinical staff in the Clinical Workspace
        foreach ([$doctor, $kigNurse] as $clinician) {
            $this->actingAs($clinician)
                ->get(route('clients.show', ['client' => $client->id, 'tab' => 'vitals']))
                ->assertOk()
                ->assertSee('147/93')
                ->assertSee('37.8');
        }
    }

    public function test_sec05_remediation_blocks_manager_program_manager_and_global_clinical_escalation(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $clinicalDoctorPermId = Permission::where('slug', 'clinical.doctor')->value('id');
        $clinicalConfPermId = Permission::where('slug', 'clinical.confidential')->value('id');

        // 1. Direct POST to attach clinical.* permissions onto manager, program_manager, receptionist, cashier, aftercare_coordinator MUST return 403
        foreach (['manager', 'program_manager', 'receptionist', 'cashier', 'aftercare_coordinator'] as $nonClinicalSlug) {
            $role = Role::where('slug', $nonClinicalSlug)->firstOrFail();
            $existing = $role->permissions()->pluck('permissions.id')->all();

            $this->actingAs($director)->post(route('settings.center.roles.permissions', $role), [
                'permission_ids' => array_merge($existing, [$clinicalDoctorPermId]),
            ])->assertForbidden();

            $this->actingAs($director)->post(route('settings.center.roles.permissions', $role), [
                'permission_ids' => array_merge($existing, [$clinicalConfPermId]),
            ])->assertForbidden();

            $this->assertSame(
                0,
                $role->fresh()->permissions()->where('slug', 'like', 'clinical.%')->count(),
                "Role {$nonClinicalSlug} must not hold clinical.* permissions."
            );
        }

        // 2. Creating a global-scope custom role carrying clinical.* permissions MUST return 403
        $this->actingAs($director)->post(route('settings.center.roles.store'), [
            'name' => 'Global Clinical Escalation Attempt',
            'tier_group' => 'hq',
            'scope_mode' => 'global',
            'permission_ids' => [$clinicalDoctorPermId],
        ])->assertForbidden();

        // 3. Attaching a clinical role onto Top Director via assignUserRolesAndOrg MUST return 403
        $topDirectorRole = Role::where('slug', 'top_director')->firstOrFail();
        $psychRole = Role::where('slug', 'psychologist')->firstOrFail();
        $doctorRole = Role::where('slug', 'doctor')->firstOrFail();

        $this->actingAs($director)->post(route('settings.center.users.assign', $director), [
            'role_ids_submitted' => '1',
            'role_ids' => [$topDirectorRole->id, $psychRole->id],
        ])->assertForbidden();

        $this->actingAs($director)->post(route('settings.center.users.assign', $director), [
            'role_ids_submitted' => '1',
            'role_ids' => [$topDirectorRole->id, $doctorRole->id],
        ])->assertForbidden();

        // 4. Promoting a user holding an active secondary clinical role into Top Director via updateUser MUST return 403
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $programMgr = User::where('email', 'program@shms.local')->firstOrFail();
        $programMgr->roles()->syncWithoutDetaching([$psychRole->id => ['centre_id' => $kigMen->id, 'is_primary' => false]]);

        $this->actingAs($director)->put(route('admin.users.update', $programMgr), [
            'name' => $programMgr->name,
            'role_key' => UserRole::TopDirector->value,
            'preferred_lang' => 'en',
        ])->assertForbidden();
    }

    public function test_client_side_storage_never_persists_clinical_phi_in_local_storage(): void
    {
        $headSup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $psych = User::where('email', 'psych@shms.local')->firstOrFail();

        $admRes = $this->actingAs($headSup)->get(route('admissions.create'))->assertOk();
        $admRes->assertSee('ADM_PHI_EXCLUDED_FIELDS', false)
            ->assertSee("'screening_hiv'", false)
            ->assertSee("'screening_hep_b'", false)
            ->assertSee("'screening_tb_general'", false)
            ->assertSee('sessionStorage.setItem(ADM_DRAFT_KEY', false)
            ->assertDontSee('localStorage.setItem(ADM_DRAFT_KEY', false);

        $psychRes = $this->actingAs($psych)->get(route('clinical.psychologist'))->assertOk();
        $psychRes->assertSee('sessionStorage.getItem(key)', false)
            ->assertDontSee('localStorage.getItem(key)', false);
    }
}
