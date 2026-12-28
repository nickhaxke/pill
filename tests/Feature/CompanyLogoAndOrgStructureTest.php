<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use App\Services\CompanyProfileService;
use App\Services\OrgStructureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanyLogoAndOrgStructureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        CompanyProfileService::clearBrandCache();
    }

    public function test_director_can_upload_view_and_remove_institution_logo_across_app_and_login(): void
    {
        Storage::fake('public');

        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $logoFile = UploadedFile::fake()->image('institution-logo.png', 240, 240);

        // 1. Upload via dedicated Company Profile logo endpoint
        $this->actingAs($director)
            ->post(route('settings.center.company-profile.logo'), [
                'company_logo' => $logoFile,
            ])
            ->assertRedirect(route('settings.center.show', 'company_profile'))
            ->assertSessionHasNoErrors();

        $storedPath = (string) AppSetting::getVal('institution_logo_path', '');
        $this->assertNotSame('', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        // 2. Public logo route serves 200 OK even for guests (used on Login screen)
        auth()->logout();
        $this->get(route('branding.logo'))->assertOk();
        $this->get(route('login'))->assertOk()->assertSee('/branding/logo', false);

        // 3. Authenticated dashboard sidebar renders uploaded logo
        $this->actingAs($director)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('/branding/logo', false);

        // 4. Uploading logo alongside main Company Profile form ALSO saves both
        $logoFile2 = UploadedFile::fake()->image('institution-logo-v2.png', 200, 200);
        $this->actingAs($director)
            ->post(route('settings.center.update', 'company_profile'), [
                'settings' => [
                    'institution_name' => 'PIMIFO Sober House HQ',
                    'institution_email' => 'info@pimifo.or.tz',
                ],
                'company_logo' => $logoFile2,
            ])
            ->assertRedirect(route('settings.center.show', 'company_profile'))
            ->assertSessionHasNoErrors();

        $this->assertSame('PIMIFO Sober House HQ', AppSetting::getVal('institution_name'));
        $storedPath2 = (string) AppSetting::getVal('institution_logo_path', '');
        Storage::disk('public')->assertExists($storedPath2);

        // 5. Removing logo clears DB setting & returns 404 on /branding/logo
        $this->actingAs($director)
            ->post(route('settings.center.company-profile.logo'), [
                'remove_logo' => 1,
            ])
            ->assertRedirect(route('settings.center.show', 'company_profile'));

        $this->assertSame('', (string) AppSetting::getVal('institution_logo_path', ''));
        $this->get(route('branding.logo'))->assertNotFound();
    }

    public function test_live_org_structure_renders_updates_reporting_lines_and_blocks_cycles(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $manager = User::where('email', 'manager@shms.local')->firstOrFail();
        $supervisor = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $cook = User::where('email', 'cook.kigmen@shms.local')->firstOrFail();

        // 1. Both Director and regular staff can view Live Org Structure
        $this->actingAs($director)
            ->get(route('organization.structure'))
            ->assertOk()
            ->assertSee($director->name)
            ->assertSee($manager->name)
            ->assertSee('editReportingModal');

        $this->actingAs($director)
            ->get(route('settings.center.show', 'organization'))
            ->assertOk()
            ->assertSee('Live Organization Structure');

        $this->actingAs($cook)
            ->get(route('organization.structure'))
            ->assertOk()
            ->assertSee($director->name)
            ->assertDontSee('id="editReportingModal"', false);

        // 2. Unauthorized staff cannot edit reporting lines
        $this->actingAs($cook)
            ->post(route('organization.structure.reporting', $cook), [
                'reports_to_user_id' => $supervisor->id,
            ])
            ->assertForbidden();

        // 3. Director updates Cook to report to Head Supervisor
        $dept = Department::first();
        $pos = Position::first();

        $this->actingAs($director)
            ->post(route('organization.structure.reporting', $cook), [
                'reports_to_user_id' => $supervisor->id,
                'department_id' => $dept?->id,
                'position_id' => $pos?->id,
            ])
            ->assertRedirect(route('organization.structure'))
            ->assertSessionHasNoErrors();

        $this->assertSame($supervisor->id, (int) $cook->fresh()->reports_to_user_id);

        // Verify live tree immediately reflects Cook under Head Supervisor
        $tree = app(OrgStructureService::class)->buildTree();
        $cookRow = $tree['flat']->firstWhere('id', $cook->id);
        $this->assertSame($supervisor->name, $cookRow['manager_name']);

        // 4. Circular reporting chain is blocked (Director cannot report to subordinate Cook)
        $this->actingAs($director)
            ->post(route('organization.structure.reporting', $director), [
                'reports_to_user_id' => $cook->id,
            ])
            ->assertSessionHasErrors('reports_to_user_id');

        $this->assertNull($director->fresh()->reports_to_user_id);
    }
}
