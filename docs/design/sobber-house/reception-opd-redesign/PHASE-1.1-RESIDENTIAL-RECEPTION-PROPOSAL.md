# SOBBER HOUSE MANAGEMENT SYSTEM (SHMS)
# PHASE 1.1 — RESIDENTIAL REHABILITATION RECEPTION REDESIGN PROPOSAL

**Institution:** Pillimissanah Foundation (PIMIFO) Sober House  
**Document Path:** `docs/design/sobber-house/reception-opd-redesign/PHASE-1.1-RESIDENTIAL-RECEPTION-PROPOSAL.md`  
**Phase:** Phase 1.1 — Read-Only Audit & Residential Workflow Refinement  
**Status:** DRAFT — Awaiting Explicit Owner Approval (Zero code, database, migration, route, role, or permission changes made; original `PHASE-1-REDESIGN-PROPOSAL.md` preserved)

---

## 1. Revised Executive Summary

Following the Owner's authoritative business confirmation, **Pillimissanah Foundation (PIMIFO) Sober House operates strictly as a RESIDENTIAL REHABILITATION CENTRE — NOT a hospital and NOT an Outpatient Department (OPD).**

The previous Phase 1 proposal inherited the legacy codebase's hospital-style OPD architecture (`OPD-YYYY-XXXX` visit numbers, `TRF-CON01` OPD consultation invoices, OPD `waiting_payment` queues, and OPD-to-Doctor consultations). That model introduces unnecessary hospital steps and confuses frontline residential staff.

This Phase 1.1 specification completely replaces the OPD mental model with the true **8-Stage Residential Rehabilitation Intake Journey**:

> **1. Inquiry** → **2. Arrival & Identification** → **3. Administrative Admission Screening** → **4. Clinical Assessment** → **5. Admission Decision** → **6. Financial Clearance** → **7. Residential Admission & Bed Assignment** → **8. Resident Onboarding**

### Core Architectural Principles
- **Zero OPD Workflow:** No OPD registration, no OPD consultation fees, no OPD visit numbers, and no outpatient-only clinical queues in the target residential workflow.
- **Clear Departmental Ownership:** Reception handles arrival, identification, and administrative intake; Clinical Team owns medical/psychological assessment and emergency response; Authorized Leadership approves admission; Finance/Cashier handles residential admission charges and payments; Admissions assigns beds; Residential Care onboards the active resident.
- **Strict Clinical & Financial Separation:** Receptionists never view clinical PHI and never collect cash without `finance.billing`. Emergency medical care is never delayed by payment status.
- **Safe Legacy Compatibility:** All 29 existing codebase files referencing `opd_consultations` are audited and classified so historical records remain intact while the new residential workflow is introduced safely.

---

## 2. Residential Business Workflow (8 Stages)

| Stage | Name | Responsible Department & Permission | What Happens | Completion Condition / Handover |
|---|---|---|---|---|
| **Stage 1** | **Client Inquiry** | **Reception** (`reception.manage`) | Logs phone call, walk-in inquiry, family call, or institutional referral (caller info, prospective client alias, reason, referral source, substance concern). **Does NOT create a `Client` or `Admission` record.** | Inquiry logged (`new` / `follow_up` / `closed`) OR converted to **Stage 2** when person physically arrives. |
| **Stage 2** | **Client Arrival & Identification** | **Reception** (`reception.manage`) | Searches all scoped `clients` by Name, Alias, Phone, NIDA, or Guardian Phone to prevent duplicates. Identifies **Returning Client** vs. **New Client**. Records arrival date/time and arrival mode (`With Guardian`, `Institutional Referral`, or `Adult Self-Referral` — no fake guardian required). **Does NOT create an `Admission`.** | Unique `Client` identity confirmed (reused or newly registered) and residential intake case opened. |
| **Stage 3** | **Admission Screening (Administrative)** | **Reception** (`reception.manage`) | Captures short essential administrative data (`fomu ya client.pdf` pp. 1–3): Identity, Contacts, Guardian/Sponsor (if present), Referral Info, Reason for seeking residential rehab, administrative substance-use & prior rehab summary, supporting documents (referral letter / medical certificate). Remaining optional fields sit in an expandable accordion. **Zero clinical assessment fields shown.** | Administrative screening marked `Ready for Clinical Assessment` → handed over to **Clinical Team**. |
| **Stage 4** | **Clinical Assessment (and Emergency Protocol)** | **Clinical Team** (`clinical.nurse`, `clinical.doctor`, `clinical.psychologist`) | Clinical team evaluates medical history, withdrawal risk, physical exam/vitals, mental health & safety risk (`PIMIFO/CLN/001` Sec. E–R), and residential suitability. **Emergency Protocol:** If acute crisis (seizures, severe withdrawal, overdose, active self-harm) occurs at arrival, Reception triggers immediate **Emergency Clinical Alert** → Clinical team evaluates & stabilizes or initiates **External Hospital Referral** regardless of payment status; all actions and staff logged. | Clinical team records clinical recommendation (`Suitable for Residential Care`, `Needs Detox Supervision`, `External Hospital Referral Required`, or `Additional Assessment Needed`) → handed over to **Admission Decision**. |
| **Stage 5** | **Admission Decision** | **Authorized Management** (`admissions.approve`: Head Supervisor, Centre Manager, Program Manager, General Manager, Top Director) | Reviews administrative screening + non-confidential clinical clearance recommendation (never raw confidential therapy notes unless clinically authorized) and records one of **5 formal outcomes**: (1) `Approved for Residential Admission`, (2) `Pending Additional Assessment`, (3) `Pending Required Documentation`, (4) `Referred for External Medical Evaluation`, (5) `Not Approved` (mandatory reason). | If `Approved for Residential Admission` → handed over to **Finance / Cashier** (Stage 6) and **Admissions** (Stage 7). |
| **Stage 6** | **Financial Clearance** | **Finance / Cashier** (`finance.billing`; waivers/credit clearance require `finance.approve`) | Sets up `ClientBillingAgreement` (Family, Partial Sponsor, or Full Sponsor), posts applicable residential admission charges (`TRF-KIT01` Intake Kit, Refundable Caution Money, Month 1 `TRF-STD01`/`TRF-VIP01` stay rate — per centre/tier), records payments into `client_payments` inside an active Cashier Shift, or processes formal HQ Waiver / Approved Payment Plan (`finance.approve` + mandatory reason). Partial payments show `Partial` — never falsely marked `Fully Cleared`. | Financial status reaches `Cleared` OR `Approved Payment Plan / Sponsored` (`finance.approve`) → ready for **Bed Assignment**. |
| **Stage 7** | **Residential Admission & Bed Assignment** | **Admissions** (`admissions.manage` + `admissions.approve` verification) | Verifies Stage 5 approval, checks zero duplicate active admissions, verifies Stage 6 financial clearance (or approved credit/sponsor plan), locks & assigns an available appropriate bed (`rooms_beds.status = 'available'`), records admission date/time, 90-day probation end date, signed `Client Agreement Contract` (4-party names), belongings held in safe custody, and responsible admitting staff member. | `Admission` (`ADM-YYYYMMDD-XXXX`) created, bed marked `occupied`, `RPT-02` Intake & Belongings Sheet generated → handed over to **Residential Care Team**. |
| **Stage 8** | **Resident Onboarding** | **Residential Care Team** (`operations.write`) | Resident immediately enters active residential workflow (AM/PM Roll Call, 12-Step & recovery sessions, house orientation, room placement, ITP scheduling). Onboarding completion is recorded; full historical intake-to-admission chain is preserved. | **Reception's responsibility ends at Stage 3/7 handover.** Ongoing care belongs to Residential Operations & Clinical Teams. |

---

## 3. Inquiry-to-Resident Journey Diagram

```mermaid
flowchart TD
    S1["STAGE 1: Client Inquiry (Reception)<br/>Phone / Family / Walk-In / Referral<br/>No Client or Admission created"]
    S1 -->|"Arrives at Centre (Convert)"| S2
    W["Direct Walk-In Arrival"] --> S2

    S2["STAGE 2: Arrival & Identification (Reception)<br/>Live Search (Name / Alias / Phone / NIDA / Guardian)<br/>Reuse Returning Client OR Register New Client<br/>Record Arrival Time + Guardian / Adult Self-Referral"]
    S2 --> S3

    S3["STAGE 3: Administrative Admission Screening (Reception)<br/>Short Essential Form + Optional Expandable Paper Fields<br/>No Clinical PHI · No Cash Collection (unless finance.billing)"]
    S3 -->|"Acute Medical Crisis?"| EMG["EMERGENCY PROTOCOL<br/>Immediate Clinical Alert (Bypasses Payment)<br/>Stabilize / External Hospital Referral · Fully Audited"]
    S3 -->|"Standard Handover"| S4

    S4["STAGE 4: Clinical Assessment (Nurse / Doctor / Psychologist)<br/>Medical History · Withdrawal · Vitals · Risk · PIMIFO Sec. E-R<br/>Clinical Recommendation Only"]
    S4 --> S5

    S5{"STAGE 5: Admission Decision<br/>(admissions.approve)"}
    S5 -->|"Pending Assessment / Docs"| S4
    S5 -->|"External Hospital Referral"| HOSP["External Medical Referral (Logged)"]
    S5 -->|"Not Approved (Reason Recorded)"| REJ["Intake Closed — Not Admitted"]
    S5 -->|"Approved for Residential Admission"| S6

    S6["STAGE 6: Financial Clearance (Finance / Cashier)<br/>Residential Charges: Kit + Caution + Month 1 (Family/Sponsor)<br/>Payment (finance.billing) OR Waiver/Plan (finance.approve)<br/>Partial Payment != Full Clearance"]
    S6 --> S7

    S7["STAGE 7: Residential Admission & Bed Assignment<br/>(admissions.manage)<br/>Verify Approval + Clearance + No Active Stay<br/>Assign Available Bed · Sign Contract · Log Belongings"]
    S7 --> S8

    S8["STAGE 8: Resident Onboarding (Residential Operations)<br/>Active in Roll Call · Recovery Sessions · ITP Queue<br/>Reception Responsibility Complete"]
```

---

## 4. Reception Screen Specifications (3-Part Experience)

Reception remains a single entry point under **Domain 01 — Client Management** (`GET /reception`). Decorative KPI cards and hospital OPD widgets are removed.

### Screen A — Reception Workspace (`GET /reception`)
- **Purpose:** Clean daily arrival and intake-pipeline desk showing where every prospective resident currently stands and **which department owns the next action**.
- **Top Bar:**
  - **Live Client Arrival Search:** Instant search across Name, Alias, Client Code, Phone, NIDA, and Guardian Phone (shows Returning / Active Stay / Prior Alumni status before creating anything).
  - **2 Clear Actions Only:** `+ Register New Arrival` (Teal primary) and `+ Log Phone Inquiry` (Outline secondary).
- **Pipeline Filter Tabs (Inline Pills with Counts):**
  1. `Today's Arrivals`
  2. `Pending Screening` (Reception owns)
  3. `Awaiting Clinical Assessment` (Clinical Team owns)
  4. `Pending Admission Decision` (Management owns)
  5. `Approved — Awaiting Finance / Bed` (Finance & Admissions own)
  6. `Completed Handovers` (Admitted / Closed / Referred)
  7. `Phone Inquiries (N)` (switches to Screen C)
- **Queue Columns:** Arrival Ref & Time · Client Name & Mode (`With Guardian` / `Self-Referral` / `Returning`) · Current Stage · **Next Responsible Department** (`Reception` / `Clinical` / `Management` / `Finance` / `Admissions` / `Done`) · Strictly Permission-Gated Actions.
- **Role-Gated Row Actions:**
  - `Continue Screening` (`reception.manage`)
  - `Emergency Clinical Alert` (`reception.manage` — triggers immediate Clinical Team alert with mandatory crisis note)
  - `Record Admission Decision` (`admissions.approve` ONLY)
  - `Proceed to Bed Assignment` (`admissions.manage` ONLY — enabled only after Stage 5 Approval & Stage 6 Clearance/Plan)
  - *Finance payment collection is NOT performed by pure Receptionists; unpaid approved intakes show `Waiting at Cashier (/billing)`.*

### Screen B — Client Arrival & Administrative Screening (`GET /reception?tab=arrival`)
- **Purpose:** Single-page progressive intake replacing the 5-step 100-field wizard. Zero hidden-step validation bugs.
- **Section 1 — Identity & Duplicate Check (Always Visible):**
  - If returning client selected from search: locked Identity Banner showing `Client Code`, Name, Sex, DOB, and prior stay count (zero re-typing).
  - If new client: Centre (if multi-centre), First Name*, Middle Name, Last Name*, Alias, Sex*, DOB (auto-age), Mobile 1.
- **Section 2 — Arrival Context & Guardian (Always Visible):**
  - Arrival Date/Time (defaults to now), Arrival Mode (`With Guardian` / `Institutional Referral` / `Adult Self-Referral`).
  - If `With Guardian`: Next of Kin Name*, Relationship*, Mobile*.
  - If `Adult Self-Referral`: Guardian fields optional; system flags `Guardian Follow-Up Pending` without requiring fake data.
  - Referral Source + optional Supporting Document upload (Referral Letter / External Medical Certificate — stored in private storage).
- **Section 3 — Administrative Rehab Screening (Always Visible, Brief):**
  - Reason for seeking residential rehabilitation, Primary Substance* (administrative summary), Brief Prior Rehab indicator (`Yes/No`).
- **Section 4 — Optional Full Paper Form Accordion (Collapsed by Default):**
  - Expands cleanly on the same page to enter full `fomu ya client.pdf` pp. 1–3 administrative details (Home Telephone, Street/Ward/District/Region, Marital Status/Education + Other, Profession/Occupation, Physical Fitness, Separate Sponsor full address/contacts, Prior Treatment table, Criminal History disclosure).
- **Incomplete Registration Recovery:** Allows saving as `Draft / Incomplete Screening` if a family needs time to gather documents, then resuming without re-entering data.
- **Primary Action:** `Complete Screening & Hand Over to Clinical Team` (or `Save Draft`).

### Screen C — Inquiries Register (`GET /reception?tab=inquiries`)
- **Purpose:** Dedicated register for phone calls, family inquiries, and referrals — completely isolated from active resident tables.
- **Capabilities:**
  - `+ New Inquiry` slide-over drawer (Centre*, Caller Name*, Phone*, Relationship*, Prospective Client Alias, Reason/Substance Concern*, Referral Source, Notes).
  - Inquiry status lifecycle: `new` → `follow_up` → `converted` (arrived) or `closed` (with optional outcome note).
  - `Convert to Arrival →` button pre-fills Screen B with caller/guardian/substance details.
  - Searchable inquiry history by caller phone, name, or date.

---

## 5. Admission Screening Requirements (Administrative vs. Clinical Boundary)

- **Collected by Reception (Administrative):** Personal identity, contact & address info, guardian/sponsor contacts, referral source & letter upload, arrival mode, brief reason for seeking residential rehab, high-level substance & prior rehab disclosure from `fomu ya client.pdf` pp. 1–3, and legal/criminal disclosure.
- **Explicitly Excluded from Reception:** Medical diagnoses, lab results, vital signs (`BP`, `Temp`, `SpO2`), Mental Status Exam (`MSE`), withdrawal severity scores (`CIWA-Ar`/`COWS`), suicide risk levels (`High Suicide Risk`), trauma disclosures, and clinical clearance decisions. Those belong exclusively to **Stage 4 (Clinical Team)**.

---

## 6. Clinical Assessment Handover (Stage 4)

- **Trigger:** Reception completes Stage 3 (`status = awaiting_clinical`) OR triggers an **Emergency Clinical Alert**.
- **Where Clinical Team Works:**
  - **Nurse (`/clinical/nurse`) & Doctor (`/clinical/doctor`):** See a dedicated **"New Arrivals Awaiting Clinical Assessment"** queue (scoped to their assigned centres) replacing the legacy `pushedOpdVisits` queue.
  - Clinical staff complete medical history, physical exam, baseline vitals, withdrawal assessment, mental health/risk assessment (`PIMIFO/CLN/001` Sec. E–R), and record a structured **Clinical Suitability Recommendation**.
- **Emergency Medical Handling:**
  - Available at Stage 2/3 if a visitor arrives in acute medical distress.
  - Fires immediate high-priority alert to assigned centre Doctors and Nurses (`AlertService::notifyCentreDoctors()` + centre Nurses).
  - **Completely independent of Financial Clearance.**
  - Logs timestamp, reporting staff, responding clinician, emergency action taken (stabilized vs. external hospital referral), and destination hospital. Never shortcuts normal admission approval or bed assignment.

---

## 7. Admission Authorization Workflow (Stage 5)

Uses **only existing approved roles and permissions** (`admissions.approve` — zero new roles invented):

| Responsibility | Authorized Role(s) | Exact Permission | Action Performed |
|---|---|---|---|
| **Assesses (Clinical)** | Doctor, Nurse, Psychologist, Counsellor | `clinical.doctor` / `clinical.nurse` / `clinical.psychologist` | Completes clinical assessment & submits clinical suitability recommendation (`Section R` medical clearance strictly by Doctor). |
| **Recommends (Administrative)** | Head Supervisor, Centre Manager, Assistant Supervisor | `reception.manage` / `admissions.manage` | Confirms administrative screening & documentation completeness. |
| **Approves & Records Final Decision** | Head Supervisor, Centre Manager, Program Manager, General Manager, Top Director | `admissions.approve` | Records one of the 5 formal outcomes (`Approved`, `Pending Assessment`, `Pending Docs`, `External Medical Referral`, `Not Approved` with mandatory reason) with immutable audit log. |

---

## 8. Financial Clearance Workflow (Stage 6)

### Existing Residential Billing Architecture (Verified in `AdmissionController.php` & `BillingController.php`)
SHMS already has a full residential billing engine — **no OPD consultation billing (`TRF-CON01`) is needed**:
- **Service Tariffs:** `TRF-KIT01` (Admission Intake Kit), `TRF-STD01` (Standard Monthly Residential Fee), `TRF-VIP01` (VIP Monthly Residential Fee), plus **Refundable Caution Money** (`caution_money_amount`).
- **Flexible Payer Agreements (`ClientBillingAgreement`):** Supports `family` (100% family), `partial_sponsor` (split between family & sponsor), and `full_sponsor` (100% sponsor), with per-centre tariff overrides so not every resident has identical charges.

### Target Residential Clearance Flow
1. **After Stage 5 Approval**, Admissions or Finance creates the client's **Admission Fee Quote / `ClientBillingAgreement`** (selecting Standard/VIP tier, Kit Fee, Caution Money, and Family vs. Sponsor split) and generates the residential admission invoice(s).
2. **Payment Collection (`finance.billing` ONLY):** Cashier / Accountant records payment on `/billing` (inside an open Cashier Shift) → official sequential receipt (`REC-...`) issued.
   - *Fix for existing SoD gap:* Remove direct payment posting from non-`finance.billing` users in both `ReceptionController` and `AdmissionController` (`initial_payment_amount` must require `finance.billing`).
3. **Clearance Status Rules:**
   - `unpaid` — Zero paid; blocks bed assignment unless approved plan/waiver exists.
   - `partial` — Partial payment recorded; **does NOT automatically equal full clearance** (requires explicit `finance.approve` payment-plan/credit approval to proceed to bed assignment).
   - `cleared` — Required upfront residential charges fully paid.
   - `waived_or_sponsored` — Full sponsor agreement or formal HQ waiver/payment plan approved by `finance.approve` with mandatory written reason and audit log.

---

## 9. Bed Assignment & Resident Onboarding Workflow (Stages 7 & 8)

### Stage 7 — Residential Admission & Bed Assignment (`admissions.manage`)
Before `/admissions/create` saves an `Admission`, the server enforces:
1. **Stage 5 Decision** is `Approved for Residential Admission` (by an `admissions.approve` user).
2. **No Duplicate Active Admission** exists for `client_id`.
3. **Stage 6 Financial Clearance** is `cleared` OR `waived_or_sponsored` (approved by `finance.approve`).
4. **Bed Integrity:** Selected `rooms_beds` row belongs to the target centre, is active, and has `status = 'available'` (`lockForUpdate()`).
5. **Contract & Custody:** Records admission date/time, 90-day probation end date, `Client Agreement Contract` signature metadata, and itemized personal belongings held in safe custody (`client_belongings`).

### Stage 8 — Resident Onboarding (`operations.write`)
- Bed status flips to `occupied`; `clients.status` becomes `active`; intake case closes as `admitted`.
- Resident immediately appears in centre's **Daily Roll Call**, **Recovery Sessions**, **Client 360°**, and **Clinical ITP Queue**.
- Residential Care Staff confirm onboarding checklist (room orientation, house rules briefing, belongings receipt `RPT-02` handed to guardian).
- **Handover Complete:** Reception no longer manages the resident.

---

## 10. Role & Permission Matrix (Residential Reception Lifecycle)

*(Uses existing 18 roles & 35 permissions — zero new roles invented.)*

| Role | Stage 1 Inquiry | Stage 2–3 Arrival & Screening | Stage 4 Clinical Assess | Stage 5 Admission Decision | Stage 6 Financial Clearance | Stage 7 Bed Assignment | Stage 8 Onboarding |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **Receptionist** (`reception.manage`, `clients.view`) | Full | Full (+ Emergency Alert) | None | View Status Only | None (Routes to Cashier) | None | None |
| **Assistant Supervisor** (`reception.manage`, `admissions.manage`, `operations.write`) | Full | Full | None | View Status Only | None *(unless multi-role)* | Assist (after approval) | Full |
| **Head Supervisor / Centre Manager** (`reception.manage`, `admissions.manage`, `admissions.approve`, `operations.write`) | Full | Full | None (Sees clearance status only) | **Approve** (Own Centre) | `Head Sup` has `finance.billing`; `Centre Mgr` no | **Full** (Own Centre) | Full |
| **Nurse** (`clinical.nurse`) | None | None | **Full** (Vitals, Triage, Withdrawal) | Recommends | None | None | Clinical Care |
| **Doctor** (`clinical.doctor`) | None | None | **Full** (Medical Exam & `Sec. R` Clearance) | Medical Clearance | None | None | Clinical Care |
| **Psychologist / Counsellor** (`clinical.psychologist`) | None | None | **Full** (Psychosocial / Risk) | Recommends | None | None | Therapy / ITP |
| **Centre Cashier / Accountant** (`finance.billing`) | None | None | None | View Approved Only | **Collect Payments & Receipts** | None | None |
| **Program Manager** (`admissions.approve`, `clinical.psychologist`) | None | View | Counselling Review | **Approve** (Assigned Centres) | None | None | ITP / Program |
| **General Manager / Top Director** (`admissions.approve`, `finance.approve`, `finance.billing`) | Full (All) | Full (All) | **None** (Option A: Zero Clinical PHI) | **Approve** (All Centres) | **Approve Waivers & Payment Plans** | Full (All) | Oversight |

---

## 11. Information Confidentiality Matrix

| Data Category | Receptionist | Cashier / Accountant | Head Sup / General Mgr / Top Director | Nurse / Counsellor | Doctor / Psychologist |
|---|:---:|:---:|:---:|:---:|:---:|
| **Identity, Arrival Time, Guardian, Inquiry** | View / Edit | View (Billing) | View / Edit | View | View |
| **Administrative Substance & Referral Summary** | View / Edit | Hidden | View | View | View |
| **Vitals, Withdrawal Severity, Lab Results** | **HIDDEN** | **HIDDEN** | **HIDDEN** | View / Edit | View / Edit |
| **Suicide Risk Level & Safety Plan** | **HIDDEN** | **HIDDEN** | **HIDDEN** | Nurse: Hidden · Counsellor: Active Queue Only | View / Edit |
| **Confidential Psychotherapy Notes** | **HIDDEN** | **HIDDEN** | **HIDDEN** | **HIDDEN** | **View / Edit** (`clinical.confidential`) |
| **Admission Decision & Non-Clinical Clearance Status** | View Status | View Status | Full | View Status | View Status |
| **Admission Charges, Payments, Waivers** | Status Badge Only (`Unpaid`/`Cleared`) | Full (`finance.billing`) | Full (`finance.approve`) | **HIDDEN** | **HIDDEN** |

---

## 12. Legacy OPD Compatibility Assessment (29 Verified Codebase Files)

No legacy OPD code is deleted or modified in this phase. Every verified touchpoint is classified below:

| Legacy OPD Component | Exact Files Inspected | Classification | Recommended Strategy |
|---|---|---|---|
| **OPD Consultation Tariff (`TRF-CON01`) & Payment Gate (`enforce_opd_payment_gate`)** | `ReceptionController.php`, `SettingsSeeder.php`, `SettingsCenterController.php`, `reception/index.blade.php` | **1. Not required by residential business model** | Deactivate `TRF-CON01` in future phase (never hard-delete, to preserve historical invoices); retire `enforce_opd_payment_gate` from new intake workflow. |
| **`OpdConsultation` model & `opd_consultations` table** | `app/Models/OpdConsultation.php`, 5 migrations, `Admission.php` (`opd_consultation_id`), `ClientBillingAgreement.php`, `MedicalConsultation.php`, `NursingVital.php` | **2. Potentially reusable OR 3. Required temporarily for backward compatibility** | **Keep table intact** so all historical visits, invoices, vitals, and admissions never break. Either evolve it into a residential **`AdmissionIntake` / `IntakeCase`** record (reusing its FK links cleanly) OR introduce a dedicated `admission_intakes` table while keeping `opd_consultations` read-only for legacy history *(Owner decision in Section 14)*. |
| **OPD Queue in `ReceptionController.php` & `reception/index.blade.php`** | `ReceptionController.php` (`storeWalkIn`, `updateConsultationStatus`), `reception/index.blade.php` | **1. Not required as OPD** → Replace workflow with Stages 1–3 | Refactor into the 3-screen Residential Reception Workspace (preserving route name `reception.index`). |
| **Doctor OPD Queue (`ClinicalController::doctor()`, `reviewOpd()`)** | `ClinicalController.php`, `resources/views/clinical/doctor.blade.php` | **2. Potentially reusable for residential admission** | Repurpose the `pushedOpdVisits` panel into **"Arrivals Awaiting Clinical Assessment (Stage 4)"** and replace `outpatient_done` outcome with residential clinical suitability outcomes (`Cleared for Residential`, `Detox Supervision`, `External Hospital Referral`, `Further Assessment`). |
| **Client & Dashboard OPD Queries** | `ClientController.php` (6 refs), `BillingController.php` (1 ref), `DashboardService.php` (3 refs), `ReportHubController.php` (1 ref) | **3. Required temporarily for backward compatibility** | Keep union queries (`whereHas('admissions')->orWhereHas('opdConsultations')`) so historical prospects/OPD clients remain visible in Client Directory and Billing; replace Dashboard's "Open OPD Queue" KPI with **"Pending Residential Screenings"**. |
| **Seeders & Feature Tests** | `DatabaseSeeder.php`, `PhaseTwoSeeder.php`, `BusySimulationSeeder.php`, `ShmsPhaseOneTest.php`, `ShmsFullSystemTest.php`, `ShmsEndToEndImprovementsTest.php` | **3. Required temporarily for backward compatibility** | Update tests incrementally alongside the Stage 1–4 implementation roadmap so all 55+ tests stay green at every step. |

---

## 13. Database & Architecture Impact (Read-Only Assessment)

- **Zero Destructive Changes:** No existing tables (`clients`, `admissions`, `inquiries`, `opd_consultations`, `client_invoices`, `client_payments`, `client_billing_agreements`, `rooms_beds`) will be dropped or truncated.
- **Additive Data Requirements for Stages 1–8:**
  1. **Arrival & Screening Tracking** (either new `admission_intakes` table or additive columns on existing intake record): `arrival_at`, `arrival_mode` (`with_guardian`, `institutional_referral`, `adult_self_referral`), `intake_stage` (`draft`, `awaiting_clinical`, `pending_decision`, `approved_awaiting_finance`, `ready_for_bed`, `admitted`, `external_referral`, `not_approved`), `clinical_recommendation`, `clinical_assessed_by`, `clinical_assessed_at`, `decision_status`, `decision_reason`, `decided_by`, `decided_at`, `emergency_flag`, `emergency_notes`, `emergency_triggered_by`, `emergency_triggered_at`, `supporting_document_path`.
  2. **Missing Paper Form Column:** `clients.home_phone` (nullable).
  3. **Onboarding Tracking on `admissions`:** `onboarded_at` (nullable timestamp), `onboarded_by` (nullable FK to `users`).
- **Billing Sync:** `BillingService::recordPayment()` & `recalculateInvoice()` will automatically update residential financial clearance status when admission invoices are settled — eliminating manual status syncing.

---

## 14. Risks & Unresolved Owner Decisions

### Key Implementation Risks
1. **Historical Record Continuity:** Roughly 29 files query `opd_consultations`. Removing or renaming it prematurely would break historical client profiles, billing statements, and reports. Keeping it backward-compatible mitigates this completely.
2. **Dual-Role Small Centres:** Smaller centres (e.g., Mwanza) may have one employee acting as Receptionist + Cashier + Head Supervisor. Using `AuthorizationService::hasPermission()` (never hardcoded role names) ensures multi-role users work seamlessly while single-role users stay strictly separated.
3. **Emergency Bypass Misuse:** If Reception can trigger Emergency Clinical Alerts without audit logging, it could be overused. Mandatory crisis note + automatic audit log + immediate Doctor/Nurse alert mitigates misuse.

### 5 Unresolved Decisions Requiring Explicit Owner Sign-Off Before Implementation
1. **Data Model Choice (Legacy `opd_consultations` vs. New `admission_intakes` Table):** Should we introduce a clean new `admission_intakes` table for the residential workflow (leaving `opd_consultations` strictly read-only for historical records), OR evolve `opd_consultations` in place? *(Recommendation: clean new `admission_intakes` table to eliminate hospital terminology permanently while preserving 100% of historical `opd_consultations`.)*
2. **Stage 6 Minimum Financial Clearance Rule:** Before Stage 7 Bed Assignment, must a family pay **100%** of Caution Money + Admission Kit + Month 1, OR can a centre admit on a **partial deposit** when `finance.approve` approves a documented Payment Plan?
3. **Stage 5 Admission Approval Authority at Centre Level:** Should `Head Supervisor` / `Centre Manager` be able to give final Stage 5 Admission Approval for their own centre (currently both hold `admissions.approve`), OR must `General Manager` / `Program Manager` co-approve every admission?
4. **Doctor Medical Clearance (`Section R`) Timing:** Is Doctor Medical Clearance strictly required **before** Stage 5 Approval and Bed Assignment, OR may a Nurse clear overnight/weekend arrivals into temporary observation until the Doctor reviews the next morning?
5. **Existing `TRF-CON01` Consultation Fee:** Confirm whether `TRF-CON01` should be completely retired for all new residential arrivals (zero consultation fee at reception), OR whether an optional *Admission Assessment Fee* still exists for any centre.

---

## 15. Phased Implementation Roadmap (Not Started — Awaiting Approval)

| Phase | Deliverables | Dependencies | Testing & Acceptance |
|---|---|---|---|
| **Stage 1 — Data Model & Services** | Additive migration (`admission_intakes` + `clients.home_phone` + `admissions.onboarded_at/by`); `IntakeService` managing Stages 1–8 state transitions; live duplicate-check search endpoint; `BillingService` auto-clearance sync; private file streaming for referral letters. | Owner sign-off on Section 14 Decisions #1–#5. | Unit & feature tests for state machine, duplicate prevention, SoD, and Billing auto-sync. |
| **Stage 2 — Reception 3-Screen UI (Screens A, B, C)** | Rebuild `/reception` into Reception Workspace (Screen A), 1-Page Arrival & Screening with expandable paper form accordion & draft recovery (Screen B), and Inquiries Register (Screen C); strip all clinical PHI and unauthorized buttons; add EN/SW translations. | Stage 1 complete. | Feature tests for all 18 roles (positive & negative authz), zero 403 buttons, zero PHI leak, EN/SW zero raw keys. |
| **Stage 3 — Clinical, Decision, Finance & Bed Handovers** | Update `/clinical/doctor` & `/clinical/nurse` to pull Stage 4 arrivals + Emergency Alerts; add Stage 5 Decision panel (`admissions.approve`); enforce Stage 6 Financial Clearance (`finance.billing` / `finance.approve`) and remove unauthorized cash collection from `AdmissionController`; enforce Stage 7 approval/clearance/bed gates + Stage 8 onboarding confirmation. | Stage 2 complete. | Full end-to-end residential journey test (Inquiry → Arrival → Screening → Clinical → Decision → Finance → Bed → Onboarding + Emergency Bypass + Self-Referral). |
| **Stage 4 — Dashboard Alignment & Regression Verification** | Replace Dashboard's "Open OPD Queue" metric with "Pending Residential Screenings"; run full PHPUnit suite, Pint, Vite build, and live MySQL benchmark. | Stage 3 complete. | 100% PHPUnit pass + live MySQL HTTP 200 across all roles. |

---

**STOP CONDITION MET:** This is a strictly read-only audit and specification. No code, database tables, migrations, routes, roles, or permissions were modified. Original `PHASE-1-REDESIGN-PROPOSAL.md` is preserved intact. Standing by for explicit Owner review and approval.
