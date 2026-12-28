<?php

namespace Tests\Feature;

use App\Models\Centre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ZeroCentreBootstrapAndAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // Simulate clean zero-client, zero-centre state while keeping all users & master data
        Schema::disableForeignKeyConstraints();
        DB::table('centre_user')->delete();
        DB::table('user_role')->update(['centre_id' => null]);
        DB::table('user_org_assignments')->update(['centre_id' => null]);
        DB::table('service_tariffs')->update(['centre_id' => null]);
        DB::table('rooms_beds')->delete();
        DB::table('clients')->delete();
        DB::table('centres')->delete();
        Schema::enableForeignKeyConstraints();
    }

    public function test_zero_centre_pages_render_cleanly_for_director_and_unassigned_staff(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $supervisor = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();

        $this->assertSame(0, Centre::count());
        $this->assertSame([], $supervisor->accessibleCentreIds());
        $this->assertSame([], $doctor->accessibleCentreIds());

        foreach ([
            '/dashboard',
            '/settings/center/centres',
            '/settings/center/users',
            '/admin/users',
            '/settings',
            '/maintenance',
            '/clients',
            '/cashier',
            '/hr',
            '/reports',
        ] as $uri) {
            $this->actingAs($director)->get($uri)->assertOk();
        }

        $this->actingAs($director)
            ->get('/settings/center/centres')
            ->assertSee('+ New Centre')
            ->assertSee('createCentreModal');

        $this->actingAs($supervisor)->get('/dashboard')->assertOk();
        $this->actingAs($doctor)->get('/dashboard')->assertOk();
    }

    public function test_director_can_create_centres_add_beds_and_assign_unassigned_users(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $supervisor = User::where('email', 'sup.kigmen@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();

        // 1. Create Centre 1 from Settings Center modal
        $this->actingAs($director)
            ->post(route('settings.centres.store'), [
                '_redirect_to' => 'settings_center',
                'code' => 'KIG-NEW',
                'name' => 'Kigamboni New Centre',
                'tier' => 'standard_men',
                'region' => 'Dar es Salaam',
                'bed_capacity' => 40,
            ])
            ->assertRedirect(route('settings.center.show', 'centres'));

        $centre1 = Centre::where('code', 'KIG-NEW')->firstOrFail();
        $this->assertSame('Kigamboni New Centre', $centre1->name);

        // 2. Add a Room & Bed to Centre 1 from Settings Center modal
        $this->actingAs($director)
            ->post(route('settings.beds.store', $centre1), [
                '_redirect_to' => 'settings_center',
                'room_name' => 'Room 101',
                'bed_label' => 'Bed A',
            ])
            ->assertRedirect(route('settings.center.show', 'centres'));

        $this->assertDatabaseHas('rooms_beds', [
            'centre_id' => $centre1->id,
            'room_name' => 'Room 101',
            'bed_label' => 'Bed A',
        ]);

        // 3. Create Centre 2 from legacy /settings?tab=centres endpoint
        $this->actingAs($director)
            ->post(route('settings.centres.store'), [
                'code' => 'MWZ-NEW',
                'name' => 'Mwanza New Centre',
                'tier' => 'mixed',
                'region' => 'Mwanza',
                'bed_capacity' => 25,
            ])
            ->assertRedirect(route('settings.index', ['tab' => 'centres']));

        $centre2 = Centre::where('code', 'MWZ-NEW')->firstOrFail();

        // 4. Reject assigning 2 centres to a single-centre role via /settings/center/users
        $this->actingAs($director)
            ->post(route('settings.center.users.assign', $supervisor), [
                'centre_ids_submitted' => 1,
                'centre_ids' => [$centre1->id, $centre2->id],
            ])
            ->assertSessionHasErrors('centre_ids');

        // 5. Assign single-centre Head Supervisor via /settings/center/users
        $this->actingAs($director)
            ->post(route('settings.center.users.assign', $supervisor), [
                'centre_ids_submitted' => 1,
                'centre_ids' => [$centre1->id],
            ])
            ->assertRedirect(route('settings.center.show', 'users'))
            ->assertSessionHasNoErrors();

        $this->assertSame([$centre1->id], $supervisor->fresh()->accessibleCentreIds());
        $this->assertDatabaseHas('centre_user', [
            'user_id' => $supervisor->id,
            'centre_id' => $centre1->id,
            'is_primary' => 1,
        ]);

        // 6. Assign multi-centre Doctor to both centres via /admin/users
        $this->actingAs($director)
            ->post(route('admin.users.centres', $doctor), [
                'centre_ids' => [$centre1->id, $centre2->id],
                'is_active' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing([$centre1->id, $centre2->id], $doctor->fresh()->accessibleCentreIds());

        // 7. Newly assigned supervisor can now access centre-bound operational pages
        $this->actingAs($supervisor->fresh())
            ->get('/operations/roll-call')
            ->assertOk();
    }
}
