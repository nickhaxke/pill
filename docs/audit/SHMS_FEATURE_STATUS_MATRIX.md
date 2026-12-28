# SHMS — MASTER FEATURE STATUS MATRIX

**Baseline:** Commit `a56e7f5` on `main` | **Live DB:** `shms_db` (`76` tables) | **Test Suite:** `78 / 78` passing  
**Status Legend:** `COMPLETE` (implemented & verified) | `PARTIAL` (works in part; gaps/risks exist) | `BROKEN` (defective or actively bypassed) | `MISSING` (not implemented) | `NOT VERIFIED` (insufficient runtime/UAT verification)

---

## A. Authentication, RBAC & Security

| Feature | Status | Live DB Exercised? | Evidence & Gap Summary |
|---|---|---|---|
| Login, Logout & Active Account Gate | **COMPLETE** | Yes (`sessions`, `audit_logs`) | `LoginController`, `EnsureUserIsActiveMiddleware`, logout clears `sessionStorage`/`localStorage` drafts (`a56e7f5`). |
| DB Multi-Role RBAC (`user_role -> role_permission`) | **COMPLETE** | Yes (`18` roles, `39` perms, `149` links) | `AuthorizationService` queries live DB union with zero caching & zero legacy enum fallback. |
| Clinical PHI Firewall & Confidential Psych Notes | **COMPLETE** | Yes (`80` assessments, `therapy_sessions`) | Verified by `ClinicalRbacAndPrivacyFirewallTest` & `Phase2a1MicroHardeningSecurityTest` (`a56e7f5`). **Exception:** `DashboardService` cross-centre clinical leak (`AUD-007`). |
| Top Director Option A Enforcement | **COMPLETE** | Yes (`0` clinical perms on `top_director`) | Server-side `403` blocks `clinical.*` on all 14 non-clinical system roles & global roles + blocks clinical roles on `top_director` (`a56e7f5`). |
| Role Removal & Permission Revocation | **COMPLETE** | Yes | `role_ids_submitted=1` revokes all roles immediately; custom role toggle & `syncRolePermissions` take effect on next request (`a56e7f5`). |
| Audit Trail PHI Redaction & CSV Export | **COMPLETE** | Yes (`827` rows) | New clinical audit payloads omit PHI; historical rows redacted in-memory for non-clinical viewers + `?q=` side-channel blocked. |
| Audit Trail Immutability & General Chart Read-Audit | **MISSING** | No | No `AuditLog` `updating`/`deleting` block; general clinical tab reads not logged (scheduled Phase 2). |
| Non-Clinical RBAC & SoD Consistency | **BROKEN** | Yes | Legacy `roleEnum()` bypasses SoD in `BillingController:540`, `MaintenanceAndExpenseController:369,393,505`, `ReceptionController:749`, `OperationsController:83,493`, `InventoryAndKitchenController`. |
| Top Director Account Protection (`settings.users`) | **BROKEN** | No | Non-Director with `settings.users` can assign `top_director` role or reset `top_director` password (`AUD-008`). |
| Private File Streaming (`SecureFileController`) | **PARTIAL** | Yes | Lab PDFs, intake docs, receipts stream privately via `local` disk; `2` legacy files remain on `storage/app/public/` (`AUD-005`). |

---

## B. Reception & Admissions

| Feature | Status | Live DB Exercised? | Evidence & Gap Summary |
|---|---|---|---|
| General Inquiries & Conversion to Arrival | **COMPLETE** | Yes (`3` inquiries) | Clean inquiry register & locked conversion (`ReceptionController:457-544`). |
| Duplicate & Returning Client Search | **PARTIAL** | Yes (`410` clients) | Works within same centre; deadlocks on cross-centre returning client NIDA (`AUD-017`). |
| Arrival Registration & Document Uploads | **PARTIAL** | Yes (`1` intake) | Core form & private document streaming work; `emergency_contact_*` and separate `sponsor_*` missing from UI (`AUD-017`). |
| Reception → Clinical Handover | **BROKEN** | Yes | Notification `?intake_id=` ignored by Clinical; vitals/consults/labs reject `admission_intake_id`; Nurse external referral broken (`AUD-018`). |
| Admission Approval (Stages 5A / 5B) | **BROKEN** | Yes | Doctor clearance jumps to `STAGE_APPROVED_AWAITING_FINANCE` before approval; Stage 5A `recommendIntake` has zero UI (`AUD-016`). |
| Controlled Emergency Alert & Bypass | **PARTIAL** | Yes (tested) | Backend + Approval Inbox bypass work; no post-handover emergency button on `reception/show.blade.php`. |
| Bed Allocation (`admissions.create` / `store`) | **BROKEN** | Yes (`388` admissions) | Direct submission without `intake_id` bypasses all clinical/approval/financial gates (`AUD-014`); defaults `generate_initial_bill=true` causing **double-billing** (`AUD-015`); still collects HIV/Hep-B/TB screening & fees. |
| Stage 8 Resident Onboarding (`admissions.onboard`) | **MISSING** *(UI)* | No | Backend route/service exist; **zero UI button anywhere** (`AUD-017`). |
| Client Master File ("Faili Moja" `clients.show`) | **PARTIAL** | Yes (`410` clients) | Clean tabbed EMR with strong PHI firewall; reads stale `admissions.caution_money_*` (`AUD-025`); lacks Aftercare tab; `+ Admit to Bed` omits `intake_id`. |

---

## C. Clinical Department

| Feature | Status | Live DB Exercised? | Evidence & Gap Summary |
|---|---|---|---|
| Doctor Workspace (`/clinical/doctor`) | **PARTIAL** | Yes (`81` consults, `81` labs, `142` Rx) | Consultations, labs, and e-Rx work for admitted clients; ignores `?intake_id=`; mixes legacy OPD + Residential queues; lacks 4-tab unified flow (`AUD-018`, `AUD-019`). |
| Section R Medical Clearance | **PARTIAL** | Yes (`80` assessments) | Works via `ClinicalController::doctorClearIntake` & `ClientPimifoController`, but two overlapping write paths exist (`AUD-019`). |
| Nursing Workspace (Vitals & MAR) | **PARTIAL** | Yes (`122` vitals, `421` MAR) | Admitted vitals & MAR + pharmacy stock deduction work; cannot log pre-admission vitals against `admission_intake_id`; fixed 3-slot schedule; no MAR dose-correction stock reconciliation (`AUD-018`, `AUD-019`). |
| Psychology & Counselling Workspaces | **COMPLETE** *(Privacy)* / **PARTIAL** *(Workflow)* | Yes (`therapy_sessions`) | Strictly separated (`clinical.psychology` + `clinical.confidential` vs `clinical.counselling`); non-confidential logging & confidentiality firewall verified. |
| PIMIFO Comprehensive Assessment & ITP (Section W) | **PARTIAL** | Yes (`80` assessments, `80` ITPs, `80` scores) | Full assessment, standardized scores, and 5-role ITP sign-off work; not strictly episode-isolated for returning residents (`AUD-019`). |
| Governed Break-Glass Access Workflow | **MISSING** | No | Permission `clinical.confidential.break_glass` exists as safe zero-access boundary; activation table/UI/audit pending Phase 5. |
| External Hospital Referral Lifecycle & AMA/Absconded Clinical Closure | **MISSING** | No | Only free-text `hospital_referral_name` exists; no referral tracking/return reassessment or formal AMA clinical workflow. |

---

## D. Residential Operations & Kitchen

| Feature | Status | Live DB Exercised? | Evidence & Gap Summary |
|---|---|---|---|
| Daily Roll Call (AM/PM Attendance) | **PARTIAL** | Yes (`348` rolls) | Core roll call & missing-client alerts work; broken midnight vs 24h lock, legacy `roleEnum()` override mismatch, future-date bug, blocking dialog on load (`AUD-021`). |
| 12-Step & Group Program Sessions | **BROKEN** | Yes (`6` sessions, `245` attendances) | Switching `centre_id` inside drawer marks every resident in new centre absent (`AUD-021`); no edit/pagination. |
| Behavioral Records & Incidents | **PARTIAL** | Yes (`2` incidents) | Logs incidents + optional ticket/fee; non-atomic writes, photos/fees/tickets invisible in UI, no self-review SoD (`AUD-021`). |
| Shift Handovers (EOD) | **PARTIAL** | Yes (`7` handovers) | Single EOD summary; overwritable forever without lock; `verified_by`/`verified_at` unused; no AM/PM/Night multi-shift handover (`AUD-021`). |
| Visitors & Home Passes (90-Day Probation) | **PARTIAL** | Yes (`12` passes) | Probation guard & printable pass work; overnight passes never flagged overdue; `contraband_cleared` pre-checked; legacy `roleEnum()`; no Roll Call sync (`AUD-021`). |
| Operations Bed Board & Intra-Centre Bed Swap | **MISSING** | No (`35` phantom beds + `1` double-booked in `shms_db`) | No Bed Board in Operations; bed toggles buried in `/settings`; live bed occupancy corrupted (`AUD-001`, `AUD-022`). |
| Room Searches, Contraband Seizures & Hygiene Inspections | **MISSING** | No | No search/inspection tables or logs beyond a visitor boolean (`AUD-022`). |
| Kitchen Daily Meal Logging | **BROKEN** *(UI)* | Yes (`11` meal logs) | CRUD works, but broken HTML tag prints `data-confirm-variant="primary">` inside every button (`AUD-023`); no recipe/stock deduction. |

---

## E. Cashier, Finance & Approvals

| Feature | Status | Live DB Exercised? | Evidence & Gap Summary |
|---|---|---|---|
| Modern Cashier Workspace (`/cashier/*`) | **PARTIAL** | Yes (`1` shift, `723` payments) | Strong shift lock, integer-cent math, 60s replay guard, duplicate receipt watermark — **undermined by live legacy `/billing` bypass** (`AUD-024`). |
| Legacy Billing Payment & Shift Endpoints (`/billing/*`) | **BROKEN** *(Bypass)* | Yes (`645` invoices) | Bypasses shift lock, self-verifies payments, omits `cash_refunds` from expected cash, uses `roleEnum()` SoD bypass (`AUD-024`). |
| Monthly Billing Cycle & Split-Billing Agreements | **PARTIAL** | Yes (`3` agreements, `863` items) | Idempotent for `admission_cycle`, but does not detect Cashier's `residential_stay` (double-billing risk) (`AUD-015`). |
| Caution Deposits (`client_caution_deposits`) | **BROKEN** | No (`0` rows) | Partial action permanently locks balance; refunds always deduct cash drawer; Client 360 & Discharge read stale `admissions.caution_money_*` (`AUD-025`). |
| Payment Refunds (`payment_refunds`) | **PARTIAL** | No (`0` rows) | 3-step SoD works, but `executeRefund()` does not revoke `AdmissionIntake` financial clearance; dropdown capped at 40 (`AUD-026`). |
| Bill Adjustments & Credit Discharge Clearance | **PARTIAL** | Yes (`1` adjustment) | Missing `DB::transaction`/`lockForUpdate()` on `decideAdjustment`, no `amount <= balanceDue()` check, missing centre scope & SoD on credit clearance (`AUD-026`). |
| Resident Pocket Money Trust | **PARTIAL** | Yes (`500` txns) | Tracks deposits/spends, but unlinked from Cashier Shifts, receipts, and Discharge clearance (`AUD-025`, `AUD-027`). |
| Facility Maintenance Tickets & Assets | **PARTIAL** | Yes (`2` assets, `1` ticket) | Works end-to-end; `storeAsset` wrongly requires `admissions.manage`; cross-centre ticket hijacking via Requisitions (`AUD-012`). |
| Expense Requisitions & Marejesho (72h Lock) | **PARTIAL** | Yes (`10` reqs, `3` disb, `0` retirements) | 72h overdue lock works for centre staff; disconnected from Cashier Shifts & Approval Inbox; legacy `roleEnum()` SoD bypasses; double-disbursement race; PDF upload rejected (`AUD-027`). |
| Unified Approval Inbox (`/approvals`) | **PARTIAL** | Yes (tested) | Covers admissions, emergency bypass, adjustments, refunds, deposits, shifts; missing Expense Requisitions, Marejesho, Stock-Takes, HR Leave/Payroll, Credit Clearance (`AUD-027`). |

---

## F. Inventory & 4-Store Management

| Feature | Status | Live DB Exercised? | Evidence & Gap Summary |
|---|---|---|---|
| 4-Store Register (`kitchen`, `pharmacy`, `housekeeping`, `maintenance`) | **PARTIAL** | Yes (`58` items, `510` movements) | All 4 stores seeded; no item edit/deactivate UI; `maintenance_spares` lacks dedicated outbound type (`AUD-028`). |
| Negative Stock Prevention | **PARTIAL** | Yes (`0` negative items) | `InventoryService` uses `lockForUpdate()`; `storeStockTake()` bypasses it; DB lacks `CHECK (>= 0)`. |
| FEFO Batch & Expiry Tracking | **BROKEN** | Yes (`30` batches) | MySQL `ORDER BY expiry_date` sorts `NULL` first; batch shortage doesn't throw; transfers strip batch/expiry; write-off omits `batch_id` (`AUD-028`). |
| Stock Valuation (Weighted Average Cost) | **BROKEN** | Yes | Overwrites `unit_avg_cost` with latest cost instead of weighted average (`AUD-028`). |
| Physical Stock-Takes & Variance Approval | **BROKEN** | No (`0` rows) | Bypasses `InventoryBatch`, auto-approves via `roleEnum()`, lacks SoD, loses +/- sign (`AUD-028`). |
| Inter-Centre Stock Transfers | **BROKEN** | No (`0` rows) | Tautological auth lets Cook/Nurse dispatch any store; Storekeeper locked out in UI; single-centre can dispatch HQ stock; loses batch/expiry (`AUD-012`, `AUD-028`). |

---

## G. HR & Aftercare

| Feature | Status | Live DB Exercised? | Evidence & Gap Summary |
|---|---|---|---|
| HR Employee Directory | **PARTIAL** | Yes (`users` table) | Read-only directory; includes inactive users; leaks `base_salary` to `hr.view`; no staff contract/NIDA/TIN/NSSF/bank details (`AUD-029`). |
| HR Attendance | **BROKEN** | No (`0` rows) | `hr.view` can write attendance (`AUD-012`); no GET date filter; N+1 writes without transaction (`AUD-029`). |
| HR Leave Management | **PARTIAL** | No (`0` rows) | Zero permission check on `storeLeave()`; cross-centre `user_id` bug; no balances/overlap/sync (`AUD-012`, `AUD-029`). |
| HR Shifts & Performance Appraisals | **MISSING** | No | No shift roster templates or performance tables (`AUD-029`). |
| HR Payroll Generation & Approval | **BROKEN** | No (`0` rows) | Hardcoded `750,000` fallback & `10%` NSSF; allows duplicate runs; marks `paid` bypassing Finance; no payslips (`AUD-029`). |
| Aftercare Follow-Ups & Relapse Alerts | **BROKEN** | No (`0` rows) | `aftercare.complete` unwired in UI & missing relapse alert; no discharge auto-handoff; no Client 360 tab; no reports (`AUD-030`). |
| Aftercare Clinical PHI Isolation | **COMPLETE** | Verified by tests | Strict firewall confirmed; close minor `?substance=` filter (`AUD-013`). |

---

## H. Dashboards, Reports, Settings & Deployment

| Feature | Status | Live DB Exercised? | Evidence & Gap Summary |
|---|---|---|---|
| Role-Specific Executive/Operational Dashboard | **BROKEN** *(PHI + KPIs)* | Yes | Cross-centre clinical PHI leak (`AUD-007`), legacy OPD Doctor queue (`0`), truncated High-Risk count (`5`), `12/3` meals bug, missing Approval Inbox queues (`AUD-031`). |
| Official Reports Hub (`RPT-01`..`RPT-20`) | **PARTIAL / BROKEN** | Yes | `RPT-07`/`RPT-10` complete; `RPT-04`/`RPT-05` empty stubs; `RPT-20` broken DOM/filters; unprotected `exportCsv()` fallback (`AUD-010`); Hub KPI leaks (`AUD-013`); missing pagination & filter passthrough (`AUD-032`). |
| Standalone `reception.reports` & `cashier.reports` | **BROKEN** | Yes | Siloed outside sidebar/Hub; `cashier.reports` renders zero detail tables, has CSV formula injection & zero audit log (`AUD-010`, `AUD-032`). |
| Enterprise Settings Center (`/settings/center`) | **BROKEN** *(Potemkin)* | Partial (`app_settings=6`, `centre_settings=0`) | `31/39` settings & `100%` of `CentreSetting` overrides are never read (`AUD-033`); duplicates `/settings` & `/admin/users` (`AUD-034`). |
| Legacy Settings (`/settings`) | **BROKEN** *(Security)* | Yes (`114` lookups) | `updatePolicies()` privilege escalation & negative tariff overrides (`AUD-009`); broken Password Generator Copy button (`AUD-034`). |
| Navigation & Breadcrumbs | **PARTIAL** | Yes | Manager `403` trap on `admin.users`; Finance overloaded (`7` links); `cashier.*`/`approvals.*` breadcrumbs broken (`AUD-031`). |
| Backup Tooling & Production Deployment | **PARTIAL** / **NOT VERIFIED** *(Off-Host)* | Local staging only | Full `shms_db` dump + standalone dry-run verified RBAC restore CLI exist locally; **no off-host archive**, no scheduled backups, `.env` still local/debug (`AUD-035`). |
| Live Browser UAT Across All 4 Centres | **NOT VERIFIED** | N/A | Automated PHPUnit suite (`78/78`) runs against SQLite `:memory:`; full live-browser multi-centre UAT pending Phase 9. |
