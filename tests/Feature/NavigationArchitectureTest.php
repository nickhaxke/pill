<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ExpenseRequisition;
use App\Models\HrLeaveRequest;
use App\Models\HrPayrollRun;
use App\Models\Role;
use App\Models\User;
use App\Support\NavigationRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NavigationArchitectureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_all_18_roles_resolve_permission_driven_navigation_cleanly(): void
    {
        $registry = app(NavigationRegistry::class);

        // Verify all 18 roles exist in DB (12 system + 6 extended)
        $allRoles = Role::orderBy('id')->get();
        $this->assertCount(18, $allRoles);

        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $directorNav = $registry->forUser($director, Request::create('/dashboard'));

        // Top Director (Option A) sees 8 non-clinical operational domains + separate Settings & Governance section
        $this->assertCount(8, $directorNav['domains']);
        $this->assertNotContains('clinical_recovery', array_column($directorNav['domains'], 'key'));
        $this->assertNotNull($directorNav['governance']);
        $this->assertCount(4, $directorNav['governance']['items']);

        // Every one of the 12 system roles resolves without error and respects boundaries
        $systemRoleExpectations = [
            'top_director' => ['domains' => ['client_management', 'house_operations', 'aftercare', 'kitchen_meals', 'inventory_facilities', 'finance_cashier', 'human_resources', 'reports_intelligence'], 'gov' => true],
            'manager' => ['domains' => ['client_management', 'house_operations', 'aftercare', 'kitchen_meals', 'inventory_facilities', 'finance_cashier', 'human_resources', 'reports_intelligence'], 'gov' => true],
            'program_manager' => ['domains' => ['client_management', 'house_operations', 'aftercare', 'inventory_facilities', 'reports_intelligence'], 'gov' => false],
            'assistant_manager' => ['domains' => ['client_management', 'house_operations', 'kitchen_meals', 'inventory_facilities', 'finance_cashier', 'human_resources', 'reports_intelligence'], 'gov' => false],
            'accountant' => ['domains' => ['client_management', 'inventory_facilities', 'finance_cashier', 'reports_intelligence'], 'gov' => false],
            'head_supervisor' => ['domains' => ['client_management', 'house_operations', 'aftercare', 'kitchen_meals', 'inventory_facilities', 'finance_cashier', 'human_resources', 'reports_intelligence'], 'gov' => false],
            'assistant_supervisor' => ['domains' => ['client_management', 'house_operations', 'kitchen_meals', 'inventory_facilities', 'reports_intelligence'], 'gov' => false],
            'cook' => ['domains' => ['kitchen_meals', 'inventory_facilities', 'reports_intelligence'], 'gov' => false],
            'doctor' => ['domains' => ['client_management', 'clinical_recovery', 'reports_intelligence'], 'gov' => false],
            'nurse' => ['domains' => ['client_management', 'clinical_recovery', 'inventory_facilities', 'reports_intelligence'], 'gov' => false],
            'psychologist' => ['domains' => ['client_management', 'clinical_recovery', 'house_operations', 'inventory_facilities', 'reports_intelligence'], 'gov' => false],
            'counsellor' => ['domains' => ['client_management', 'clinical_recovery', 'house_operations', 'inventory_facilities', 'reports_intelligence'], 'gov' => false],
        ];

        foreach ($systemRoleExpectations as $roleSlug => $expected) {
            $u = User::where('role_key', $roleSlug)->firstOrFail();
            $nav = $registry->forUser($u, Request::create('/dashboard'));
            $domainKeys = array_column($nav['domains'], 'key');

            $this->assertSame($expected['domains'], $domainKeys, "Unexpected domains for system role {$roleSlug}");
            if ($expected['gov']) {
                $this->assertNotNull($nav['governance'], "Expected governance section for {$roleSlug}");
            } else {
                $this->assertNull($nav['governance'], "Unexpected governance section for {$roleSlug}");
            }
        }

        // All 6 extended roles unlock their exact domains when assigned as secondary roles
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $extendedChecks = [
            'centre_manager' => ['expect_domain' => 'human_resources', 'expect_route' => 'hr.index'],
            'cashier' => ['expect_domain' => 'finance_cashier', 'expect_route' => 'billing.index'],
            'receptionist' => ['expect_domain' => 'client_management', 'expect_route' => 'reception.index'],
            'hr_manager' => ['expect_domain' => 'human_resources', 'expect_gov' => true],
            'storekeeper' => ['expect_domain' => 'inventory_facilities', 'expect_route' => 'inventory.index'],
            'aftercare_coordinator' => ['expect_domain' => 'aftercare', 'expect_route' => 'aftercare.index'],
        ];

        foreach ($extendedChecks as $extSlug => $check) {
            $extRole = Role::where('slug', $extSlug)->firstOrFail();
            $baseUser = User::factory()->create([
                'role_key' => UserRole::Cook->value,
                'scope_mode' => 'single',
                'is_active' => true,
            ]);
            $baseUser->centres()->sync([$kigMen->id => ['is_primary' => true]]);
            $baseUser->roles()->sync([$extRole->id => ['centre_id' => $kigMen->id, 'is_primary' => false]]);

            $nav = $registry->forUser($baseUser->fresh(), Request::create('/dashboard'));
            $domainKeys = array_column($nav['domains'], 'key');

            $this->assertContains($check['expect_domain'], $domainKeys, "Extended role {$extSlug} did not unlock {$check['expect_domain']}");
            if (! empty($check['expect_gov'])) {
                $this->assertNotNull($nav['governance'], "Extended role {$extSlug} did not unlock governance");
            }
            if (! empty($check['expect_route'])) {
                $allItemRoutes = [];
                foreach ($nav['domains'] as $d) {
                    foreach ($d['items'] as $item) {
                        $allItemRoutes[] = $item['route'];
                    }
                }
                $this->assertContains($check['expect_route'], $allItemRoutes, "Extended role {$extSlug} missing route {$check['expect_route']}");
            }
        }
    }

    public function test_multi_role_combined_navigation_and_role_aware_dashboard(): void
    {
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $nurse = User::where('email', 'nurse.mwanza@shms.local')->firstOrFail();
        $cashierRole = Role::where('slug', 'cashier')->firstOrFail();
        $hrRole = Role::where('slug', 'hr_manager')->firstOrFail();

        // Pure Nurse: sees Clinical & Inventory, NO Aftercare, NO Finance, NO HR, NO Settings
        $beforeRes = $this->actingAs($nurse)->get(route('dashboard'))->assertOk();
        $beforeRes->assertSee('Clinical &amp; Recovery', false);
        $beforeRes->assertDontSee('Aftercare Management');
        $beforeRes->assertDontSee('Finance &amp; Cashier', false);
        $beforeRes->assertDontSee('Human Resources');
        $beforeRes->assertDontSee('Today&#039;s Collections', false);
        $beforeRes->assertDontSee('Settings &amp; Governance', false);

        // Attach Cashier + HR Manager as secondary roles
        $nurse->roles()->syncWithoutDetaching([
            $cashierRole->id => ['centre_id' => $kigMen->id, 'is_primary' => false],
            $hrRole->id => ['centre_id' => $kigMen->id, 'is_primary' => false],
        ]);

        // Combined Multi-Role Nurse now sees Clinical + Finance + HR + Settings Center (without Master Lookups / Audit Log)
        $afterRes = $this->actingAs($nurse->fresh())->get(route('dashboard'))->assertOk();
        $afterRes->assertSee('Clinical &amp; Recovery', false);
        $afterRes->assertSee('Finance &amp; Cashier', false);
        $afterRes->assertSee('Human Resources');
        $afterRes->assertSee('Settings &amp; Governance', false);
        $afterRes->assertSee(route('billing.index'), false);
        $afterRes->assertSee(route('hr.index', ['tab' => 'employees']), false);
        $afterRes->assertSee(route('settings.center'), false);
        $afterRes->assertDontSee(route('admin.audit'), false);

        // And backend routes for combined secondary roles actually return 200 OK
        $this->actingAs($nurse->fresh())->get(route('billing.index'))->assertOk();
        $this->actingAs($nurse->fresh())->get(route('hr.index'))->assertOk();
        $this->actingAs($nurse->fresh())->get(route('settings.center'))->assertOk();
        $this->actingAs($nurse->fresh())->get(route('admin.audit'))->assertForbidden();
    }

    public function test_active_route_highlighting_expand_collapse_mobile_drawer_and_translations(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();

        // Visit an Operations route in English
        $this->actingAs($director)->post(route('context.locale'), ['locale' => 'en'])->assertRedirect();
        $resEn = $this->actingAs($director)->get(route('operations.incidents'))->assertOk();
        $resEn->assertSee('data-nav-domain-wrapper="house_operations" data-nav-domain-active="1"', false);
        $resEn->assertSee('aria-expanded="true"', false);
        $resEn->assertSee('toggleShmsNavDomain(this)', false);
        $resEn->assertSee('id="mobile-menu-drawer"', false);
        $resEn->assertSee('aria-current="page"', false);
        $resEn->assertSee('Settings &amp; Governance', false);
        // Mobile bottom nav points to Settings Center, not legacy /admin/users
        $resEn->assertSee('nav-panel-mobile-house_operations', false);
        $this->assertDoesNotMatchRegularExpression('/\bshms\.(?!local\b)[a-z0-9_]+/', $resEn->getContent());

        // Visit HR & Aftercare in Kiswahili — verify clean breadcrumbs & zero raw keys
        $this->actingAs($director)->post(route('context.locale'), ['locale' => 'sw'])->assertRedirect();
        $hrSw = $this->actingAs($director)->get(route('hr.index', ['tab' => 'attendance']))->assertOk();
        $hrSw->assertSee('Rasilimali Watu (HR)');
        $hrSw->assertSee('Mahudhurio ya Watumishi');
        $hrSw->assertDontSee('hr.index');
        $this->assertDoesNotMatchRegularExpression('/\bshms\.(?!local\b)[a-z0-9_]+/', $hrSw->getContent());

        $aftSw = $this->actingAs($director)->get(route('aftercare.index'))->assertOk();
        $aftSw->assertSee('Ufuatiliaji Baada ya Kuruhusiwa');
        $aftSw->assertDontSee('aftercare.index');
        $this->assertDoesNotMatchRegularExpression('/\bshms\.(?!local\b)[a-z0-9_]+/', $aftSw->getContent());
    }

    public function test_direct_route_security_boundaries_clinical_finance_files_and_settings(): void
    {
        Storage::fake('local');

        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $asstSup = User::where('role_key', 'assistant_supervisor')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $client = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();

        // 1. Maintenance blocked for Accountant, Cook, and pure Doctor; allowed for Supervisor
        $this->actingAs($accountant)->get(route('maintenance.index'))->assertForbidden();
        $this->actingAs($cook)->get(route('maintenance.index'))->assertForbidden();
        $this->actingAs($doctor)->get(route('maintenance.index'))->assertForbidden();
        $this->actingAs($sup)->get(route('maintenance.index'))->assertOk();

        // 2. Requisitions blocked for pure Doctor; allowed for Accountant, Cook, Supervisor
        $this->actingAs($doctor)->get(route('requisitions.index'))->assertForbidden();
        $this->actingAs($accountant)->get(route('requisitions.index'))->assertOk();
        $this->actingAs($cook)->get(route('requisitions.index'))->assertOk();

        // 3. Client 360 direct-URL tab confidentiality & billing boundaries
        $this->actingAs($asstSup)->get(route('clients.show', ['client' => $client->id, 'tab' => 'doctor']))->assertForbidden();
        $this->actingAs($asstSup)->get(route('clients.show', ['client' => $client->id, 'tab' => 'billing']))->assertForbidden();
        $this->actingAs($doctor)->get(route('clients.show', ['client' => $client->id, 'tab' => 'billing']))->assertForbidden();
        $this->actingAs($doctor)->get(route('clients.show', ['client' => $client->id, 'tab' => 'doctor']))->assertOk();

        // 4. SecureFileController blocks unauthorized staff from financial requisition quotes
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $quotePath = UploadedFile::fake()->image('quote.jpg')->store('quotes', 'local');
        $req = ExpenseRequisition::create([
            'req_no' => 'REQ-SEC-001',
            'centre_id' => $kigMen->id,
            'requested_by' => $sup->id,
            'category' => 'maintenance',
            'title' => 'Gate welding quote',
            'justification' => 'Urgent gate repair',
            'estimated_total' => 50000,
            'status' => 'submitted',
            'quote_photo_path' => $quotePath,
        ]);
        $this->actingAs($cook)->get(route('files.requisition.quote', $req))->assertForbidden();
        $this->actingAs($accountant)->get(route('files.requisition.quote', $req))->assertOk();
        $this->actingAs($sup)->get(route('files.requisition.quote', $req))->assertOk();

        // 5. Accountant Reports Hub does not advertise 403-returning reports (RPT-06/07/16/17)
        $acctHub = $this->actingAs($accountant)->get(route('reports.hub'))->assertOk();
        $acctHub->assertDontSee('RPT-16');
        $acctHub->assertDontSee('RPT-17');
        $acctHub->assertDontSee('RPT-06');
        $acctHub->assertDontSee('RPT-07');

        // 6. Settings Center system-role overwrite protection
        $this->actingAs($director)->post(route('settings.center.roles.store'), [
            'name' => 'Top Director',
            'tier_group' => 'hq',
            'scope_mode' => 'global',
        ])->assertForbidden();
        $this->assertTrue(Role::where('slug', 'top_director')->firstOrFail()->is_system);

        // 7. Settings Center Users page renders ALL 18 roles (no $roles->take(10) role stripping!)
        $usersSettingsRes = $this->actingAs($director)->get(route('settings.center.show', 'users'))->assertOk();
        $usersSettingsRes->assertSee('Aftercare Coordinator');
        $usersSettingsRes->assertSee('Storekeeper');
        $usersSettingsRes->assertSee('HR Manager');

        // 8. Non-global HR Manager cannot approve cross-centre leave or payroll
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();
        $hrRole = Role::where('slug', 'hr_manager')->firstOrFail();
        $sup->roles()->syncWithoutDetaching([$hrRole->id => ['centre_id' => $kigMen->id, 'is_primary' => false]]);

        $mwanzaStaff = User::where('email', 'nurse.mwanza@shms.local')->firstOrFail();
        $mwanzaLeave = HrLeaveRequest::create([
            'user_id' => $mwanzaStaff->id,
            'centre_id' => $mwanza->id,
            'leave_type' => 'annual',
            'start_date' => today()->addDays(2)->toDateString(),
            'end_date' => today()->addDays(4)->toDateString(),
            'status' => 'pending',
        ]);
        $this->actingAs($sup->fresh())->post(route('hr.leave.decide', $mwanzaLeave), ['decision' => 'approved'])->assertForbidden();

        $mwanzaRun = HrPayrollRun::create([
            'run_code' => 'PAY-MWZ-TEST',
            'centre_id' => $mwanza->id,
            'payroll_month' => now()->format('Y-m'),
            'status' => 'draft',
            'created_by' => $director->id,
        ]);
        $this->actingAs($sup->fresh())->post(route('hr.payroll.approve', $mwanzaRun))->assertForbidden();
    }

    public function test_centre_scope_and_global_navigation_and_user_role_preservation(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $sup = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $kigMen = Centre::where('code', 'KIG-ME')->firstOrFail();
        $mwanza = Centre::where('code', 'MWZ-ME')->firstOrFail();

        // Global role sees centre switcher with All Centres; single-centre supervisor sees only assigned centre badge
        $dirRes = $this->actingAs($director)->get(route('dashboard'))->assertOk();
        $dirRes->assertSee('All Centres');
        $dirRes->assertSee($mwanza->name);

        $supRes = $this->actingAs($sup)->get(route('dashboard'))->assertOk();
        $supRes->assertSee($kigMen->name);
        $supRes->assertDontSee('All Centres');

        // Saving user-role assignments with roles beyond #10 preserves ALL selected roles (no take(10) loss)
        $aftercareRole = Role::where('slug', 'aftercare_coordinator')->firstOrFail();
        $storekeeperRole = Role::where('slug', 'storekeeper')->firstOrFail();
        $cashierRole = Role::where('slug', 'cashier')->firstOrFail();

        $this->actingAs($director)->post(route('settings.center.users.assign', $sup), [
            'role_ids' => [$aftercareRole->id, $storekeeperRole->id, $cashierRole->id],
        ])->assertRedirect();

        $assignedSlugs = $sup->fresh()->roles()->pluck('roles.slug')->all();
        $this->assertContains('aftercare_coordinator', $assignedSlugs);
        $this->assertContains('storekeeper', $assignedSlugs);
        $this->assertContains('cashier', $assignedSlugs);
    }
}
