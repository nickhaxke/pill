<?php

namespace App\Support;

use App\Models\User;
use App\Services\AuthorizationService;
use Illuminate\Http\Request;

class NavigationRegistry
{
    public function __construct(
        private readonly AuthorizationService $authz,
    ) {}

    /**
     * Build the complete permission-driven navigation structure for the given user,
     * combining primary and secondary assigned roles from AuthorizationService.
     *
     * Feeds desktop sidebar, mobile drawer, and mobile quick navigation from one source.
     *
     * @return array{
     *     dashboard: array{key: string, label: string, url: string, route: string, icon: string, active: bool},
     *     domains: array<int, array{
     *         key: string,
     *         label: string,
     *         icon: string,
     *         active: bool,
     *         expanded: bool,
     *         items: array<int, array{key: string, label: string, url: string, route: string, permission: string, active: bool}>
     *     }>,
     *     governance: array{
     *         key: string,
     *         label: string,
     *         icon: string,
     *         active: bool,
     *         expanded: bool,
     *         items: array<int, array{key: string, label: string, url: string, route: string, permission: string, active: bool}>
     *     }|null,
     *     mobile_quick: array<int, array{key: string, label: string, url: string, icon: string, active: bool}>,
     *     effective_permissions: array<string, true>
     * }
     */
    public function forUser(User $user, ?Request $request = null): array
    {
        $req = $request ?? request();
        $perms = $this->authz->effectivePermissions($user);
        $has = static fn (string $slug): bool => isset($perms[$slug]);
        $hasAny = static function (array $slugs) use ($perms): bool {
            foreach ($slugs as $s) {
                if (isset($perms[$s])) {
                    return true;
                }
            }

            return false;
        };

        $receptionTab = (string) $req->query('tab', 'queue');
        $hrTab = (string) $req->query('tab', 'employees');
        $doctorTab = (string) $req->query('tab', '');
        if ($doctorTab === '' && $req->routeIs('clinical.doctor*')) {
            $doctorTab = ($req->filled('admission_id') || $req->filled('client_id')) ? 'residents' : 'arrivals';
        }

        // Pure role detection (must come before use in cook labels and elsewhere)
        $hasPsychOrCounselling = $has('clinical.psychology') || $has('clinical.counselling');
        $isCounsellingLabel = $has('clinical.counselling') && ! $has('clinical.psychology');
        $isPureDoctor = $has('clinical.doctor')
            && ! $hasAny(['reception.manage', 'admissions.manage', 'admissions.approve', 'operations.write', 'clinical.nurse', 'clinical.psychology', 'clinical.counselling']);
        $isPureNurse = $has('clinical.nurse')
            && ! $hasAny(['reception.manage', 'admissions.manage', 'admissions.approve', 'operations.write', 'clinical.doctor', 'clinical.psychology', 'clinical.counselling']);
        $isPurePsych = $hasPsychOrCounselling
            && ! $hasAny(['reception.manage', 'admissions.manage', 'admissions.approve', 'operations.override', 'clinical.doctor', 'clinical.nurse', 'finance.billing', 'inventory.manage', 'kitchen.manage']);

        // Default inventory category filter for dedicated kitchen/pharmacy specialists
        $inventoryParams = [];
        if (! $has('operations.write') && ! $has('admissions.manage') && ! $has('settings.inventory')) {
            if ($has('kitchen.manage') && ! $has('clinical.nurse')) {
                $inventoryParams = ['category' => 'kitchen_food'];
            } elseif ($has('clinical.nurse') && ! $has('kitchen.manage')) {
                $inventoryParams = ['category' => 'pharmacy_medical'];
            }
        }

        // Cook-specific sidebar labels (Stage 1: Cook sees Kitchen Food Store & Kitchen Requests)
        $isCook = $has('kitchen.manage')
            && ! $hasAny(['operations.write', 'admissions.manage', 'settings.inventory', 'clinical.doctor', 'clinical.nurse', 'clinical.psychology', 'clinical.counselling', 'finance.billing']);
        $inventoryStockLabel = $isCook ? __('shms.kitchen_food_store') : ($isPureNurse ? __('shms.pharmacy_stock') : __('shms.nav_sub_inv_stock'));
        $requisitionsLabel = $isCook ? __('shms.kitchen_requests') : __('shms.nav_sub_inv_requisitions');

        $canViewReports = $hasAny([
            'clients.view',
            'finance.billing',
            'finance.approve',
            'kitchen.manage',
            'inventory.manage',
            'reports.parent',
            'reports.executive',
            'clinical.doctor',
            'clinical.nurse',
            'clinical.psychology',
            'clinical.counselling',
        ]);

        // Nine Owner-Approved Operational Domains
        $rawDomains = [
            [
                'key' => 'client_management',
                'label' => __('shms.nav_domain_clients'),
                'icon' => 'users',
                'items' => [
                    [
                        'key' => 'reception',
                        'label' => __('shms.nav_reception'),
                        'url' => route('reception.index'),
                        'route' => 'reception.index',
                        'permission' => 'reception.manage',
                        'allowed' => $has('reception.manage'),
                        'active' => $req->routeIs('reception.*'),
                    ],
                    [
                        'key' => 'admissions',
                        'label' => __('shms.nav_sub_admissions'),
                        'url' => route('admissions.create'),
                        'route' => 'admissions.create',
                        'permission' => 'admissions.manage',
                        'allowed' => $has('admissions.manage'),
                        'active' => $req->routeIs('admissions.*'),
                    ],
                    [
                        'key' => 'admission_approvals',
                        'label' => __('shms.approvals_inbox_title'),
                        'url' => route('approvals.index'),
                        'route' => 'approvals.index',
                        'permission' => 'admissions.approve',
                        'allowed' => $has('admissions.approve') && ! $has('finance.approve'),
                        'active' => $req->routeIs('approvals.*'),
                    ],
                    [
                        'key' => 'clients_directory',
                        'label' => __('shms.nav_sub_clients_dir'),
                        'url' => route('clients.index'),
                        'route' => 'clients.index',
                        'permission' => 'clients.view',
                        'allowed' => $has('clients.view') && ! $isPureDoctor && ! $isPureNurse && ! $isPurePsych,
                        'active' => $req->routeIs('clients.*'),
                    ],
                ],
            ],
            [
                'key' => 'clinical_recovery',
                'label' => __('shms.nav_domain_clinical'),
                'icon' => 'heart_pulse',
                'items' => [
                    [
                        'key' => 'clinical_doctor',
                        'label' => $isPureDoctor ? (app()->getLocale() === 'sw' ? 'Wagonjwa' : 'Patients') : __('shms.nav_sub_clinical_doctor'),
                        'url' => route('clinical.doctor'),
                        'route' => 'clinical.doctor',
                        'permission' => 'clinical.doctor',
                        'allowed' => $has('clinical.doctor'),
                        'active' => $req->routeIs('clinical.doctor*') || ($isPureDoctor && $req->routeIs('clients.*')),
                    ],
                    [
                        'key' => 'clinical_nurse',
                        'label' => __('shms.nav_sub_clinical_nurse'),
                        'url' => route('clinical.nurse'),
                        'route' => 'clinical.nurse',
                        'permission' => 'clinical.nurse',
                        'allowed' => $has('clinical.nurse'),
                        'active' => $req->routeIs('clinical.nurse*') || ($isPureNurse && $req->routeIs('clients.*')),
                    ],
                    [
                        'key' => 'clinical_psychologist',
                        'label' => $isCounsellingLabel ? __('shms.nav_sub_clinical_counselling') : __('shms.nav_sub_clinical_psych'),
                        'url' => route('clinical.psychologist'),
                        'route' => 'clinical.psychologist',
                        'permission' => 'clinical.psychology',
                        'allowed' => $hasPsychOrCounselling,
                        'active' => $req->routeIs('clinical.psychologist*') || ($isPurePsych && $req->routeIs('clients.*')),
                    ],
                ],
            ],
            [
                'key' => 'house_operations',
                'label' => __('shms.nav_domain_operations'),
                'icon' => 'check_circle',
                'items' => [
                    [
                        'key' => 'ops_hub',
                        'label' => app()->getLocale() === 'sw' ? 'Kituo cha Nyumba (Hub)' : 'House Operations Hub',
                        'url' => route('operations.hub'),
                        'route' => 'operations.hub',
                        'permission' => 'operations.write',
                        'allowed' => $has('operations.write') && ! $isPurePsych,
                        'active' => $req->routeIs('operations.hub'),
                    ],
                    [
                        'key' => 'ops_roll_call',
                        'label' => __('shms.nav_sub_ops_roll_call'),
                        'url' => route('operations.roll-call'),
                        'route' => 'operations.roll-call',
                        'permission' => 'operations.write',
                        'allowed' => $has('operations.write') && ! $isPurePsych,
                        'active' => $req->routeIs('operations.roll-call*'),
                    ],
                    [
                        'key' => 'ops_sessions',
                        'label' => __('shms.nav_sub_ops_sessions'),
                        'url' => route('operations.sessions'),
                        'route' => 'operations.sessions',
                        'permission' => 'operations.write',
                        'allowed' => $has('operations.write'),
                        'active' => $req->routeIs('operations.sessions*'),
                    ],
                    [
                        'key' => 'ops_incidents',
                        'label' => __('shms.nav_sub_ops_incidents'),
                        'url' => route('operations.incidents'),
                        'route' => 'operations.incidents',
                        'permission' => 'operations.write',
                        'allowed' => $has('operations.write') && ! $isPurePsych,
                        'active' => $req->routeIs('operations.incidents*'),
                    ],
                    [
                        'key' => 'ops_visitors',
                        'label' => __('shms.nav_sub_ops_visitors'),
                        'url' => route('operations.visitors'),
                        'route' => 'operations.visitors',
                        'permission' => 'operations.write',
                        'allowed' => $has('operations.write') && ! $isPurePsych,
                        'active' => $req->routeIs('operations.visitors*'),
                    ],
                    [
                        'key' => 'ops_handover',
                        'label' => __('shms.nav_sub_ops_handover'),
                        'url' => route('operations.handover'),
                        'route' => 'operations.handover',
                        'permission' => 'operations.write',
                        'allowed' => $has('operations.write') && ! $isPurePsych,
                        'active' => $req->routeIs('operations.handover*'),
                    ],
                ],
            ],
            [
                'key' => 'aftercare',
                'label' => __('shms.nav_domain_aftercare'),
                'icon' => 'sparkles',
                'items' => [
                    [
                        'key' => 'aftercare_register',
                        'label' => __('shms.nav_sub_aftercare_register'),
                        'url' => route('aftercare.index'),
                        'route' => 'aftercare.index',
                        'permission' => 'aftercare.view',
                        'allowed' => $has('aftercare.view'),
                        'active' => $req->routeIs('aftercare.*'),
                    ],
                ],
            ],
            [
                'key' => 'kitchen_meals',
                'label' => __('shms.nav_domain_kitchen'),
                'icon' => 'utensils',
                'items' => [
                    [
                        'key' => 'kitchen_service',
                        'label' => __('shms.nav_sub_kitchen_service'),
                        'url' => route('kitchen.meals'),
                        'route' => 'kitchen.meals',
                        'permission' => 'kitchen.manage',
                        'allowed' => $has('kitchen.manage'),
                        'active' => $req->routeIs('kitchen.*'),
                    ],
                ],
            ],
            [
                'key' => 'inventory_facilities',
                'label' => __('shms.nav_domain_inventory_facilities'),
                'icon' => 'cube',
                'items' => [
                    [
                        'key' => 'inventory_stock',
                        'label' => $inventoryStockLabel,
                        'url' => route('inventory.index', $inventoryParams),
                        'route' => 'inventory.index',
                        'permission' => 'inventory.manage',
                        'allowed' => $has('inventory.manage'),
                        'active' => $req->routeIs('inventory.*'),
                    ],
                    [
                        'key' => 'maintenance_assets',
                        'label' => __('shms.nav_sub_inv_maintenance'),
                        'url' => route('maintenance.index'),
                        'route' => 'maintenance.index',
                        'permission' => 'operations.write|inventory.manage',
                        'allowed' => $this->authz->canAccessMaintenance($user, $perms),
                        'active' => $req->routeIs('maintenance.*'),
                    ],
                    [
                        'key' => 'requisitions_expenses',
                        'label' => $requisitionsLabel,
                        'url' => route('requisitions.index'),
                        'route' => 'requisitions.index',
                        'permission' => 'finance.billing|finance.requisitions.endorse|inventory.manage|kitchen.manage|operations.write',
                        'allowed' => $this->authz->canAccessRequisitions($user, $perms) && ! $isPureNurse && ! $isPurePsych,
                        'active' => $req->routeIs('requisitions.*'),
                    ],
                ],
            ],
            [
                'key' => 'finance_cashier',
                'label' => __('shms.nav_domain_finance'),
                'icon' => 'cash',
                'items' => [
                    [
                        'key' => 'cashier_workspace',
                        'label' => __('shms.cash_dashboard_title'),
                        'url' => route('cashier.dashboard'),
                        'route' => 'cashier.dashboard',
                        'permission' => 'finance.billing',
                        'allowed' => $has('finance.billing'),
                        'active' => $req->routeIs('cashier.dashboard', 'cashier.payments.*', 'cashier.invoices.*'),
                    ],
                    [
                        'key' => 'cashier_receipts',
                        'label' => __('shms.cash_receipts'),
                        'url' => route('cashier.receipts.index'),
                        'route' => 'cashier.receipts.index',
                        'permission' => 'finance.billing',
                        'allowed' => $has('finance.billing'),
                        'active' => $req->routeIs('cashier.receipts.*'),
                    ],
                    [
                        'key' => 'cashier_shifts',
                        'label' => __('shms.cash_shifts'),
                        'url' => route('cashier.shifts.index'),
                        'route' => 'cashier.shifts.index',
                        'permission' => 'finance.billing',
                        'allowed' => $has('finance.billing'),
                        'active' => $req->routeIs('cashier.shifts.*'),
                    ],
                    [
                        'key' => 'approvals_inbox',
                        'label' => __('shms.approvals_inbox_title'),
                        'url' => route('approvals.index'),
                        'route' => 'approvals.index',
                        'permission' => 'finance.approve',
                        'allowed' => $has('finance.approve'),
                        'active' => $req->routeIs('approvals.*'),
                    ],
                ],
            ],
            [
                'key' => 'human_resources',
                'label' => __('shms.nav_domain_hr'),
                'icon' => 'briefcase',
                'items' => [
                    [
                        'key' => 'hr_directory',
                        'label' => __('shms.nav_sub_hr_directory'),
                        'url' => route('hr.index', ['tab' => 'employees']),
                        'route' => 'hr.index',
                        'permission' => 'hr.view',
                        'allowed' => $has('hr.view'),
                        'active' => $req->routeIs('hr.*') && ! in_array($hrTab, ['attendance', 'leave', 'payroll'], true),
                    ],
                    [
                        'key' => 'hr_attendance',
                        'label' => __('shms.nav_sub_hr_attendance'),
                        'url' => route('hr.index', ['tab' => 'attendance']),
                        'route' => 'hr.index',
                        'permission' => 'hr.view',
                        'allowed' => $has('hr.view'),
                        'active' => $req->routeIs('hr.*') && $hrTab === 'attendance',
                    ],
                    [
                        'key' => 'hr_leave',
                        'label' => __('shms.nav_sub_hr_leave'),
                        'url' => route('hr.index', ['tab' => 'leave']),
                        'route' => 'hr.index',
                        'permission' => 'hr.view',
                        'allowed' => $has('hr.view'),
                        'active' => $req->routeIs('hr.*') && $hrTab === 'leave',
                    ],
                    [
                        'key' => 'hr_payroll',
                        'label' => __('shms.nav_sub_hr_payroll'),
                        'url' => route('hr.index', ['tab' => 'payroll']),
                        'route' => 'hr.index',
                        'permission' => 'hr.manage',
                        'allowed' => $has('hr.manage'),
                        'active' => $req->routeIs('hr.*') && $hrTab === 'payroll',
                    ],
                    [
                        'key' => 'hr_org_structure',
                        'label' => app()->getLocale() === 'sw' ? 'Muundo wa Taasisi' : 'Live Org Chart',
                        'url' => route('organization.structure'),
                        'route' => 'organization.structure',
                        'permission' => 'hr.view',
                        'allowed' => $has('hr.view'),
                        'active' => $req->routeIs('organization.*'),
                    ],
                ],
            ],
            [
                'key' => 'reports_intelligence',
                'label' => __('shms.nav_domain_reports'),
                'icon' => 'chart_bar',
                'items' => [
                    [
                        'key' => 'reports_hub',
                        'label' => app()->getLocale() === 'sw' ? 'Ripoti' : 'Reports',
                        'url' => route('reports.hub'),
                        'route' => 'reports.hub',
                        'permission' => 'reports.view',
                        'allowed' => $canViewReports,
                        'active' => $req->routeIs('reports.*'),
                    ],
                ],
            ],
        ];

        $domains = [];
        foreach ($rawDomains as $domain) {
            $visibleItems = [];
            $domainActive = false;
            foreach ($domain['items'] as $item) {
                if (! $item['allowed']) {
                    continue;
                }
                if ($item['active']) {
                    $domainActive = true;
                }
                unset($item['allowed']);
                $visibleItems[] = $item;
            }

            if ($visibleItems !== []) {
                $domains[] = [
                    'key' => $domain['key'],
                    'label' => $domain['label'],
                    'icon' => $domain['icon'],
                    'active' => $domainActive,
                    'expanded' => $domainActive,
                    'items' => $visibleItems,
                ];
            }
        }

        // Separate Settings & Governance Section
        $rawGovernanceItems = [
            [
                'key' => 'gov_settings_center',
                'label' => __('shms.nav_sub_gov_center'),
                'url' => route('settings.center'),
                'route' => 'settings.center',
                'permission' => 'settings.view',
                'allowed' => $has('settings.view'),
                'active' => $req->routeIs('settings.center*'),
            ],
            [
                'key' => 'gov_master_lookups',
                'label' => __('shms.nav_sub_gov_lookups'),
                'url' => route('settings.index'),
                'route' => 'settings.index',
                'permission' => 'settings.general|settings.centres|settings.finance',
                'allowed' => $hasAny(['settings.general', 'settings.centres', 'settings.finance']),
                'active' => $req->routeIs('settings.index'),
            ],
            [
                'key' => 'gov_users_accounts',
                'label' => __('shms.nav_sub_gov_users'),
                'url' => route('admin.users'),
                'route' => 'admin.users',
                'permission' => 'settings.users',
                'allowed' => $has('settings.users') || ($has('settings.view') && $has('settings.general')),
                'active' => $req->routeIs('admin.users*'),
            ],
            [
                'key' => 'gov_audit_log',
                'label' => __('shms.nav_sub_gov_audit'),
                'url' => route('admin.audit'),
                'route' => 'admin.audit',
                'permission' => 'settings.security',
                'allowed' => $has('settings.security'),
                'active' => $req->routeIs('admin.audit*'),
            ],
        ];

        $governanceItems = [];
        $governanceActive = false;
        foreach ($rawGovernanceItems as $item) {
            if (! $item['allowed']) {
                continue;
            }
            if ($item['active']) {
                $governanceActive = true;
            }
            unset($item['allowed']);
            $governanceItems[] = $item;
        }

        $governance = $governanceItems !== [] ? [
            'key' => 'settings_governance',
            'label' => __('shms.nav_settings_governance'),
            'icon' => 'cog',
            'active' => $governanceActive,
            'expanded' => $governanceActive,
            'items' => $governanceItems,
        ] : null;

        $dashboard = [
            'key' => 'dashboard',
            'label' => __('shms.nav_dashboard'),
            'url' => route('dashboard'),
            'route' => 'dashboard',
            'icon' => 'home',
            'active' => $req->routeIs('dashboard'),
        ];

        // Mobile quick bottom bar derived strictly from the same permission-filtered registry (max 5 slots)
        $mobileQuick = [
            [
                'key' => 'dashboard',
                'label' => __('shms.nav_dashboard'),
                'url' => $dashboard['url'],
                'icon' => 'home',
                'active' => $dashboard['active'],
            ],
        ];

        $domainMap = [];
        foreach ($domains as $d) {
            $domainMap[$d['key']] = $d;
        }

        $mobileCandidates = [
            'client_management' => ['label' => __('shms.nav_clients'), 'icon' => 'users', 'preferred_key' => 'clients_directory'],
            'clinical_recovery' => ['label' => __('shms.nav_clinical'), 'icon' => 'heart_pulse', 'preferred_key' => null],
            'house_operations' => ['label' => __('shms.nav_house_ops'), 'icon' => 'check_circle', 'preferred_key' => 'ops_roll_call'],
            'kitchen_meals' => ['label' => __('shms.nav_meals'), 'icon' => 'utensils', 'preferred_key' => 'kitchen_service'],
            'finance_cashier' => ['label' => __('shms.nav_finance'), 'icon' => 'cash', 'preferred_key' => 'finance_billing'],
            'inventory_facilities' => ['label' => __('shms.nav_inventory'), 'icon' => 'cube', 'preferred_key' => 'inventory_stock'],
            'reports_intelligence' => ['label' => __('shms.nav_reports'), 'icon' => 'chart_bar', 'preferred_key' => 'reports_hub'],
        ];

        // Reserve 1 slot for Settings Center if user has governance access
        $maxQuickBeforeGov = $governance !== null ? 4 : 5;
        foreach ($mobileCandidates as $dKey => $cfg) {
            if (count($mobileQuick) >= $maxQuickBeforeGov) {
                break;
            }
            if (! isset($domainMap[$dKey])) {
                continue;
            }
            $dom = $domainMap[$dKey];
            $target = $dom['items'][0];
            if ($cfg['preferred_key'] !== null) {
                foreach ($dom['items'] as $it) {
                    if ($it['key'] === $cfg['preferred_key']) {
                        $target = $it;
                        break;
                    }
                }
            }
            $mobileQuick[] = [
                'key' => $dKey,
                'label' => $cfg['label'],
                'url' => $target['url'],
                'icon' => $cfg['icon'],
                'active' => $dom['active'],
            ];
        }

        if ($governance !== null && count($mobileQuick) < 5) {
            $mobileQuick[] = [
                'key' => 'settings_governance',
                'label' => __('shms.nav_settings'),
                'url' => $governance['items'][0]['url'],
                'icon' => 'cog',
                'active' => $governance['active'],
            ];
        }

        return [
            'dashboard' => $dashboard,
            'domains' => $domains,
            'governance' => $governance,
            'mobile_quick' => $mobileQuick,
            'effective_permissions' => $perms,
        ];
    }

    /**
     * SVG path markup for consistent navigation icons across desktop, mobile drawer, and bottom bar.
     */
    public static function iconSvg(string $icon, string $classes = 'w-4 h-4 shrink-0 opacity-85'): string
    {
        $paths = match ($icon) {
            'home' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>',
            'users' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>',
            'heart_pulse' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>',
            'check_circle' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
            'sparkles' => '<path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>',
            'utensils' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 3h18M5 7h14l-1 13H6L5 7z"/>',
            'cube' => '<path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>',
            'cash' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>',
            'briefcase' => '<path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>',
            'chart_bar' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
            'cog' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/>',
            default => '<circle cx="12" cy="12" r="4"/>',
        };

        return '<svg class="'.$classes.'" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">'.$paths.'</svg>';
    }
}
