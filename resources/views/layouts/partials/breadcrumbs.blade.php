{{-- Breadcrumb Navigation --}}
@php
    $breadcrumbs = [];
    $route = request()->route();
    $routeName = $route ? $route->getName() : '';
    $routeParams = $route ? $route->parameters() : [];

    // Build breadcrumbs based on current route
    if ($routeName) {
        // Dashboard
        if ($routeName === 'dashboard') {
            $breadcrumbs = [
                ['label' => __('shms.nav_dashboard'), 'url' => route('dashboard'), 'active' => true],
            ];
        }
        // Reception & Admissions
        elseif (str_starts_with($routeName, 'reception.')) {
            $breadcrumbs = [
                ['label' => __('shms.nav_reception'), 'url' => route('reception.index'), 'active' => false],
                ['label' => match($routeName) {
                    'reception.index' => __('shms.nav_reception_dashboard'),
                    'reception.inquiries.store' => __('shms.nav_new_inquiry'),
                    'reception.walk-in' => __('shms.nav_walk_in'),
                    default => ucfirst(str_replace('reception.', '', $routeName)),
                }, 'url' => '#', 'active' => true],
            ];
        }
        elseif (str_starts_with($routeName, 'admissions.')) {
            $breadcrumbs = [
                ['label' => __('shms.nav_reception'), 'url' => route('reception.index'), 'active' => false],
                ['label' => __('shms.nav_admissions'), 'url' => '#', 'active' => false],
                ['label' => match($routeName) {
                    'admissions.create' => __('shms.nav_new_admission'),
                    'admissions.store' => __('shms.nav_new_admission'),
                    'admissions.transfer' => __('shms.nav_transfer'),
                    'admissions.discharge' => __('shms.nav_discharge'),
                    default => ucfirst(str_replace('admissions.', '', $routeName)),
                }, 'url' => '#', 'active' => true],
            ];
        }
        // Clients
        elseif (str_starts_with($routeName, 'clients.')) {
            $authU = auth()->user();
            $isPureDocNav = $authU
                && $authU->hasPermission('clinical.doctor')
                && ! $authU->hasPermission('admissions.manage')
                && ! $authU->hasPermission('operations.write')
                && ! $authU->hasPermission('reception.manage')
                && ! $authU->hasPermission('clinical.nurse')
                && ! $authU->hasPermission('clinical.psychology')
                && ! $authU->hasPermission('clinical.counselling');
            $isPureNurseNav = $authU
                && $authU->hasPermission('clinical.nurse')
                && ! $authU->hasPermission('admissions.manage')
                && ! $authU->hasPermission('operations.write')
                && ! $authU->hasPermission('reception.manage')
                && ! $authU->hasPermission('clinical.doctor')
                && ! $authU->hasPermission('clinical.psychology')
                && ! $authU->hasPermission('clinical.counselling');
            $isPurePsychNav = $authU
                && ($authU->hasPermission('clinical.psychology') || $authU->hasPermission('clinical.counselling'))
                && ! $authU->hasPermission('admissions.manage')
                && ! $authU->hasPermission('operations.override')
                && ! $authU->hasPermission('reception.manage')
                && ! $authU->hasPermission('clinical.doctor')
                && ! $authU->hasPermission('clinical.nurse');
            $psychHomeLabel = ($authU && $authU->hasPermission('clinical.counselling') && ! $authU->hasPermission('clinical.psychology'))
                ? __('shms.nav_sub_clinical_counselling')
                : __('shms.nav_sub_clinical_psych');
            $breadcrumbs = [
                [
                    'label' => $isPureDocNav
                        ? (app()->getLocale() === 'sw' ? 'Wagonjwa' : 'Patients')
                        : ($isPureNurseNav
                            ? __('shms.nav_sub_clinical_nurse')
                            : ($isPurePsychNav ? $psychHomeLabel : __('shms.nav_clients'))),
                    'url' => $isPureDocNav
                        ? route('clinical.doctor')
                        : ($isPureNurseNav
                            ? route('clinical.nurse')
                            : ($isPurePsychNav ? route('clinical.psychologist') : route('clients.index'))),
                    'active' => false,
                ],
                ['label' => match($routeName) {
                    'clients.index' => __('shms.nav_clients_list'),
                    'clients.show' => optional($routeParams['client'] ?? null)?->full_name ?? __('shms.nav_client_profile'),
                    'clients.update' => __('shms.nav_edit_client'),
                    'clients.pimifo.assessment.save' => __('shms.nav_pimifo_assessment'),
                    'clients.pimifo.scores.store' => __('shms.nav_pimifo_scores'),
                    'clients.pimifo.itp.save' => __('shms.nav_pimifo_itp'),
                    'clients.pimifo.approve' => __('shms.nav_pimifo_approve'),
                    'clients.guardians.store' => __('shms.nav_add_guardian'),
                    default => ucfirst(str_replace('clients.', '', $routeName)),
                }, 'url' => $routeName === 'clients.show' ? route('clients.show', $routeParams['client'] ?? '') : '#', 'active' => true],
            ];
        }
        // Clinical
        elseif (str_starts_with($routeName, 'clinical.')) {
            $authU = auth()->user();
            $isPureDocNav = $authU
                && $authU->hasPermission('clinical.doctor')
                && ! $authU->hasPermission('admissions.manage')
                && ! $authU->hasPermission('operations.write')
                && ! $authU->hasPermission('reception.manage')
                && ! $authU->hasPermission('clinical.nurse')
                && ! $authU->hasPermission('clinical.psychology')
                && ! $authU->hasPermission('clinical.counselling');
            $isPureNurseNav = $authU
                && $authU->hasPermission('clinical.nurse')
                && ! $authU->hasPermission('admissions.manage')
                && ! $authU->hasPermission('operations.write')
                && ! $authU->hasPermission('reception.manage')
                && ! $authU->hasPermission('clinical.doctor')
                && ! $authU->hasPermission('clinical.psychology')
                && ! $authU->hasPermission('clinical.counselling');
            $isPurePsychNav = $authU
                && ($authU->hasPermission('clinical.psychology') || $authU->hasPermission('clinical.counselling'))
                && ! $authU->hasPermission('admissions.manage')
                && ! $authU->hasPermission('operations.override')
                && ! $authU->hasPermission('reception.manage')
                && ! $authU->hasPermission('clinical.doctor')
                && ! $authU->hasPermission('clinical.nurse');
            $psychHomeLabel = ($authU && $authU->hasPermission('clinical.counselling') && ! $authU->hasPermission('clinical.psychology'))
                ? __('shms.nav_sub_clinical_counselling')
                : __('shms.nav_sub_clinical_psych');
            if ($routeName === 'clinical.doctor' && $isPureDocNav) {
                $breadcrumbs = [
                    ['label' => app()->getLocale() === 'sw' ? 'Wagonjwa' : 'Patients', 'url' => route('clinical.doctor'), 'active' => true],
                ];
            } elseif ($routeName === 'clinical.nurse' && $isPureNurseNav) {
                $breadcrumbs = [
                    ['label' => __('shms.nav_sub_clinical_nurse'), 'url' => route('clinical.nurse'), 'active' => true],
                ];
            } elseif ($routeName === 'clinical.psychologist' && $isPurePsychNav) {
                $breadcrumbs = [
                    ['label' => $psychHomeLabel, 'url' => route('clinical.psychologist'), 'active' => true],
                ];
            } else {
                $clinicalHome = $authU?->hasPermission('clinical.doctor')
                    ? route('clinical.doctor')
                    : ($authU?->hasPermission('clinical.nurse') ? route('clinical.nurse') : route('clinical.psychologist'));
                $breadcrumbs = [
                    ['label' => __('shms.nav_clinical'), 'url' => $clinicalHome, 'active' => false],
                    ['label' => match($routeName) {
                        'clinical.doctor' => __('shms.nav_doctor_workspace'),
                        'clinical.nurse' => __('shms.nav_nurse_workspace'),
                        'clinical.psychologist' => $psychHomeLabel,
                        'clinical.doctor.opd.review' => __('shms.nav_opd_review'),
                        'clinical.doctor.consultations.store' => __('shms.nav_new_consultation'),
                        'clinical.doctor.labs.store' => __('shms.nav_new_lab'),
                        'clinical.doctor.prescriptions.store' => __('shms.nav_new_prescription'),
                        'clinical.doctor.prescriptions.discontinue' => __('shms.nav_discontinue_prescription'),
                        'clinical.nurse.mar.store' => __('shms.nav_new_mar'),
                        'clinical.nurse.vitals.store' => __('shms.nav_new_vitals'),
                        'clinical.psychologist.store' => __('shms.nav_new_therapy'),
                        default => ucfirst(str_replace('clinical.', '', $routeName)),
                    }, 'url' => '#', 'active' => true],
                ];
            }
        }
        // Operations
        elseif (str_starts_with($routeName, 'operations.')) {
            $authU = auth()->user();
            $isPurePsychOps = $authU
                && ($authU->hasPermission('clinical.psychology') || $authU->hasPermission('clinical.counselling'))
                && ! $authU->hasPermission('admissions.manage')
                && ! $authU->hasPermission('operations.override')
                && ! $authU->hasPermission('reception.manage')
                && ! $authU->hasPermission('clinical.doctor')
                && ! $authU->hasPermission('clinical.nurse');
            if ($routeName === 'operations.sessions' && $isPurePsychOps) {
                $breadcrumbs = [
                    ['label' => __('shms.nav_sub_ops_sessions'), 'url' => route('operations.sessions'), 'active' => true],
                ];
            } elseif ($routeName === 'operations.sessions.show') {
                $sessTopic = optional($routeParams['session'] ?? null)?->topic ?? __('shms.nav_sessions');
                $breadcrumbs = $isPurePsychOps
                    ? [
                        ['label' => __('shms.nav_sub_ops_sessions'), 'url' => route('operations.sessions'), 'active' => false],
                        ['label' => $sessTopic, 'url' => '#', 'active' => true],
                    ]
                    : [
                        ['label' => __('shms.nav_house_ops'), 'url' => route('operations.roll-call'), 'active' => false],
                        ['label' => __('shms.nav_sessions'), 'url' => route('operations.sessions'), 'active' => false],
                        ['label' => $sessTopic, 'url' => '#', 'active' => true],
                    ];
            } else {
                $breadcrumbs = [
                    ['label' => __('shms.nav_house_ops'), 'url' => route('operations.hub'), 'active' => false],
                    ['label' => match($routeName) {
                        'operations.hub' => app()->getLocale() === 'sw' ? 'Kituo cha Nyumba (Hub)' : 'House Operations Hub',
                        'operations.roll-call' => __('shms.nav_roll_call'),
                        'operations.roll-call.store' => __('shms.nav_roll_call'),
                        'operations.sessions' => __('shms.nav_sessions'),
                        'operations.sessions.store' => __('shms.nav_new_session'),
                    'operations.incidents' => __('shms.nav_incidents'),
                    'operations.incidents.store' => __('shms.nav_new_incident'),
                    'operations.incidents.review' => __('shms.nav_review_incident'),
                    'operations.visitors' => __('shms.nav_visitors'),
                    'operations.visitors.store' => __('shms.nav_new_visitor'),
                    'operations.handover' => __('shms.nav_handover'),
                    'operations.handover.store' => __('shms.nav_new_handover'),
                    default => ucfirst(str_replace('operations.', '', $routeName)),
                    }, 'url' => '#', 'active' => true],
                ];
            }
        }
        // Cashier
        elseif (str_starts_with($routeName, 'cashier.')) {
            if ($routeName === 'cashier.dashboard') {
                $breadcrumbs = [
                    ['label' => __('shms.nav_finance'), 'url' => route('cashier.dashboard'), 'active' => false],
                    ['label' => __('shms.cash_dashboard_title'), 'url' => '#', 'active' => true],
                ];
            } elseif ($routeName === 'cashier.invoices.show') {
                $invNo = optional($routeParams['invoice'] ?? null)?->invoice_no ?? 'Invoice';
                $breadcrumbs = [
                    ['label' => __('shms.cash_dashboard_title'), 'url' => route('cashier.dashboard'), 'active' => false],
                    ['label' => $invNo, 'url' => '#', 'active' => true],
                ];
            } elseif ($routeName === 'cashier.receipts.show') {
                $rcpNo = optional($routeParams['payment'] ?? null)?->receipt_no ?? __('shms.receipt');
                $breadcrumbs = [
                    ['label' => __('shms.cash_dashboard_title'), 'url' => route('cashier.dashboard'), 'active' => false],
                    ['label' => __('shms.cash_receipts'), 'url' => route('cashier.receipts.index'), 'active' => false],
                    ['label' => $rcpNo, 'url' => '#', 'active' => true],
                ];
            } elseif ($routeName === 'cashier.shifts.show') {
                $shfNo = optional($routeParams['shift'] ?? null)?->shift_no ?? 'Shift';
                $breadcrumbs = [
                    ['label' => __('shms.cash_dashboard_title'), 'url' => route('cashier.dashboard'), 'active' => false],
                    ['label' => __('shms.cash_shifts'), 'url' => route('cashier.shifts.index'), 'active' => false],
                    ['label' => $shfNo, 'url' => '#', 'active' => true],
                ];
            } else {
                $breadcrumbs = [
                    ['label' => __('shms.cash_dashboard_title'), 'url' => route('cashier.dashboard'), 'active' => false],
                    ['label' => match($routeName) {
                        'cashier.payments.create' => __('shms.cash_collect_payment'),
                        'cashier.payments.index' => __('shms.cash_history'),
                        'cashier.receipts.index' => __('shms.cash_receipts'),
                        'cashier.deposits.index' => __('shms.cash_deposits'),
                        'cashier.refunds.index' => __('shms.cash_refunds'),
                        'cashier.shifts.index' => __('shms.cash_shifts'),
                        default => ucfirst(str_replace('cashier.', '', $routeName)),
                    }, 'url' => '#', 'active' => true],
                ];
            }
        }
        // Billing
        elseif (str_starts_with($routeName, 'billing.')) {
            $breadcrumbs = [
                ['label' => __('shms.nav_finance'), 'url' => route('billing.index'), 'active' => false],
                ['label' => match($routeName) {
                    'billing.index' => __('shms.nav_billing_dashboard'),
                    'billing.generate-monthly' => __('shms.nav_generate_monthly'),
                    'billing.charges.store' => __('shms.nav_new_charge'),
                    'billing.agreement.store' => __('shms.nav_billing_agreement'),
                    'billing.payments.store' => __('shms.nav_record_payment'),
                    'billing.pocket.store' => __('shms.nav_pocket_money'),
                    'billing.receipt' => __('shms.nav_receipt'),
                    'billing.adjustments.store' => __('shms.nav_new_adjustment'),
                    'billing.adjustments.decide' => __('shms.nav_decide_adjustment'),
                    'billing.credit-clearance' => __('shms.nav_credit_clearance'),
                    'billing.tariffs' => __('shms.nav_tariffs'),
                    'billing.tariffs.store' => __('shms.nav_new_tariff'),
                    'billing.shift.open' => __('shms.nav_open_shift'),
                    'billing.shift.close' => __('shms.nav_close_shift'),
                    'billing.shift.verify' => __('shms.nav_verify_shift'),
                    default => ucfirst(str_replace('billing.', '', $routeName)),
                }, 'url' => '#', 'active' => true],
            ];
        }
        // Kitchen & Meals
        elseif (str_starts_with($routeName, 'kitchen.')) {
            $breadcrumbs = [
                ['label' => __('shms.nav_domain_kitchen'), 'url' => route('kitchen.meals'), 'active' => false],
                ['label' => match($routeName) {
                    'kitchen.meals' => __('shms.nav_sub_kitchen_service'),
                    'kitchen.meals.store' => __('shms.nav_new_meal'),
                    default => ucfirst(str_replace('kitchen.', '', $routeName)),
                }, 'url' => '#', 'active' => true],
            ];
        }
        // Inventory
        elseif (str_starts_with($routeName, 'inventory.')) {
            $breadcrumbs = [
                ['label' => __('shms.nav_supply'), 'url' => route('inventory.index'), 'active' => false],
                ['label' => match($routeName) {
                    'inventory.index' => __('shms.nav_inventory'),
                    'inventory.items.store' => __('shms.nav_new_item'),
                    'inventory.movements.store' => __('shms.nav_new_movement'),
                    'inventory.stock-take.store' => __('shms.nav_stock_take'),
                    'inventory.stock-take.approve' => __('shms.nav_approve_stock_take'),
                    'inventory.transfers.dispatch' => __('shms.nav_dispatch_transfer'),
                    'inventory.transfers.receive' => __('shms.nav_receive_transfer'),
                    default => ucfirst(str_replace('inventory.', '', $routeName)),
                }, 'url' => '#', 'active' => true],
            ];
        }
        // Maintenance & Requisitions
        elseif (str_starts_with($routeName, 'maintenance.') || str_starts_with($routeName, 'requisitions.')) {
            $parentUrl = str_starts_with($routeName, 'requisitions.') ? route('inventory.index') : route('maintenance.index');
            $breadcrumbs = [
                ['label' => __('shms.nav_supply'), 'url' => $parentUrl, 'active' => false],
                ['label' => match($routeName) {
                    'maintenance.index' => __('shms.nav_maintenance'),
                    'maintenance.assets.store' => __('shms.nav_new_asset'),
                    'maintenance.tickets.store' => __('shms.nav_new_ticket'),
                    'maintenance.tickets.resolve' => __('shms.nav_resolve_ticket'),
                    'requisitions.index' => __('shms.nav_requisitions'),
                    'requisitions.store' => __('shms.nav_new_requisition'),
                    'requisitions.endorse' => __('shms.nav_endorse'),
                    'requisitions.decide' => __('shms.nav_decide'),
                    'requisitions.retire' => __('shms.nav_retire'),
                    'requisitions.verify' => __('shms.nav_verify'),
                    default => ucfirst(str_replace(['maintenance.', 'requisitions.'], '', $routeName)),
                }, 'url' => '#', 'active' => true],
            ];
        }
        // Reports
        elseif (str_starts_with($routeName, 'reports.')) {
            $breadcrumbs = [
                ['label' => __('shms.nav_reports'), 'url' => route('reports.hub'), 'active' => false],
                ['label' => match($routeName) {
                    'reports.hub' => __('shms.nav_reports_hub'),
                    'reports.show' => is_string($routeParams['code'] ?? null) ? strtoupper($routeParams['code']) : __('shms.nav_report_detail'),
                    'reports.csv' => __('shms.nav_export_csv'),
                    'reports.parent' => __('shms.nav_parent_report'),
                    'reports.client.statement' => __('shms.nav_client_statement'),
                    'reports.client.intake' => __('shms.nav_client_intake'),
                    'reports.client.clearance' => __('shms.nav_client_clearance'),
                    default => ucfirst(str_replace('reports.', '', $routeName)),
                }, 'url' => $routeName === 'reports.show' ? route('reports.show', $routeParams['code'] ?? '') : '#', 'active' => true],
            ];
        }
        // Aftercare
        elseif (str_starts_with($routeName, 'aftercare.')) {
            $breadcrumbs = [
                ['label' => __('shms.nav_domain_aftercare'), 'url' => route('aftercare.index'), 'active' => false],
                ['label' => __('shms.nav_sub_aftercare_register'), 'url' => '#', 'active' => true],
            ];
        }
        // Human Resources
        elseif (str_starts_with($routeName, 'hr.')) {
            $hrTab = (string) request()->query('tab', 'employees');
            $breadcrumbs = [
                ['label' => __('shms.nav_domain_hr'), 'url' => route('hr.index'), 'active' => false],
                ['label' => match($hrTab) {
                    'attendance' => __('shms.nav_sub_hr_attendance'),
                    'leave' => __('shms.nav_sub_hr_leave'),
                    'payroll' => __('shms.nav_sub_hr_payroll'),
                    default => __('shms.nav_sub_hr_directory'),
                }, 'url' => '#', 'active' => true],
            ];
        }
        // Settings Center & Admin
        elseif ($routeName === 'settings.center') {
            $breadcrumbs = [
                ['label' => __('shms.nav_settings_center'), 'url' => route('settings.center'), 'active' => true],
            ];
        }
        elseif ($routeName === 'settings.center.show') {
            $catKey = is_string($routeParams['category'] ?? null) ? $routeParams['category'] : '';
            $catTitle = \App\Http\Controllers\SettingsCenterController::categories()[$catKey]['title'] ?? ucfirst($catKey);
            $breadcrumbs = [
                ['label' => __('shms.nav_settings_center'), 'url' => route('settings.center'), 'active' => false],
                ['label' => $catTitle, 'url' => '#', 'active' => true],
            ];
        }
        elseif (str_starts_with($routeName, 'settings.') || str_starts_with($routeName, 'admin.')) {
            $breadcrumbs = [
                ['label' => __('shms.nav_settings_center'), 'url' => route('settings.center'), 'active' => false],
                ['label' => match($routeName) {
                    'settings.index' => __('shms.set_master_lookups'),
                    'settings.lookups.store' => __('shms.nav_master_lookups'),
                    'settings.lookups.toggle' => __('shms.nav_master_lookups'),
                    'settings.centres.store' => __('shms.nav_centres_beds'),
                    'settings.beds.store' => __('shms.nav_centres_beds'),
                    'settings.beds.toggle' => __('shms.nav_centres_beds'),
                    'settings.policies.update' => __('shms.nav_fees_policies'),
                    'admin.users' => __('shms.nav_user_management'),
                    'admin.users.store' => __('shms.nav_new_user'),
                    'admin.users.update' => __('shms.nav_edit_user'),
                    'admin.users.centres' => __('shms.nav_user_centres'),
                    'admin.audit' => __('shms.nav_audit_trail'),
                    'admin.audit.export' => __('shms.nav_export_audit'),
                    default => ucfirst(str_replace(['settings.', 'admin.'], '', $routeName)),
                }, 'url' => '#', 'active' => true],
            ];
        }
        // Context switching
        elseif (str_starts_with($routeName, 'context.')) {
            $breadcrumbs = [
                ['label' => __('shms.nav_dashboard'), 'url' => route('dashboard'), 'active' => false],
                ['label' => __('shms.nav_context'), 'url' => '#', 'active' => true],
            ];
        }
        // Default fallback
        else {
            $breadcrumbs = [
                ['label' => __('shms.nav_dashboard'), 'url' => route('dashboard'), 'active' => false],
                ['label' => $routeName, 'url' => '#', 'active' => true],
            ];
        }
    } else {
        $breadcrumbs = [
            ['label' => __('shms.app_name'), 'url' => route('dashboard'), 'active' => true],
        ];
    }
@endphp

@if(count($breadcrumbs) > 1)
<nav class="no-print mb-3 px-0.5" aria-label="Breadcrumb">
    <ol class="flex flex-wrap items-center gap-1.5 text-[11.5px]" role="list">
        @foreach($breadcrumbs as $index => $crumb)
            @if($index > 0)
                <li class="flex items-center text-slate-300" aria-hidden="true">
                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </li>
            @endif
            <li>
                @if($crumb['active'] || !$crumb['url'])
                    <span class="text-slate-700 font-semibold" aria-current="page">{{ $crumb['label'] }}</span>
                @else
                    <a href="{{ $crumb['url'] }}" class="text-slate-400 hover:text-slate-700 font-medium transition-colors">{{ $crumb['label'] }}</a>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
@endif