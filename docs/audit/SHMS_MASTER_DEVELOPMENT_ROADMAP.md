# SHMS — MASTER DEVELOPMENT ROADMAP

**Institution:** Pillimissanah Foundation (PIMIFO), Tanzania  
**Baseline:** Commit `a56e7f5` (`main`, `78 / 78` PHPUnit tests passing)  
**Operating Discipline:** **Audit once → Fix incrementally → Build continuously.** Execute one phase at a time with explicit Owner approval, focused feature tests + dependency regression tests, and zero silent scope expansion.

---

## Dependency Overview

```
Phase 0 (Git Hygiene, Off-Host Backup & Live Bed Reconciliation)
   │
   ▼
Phase 1 (Critical Security, PHI Leaks, SoD & RBAC Closure — No Schema Migration)
   │
   ▼
Phase 2 (Database Integrity, FK Hardening & Clinical Episode Schema — First Controlled Migration)
   │
   ├──────────────────────────────┬──────────────────────────────┐
   ▼                              ▼                              ▼
Phase 3 (Core Admission       Phase 4 (Single Cashier       Phase 6 (Residential Ops,
 & Resident Lifecycle)         & Finance Engine)             Kitchen & 4-Store Inventory)
   │                              │                              │
   ▼                              │                              │
Phase 5 (Clinical Residential     │                              │
 Workflow Restructuring)          │                              │
   │                              │                              │
   └──────────────┬───────────────┴──────────────────────────────┘
                  ▼
Phase 7 (HR & Aftercare Completion)
                  │
                  ▼
Phase 8 (Dashboards, Reports Hub & Settings Consolidation)
                  │
                  ▼
Phase 9 (Production Hardening, Scheduled Automation & 4-Centre Go-Live UAT)
```

---

## Phase 0 — Pre-Build Housekeeping, Off-Host Backup & Live Bed Reconciliation
- **Objective:** Establish a clean Git baseline, verified off-host backup, and accurate live bed occupancy before executing security or schema phases.
- **Scope:** Zero feature development; operational hygiene & data reconciliation only (`AUD-001`, `AUD-005`, `AUD-035`).
- **Exact Features:**
  1. Owner/Sysadmin copies `C:\wamp64\backups\shms\phase2a1_pre_phase2b\` (`shms_db_pre_phase2b_full.sql`, RBAC JSONs, `restore_rbac_backup.php`, `SHA256SUMS.txt`) to PIMIFO's permanent off-host backup location and confirms checksums.
  2. Review and cleanly commit (or archive) the `78` pre-Phase-2A uncommitted working-tree files on `main` so future commits have clean diffs.
  3. Run a dry-run-first reconciliation script on `shms_db` to release the `35` phantom `occupied` beds (`19` KIG-VIP, `16` KIG-ME) and resolve double-booked `bed_id=22` (`KIG-KE`).
  4. Migrate the `2` legacy files in `storage/app/public/` (`clients/` photo and `maintenance/` photo) to `storage/app/private/`.
- **Dependencies:** Owner sign-off on off-host backup confirmation.
- **Expected Deliverables:** Clean `git status`, confirmed off-host archive, reconciled live `rooms_beds`, empty `storage/app/public/`.
- **Acceptance Criteria:** `occupied_beds_without_active_admission = 0`, `double_booked_beds = 0`, `storage/app/public` has only `.gitignore`.
- **Required Tests:** Live read-only integrity check script + `vendor/bin/phpunit` (`78/78` green).

---

## Phase 1 — Critical Security, PHI Leak & Legacy RBAC/SoD Closure *(Zero Schema Migrations)*
- **Objective:** Eliminate every remaining `CRITICAL` security, PHI leak, privilege escalation, and legacy `roleEnum()` SoD bypass discovered across the full system.
- **Scope:** `AUD-003`, `AUD-007`, `AUD-008`, `AUD-009`, `AUD-010`, `AUD-011`, `AUD-012`, `AUD-013`.
- **Exact Features:**
  1. Scope `DashboardService` clinical panels (`C1–C4`) strictly via `$authz->accessibleClinicalCentreIds($user)` (`AUD-007`).
  2. Protect `top_director` accounts from modification, password reset, deactivation, or role assignment by non-Director `settings.users` holders; enforce minimum password length `8` (`AUD-008`).
  3. Enforce per-category permissions and `numeric|min:0` tariff validation in `SettingsController::updatePolicies()` (`AUD-009`).
  4. Restrict `ReportHubController::exportCsv()` to an explicit permission-checked allowlist; add CSV formula neutralization + `AuditLogger` to `CashierController::exportReportsCsv()`; gate `reports/hub.blade.php` KPI cards, `RPT-03` balance/notes, `clients.index` `?substance=` filter, and `hr.index` `base_salary` (`AUD-010`, `AUD-013`).
  5. Fix `HrController::storeAttendance()` (`hr.manage`), `HrController::storeLeave()` (auth + centre scope), `InventoryAndKitchenController::dispatchTransfer()` (remove tautology + block single-centre HQ dispatch + filter `$recentMovements`), and `MaintenanceAndExpenseController::storeRequisition()` (ticket centre check) (`AUD-012`).
  6. Remove ALL remaining `roleEnum()` authorization/SoD checks (`BillingController:540`, `MaintenanceAndExpenseController:369,393,505`, `ReceptionController:749`, `OperationsController:83,493,526,535`, `InventoryAndKitchenController`, `EnsureRoleMiddleware`) and migrate `User::isGlobalRole()`, `User::accessibleCentreIds()`, and `AlertService` to DB RBAC (`AUD-003`, `AUD-011`).
- **Dependencies:** Phase 0.
- **Expected Deliverables:** Hardened controllers/services + new `SystemWideSecurityClosureTest.php`.
- **Acceptance Criteria:** Zero `CRITICAL` security leaks; zero `roleEnum()` authorization checks in controllers; all existing + new security tests pass.
- **Required Tests:** Dedicated PHPUnit security tests for every fixed vector (`AUD-003`, `AUD-007`–`AUD-013`) + full suite regression.

---

## Phase 2 — Database Integrity, FK Hardening & Clinical Episode Identity *(Controlled Schema Migrations)*
- **Objective:** Eliminate cascading-delete data loss, enforce DB-level financial/occupancy uniqueness, and establish canonical admission episode identity before restructuring Admissions, Cashier, and Clinical workflows.
- **Scope:** `AUD-001` (DB constraints), `AUD-002`, `AUD-018` (pre-admission clinical linking), `AUD-027` (unique ledger indexes), `SEC-07` (`AuditLog` immutability).
- **Exact Features:**
  1. Convert clinical, financial, admission, and aftercare `ON DELETE CASCADE` FKs (`86` FKs audited) to `ON DELETE RESTRICT` where historical retention applies.
  2. Add canonical `admission_intake_id` nullable FKs on `nursing_vitals`, `medical_consultations`, `clinical_lab_records`, `client_assessments`, `treatment_plans`, and `prescriptions` (with transactional backfill to `admission_id` upon bed allocation — never guessing ambiguous legacy records).
  3. Add DB uniqueness constraints: `client_payments(payment_method, reference_no)` (where non-null), `client_billing_agreements(admission_intake_id)`, `client_caution_deposits(admission_intake_id)`, and `hr_payroll_runs(centre_id, payroll_month)`.
  4. Add `AuditLog` model immutability guards (`updating`/`deleting` throw exception) and DB `CHECK (current_stock >= 0)` where supported by MariaDB 11.5.
- **Dependencies:** Phase 0 (off-host full dump verified) + Phase 1.
- **Expected Deliverables:** Incremental reversible migrations, forward-fix recovery plan, and updated Eloquent models.
- **Acceptance Criteria:** Zero `ON DELETE CASCADE` on clinical/financial/admission records; pre-admission records persist and link deterministically to new admissions; duplicate references rejected at DB level.
- **Required Tests:** Migration up/down tests, FK restriction tests, `AuditLog` immutability tests, episode backfill tests, full PHPUnit suite.

---

## Phase 3 — Core Admission & Resident Lifecycle Consolidation
- **Objective:** Make `RECEPTION → CLINICAL → APPROVAL → CASHIER → BED ALLOCATION → ONBOARDING → DISCHARGE` one unbreakable, non-duplicated workflow.
- **Scope:** `AUD-014`, `AUD-015`, `AUD-016`, `AUD-017`.
- **Exact Features:**
  1. Close `AdmissionController@store` direct/OPD bypass: require valid `admission_intake_id` passing `assertReadyForBedAssignment()`; update `clients/show.blade.php` `+ Admit to Bed` link to respect intake readiness (`AUD-014`).
  2. Strip duplicate demographics/allergies, HIV/Hep-B/TB screening, and billing/payment steps from `admissions/create.blade.php` for residential intakes; eliminate double-billing (`generate_initial_bill` bug) (`AUD-015`).
  3. Fix inverted approval state machine (`recordDoctorClearance()` transitions to exact approved sequence per `DEC-01`) and wire or cleanly retire Stage 5A (`recommendIntake`) (`AUD-016`).
  4. Add `emergency_contact_*` and separate `sponsor_*` inputs to Reception Arrival UI; add minimal-info cross-centre returning client resolution; add post-handover emergency trigger button on `reception/show.blade.php`; wire Stage 8 Onboarding (`admissions.onboard`) UI (`AUD-017`).
  5. Retire legacy OPD routes (`reception.walk-in`, `reception.consultation.status`) while preserving historical `opd_consultations` read-only records.
- **Dependencies:** Phase 2 + Owner decision `DEC-01`.
- **Expected Deliverables:** Clean single-path residential intake & bed allocation UI/backend.
- **Acceptance Criteria:** Zero way to bypass clinical/approval/financial gates into a bed; zero double-billing; returning cross-centre client reuses single `clients` record; Stage 8 onboarding completable in UI.
- **Required Tests:** End-to-end residential arrival-to-onboarding PHPUnit suite + negative bypass tests.

---

## Phase 4 — Single Cashier & Finance Engine
- **Objective:** Consolidate all payment collection, shift reconciliation, caution deposits, refunds, adjustments, pocket money, and expenses onto one controlled financial engine.
- **Scope:** `AUD-024`, `AUD-025`, `AUD-026`, `AUD-027`.
- **Exact Features:**
  1. Retire/redirect legacy `BillingController` payment, shift, and receipt routes into `CashierService`; unify receipt template with DUPLICATE reprint watermark + SHA-256 verification code; clean Finance sidebar from 7 overlapping items to 4 clear items (`AUD-024`).
  2. Fix `ClientCautionDeposit`: support partial refund/forfeiture balances (`held_balance`), capture payout `payment_method` + reference, validate shift centre-match on receive, and make `client_caution_deposits` the single source of truth on Client 360, Billing, and Discharge (`AUD-025`).
  3. Fix `CashierService::executeRefund()` to call `recomputeFinancialClearance()`; wrap `decideAdjustment()` and `approveAndDisburse()` in `DB::transaction()` + `lockForUpdate()`; validate `amount <= balanceDue()` on adjustments; add centre scope + SoD to `approveCreditClearance()` (`AUD-026`).
  4. Integrate Expense Requisitions, Marejesho retirements, and Credit Discharge Clearance into `/approvals`; enforce SoD on `endorse()`, separate Approve vs Disburse (or enforce Owner policy), allow PDF uploads (`mimes:pdf,jpg,jpeg,png`), add rejection reason input, and link cash disbursements/pocket money to Cashier Shift reconciliation + Discharge settlement (`AUD-027`).
- **Dependencies:** Phase 2 + Phase 3 + Owner decision `DEC-08` (Cashier shift drawer integration for petty cash / pocket money).
- **Expected Deliverables:** Single financial ledger engine, unified Approval Inbox, reconciled Discharge gate.
- **Acceptance Criteria:** Zero off-shift payments; zero self-verified receipts; refunded intake immediately loses `ready_for_bed`; partial caution deposit settlements work; Client 360 matches Cashier ledger 100%.
- **Required Tests:** Cashier/Billing/Refund/Deposit/Discharge/Marejesho PHPUnit tests + concurrency/idempotency tests.

---

## Phase 5 — Clinical Department Workflow Restructuring (Sober House Model)
- **Objective:** Deliver the simplified, safe, residential sober-house clinical workspace approved in the Doctor Department Phase 1.3 architecture.
- **Scope:** `AUD-018`, `AUD-019`, `AUD-020` (replaces fragmented hospital-style screens with a clean sober-house flow).
- **Exact Features:**
  1. Wire `?intake_id=` + `admission_intake_id` into Doctor/Nurse Day-1 vitals, consultations, and lab orders; unify Section R into one authoritative transactional write path; fix Nurse external referral transition (`AUD-018`).
  2. Consolidate Doctor Workspace into 4 clear operational tabs (Arrivals & Clearance, Active Residents, Prescriptions & Labs, Reviews/Referrals/Discharge); keep Nurse, Psychologist, and Counsellor workspaces cleanly separated (`AUD-019`).
  3. Flexible prescription frequencies + pre-admission emergency MAR + MAR idempotency & audited stock reconciliation; configurable abnormal-vital thresholds (`AUD-019`).
  4. Governed Break-Glass activation table/UI with documented reason, time-limited window, revocation, and full audit log (`AUD-019`).
  5. Complete external hospital referral lifecycle (cancelled, admitted elsewhere, returned & reassessed), formal AMA / absconded medical closure, and traceable investigation consent/refusal records (`AUD-019`).
- **Dependencies:** Phase 2 + Phase 3 + Owner clinical protocol decisions (`DEC-02`, `DEC-03`).
- **Expected Deliverables:** Unified residential Doctor/Clinical suite + clinical safety tests.
- **Acceptance Criteria:** Returning clients retain prior admission assessments/ITPs intact; single Section R truth; Break-Glass fully audited; AMA/referral lifecycles end-to-end verified.
- **Required Tests:** Comprehensive Clinical lifecycle, MAR reconciliation, Break-Glass, and multi-episode PHPUnit tests.

---

## Phase 6 — Residential Operations, Kitchen & 4-Store Inventory Stabilization
- **Objective:** Make daily house supervision, kitchen meals, and all 4 stores accurate, atomic, and effortless for non-technical centre staff.
- **Scope:** `AUD-021`, `AUD-022`, `AUD-023`, `AUD-028`.
- **Exact Features:**
  1. **Operations:** Fix 24h roll-call lock window, future-date block, session drawer centre-switch corruption, atomic incident creation + visible photos/tickets/fees, self-review SoD, overnight home-pass overdue flagging, unchecked contraband default, active-admission checks, handover lock + `verified_by`/`verified_at`, and Roll Call UI/pagination fixes (`AUD-021`).
  2. **Missing Sober-House Ops:** Add Operations Bed Board + intra-centre bed swap and structured Room Search & Contraband Seizure Log (`AUD-022`).
  3. **Kitchen:** Fix broken button HTML in `kitchen/meals.blade.php` and clean dead JS (`AUD-023`).
  4. **Inventory:** Fix weighted average cost calculation, `NULL`-safe FEFO expiry ordering, batch-shortage validation, batch/expiry preservation on transfers, Storekeeper transfer access, batch-synced stock-takes with SoD + `lockForUpdate()`, signed variance display, `maintenance_issue_out` movement type, and link `reference_requisition_id` (`AUD-028`).
- **Dependencies:** Phase 1 + Phase 2.
- **Expected Deliverables:** Reliable daily Ops, Kitchen, and 4-Store Inventory workflows.
- **Acceptance Criteria:** Zero attendance corruption on centre switch; accurate weighted average & FEFO expiry lock; Storekeeper can transfer stock; zero broken HTML in Kitchen.
- **Required Tests:** Operations, Kitchen, Inventory FEFO/valuation/transfer/stock-take PHPUnit suites.

---

## Phase 7 — HR & Aftercare Completion
- **Objective:** Bring HR and Aftercare from unexercised MVPs (`0` live rows) to production-ready institutional modules.
- **Scope:** `AUD-029`, `AUD-030`.
- **Exact Features:**
  1. **HR:** Add GET date filter + transactional batch save for attendance; enforce active-staff-only queries; add leave balances, overlap checks, rejection reasons, and attendance sync; rebuild Payroll engine (remove `750,000` fallback & flat `10%` NSSF, support statutory deductions/allowances, prevent duplicate runs, add line-item breakdown/payslips, separate HR approval from Finance disbursement); add Swahili i18n (`AUD-029`).
  2. **Aftercare:** Wire `aftercare.complete` UI + relapse alerts; auto-schedule initial post-discharge follow-up + notify coordinator on graduation; validate post-discharge client status; show `notes`, `assignee`, centre/status filters, and guardian phone; add non-clinical Aftercare tab on Client 360 + Re-Admission referral shortcut to Reception; add Aftercare Outcomes report; add Swahili i18n (`AUD-030`).
- **Dependencies:** Phase 1 + Phase 2 + Phase 4 (Finance payroll handoff) + Owner decision `DEC-07`.
- **Expected Deliverables:** Production-ready HR and Aftercare modules with full bilingual support.
- **Acceptance Criteria:** Complete discharge → aftercare → follow-up completion → relapse alert loop with verified clinical PHI isolation; accurate duplicate-proof payroll with Finance handoff.
- **Required Tests:** HR attendance/leave/payroll tests + Aftercare lifecycle & PHI firewall tests.

---

## Phase 8 — Dashboards, Official Reports Hub & Settings Consolidation
- **Objective:** Ensure every executive KPI, official report, and admin setting reflects real live data with zero Potemkin controls or duplicate screens.
- **Scope:** `AUD-020`, `AUD-031`, `AUD-032`, `AUD-033`, `AUD-034`.
- **Exact Features:**
  1. **Dashboard & Navigation:** Switch Doctor KPI to residential `AdmissionIntake`, fix truncated High-Risk count, wire all 6 Approval Inbox queues & correct URLs, fix multi-centre meals denominator & arrears aging math, align bed occupancy denominators, fix Manager `admin.users` `403` trap, and add `cashier.*`/`approvals.*` breadcrumbs (`AUD-031`).
  2. **Reports Hub:** Rebuild `RPT-04` (real Daily Ops Digest) and `RPT-05` (real Multi-Centre Compliance Scorecard); fix `RPT-20` broken DOM/date filters/expense formula; pass URL filters into `exportCsv()`; add pagination links to all paginated reports; fix `RPT-18`, `RPT-14`, `RPT-16`, `RPT-17`, `RPT-08`, `RPT-09` permissions; unify `reception.reports` and `cashier.reports` into the Hub and render detail tables (`AUD-020`, `AUD-032`).
  3. **Settings Consolidation:** Retire legacy `/settings` (move Lookups, Beds, Tariffs into `/settings/center`); unify `/admin/users` + `/settings/center/users` (fixing `users.role_key` sync and global+clinical centre UI); wire every approved setting & `CentreSetting` override into live code and **remove** all unimplemented/dead settings (`AUD-033`, `AUD-034`).
- **Dependencies:** Phases 3–7 + Owner decisions `DEC-04`, `DEC-05`.
- **Expected Deliverables:** Accurate dashboards, 100% functional Reports Hub, single non-Potemkin Settings Center.
- **Acceptance Criteria:** Zero stub reports; zero dead settings; filtered CSV matches filtered HTML 100%; zero 403 sidebar links for all 18 roles.
- **Required Tests:** All-18-role navigation crawl test, all-20-report accuracy/filter/RBAC test, and live setting-effect tests.

---

## Phase 9 — Production Hardening, Scheduled Automation & 4-Centre Go-Live UAT
- **Objective:** Prepare SHMS for safe institutional production deployment across all 4 PIMIFO centres.
- **Scope:** `AUD-006`, `AUD-035`, full browser UAT.
- **Exact Features:**
  1. Production `.env` & `.env.example` hardening (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, HTTPS, real SMTP mailer, database queue worker supervision).
  2. Register Laravel scheduled jobs in `routes/console.php` (72h Marejesho overdue alerts, batch expiry alerts, monthly billing cycle reminders, automated encrypted off-host `mariadb-dump`).
  3. Complete Swahili/English i18n verification across all screens.
  4. Execute scripted live-browser E2E UAT across all 4 centres (`KIG-VIP`, `KIG-ME`, `KIG-KE`, `MWZ-ME`) and verify full restore drill on a staging database.
- **Dependencies:** Phases 1–8.
- **Expected Deliverables:** Production deployment guide, verified automated off-host backup cron, signed 4-centre UAT report.
- **Acceptance Criteria:** Zero debug/local flags in production config; scheduled jobs running; full restore drill verified; 100% PHPUnit suite + live browser UAT passed.
- **Required Tests:** Full PHPUnit suite + staging DB restore test + 4-centre browser UAT checklist.
