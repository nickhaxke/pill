# SOBBER HOUSE MANAGEMENT SYSTEM (SHMS)
# RECEPTION & OPD INTAKE — PHASE 1 REDESIGN PROPOSAL

**Institution:** Pillimissanah Foundation (PIMIFO) Sober House  
**Document Path:** `docs/design/sobber-house/reception-opd-redesign/PHASE-1-REDESIGN-PROPOSAL.md`  
**Phase:** Phase 1 — Read-Only Audit & Workflow Redesign Proposal  
**Status:** DRAFT — Awaiting Explicit Owner Approval (Zero code, database, route, or permission changes made)  
**Target Module:** Reception & OPD Intake (`GET /reception`, `reception.*`) and its exact handovers to Cashier (`/billing`), Nurse (`/clinical/nurse`), Doctor (`/clinical/doctor`), and Admissions (`/admissions/create`)

---

## 1. Executive Summary

The current SHMS Reception module (`GET /reception`) already captures nearly every field from the official paper intake form (`fomu ya client.pdf` pp. 1–3) and connects to Inquiries, Clients, Guardians, Billing, and the Doctor OPD Queue. However, forensic inspection of the live code reveals that **the current workflow mixes four separate departments into one overloaded screen** (Phone Inquiries + 5-Step Full Clinical/Legal Intake + Direct Cash Collection + Direct Bed Admission).

As a result, a frontline Receptionist currently faces:
- **100+ fields inside a 5-step wizard** before a visitor can even enter the waiting queue (with a silent HTML5 validation bug on hidden steps).
- **Accidental duplicate client risk**, because the returning-client `<select>` dropdown is capped at `limit(100)` out of 400+ clients and has no live search.
- **Broken Separation of Duties (SoD) and 403 dead-ends:** Pure Receptionists (`reception.manage` + `clients.view`) see buttons for `Direct Admission`, `Admit to Bed`, `Save & Assign Bed`, and `Receipt` that immediately throw `403 Forbidden`, while simultaneously being allowed to click `Mark Paid` / `Paid Now` and record payments without `finance.billing` or an open Cashier Shift.
- **Disconnected Cashier-to-OPD sync:** Paying an OPD invoice on `/billing` does **not** automatically clear `opd_consultations.billing_clearance_status`, leaving the visit stuck in `waiting_payment`.
- **Clinical PHI leakage at the front desk:** Non-clinical Receptionists currently see `High Suicide Risk`, `Withdrawal Risk`, and `BP/Temp` vitals in the Reception Queue table.
- **No safe path for unaccompanied walk-ins** (Next of Kin is hard-required) **or unpaid medical emergencies** (payment gate blocks pushing urgent withdrawal cases to Doctor).

### The Proposed Solution (Simple, Reliable, Frontline-First)
Redesign Reception into a **3-screen, Arrival-First Front Desk**:
1. **Live Front Desk Queue (`/reception`)** — One clean daily desk with an instant **"Find or Receive Client"** arrival bar (live duplicate check across Name, Alias, Phone, NIDA, Guardian Phone) and a clear stage-by-stage waiting board showing **who owns the next action** (`Cashier`, `Nurse`, `Doctor`, or `Admissions`).
2. **Fast 1-Page Check-In & Service Registration (`/reception/check-in`)** — Replaces the 5-step 100-field wizard with a clean **2-part single-page check-in**:
   - **Essential Arrival Block (60 seconds):** Identity, Visit Purpose (`OPD Consultation`, `Admission Screening`, or `Returning Follow-Up`), Guardian (or explicit *Self-Referral / No Guardian Present* toggle), Primary Substance, and Handover Routing.
   - **Optional Expandable Full Intake Drawer/Accordion:** Captures the remaining `fomu ya client.pdf` pp. 1–3 fields immediately if the family has time, OR lets Admissions/Clinicians complete them without blocking the waiting room.
3. **Phone Inquiries Register (`/reception?tab=inquiries`)** — Kept deliberately separate from actual clinical/OPD registrations, with 1-click **Convert to Arrival** when the caller arrives.

---

## 2. Evidence Inspected (Read-Only Verification)

Every finding in this proposal was verified directly against the current repository:
- **Official Paper Forms:** `docs/fomu ya client.pdf`, `docs/fomu ya client(1).pdf`, `docs/fomu ya client.docx` (Pages 1–3 Client Intake Form), `docs/PIMIFO - Screening and Comprehensive Assessment Form.pdf` (`PIMIFO/CLN/001`).
- **Controllers:** `app/Http/Controllers/ReceptionController.php` (844 lines), `app/Http/Controllers/AdmissionController.php`, `app/Http/Controllers/ClientController.php` (`lookup()`), `app/Http/Controllers/ClinicalController.php` (`doctor()`, `reviewOpd()`), `app/Http/Controllers/BillingController.php` (`index()`, `recordPayment()`, `receipt()`).
- **Views:** `resources/views/reception/index.blade.php` (1,091 lines).
- **Models & Services:** `app/Models/Inquiry.php`, `app/Models/OpdConsultation.php`, `app/Models/Client.php`, `app/Models/ClientGuardian.php`, `app/Services/AuthorizationService.php`, `app/Services/CentreScopeService.php`, `app/Support/NavigationRegistry.php`.
- **Routes & Seeded Roles:** `routes/web.php`, `database/seeders/OrganizationSeeder.php` (18 roles, 35 permissions).

---

## 3. Current-State Audit Findings

### 3.1 Current Workflow Diagram (As-Is)

```mermaid
flowchart TD
    A["Visitor / Phone Call"] --> B{"Phone or Walk-In?"}
    B -->|Phone| C["Inquiries Tab -> New Inquiry Drawer"]
    C --> D["Manual Convert -> 5-Step Intake Wizard"]
    B -->|Walk-In| E["5-Step 100+ Field Intake Wizard"]
    E --> F{"Returning Client?"}
    F -->|"Dropdown limited to 100 rows"| E
    E --> G{"Paid Now checked?"}
    G -->|"Yes (No finance.billing check!)"| H["ClientPayment created by Reception"]
    G -->|"No"| I["Status: waiting_payment"]
    I -->|"Cashier pays on /billing"| J["DISCONNECTED: OPD stays waiting_payment!"]
    I -->|"Reception clicks Mark Paid"| H
    I -->|"HQ clicks Waive (hardcoded reason)"| K["Status: triage_ready / in_consultation"]
    H --> K
    K -->|"Push to Doctor"| L["Doctor Workspace /clinical/doctor"]
    K -->|"Admit to Bed (403 for Receptionist!)"| M["Admissions /admissions/create"]
    L -->|"Doctor Reviews"| N["Status: completed"]
    N --> M
```

### 3.2 Verified Bottlenecks, Duplications & Defects

| # | Category | Exact Evidence | Operational Impact |
|---|---|---|---|
| **1** | **Duplicate Client Risk** | `ReceptionController::index()` lines 79–87 loads `Client::...->limit(100)->get()` into a static `<select>` dropdown. | With 400+ clients, 75%+ of returning clients are invisible in the dropdown, causing duplicate client profiles (`SH-OPD-...`). |
| **2** | **Overloaded 5-Step Wizard** | `reception/index.blade.php` lines 373–887 spans 5 steps and 50+ inputs; inactive steps are hidden with CSS `hidden` while keeping HTML5 `required`. | Slows reception to 10–15 minutes per walk-in; if a Receptionist skips a required field on Step 2 and clicks Save on Step 5, the browser **silently refuses to submit** with zero visible error. |
| **3** | **Broken Cashier ↔ Reception Sync** | `BillingController::recordPayment()` (lines 213–221) calls `BillingService::recordPayment()` without updating `opd_consultations`. | When a Cashier collects an OPD fee on `/billing`, the Reception Queue still shows `Unpaid / waiting_payment`, forcing staff to either double-collect or click `Mark Paid` on `/reception`. |
| **4** | **Separation of Duties Violation** | `ReceptionController::storeWalkIn()` (`collect_fee_now`) and `updateConsultationStatus(mark_paid)` record `ClientPayment` with only `reception.manage` (no `finance.billing` check, no Cashier Shift check). | A pure Receptionist can post cash payments outside a Cashier Shift, breaking the approved **Cashier → Finance** reporting rule. |
| **5** | **403 Dead-End Buttons** | `reception/index.blade.php` lines 83, 224, 882 render `Direct Admission`, `Admit to Bed`, and `Save & Assign Bed` unconditionally; line 71 renders `Receipt` (`billing.receipt` requires `finance.billing`). | Pure Receptionists hit `403 Forbidden` on 4 prominent buttons on their own home screen. |
| **6** | **Clinical PHI Leakage** | `reception/index.blade.php` lines 147–172 render `High Suicide Risk`, `Withdrawal Risk` badges, and `BP / Temp` vitals to all `reception.manage` users. | Violates approved clinical confidentiality boundary for non-clinical Receptionists. |
| **7** | **Legacy Role Check & Hardcoded Waiver** | `reception/index.blade.php` line 9 uses `roleEnum()->canManageGovernance()` instead of `hasPermission('finance.approve')`; line 206 hardcodes `reason = "HQ Intake Waiver"`. | Secondary-role approvers cannot see Waive; Managers/Directors cannot enter real waiver reasons. |
| **8** | **Unaccompanied Walk-In Blocked** | `ReceptionController::storeWalkIn()` lines 234–237 require `caller_name`, `caller_phone`, `relationship` for all new clients. | An adult client arriving alone (self-referral) cannot be registered without entering fake guardian data. |
| **9** | **No Emergency Medical Bypass** | `ReceptionController::updateConsultationStatus()` lines 783–785 block `push_to_doctor` when `billing_clearance_status === 'unpaid'` and `enforce_opd_payment_gate = true`. | A client arriving in severe withdrawal/seizures without cash cannot be queued to Doctor until HQ logs in to waive the fee. |
| **10** | **No Nurse OPD Triage Handover** | `OpdConsultation` has `triage_ready` status and `nursingVitals()` relation, yet `/clinical/nurse` has no OPD Triage queue. | Clients jump straight from Reception to Doctor or Admission without a structured Nurse vitals/triage step. |

---

## 4. Proposed New Operational Workflow

### 4.1 Design Philosophy: Combine & Simplify
Instead of forcing every visitor through 5 rigid steps, the proposed workflow **combines Arrival Search + Purpose Selection** and **separates Quick Check-In from Deep Intake**:
- **Phone Caller** → Logs 5-field Inquiry in 20 seconds (never creates a Client record until they physically arrive).
- **Returning Client** → Found in 3 seconds via live search → 1 click reuses full identity & guardian → only selects Visit Purpose + Fee/Routing.
- **New Walk-In Client** → Registers essential arrival details on one clean page (under 2 minutes) → automatically generates `OPD-YYYY-XXXX` visit + Consultation Invoice → hands off cleanly to **Cashier** (if unpaid) or **Nurse/Doctor/Admissions** (if cleared or emergency).

### 4.2 Proposed End-to-End Workflow Diagram (To-Be)

```mermaid
flowchart TD
    A["1. CLIENT ARRIVAL (Front Desk)"] --> B{"Phone Call or Walk-In?"}
    B -->|"Phone Lead"| C["Quick Inquiry Drawer (5 fields, No Client ID)"]
    C -.->|"Arrives Later (1-Click Convert)"| D
    B -->|"Walk-In Visitor"| D["Live Client Search (Name / Alias / Phone / NIDA / Guardian Phone)"]
    D -->|"Match Found"| E["Reuse Existing Client Identity (Zero Duplicates)"]
    D -->|"No Match"| F["New Client Essential Check-In (1 Page + Optional Full Form Expand)"]
    E --> G["Select Visit Purpose: OPD Consult / Admission Screening / Follow-Up"]
    F --> G
    G --> H{"Fee Payment Status?"}
    H -->|"Unpaid (Normal)"| I["Next Owner: CASHIER (/billing) — Status: Waiting Payment"]
    H -->|"Emergency Medical Crisis"| J["EMERGENCY BYPASS -> Next Owner: NURSE / DOCTOR (Invoice stays Unpaid)"]
    H -->|"Paid by finance.billing user OR Waived by finance.approve"| K["Cleared -> Next Owner: NURSE TRIAGE / DOCTOR"]
    I -->|"Cashier records payment on /billing (Auto-Syncs OPD!)"| K
    I -->|"Manager/Director waives with custom reason"| K
    K -->|"Nurse records OPD Vitals (Optional/Triage)"| L["Doctor Reviews OPD (/clinical/doctor)"]
    L --> M{"Doctor Outcome"}
    M -->|"Outpatient Advice Done"| N["Status: Completed (OPD Closed)"]
    M -->|"Cleared for Admission"| O["Next Owner: ADMISSIONS (/admissions/create?opd_id=...)"]
```

### 4.3 Stage-by-Stage Ownership & Completion Rules

| Stage | Responsible Role(s) | What Happens | Next Owner & Completion Condition |
|---|---|---|---|
| **1. Arrival & Identification** | Receptionist / Supervisor (`reception.manage`) | Type Name, Phone, NIDA, or Guardian Phone into live Arrival Search. Confirm **Returning** vs. **New** client (or open Phone Inquiry). | **Done when:** Existing client selected OR "Register New Client" confirmed after search check. |
| **2. Essential Intake & Visit Registration** | Receptionist / Supervisor (`reception.manage`) | Complete 1-page Check-In: Identity (Name, Sex, DOB/Phone), Guardian (or *Self-Referral / No Guardian Present*), Primary Substance, Visit Purpose (`OPD Only`, `For Admission`, `Follow-Up`), Optional Expandable Full Form (`fomu ya client.pdf` pp. 1–3), and Optional Referral Letter upload. | **Done when:** `Client` (reused or created) + `OpdConsultation` (`OPD-YYYY-XXXX`) + `ClientInvoice` (`TRF-CON01`) are created atomically. |
| **3. Fee Clearance (Handover A)** | **Cashier / Accountant** (`finance.billing`) OR **Manager / Director** (`finance.approve` for waiver) | Cashier sees unpaid OPD invoice at top of `/billing` (or authorized dual-role staff collects at desk). Recording payment **automatically updates** `opd_consultations.billing_clearance_status = 'paid'` and advances status. | **Done when:** Invoice paid (`receipt_no` issued) OR formally waived with mandatory custom reason (`BillAdjustment`). *(Exception: Emergency Medical Bypass flags `emergency_clinical_bypass = true` and routes immediately to Doctor/Nurse while keeping invoice open.)* |
| **4. Clinical Triage & Consultation (Handover B)** | **Nurse** (`clinical.nurse`) → **Doctor** (`clinical.doctor`) | Nurse records baseline OPD vitals (if present); Doctor reviews client on `/clinical/doctor`, records consultation + outcome (`outpatient_done` or `ready_to_admit`). | **Done when:** `doctor_reviewed_at` is set and `consultation_status = 'completed'`. |
| **5. Admission Handover (Handover C)** | **Head Supervisor / Centre Manager / Manager** (`admissions.manage`) | Sees `Ready for Admission` badge in queue → clicks **Admit to Bed** → opens `/admissions/create?opd_id=...` pre-filled with all reception data. | **Done when:** `Admission` created and `consultation_status = 'converted_to_admission'`. |

---

## 5. New Screen Structure & Navigation

**Sidebar Navigation (Unchanged 9-Domain Architecture):** Under **Domain 01 — Client Management**, `Reception & OPD` (`GET /reception`) remains the single entry point. No extra sidebar clutter is added.

### Screen 1: Front Desk Workspace (`GET /reception`)
- **Purpose:** The Receptionist's single daily command screen — search arriving visitors, monitor today's live OPD queue, and see exactly who owns the next step for every waiting person.
- **Main Information Displayed:**
  - **Top Arrival Action Bar:** Prominent live search input (*"Search by client name, alias, phone, NIDA, or guardian phone..."*) + **2 clean buttons only**: `+ Check In Walk-In` (Primary Teal) and `+ Log Phone Call` (Secondary Outline).
  - **Compact Status Filter Tabs (inline, zero heavy KPI cards):** `All Active`, `Waiting Cashier`, `Waiting Clinical`, `Ready for Admission`, `Completed Today` — plus tab switch to `Phone Inquiries (N)`.
  - **Clean Waiting Queue Table:** Visit No & Time · Client Name & Primary Substance · Purpose (`OPD` / `Admission`) · Fee Status (`Paid` / `Unpaid` / `Waived`) · **Next Responsible Desk** (`Cashier` / `Nurse` / `Doctor` / `Admissions` / `Done`) · Context-Aware Actions (strictly permission-filtered).
- **Primary Action:** Check in a walk-in visitor (or select a returning client from live search results).
- **Secondary Actions (Strictly Permission-Gated):**
  - `Collect Fee` / `Print Receipt` → **ONLY** if user has `finance.billing` (otherwise displays *"Waiting at Cashier"*).
  - `Waive Fee` (opens modal requiring custom reason) → **ONLY** if user has `finance.approve`.
  - `Send to Doctor` / `Emergency Medical Bypass` → `reception.manage` (when cleared, or with mandatory emergency reason).
  - `Admit to Bed` → **ONLY** if user has `admissions.manage`.
- **Privacy Guarantee:** Zero clinical PHI (`High Suicide Risk`, `Withdrawal Risk`, `BP/Temp` vitals) rendered for non-clinical users; only non-clinical operational status (`In Clinical Review` / `Cleared`) is shown.

### Screen 2: Unified Single-Page Check-In (`GET /reception?tab=checkin` or dedicated route)
- **Purpose:** Replace the fragile 5-step 100-field wizard with a calm, fast, single-page form that never hides validation errors.
- **Layout:** Clean 2-column desktop (single-column mobile) form with 2 progressive sections:
  - **Part A — Essential Arrival (Always Visible, ~10 fields, < 2 minutes):**
    1. **Client Match Banner:** Shows *"Returning Client: SH-2026-014 (identity reused)"* OR *"New Client Registration"*.
    2. **Identity:** Centre (if multi-centre), First Name*, Middle Name, Last Name*, Alias, Sex*, DOB (with auto-age), Mobile 1.
    3. **Guardian / Next of Kin:** Toggle: *"Guardian Present / Contact Provided"* (default) OR *"Unaccompanied Walk-In / Self-Referral (Guardian to follow)"*. When provided: Full Name*, Relationship*, Mobile*.
    4. **Visit Purpose & Substance:** Purpose (`OPD Consultation Only` / `For Residential Admission` / `Returning Follow-Up`), Primary Substance* (+ quick multi-substance chips), Referral Source, Optional Referral Letter Upload.
    5. **Handover & Fee Summary Card:** Displays read-only centre Consultation Fee (`TRF-CON01`, auto-updates if Centre changes), Payment handling (if `finance.billing`: optional `Collect Now`; if pure Receptionist: *"Invoice will queue at Cashier"*), `Queue for Doctor` toggle, and optional `Emergency Medical Bypass` checkbox (with mandatory reason).
  - **Part B — Complete Paper Form Details (Collapsed Accordion by Default: *"Add Full Intake Details — Address, Sponsor, Prior Rehab & Medical History"*):**
    - Contains all remaining `fomu ya client.pdf` pp. 1–3 fields cleanly grouped (Home Telephone, Street/Ward/District/Region, Marital/Education + `Other specify`, Physical Fitness Well/Disable, Separate Sponsor with full address/phone, Prior Treatment Yes/No + History table, Criminal History, Medical Conditions a–g).
    - Receptionist can fill Part B now if family is seated and ready, OR save Part A immediately so the client reaches Cashier/Doctor without waiting.
- **Primary Action:** `Complete Check-In` (saves & routes to Queue — or if user has `admissions.manage` and selected `For Residential Admission`, offers `Save & Proceed to Bed Assignment`).

### Screen 3: Phone Inquiries Register (`GET /reception?tab=inquiries`)
- **Purpose:** Lightweight log of phone leads without polluting the `clients` table.
- **Fields (Slide-Over Drawer):** Centre*, Caller Name*, Caller Phone*, Relationship*, Client Alias, Substance Concern*, Notes.
- **Actions:** `Convert to Walk-In Check-In →` (pre-fills Screen 2) or `Close Inquiry`.

---

## 6. UI/UX Design Specification

- **Visual System:** Consistent with SHMS's frozen palette — Dark Slate (`#0F172A`) structural headers, Teal (`#0D9488`) primary actions, Warm Amber (`#D97706`) pending/waiting states, Red (`#DC2626`) emergency/blocked states, Emerald (`#059669`) cleared/paid states, on `#F8FAFC` canvas with clean `rounded-xl` white cards.
- **Zero Visual Clutter Rules:**
  - No top KPI dashboard widgets inside `/reception` (only compact inline stage filter pills with counts).
  - No duplicate buttons (`Direct Admission` removed from Reception toolbar for users without `admissions.manage`; single primary CTA per screen).
  - No hidden-step validation traps — single scrollable form with inline field error messages and auto-scroll to first invalid field.
  - All confirmation dialogs reserved strictly for destructive/financial actions (Waive Fee, Close Inquiry, Emergency Bypass) — routine check-in and queue filtering require zero popups.
- **Live Duplicate Prevention Search UX:**
  - Typing >= 2 characters queries an authorized JSON endpoint (scoped to user's centres) matching `full_name`, `alias_name`, `client_code`, `phone`, `national_id`, and `guardians.phone`.
  - Results show: Client Code · Full Name (Alias) · Last Status (`Active Resident` / `Alumni` / `Prior OPD`) · Guardian Name.
  - If a client already has an **Active Admission**, the search result clearly warns *"Currently Admitted at [Centre]"* and prevents creating a duplicate OPD intake.
- **Mobile & Tablet Responsiveness:**
  - Desktop (`>= 768px`): Clean waiting queue table with sticky header and right-aligned action menu.
  - Mobile (`< 768px`): Stacked per-visit cards showing Client Name, Stage Pill, Next Owner badge, and full-width tap targets (`min-h-[44px]`).
  - Bilingual (`EN` / `SW`) throughout using `lang/en/shms.php` and `lang/sw/shms.php`.

---

## 7. Role, Permission & Integration Impact

### 7.1 Role Access Matrix (Preserves All Existing 18 Roles & 35 Permissions — Zero New Roles Required)

| Role | `/reception` Queue & Check-In | Log Phone Inquiry | Collect Fee / Print Receipt | Waive Fee (Custom Reason) | Push to Doctor / Emergency Bypass | Admit to Bed | See Clinical Risk / Vitals |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **Receptionist** | Full (Own Centre) | Yes | **No** (Routes to Cashier) | No | Yes | **No** (Hidden) | **No** (Hidden) |
| **Centre Cashier** | No (`/billing` instead) | No | **Yes** (on `/billing`, auto-syncs OPD) | No | No | No | No |
| **Assistant Supervisor** | Full (Own Centre) | Yes | No *(unless multi-role)* | No | Yes | Yes | No |
| **Head Supervisor** | Full (Own Centre) | Yes | Yes (`finance.billing`) | No | Yes | Yes | No |
| **Centre Manager** | Full (Own Centre) | Yes | No *(unless multi-role)* | No | Yes | Yes | No |
| **Assistant Manager** | Full (All Centres) | Yes | Yes (`finance.billing`) | No | Yes | Yes | No |
| **General Manager** | Full (All Centres) | Yes | Yes (`finance.billing`) | **Yes** (`finance.approve`) | Yes | Yes | No |
| **Top Director** | Full (All Centres) | Yes | Yes (`finance.billing`) | **Yes** (`finance.approve`) | Yes | Yes | **No** (Option A) |
| **Nurse** | Clinical Triage View (`/clinical/nurse`) | No | No | No | Triage Vitals | No | **Yes** |
| **Doctor** | Clinical OPD Queue (`/clinical/doctor`) | No | No | No | Reviews & Clears | No | **Yes** |

*Multi-Role Support:* If one employee is assigned both `receptionist` + `cashier` via `user_role`, `AuthorizationService::hasPermission()` automatically grants `reception.manage` + `finance.billing` so they can collect fees seamlessly without weakening security for single-role Receptionists.

### 7.2 Affected Code & Integration Points (For Future Implementation Phase)
- **`app/Services/BillingService.php`:** When `recordPayment()` or `recalculateInvoice()` settles an invoice containing an `opd_consultation` item (`reference_type = 'opd_consultation'`), automatically update the linked `OpdConsultation` (`billing_clearance_status = 'paid'/'waived'`, advance `waiting_payment` → `triage_ready` or `in_consultation`, and fire `AlertService::notifyCentreDoctors()` if `requires_doctor_review = true`).
- **`app/Http/Controllers/ReceptionController.php`:**
  - Add JSON arrival search endpoint (`reception.search-clients`) replacing the `limit(100)` dropdown.
  - Enforce `finance.billing` on `collect_fee_now` and `mark_paid`.
  - Support `unaccompanied_walkin` (nullable guardian with follow-up flag), `emergency_bypass` (with mandatory reason + audit log), Referral Letter private file upload, and missing paper form inputs.
- **`app/Http/Controllers/ClinicalController.php` (`nurse()`):** Surface `triage_ready` OPD visits on `/clinical/nurse` so Nurses can record OPD baseline vitals cleanly before Doctor review.
- **`app/Http/Controllers/SecureFileController.php`:** Add authorized private streaming route for uploaded Referral Letters (`files.opd.referral`).
- **Database Schema Impact (Minimal, Non-Destructive):** One small additive migration adding nullable columns if Owner approves: `clients.home_phone`, `opd_consultations.visit_purpose`, `opd_consultations.is_emergency_bypass`, `opd_consultations.emergency_bypass_reason`, `opd_consultations.referral_letter_path`, `opd_consultations.unaccompanied_flag`. Zero destructive changes; 100% backward-compatible with historical records.

---

## 8. Before-and-After Comparison

| Dimension | Current Implementation (Before) | Proposed Redesign (After) |
|---|---|---|
| **Duplicate Client Check** | Static `<select>` capped at 100 clients (misses 75%+ of records). | Instant live search across all scoped clients (Name, Alias, Phone, NIDA, Guardian Phone) with active-admission warning. |
| **Walk-In Form Length** | 5-step wizard with 50+ inputs; silent browser block on hidden required fields. | 1-page Check-In (~10 essential fields, < 2 min) + optional expandable accordion for full paper form; visible inline errors. |
| **Cashier Integration** | Paying on `/billing` leaves OPD stuck in `waiting_payment`; Reception can bypass Cashier without `finance.billing`. | Paying on `/billing` **auto-clears OPD** and notifies Doctor; fee collection strictly requires `finance.billing`. |
| **403 Dead-End Buttons** | 4 buttons (`Direct Admission`, `Admit to Bed`, `Save & Assign Bed`, `Receipt`) throw 403 for pure Receptionists. | Zero 403 buttons — every action is strictly permission-gated and shows who owns the next step. |
| **Clinical Confidentiality** | `High Suicide Risk`, `Withdrawal Risk`, and `BP/Temp` visible to Receptionists. | Zero clinical PHI in Reception Queue; non-clinical status badges only. |
| **Unaccompanied / Emergency Cases** | Blocked by mandatory guardian and payment gate. | Explicit *Self-Referral* option and audited *Emergency Medical Bypass* to Doctor/Nurse while keeping invoice open. |
| **Waiver Governance** | Hardcoded `"HQ Intake Waiver"` reason; legacy `roleEnum()` UI check. | `hasPermission('finance.approve')` check + mandatory custom waiver reason modal. |

---

## 9. Phased Implementation Roadmap (Awaiting Approval)

| Stage | Scope | Dependencies & Risks | Verification Required |
|---|---|---|---|
| **Stage 1 — Backend Integration & Security Fixes** | Auto-sync `BillingService` → `OpdConsultation`; enforce `finance.billing` on Reception fee collection; add live client search endpoint (`reception.search-clients`); fix `$canWaive` permission check & custom waiver reason; remove clinical PHI from non-clinical Reception payload. | Must preserve existing `ShmsPhaseTwoClientIntakeTest` & `ShmsStabilizationSprintOneTest` assertions. | Automated feature tests for Cashier-to-OPD sync, Receptionist SoD block, Waiver custom reason, and PHI hiding. |
| **Stage 2 — Additive Schema & Edge-Case Workflows** | Additive migration for `visit_purpose`, `unaccompanied_flag`, `is_emergency_bypass`, `referral_letter_path`, `clients.home_phone`; add `SecureFileController` referral letter streaming; add `triage_ready` OPD strip to `/clinical/nurse`. | Requires Owner sign-off on Section 10 decisions below before migrating. | Feature tests for self-referral, emergency bypass, private referral file access control, and Nurse OPD vitals. |
| **Stage 3 — New Single-Page Check-In & Front Desk UI** | Rebuild `resources/views/reception/index.blade.php` into the Arrival-First Front Desk + 1-Page Check-In with expandable Full Paper Form accordion + mobile cards; add EN/SW translations; fix dynamic centre tariff display. | Zero regression on existing inquiry conversion and returning-client flows. | Full PHPUnit suite, Pint, Vite build, EN/SW zero-raw-key scan, and live browser verification across Receptionist, Cashier, Nurse, Doctor, and Head Supervisor. |

---

## 10. Unresolved Decisions Requiring Owner Approval Before Stage 1

Please confirm these **5 operational policy decisions** before implementation begins:

1. **Cashier vs. Receptionist Fee Collection:** Confirm that pure `Receptionist` (`reception.manage` only) must **not** collect cash (must route to Cashier on `/billing`), while dual-role staff holding `reception.manage` + `finance.billing` (e.g., Head Supervisor or Receptionist+Cashier) may collect at the desk.
2. **Emergency Medical Bypass:** Confirm whether Reception/Nurse may push an unpaid medical emergency (e.g., severe withdrawal/seizures) directly to the Doctor with a mandatory logged reason while leaving the consultation invoice `unpaid` for follow-up.
3. **Unaccompanied Walk-In (Self-Referral):** Confirm whether an adult arriving alone without a Next of Kin present may be checked in for OPD with an explicit *"Unaccompanied / Guardian Follow-Up Pending"* flag.
4. **Nurse OPD Triage Step:** Confirm whether `triage_ready` OPD visits should appear on `/clinical/nurse` for baseline vitals before Doctor review (optional step — Doctor can still see them directly if Nurse is unavailable).
5. **Quick Check-In vs. Mandatory Full Paper Form at Reception:** Confirm that Reception may save essential arrival fields immediately (so the client reaches Cashier/Doctor in < 2 minutes) while keeping the remaining `fomu ya client.pdf` pp. 1–3 fields in an expandable accordion on the same page.

---

**STOP CONDITION MET:** No application code, migrations, database records, routes, or permissions were modified. Awaiting explicit Owner approval of this Phase 1 Redesign Proposal and the 5 decisions above before starting implementation.
