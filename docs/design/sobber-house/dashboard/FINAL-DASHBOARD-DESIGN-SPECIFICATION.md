# SOBBER HOUSE MANAGEMENT SYSTEM (SHMS)
## FINAL DASHBOARD DESIGN SPECIFICATION — PHASE 1.8 FINAL CONSISTENCY & SECURITY GATE

**Status:** Phase 1.8 Design Freeze (Strictly Read-Only — Phase 2 Implementation NOT Authorized)  
**Target Module:** Overview / Dashboard (`GET /dashboard`, route `dashboard`)  
**Confirmed Institutional Display Name:** `Pillimissanah Foundation (PIMIFO) Sober House` *(via `AppSetting::getVal('institution_name', 'Pillimissanah Foundation (PIMIFO) Sober House')`)*  
**Confirmed Currency Source:** `AppSetting::getVal('default_currency', 'TZS')`  
**Stack Preserved:** Laravel 13.45 / PHP 8.4 / Blade / Tailwind CSS v4 / MySQL (`shms_db`) — Zero external charting or JS frameworks  

**Confirmed & Frozen Owner Decisions:**
1. **Top Director Clinical Separation — Option A:** Remove Top Director wildcard bypass and clinical grants in Phase 2 (subject to the Full-System Impact Audit in Section 10).
2. **Institutional Name & Currency:** `Pillimissanah Foundation (PIMIFO) Sober House`; `AppSetting::getVal('default_currency', 'TZS')`.
3. **Active Residents Aggregate:** Authorized **exclusively** by these 5 existing permissions: `clients.view`, `admissions.manage`, `operations.write`, `kitchen.manage`, `inventory.manage`. `Cashier` and `HR`-only occupancy access is **NOT approved**.
4. **Clinical Risk Queue (C3):** `Counsellor` may access C3 via `clinical.psychologist` for active risk triage; confidential psychology notes (`clinical.confidential`) must **never** appear on Dashboard.
5. **Institutional Overdue *Marejesho*:** Remains **hidden** on Dashboard until reporting authorization is verified (personal Rule 7.3 self-lock notice F6 remains self-only).
6. **Brand & Visuals:** Dark Slate (`#0F172A`) + Teal (`#0D9488`) + Warm Amber (`#D97706`) + Red (`#DC2626`); lightweight CSS/SVG visuals only (no Chart.js); 4 primary desktop KPI positions (no fake padding for narrow roles); active centre context switching via `POST /context/centre`.

---

## PHASE 1.8 CHANGE LOG

| # | Area Corrected | Phase 1.7 Issue | Phase 1.8 Final Reconciliation |
|---|---|---|---|
| 1 | **Active Residents Consistency** | `Cashier`/`HR` marked unresolved; role projections needed strict alignment to the 5 confirmed permissions. | Locked strictly to `clients.view`, `admissions.manage`, `operations.write`, `kitchen.manage`, `inventory.manage`. `Cashier` and `HR Manager` marked **Denied**; all other projections explicitly tied to their verified DB permission (zero role-name authorization). |
| 2 | **Requisition Workflow Verified** | Mentioned "if unendorsed / HQ override" without full controller verification. | Verified `MaintenanceAndExpenseController.php:340-415`: endorsement is **not** mandatory in controller (`approveAndDisburse` accepts `submitted` and `endorsed_centre`); **no separate HQ override permission exists**; duplicate queue counts eliminated cleanly without inventing states. |
| 3 | **Institutional Financial Reporting (`reports.executive`)** | Left `reports.executive` unverified against `ReportHubController`. | Verified via repo-wide search: **`reports.executive` is NOT enforced by `ReportHubController`** (`RPT-20` checks `finance.approve` at `L129, L257, L436`). Institutional Overdue *Marejesho* & Disbursed-vs-Retired remain **hidden** on Dashboard; personal F6 remains self-only. |
| 4 | **`canAccessMaintenance()` & `canAccessRequisitions()`** | Referenced as Quick Action gates without flagging internal shortcuts. | Audited `AuthorizationService.php:111-139`: `canAccessMaintenance()` contains a **role-name shortcut** (`$user->roleEnum() !== UserRole::Cook`) and both helpers combine multiple unrelated permissions due to missing DB slugs. Flagged explicitly as **Architecture Dependencies** (not treated as clean Dashboard permissions). |
| 5 | **Centre Performance Matrix** | Matrix entry & Meals column allowed cross-domain leakage (`operations.write` for Meals; clinical perm for Occupancy). | Every matrix column & entry independently authorized: Occupancy requires one of the 5 Active Residents perms; Ops columns require `operations.write`; Meals requires `kitchen.manage` ONLY; `MAR` requires `clinical.nurse` \| `clinical.doctor`; Context switching requires `accessibleCentres()->count() > 1`. |
| 6 | **Recent Activity Privacy** | Listed resident name & client code as "non-PHI". | Corrected: resident names and client codes are **identifiable personal data (PII)** and strictly require `clients.view` + authorized centre scope. Incidents & Aftercare streams require `clients.view` + their domain permission + centre scope. |
| 7 | **Full-System Top Director Option A Audit** | Brief note in Risks section only. | Added complete **Section 10 Full-System Top Director Impact Inventory** separating (A) Dashboard changes, (B) Global auth changes, (C) Exact feature tests to update, and (D) Exact routes intentionally returning HTTP `403`. |

---

## 1. FINAL AUTHORIZATION ARCHITECTURE

### 1.1 Verified Existing Database Permissions (`shms_db.permissions` — 35 Slugs)
- **Clients & Reception (4):** `reception.manage`, `admissions.manage`, `admissions.approve`, `clients.view`
- **Clinical (4):** `clinical.doctor`, `clinical.nurse`, `clinical.psychologist`, `clinical.confidential` *(Note: `clinical.lab_tab` does NOT exist in `permissions` — virtual enum fallback only.)*
- **Operations & Aftercare (4):** `operations.write`, `operations.override`, `aftercare.view`, `aftercare.manage`
- **Finance (4):** `finance.billing`, `finance.approve`, `finance.requisitions.endorse`, `finance.requisitions.approve`
- **Kitchen & Inventory (2):** `kitchen.manage`, `inventory.manage`
- **HR (2):** `hr.view`, `hr.manage`
- **Reports (2):** `reports.parent`, `reports.executive` *(Note: `reports.executive` is currently **unused** in `ReportHubController`!)*
- **Settings (13):** `settings.view`, `settings.general`, `settings.organization`, `settings.centres`, `settings.users`, `settings.roles`, `settings.finance`, `settings.clinical`, `settings.hr`, `settings.inventory`, `settings.notifications`, `settings.security`, `settings.system`

### 1.2 Active Residents Aggregate — Confirmed 5-Permission Basis
Authorized **exclusively** when the user holds at least one of these 5 verified permissions (never by role name):
1. `clients.view` — resident directory & census management (**only** permission authorizing click-through link to `route('clients.index')`).
2. `admissions.manage` — bed capacity & occupancy planning.
3. `operations.write` — daily roll call & residential headcount.
4. `kitchen.manage` — daily meal portion headcount (non-navigable aggregate only; zero PII).
5. `inventory.manage` — consumption & stock planning (non-navigable aggregate only; zero PII).

- **Strictly Denied:** Users holding *only* `finance.billing` (e.g., pure `Centre Cashier`) or *only* `hr.view`/`hr.manage` (e.g., pure `HR Manager`) do **not** receive Active Residents KPI.
- **Privacy Boundary:** Aggregate integers only (`active_count`, `total_beds`, `occupancy_percent`), strictly constrained to `$scope->activeScopeCentreIds($user)`. Zero PII, zero clinical data.

### 1.3 Maintenance & Requisition Helper Audit (Architecture Dependency)
Inspected [AuthorizationService.php](file:///c:/wamp64/www/sober%20system/app/Services/AuthorizationService.php#L111-L139):
- **`canAccessMaintenance()` (`L111-120`):** Checks `operations.write` \| `operations.override` \| `admissions.manage` \| `settings.centres` OR (`inventory.manage` **AND `$user->roleEnum() !== UserRole::Cook`**). **Defect:** Contains a role-name shortcut (`!== UserRole::Cook`) and lacks a dedicated DB permission slug (`maintenance.view`).
- **`canAccessRequisitions()` (`L122-139`):** Checks ANY of 7 permissions (`finance.billing`, `finance.requisitions.endorse`, `finance.requisitions.approve`, `inventory.manage`, `kitchen.manage`, `operations.write`, `admissions.manage`). Lacks a dedicated DB permission slug (`requisitions.view`).
- **Governance Rule:** Both helpers are classified as **Unresolved Architecture Dependencies** — Dashboard widgets/Quick Actions referencing Maintenance or Requisitions must document this dependency explicitly until dedicated permissions are approved by the Owner.

### 1.4 HR Global vs. Centre Scope
- `User::isGlobalRole()` (`User.php:136`) currently checks primary `roleEnum()->isGlobal()`, ignoring DB `users.scope_mode` and `roles.scope_mode`.
- Target Dashboard HR queries must **not** use `isGlobalRole()` as an authorization shortcut; scope must be derived from `CentreScopeService::activeScopeCentreIds($user)` backed by DB `scope_mode` + `centre_user` assignments (architecture dependency tracked for Phase 2).

---

## 2. CLINICAL AUTHORIZATION MATRIX (EXACT DB SLUGS ONLY)

**Hard Rules:** `clinical.confidential` notes **never** appear on Dashboard. `aftercare.view` and `clients.view` **never** unlock clinical sub-panels. `clinical.lab_tab` is excluded (not a DB permission).

| Sub-Panel | Content Displayed | Exact Required Permission Slug(s) | Centre Scope | Destination |
|---|---|---|---|---|
| **C1. Medical & OPD Doctor Queue** | Pushed OPD visits (`requires_doctor_review=1`, `doctor_reviewed_at IS NULL`); pending ordered labs | `clinical.doctor` | `scopedCentreIds` | `route('clinical.doctor')` |
| **C2. Nursing & MAR Status** | Today's MAR doses administered vs. active scheduled prescriptions | `clinical.nurse` | `scopedCentreIds` | `route('clinical.nurse')` |
| **C3. Active Clinical Risk Queue** | Up to 5 **active admissions only** (`admission_status='active'`) with `high_urgent` suicide or `high`/`severe` withdrawal risk *(zero confidential psych notes)* | `clinical.doctor` OR `clinical.psychologist` *(Owner confirmed: `Counsellor` permitted via `clinical.psychologist`)* | `scopedCentreIds` | `route('clients.show', [id, 'tab' => 'assessment'])` |
| **C4. Counselling & ITP Progress** | Aggregated ITP completion % + up to 6 active residents missing ITP *(removed `admissions.approve`)* | `clinical.psychologist` OR `clinical.doctor` OR `clinical.nurse` | `scopedCentreIds` | `route('clients.show', [id, 'tab' => 'itp'])` |
| **C5. Clinical Aggregate Strip** | Summary counts ONLY for whichever of C1–C4 the user is individually authorized to view | At least one of `clinical.doctor`, `clinical.nurse`, `clinical.psychologist` | `scopedCentreIds` | Per authorized sub-panel |

---

## 3. FINANCIAL AUTHORIZATION MATRIX (VERIFIED PERMISSIONS ONLY)

| Component | Exact Required Permission | Permitted Dashboard Data | Strictly Excluded / Status | Centre Scope |
|---|---|---|---|---|
| **F1. Client Billing & Revenue** | `finance.billing` | Collections Today & MTD, Outstanding Client Arrears, 3-Bucket Arrears Aging Bar, 7-Day Collections Sparkline, Recent Payments | Approvals (`finance.approve`), Requisition endorsement/approval (`finance.requisitions.*`), Institutional Overdue *Marejesho* | `scopedCentreIds` |
| **F2. Billing Governance Approvals** | `finance.approve` | Management Attention rows: Pending Bill Adjustments & Unverified Cashier Shifts | Requisition disbursement (`finance.requisitions.approve`), HR payroll | `scopedCentreIds` |
| **F3. Requisition Endorsement Queue** | `finance.requisitions.endorse` *(when lacking `approve`)* | Management Attention row: `submitted` requisitions awaiting endorsement | Billing/collections, disbursement approval, institutional financial reporting | `scopedCentreIds` |
| **F4. Requisition Approval & Retirement Queue** | `finance.requisitions.approve` | Management Attention rows: `submitted`/`endorsed_centre` requisitions awaiting approval/disbursement & `retired_pending_verify` retirements | Billing/collections, bill adjustments, institutional financial reporting | `scopedCentreIds` |
| **F5. Institutional Overdue *Marejesho* & Disbursed-vs-Retired Reporting** | **HIDDEN / UNAVAILABLE** *(Verified: `reports.executive` is NOT checked in `ReportHubController`; no `finance.reports` or `finance.advances.view` slug exists in `permissions`)* | **None on Dashboard** until dedicated reporting authorization is verified & approved | Hidden for ALL roles in Phase 2 | N/A |
| **F6. Personal Overdue Advance Lock (Rule 7.3 Self-Only)** | Authenticated (`custodian_user_id = Auth::id()`) | Personal self-lock banner **only** if signed-in user personally has an overdue unretired advance | Zero visibility into other users' advances or institutional aggregates | `custodian_user_id = Auth::id()` |

---

## 4. VERIFIED REQUISITION WORKFLOW & APPROVAL LIFECYCLE MATRIX

### 4.1 Real Requisition Workflow Verification (`MaintenanceAndExpenseController.php:247-526`)
1. **Eligibility for Endorsement:** `storeRequisition()` creates `ExpenseRequisition` with `status = 'submitted'`. `endorse()` (`L340-355`) requires `finance.requisitions.endorse`, `assertCanAccessCentre`, and `status === 'submitted'`, setting `status = 'endorsed_centre'`.
2. **Is Endorsement Mandatory?** **NO** in current code — `approveAndDisburse()` (`L359-360`) explicitly accepts `in_array($requisition->status, ['submitted', 'endorsed_centre'], true) && $requisition->disbursement === null`.
3. **Does an HQ Override Permission Exist?** **NO.** No override state or exception permission exists; `finance.requisitions.approve` directly permits deciding both `submitted` and `endorsed_centre` records (while amounts `> manager_requisition_limit_tzs` [TZS 300,000] additionally check `canEditStaffAndRoles()` at `L383`).
4. **Duplicate Queue Prevention on Dashboard:**
   - Users with `finance.requisitions.endorse` **only** (without `approve`) see `status = 'submitted'` in **Requisitions Awaiting Endorsement**.
   - Users with `finance.requisitions.approve` see `status IN ('submitted', 'endorsed_centre')` **once** in **Requisitions Awaiting Approval** (zero double-counting; zero invented states).

### 4.2 Complete Approval Lifecycle Matrix

| # | Approval Category | Eligible Status | Target Dashboard Permission | Existing Controller Gate | SoD Rule | Scope | Next Action & Route |
|---|---|---|---|---|---|---|---|
| 1 | **Requisition Endorsement** | `submitted` | `finance.requisitions.endorse` *(without `approve`)* | `finance.requisitions.endorse` (`L342`) | Recommended vs `requested_by` | `scopedCentreIds` | Endorse → `requisitions.index` |
| 2 | **Requisition Approval & Disbursement** | `submitted`, `endorsed_centre` (`disbursement IS NULL`) | `finance.requisitions.approve` | `finance.requisitions.approve` + `>300k` checks `canEditStaffAndRoles()` (`L383` — **controller shortcut**) | Enforced vs `requested_by` | `scopedCentreIds` | Approve/Disburse or Reject → `requisitions.index` |
| 3 | **Retirement (*Marejesho*) Verification** | `retired_pending_verify` | `finance.requisitions.approve` | `finance.requisitions.approve` (`L496`) | Enforced vs `submitted_by` | `scopedCentreIds` | Verify & Close → `requisitions.index` |
| 4 | **Bill Adjustment / Waiver / Void** | `pending` | `finance.approve` | `finance.approve` (`BillingController.php:273`) *(missing `pending` & SoD guard in controller)* | Required vs `requested_by` | `invoice.centre_id IN scoped` | Approve / Reject → `billing.tariffs` |
| 5 | **Cashier Shift Reconciliation** | `closed_pending_verify` | `finance.approve` | `finance.approve` (`BillingController.php:498`) | Enforced vs `cashier_user_id` | `scopedCentreIds` | Verify Shift → `billing.tariffs` |
| 6 | **Credit Discharge Clearance** | Unpaid active admission | `finance.approve` | `finance.approve` (`BillingController.php:300`) | Via `finance.approve` | `admission.centre_id IN scoped` | Approve Credit → `billing.index` |
| 7 | **Stock-Take Variance Approval** | `submitted` | **MISMATCH:** Currently `finance.requisitions.approve` *(no `inventory.approve` slug exists)* | `finance.requisitions.approve` (`InventoryAndKitchenController.php:385`) | Required vs `conducted_by` | `item.centre_id IN scoped` | Approve Stock-Take → `inventory.index` |
| 8 | **HR Leave Request** | `pending` | `hr.manage` | `hr.manage` (`HrController.php:184`) | Enforced vs `user_id` | Verified HR scope (§1.4) | Approve / Reject → `hr.index?tab=leave` |
| 9 | **HR Payroll Run** | `draft` | `hr.manage` | `hr.manage` (`HrController.php:279`) | Enforced vs `created_by` | Verified HR scope (§1.4) | Approve & Mark Paid → `hr.index?tab=payroll` |
| 10 | **Incident Review** | `reviewed_at IS NULL` | `operations.override` | `operations.override` (`OperationsController.php:363`) | Recommended vs `reported_by` | `scopedCentreIds` | Review → `operations.incidents` |
| 11 | **PIMIFO ITP Sign-Off** | `final_approved_at IS NULL` | `clinical.doctor` \| `clinical.psychologist` \| `clinical.nurse` | `TreatmentPlan::slotForRole($role)` (`ClientPimifoController.php:321` — **enum gate**) | Per-role slot | `scopedCentreIds` | Sign ITP → `clients.show?tab=itp` |

---

## 5. QUICK ACTIONS AUTHORIZATION MATRIX (VIEW VS. ACTION)

| Quick Action Tile | Type | Exact Required Permission Slug | Destination Route |
|---|---|---|---|
| **View Clients Directory** | View | `clients.view` | `route('clients.index')` |
| **OPD & Enquiries** | Action | `reception.manage` | `route('reception.index')` |
| **New Admission** | Action | `admissions.manage` | `route('admissions.create')` |
| **Daily Roll Call** | Action | `operations.write` | `route('operations.roll-call')` |
| **Doctor Workspace** | Action | `clinical.doctor` | `route('clinical.doctor')` |
| **Nursing & MAR** | Action | `clinical.nurse` | `route('clinical.nurse')` |
| **Psychology / Counselling** | Action | `clinical.psychologist` | `route('clinical.psychologist')` |
| **Billing Desk** | Action | `finance.billing` | `route('billing.index')` |
| **Approve Adjustments & Shifts** | Approval | `finance.approve` | `route('billing.tariffs')` |
| **Log Kitchen Meals** | Action | `kitchen.manage` | `route('kitchen.meals')` |
| **Stock Register** | Action | `inventory.manage` | `route('inventory.index')` |
| **Maintenance Tickets** | Action *(Dep. §1.3)* | `canAccessMaintenance()` *(architecture dependency — contains Cook shortcut)* | `route('maintenance.index')` |
| **Expense Requisitions** | Action *(Dep. §1.3)* | `canAccessRequisitions()` *(architecture dependency — no DB slug)* | `route('requisitions.index')` |
| **View Aftercare Register** | View | `aftercare.view` *(when lacking `aftercare.manage`)* | `route('aftercare.index')` |
| **Log Aftercare Check-In** | Action | `aftercare.manage` | `route('aftercare.index')` |
| **View Staff Directory** | View | `hr.view` *(when lacking `hr.manage`)* | `route('hr.index', ['tab' => 'employees'])` |
| **Manage Leave & Payroll** | Action | `hr.manage` | `route('hr.index', ['tab' => 'leave'])` |
| **Reports Hub** | View | Any report-eligible permission (aligned with `NavigationRegistry`) | `route('reports.hub')` |

---

## 6. CORRECTED KPI DEFINITIONS (4 EXECUTIVE POSITIONS, ZERO FAKE PADDING)

Executive/multi-domain roles render **exactly 4** primary KPI cards in one desktop row (`grid-cols-4`); narrow specialist roles render only real authorized cards (`2` or `3` cards — zero fake/unauthorized filler):

| Metric | Exact Required Permission Slug(s) | ANSI-SQL Source (`$scopedCentreIds`) |
|---|---|---|
| **Active Residents & Occupancy** | `clients.view` \| `admissions.manage` \| `operations.write` \| `kitchen.manage` \| `inventory.manage` | `COUNT(admissions.id WHERE admission_status='active')` / `COUNT(rooms_beds.id WHERE is_active=1)` *(link to `/clients` ONLY if `clients.view`)* |
| **Collections Today & MTD** | `finance.billing` | `SUM(client_payments.amount)` today & MTD + 7-day SVG sparkline |
| **Outstanding Arrears** | `finance.billing` | `SUM(CASE WHEN net_total > amount_paid THEN net_total - amount_paid ELSE 0 END)` on non-voided/waived `client_invoices` |
| **Pending Approvals** | `finance.requisitions.approve` \| `finance.approve` \| `hr.manage` | Deduplicated sum ONLY of approval queues from §4 the user can approve |
| **OPD Pending Doctor** | `clinical.doctor` | `COUNT(opd_consultations WHERE requires_doctor_review=1 AND doctor_reviewed_at IS NULL)` |
| **MAR Doses Today** | `clinical.nurse` | `COUNT(medication_administrations WHERE scheduled_date=today)` vs active `prescriptions` |
| **Active High-Risk Alerts** | `clinical.doctor` \| `clinical.psychologist` | `COUNT(client_assessments)` high suicide/withdrawal on **active admissions only** |
| **ITP Completion %** | `clinical.doctor` \| `clinical.nurse` \| `clinical.psychologist` | Active admissions with `treatment_plans` / total active admissions |
| **Meals Served Today** | `kitchen.manage` | `COUNT(daily_meal_logs WHERE meal_date=today)` (`X / 3`) |
| **Low Stock Items** | `inventory.manage` | `COUNT(inventory_items WHERE current_stock <= reorder_level)` *(category-scoped for Cook/Nurse)* |
| **Expiring Batches (≤60d)** | `inventory.manage` | `COUNT(inventory_batches WHERE expiry_date <= +60d AND remaining_qty > 0)` |
| **OPD Queue Today** | `reception.manage` | `COUNT(opd_consultations WHERE visit_date=today AND consultation_status != 'converted_to_admission')` |
| **Active Staff / Pending Leave** | `hr.view` | `COUNT(users WHERE is_active=1)` / `COUNT(hr_leave_requests WHERE status='pending')` in verified HR scope |
| **Aftercare Due (7d)** | `aftercare.view` | `COUNT(aftercare_followups WHERE status='scheduled' AND followup_date <= +7d)` |

---

## 7. CENTRE PERFORMANCE MATRIX & RECENT ACTIVITY PRIVACY MATRICES

### 7.1 Centre Performance Matrix — Fully Independent Column Authorization
- **Matrix Visibility:** Renders ONLY if user holds ≥1 column permission below (`operations.write`, `kitchen.manage`, `clinical.nurse`, `clinical.doctor`, or an occupancy permission across `>1` centre).
- **Centre Context Switching (`POST context.centre`):** Enabled ONLY when `$scope->accessibleCentres($user)->count() > 1`.

| Column | Exact Required Permission Slug(s) | Scope | Notes |
|---|---|---|---|
| **Centre Name** | Matrix visibility | `scopedCentreIds` | Clickable context switch if `accessibleCentres > 1` |
| **Occupancy % & Active/Beds** | `clients.view` \| `admissions.manage` \| `operations.write` \| `kitchen.manage` \| `inventory.manage` | `centre_id` | Clinical permissions alone do **NOT** unlock Occupancy |
| **AM Roll / PM Roll / Sessions / Handover** | `operations.write` | `centre_id` | Clinical/kitchen permissions alone do **NOT** unlock Ops columns |
| **Meals Today (`X/3`)** | `kitchen.manage` | `centre_id` | Independently gated on `kitchen.manage` ONLY |
| **MAR Status** | `clinical.nurse` \| `clinical.doctor` | `centre_id` | Hidden for all non-clinical roles incl. Option-A Top Director |

### 7.2 Recent Institutional Activity — Privacy-First Stream Authorization
**PII Rule:** Resident names and client codes are **identifiable personal data (PII)** and strictly require `clients.view` + authorized centre scope (`scopedCentreIds`).

| Activity Stream | Exact Required Permission(s) | Scope | Permitted Fields | Destination |
|---|---|---|---|---|
| **Recent Admissions (PII)** | `clients.view` | `scopedCentreIds` | Resident name, client code, centre code, admission date | `route('clients.show', $client)` |
| **Recent Incidents (PII + Behavioral)** | `clients.view` **AND** (`operations.write` \| `clinical.doctor` \| `clinical.nurse` \| `clinical.psychologist`) | `scopedCentreIds` | Resident name, incident title, severity, centre, timestamp *(zero clinical notes)* | `route('operations.incidents')` |
| **Recent Payments (Financial)** | `finance.billing` | `scopedCentreIds` | Receipt no, amount, payment method, centre, timestamp *(no clinical data)* | `route('billing.receipt', $payment)` |
| **Recent Governance Audit** | `settings.security` | Global / `scopedCentreIds` | Staff actor name, action slug, centre code, timestamp | `route('admin.audit')` |
| **Recent Stock Movements** | `inventory.manage` | `scopedCentreIds` (+ category lock) | Item name, movement type, qty, timestamp | `route('inventory.index')` |
| **Recent Aftercare Check-Ins (PII)** | `aftercare.view` **AND** `clients.view` | `scopedCentreIds` | Alumni code, sobriety status badge, follow-up date *(zero clinical notes)* | `route('aftercare.index')` |

---

## 8. CORRECTED 18-ROLE REFERENCE MATRIX (PROJECTION ONLY — NO ROLE-NAME AUTH)

*Reflects current seeded `role_permission` grants under confirmed Owner decisions (Option A for Top Director; F5 hidden; Active Residents strictly via the 5 confirmed permissions).*  
**Note on Roles Holding `clients.view`:** `Accountant`, `Receptionist`, `Doctor`, `Nurse`, `Psychologist`, `Counsellor`, and `Aftercare Coordinator` currently hold `clients.view` in `OrganizationSeeder.php` (and `Nurse` also holds `inventory.manage`; `Psychologist`/`Counsellor` also hold `operations.write`). If `clients.view` is removed from any of those roles, Active Residents automatically becomes **Denied** for that role.

| # | Role (`slug`) | Scope | Active Residents (5-Perm Rule) | Primary KPIs Rendered | Clinical (C1–C5) | Financial (F1–F6) | HR | Kitchen / Inv | Aftercare | Matrix `MAR` |
|---|---|---|---|---|---|---|---|---|---|---|
| 1 | **Top Director** (`top_director`, Option A) | Global | **Allowed** (`clients.view` + ops/kit/inv) | Residents/Occ, Collections, Arrears, Pending Approvals (4) | **Denied** *(Option A)* | **Allowed** (F1–F4; F5 Hidden) | **Allowed** (Manage) | **Allowed** (Both) | **Allowed** (Manage) | **Denied** |
| 2 | **General Manager** (`manager`) | Global | **Allowed** | Residents/Occ, Collections, Arrears, Pending Approvals (4) | **Denied** | **Allowed** (F1–F4 ≤300k; F5 Hidden) | **Allowed** (Manage) | **Allowed** (Both) | **Allowed** (Manage) | **Denied** |
| 3 | **Program Manager** (`program_manager`) | Global | **Allowed** (`clients.view`, `ops`, `inv`) | Residents/Occ, Active High-Risk, ITP %, Low Stock (4) | **Allowed** (C3, C4, C5) | **Denied** (F6 self) | **Denied** | Kit **Denied** / Inv **Allowed** | **Allowed** (Manage) | **Denied** |
| 4 | **Assistant Manager** (`assistant_manager`) | Global | **Allowed** | Residents/Occ, Collections, Arrears, Low Stock (4) | **Denied** | **Allowed** (F1, F3; F2/F4 **Denied**) | **Allowed** (View) | **Allowed** (Both) | **Conditional** | **Denied** |
| 5 | **Accountant** (`accountant`) | Global | **Conditional** *(via seeded `clients.view` only — Denied if `clients.view` removed)* | Residents (agg), Collections, Arrears (3) | **Denied** | **Allowed** (F1, F3; F2/F4 **Denied**; F5 Hidden) | **Denied** | **Denied** | **Denied** | **Denied** |
| 6 | **Head Supervisor** (`head_supervisor`) | Single | **Allowed** | Residents/Occ, Collections, Arrears, Low Stock (4) | **Denied** | **Allowed** (F1, F3 centre) | **Allowed** (Centre view) | **Allowed** (Both) | **Allowed** (Manage) | **Denied** |
| 7 | **Assistant Supervisor** (`assistant_supervisor`) | Single | **Allowed** | Residents/Occ, OPD Queue, Meals Today, Low Stock (4) | **Denied** | **Denied** (F6 self) | **Denied** | **Allowed** (Both) | **Conditional** | **Denied** |
| 8 | **Cook** (`cook`) | Single | **Allowed** (`kitchen.manage`, no link) | Residents (agg), Meals Today, Kitchen Low Stock, Expiring Food (4) | **Denied** | **Denied** (F6 self) | **Denied** | Kit **Allowed** / Inv (`kitchen_food`) | **Denied** | **Denied** |
| 9 | **Doctor** (`doctor`) | Multi | **Conditional** *(via seeded `clients.view` only)* | Residents/Occ, OPD Pending Doctor, Active High-Risk, ITP % (4) | **Allowed** (C1–C5) | **Denied** (F6 self) | **Denied** | **Denied** | **Allowed** (View) | **Allowed** |
| 10 | **Nurse** (`nurse`) | Multi | **Allowed** (`clients.view`, `inventory.manage`) | Residents/Occ, MAR Doses Today, Pharmacy Low Stock, ITP % (4) | **Allowed** (C2, C4, C5) | **Denied** (F6 self) | **Denied** | Kit **Denied** / Inv (`pharmacy`) | **Allowed** (View) | **Allowed** |
| 11 | **Psychologist** (`psychologist`) | Multi | **Allowed** (`clients.view`, `operations.write`) | Residents/Occ, Active High-Risk, ITP %, Aftercare Due (4) | **Allowed** (C3, C4, C5; Conf. **Never**) | **Denied** (F6 self) | **Denied** | **Denied** | **Allowed** (Manage) | **Denied** |
| 12 | **Counsellor** (`counsellor`) | Multi | **Allowed** (`clients.view`, `operations.write`) | Residents/Occ, Active High-Risk, ITP %, Aftercare Due (4) | **Allowed** (C3, C4, C5; Conf. **Denied**) | **Denied** (F6 self) | **Denied** | **Denied** | **Allowed** (Manage) | **Denied** |
| 13 | **Centre Manager** (`centre_manager`, sec.) | Single | **Allowed** (`clients.view`, `admissions.manage`, `ops`) | Residents/Occ, OPD Queue, Active Staff, Pending Leave (4) | **Denied** | **Conditional** | **Allowed** (Centre view) | **Conditional** | **Conditional** | **Denied** |
| 14 | **Centre Cashier** (`cashier`, sec.) | Single | **Denied** *(Owner confirmed: NOT approved)* | Collections, Arrears (2) | **Denied** | **Allowed** (F1 centre only) | **Denied** | **Denied** | **Denied** | **Denied** |
| 15 | **Receptionist** (`receptionist`, sec.) | Single | **Conditional** *(via seeded `clients.view` only)* | Residents (agg), OPD Queue (2) | **Denied** | **Denied** (F6 self) | **Denied** | **Denied** | **Denied** | **Denied** |
| 16 | **HR Manager** (`hr_manager`, sec.) | Global | **Denied** *(Owner confirmed: NOT approved)* | Active Staff, Pending Leave, Pending Approvals (3) | **Denied** | **Denied** (F6 self) | **Allowed** (Manage) | **Denied** | **Denied** | **Denied** |
| 17 | **Storekeeper** (`storekeeper`, sec.) | Single | **Allowed** (`inventory.manage`, no link) | Residents (agg), Low Stock, Expiring Stock (3) | **Denied** | **Denied** (F6 self) | **Denied** | Kit **Denied** / Inv **Allowed** | **Denied** | **Denied** |
| 18 | **Aftercare Coordinator** (`aftercare_coordinator`, sec.) | Multi | **Conditional** *(via seeded `clients.view` only)* | Residents (agg), Aftercare Due (2) | **Denied** | **Denied** (F6 self) | **Denied** | **Denied** | **Allowed** (Manage) | **Denied** |

---

## 9. FINAL RESPONSIVE WIREFRAMES & PERFORMANCE BASELINE

- **Desktop (`≥1280px`), Tablet (`768px–1279px`), Mobile (`<768px`):** Dark Slate (`#0F172A`) + Teal (`#0D9488`) + Amber + Red; CSS/SVG occupancy/aging/sparkline bars only; Desktop 4-KPI strip (or 2–3 for narrow roles, zero fake padding); 8/4 Management Attention + Quick Actions; Centre Performance Matrix with `POST context.centre` switch (mobile switches to per-centre cards); vertical domain panels; `shms-safe-bottom`; zero horizontal overflow.
- **Exact Phase 1.6 Live MySQL Baseline (`shms_db`, 127.0.0.1:3307, PHP 8.4, Laravel 13.45, post `view:clear` + `cache:clear`, sequential `Http\Kernel::handle(Request::create('/dashboard', 'GET'))` with `DB::enableQueryLog()`):**
  - `director@shms.local` (4 centres): **74 queries / 617.7 ms**
  - `manager@shms.local` (4 centres): **67 queries / 307.8 ms**
  - `doctor@shms.local` (multi-centre): **49 queries / 139.8 ms**
  - `sup.kigmen@shms.local` (single centre): **44 queries / 173.1 ms**
  - `accountant@shms.local` (4 centres): **27 queries / 249.6 ms**
  - `cook.kigmen@shms.local` (single centre): **27 queries / 78.7 ms**
  - *No performance gains are claimed until post-implementation re-measurement using this identical CLI procedure.*

---

## 10. FULL-SYSTEM TOP DIRECTOR OPTION A IMPACT AUDIT

### A. Changes Required for Dashboard Authorization
- `DashboardService` / `DashboardController` / `dashboard/index.blade.php`: Evaluate all Clinical sub-panels (`C1`–`C5`) and Centre Matrix `MAR` column strictly via `effectivePermissions($user)` — once Option A is active, `Top Director` automatically receives `Denied` for `C1`–`C5` and `MAR` without any special-case role code.

### B. Global Authorization Changes Required for Option A
| File & Lines | Current Code | Required Option A Change |
|---|---|---|
| [AuthorizationService.php](file:///c:/wamp64/www/sober%20system/app/Services/AuthorizationService.php#L20-L22) (`L20-22`, `L81-83`) | Hardcoded `if ($role === UserRole::TopDirector) return true;` wildcard bypass | Remove wildcard bypass so `top_director` resolves strictly from active `role_permission` grants (keeping essential `settings.*` protection in `SettingsCenterController::syncRolePermissions`) |
| [OrganizationSeeder.php](file:///c:/wamp64/www/sober%20system/database/seeders/OrganizationSeeder.php#L145) (`L145`) | `'top_director' => array_keys($permIds)` (includes all 4 `clinical.*` perms) | Exclude `clinical.doctor`, `clinical.nurse`, `clinical.psychologist`, `clinical.confidential` from `top_director` seed (and sync on `shms_db` when authorized) |
| [UserRole.php](file:///c:/wamp64/www/sober%20system/app/Enums/UserRole.php#L154-L188) (`L154-188`) | Includes `self::TopDirector` in `canAccessDoctorWorkspace()`, `canAccessNurseWorkspace()`, `canAccessPsychologistWorkspace()`, `canViewConfidentialPsychologyNotes()`, `canViewClinicalLabAndDoctorTab()` | Remove `self::TopDirector` from all 5 clinical enum capability methods |
| [TreatmentPlan.php](file:///c:/wamp64/www/sober%20system/app/Models/TreatmentPlan.php#L109) (`L109`) | Maps `UserRole::TopDirector` to `'program_manager'` ITP sign-off slot | Review: remove `TopDirector` from clinical ITP sign-off slot unless clinical secondary role assigned |
| [AlertService.php](file:///c:/wamp64/www/sober%20system/app/Services/AlertService.php#L25) (`L25, L69`) | Sends clinical suicide-risk alerts to `TopDirector` | Review: ensure clinical PHI alert body does not leak to non-clinical executive accounts |

### C. Existing Feature Tests That Must Be Updated for Option A
1. [ShmsAllPagesAuditTest.php](file:///c:/wamp64/www/sober%20system/tests/Feature/ShmsAllPagesAuditTest.php#L45-L79): Lines `45, 46, 49, 50` (`clients.show` clinical tabs `assessment`/`itp`/`doctor`/`psychology`), `53-55` (`clinical.doctor/nurse/psychologist`), and `77-79` (`RPT-08/09/10`) currently run `actingAs($director)` → must assert `403` for `director` and run `200 OK` smoke checks under `doctor@shms.local`, `nurse.mwanza@shms.local`, and `psych@shms.local`.
2. [ShmsFullSystemTest.php](file:///c:/wamp64/www/sober%20system/tests/Feature/ShmsFullSystemTest.php#L152): Line `152` (`director` viewing `clinical.psychologist` confidential notes), `348-350` (`director` opening clinical workspaces), and `363` (`director` opening `RPT-08/09/10`) → must switch clinical assertions to `doctor`/`nurse`/`psych` and assert `403` for `director`.
3. [NavigationArchitectureTest.php](file:///c:/wamp64/www/sober%20system/tests/Feature/NavigationArchitectureTest.php#L42-L47): Line `42` (`assertCount(9, $directorNav['domains'])`) and `L47` (`top_director` expected domains) → update to **8** operational domains (excluding `clinical_recovery`) + `settings_governance`, and verify attaching a secondary clinical role restores `clinical_recovery`.

### D. Routes & Features That Will Intentionally Return HTTP `403` for `Top Director` (Without Clinical Secondary Role)
- **Clinical Workspaces:** `GET/POST /clinical/doctor*`, `/clinical/nurse*`, `/clinical/psychologist*`
- **Client Clinical Tabs & PIMIFO Writes:** `GET /clients/{client}?tab=doctor`, `POST /clients/{client}/pimifo/*`
- **Confidential Lab Files:** `GET /files/labs/{labRecord}` (`SecureFileController@labRecord`)
- **Clinical Reports & CSV:** `GET /reports/RPT-08`, `RPT-09`, `RPT-10` and `GET /reports/RPT-08..10/csv`
- **Navigation:** `Clinical & Recovery` domain cleanly hidden in `NavigationRegistry` for non-clinical `Top Director`.
- **Unaffected (Preserved `200 OK`):** `Dashboard`, `Client Management` (`reception`, `admissions`, `clients`), `House Operations`, `Aftercare`, `Kitchen & Meals`, `Inventory & Facilities`, `Finance & Cashier`, `Human Resources`, `Reports Hub` (`RPT-01..07`, `RPT-11..20`), and all `Settings & Governance` routes (`settings.center*`, `settings.index`, `admin.users`, `admin.audit`).

---

## 11. FINAL GATE SUMMARY & IMPLEMENTATION SEQUENCE

### 1. Remaining Authorization Contradictions
- **Zero contradictions remain inside this Dashboard Design Specification.**
- **Existing Codebase Contradictions to Fix in Phase 2 (Tracked Below):** `AuthorizationService` TopDirector wildcard bypass; `canAccessMaintenance()` Cook role-name shortcut; `User::isGlobalRole()` enum-based scope check; `ReportHubController` not checking `reports.executive`; `MaintenanceAndExpenseController` `>300k` `canEditStaffAndRoles()` check; `InventoryAndKitchenController` stock-take using `finance.requisitions.approve`; `BillingController::decideAdjustment` missing `pending`/SoD check.

### 2. Verified vs. Unverified Permission Mappings
- **Verified (34 of 35 DB slugs actively enforced or mapped cleanly):** All Client, Clinical (`clinical.doctor`, `clinical.nurse`, `clinical.psychologist`, `clinical.confidential`), Operations, Aftercare, Finance (`finance.billing`, `finance.approve`, `finance.requisitions.endorse`, `finance.requisitions.approve`), Kitchen, Inventory, HR (`hr.view`, `hr.manage`), `reports.parent`, and all 13 `settings.*` slugs.
- **Unverified / Unwired (1 DB slug + 5 missing slugs):** `reports.executive` (seeded in DB but **never checked** in `ReportHubController`); missing `finance.reports`, `inventory.approve`, `maintenance.view`, `requisitions.view`, `clinical.itp`.

### 3. Final Design Freeze Verdict
- **VERDICT: DESIGN FROZEN — READY FOR PHASE 2 AUTHORIZATION.**  
  All security reconciliations, 18-role permission projections, privacy guardrails, wireframes, Top Director Option A full-system impact inventory, and repeatable MySQL performance baseline are verified and frozen. **Phase 2 remains NOT AUTHORIZED until explicit Owner approval.**

### 4. Exact Phase 2 Implementation Sequence & Dependencies (Upon Owner Approval)
1. **Stage 2.0 (Pre-Requisite — Option A Global Auth):** Remove `TopDirector` wildcard bypass in `AuthorizationService.php`, remove clinical methods from `UserRole.php` for `TopDirector`, update `OrganizationSeeder.php` (and sync `top_director` in `role_permission` upon approval), and update affected clinical assertions in `ShmsAllPagesAuditTest`, `ShmsFullSystemTest`, and `NavigationArchitectureTest`.
2. **Stage 2.1 (Data & Scope Layer):** Build `app/Services/DashboardService.php` with ANSI-SQL grouped aggregates, active-admission filter on C3, strict lazy permission gating (F5 hidden, F6 self-only, 5-perm Active Residents, independent Matrix columns & Recent Activity streams), and SQL centre scoping in `AccountabilityService.php`.
3. **Stage 2.2 (Bilingual Keys & Modular Blade UI):** Add EN/SW keys to `lang/{en,sw}/shms.php`, implement `resources/views/dashboard/partials/*` and redesigned `dashboard/index.blade.php` (Dark Slate + Teal, CSS/SVG visuals, 4-KPI executive row, `POST context.centre` drill-down, mobile per-centre cards).
4. **Stage 2.3 (Verification & Performance Gate):** Add `tests/Feature/DashboardRedesignTest.php`, run Pint + Vite build + full PHPUnit suite, and re-run the exact Phase 1.6 6-role MySQL baseline script to verify measured query-count & latency improvements.
