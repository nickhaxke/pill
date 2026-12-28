# SHMS — MASTER SYSTEM-WIDE FORENSIC AUDIT

**Institution:** Pillimissanah Foundation (PIMIFO), Tanzania  
**System:** Sober House Management System (SHMS)  
**Audit Date:** 25 December 2026  
**Audit Mode:** STRICTLY READ-ONLY (Zero source code edits, zero DB writes, zero migrations, zero Git mutations)  
**Verified Baseline Commit:** `a56e7f5e5233f144c7f55da333377e0fdc26b56d` (`a56e7f5`) on branch `main`  
**Automated Test Baseline:** `78 / 78 passed`, `2,267 assertions` (`vendor/bin/phpunit` on SQLite `:memory:`)  
**Live Database Inspected:** `shms_db` (MariaDB 11.5 / MySQL protocol on `127.0.0.1:3307`, `76` InnoDB tables, `255` foreign keys)

---

## 1. Executive System Snapshot

| Dimension | Verified Live Measurement |
|---|---|
| **Stack** | Laravel `13.45.0`, PHP `8.4.0`, Blade SSR + Tailwind CSS v4 + Vanilla JS, MariaDB/MySQL (`shms_db`), SQLite `:memory:` for PHPUnit. Zero external frontend frameworks, zero PDF/SMS/WhatsApp/payment SDKs. |
| **Codebase Scale** | `23` HTTP controllers, `11` domain services, `65` Eloquent models, `186` registered HTTP routes, `21` migrations, `15` feature test suites (`78` tests). |
| **Live Database (`shms_db`)** | `76` tables: `4` centres, `420` beds, `410` clients, `388` admissions (`348` active), `1` residential intake, `22` legacy OPD visits, `80` PIMIFO assessments, `80` ITPs, `645` invoices, `723` payments, `58` inventory items, `827` audit logs, `18` roles, `39` permissions, `149` role-permission links, `15` user-role rows. |
| **Unexercised Live Tables (`0` rows)** | `aftercare_followups`, `hr_attendances`, `hr_leave_requests`, `hr_payroll_runs`, `hr_payroll_items`, `stock_takes`, `stock_transfers`, `payment_refunds`, `client_caution_deposits`, `expense_retirements`, `report_dispatch_logs`, `centre_settings`, `centre_tariffs`, `centre_transfers`. |
| **Git Hygiene** | `78` uncommitted modified/untracked files from earlier sprints sit on `main` alongside committed Phases 2A (`7fe0085`), 2A.1 (`ebf0ac9`), and Remediation (`a56e7f5`). |
| **Architectural Diagnosis** | **Do NOT rewrite.** SHMS has a sound Laravel MVC + Service + Blade foundation and strong Phase 2A/2A.1 clinical privacy controls. Its core structural defect is a **split-brain coexistence** between newer controlled workflows (`ResidentialIntakeService`, `CashierService`, `SettingsCenterController`, `ApprovalInboxController`, DB RBAC) and legacy bypass paths (`AdmissionController@store` direct entry, `BillingController`, `SettingsController`, `ReceptionController@storeWalkIn`, `User::roleEnum()`) that remain routed and linked in the UI. |

---

## 2. Classification Legend

- **Severity:** `CRITICAL` (immediate security/privacy/data-integrity/financial danger) | `HIGH` (major workflow or architectural defect) | `MEDIUM` (important functional or usability issue) | `LOW` (minor improvement) | `ENHANCEMENT` (future optimization)
- **Verification State:** `Implemented & Verified` | `Implemented (Not Fully Verified)` | `Partially Implemented` | `Broken` | `Duplicated` | `Not Implemented` | `Requires Owner Decision`

---

## 3. Master System Findings Register (Areas A–K)

### Area A — Architecture, Technical Foundation & Database Quality

#### `AUD-001` | Architecture / Database | **CRITICAL**
- **Description:** Live `shms_db` has active bed-occupancy corruption (`35` beds marked `occupied` with NO active admission, plus `bed_id=22` double-booked by `2` simultaneous active admissions) and lacks DB-level uniqueness constraints on active occupancy and financial ledgers.
- **Evidence:** Live `shms_db` query (`rooms_beds` vs `admissions`): `KIG-VIP` (`105` occupied beds vs `86` active admissions), `KIG-ME` (`105` occupied vs `89` active), `KIG-KE` (`86` occupied vs `87` active — `bed_id=22` has `2` active admissions). Migrations `2026_12_07_200002` & `2026_12_24_100001` lack unique constraints on `client_payments(payment_method, reference_no)`, `client_billing_agreements(admission_intake_id)`, and `client_caution_deposits(admission_intake_id)`.
- **Operational Impact:** Phantom occupied beds artificially block admissions (KIG-VIP and KIG-ME appear 100% full despite 35 empty beds); double-booked bed assigns two residents to one bed; duplicate agreements/payments can occur under concurrent requests.
- **Security / Privacy Impact:** Financial integrity risk (duplicate M-Pesa/Bank reference replay under race condition).
- **Recommended Correction:** Run an audited data-reconciliation script/migration to align `rooms_beds.status` with `admissions.admission_status='active'`, resolve `bed_id=22`, and add uniqueness indexes + transactional `lockForUpdate()` guards.
- **Dependencies:** Off-host full `shms_db` backup verified before any DB change.
- **Verification Method:** Live DB integrity query returns `occupied_beds_without_active_admission=0` and `double_booked_beds=0`; PHPUnit concurrency/uniqueness tests pass.

#### `AUD-002` | Database Integrity | **CRITICAL**
- **Description:** `86` of `255` foreign keys in `shms_db` still enforce `ON DELETE CASCADE`, including clinical (`client_assessments`, `client_belongings`, `behavior_incidents`), financial (`client_bill_items`, `bill_adjustments`, `client_billing_agreements`), admission (`admissions.client_id`, `centre_transfers`), and aftercare (`aftercare_followups`) tables.
- **Evidence:** Live `information_schema.REFERENTIAL_CONSTRAINTS` on `shms_db`: `CASCADE=86`, `RESTRICT=29`, `SET NULL=140`.
- **Operational Impact:** Any hard delete of a `client`, `admission`, `centre`, or `invoice` silently destroys historical clinical, billing, and statutory records.
- **Security / Privacy Impact:** Violates medical and financial record retention and audit traceability.
- **Recommended Correction:** Migrate clinical, financial, admission, and aftercare parent FKs from `CASCADE` to `RESTRICT` and add model-level immutability guards on `AuditLog` and finalized clinical/financial ledgers (Phase 2B).
- **Dependencies:** Full off-host backup (`shms_db_pre_phase2b_full.sql`).
- **Verification Method:** Schema FK audit query confirms `0` `ON DELETE CASCADE` on clinical/financial/admission tables; PHPUnit deletion-block tests pass.

#### `AUD-003` | Architecture / RBAC | **HIGH**
- **Description:** `User::isGlobalRole()` and `User::accessibleCentreIds()` still derive centre scope from legacy `users.role_key` enum instead of active DB `roles.scope_mode`, and `AlertService::notifyLeadershipAndCentreHead()` queries hardcoded `users.role_key` strings.
- **Evidence:** `app/Models/User.php:135-169`; `app/Services/AlertService.php:14-48`; `database/seeders/OrganizationSeeder.php:129-136` (new DB roles `hr_manager`, `centre_manager`, `storekeeper`, `aftercare_coordinator` fall back to `UserRole::AssistantSupervisor` in `roleEnum()`!).
- **Operational Impact:** Global DB roles like `hr_manager` lose global scope in `User::accessibleCentreIds()`; `centre_manager` never receives missing-client, contraband, critical-incident, low-stock, or relapse alerts; changing a user's roles in Settings Center desyncs `users.role_key` from `user_role`.
- **Security / Privacy Impact:** Scope drift and missed critical safety notifications.
- **Recommended Correction:** Derive `isGlobalRole()` / `accessibleCentreIds()` from active `user_role -> roles.scope_mode` and route `AlertService` notifications strictly by DB permissions.
- **Dependencies:** None (pure service/model refactor, no schema migration required).
- **Verification Method:** PHPUnit tests for `hr_manager`, `centre_manager`, and custom roles verify scope resolution and alert delivery.

#### `AUD-004` | Architecture / Maintainability | **HIGH**
- **Description:** God-classes and duplicated business engines (`ReceptionController.php` `1,186` lines, `ResidentialIntakeService.php` `1,274` lines, `DashboardService.php` `938` lines, `ClinicalController.php` `844` lines, `ClientController.php` `814` lines, `CashierController.php` `805` lines) coexist with legacy duplicate controllers (`BillingController`, `SettingsController`, legacy OPD methods in `ReceptionController`).
- **Evidence:** File line counts + `routes/web.php:68-69, 136-185, 220-252`.
- **Operational Impact:** Bug fixes applied to new services (`CashierService`, `SettingsCenterController`, `ResidentialIntakeService`) leave identical defects live in legacy routes.
- **Security / Privacy Impact:** Legacy routes act as active bypasses for newer RBAC/SoD controls.
- **Recommended Correction:** Consolidate onto one canonical path per domain (retire legacy OPD, legacy Billing payment/shift/receipt routes, and legacy `/settings`) before adding new modules.
- **Dependencies:** Phased consolidation plan (Phases 3, 4, 8).
- **Verification Method:** Zero duplicate payment/shift/settings routes; regression tests verify canonical routes only.

#### `AUD-005` | Architecture / File Storage | **MEDIUM**
- **Description:** Legacy client photo and maintenance photo remain on the unauthenticated `public` disk (`storage/app/public/`), publicly reachable through the `public/storage` symlink.
- **Evidence:** `storage/app/public/clients/f0HHZRXTpm0i9gaU9pQfDVm0PXV1KLIBlvoCiU0o.jpg` and `storage/app/public/maintenance/FBNQyq1Us2o6yLivr3t8tG1uWHtik6LFlQDr41zi.png`.
- **Operational Impact:** Low operational disruption to migrate.
- **Security / Privacy Impact:** Resident photograph exposed without authentication if URL is guessed or cached.
- **Recommended Correction:** Move existing files from `storage/app/public/` to `storage/app/private/` (`local` disk), update DB paths if needed, and verify `SecureFileController` streams them cleanly.
- **Dependencies:** Backup before file move.
- **Verification Method:** `storage/app/public/` contains only `.gitignore`; client photos stream only via authenticated `files.client.photo`.

#### `AUD-006` | Architecture / Operations | **MEDIUM**
- **Description:** Zero background scheduled tasks or queue workers exist (`routes/console.php` contains only stock `inspire`), and `docs/design/sobber-house/reception-opd-redesign/PHASE-1.2-FINAL-RESIDENTIAL-ARCHITECTURE.md` is corrupted (`2` bytes: `si`).
- **Evidence:** `routes/console.php:1-8`; `PHASE-1.2-FINAL-RESIDENTIAL-ARCHITECTURE.md`.
- **Operational Impact:** No automated 72h Marejesho overdue checks, expiry warnings, monthly billing reminders, or automated DB backups.
- **Security / Privacy Impact:** Manual backup dependency increases data-loss risk.
- **Recommended Correction:** Register scheduled Artisan commands in `routes/console.php` (Phase 9) and restore/replace corrupted design doc if needed.
- **Dependencies:** Phase 9 production readiness.
- **Verification Method:** `php artisan schedule:list` displays active operational jobs.

---

### Area B — Authentication, RBAC & Security (Verified Baseline `a56e7f5` + Wider System Findings)

> **Verified Passing Baseline (`a56e7f5`):** Core Phase 2A/2A.1 clinical privacy firewall (`AuthorizationService`, `RPT-02`, `RPT-01` vitals, `RPT-10`, `Edit Client Drawer`, `audit_logs` clinical PHI redaction, `role_ids_submitted` full revocation, `Option A` server-side non-clinical role & Top Director guards, browser `localStorage` PHI removal) is **Implemented & Verified (`78/78` tests)**. The wider system audit below exposes **new critical/high gaps outside Phase 2A.1's scope**.

#### `AUD-007` | Security / Clinical PHI | **CRITICAL**
- **Description:** `DashboardService` clinical panels (`C1–C4`) and Matrix `MAR` column filter by `$scopedCentreIds` (`User::accessibleCentreIds()`) instead of `$authz->accessibleClinicalCentreIds($user)`.
- **Evidence:** `app/Services/DashboardService.php:58-60, 317-370, 540-560`.
- **Operational Impact:** None to fix.
- **Security / Privacy Impact:** Any global-role user (e.g., `program_manager` or `manager`) granted an explicit secondary clinical role for Centre A immediately sees High-Risk Active Clients (full names + suicide/withdrawal risk flags), MAR counts, and Missing ITP client names from Centres B, C, and D on `/dashboard` — bypassing clinical centre isolation!
- **Recommended Correction:** Scope all clinical dashboard queries strictly via `$authz->accessibleClinicalCentreIds($user)`.
- **Dependencies:** None.
- **Verification Method:** PHPUnit test: global `program_manager` + secondary `psychologist@KIG-ME` viewing `/dashboard` sees zero `MWZ-ME` high-risk client names.

#### `AUD-008` | Security / Privilege Escalation | **CRITICAL**
- **Description:** Any non-Director user holding `settings.users` can assign the `top_director` role to themselves or another user, reset the `top_director`'s password, or deactivate the `top_director` account.
- **Evidence:** `app/Http/Controllers/SettingsCenterController.php:588-661`; `app/Http/Controllers/GovernanceController.php:65-298`.
- **Operational Impact:** Full administrative takeover risk if `settings.users` is delegated (e.g., to Manager or HR).
- **Security / Privacy Impact:** Vertical privilege escalation to highest governance role.
- **Recommended Correction:** Restrict assigning/modifying/deactivating/resetting `top_director` accounts strictly to actors who themselves hold `top_director` (or `settings.roles` + explicit guard).
- **Dependencies:** None.
- **Verification Method:** PHPUnit test proves non-Director `settings.users` actor gets `403` when assigning `top_director`, updating `top_director`, or resetting `top_director` password.

#### `AUD-009` | Security / Privilege Escalation | **CRITICAL**
- **Description:** Legacy `SettingsController::updatePolicies()` allows any user with ANY ONE of `settings.general`, `settings.centres`, or `settings.finance` to overwrite ALL `AppSetting` rows (including `security_*`, `clinical_*`, `hr_*`) and inject unvalidated negative `centre_tariffs` prices.
- **Evidence:** `app/Http/Controllers/SettingsController.php:214-260, 283-291`.
- **Operational Impact:** Accidental boolean wipe (`value_type='bool'` missing from POST flips to `'0'`) and negative tariff corruption.
- **Security / Privacy Impact:** Horizontal/vertical settings privilege escalation across unrelated domains.
- **Recommended Correction:** Enforce per-category permissions + `numeric|min:0` validation immediately (Phase 1), then retire `/settings` policies/tariffs into `/settings/center` (Phase 8).
- **Dependencies:** None.
- **Verification Method:** PHPUnit test verifies `settings.centres`-only user gets `403` modifying security/finance policies and negative tariff prices fail validation (`422`).

#### `AUD-010` | Security / Reports | **CRITICAL**
- **Description:** `ReportHubController::exportCsv()` lacks permission checks for codes outside `RPT-08..14,16,19,20` — ANY authenticated user (including `Cashier` and `HR Manager`, explicitly denied Active Residents under the frozen Dashboard Spec) can download all accessible centres' Active Residents & Bed Capacity via `GET /reports/RPT-02/csv` (or any arbitrary code). Additionally, `CashierController::exportReportsCsv()` lacks CSV formula-injection neutralization and audit logging.
- **Evidence:** `app/Http/Controllers/ReportHubController.php:251-355` (fallback `else` branch at lines 348-352); `app/Http/Controllers/CashierController.php:765-805`.
- **Operational Impact:** Unauthorized data export and Excel/Calc formula-injection hazard (`=CMD|...`) in downloaded Cashier CSVs.
- **Security / Privacy Impact:** Policy breach (Active Residents leak to Cashier/HR) + CSV injection + missing export audit trail.
- **Recommended Correction:** Strict allowlist of exportable report codes in `ReportHubController::exportCsv()` (`abort(404)` on unsupported codes, enforce exact permission per code); add `$safeCsv` formula neutralization + `AuditLogger::record()` to `CashierController::exportReportsCsv()`.
- **Dependencies:** None.
- **Verification Method:** PHPUnit tests verify `Cashier`/`HR` get `403/404` on `/reports/RPT-02/csv` and `/reports/FOO/csv`, and `=SUM(A1)` client names are prefixed with `'` in Cashier CSV.

#### `AUD-011` | Security / Legacy RBAC SoD Bypasses | **CRITICAL**
- **Description:** Legacy `roleEnum()` checks still control authorization and **bypass Separation of Duties (SoD)** across 5 non-clinical controllers (`BillingController`, `MaintenanceAndExpenseController`, `ReceptionController`, `OperationsController`, `InventoryAndKitchenController`) plus `EnsureRoleMiddleware`.
- **Evidence:**
  - `BillingController.php:540` (self-verify cashier shift via `!canEditStaffAndRoles()`).
  - `MaintenanceAndExpenseController.php:369, 393, 505` (self-approve/disburse requisition, manager limit override, self-verify Marejesho).
  - `ReceptionController.php:749` (legacy OPD zero-fee waiver) + `lines 1066-1079` (self-approved `BillAdjustment`).
  - `OperationsController.php:83, 493, 526, 535` (roll-call override, visitor write, probation override — disagrees with Blade `hasPermission`).
  - `InventoryAndKitchenController.php:138, 236, 278, 327, 363, 365, 430, 486` (store silos, stock-take auto-approve, transfer guard).
  - `EnsureRoleMiddleware.php:16`.
- **Operational Impact:** Multi-role or custom-role staff (e.g., `centre_manager` with `operations.override`) get unexpected `403` errors while stripped legacy accounts retain bypasses.
- **Security / Privacy Impact:** Active SoD bypasses on cash shifts, expense disbursements, Marejesho verification, and fee waivers.
- **Recommended Correction:** Replace every remaining `roleEnum()` authorization/SoD check with `AuthorizationService` DB permission checks and `violatesSeparationOfDuties()`.
- **Dependencies:** None.
- **Verification Method:** Recursive grep confirms `0` `roleEnum()` authorization calls in `app/Http/Controllers/`; PHPUnit SoD tests pass for all actors including `top_director`.

#### `AUD-012` | Security / HR & Inventory Authorization | **CRITICAL**
- **Description:** Multiple broken authorization guards exist in HR, Inventory, and Maintenance:
  1. `HrController::storeAttendance()` (`HrController.php:84`) checks read-only `hr.view` instead of `hr.manage`.
  2. `HrController::storeLeave()` (`HrController.php:129`) has **ZERO permission check** and no centre check on `user_id` (`lines 141-143`).
  3. `InventoryAndKitchenController::dispatchTransfer()` (`lines 431-436`) has a boolean tautology letting `Cook`/`Nurse` dispatch any store category, and allows single-centre users to dispatch HQ global (`centre_id=null`) stock (`lines 446-449`).
  4. `MaintenanceAndExpenseController::storeRequisition()` (`lines 277, 294-296`) does not verify `maintenance_ticket_id` belongs to `$centreId`, allowing cross-centre ticket hijacking/closure.
- **Evidence:** Exact lines cited above.
- **Operational Impact:** Read-only HR viewers can corrupt attendance; Cooks/Nurses can dispatch pharmacy/kitchen transfers cross-store; cross-centre tickets can be mutated.
- **Security / Privacy Impact:** Broken access control + cross-centre IDOR.
- **Recommended Correction:** Fix all 4 guards in Phase 1 immediately.
- **Dependencies:** None.
- **Verification Method:** Dedicated PHPUnit authorization & cross-centre IDOR tests for HR, Inventory transfers, and Maintenance tickets.

#### `AUD-013` | Security / Minor Data Leaks | **MEDIUM**
- **Description:** Residual non-chart privacy leaks across Reports, Client Index, and HR:
  1. `RPT-03` Clearance Cert (`ReportHubController::clientClearanceCert`, `client-document.blade.php:309-317`) exposes `$admission->intake_notes` and exact financial `outstandingBalance()` to ANY `clients.view` user (Receptionist, Nurse, Counsellor, Aftercare).
  2. `RPT-01` Parent Report (`ParentReportController.php:33`) exposes full fee summary to non-billing `reports.parent` holders (`Program Manager`, `Centre Manager`).
  3. `ClientController::index()` (`ClientController.php:111-116`) allows `?substance=` filtering for non-clinical `clients.view` users (side-channel inference of substance history).
  4. `hr/index.blade.php:39, 71` displays employee `base_salary` to read-only `hr.view` users.
  5. `ReportHubController::index()` (`hub.blade.php:30-76`) exposes DCEA Active Residents counts to `Cashier`/`Cook` and HQ Expense Disbursed/Retired totals to `Cashier`.
- **Evidence:** Exact lines cited above.
- **Operational Impact:** Minimal functional change needed.
- **Security / Privacy Impact:** Financial and clinical-adjacent data exposure violating minimum-necessary principle.
- **Recommended Correction:** Gate financial blocks on `finance.billing`, restrict `?substance=` filter to `$canClinical`, gate `base_salary` on `hr.manage`, and gate `reports/hub.blade.php` KPI cards by permission.
- **Dependencies:** Owner decision on `RPT-01`/`RPT-03` financial visibility (`DEC-04`).
- **Verification Method:** PHPUnit visibility assertions for Cashier, Receptionist, Nurse, Aftercare, and `hr.view` roles.

---

### Area C — Reception & Admissions

#### `AUD-014` | Reception & Admissions | **CRITICAL**
- **Description:** `AdmissionController::store()` only enforces `assertReadyForBedAssignment()` when `admission_intake_id` is supplied. Omitting `admission_intake_id` (or using legacy `opd_id`) bypasses Reception, Doctor Section R clearance, Management approval, Cashier financial clearance, and NIDA duplicate checks — and `clients/show.blade.php:111` actively exposes a `+ Admit to Bed` button without `intake_id`.
- **Evidence:** `app/Http/Controllers/AdmissionController.php:225-307`; `resources/views/admissions/create.blade.php:114-242`; `resources/views/clients/show.blade.php:110-113`.
- **Operational Impact:** Complete circumvention of clinical and financial admission controls.
- **Security / Privacy Impact:** Unscreened/unpaid residents can be placed into beds without medical clearance or approval audit trail.
- **Recommended Correction:** Require a valid `admission_intake_id` passing `assertReadyForBedAssignment()` for all residential bed allocations; retire direct/OPD admission bypass.
- **Dependencies:** Phase 3 (Core Admission Lifecycle).
- **Verification Method:** PHPUnit test confirms `POST /admissions` without `admission_intake_id` (or with uncleared intake) returns `422`/`403`.

#### `AUD-015` | Reception & Admissions / Finance | **CRITICAL**
- **Description:** Automatic **double-billing** when completing residential intake bed allocation: `admissions/create.blade.php:341` leaves `generate_initial_bill` checked by default even for Cashier-cleared intakes. Submitting creates a duplicate `ClientBillingAgreement`, posts a second `TRF-KIT01`, and posts a second Monthly Residential Care invoice (because `BillingService` checks `source_type='admission_cycle'` while Cashier posted `'residential_stay'`).
- **Evidence:** `resources/views/admissions/create.blade.php:340-348`; `app/Http/Controllers/AdmissionController.php:367, 414-480`; `app/Services/ResidentialIntakeService.php:859-921`; `app/Services/BillingService.php:60-66`.
- **Operational Impact:** Every resident admitted through the approved Reception → Clinical → Cashier → Bed workflow is immediately double-billed for kit and first month's stay!
- **Security / Privacy Impact:** Financial reporting distortion and resident overcharging.
- **Recommended Correction:** Strip Step 1 duplicate demographics/allergies, Step 2 HIV/Hep-B/TB clinical screening, and Step 3 billing/fees from `admissions.create` for residential intakes — making `admissions.create` strictly bed allocation + contract sign-off + belongings custody.
- **Dependencies:** `AUD-014` (Phase 3).
- **Verification Method:** End-to-end test: Reception → Doctor → Approval → Cashier setup/pay → Bed allocation results in exactly `1` billing agreement, `1` kit charge, `1` first-month stay invoice, and `1` caution deposit.

#### `AUD-016` | Reception & Admissions | **CRITICAL**
- **Description:** Inverted Admission Approval state machine & orphaned Stage 5A (`recommendIntake`): Doctor clearance (`ResidentialIntakeService.php:487-494`) transitions straight to `STAGE_APPROVED_AWAITING_FINANCE` **before** management records a decision (`decided_at` is null). Both Cashier and Approval Inbox pull the same stage simultaneously, and `POST /reception/intakes/{intake}/recommend` has zero UI triggers, neutering SoD.
- **Evidence:** `app/Services/ResidentialIntakeService.php:487-494, 573-616, 723-725`; `app/Http/Controllers/ApprovalInboxController.php:29-42`; `app/Http/Controllers/CashierController.php:100-112, 314`.
- **Operational Impact:** Cashier bills/collects for unapproved admissions; Approval Inbox and Cashier race each other; staff are confused about whose turn is next.
- **Security / Privacy Impact:** Governance sequence inversion + ineffective recommendation SoD.
- **Recommended Correction:** Enforce one deterministic sequence: Doctor Cleared → `STAGE_AWAITING_ADMISSION_APPROVAL` (or Cashier first if Owner chooses) → explicit Decision → `STAGE_READY_FOR_BED`; wire or formally retire Stage 5A `recommendIntake`.
- **Dependencies:** Owner decision `DEC-01` (exact sequence: Approval before Cashier vs Cashier before Approval, and whether Stage 5A Recommendation is kept or retired).
- **Verification Method:** PHPUnit state-machine test asserts exact sequential stage transitions and blocks out-of-order Cashier/Bed actions.

#### `AUD-017` | Reception & Admissions | **HIGH**
- **Description:** Reception Arrival UI omits `emergency_contact_*` and separate `sponsor_*` inputs (despite backend support), cross-centre returning clients hit a NIDA deadlock, Stage 8 Onboarding (`admissions.onboard`) has zero UI, and post-handover `triggerEmergency` has no UI button on `reception/show.blade.php`.
- **Evidence:** `resources/views/reception/index.blade.php:395-434`; `app/Http/Controllers/ReceptionController.php:215-221, 1166-1180`; `app/Services/ResidentialIntakeService.php:100-131, 176-226, 1149-1163`; `resources/views/reception/show.blade.php`.
- **Operational Impact:** Adult self-referrals have no emergency contact recorded; sponsors must be re-entered; clients returning to a different centre (e.g., KIG-ME → MWZ-ME) cannot be registered; Stage 8 onboarding can never be completed.
- **Security / Privacy Impact:** Cross-centre identity search must expose only minimal match confirmation (name + code + last centre, zero clinical PHI).
- **Recommended Correction:** Add emergency contact & sponsor inputs to Reception Arrival; support controlled minimal cross-centre client identity reuse; add Stage 8 Onboarding UI on Client 360 and emergency trigger button on `reception/show.blade.php`.
- **Dependencies:** Phase 3.
- **Verification Method:** PHPUnit + UI verification of self-referral emergency contact, cross-centre returning client intake, and Stage 8 onboarding.

---

### Area D — Clinical Department

#### `AUD-018` | Clinical / Reception Handover | **HIGH**
- **Description:** Pre-admission clinical workflow is broken: `ClinicalController@doctor` and `@nurse` ignore `?intake_id=` notification links; `storeVitals`, `storeConsultation`, and `storeLabRecord` reject residential intakes (they accept only `admission_id` or legacy `opd_consultation_id`); Nurse external referral selection never triggers `STAGE_EXTERNAL_REFERRAL`; and `ResidentialIntakeService` clinical methods use `$scope->assertCanAccessCentre()` instead of `$authz->assertClinicalCentreScope()`.
- **Evidence:** `app/Http/Controllers/ClinicalController.php:82-93, 201-203, 246-248, 554-565`; `resources/views/clinical/nurse.blade.php:64-68`; `app/Services/ResidentialIntakeService.php:375, 427, 470`.
- **Operational Impact:** Doctors and Nurses cannot record Day-1 vitals, consultations, or lab orders against a new residential arrival before bed allocation, forcing them back into legacy OPD or unlinked records.
- **Security / Privacy Impact:** Global-role clinicians on `ResidentialIntakeService` bypass `assertClinicalCentreScope()`.
- **Recommended Correction:** Introduce canonical episode linking (`admission_intake_id` on pre-admission clinical records backfilled to `admission_id` on bed allocation), fix `?intake_id=` selection and Nurse external referral transition, and switch to `assertClinicalCentreScope()` (Phases 2 & 5).
- **Dependencies:** Phase 2 (Episode Identity Schema).
- **Verification Method:** PHPUnit end-to-end test: Reception handover → Nurse Day-1 vitals → Doctor Day-1 consultation/lab/Section R → Bed allocation preserves all pre-admission records linked to the new Admission.

#### `AUD-019` | Clinical Architecture | **HIGH**
- **Description:** Clinical department remains fragmented across legacy OPD + Residential Intake + 8-tab Client 360 (`assessment`, `itp`, `doctor`, `vitals`, `psychology`), with overlapping Section R clearance paths (`ClientPimifoController` vs `ClinicalController::doctorClearIntake`), fixed 3-slot prescriptions (`freq_morning/afternoon/evening`), no MAR dose-correction stock reconciliation, no governed Break-Glass activation workflow, no referral return/cancellation tracking, and no formal AMA/absconded clinical closure workflow.
- **Evidence:** Previously audited in `doctor_phase1_3_implementation_gate.md` & `doctor_department_discovery_and_direction.md`; live code in `ClinicalController.php`, `ClientPimifoController.php`, `resources/views/clinical/{doctor,nurse,psychologist}.blade.php`.
- **Operational Impact:** Clinicians juggle hospital-style duplicated screens rather than a clean residential sober-house clinical flow; returning clients risk overwriting assessment/ITP state without strict episode scoping.
- **Security / Privacy Impact:** `clinical.confidential.break_glass` permission exists as a safe boundary (`0` read paths) awaiting governed activation table/audit workflow.
- **Recommended Correction:** Execute the already-architected Doctor Department simplification incrementally (Phase 2 schema + Phase 5 clinical workflows: single authoritative Section R, 4-tab Doctor workspace, episode-scoped assessments/ITPs, flexible Rx + MAR reconciliation, governed Break-Glass, AMA/referral lifecycle).
- **Dependencies:** Phase 2 (Schema) + Owner confirmation of remaining clinical protocol decisions (`DEC-02`, `DEC-03`).
- **Verification Method:** Full clinical lifecycle PHPUnit suite covering Day-1 clearance, returning resident episode preservation, MAR idempotency, Break-Glass audit, and AMA discharge.

#### `AUD-020` | Clinical / Reports Privacy | **MEDIUM**
- **Description:** `RPT-08` (Nurse MAR) and `RPT-09` (Doctor Labs/HIV/TB register) use broad `canViewClinicalChart`, allowing Addiction Counsellors to view Doctor HIV/Hep-B/TB lab summaries and Nurse MAR logs.
- **Evidence:** `app/Http/Controllers/ReportHubController.php:123-128`.
- **Operational Impact:** None.
- **Security / Privacy Impact:** Weakens inter-clinical minimum-necessary separation between Counsellor, Nurse, and Doctor.
- **Recommended Correction:** Scope `RPT-08` to `clinical.doctor|clinical.nurse` and `RPT-09` to `clinical.doctor|clinical.nurse` (keep `RPT-10` non-confidential recovery summary for clinical team).
- **Dependencies:** Owner decision `DEC-04`.
- **Verification Method:** PHPUnit test asserts Counsellor gets `403` on `RPT-09` lab register while retaining `RPT-10`.

---

### Area E — Residential Operations & Kitchen

#### `AUD-021` | Residential Operations | **HIGH**
- **Description:** Multiple operational bugs in `OperationsController` corrupt daily data:
  1. **Session drawer centre-switch corruption:** Switching `centre_id` inside the "Log New Session" drawer submits old-centre resident checkboxes against the new centre, marking **every resident in the new centre absent** (`sessions.blade.php:111-118, 165-182`; `OperationsController.php:217-229`).
  2. **Broken 24-hour lock:** `isRollDateLocked()` (`OperationsController.php:581-593`) locks at midnight (`$rollDate < today()`) instead of 24 hours; `roll_date` accepts future dates; `storeHandover()` has zero lock/verification (`verified_by`/`verified_at` unused).
  3. **Non-atomic incident writes & invisible attachments:** `storeIncident()` creates `MaintenanceTicket`, `BehaviorIncident`, and damage billing outside `DB::transaction()`, and `incidents.blade.php` never displays uploaded photos, damage fees, or linked tickets.
  4. **Overdue overnight home passes ignored:** `visitors.blade.php:70` excludes `is_overnight` passes from overdue detection; `contraband_cleared` is pre-checked by default (`line 236`); no sync to `DailyRollCall` (`authorized_leave`).
  5. **No active-admission check** on `storeRollCall()`, `storeIncident()`, or `storeVisitorPass()`.
- **Evidence:** Exact files and lines cited above.
- **Operational Impact:** False absence records, broken midnight lockouts for night supervisors, unreturned overnight residents not flagged overdue, and silent partial failures on incident billing.
- **Security / Privacy Impact:** `reviewIncident()` lacks self-review SoD; pre-checked contraband box weakens inspection compliance.
- **Recommended Correction:** Fix all 5 bugs atomically in Phase 6 (`DB::transaction`, lock semantics, active admission checks, remove drawer centre-switch mismatch, render incident photos/tickets, fix overnight overdue logic, uncheck contraband default, wire handover verification).
- **Dependencies:** Phase 1 (`roleEnum()` removal on `OperationsController`).
- **Verification Method:** PHPUnit tests for roll-call lock window, session centre validation, atomic incident creation, overnight pass overdue flagging, and handover verification.

#### `AUD-022` | Residential Operations / Missing Sober-House Controls | **MEDIUM**
- **Description:** Essential sober-house residential workflows are missing or buried:
  1. **Room Searches, Contraband Seizures & Hygiene/Safety Inspections:** Missing (no dedicated search/inspection log or contraband custody register).
  2. **Bed Board / Occupancy View in Operations:** Missing (room/bed management is buried in `/settings?tab=centres` requiring `settings.centres`; no intra-centre bed swap workflow).
  3. **House Chores / Daily Supervision Checklists:** Missing.
  4. **UI Friction:** `roll-call.blade.php:69` pops up a blocking lock confirm dialog immediately on page load for past dates; unrecorded days display `0 / N` while rows look pre-selected `Present`; search and status filters clobber each other; `incidents`/`sessions`/`handover` truncate at 15–25 rows with no pagination.
- **Evidence:** `resources/views/operations/{roll-call,sessions,incidents,handover,visitors}.blade.php`; `app/Http/Controllers/SettingsController.php:176-214`.
- **Operational Impact:** House supervisors cannot run room searches, view a visual bed board, or browse historical incidents past 25 rows.
- **Security / Privacy Impact:** Lack of structured contraband seizure audit trail.
- **Recommended Correction:** Add a clean Operations Bed Board + intra-centre bed swap, structured Room Search & Contraband Log, and fix Roll Call / pagination UX (Phase 6).
- **Dependencies:** Phase 6 + Owner confirmation on room search/inspection scope (`DEC-06`).
- **Verification Method:** Feature tests + browser check of Bed Board, Room Search log, and Roll Call filters.

#### `AUD-023` | Kitchen Operations | **MEDIUM**
- **Description:** `resources/views/kitchen/meals.blade.php:140-141` has a broken HTML `<button>` tag printing literal `data-confirm-variant="primary">` inside every meal Log/Edit button; JS references non-existent `#mealOfflineBadge` (`line 417`); no recipe/stock link or resident allergy summary for Kitchen.
- **Evidence:** `resources/views/kitchen/meals.blade.php:140-141, 417`.
- **Operational Impact:** Visibly broken UI in daily kitchen operations.
- **Security / Privacy Impact:** None (if dietary/allergy alerts are added later, must expose dietary-only tags without clinical diagnosis).
- **Recommended Correction:** Fix malformed HTML tag and dead JS selector immediately in Phase 6.
- **Dependencies:** None.
- **Verification Method:** PHPUnit view assertion confirms `data-confirm-variant="primary">` does not appear in visible button text.

---

### Area F — Cashier, Finance & Approvals

#### `AUD-024` | Cashier & Finance | **CRITICAL**
- **Description:** Duplicate live `BillingController` payment, shift, and receipt endpoints completely undermine `CashierService` financial controls:
  1. `BillingController@recordPayment` + `BillingService@recordPayment` allow off-shift payments (`cashier_shift_id=null`), **self-verify payments (`verified_by => Auth::id()`)**, mix cross-centre shifts, allow unrestricted overpayments, skip non-cash reference validation, lack `lockForUpdate()`/replay guards, and use float math.
  2. `BillingController@openShift/closeShift/verifyShift` **omit `cash_refunds` from expected cash**, silently create ghost shifts on close without open shift, allow self-verification via `roleEnum()`, and never mark payments `verified`.
  3. Two incompatible receipt views exist (`billing/receipt.blade.php` lacks DUPLICATE reprint watermark).
- **Evidence:** `app/Http/Controllers/BillingController.php:219-269, 438-555`; `app/Services/BillingService.php:185-317`; `resources/views/billing/{index,tariffs,receipt}.blade.php`; `app/Support/NavigationRegistry.php:271-334`.
- **Operational Impact:** Cash variances are wrong whenever refunds occur; cashiers can collect money off-shift and self-verify receipts; Finance sidebar confuses staff with 7 overlapping links.
- **Security / Privacy Impact:** Severe internal fraud / embezzlement risk via shift & verification bypass.
- **Recommended Correction:** Consolidate onto `CashierService` as the **single** payment, shift, and receipt engine; retire/redirect legacy `BillingController` payment/shift/receipt endpoints; keep Billing focused purely on tariffs, monthly billing cycles, billing agreements, and account statements (Phase 4).
- **Dependencies:** Phase 1 (`roleEnum()` removal) + Phase 4.
- **Verification Method:** PHPUnit tests verify zero off-shift payments, zero self-verification, exact shift expected-cash math (`opening + cash_in - cash_refunds`), and single watermarked receipt view.

#### `AUD-025` | Cashier & Finance / Caution Deposits | **HIGH**
- **Description:** `ClientCautionDeposit` has multiple lifecycle and source-of-truth defects:
  1. Partial forfeiture/refund sets status to `forfeited`/`refunded`, permanently locking the remaining held deposit balance (`CashierService.php:502, 555-566, 590-599`).
  2. `executeDepositRefund()` unconditionally deducts `cash_refunds` without accepting a payout `payment_method` (corrupting drawer cash if refunded via M-Pesa/Bank).
  3. `receiveDeposit()` skips shift centre-match, non-cash reference validation, and amount verification.
  4. **Conflicting Source of Truth:** Client Profile (`clients/show.blade.php:673-690`) and `billing/index.blade.php:141-155` read legacy `admissions.caution_money_*` columns instead of `client_caution_deposits`, displaying `unpaid` even when Cashier holds TZS 100,000!
  5. `BillingService@canDischargeClient()` ignores held caution deposits and resident pocket-money balances.
- **Evidence:** `app/Services/CashierService.php:410-611`; `app/Services/BillingService.php:319-339`; `resources/views/clients/show.blade.php:673-690`; `resources/views/billing/index.blade.php:141-155`.
- **Operational Impact:** Residents cannot receive remaining caution deposit after minor damage deductions; clients can be discharged with unreturned cash liabilities; Client Profile contradicts Cashier ledger.
- **Security / Privacy Impact:** Trust-liability accounting discrepancy.
- **Recommended Correction:** Support partial refund/forfeiture balances cleanly (`partially_settled` / remaining `held_balance`), capture payout `payment_method` + reference, enforce shift centre-match, point Client 360 & Discharge clearance exclusively to `client_caution_deposits` + pocket-money balance (Phase 4).
- **Dependencies:** Phase 4.
- **Verification Method:** PHPUnit test: hold 100k → forfeit 20k → refund remaining 80k via bank transfer → cash drawer unchanged, balance 0, Client 360 matches, discharge allowed.

#### `AUD-026` | Cashier / Refunds & Adjustments | **HIGH**
- **Description:** `CashierService::executeRefund()` does NOT call `$this->intakes->recomputeFinancialClearance()`, leaving refunded intakes stuck at `fully_paid` / `ready_for_bed`; `BillingController::approveCreditClearance()` lacks centre scope and SoD checks; `BillingController::decideAdjustment()` runs outside `DB::transaction()` without `lockForUpdate()`; neither adjustment endpoint validates `amount <= balanceDue()`; `CashierController::exportReportsCsv()` ignores `centre_id`.
- **Evidence:** `app/Services/CashierService.php:347-403`; `app/Http/Controllers/BillingController.php:285-364`; `app/Http/Controllers/CashierController.php:417-455, 574-580, 775-789`.
- **Operational Impact:** Refunded prospective resident can still be allocated a bed without paying; double-click can double-approve a waiver; credit clearance can be approved cross-centre.
- **Security / Privacy Impact:** Financial loss and cross-centre authorization gap.
- **Recommended Correction:** Recompute intake clearance on refund execution, wrap adjustment decisions in `DB::transaction()` + `lockForUpdate()`, enforce `amount <= balanceDue()`, add centre scope + SoD to credit clearance, and apply `centre_id` filter to Cashier CSV (Phase 4).
- **Dependencies:** Phase 4.
- **Verification Method:** PHPUnit test proves refunding a paid intake reverts `ready_for_bed` and blocks bed allocation.

#### `AUD-027` | Finance / Expenses, Marejesho & Approvals | **HIGH**
- **Description:** Expense Requisitions / Petty Cash Advances (*Marejesho*) and Pocket Money are completely disconnected from `CashierShift` and `ApprovalInboxController`; `approveAndDisburse()` runs its status guard outside `DB::transaction()` (double-disbursement race condition), merges approval + disbursement into a single actor, exempts global roles from the 72h overdue lock (`MaintenanceAndExpenseController.php:146, 266`), rejects PDF quote/receipt uploads (`image` validation vs `.pdf` accept), and has no rejection-reason input or disputed-retirement workflow.
- **Evidence:** `app/Http/Controllers/MaintenanceAndExpenseController.php:146, 266, 288, 343-427, 448, 455-527`; `app/Http/Controllers/ApprovalInboxController.php:1-110`; `app/Http/Controllers/BillingController.php:558-618`.
- **Operational Impact:** Petty cash outflows/change returns and pocket money never reconcile with physical cash drawers; approvers have to hunt across 4 separate pages instead of one Approval Inbox; staff cannot upload PDF supplier quotes or receipts.
- **Security / Privacy Impact:** Double-disbursement race condition + requester can self-endorse (`endorse()` lacks SoD) + single-actor approve-and-disburse.
- **Recommended Correction:** Wrap disbursement in `DB::transaction()` + `lockForUpdate()`, add SoD to `endorse()`, accept `mimes:pdf,jpg,jpeg,png`, wire Expense Requisitions & Marejesho into `/approvals` and optional Cashier Shift tracking, and add rejection reason input (Phases 1 & 4).
- **Dependencies:** Phase 1 (`roleEnum()` removal) + Phase 4.
- **Verification Method:** PHPUnit tests verify PDF uploads, SoD on endorse/approve/verify, atomic disbursement lock, and Approval Inbox display.

---

### Area G — Inventory & 4-Store Management

#### `AUD-028` | Inventory & Stores | **HIGH**
- **Description:** Core inventory accounting and FEFO controls are broken:
  1. **Weighted Average Cost Broken (`InventoryService.php:42-46`):** Overwrites `unit_avg_cost` with the latest purchase price instead of weighted average — a donation (`0` cost) or small buy corrupts valuation of all existing stock.
  2. **MySQL `NULL` FEFO Bug (`InventoryService.php:72`):** `orderBy('expiry_date')` sorts `NULL` expiry dates first in MySQL, bypassing expiry-lock detection on mixed batches; batch shortages silently finish without throwing (`lines 86-100`), desyncing `inventory_batches` from `current_stock`.
  3. **Transfers & Stock-Takes Corrupt Batches:** `dispatchTransfer()` / `receiveTransfer()` strip `batch_no` and `expiry_date` (`null, null`); `storeStockTake()` / `approveStockTake()` bypass `InventoryBatch` and `lockForUpdate()`, lack SoD, and log positive variances as negative (`abs()`).
  4. **Store Isolation & UI Bugs:** `$recentMovements` (`line 181`) leaks all 4 stores to Cooks/Nurses; `storekeeper` is locked out of the Transfer drawer (`inventory/index.blade.php:72` checks `finance.billing`!); expired-batch Write-Off passes no `batch_id`; `maintenance_spares` lacks `maintenance_issue_out`; `RPT-16`/`RPT-17` HTML bypass Cook/Nurse store lock; `reference_requisition_id` is never linked.
- **Evidence:** `app/Services/InventoryService.php:37-100`; `app/Http/Controllers/InventoryAndKitchenController.php:138-532`; `resources/views/inventory/index.blade.php:36, 72, 122, 154-160, 189, 297, 557`.
- **Operational Impact:** Inaccurate stock valuations, expired pharmacy items potentially missed or un-write-offable by batch, Storekeeper unable to transfer stock, and batch ledgers drifting from item totals.
- **Security / Privacy Impact:** Cross-store movement visibility + transfer auth tautology (`AUD-012`).
- **Recommended Correction:** Fix weighted average formula, use `ORDER BY expiry_date IS NULL, expiry_date ASC`, preserve batch/expiry on transfers, reconcile batches on stock-takes with SoD + `lockForUpdate()`, fix Storekeeper UI gate and `$recentMovements` / `RPT-16` / `RPT-17` store filters (Phases 1 & 6).
- **Dependencies:** Phase 1 (auth tautology) + Phase 6.
- **Verification Method:** PHPUnit tests verify weighted average math, `NULL`-safe FEFO expiry lock, batch-preserving transfers, stock-take variance sign & SoD, and Storekeeper transfer access.

---

### Area H — HR & Staff Management

#### `AUD-029` | HR & Staff Management | **HIGH**
- **Description:** HR module is an unexercised MVP (`0` live rows in all 4 `hr_*` tables) with broken attendance, leave, and payroll logic:
  1. **Broken Payroll Engine (`HrController.php:212-292`):** Silently assigns hardcoded `750,000` TZS fallback salary when `base_salary=0`; hardcodes flat `10%` NSSF (no PAYE/NHIF/WCF/unpaid-leave/allowances); allows duplicate monthly runs; skips global HQ staff or double-pays multi-centre staff; `approvePayroll()` immediately marks `paid` bypassing Finance; zero payslip/line-item UI.
  2. **Broken Attendance & Leave UX (`hr/index.blade.php:81-279`):** No GET date-picker to view past attendance; `check_in_time`/`check_out_time` unused; N+1 attendance saves outside `DB::transaction()`; deactivated staff appear in active lists; no leave balance/overlap checks or rejection reason; approved leave doesn't sync to attendance/payroll; hardcoded English (no Swahili i18n).
  3. **Missing HR Features:** No employee profile edit/contract/NIDA/TIN/NSSF/bank details, no shift roster templates, no performance/appraisal module, no HR reports.
- **Evidence:** `app/Http/Controllers/HrController.php:37-292`; `resources/views/hr/index.blade.php:27-279`; live `shms_db` (`0` rows in `hr_*`).
- **Operational Impact:** Payroll cannot be safely used in production for PIMIFO staff.
- **Security / Privacy Impact:** `AUD-012` (broken write guards) + `AUD-013` (`base_salary` exposed to `hr.view`).
- **Recommended Correction:** Fix security guards immediately (Phase 1); rebuild HR Attendance, Leave, and Payroll cleanly in Phase 7 (remove hardcoded fallback, enforce unique `(centre_id, payroll_month)`, add line-item breakdown/payslip/Finance disbursement handoff, wire Swahili i18n).
- **Dependencies:** Phase 1 + Owner decision on HR/Payroll scope (`DEC-07`).
- **Verification Method:** PHPUnit tests verify attendance/leave/payroll permissions, duplicate-run prevention, accurate net pay, and Finance disbursement handoff.

---

### Area I — Aftercare

#### `AUD-030` | Aftercare | **HIGH**
- **Description:** Aftercare is unexercised (`0` rows in `shms_db`), partially wired, and disconnected from Discharge and Client 360:
  1. **`complete()` endpoint completely unwired in UI:** Route `POST /aftercare/followups/{followup}/complete` (`AftercareController.php:119-147`) has zero button/modal in `aftercare/index.blade.php` — scheduled follow-ups can never be marked completed from the UI, and `complete()` fails to trigger relapse alerts!
  2. **Disconnected from Discharge & Client 360:** `AdmissionController::discharge()` sets `status='aftercare'` on graduation, but auto-creates no initial follow-up, notifies no coordinator, and ignores `clinical_aftercare_default_interval_days`; `Client` has no `aftercareFollowups()` relation and `clients/show.blade.php` has zero Aftercare tab/link.
  3. **UI & Validation Gaps:** `store()` does not verify client is `aftercare`/`discharged` (allows logging aftercare on active in-patients); form renders to `aftercare.view`-only users (`403` on submit); table hides saved `notes` and `assignee`; `$accessibleCentres`/`$staffList`/`$statusFilter` passed by controller are unused; zero Aftercare reports; hardcoded English.
  4. **Clinical PHI Firewall Status:** **VERIFIED STRONG** (`aftercare_coordinator` strictly blocked from all clinical charts, tabs, labs, and reports; only 2 minor non-chart vectors: `intake_notes` on overview timeline and `?substance=` filter on `clients.index`).
- **Evidence:** `app/Http/Controllers/AftercareController.php:24-147`; `resources/views/aftercare/index.blade.php:1-126`; `app/Http/Controllers/AdmissionController.php:625-629`.
- **Operational Impact:** Aftercare staff cannot complete scheduled follow-ups, see follow-up notes, receive discharge handoffs, or report sobriety/relapse rates.
- **Security / Privacy Impact:** PHI firewall is solid; close `?substance=` filter (`AUD-013`).
- **Recommended Correction:** Wire `complete()` UI + relapse alert, auto-schedule initial post-discharge follow-up + coordinator notification, add non-clinical Aftercare tab on Client 360 (gated by `aftercare.view`), add Re-Admission referral link to Reception, and add an Aftercare Outcomes report (Phase 7).
- **Dependencies:** Phase 7.
- **Verification Method:** PHPUnit tests verify discharge → auto-scheduled follow-up → UI completion → relapse alert + confirmed `403` on all clinical tabs for `aftercare_coordinator`.

---

### Area J — Reports & Dashboards

#### `AUD-031` | Dashboards | **HIGH**
- **Description:** Dashboard KPIs and Attention Queue suffer from stale queries, inaccurate counts, missing approval queues, and broken links:
  1. `doctor_opd_queue_count` (`DashboardService.php:317-324`) queries legacy `OpdConsultation` instead of residential `AdmissionIntake` (shows `0` while real intakes await Doctor clearance!).
  2. `high_risk_active` (`lines 340-351, 708, 801`) runs `limit(5)->get()` and displays `->count()`, silently capping the badge at `5` even if 15 residents are high risk.
  3. `totalPendingApprovals` & `attentionItems` omit 4 of 6 queues in `ApprovalInboxController` (Admission decisions, Emergency bypasses, Payment refunds, Caution deposit actions), and route finance approvals to `billing.tariffs` instead of `approvals.index` / `cashier.shifts.index`.
  4. Multi-centre meals KPI displays `12 / 3` (`meals_served_today / 3` instead of `/ (3 * centres)`); `total_arrears` & `0-30d` bucket include future not-yet-due invoices; occupancy denominators drift between Dashboard (`rooms_beds.is_active`) and Reports (`centres.bed_capacity`).
  5. Sidebar `NavigationRegistry.php:465-472` creates a `403` trap for `manager` clicking `admin.users`; breadcrumbs (`breadcrumbs.blade.php:236-243`) render raw dotted route names for `cashier.*` and `approvals.*`; `reception.reports` and `cashier.reports` are missing from sidebar.
- **Evidence:** Exact lines cited above.
- **Operational Impact:** Executives and Doctors see misleading numbers and broken links on their landing screen.
- **Security / Privacy Impact:** Combined with `AUD-007` (cross-centre clinical leak on Dashboard).
- **Recommended Correction:** Fix `AUD-007` immediately in Phase 1; repair all Dashboard KPIs, Approval Inbox integration, sidebar 403 trap, and breadcrumbs in Phase 8.
- **Dependencies:** Phase 1 (`AUD-007`) + Phase 8.
- **Verification Method:** PHPUnit `DashboardRedesignTest` expanded to assert exact multi-centre meals denominator, true un-truncated high-risk count, residential Doctor queue, Approval Inbox counts, and zero 403 sidebar links for all 18 roles.

#### `AUD-032` | Reports Hub (`RPT-01`..`RPT-20` + Standalone) | **HIGH**
- **Description:** Multiple official reports are stubs, broken, duplicated, or ignore URL filters:
  1. **`RPT-04` and `RPT-05` are identical 4-column occupancy stubs** (`ReportHubController.php:176`, `show.blade.php:155-184`) with ZERO daily operations digest or compliance scorecard metrics.
  2. **`RPT-20` (Executive DCEA)** has broken HTML DOM (`show.blade.php:642-672`: unmatched `</div>` and hides admissions when `<=50`), ignores date filters on gender/substances, filters by `created_at` instead of `admitted_at`/`paid_at`, and overstates expenses (`approved_total` instead of `actual_spent`).
  3. **`exportCsv()` ignores `centre_id`, `date_from`, `date_to`** across `RPT-12`, `RPT-16`, `RPT-19`, `RPT-20` (`show.blade.php:49` drops query params).
  4. **Missing pagination links** on `RPT-02`, `RPT-03`, `RPT-06`, `RPT-11`, `RPT-12`, `RPT-16` (`show.blade.php`) make rows past page 1 unreachable.
  5. **Wrong/mismatched permissions:** `RPT-18` (Maintenance) uses `clients.view` instead of `canAccessMaintenance()`; `RPT-14` CSV uses `finance.billing` instead of `finance.approve`; `RPT-16`/`RPT-17` HTML bypass Cook/Nurse store lock; `RPT-13` lacks `latest()` ordering and duplicates `cashier.reports`.
  6. **Siloed & broken standalone reports:** `cashier/reports.blade.php` renders ZERO detail tables despite loading 4 collections and drops `mobile_money`/`bank_transfer` payment methods; `reception/reports.blade.php` drops `$emergencyList`, `$rejectedList`, and `stage` filter with N+1 queries.
  7. **Missing Reports:** HR (attendance/leave/payroll), Aftercare outcomes/relapse, Caution Deposits & Refunds registers in Hub, real Daily Compliance Matrix, and LOS/Completion vs AMA/Absconded rates.
- **Evidence:** `app/Http/Controllers/ReportHubController.php`, `resources/views/reports/{hub,show,client-document}.blade.php`, `ReceptionController.php:571-642`, `CashierController.php:688-805`.
- **Operational Impact:** Leadership cannot trust DCEA/arrears/daily compliance numbers or export filtered reports.
- **Security / Privacy Impact:** `AUD-010` (unprotected CSV fallback + Cashier CSV injection) + `AUD-013` (Hub KPI leaks + `RPT-03` leaks).
- **Recommended Correction:** Fix security bugs (`AUD-010`) in Phase 1; rebuild `RPT-04`/`RPT-05`, fix `RPT-20`/filters/pagination/permissions, and unify `reception.reports` + `cashier.reports` into the Hub in Phase 8.
- **Dependencies:** Phase 1 + Phase 8 + Owner decision `DEC-04`.
- **Verification Method:** Automated tests for all 20 reports asserting exact permissions, filtered CSV output, pagination, and zero DOM/math defects.

---

### Area K — Settings, Governance & UI/UX Simplicity

#### `AUD-033` | Settings & Governance | **CRITICAL**
- **Description:** **"Potemkin Village" Settings:** `31` of `39` configurable parameters in `SettingsCenterController::fieldSchemas()` and **100% of Per-Centre Overrides (`CentreSetting`)** are NEVER read anywhere in application code — including ALL Security settings (`security_min_password_length` while `GovernanceController` hardcodes `min:6`!, `security_session_timeout_minutes`, `security_max_login_attempts`, `security_enforce_sod`), ALL Clinical settings (`probation_days` hardcoded `90`), ALL HR settings (`NSSF 10%` hardcoded), ALL Inventory settings, ALL Notification settings, and ALL Backup settings.
- **Evidence:** `app/Http/Controllers/SettingsCenterController.php:145-206, 244-253, 336-354`; repo-wide grep confirms `CentreSetting::getForCentre()` has zero callers outside `SettingsCenterController::show()`.
- **Operational Impact:** Administrators believe policy toggles (password length, session timeout, probation days, expiry lock, NSSF rate) are active when the system silently ignores them.
- **Security / Privacy Impact:** False security assurance (`min:6` password allowed despite `8` configured; session timeout & login lockout unenforced).
- **Recommended Correction:** Decide which settings are genuinely required (wire them into live business logic & centre resolution via `CentreSetting`) and **delete** fake/unimplemented toggles immediately (Phase 8). Enforce `min:8` password length in Phase 1!
- **Dependencies:** Owner decision `DEC-05`.
- **Verification Method:** Every remaining setting in `/settings/center` has a verified live consumer and automated test proving changing it changes behavior.

#### `AUD-034` | Settings & Governance / UI Complexity | **HIGH**
- **Description:** Admin configuration is fragmented across **3 overlapping surfaces** (`/settings/center`, `/settings`, `/admin/users`) with broken controls and 403 dead ends:
  - `users.role_key` vs `user_role` pivot desyncs when assigning roles in `/settings/center/users`; `admin/users.blade.php:132` hides centre checkboxes for global roles, blocking UI centre assignment for dual-role global+clinical staff.
  - `settings/center.blade.php:15-16` and `settings/index.blade.php:35` show `Master Lookups` and `Audit Log` links without permission checks (`403` trap for `HR Manager`).
  - `settings/index.blade.php:540` Password Generator `Copy` button has no `onclick` handler; `updateDepartment` and `updatePosition` routes have zero Edit UI; `storeRole()` silently overwrites custom roles with matching slugs; `terminateSession` has no confirmation dialog; `clearSystemCache` only runs `view:clear`.
- **Evidence:** `resources/views/settings/{center,category,index}.blade.php`; `resources/views/admin/users.blade.php:132`; `app/Http/Controllers/SettingsCenterController.php:390, 451, 515, 676`.
- **Operational Impact:** High staff/admin confusion and broken admin tasks.
- **Security / Privacy Impact:** Role-state drift (`AUD-003`) + `AUD-008` + `AUD-009`.
- **Recommended Correction:** Consolidate `/settings` into `/settings/center` (move Lookups, Beds, and Tariffs cleanly) and merge `/admin/users` + `/settings/center/users` into one unified User & Access Manager (Phase 8).
- **Dependencies:** Phase 1 + Phase 8 + Owner decision `DEC-05`.
- **Verification Method:** Single Settings entry point, single User management screen, zero 403 dead links.

---

### Backup, Deployment & Production Readiness

#### `AUD-035` | Backup & Deployment Readiness | **HIGH**
- **Description:** Application is configured strictly for local development and lacks verified off-host backup automation:
  1. `.env` runs `APP_ENV=local`, `APP_DEBUG=true`, `SESSION_ENCRYPT=false`, `SESSION_SECURE_COOKIE=NULL`, `MAIL_MAILER=log`, `QUEUE_CONNECTION=database` (no worker), `APP_URL=http://localhost/sober%20system/public`.
  2. `.env.example` is stock Laravel SQLite (`APP_NAME=Laravel`, `DB_CONNECTION=sqlite`).
  3. **Backup Status (Distinguishing Local Staging vs Off-Host):** A verified full MariaDB dump (`shms_db_pre_phase2b_full.sql`, `1.59 MB`, SHA-256 `358c22ef...725b292b`), 3 RBAC JSON snapshots, standalone CLI restore utility (`scripts/restore_rbac_backup.php` — dry-run verified 100%), `RESTORE_RUNBOOK.md`, and `SHA256SUMS.txt` exist in **local staging** at `C:\wamp64\backups\shms\phase2a1_pre_phase2b\`. **No verified off-host copy or automated backup schedule exists yet.**
- **Evidence:** `master_audit_db_inspect.php` runtime config output; `.env.example`; `C:\wamp64\backups\shms\phase2a1_pre_phase2b\SHA256SUMS.txt`.
- **Operational Impact:** Local hardware failure would lose all data and local staging backups; `APP_DEBUG=true` exposes stack traces in production; `MAIL_MAILER=log` means email parent reports never send.
- **Security / Privacy Impact:** Unencrypted session payloads and non-HTTPS session cookies if deployed as-is.
- **Recommended Correction:** Owner/sysadmin copies `C:\wamp64\backups\shms\phase2a1_pre_phase2b\` off-host before Phase 2B; harden `.env` / `.env.example`, enable HTTPS secure/encrypted cookies, configure real SMTP/queue worker, and schedule automated encrypted off-host DB dumps in Phase 9.
- **Dependencies:** Physical off-host transfer (Owner/sysadmin) + Phase 9.
- **Verification Method:** Production readiness checklist + verified off-host checksum match + automated backup job test.

---

## 4. Complete Major Workflow Analysis Table

| Workflow | Starting Point | Responsible Role | Required Information | Process | Approval Necessary? | Output Record | Next Department | Security & Isolation | Current Status |
|---|---|---|---|---|---|---|---|---|---|
| **1. General Inquiry** | `POST /reception/inquiries` | `reception.manage` | Caller/client name, phone, inquiry type, notes | Logged in register; optionally converted to arrival | No | `Inquiry` | Reception (if arriving) | Centre-scoped; zero PHI | **COMPLETE** |
| **2. Arrival & Registration** | `POST /reception/intakes` | `reception.manage` | Identity, NIDA, phone, kin/emergency contact, docs | Duplicate search → create/reuse `Client` + `AdmissionIntake` → Handover | No | `Client`, `AdmissionIntake` (`awaiting_clinical`) | Clinical (Doctor/Nurse) | Centre-scoped; Reception blocked from clinical PHI | **PARTIAL** *(missing emergency/sponsor UI; cross-centre NIDA deadlock)* |
| **3. Clinical Triage & Section R Clearance** | `clinical.intakes.assess` → `doctor-clearance` | Nurse/Clinician → Doctor (`clinical.doctor`) | Day-1 vitals, physical/mental exam, withdrawal/suicide risk, Section R decision | Clinical assessment → Doctor clearance / referral / hold | Doctor clinical authority | `ClientAssessment`, `AdmissionIntake` cleared | Approvals / Cashier | Strictly `assertClinicalCentreScope()`; PHI hidden from non-clinical | **BROKEN** *(no `admission_intake_id` on vitals/consults/labs; inverted stage transition)* |
| **4. Admission Approval / Emergency Bypass** | `GET /approvals` → `decideIntake` / `emergency-bypass` | `admissions.approve` (Manager / Centre Manager / Program Manager) | Intake summary, clinical clearance status, reason | Review & Approve/Reject (or authorize controlled emergency bypass) | **Yes** (Admissions authority; Stage 5A recommendation redundant unless required) | `AdmissionIntake` (`decision_status`) | Cashier / Admissions | Centre-scoped; zero clinical PHI on approval screen | **BROKEN** *(inverted state machine; Stage 5A orphaned; missing referral option)* |
| **5. Admission Billing & Payment** | `cashier.intakes.setup-billing` → `cashier.payments.store` | `finance.billing` (Cashier) | Payer mode, monthly fee, caution deposit, payment method & ref | Open shift → Setup agreement/invoices/deposit → Collect payment → Issue receipt | Waivers/refunds/exceptions require `finance.approve` + SoD | `ClientBillingAgreement`, `ClientInvoice`, `ClientPayment`, `ClientCautionDeposit` | Admissions (`ready_for_bed`) | Shift-locked; SoD on verify/refund; **bypassed by legacy `/billing`** | **PARTIAL / BYPASSED** |
| **6. Bed Allocation & Onboarding** | `POST /admissions` → `admissions.onboard` | `admissions.manage` | Bed selection, 4-party contract, belongings custody | Lock bed → Create `Admission` → Link agreement/deposit → Onboard resident | No (gates already satisfied) | `Admission`, `ClientBelonging`, `RoomBed=occupied` | Residential Operations & Clinical | Must enforce `assertReadyForBedAssignment()` | **BROKEN** *(direct bypass; double-billing; Stage 8 UI missing)* |
| **7. Ongoing Clinical Care (Rx → MAR → Therapy)** | `/clinical/doctor`, `/clinical/nurse`, `/clinical/psychologist` | Doctor, Nurse, Psychologist, Counsellor | Consults, labs, e-Rx, vitals, MAR doses, therapy notes, ITP | Doctor e-Rx → Nurse MAR (deducts pharmacy batch) → Therapy + 5-role ITP sign-off | 5-role Section W ITP sign-off | `MedicalConsultation`, `Prescription`, `MedicationAdministration`, `TherapySession`, `TreatmentPlan` | Nursing / House Ops (non-PHI) | Strict sub-role & `clinical.confidential` firewall (**VERIFIED**) | **PARTIAL** *(fixed 3-slot Rx; no MAR reconciliation; Break-Glass workflow pending)* |
| **8. Daily House Operations** | `/operations/{roll-call,sessions,incidents,handover,visitors}` | `operations.write` (Supervisors) | AM/PM status, 12-Step attendance, incident details, visitor/pass, EOD summary | Daily logging → EOD handover locks Roll Call | Overrides require `operations.override` | `DailyRollCall`, `ProgramSession`, `BehaviorIncident`, `DailyCentreHandover`, `ResidentVisitPass` | Maintenance / Billing / HQ | Centre-scoped; **legacy `roleEnum()` mismatches** | **PARTIAL / BROKEN** *(session drawer bug; midnight lock; missing searches)* |
| **9. 4-Store Inventory & Kitchen** | `/inventory`, `/kitchen/meals` | `inventory.manage`, `kitchen.manage` | Item/batch/expiry, qty, cost, meal portions | Receive → Issue (FEFO) → Transfer → Stock-take | Stock-take variance requires approval | `InventoryMovement`, `InventoryBatch`, `StockTransfer`, `StockTake`, `DailyMealLog` | Kitchen / Pharmacy / Maintenance | **Broken transfer auth tautology & cross-store movement leak** | **BROKEN** *(valuation, NULL FEFO, transfers, Kitchen HTML bug)* |
| **10. Expenses & Marejesho** | `/requisitions` | Requesting staff → Endorser → HQ Approver | Line items, quote, actual spent, receipts, change returned | Submit → Endorse → Approve/Disburse → Retire within 72h → Verify | **Yes** (multi-tier + SoD) | `ExpenseRequisition`, `ExpenseDisbursement`, `ExpenseRetirement` | Finance / Maintenance | **Missing SoD on endorse; legacy `roleEnum()` bypass; cross-centre ticket bug** | **PARTIAL** |
| **11. Resident Discharge & Aftercare** | `POST /admissions/{id}/discharge` → `/aftercare` | `admissions.approve` → `aftercare.manage` | Discharge type, clinical/financial/belongings clearance, follow-up plan | Verify zero balance & belongings → Release bed → Set `aftercare` → Follow-up calls | Discharge approval (`admissions.approve`); Credit override (`finance.approve`) | Discharged `Admission`, `AftercareFollowup` | Aftercare | Aftercare strictly isolated from clinical PHI (**VERIFIED**) | **PARTIAL / BROKEN** *(ignores caution/pocket money; `aftercare.complete` unwired)* |
| **12. HR & Payroll** | `/hr` | `hr.manage` | Daily attendance, leave dates, salary/deductions | Log attendance / Approve leave / Generate & approve payroll | Leave & Payroll approval + SoD | `HrAttendance`, `HrLeaveRequest`, `HrPayrollRun`, `HrPayrollItem` | Finance (missing!) | **Missing auth on leave; `hr.view` writes attendance; salary leak** | **BROKEN** |

---

## 5. Cross-Module Integration & Four-Centre Operation Assessment

### Cross-Module Integration Gaps (Conflicting Sources of Truth)
1. **Caution Deposits:** `CashierService` writes `client_caution_deposits`; `Client 360`, `Billing`, and `Discharge` read legacy `admissions.caution_money_*`.
2. **Payments & Shifts:** `CashierController` writes verified-pending shift-locked ledger; `BillingController` writes self-verified off-shift payments and omits `cash_refunds` from expected cash.
3. **Admission Intake ↔ Clinical:** Pre-admission vitals/consults/labs cannot link to `admission_intake_id`; Doctor Dashboard queries legacy `opd_consultations`.
4. **Admission ↔ Billing:** `AdmissionController@store` double-bills Cashier-cleared intakes (`admission_cycle` vs `residential_stay`).
5. **Discharge ↔ Finance/Aftercare:** Discharge ignores held caution deposits and pocket money; Graduation creates zero initial `AftercareFollowup` and Client 360 has no Aftercare tab.
6. **Expenses/Pocket Money ↔ Cashier Shifts & Approvals:** Cash disbursements, returned Marejesho change, and pocket money never reconcile in `cashier_shifts` and never appear in `/approvals`.
7. **Requisitions ↔ Inventory:** `inventory_movements.reference_requisition_id` is never populated.

### Four-Centre Operation Audit (`KIG-VIP`, `KIG-ME`, `KIG-KE`, `MWZ-ME`)
- **Live Data Distribution (`shms_db`):**
  - `KIG-VIP` (`id=1`, `tier=vip`): `105` beds (`105` occupied vs `86` active admissions — `19` phantom occupied), `4` assigned staff, `13` inventory items.
  - `KIG-ME` (`id=2`, `tier=standard_men`): `105` beds (`105` occupied vs `89` active admissions — `16` phantom occupied), `1` intake, `6` assigned staff, `18` inventory items.
  - `KIG-KE` (`id=3`, `tier=standard_women`): `105` beds (`86` occupied vs `87` active admissions — `bed_id=22` double-booked!), `2` assigned staff, `13` inventory items.
  - `MWZ-ME` (`id=4`, `tier=standard_men`): `105` beds (`86` occupied vs `86` active admissions — clean!), `2` assigned staff, `14` inventory items.
- **Cross-Centre Gaps Found:**
  - Global-role + secondary clinical role leaks cross-centre clinical PHI on `/dashboard` (`AUD-007`).
  - Cross-centre returning client NIDA deadlock at Reception (`AUD-017`).
  - Cross-centre `maintenance_ticket_id` hijacking in Requisitions (`AUD-012`), missing centre check on `BillingController::approveCreditClearance()` (`AUD-026`), missing centre check on `HrController::storeLeave()` (`AUD-012`), and single-centre access to HQ `centre_id=null` inventory transfers (`AUD-012`).
  - `centre_settings` (`0` rows) and `centre_tariffs` (`0` rows) are unused/ignored (`AUD-033`), and `ExportCsv` endpoints ignore active `centre_id` filters (`AUD-032`).

---

## 6. UI/UX & Operational Simplicity Assessment

- **What Works Well:** Clean institutional design system (Dark Slate `#0F172A`, Teal `#0D9488`, Amber `#D97706`, Red `#DC2626`), fast SSR Blade pages with zero heavy JS framework overhead, clean slide-over drawers, and simplified 3-area Reception workspace.
- **Top Staff Friction Points (Targeted Fixes — No Full Redesign Needed):**
  1. **Duplicate Menus:** Finance has 7 overlapping items (Cashier vs legacy Billing); Settings has 3 overlapping admin surfaces (`/settings/center`, `/settings`, `/admin/users`).
  2. **Broken / Dead UI Elements:** Broken HTML inside `kitchen/meals.blade.php` Log buttons; blocking confirmation modal on load in `roll-call.blade.php`; raw dotted breadcrumbs on `cashier.*` & `approvals.*`; broken Copy button in Password Generator; `403` trap sidebar link for Manager (`admin.users`) and HR Manager (`settings.index`, `admin.audit`).
  3. **Repeated Data Entry:** `admissions/create.blade.php` re-asks for demographics, guardians, clinical screening, and fees already captured by Reception, Clinical, and Cashier.
  4. **Unwired Backend Features:** Stage 5A recommendation, Stage 8 onboarding, `aftercare.complete`, `updateDepartment`/`updatePosition`, requisition rejection reason, and incident photos have backend code/routes with zero UI wiring.
  5. **Language Consistency:** `hr/index.blade.php` and `aftercare/index.blade.php` are hardcoded English instead of using `__('shms.*')` bilingual keys.
