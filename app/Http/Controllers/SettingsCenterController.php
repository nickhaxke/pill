<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Centre;
use App\Models\CentreSetting;
use App\Models\Department;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\ServiceTariff;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\AuthorizationService;
use App\Services\CompanyProfileService;
use App\Services\OrgStructureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SettingsCenterController extends Controller
{
    /**
     * System roles that are strictly non-clinical under PIMIFO governance (Option A + role separation).
     * Clinical permissions must NEVER be attached directly to these roles.
     *
     * @var array<int, string>
     */
    public const NON_CLINICAL_SYSTEM_ROLE_SLUGS = [
        'top_director',
        'manager',
        'program_manager',
        'assistant_manager',
        'accountant',
        'head_supervisor',
        'assistant_supervisor',
        'centre_manager',
        'receptionist',
        'cashier',
        'aftercare_coordinator',
        'hr_manager',
        'storekeeper',
        'cook',
    ];

    /**
     * @return array<string, array{title: string, desc: string, permission: string, icon: string, accent: string}>
     */
    public static function categories(): array
    {
        return [
            'general' => [
                'title' => 'General Settings',
                'desc' => 'Timezone, Language & Currency',
                'permission' => 'settings.general',
                'icon' => 'building',
                'accent' => 'bg-teal-50 text-[#0F766E]',
            ],
            'company_profile' => [
                'title' => 'Company Profile & Branding',
                'desc' => 'Logo, TIN, Bank & Contacts',
                'permission' => 'settings.general',
                'icon' => 'badge',
                'accent' => 'bg-slate-900 text-teal-400',
            ],
            'organization' => [
                'title' => 'Organization Settings',
                'desc' => 'Departments, Positions & Hierarchy',
                'permission' => 'settings.organization',
                'icon' => 'sitemap',
                'accent' => 'bg-indigo-50 text-indigo-700',
            ],
            'centres' => [
                'title' => 'Centres & Facilities',
                'desc' => 'Centres, Rooms & Beds',
                'permission' => 'settings.centres',
                'icon' => 'home',
                'accent' => 'bg-sky-50 text-sky-700',
            ],
            'users' => [
                'title' => 'Users & Staff',
                'desc' => 'Staff Accounts & Multi-Role',
                'permission' => 'settings.users',
                'icon' => 'users',
                'accent' => 'bg-emerald-50 text-emerald-700',
            ],
            'roles' => [
                'title' => 'Roles & Permissions',
                'desc' => 'RBAC Matrix & SoD Rules',
                'permission' => 'settings.roles',
                'icon' => 'shield',
                'accent' => 'bg-violet-50 text-violet-700',
            ],
            'finance' => [
                'title' => 'Finance Settings',
                'desc' => 'Billing, Shifts & Ceilings',
                'permission' => 'settings.finance',
                'icon' => 'cash',
                'accent' => 'bg-amber-50 text-amber-700',
            ],
            'tariffs' => [
                'title' => 'Service Tariffs & Pricing',
                'desc' => 'Service Fees & Centre Pricing',
                'permission' => 'settings.finance',
                'icon' => 'tag',
                'accent' => 'bg-teal-50 text-[#0F766E]',
            ],
            'clinical' => [
                'title' => 'Clinical Settings',
                'desc' => 'PIMIFO, MAR & Discharge Rules',
                'permission' => 'settings.clinical',
                'icon' => 'heart',
                'accent' => 'bg-rose-50 text-rose-700',
            ],
            'hr' => [
                'title' => 'HR Settings',
                'desc' => 'Attendance, Leave & Payroll',
                'permission' => 'settings.hr',
                'icon' => 'briefcase',
                'accent' => 'bg-cyan-50 text-cyan-700',
            ],
            'inventory' => [
                'title' => 'Inventory Settings',
                'desc' => '4-Store Categories & Expiry',
                'permission' => 'settings.inventory',
                'icon' => 'cube',
                'accent' => 'bg-orange-50 text-orange-700',
            ],
            'notifications' => [
                'title' => 'Notifications',
                'desc' => 'Alerts, SMTP & Escalations',
                'permission' => 'settings.notifications',
                'icon' => 'bell',
                'accent' => 'bg-fuchsia-50 text-fuchsia-700',
            ],
            'security' => [
                'title' => 'Security Settings',
                'desc' => 'Passwords, Sessions & Audit',
                'permission' => 'settings.security',
                'icon' => 'lock',
                'accent' => 'bg-red-50 text-red-700',
            ],
            'system' => [
                'title' => 'System & Maintenance',
                'desc' => 'Health, Cache & Backups',
                'permission' => 'settings.system',
                'icon' => 'server',
                'accent' => 'bg-slate-100 text-slate-700',
            ],
        ];
    }

    /**
     * @return array<string, array<int, array{key: string, label: string, type: string, default: string, options?: array<string, string>}>>
     */
    public static function fieldSchemas(): array
    {
        return [
            'general' => [
                ['key' => 'institution_name', 'label' => 'Institution Name', 'type' => 'text', 'default' => 'Pillimissanah Foundation (PIMIFO) Sober House'],
                ['key' => 'institution_address', 'label' => 'Headquarters Address', 'type' => 'text', 'default' => 'P.O. Box 36259, Kigamboni, Dar es Salaam, Tanzania'],
                ['key' => 'institution_phone', 'label' => 'Official Contact Phone', 'type' => 'text', 'default' => '+255 715 744 464'],
                ['key' => 'institution_email', 'label' => 'Official Email', 'type' => 'email', 'default' => 'info@pimifo.or.tz'],
                ['key' => 'institution_website', 'label' => 'Official Website', 'type' => 'text', 'default' => 'https://pimifo.or.tz'],
                ['key' => 'default_timezone', 'label' => 'Time Zone', 'type' => 'select', 'default' => 'Africa/Dar_es_Salaam', 'options' => ['Africa/Dar_es_Salaam' => 'Africa/Dar_es_Salaam (EAT)', 'UTC' => 'UTC']],
                ['key' => 'date_format', 'label' => 'Date Format', 'type' => 'select', 'default' => 'd M Y', 'options' => ['d M Y' => '23 Dec 2026', 'Y-m-d' => '2026-12-23', 'd/m/Y' => '23/12/2026']],
                ['key' => 'default_language', 'label' => 'Default Language', 'type' => 'select', 'default' => 'en', 'options' => ['en' => 'English', 'sw' => 'Kiswahili']],
                ['key' => 'default_currency', 'label' => 'Default Currency', 'type' => 'select', 'default' => 'TZS', 'options' => ['TZS' => 'TZS — Tanzanian Shilling', 'USD' => 'USD — US Dollar']],
            ],
            'company_profile' => [
                ['key' => 'institution_name', 'label' => 'Official Institution / Company Name', 'type' => 'text', 'default' => 'Pillimissanah Foundation (PIMIFO) Sober House'],
                ['key' => 'institution_tagline', 'label' => 'Tagline / Subtitle (shown on Invoice Header)', 'type' => 'text', 'default' => 'Residential Addiction Recovery & Rehabilitation Centre'],
                ['key' => 'institution_reg_no', 'label' => 'NGO / BRELA Registration Number', 'type' => 'text', 'default' => ''],
                ['key' => 'institution_tin', 'label' => 'TIN (Tax Identification Number)', 'type' => 'text', 'default' => ''],
                ['key' => 'institution_address', 'label' => 'Physical & Postal Address', 'type' => 'text', 'default' => 'P.O. Box 36259, Kigamboni, Dar es Salaam, Tanzania'],
                ['key' => 'institution_phone', 'label' => 'Primary Official Phone', 'type' => 'text', 'default' => '+255 715 744 464'],
                ['key' => 'institution_phone_alt', 'label' => 'Secondary Phone / WhatsApp', 'type' => 'text', 'default' => ''],
                ['key' => 'institution_email', 'label' => 'Official Email', 'type' => 'email', 'default' => 'info@pimifo.or.tz'],
                ['key' => 'institution_website', 'label' => 'Official Website', 'type' => 'text', 'default' => 'https://pimifo.or.tz'],
                ['key' => 'institution_bank_name', 'label' => 'Bank Name (for Invoice Payment Box)', 'type' => 'text', 'default' => ''],
                ['key' => 'institution_bank_account_name', 'label' => 'Bank Account Name', 'type' => 'text', 'default' => ''],
                ['key' => 'institution_bank_account_no', 'label' => 'Bank Account Number', 'type' => 'text', 'default' => ''],
                ['key' => 'institution_bank_branch', 'label' => 'Bank Branch / SWIFT', 'type' => 'text', 'default' => ''],
                ['key' => 'institution_mobile_money', 'label' => 'Mobile Money Lipa / Merchant Numbers', 'type' => 'text', 'default' => ''],
                ['key' => 'invoice_payment_instructions', 'label' => 'Invoice Payment Instructions', 'type' => 'text', 'default' => 'Pay via Cash at Centre Cashier Counter, M-Pesa, Mixx by Yas, Airtel Money, or Official PIMIFO Bank Account. Always request an official SHMS receipt.'],
                ['key' => 'invoice_footer_note', 'label' => 'Invoice & Receipt Footer Note', 'type' => 'text', 'default' => 'Thank you for entrusting Pillimissanah Foundation (PIMIFO) with residential recovery care.'],
            ],
            'finance' => [
                ['key' => 'invoice_prefix', 'label' => 'Invoice Number Prefix', 'type' => 'text', 'default' => 'INV'],
                ['key' => 'receipt_prefix', 'label' => 'Receipt Number Prefix', 'type' => 'text', 'default' => 'REC'],
                ['key' => 'enabled_payment_methods', 'label' => 'Payment Methods (comma-separated)', 'type' => 'text', 'default' => 'cash,mobile_money,bank_transfer'],
                ['key' => 'manager_requisition_limit_tzs', 'label' => 'General Manager Requisition Limit (TZS)', 'type' => 'number', 'default' => '300000'],
                ['key' => 'marejesho_deadline_hours', 'label' => 'Marejesho Retirement Deadline (Hours)', 'type' => 'number', 'default' => '72'],
                ['key' => 'enforce_opd_payment_gate', 'label' => 'Enforce OPD Pre-Payment Gate', 'type' => 'bool', 'default' => '1'],
                ['key' => 'discharge_requires_zero_balance', 'label' => 'Require Zero Balance / Credit Clearance at Discharge', 'type' => 'bool', 'default' => '1'],
                ['key' => 'block_overdue_requisitions', 'label' => 'Block New Requisitions for Overdue Custodians', 'type' => 'bool', 'default' => '1'],
                ['key' => 'refund_requires_director_approval', 'label' => 'Refunds & Caution Forfeitures Require HQ Approval', 'type' => 'bool', 'default' => '1'],
            ],
            'clinical' => [
                ['key' => 'default_intake_months', 'label' => 'Default Residential Program Duration (Months)', 'type' => 'number', 'default' => '3'],
                ['key' => 'probation_days', 'label' => 'Resident Probation Window (Days)', 'type' => 'number', 'default' => '90'],
                ['key' => 'detox_observation_days', 'label' => 'Detox Close-Observation Window (Days)', 'type' => 'number', 'default' => '14'],
                ['key' => 'clinical_require_doctor_clearance', 'label' => 'Require Doctor Medical Clearance on PIMIFO Intake', 'type' => 'bool', 'default' => '1'],
                ['key' => 'clinical_private_file_storage', 'label' => 'Enforce Private Authenticated Storage for Lab PDFs', 'type' => 'bool', 'default' => '1'],
                ['key' => 'clinical_aftercare_default_interval_days', 'label' => 'Default Aftercare Check-In Interval (Days)', 'type' => 'number', 'default' => '30'],
            ],
            'hr' => [
                ['key' => 'hr_standard_work_hours', 'label' => 'Standard Shift Duration (Hours)', 'type' => 'number', 'default' => '8'],
                ['key' => 'hr_annual_leave_days', 'label' => 'Annual Leave Entitlement (Days)', 'type' => 'number', 'default' => '28'],
                ['key' => 'hr_sick_leave_days', 'label' => 'Paid Sick Leave Entitlement (Days)', 'type' => 'number', 'default' => '14'],
                ['key' => 'hr_nssf_employee_pct', 'label' => 'Statutory NSSF Deduction Rate (%)', 'type' => 'number', 'default' => '10'],
                ['key' => 'hr_require_leave_separation', 'label' => 'Enforce Separation of Duties on Leave & Payroll Approval', 'type' => 'bool', 'default' => '1'],
            ],
            'inventory' => [
                ['key' => 'inventory_valuation_method', 'label' => 'Stock Valuation Method', 'type' => 'select', 'default' => 'weighted_avg', 'options' => ['weighted_avg' => 'Weighted Average Cost', 'fifo' => 'FIFO Batch Cost']],
                ['key' => 'inventory_expiry_warning_days', 'label' => 'Expiry Warning Lead Time (Days)', 'type' => 'number', 'default' => '30'],
                ['key' => 'inventory_enforce_expiry_lock', 'label' => 'Enforce Rule 6.1 Expired Clinical Stock Lock', 'type' => 'bool', 'default' => '1'],
                ['key' => 'inventory_stocktake_requires_hq', 'label' => 'Require HQ Approval for Stock-Take Variances', 'type' => 'bool', 'default' => '1'],
            ],
            'notifications' => [
                ['key' => 'notify_compliance_cutoff_time', 'label' => 'Daily Compliance Alert Cutoff (EAT)', 'type' => 'text', 'default' => '19:30'],
                ['key' => 'notify_email_enabled', 'label' => 'Enable SMTP Email Notifications', 'type' => 'bool', 'default' => '0'],
                ['key' => 'notify_sms_provider', 'label' => 'SMS Gateway Provider', 'type' => 'select', 'default' => 'none', 'options' => ['none' => 'Disabled', 'beem' => 'Beem Africa (Tanzania)', 'nextsms' => 'NextSMS (Tanzania)']],
                ['key' => 'notify_whatsapp_enabled', 'label' => 'Enable WhatsApp Parent Report Dispatch Link', 'type' => 'bool', 'default' => '1'],
            ],
            'security' => [
                ['key' => 'security_min_password_length', 'label' => 'Minimum Password Length', 'type' => 'number', 'default' => '8'],
                ['key' => 'security_session_timeout_minutes', 'label' => 'Session Idle Timeout (Minutes)', 'type' => 'number', 'default' => '120'],
                ['key' => 'security_max_login_attempts', 'label' => 'Max Failed Login Attempts Before Lockout', 'type' => 'number', 'default' => '5'],
                ['key' => 'security_enforce_sod', 'label' => 'Enforce Strict Separation of Duties Across Multi-Role Staff', 'type' => 'bool', 'default' => '1'],
                ['key' => 'security_audit_csv_exports', 'label' => 'Audit Log All CSV & Report Exports', 'type' => 'bool', 'default' => '1'],
            ],
            'system' => [
                ['key' => 'system_backup_schedule', 'label' => 'Target Database Backup Schedule', 'type' => 'select', 'default' => 'daily_0200', 'options' => ['daily_0200' => 'Daily at 02:00 EAT', 'twice_daily' => 'Twice Daily (02:00 & 14:00)', 'weekly' => 'Weekly']],
                ['key' => 'system_backup_retention_days', 'label' => 'Backup Retention Window (Days)', 'type' => 'number', 'default' => '30'],
            ],
        ];
    }

    public function index(Request $request, AuthorizationService $authz): View
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.view'), 403, 'Settings Center access is restricted.');

        $visibleCategories = [];
        foreach (self::categories() as $slug => $meta) {
            if ($authz->hasPermission($user, $meta['permission'])) {
                $visibleCategories[$slug] = $meta;
            }
        }

        $summary = [
            'centres' => Centre::count(),
            'departments' => Department::count(),
            'roles' => Role::count(),
            'permissions' => Permission::count(),
            'active_users' => User::where('is_active', true)->count(),
            'active_sessions' => DB::table('sessions')->whereNotNull('user_id')->count(),
        ];

        return view('settings.center', compact('visibleCategories', 'summary'));
    }

    public function show(Request $request, string $category, AuthorizationService $authz): View
    {
        $categories = self::categories();
        abort_unless(isset($categories[$category]), 404);

        $user = $request->user();
        $meta = $categories[$category];
        abort_unless($authz->hasPermission($user, $meta['permission']), 403, "You do not have permission for {$meta['title']}.");

        $centres = Centre::withCount('beds')->orderBy('id')->get();
        $selectedCentreId = $request->filled('centre_id') ? (int) $request->input('centre_id') : null;

        $fields = self::fieldSchemas()[$category] ?? [];
        $values = [];
        foreach ($fields as $f) {
            $globalVal = AppSetting::getVal($f['key'], $f['default']);
            $values[$f['key']] = $selectedCentreId
                ? (CentreSetting::getForCentre($selectedCentreId, $f['key'], $globalVal) ?? $globalVal)
                : $globalVal;
        }

        // Extra domain data for specialized categories
        $departments = $category === 'organization' || $category === 'users'
            ? Department::with(['head', 'positions'])->withCount('users')->orderBy('name')->get()
            : collect();
        $positions = $category === 'organization' || $category === 'users'
            ? Position::with('department')->orderBy('title')->get()
            : collect();
        $roles = in_array($category, ['roles', 'users'], true)
            ? Role::with('permissions')->withCount('users')->orderBy('name')->get()
            : collect();
        $permissions = $category === 'roles'
            ? Permission::orderBy('module')->orderBy('slug')->get()->groupBy('module')
            : collect();
        $staff = in_array($category, ['users', 'organization'], true)
            ? User::with(['department', 'position', 'manager', 'roles', 'centres'])->orderBy('name')->get()
            : collect();
        $tariffs = in_array($category, ['finance', 'tariffs'], true)
            ? ServiceTariff::with('centreOverrides.centre')->orderBy('category')->orderBy('code')->get()
            : collect();
        $activeSessions = $category === 'security'
            ? DB::table('sessions')
                ->leftJoin('users', 'users.id', '=', 'sessions.user_id')
                ->select('sessions.id', 'sessions.user_id', 'sessions.ip_address', 'sessions.last_activity', 'users.name', 'users.email', 'users.role_key')
                ->whereNotNull('sessions.user_id')
                ->orderByDesc('sessions.last_activity')
                ->limit(30)
                ->get()
            : collect();
        $systemHealth = $category === 'system' ? [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'db_driver' => config('database.default'),
            'cache_store' => config('cache.default'),
            'session_driver' => config('session.driver'),
            'app_env' => config('app.env'),
            'app_debug' => config('app.debug') ? 'ON (Disable in Production)' : 'OFF',
            'app_timezone' => config('app.timezone'),
        ] : [];

        $companyProfile = $category === 'company_profile'
            ? app(CompanyProfileService::class)->get()
            : null;

        $orgData = $category === 'organization'
            ? app(OrgStructureService::class)->buildTree(null, $selectedCentreId, false)
            : null;

        return view('settings.category', compact(
            'category',
            'meta',
            'categories',
            'fields',
            'values',
            'centres',
            'selectedCentreId',
            'departments',
            'positions',
            'roles',
            'permissions',
            'staff',
            'tariffs',
            'activeSessions',
            'systemHealth',
            'companyProfile',
            'orgData',
        ));
    }

    public function update(Request $request, string $category, AuthorizationService $authz): RedirectResponse
    {
        $categories = self::categories();
        abort_unless(isset($categories[$category]), 404);

        $user = $request->user();
        abort_unless($authz->hasPermission($user, $categories[$category]['permission']), 403);

        $fields = self::fieldSchemas()[$category] ?? [];
        $selectedCentreId = $request->filled('centre_id') ? (int) $request->input('centre_id') : null;
        if ($selectedCentreId !== null) {
            Centre::findOrFail($selectedCentreId);
        }

        $rules = [];
        foreach ($fields as $f) {
            $rules["settings.{$f['key']}"] = match ($f['type']) {
                'number' => ['required', 'numeric', 'min:0'],
                'email' => ['nullable', 'email', 'max:191'],
                'bool' => ['nullable'],
                default => ['nullable', 'string', 'max:600'],
            };
        }
        if ($category === 'company_profile' && $request->hasFile('company_logo')) {
            $rules['company_logo'] = ['file', 'mimes:png,jpg,jpeg,webp,gif', 'max:5120'];
        }
        $data = $request->validate($rules);

        $changed = [];
        foreach ($fields as $f) {
            $k = $f['key'];
            $val = $f['type'] === 'bool'
                ? (isset($data['settings'][$k]) ? '1' : '0')
                : (string) ($data['settings'][$k] ?? $f['default']);

            if ($selectedCentreId !== null) {
                CentreSetting::updateOrCreate(
                    ['centre_id' => $selectedCentreId, 'key' => $k],
                    ['category' => $category, 'value' => $val, 'value_type' => $f['type'], 'updated_by' => $user->id]
                );
            } else {
                AppSetting::updateOrCreate(
                    ['key' => $k],
                    ['value' => $val, 'value_type' => $f['type'], 'label' => $f['label'], 'updated_by' => $user->id]
                );
            }
            $changed[$k] = $val;
        }

        if ($category === 'company_profile' && $request->hasFile('company_logo')) {
            $changed['institution_logo_path'] = $this->storeUploadedLogo($request, $user);
        }

        if (in_array($category, ['company_profile', 'general'], true)) {
            CompanyProfileService::clearBrandCache();
        }

        AuditLogger::record("settings.{$category}_updated", AppSetting::class, $selectedCentreId, null, $changed);

        return redirect()
            ->route('settings.center.show', array_filter(['category' => $category, 'centre_id' => $selectedCentreId]))
            ->with('success', "{$categories[$category]['title']} saved successfully.");
    }

    public function storeDepartment(Request $request, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.organization'), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:120'],
            'scope_type' => ['required', 'in:hq,centre,both'],
            'head_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $dept = Department::create([
            'code' => strtoupper(trim($data['code'])),
            'name' => trim($data['name']),
            'scope_type' => $data['scope_type'],
            'head_user_id' => $data['head_user_id'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => true,
        ]);

        AuditLogger::record('settings.department_created', $dept, null, null, ['code' => $dept->code, 'name' => $dept->name]);

        return redirect()->route('settings.center.show', 'organization')->with('success', "Department '{$dept->name}' created.");
    }

    public function updateDepartment(Request $request, Department $department, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.organization'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'scope_type' => ['required', 'in:hq,centre,both'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $old = ['name' => $department->name, 'scope_type' => $department->scope_type];
        $department->update($data);

        AuditLogger::record('settings.department_updated', $department, null, $old, $data);

        return redirect()->route('settings.center.show', 'organization')->with('success', "Department '{$department->name}' updated.");
    }

    public function toggleDepartment(Request $request, Department $department, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.organization'), 403);

        if ($department->is_active && $department->users()->where('is_active', true)->exists()) {
            return redirect()->route('settings.center.show', 'organization')
                ->withErrors(['department' => "Cannot deactivate '{$department->name}' while active staff are assigned to it."]);
        }

        $department->update(['is_active' => ! $department->is_active]);
        AuditLogger::record('settings.department_toggled', $department, null, null, ['is_active' => $department->is_active]);

        return redirect()->route('settings.center.show', 'organization')
            ->with('success', "Department '{$department->name}' ".($department->is_active ? 'activated' : 'deactivated').'.');
    }

    public function storePosition(Request $request, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.organization'), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:positions,code'],
            'title' => ['required', 'string', 'max:120'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'hierarchy_level' => ['required', 'in:executive,general_management,centre_management,department_management,supervision,staff'],
        ]);

        $pos = Position::create([
            'code' => strtoupper(trim($data['code'])),
            'title' => trim($data['title']),
            'department_id' => (int) $data['department_id'],
            'hierarchy_level' => $data['hierarchy_level'],
            'is_active' => true,
        ]);

        AuditLogger::record('settings.position_created', $pos, null, null, ['code' => $pos->code, 'title' => $pos->title]);

        return redirect()->route('settings.center.show', 'organization')->with('success', "Position '{$pos->title}' created.");
    }

    public function updatePosition(Request $request, Position $position, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.organization'), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'hierarchy_level' => ['required', 'in:executive,general_management,centre_management,department_management,supervision,staff'],
        ]);

        $old = ['title' => $position->title, 'hierarchy_level' => $position->hierarchy_level];
        $position->update($data);

        AuditLogger::record('settings.position_updated', $position, null, $old, $data);

        return redirect()->route('settings.center.show', 'organization')->with('success', "Position '{$position->title}' updated.");
    }

    public function togglePosition(Request $request, Position $position, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.organization'), 403);

        if ($position->is_active && $position->users()->where('is_active', true)->exists()) {
            return redirect()->route('settings.center.show', 'organization')
                ->withErrors(['position' => "Cannot deactivate position '{$position->title}' while active staff hold it."]);
        }

        $position->update(['is_active' => ! $position->is_active]);
        AuditLogger::record('settings.position_toggled', $position, null, null, ['is_active' => $position->is_active]);

        return redirect()->route('settings.center.show', 'organization')
            ->with('success', "Position '{$position->title}' ".($position->is_active ? 'activated' : 'deactivated').'.');
    }

    public function storeRole(Request $request, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.roles'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tier_group' => ['required', 'in:hq,clinical,ops'],
            'scope_mode' => ['required', 'in:global,multi,single'],
            'description' => ['nullable', 'string', 'max:500'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $slug = Str::slug($data['name'], '_');
        $existing = Role::where('slug', $slug)->first();
        if ($existing && $existing->is_system) {
            abort(403, 'System-defined roles cannot be overwritten.');
        }

        $permissionIds = array_values(array_unique(array_map('intval', $data['permission_ids'] ?? [])));

        if ($data['scope_mode'] === 'global' && ! empty($permissionIds)) {
            $hasClinicalPerms = Permission::whereIn('id', $permissionIds)
                ->where('slug', 'like', 'clinical.%')
                ->exists();
            abort_if($hasClinicalPerms, 403, 'Clinical permissions cannot be assigned to global-scope roles.');
        }

        $role = Role::updateOrCreate(
            ['slug' => $slug],
            [
                'name' => trim($data['name']),
                'tier_group' => $data['tier_group'],
                'scope_mode' => $data['scope_mode'],
                'is_system' => false,
                'description' => $data['description'] ?? null,
                'is_active' => true,
            ]
        );

        $role->permissions()->sync($permissionIds);
        AuditLogger::record('settings.role_saved', $role, null, null, ['slug' => $role->slug, 'permissions' => count($permissionIds)]);

        return redirect()->route('settings.center.show', 'roles')->with('success', "Role '{$role->name}' saved.");
    }

    public function syncRolePermissions(Request $request, Role $role, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.roles'), 403);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        if (! $role->is_system && ! empty($data['name'])) {
            $role->update(['name' => trim($data['name'])]);
        }

        $ids = array_values(array_unique(array_map('intval', $data['permission_ids'] ?? [])));

        // Governance Enforcement (Option A + Non-Clinical Role Separation):
        // Clinical permissions must NEVER be attached to non-clinical system roles or global-scope roles.
        if (in_array($role->slug, self::NON_CLINICAL_SYSTEM_ROLE_SLUGS, true) || $role->scope_mode === 'global') {
            $hasClinicalPerms = Permission::whereIn('id', $ids)
                ->where('slug', 'like', 'clinical.%')
                ->exists();
            abort_if(
                $hasClinicalPerms,
                403,
                'Governance policy prohibits assigning clinical permissions to non-clinical or global roles. Use an explicit centre-scoped secondary clinical role where authorized.'
            );
        }

        if ($role->slug === 'top_director') {
            $essentialIds = Permission::whereIn('slug', ['settings.view', 'settings.roles', 'settings.users', 'settings.security'])->pluck('id')->all();
            $ids = array_values(array_unique(array_merge($ids, $essentialIds)));
        }

        $role->permissions()->sync($ids);

        AuditLogger::record('settings.role_permissions_updated', $role, null, null, ['permission_count' => count($ids)]);

        return redirect()->route('settings.center.show', 'roles')->with('success', "Permissions updated for role '{$role->name}'.");
    }

    public function toggleRole(Request $request, Role $role, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.roles'), 403);
        abort_if($role->is_system, 403, 'System-defined roles cannot be deactivated.');

        $role->update(['is_active' => ! $role->is_active]);
        AuditLogger::record('settings.role_toggled', $role, null, null, ['is_active' => $role->is_active]);

        return redirect()->route('settings.center.show', 'roles')
            ->with('success', "Custom role '{$role->name}' ".($role->is_active ? 'activated' : 'deactivated').'.');
    }

    public function assignUserRolesAndOrg(Request $request, User $staffMember, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.users'), 403);

        $data = $request->validate([
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'position_id' => ['nullable', 'integer', 'exists:positions,id'],
            'reports_to_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'base_salary' => ['nullable', 'numeric', 'min:0'],
            'role_ids_submitted' => ['nullable', 'boolean'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'centre_ids_submitted' => ['nullable', 'boolean'],
            'centre_ids' => ['nullable', 'array'],
            'centre_ids.*' => ['integer', 'exists:centres,id'],
        ]);

        $shouldSyncRoles = $request->boolean('role_ids_submitted') || $request->has('role_ids');
        $shouldSyncCentres = $request->boolean('centre_ids_submitted') || $request->has('centre_ids');
        $roleIds = array_values(array_unique(array_map('intval', $data['role_ids'] ?? [])));
        $centreIds = array_values(array_unique(array_map('intval', $data['centre_ids'] ?? [])));

        if ($shouldSyncRoles && (int) $staffMember->id === (int) $user->id && empty($roleIds)) {
            return redirect()->route('settings.center.show', 'users')
                ->withErrors(['role_ids' => 'You cannot remove all roles from your own account.']);
        }

        $roleEnum = $staffMember->roleEnum();
        if ($shouldSyncCentres && ! $roleEnum->isGlobal() && $roleEnum->scopeMode() === 'single' && count($centreIds) > 1) {
            return redirect()->route('settings.center.show', 'users')
                ->withErrors(['centre_ids' => "{$staffMember->name} has a single-centre role and can be assigned to at most 1 centre."]);
        }

        // Option A Governance Enforcement: Top Director account must NEVER be assigned a clinical role
        if ($shouldSyncRoles && ! empty($roleIds)) {
            $assignedRoles = Role::whereIn('id', $roleIds)->get();
            $includesTopDirector = $assignedRoles->contains('slug', 'top_director')
                || $staffMember->roleEnum()->value === 'top_director';
            if ($includesTopDirector) {
                $hasClinicalRole = Role::whereIn('id', $roleIds)
                    ->whereHas('permissions', fn ($q) => $q->where('slug', 'like', 'clinical.%'))
                    ->exists();
                abort_if($hasClinicalRole, 403, 'Option A governance policy prohibits assigning clinical roles to a Top Director account.');
            }
        }

        $reportsTo = ! empty($data['reports_to_user_id']) && (int) $data['reports_to_user_id'] !== (int) $staffMember->id
            ? (int) $data['reports_to_user_id']
            : null;

        if ($reportsTo !== null && app(OrgStructureService::class)->wouldCreateCycle($staffMember->id, $reportsTo)) {
            return redirect()->route('settings.center.show', 'users')
                ->withErrors(['reports_to_user_id' => 'Circular reporting line detected: cannot report to a subordinate.']);
        }

        $staffMember->update([
            'department_id' => $data['department_id'] ?? $staffMember->department_id,
            'position_id' => $data['position_id'] ?? $staffMember->position_id,
            'reports_to_user_id' => $reportsTo,
            'base_salary' => isset($data['base_salary']) ? (float) $data['base_salary'] : $staffMember->base_salary,
        ]);

        $canAttachCentres = ! $roleEnum->isGlobal() || $authz->canViewClinicalChart($staffMember);
        if ($shouldSyncCentres && $canAttachCentres) {
            $pivotCentres = [];
            foreach ($centreIds as $idx => $cid) {
                $pivotCentres[$cid] = ['is_primary' => $idx === 0];
            }
            $staffMember->centres()->sync($pivotCentres);

            DB::table('user_org_assignments')
                ->where('user_id', $staffMember->id)
                ->update(['centre_id' => $centreIds[0] ?? null, 'updated_at' => now()]);
        }

        if ($shouldSyncRoles) {
            $existingPivots = DB::table('user_role')
                ->where('user_id', $staffMember->id)
                ->pluck('centre_id', 'role_id')
                ->all();
            $explicitCentreId = $staffMember->centres()->orderByPivot('is_primary', 'desc')->value('centres.id');

            $pivot = [];
            foreach ($roleIds as $idx => $rid) {
                $existingCid = $existingPivots[$rid] ?? null;
                $resolvedCid = ($existingCid !== null && (! $shouldSyncCentres || in_array((int) $existingCid, $centreIds, true)))
                    ? (int) $existingCid
                    : ($explicitCentreId !== null ? (int) $explicitCentreId : null);
                $pivot[$rid] = [
                    'centre_id' => $resolvedCid,
                    'is_primary' => $idx === 0,
                    'assigned_by' => $user->id,
                ];
            }
            $staffMember->roles()->sync($pivot);
        } elseif ($shouldSyncCentres && $canAttachCentres) {
            $primaryCid = $centreIds[0] ?? null;
            DB::table('user_role')
                ->where('user_id', $staffMember->id)
                ->when(
                    ! empty($centreIds),
                    fn ($q) => $q->where(fn ($in) => $in->whereNull('centre_id')->orWhereNotIn('centre_id', $centreIds)),
                    fn ($q) => $q->whereNotNull('centre_id')
                )
                ->update(['centre_id' => $primaryCid]);
        }

        AuditLogger::record('settings.user_org_roles_updated', $staffMember, null, null, [
            'department_id' => $staffMember->department_id,
            'role_ids' => $shouldSyncRoles ? $roleIds : $staffMember->roles()->pluck('roles.id')->all(),
            'centre_ids' => $shouldSyncCentres ? $centreIds : $staffMember->centres()->pluck('centres.id')->all(),
        ]);

        return redirect()->route('settings.center.show', 'users')->with('success', "Updated organization & roles for {$staffMember->name}.");
    }

    public function terminateSession(Request $request, string $sessionId, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.security'), 403);

        DB::table('sessions')->where('id', $sessionId)->delete();
        AuditLogger::record('settings.session_terminated', User::class, null, null, ['session_id' => substr($sessionId, 0, 8).'***']);

        return redirect()->route('settings.center.show', 'security')->with('success', 'Active session terminated.');
    }

    public function clearSystemCache(Request $request, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.system'), 403);

        Artisan::call('view:clear');
        AuditLogger::record('settings.cache_cleared', AppSetting::class, null, null, ['by' => $user->id]);

        return redirect()->route('settings.center.show', 'system')->with('success', 'Compiled views & caches refreshed.');
    }

    public function updateCompanyLogo(Request $request, AuthorizationService $authz): RedirectResponse
    {
        $user = $request->user();
        abort_unless($authz->hasPermission($user, 'settings.general'), 403, 'Unauthorized to update Company Profile branding.');

        if ($request->boolean('remove_logo')) {
            $oldPath = (string) AppSetting::getVal('institution_logo_path', '');
            if ($oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            AppSetting::updateOrCreate(
                ['key' => 'institution_logo_path'],
                ['value' => '', 'value_type' => 'text', 'label' => 'Official Company Logo Path', 'updated_by' => $user->id]
            );
            CompanyProfileService::clearBrandCache();
            AuditLogger::record('settings.company_logo_removed', AppSetting::class);

            return redirect()->route('settings.center.show', 'company_profile')->with('success', 'Company logo removed.');
        }

        $request->validate([
            'company_logo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:5120'],
        ]);

        $storedPath = $this->storeUploadedLogo($request, $user);
        CompanyProfileService::clearBrandCache();

        AuditLogger::record('settings.company_logo_updated', AppSetting::class, null, null, ['path' => $storedPath]);

        return redirect()->route('settings.center.show', 'company_profile')->with('success', 'Official Company Logo updated across System, Invoices & Receipts.');
    }

    private function storeUploadedLogo(Request $request, User $user): string
    {
        $oldPath = (string) AppSetting::getVal('institution_logo_path', '');
        if ($oldPath !== '' && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        Storage::disk('public')->makeDirectory('branding');
        $file = $request->file('company_logo');
        $ext = strtolower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?: 'png'));
        $storedPath = $file->storeAs('branding', 'company-logo-'.time().'.'.$ext, 'public');

        AppSetting::updateOrCreate(
            ['key' => 'institution_logo_path'],
            ['value' => $storedPath, 'value_type' => 'text', 'label' => 'Official Company Logo Path', 'updated_by' => $user->id]
        );

        return $storedPath;
    }

    public function serveLogo(): Response
    {
        $path = (string) AppSetting::getVal('institution_logo_path', '');
        abort_if($path === '' || ! Storage::disk('public')->exists($path), 404);

        return response()->file(Storage::disk('public')->path($path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
