<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\UserOrgAssignment;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Approved Organizational Departments
        $departmentsData = [
            ['code' => 'EXEC', 'name' => 'Executive & HQ Management', 'scope_type' => 'hq', 'description' => 'Institutional governance, strategy, and multi-centre leadership.'],
            ['code' => 'OPS', 'name' => 'Centre Operations & Supervision', 'scope_type' => 'centre', 'description' => 'Residential reception, admissions, daily roll call, sessions, and house supervision.'],
            ['code' => 'CLIN', 'name' => 'Clinical & Recovery Services', 'scope_type' => 'centre', 'description' => 'Medical detox support, nursing MAR/vitals, psychotherapy, addiction counselling, and ITP.'],
            ['code' => 'FIN', 'name' => 'Finance & Cashiering', 'scope_type' => 'both', 'description' => 'Client billing, tariffs, cashier reconciliation, requisitions, Marejesho, and financial audit.'],
            ['code' => 'KIT', 'name' => 'Kitchen & Nutrition', 'scope_type' => 'centre', 'description' => 'Daily meal planning, special dietary needs, and pantry consumption.'],
            ['code' => 'INV', 'name' => 'Inventory & Facilities', 'scope_type' => 'both', 'description' => '4-store stock control, inter-centre transfers, asset register, and maintenance.'],
            ['code' => 'HR', 'name' => 'Human Resources & Administration', 'scope_type' => 'hq', 'description' => 'Staff lifecycle, department assignments, attendance, leave, and payroll.'],
        ];

        $departments = [];
        foreach ($departmentsData as $d) {
            $departments[$d['code']] = Department::updateOrCreate(['code' => $d['code']], $d);
        }

        // 2. Seed Organizational Positions across Leadership Hierarchy
        $positionsData = [
            ['code' => 'POS-TD', 'title' => 'Top Director', 'dept' => 'EXEC', 'hierarchy_level' => 'executive'],
            ['code' => 'POS-GM', 'title' => 'General Manager', 'dept' => 'EXEC', 'hierarchy_level' => 'general_management'],
            ['code' => 'POS-AGM', 'title' => 'Assistant General Manager', 'dept' => 'EXEC', 'hierarchy_level' => 'general_management'],
            ['code' => 'POS-CM', 'title' => 'Centre Manager / Head Supervisor', 'dept' => 'OPS', 'hierarchy_level' => 'centre_management'],
            ['code' => 'POS-PM', 'title' => 'Program Manager', 'dept' => 'CLIN', 'hierarchy_level' => 'department_management'],
            ['code' => 'POS-FM', 'title' => 'Finance Manager / Accountant', 'dept' => 'FIN', 'hierarchy_level' => 'department_management'],
            ['code' => 'POS-HRM', 'title' => 'HR Manager', 'dept' => 'HR', 'hierarchy_level' => 'department_management'],
            ['code' => 'POS-SUP', 'title' => 'Assistant Supervisor', 'dept' => 'OPS', 'hierarchy_level' => 'supervision'],
            ['code' => 'POS-DOC', 'title' => 'Medical Officer / Doctor', 'dept' => 'CLIN', 'hierarchy_level' => 'staff'],
            ['code' => 'POS-NUR', 'title' => 'Registered Nurse', 'dept' => 'CLIN', 'hierarchy_level' => 'staff'],
            ['code' => 'POS-PSY', 'title' => 'Clinical Psychologist', 'dept' => 'CLIN', 'hierarchy_level' => 'staff'],
            ['code' => 'POS-COU', 'title' => 'Addiction Counsellor', 'dept' => 'CLIN', 'hierarchy_level' => 'staff'],
            ['code' => 'POS-CK', 'title' => 'Head Cook', 'dept' => 'KIT', 'hierarchy_level' => 'staff'],
            ['code' => 'POS-CSH', 'title' => 'Centre Cashier', 'dept' => 'FIN', 'hierarchy_level' => 'staff'],
        ];

        $positions = [];
        foreach ($positionsData as $p) {
            $positions[$p['code']] = Position::updateOrCreate(
                ['code' => $p['code']],
                [
                    'title' => $p['title'],
                    'department_id' => $departments[$p['dept']]->id,
                    'hierarchy_level' => $p['hierarchy_level'],
                    'is_active' => true,
                ]
            );
        }

        // 3. Seed Granular Permissions across Modules & All 12 Settings Categories
        $permissionsData = [
            ['slug' => 'reception.manage', 'module' => 'reception', 'name' => 'Manage Reception & Inquiries'],
            ['slug' => 'admissions.manage', 'module' => 'admissions', 'name' => 'Manage Admissions & Beds'],
            ['slug' => 'admissions.approve', 'module' => 'admissions', 'name' => 'Authorize Residential Admissions, Transfers & Discharges'],
            ['slug' => 'clients.view', 'module' => 'clients', 'name' => 'View Client 360 Records'],
            ['slug' => 'clinical.doctor', 'module' => 'clinical', 'name' => 'Access Doctor Workspace & Medical Clearance'],
            ['slug' => 'clinical.nurse', 'module' => 'clinical', 'name' => 'Access Nurse MAR & Vitals Workspace'],
            ['slug' => 'clinical.psychology', 'module' => 'clinical', 'name' => 'Access Clinical Psychology Workspace & Mental Assessments'],
            ['slug' => 'clinical.counselling', 'module' => 'clinical', 'name' => 'Access Addiction Counselling Workspace & Recovery Assessments'],
            ['slug' => 'clinical.confidential', 'module' => 'clinical', 'name' => 'View & Author Confidential Psychotherapy Notes'],
            ['slug' => 'clinical.confidential.break_glass', 'module' => 'clinical', 'name' => 'Emergency Break-Glass Permission Boundary (Doctor Only)'],
            ['slug' => 'program.itp.view', 'module' => 'clinical', 'name' => 'View Non-Confidential ITP Status & Program Outcomes'],
            ['slug' => 'program.itp.sign', 'module' => 'clinical', 'name' => 'Sign Multi-Disciplinary ITP Approval Slot (Section W)'],
            ['slug' => 'operations.write', 'module' => 'operations', 'name' => 'Record Daily House Operations'],
            ['slug' => 'operations.override', 'module' => 'operations', 'name' => 'Override Roll Call Lock & Probation Rules'],
            ['slug' => 'aftercare.view', 'module' => 'aftercare', 'name' => 'View Aftercare Follow-Ups'],
            ['slug' => 'aftercare.manage', 'module' => 'aftercare', 'name' => 'Manage Aftercare & Alumni Check-Ins'],
            ['slug' => 'finance.billing', 'module' => 'finance', 'name' => 'Manage Client Billing & Cashiering'],
            ['slug' => 'finance.approve', 'module' => 'finance', 'name' => 'Approve Adjustments, Shifts & Credit Clearance'],
            ['slug' => 'finance.requisitions.endorse', 'module' => 'finance', 'name' => 'Endorse Expense Requisitions'],
            ['slug' => 'finance.requisitions.approve', 'module' => 'finance', 'name' => 'Approve & Disburse Expense Requisitions'],
            ['slug' => 'kitchen.manage', 'module' => 'kitchen', 'name' => 'Manage Daily Kitchen Meals'],
            ['slug' => 'inventory.manage', 'module' => 'inventory', 'name' => 'Manage 4-Store Inventory & Stock-Takes'],
            ['slug' => 'hr.view', 'module' => 'hr', 'name' => 'View HR Directory, Attendance & Leave'],
            ['slug' => 'hr.manage', 'module' => 'hr', 'name' => 'Manage HR Attendance, Leave & Payroll'],
            ['slug' => 'reports.parent', 'module' => 'reports', 'name' => 'Dispatch Parent Progress Reports (RPT-01)'],
            ['slug' => 'reports.executive', 'module' => 'reports', 'name' => 'View Executive & DCEA Statutory Reports'],
            ['slug' => 'settings.view', 'module' => 'settings', 'name' => 'Access Settings Center'],
            ['slug' => 'settings.general', 'module' => 'settings', 'name' => 'Manage General Institution Settings'],
            ['slug' => 'settings.organization', 'module' => 'settings', 'name' => 'Manage Organization, Departments & Positions'],
            ['slug' => 'settings.centres', 'module' => 'settings', 'name' => 'Manage Centres, Rooms & Beds'],
            ['slug' => 'settings.users', 'module' => 'settings', 'name' => 'Manage Users, Staff & Multi-Role Assignments'],
            ['slug' => 'settings.roles', 'module' => 'settings', 'name' => 'Manage Roles & Permissions Matrix'],
            ['slug' => 'settings.finance', 'module' => 'settings', 'name' => 'Manage Finance & Tariff Settings'],
            ['slug' => 'settings.clinical', 'module' => 'settings', 'name' => 'Manage Clinical & Assessment Settings'],
            ['slug' => 'settings.hr', 'module' => 'settings', 'name' => 'Manage HR Policies & Leave Types'],
            ['slug' => 'settings.inventory', 'module' => 'settings', 'name' => 'Manage Inventory Categories & Thresholds'],
            ['slug' => 'settings.notifications', 'module' => 'settings', 'name' => 'Manage Notification & Messaging Settings'],
            ['slug' => 'settings.security', 'module' => 'settings', 'name' => 'Manage Security, Passwords & Active Sessions'],
            ['slug' => 'settings.system', 'module' => 'settings', 'name' => 'Manage System Health, Cache & Maintenance'],
        ];

        $permIds = [];
        foreach ($permissionsData as $perm) {
            $row = Permission::updateOrCreate(['slug' => $perm['slug']], $perm);
            $permIds[$perm['slug']] = $row->id;
        }

        // 4. Seed Roles (All 12 System UserRole Cases + Additional Specialist Roles)
        $roles = [];
        foreach (UserRole::cases() as $enumRole) {
            $roles[$enumRole->value] = Role::updateOrCreate(
                ['slug' => $enumRole->value],
                [
                    'name' => $enumRole->label('en'),
                    'tier_group' => $enumRole->tierGroup(),
                    'scope_mode' => $enumRole->scopeMode(),
                    'is_system' => true,
                    'is_active' => true,
                ]
            );
        }

        // Additional organizational specialist roles for multi-role assignment
        $extraRoles = [
            ['slug' => 'centre_manager', 'name' => 'Centre Manager', 'tier_group' => 'ops', 'scope_mode' => 'single'],
            ['slug' => 'cashier', 'name' => 'Centre Cashier', 'tier_group' => 'ops', 'scope_mode' => 'single'],
            ['slug' => 'receptionist', 'name' => 'Receptionist', 'tier_group' => 'ops', 'scope_mode' => 'single'],
            ['slug' => 'hr_manager', 'name' => 'HR Manager', 'tier_group' => 'hq', 'scope_mode' => 'global'],
            ['slug' => 'storekeeper', 'name' => 'Storekeeper', 'tier_group' => 'ops', 'scope_mode' => 'single'],
            ['slug' => 'aftercare_coordinator', 'name' => 'Aftercare Coordinator', 'tier_group' => 'clinical', 'scope_mode' => 'multi'],
        ];
        foreach ($extraRoles as $er) {
            $roles[$er['slug']] = Role::updateOrCreate(
                ['slug' => $er['slug']],
                array_merge($er, ['is_system' => false, 'is_active' => true])
            );
        }

        // 5. Map Role -> Permissions (Phase 2A Clinical RBAC & PHI Firewall:
        // Top Director Option A strict executive-clinical separation; Doctor receives ONLY clinical.doctor +
        // clinical.confidential.break_glass + non-confidential ITP (NO Nurse/Psych/Counselling/Confidential/Aftercare);
        // Program Manager receives program.itp.view/sign (NO clinical.*); Psychologist vs Counsellor strictly separated.)
        $clinicalOnlyPerms = [
            'clinical.doctor',
            'clinical.nurse',
            'clinical.psychology',
            'clinical.counselling',
            'clinical.confidential',
            'clinical.confidential.break_glass',
        ];
        $rolePermMap = [
            'top_director' => array_values(array_diff(
                array_keys($permIds),
                array_merge($clinicalOnlyPerms, ['admissions.approve', 'program.itp.view', 'program.itp.sign'])
            )),
            'manager' => [
                'reception.manage', 'admissions.manage', 'admissions.approve', 'clients.view',
                'program.itp.view', 'program.itp.sign',
                'operations.write', 'operations.override', 'aftercare.view', 'aftercare.manage',
                'finance.billing', 'finance.approve', 'finance.requisitions.endorse', 'finance.requisitions.approve',
                'kitchen.manage', 'inventory.manage', 'hr.view', 'hr.manage', 'reports.parent', 'reports.executive',
                'settings.view', 'settings.general', 'settings.organization', 'settings.centres',
                'settings.finance', 'settings.clinical', 'settings.hr', 'settings.inventory',
                'settings.notifications', 'settings.security', 'settings.system',
            ],
            'program_manager' => [
                'admissions.approve', 'clients.view', 'program.itp.view', 'program.itp.sign', 'operations.write',
                'operations.override', 'aftercare.view', 'aftercare.manage', 'inventory.manage', 'reports.parent',
            ],
            'assistant_manager' => [
                'reception.manage', 'admissions.manage', 'clients.view', 'operations.write',
                'finance.billing', 'finance.requisitions.endorse', 'kitchen.manage', 'inventory.manage', 'hr.view',
            ],
            'accountant' => ['clients.view', 'finance.billing', 'finance.requisitions.endorse'],
            'head_supervisor' => [
                'reception.manage', 'admissions.manage', 'admissions.approve', 'clients.view',
                'program.itp.view', 'program.itp.sign',
                'operations.write', 'operations.override', 'aftercare.view', 'aftercare.manage',
                'finance.billing', 'finance.requisitions.endorse', 'kitchen.manage', 'inventory.manage',
                'hr.view', 'reports.parent',
            ],
            'assistant_supervisor' => [
                'reception.manage', 'admissions.manage', 'clients.view', 'operations.write',
                'kitchen.manage', 'inventory.manage',
            ],
            'cook' => ['kitchen.manage', 'inventory.manage'],
            'doctor' => ['clients.view', 'clinical.doctor', 'clinical.confidential.break_glass', 'program.itp.view', 'program.itp.sign'],
            'nurse' => ['clients.view', 'clinical.nurse', 'inventory.manage', 'program.itp.view'],
            'psychologist' => ['clients.view', 'clinical.psychology', 'clinical.confidential', 'program.itp.view', 'program.itp.sign', 'operations.write'],
            'counsellor' => ['clients.view', 'clinical.counselling', 'program.itp.view', 'program.itp.sign', 'operations.write'],
            'centre_manager' => ['reception.manage', 'admissions.manage', 'admissions.approve', 'clients.view', 'program.itp.view', 'program.itp.sign', 'operations.write', 'operations.override', 'hr.view', 'reports.parent'],
            'cashier' => ['finance.billing'],
            'receptionist' => ['reception.manage', 'clients.view'],
            'hr_manager' => ['hr.view', 'hr.manage', 'settings.view', 'settings.hr', 'settings.organization'],
            'storekeeper' => ['inventory.manage'],
            'aftercare_coordinator' => ['clients.view', 'aftercare.view', 'aftercare.manage'],
        ];

        // Cleanly retire legacy ambiguous clinical.psychologist permission if present
        Permission::where('slug', 'clinical.psychologist')->delete();

        foreach ($rolePermMap as $slug => $slugs) {
            if (isset($roles[$slug])) {
                $ids = array_values(array_filter(array_map(fn ($s) => $permIds[$s] ?? null, $slugs)));
                $roles[$slug]->permissions()->sync($ids);
            }
        }

        // 6. Link Existing Seeded Users to Departments, Positions & Primary DB Role
        $roleToOrg = [
            'top_director' => ['EXEC', 'POS-TD'],
            'manager' => ['EXEC', 'POS-GM'],
            'program_manager' => ['CLIN', 'POS-PM'],
            'assistant_manager' => ['EXEC', 'POS-AGM'],
            'accountant' => ['FIN', 'POS-FM'],
            'head_supervisor' => ['OPS', 'POS-CM'],
            'assistant_supervisor' => ['OPS', 'POS-SUP'],
            'cook' => ['KIT', 'POS-CK'],
            'doctor' => ['CLIN', 'POS-DOC'],
            'nurse' => ['CLIN', 'POS-NUR'],
            'psychologist' => ['CLIN', 'POS-PSY'],
            'counsellor' => ['CLIN', 'POS-COU'],
        ];

        $directorId = User::where('role_key', 'top_director')->value('id');
        $managerId = User::where('role_key', 'manager')->value('id');

        foreach (User::all() as $u) {
            $rKey = $u->roleEnum()->value;
            [$deptCode, $posCode] = $roleToOrg[$rKey] ?? ['OPS', 'POS-SUP'];
            $deptId = $departments[$deptCode]->id;
            $posId = $positions[$posCode]->id;
            $reportsTo = match ($rKey) {
                'top_director' => null,
                'manager', 'program_manager' => $directorId,
                default => $managerId ?? $directorId,
            };

            $u->update([
                'department_id' => $u->department_id ?? $deptId,
                'position_id' => $u->position_id ?? $posId,
                'reports_to_user_id' => $u->reports_to_user_id ?? ($reportsTo !== $u->id ? $reportsTo : null),
                'base_salary' => (float) $u->base_salary > 0 ? $u->base_salary : match ($rKey) {
                    'top_director' => 3500000,
                    'manager' => 2400000,
                    'program_manager', 'doctor' => 2000000,
                    'assistant_manager', 'accountant', 'psychologist' => 1500000,
                    'head_supervisor', 'nurse', 'counsellor' => 1100000,
                    default => 750000,
                },
            ]);

            if (isset($roles[$rKey])) {
                $u->roles()->syncWithoutDetaching([
                    $roles[$rKey]->id => [
                        'centre_id' => $u->primaryCentreId(),
                        'is_primary' => true,
                    ],
                ]);
            }

            UserOrgAssignment::updateOrCreate(
                ['user_id' => $u->id, 'department_id' => $deptId, 'is_primary' => true],
                [
                    'position_id' => $posId,
                    'centre_id' => $u->primaryCentreId(),
                    'reports_to_user_id' => $reportsTo !== $u->id ? $reportsTo : null,
                    'employment_type' => $u->employment_type ?: 'full_time',
                    'start_date' => now()->subMonths(6)->toDateString(),
                    'is_active' => $u->is_active,
                ]
            );
        }
    }
}
