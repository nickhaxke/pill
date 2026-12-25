<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShmsAllPagesAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_every_route_and_tab_renders_cleanly_in_english_and_kiswahili_with_mobile_drawer(): void
    {
        $director = User::where('email', 'director@shms.local')->firstOrFail();
        $doctor = User::where('email', 'doctor@shms.local')->firstOrFail();
        $client = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();
        $admission = $client->activeAdmission()->firstOrFail();
        $payment = ClientPayment::first();

        $loginRes = $this->get(route('login'))->assertOk();
        $this->assertDoesNotMatchRegularExpression('/\bshms\.(?!local\b)[a-z0-9_]+/', $loginRes->getContent());

        $urls = [
            route('dashboard'),
            route('reception.index', ['tab' => 'intake']),
            route('reception.index', ['tab' => 'queue']),
            route('reception.index', ['tab' => 'inquiries']),
            route('admissions.create'),
            route('clients.index'),
            route('clients.show', ['client' => $client->id, 'tab' => 'timeline']),
            route('clients.show', ['client' => $client->id, 'tab' => 'sessions']),
            route('clients.show', ['client' => $client->id, 'tab' => 'behavior']),
            route('clients.show', ['client' => $client->id, 'tab' => 'billing']),
            route('clients.show', ['client' => $client->id, 'tab' => 'belongings']),
            route('operations.roll-call'),
            route('operations.sessions'),
            route('operations.incidents'),
            route('operations.visitors'),
            route('operations.handover'),
            route('billing.index', ['client_id' => $client->id]),
            route('billing.tariffs'),
            route('kitchen.meals'),
            route('inventory.index', ['category' => 'all']),
            route('inventory.index', ['category' => 'kitchen_food']),
            route('inventory.index', ['category' => 'pharmacy_medical']),
            route('maintenance.index'),
            route('requisitions.index'),
            route('reports.hub'),
            route('reports.parent', $client),
            route('reports.client.statement', $client),
            route('reports.client.intake', $admission),
            route('reports.client.clearance', $admission),
            route('settings.index', ['tab' => 'lookups']),
            route('settings.index', ['tab' => 'centres']),
            route('settings.index', ['tab' => 'policies']),
            route('admin.users'),
            route('admin.audit'),
        ];

        if ($payment) {
            $urls[] = route('billing.receipt', $payment);
        }

        foreach (range(2, 20) as $rptNum) {
            if (in_array($rptNum, [8, 9, 10], true)) {
                continue;
            }
            $urls[] = route('reports.show', 'RPT-'.str_pad((string) $rptNum, 2, '0', STR_PAD_LEFT));
        }

        // Top Director Option A: non-clinical executive receives 403 on clinical workspaces, clinical client tabs & clinical reports
        $clinicalUrls = [
            route('clients.show', ['client' => $client->id, 'tab' => 'assessment']),
            route('clients.show', ['client' => $client->id, 'tab' => 'vitals']),
            route('clients.show', ['client' => $client->id, 'tab' => 'doctor']),
            route('clients.show', ['client' => $client->id, 'tab' => 'psychology']),
            route('clinical.doctor'),
            route('clinical.nurse'),
            route('clinical.psychologist'),
            route('reports.show', 'RPT-08'),
            route('reports.show', 'RPT-09'),
            route('reports.show', 'RPT-10'),
        ];
        foreach ($clinicalUrls as $cUrl) {
            $this->actingAs($director)->get($cUrl)->assertForbidden();
        }

        // Each clinical specialist renders their own authorized workspace & clinical reports cleanly in EN & SW
        $nurse = User::where('email', 'nurse.mwanza@shms.local')->firstOrFail();
        $psych = User::where('email', 'psych@shms.local')->firstOrFail();
        $clinicalSpecialistPages = [
            [$doctor, [
                route('clients.show', ['client' => $client->id, 'tab' => 'assessment']),
                route('clients.show', ['client' => $client->id, 'tab' => 'itp']),
                route('clients.show', ['client' => $client->id, 'tab' => 'vitals']),
                route('clients.show', ['client' => $client->id, 'tab' => 'doctor']),
                route('clients.show', ['client' => $client->id, 'tab' => 'psychology']),
                route('clinical.doctor'),
                route('reports.show', 'RPT-08'),
                route('reports.show', 'RPT-09'),
                route('reports.show', 'RPT-10'),
            ]],
            [$nurse, [route('clinical.nurse')]],
            [$psych, [route('clinical.psychologist')]],
        ];
        foreach (['en', 'sw'] as $locale) {
            foreach ($clinicalSpecialistPages as [$clinUser, $clinUrls]) {
                $this->actingAs($clinUser)->post(route('context.locale'), ['locale' => $locale])->assertRedirect();
                foreach ($clinUrls as $cUrl) {
                    $res = $this->actingAs($clinUser)->get($cUrl)->assertOk();
                    $this->assertDoesNotMatchRegularExpression(
                        '/\bshms\.(?!local\b)[a-z0-9_]+/',
                        $res->getContent(),
                        "Missing translation key detected on {$cUrl} ({$locale})"
                    );
                }
            }
        }

        foreach (['en', 'sw'] as $locale) {
            $this->actingAs($director)->post(route('context.locale'), ['locale' => $locale])->assertRedirect();

            foreach ($urls as $url) {
                $res = $this->actingAs($director)->get($url);
                $res->assertOk();
                $this->assertDoesNotMatchRegularExpression(
                    '/\bshms\.(?!local\b)[a-z0-9_]+/',
                    $res->getContent(),
                    "Missing translation key detected on {$url} ({$locale})"
                );
                $res->assertSee('id="mobile-menu-drawer"', false);
                $res->assertSee('toggleShmsMobileDrawer(true)', false);
                $res->assertSee('name="viewport"', false);

                $html = $res->getContent();
                if (str_contains($html, '<table')) {
                    $dom = new \DOMDocument;
                    libxml_use_internal_errors(true);
                    $dom->loadHTML($html);
                    libxml_clear_errors();
                    $xpath = new \DOMXPath($dom);
                    $tables = $xpath->query('//table');
                    foreach ($tables as $tbl) {
                        $ancestors = $xpath->query('ancestor::*[contains(@class, "overflow-x-auto")]', $tbl);
                        $this->assertGreaterThan(
                            0,
                            $ancestors->length,
                            "Unwrapped <table> without overflow-x-auto detected on {$url} ({$locale})"
                        );
                    }
                }
            }
        }
    }

    public function test_role_and_centre_adaptiveness_across_all_staff_roles(): void
    {
        $guestLogin = $this->get(route('login'))->assertOk();
        $this->assertEquals('en', app()->getLocale());
        $guestLogin->assertSee('Sign In');

        $roleChecks = [
            'cook.kigmen@shms.local' => ['allow' => ['kitchen.meals', 'inventory.index'], 'deny' => ['billing.index', 'admin.users', 'clinical.doctor']],
            'nurse.mwanza@shms.local' => ['allow' => ['clinical.nurse', 'clients.index'], 'deny' => ['billing.index', 'settings.index', 'clinical.psychologist']],
            'doctor@shms.local' => ['allow' => ['clinical.doctor', 'clients.index'], 'deny' => ['billing.index', 'admin.users']],
            'psych@shms.local' => ['allow' => ['clinical.psychologist', 'clients.index'], 'deny' => ['billing.index', 'settings.index']],
            'counsellor@shms.local' => ['allow' => ['clinical.psychologist', 'operations.sessions', 'clients.index'], 'deny' => ['billing.index', 'settings.index', 'admin.users']],
            'program@shms.local' => ['allow' => ['operations.sessions', 'clients.index', 'reports.hub'], 'deny' => ['clinical.doctor', 'clinical.nurse', 'clinical.psychologist', 'billing.index', 'admin.users']],
            'accountant@shms.local' => ['allow' => ['billing.index', 'billing.tariffs', 'requisitions.index', 'reports.hub', 'clients.index'], 'deny' => ['clinical.doctor', 'clinical.nurse', 'clinical.psychologist', 'operations.roll-call', 'kitchen.meals', 'inventory.index', 'admin.users']],
            'sup.kigmen@shms.local' => ['allow' => ['reception.index', 'operations.roll-call', 'operations.handover'], 'deny' => ['admin.users', 'settings.index']],
            'manager@shms.local' => ['allow' => ['billing.index', 'billing.tariffs', 'reports.hub', 'requisitions.index'], 'deny' => []],
        ];

        foreach ($roleChecks as $email => $rules) {
            $staff = User::where('email', $email)->firstOrFail();

            $this->actingAs($staff)->post(route('context.locale'), ['locale' => 'en'])->assertRedirect();
            $this->actingAs($staff)->get(route('dashboard'))
                ->assertOk()
                ->assertSee($staff->roleLabel('en'));

            foreach ($rules['allow'] as $routeName) {
                $this->actingAs($staff)->get(route($routeName))->assertOk();
            }

            foreach ($rules['deny'] as $routeName) {
                $this->actingAs($staff)->get(route($routeName))->assertForbidden();
            }
        }

        // Accountant clinical confidentiality shield on Client Chart
        $accountant = User::where('email', 'accountant@shms.local')->firstOrFail();
        $client = Client::where('client_code', 'SH-KIG-2026-014')->firstOrFail();
        $this->actingAs($accountant)->get(route('clients.show', ['client' => $client->id]))
            ->assertOk()
            ->assertDontSee('Penicillin');
        $this->actingAs($accountant)->get(route('clients.show', ['client' => $client->id, 'tab' => 'psychology']))->assertForbidden();
        $this->actingAs($accountant)->get(route('clients.show', ['client' => $client->id, 'tab' => 'vitals']))->assertForbidden();
        $this->actingAs($accountant)->get(route('clients.show', ['client' => $client->id, 'tab' => 'doctor']))->assertForbidden();
    }
}
