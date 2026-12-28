# SOBBER HOUSE MANAGEMENT SYSTEM (SHMS)
## PHASE 0 — FULL RECEPTION AUDIT & SIMPLIFICATION ANALYSIS

**Institution:** Pillimissanah Foundation (PIMIFO) Sober House, Tanzania  
**Mode:** Strict Read-Only Audit & Simplification Proposal (Zero Code, Route, View, or Database Changes Made)  
**Audit Date:** 2026-12-25  
**Source of Truth:** Live Repository Inspection (`app/`, `resources/views/`, `routes/`, `database/`, `lang/`, `docs/fomu ya client.pdf`)  

---

## 1. Executive Summary

The Owner's diagnosis is **100% confirmed by codebase evidence**. Although the Residential-Only Reception backend (`admission_intakes`, `ResidentialIntakeService`, Doctor Section R gate, GM approval gate) was recently built, **the Reception user experience is overloaded, fragmented, and polluted with legacy OPD artifacts and wrong-department responsibilities.**

Specifically, a receptionist opening SHMS today confronts:
1. **Four conflicting names for one module:** Sidebar says **`OPD & Intake Queue`** AND **`Reception & Enquiries`** (`lang/en/shms.php:2163-2164`), page title says **`Intake`**, heading says **`Reception`**, and the tab says **`Intake Pipeline`**.
2. **Three separate search bars on the same screen** (`layouts/app.blade.php:123`, `reception/index.blade.php:71`, `reception/index.blade.php:111`), each searching a different dataset—and **clients registered at Reception do not even appear in Global Search or the `/clients` Directory** (`ClientController.php:48-51, 161-164`).
3. **Twelve pipeline filter pills representing 14 internal statuses**, 8 of which belong to Clinical, Doctor, Centre Management, General Manager, Finance, and Admissions—stages Reception cannot act on.
4. **Wrong-department workflows trapped inside Reception**, including Centre Operational Recommendation, General Manager Final Admission Decision (duplicated with `/approvals`), Finance/Bed action links, and a standalone `/reception/reports` analytics module outside `/reports`.
5. **Broken legacy connections:** The main Dashboard KPI/Quick Action (`DashboardService.php:165-173`) still counts legacy `opd_consultations` instead of `admission_intakes`, so real residential arrivals show `0` on the Dashboard. Meanwhile, `/admissions/create` still allows creating brand-new clients and beds directly—duplicating Reception's entire form and bypassing Doctor/GM/Finance gates when `admission_intake_id` is omitted (`AdmissionController.php:196-206`).
6. **A critical P0 Clinical PHI privacy leak:** Because `receptionist` holds `clients.view`, and `AuthorizationService::canViewClinicalRecords()` (`AuthorizationService.php:159`) + `ClientController::show()` (`ClientController.php:252-344`) still fall back to `$user->roleEnum()->canViewClinicalRecords()`, a pure Receptionist opening `/clients/{client}` can view **Nursing Vitals, Therapy Sessions, PIMIFO Suicide/Withdrawal Risk, Clinical Impressions, and Medical Officer Comments**, and can also pass legacy `roleEnum()->canManageAdmissions()` checks to edit client records and guardians.

**Bottom Line:** Reception does **not** need a 14-stage enterprise pipeline, 16 routes, 3 search bars, or its own reporting suite. Reception only needs to **log phone inquiries**, **check for returning clients**, **register basic administrative arrival info + documents (or trigger an urgent medical alert)**, and **hand the client over to Clinical Team**—and stop there.

---

## 2. Complete Inventory of Existing Reception Features

### 2.1 Sidebar & Navigation Entry Points
| # | UI Location | Exact Label (EN / SW) | Destination URL / Route | Required Permission | Evidence |
|---|---|---|---|---|---|
| 1 | Sidebar → Client Management | `OPD & Intake Queue` / `Foleni ya OPD & Mapokezi` | `/reception` (`reception.index`) | `reception.manage` | `app/Support/NavigationRegistry.php:95-103`, `lang/en/shms.php:2163` |
| 2 | Sidebar → Client Management | `Reception & Enquiries` / `Maulizo & Mapokezi` | `/reception?tab=inquiries` (`reception.index`) | `reception.manage` | `app/Support/NavigationRegistry.php:104-112`, `lang/en/shms.php:2164` |
| 3 | Sidebar → Client Management | `Admissions` | `/admissions/create` (`admissions.create`) | `admissions.manage` | `app/Support/NavigationRegistry.php:113-121` |
| 4 | Sidebar → Client Management | `Clients Directory` | `/clients` (`clients.index`) | `clients.view` | `app/Support/NavigationRegistry.php:122-130` |
| 5 | Dashboard → Quick Actions / KPI / Pulse | `OPD & Intake Queue` / `Open OPD Queue` | `/reception` (`reception.index`) | `reception.manage` | `app/Services/DashboardService.php:165-173, 608-610, 682-684, 819-826` |

### 2.2 Registered Reception Routes (16 Routes in `routes/web.php:54-69`)
| # | Method & URI | Route Name | Controller Method | Current Purpose | UI Wired? |
|---|---|---|---|---|---|
| 1 | `GET /reception` | `reception.index` | `ReceptionController@index` | Hosts 3 tabs (`workspace`, `arrival`, `inquiries`) + legacy aliases (`queue`, `intake`) | Yes |
| 2 | `GET /reception/search-clients` | `reception.search-clients` | `ReceptionController@searchClients` | JSON duplicate/returning client search | Yes (on all 3 tabs) |
| 3 | `GET /reception/reports` | `reception.reports` | `ReceptionController@reports` | Standalone Reception reports page | Yes (header button) |
| 4 | `POST /reception/intakes` | `reception.intakes.store` | `ReceptionController@storeIntake` | Save Draft, Hand Over to Clinical, or Emergency Alert | Yes |
| 5 | `GET /reception/intakes/{intake}` | `reception.intakes.show` | `ReceptionController@showIntake` | Screen D: Intake detail, 4-stage bar, docs, GM/Centre forms, audit log | Yes |
| 6 | `PUT /reception/intakes/{intake}` | `reception.intakes.update` | `ReceptionController@updateIntake` | Update/hand over Draft intake | Yes |
| 7 | `POST /reception/intakes/{intake}/emergency` | `reception.intakes.emergency` | `ReceptionController@triggerEmergency` | Trigger emergency alert on existing intake | **NO (Orphaned UI)** |
| 8 | `POST /reception/intakes/{intake}/withdraw` | `reception.intakes.withdraw` | `ReceptionController@withdrawIntake` | Cancel/withdraw intake | Yes (on Screen D) |
| 9 | `POST /reception/intakes/{intake}/recommend` | `reception.intakes.recommend` | `ReceptionController@recommendIntake` | Stage 5A Centre operational recommendation | Yes (on Screen D — wrong dept) |
| 10 | `POST /reception/intakes/{intake}/decision` | `reception.intakes.decision` | `ReceptionController@decideIntake` | Stage 5B GM final admission decision | Yes (on Screen D + `/approvals` — wrong dept) |
| 11 | `POST /reception/intakes/{intake}/documents` | `reception.intakes.documents.store` | `ReceptionController@storeDocument` | Upload supporting document post-creation | Yes (on Screen D) |
| 12 | `POST /reception/inquiries` | `reception.inquiries.store` | `ReceptionController@storeInquiry` | Log phone/walk-in/referral inquiry | Yes (Slide-over drawer) |
| 13 | `PUT /reception/inquiries/{inquiry}` | `reception.inquiries.update` | `ReceptionController@updateInquiry` | Edit inquiry status / follow-up date / notes | **NO (Orphaned UI)** |
| 14 | `POST /reception/inquiries/{inquiry}/close` | `reception.inquiries.close` | `ReceptionController@closeInquiry` | Close inquiry (hardcoded reason `"Closed by Reception"`) | Yes (Inquiries table) |
| 15 | `POST /reception/walk-in` | `reception.walk-in` | `ReceptionController@storeWalkIn` | Legacy OPD walk-in creation | **NO (Legacy test compat only)** |
| 16 | `POST /reception/consultations/{consultation}/status` | `reception.consultation.status` | `ReceptionController@updateConsultationStatus` | Legacy OPD payment/waiver/push | **NO (Legacy test compat only)** |

*(Plus private document streaming route `GET /files/intakes/{intake}/documents/{index}` → `SecureFileController@intakeDocument`, `routes/web.php:48`.)*

### 2.3 Blade Views, Modals/Drawers, Forms, Pills, and Statuses
- **`resources/views/reception/index.blade.php` (777 lines):**
  - Header (`lines 29-52`): Title, centre badge, date, user name, 3 buttons (`+ Register New Arrival`, `+ Log Phone Inquiry`, `Reception Reports`).
  - Switcher + Search (`lines 55-78`): 3 tabs (`Intake Pipeline`, `New Arrival`, `Inquiries Register`) + `arrivalDuplicateSearch` bar visible across all tabs.
  - **Tab 1 — `workspace` (`lines 80-209`):** 12 stage filter pills, 5-input filter/sort form (`q`, `arrival_mode`, `date_from`, `date_to`, `sort`), 8-column table (`Ref`, `Client`, `Arrival`, `Centre`, `Guardian/Mode`, `Status`, `Next Dept`, `Actions` with `Resume Draft`, `Admit to Bed`, `View`), pagination.
  - **Tab 2 — `arrival` (`lines 211-443`):** Emergency Alert collapsible red banner (`lines 247-268`), Section 1 Client Identification (12 inputs), Section 2 Arrival Mode & Guardian (6 inputs), Section 3 Administrative Screening (2 inputs + Reason textarea + Document upload), Expandable `<details>` Full Admin Details (12 extra inputs: address, marital status, children, education, occupation, sponsor name/phone, prior rehab history, admin notes), Submit buttons (`Save Draft` vs `Hand Over to Clinical Team`).
  - **Tab 3 — `inquiries` (`lines 445-516`):** 5 status filter pills (`All`, `New`, `Follow-Up`, `Converted`, `Closed`), 7-column table with `Convert to Arrival` and `Close` buttons.
  - **Slide-Over Drawer (`lines 519-592`):** `#newInquiryDrawer` with 9 fields (`centre_id`, `caller_name`, `caller_phone`, `relationship`, `channel`, `client_alias`, `substance_concern`, `follow_up_at`, `notes`).
- **`resources/views/reception/show.blade.php` (202 lines):**
  - Header with status badge + conditional `Resume Draft`, `Open Finance Clearance ->`, `Admit to Bed ->` buttons.
  - 4-card progress bar (Admin Intake, Doctor Section R, GM Decision, Financial Clearance).
  - Administrative summary card, Private Supporting Documents list + post-handover upload form.
  - Wrong-department inline forms: **Stage 5A Centre Recommendation** (`lines 131-141`) and **Stage 5B General Manager Decision** (`lines 143-161`).
  - Right sidebar: **Cancel/Withdraw Intake** form (`lines 167-176`) + Audit Log timeline (`lines 178-192`).
- **`resources/views/reception/reports.blade.php` (95 lines):**
  - Date/centre/mode filter bar, 5 KPI summary cards, period intakes register table (missing `emergencyList` and `rejectedList` sections even though controller computes them at `ReceptionController.php:611-612`!).
- **Database Tables & Models:**
  - `admission_intakes` (`App\Models\AdmissionIntake` — 48 columns, **14 stage constants**).
  - `inquiries` (`App\Models\Inquiry` — 18 columns, 4 statuses: `new`, `follow_up`, `converted`, `closed`, plus legacy `consulted`).
  - `clients` (`App\Models\Client`), `client_guardians` (`App\Models\ClientGuardian`), `opd_consultations` (`App\Models\OpdConsultation` — legacy).
  - **Validation Mismatch:** `ReceptionController::validateIntakePayload()` (`lines 1080-1174`) validates **58 fields**, of which **23+ fields are not even rendered on Screen B** (e.g., `email`, `tribe`, `religion`, `profession`, `physical_disability`, `secondary_substances`, `substance_duration/route/frequency/dosage`, `prior_treatments`, `relapse_reason`, `motivation_notes`, `legal_status`, `criminal_record_*`, `guardian_alt_phone/email/street/ward/district/region`, `sponsor_relationship/alt_phone/email/street/ward/district/region`, `emergency_contact_*`).
  - **Dead Lookup Queries:** `ReceptionController::index()` (`lines 157-168`) loads `tribes`, `substance_routes`, `legal_statuses`, and `religions` on every request, none of which are used in `reception/index.blade.php`.

---

## 3. Actual Current Reception Workflow (Truth vs. Ideal)

Here is what **actually happens in SHMS today** when someone contacts or arrives at Sobber House:

1. **Phone Call / Pre-Arrival Inquiry:**
   - Reception clicks either **Sidebar → Reception & Enquiries**, **Tab → Inquiries Register**, or **Header Button → + Log Phone Inquiry** (opening `#newInquiryDrawer`).
   - Enters caller name, phone, relationship, channel, prospective client alias, substance concern, optional follow-up date, notes.
   - Stored in `inquiries` (`status = new` or `follow_up`).
   - *Gap:* Reception **cannot edit** an inquiry or update follow-up notes/dates from the UI (`updateInquiry` has no UI), and clicking `Close` immediately closes it with hardcoded `"Closed by Reception"` and zero confirmation.
2. **Physical Arrival & Returning-Client Check:**
   - Receptionist faces **3 different search inputs** on `/reception`. If they use the top-bar search (`layouts/app.blade.php:123`), newly registered residential arrivals are **not found** because `ClientController::lookup()` ignores `admission_intakes`. Only the middle search box (`arrivalDuplicateSearch`) queries `/reception/search-clients` properly.
   - If converting an inquiry, Reception clicks `Convert to Arrival` → opens `/reception?tab=arrival&inquiry_id=X`.
3. **Registration & Handover (`?tab=arrival`):**
   - Reception fills out Client Identification (up to 12 fields), Arrival Mode & Guardian (6 fields), Administrative Screening (Primary Substance, Referral Source, Reason for Rehab), optional supporting document, and optionally expands 12 more administrative fields.
   - Reception clicks one of 3 submit buttons:
     - **Save Draft:** Creates `Client` (`status = prospect`) + `ClientGuardian` + `AdmissionIntake` (`intake_stage = draft`).
     - **Hand Over to Clinical Team:** Creates/updates `Client` + `AdmissionIntake` (`intake_stage = awaiting_clinical`, locks Reception from editing via `updateIntake`) and sends an `AlertService` notification to Centre Nurses, Doctors, and Psychologists (`ResidentialIntakeService.php:312-322`).
     - **Immediate Emergency Alert:** Sets `emergency_flag = true`, `intake_stage = emergency_hold`, notifies Doctors & Nurses (`severity = critical`), creates **no** `Admission`.
4. **What Happens After Handover (Where Boundaries Currently Blur):**
   - **Clinical Team (`clinical.nurse` / `clinical.doctor`):** Sees the new intake in a card banner at the top of `/clinical/nurse` (`nurse.blade.php:42-81`) and `/clinical/doctor` (`doctor.blade.php:40-77`). Nurse records initial risk & recommendation → stage becomes `clinical_completed`. Doctor records Section R medical clearance → stage becomes `awaiting_recommendation`.
   - **Centre Management (`admissions.manage`):** Currently has to navigate **back into Reception** (`/reception/intakes/{intake}`, `show.blade.php:131-141`) to submit Stage 5A Centre Operational Recommendation!
   - **General Manager (`admissions.approve`):** Can decide either inside **Reception** (`/reception/intakes/{intake}`, `show.blade.php:143-161`) OR inside **Approvals Inbox** (`/approvals`, `approvals/index.blade.php:13-41`).
   - **Cashier / Finance (`finance.billing`):** Sets up billing & collects payment on `/cashier/payments/create?intake_id=X` → stage becomes `ready_for_bed`.
   - **Admissions (`admissions.manage`):** Clicks `Admit to Bed` → opens `/admissions/create?intake_id=X`. **BUG:** Because `admissions/create.blade.php:117` checks `@if($opdVisit)` instead of `@if($opdVisit || $residentialIntake)`, Admissions is presented with empty New Client inputs on Step 1 again, AND anyone opening `/admissions/create` without `?intake_id=` can bypass the entire Reception → Clinical → Doctor → GM → Finance chain!
   - **Reception Afterward:** Even though Reception's job ended at Clinical handover, Reception still sees all 12 downstream stage pills on `/reception`, can still **cancel/withdraw** intakes already in Clinical/GM/Finance stages (`show.blade.php:167`), and can still upload documents onto downstream intakes.

---

## 4. Duplicate Functionality Register

| # | Duplicated Element | Exact Locations | Genuine or Intentional? | Operational Harm |
|---|---|---|---|---|
| **D1** | **Two sidebar links to `/reception`** | `NavigationRegistry.php:95-112` (`OPD & Intake Queue` → `/reception` AND `Reception & Enquiries` → `/reception?tab=inquiries`) | **Genuine duplication** (remnant of legacy split) | Confuses staff immediately in sidebar; still labels residential reception as `"OPD"`. |
| **D2** | **Duplicate `+ Register New Arrival` button + `New Arrival` tab** | `reception/index.blade.php:41-44` AND `reception/index.blade.php:60-63` (both go to `?tab=arrival`) | **Genuine duplication** | Visual clutter; 2 identical links stacked 40px apart. |
| **D3** | **Three search bars on `/reception`** | 1) Global header search (`layouts/app.blade.php:123`) 2) Duplicate arrival search (`reception/index.blade.php:71`) 3) Table filter search (`reception/index.blade.php:111`) | **Genuine duplication & broken consistency** | Receptionist doesn't know which box to type into; bar #1 misses residential arrivals, bar #2 appears even on Inquiries tab. |
| **D4** | **Full Client + Guardian + Sponsor creation duplicated in 3 controllers** | 1) `ReceptionController@storeIntake` (`ResidentialIntakeService.php:108-219`) 2) `AdmissionController@store` (`admissions/create.blade.php:135-232`) 3) Legacy `ReceptionController@storeWalkIn` (`ReceptionController.php:631-855`) | **Genuine duplication (DANGEROUS)** | Allows staff to skip Reception & Doctor/GM gates via `/admissions/create`; creates inconsistent client records. |
| **D5** | **GM Final Admission Decision form in 2 places** | 1) Reception Detail (`reception/show.blade.php:143-161`) 2) Unified Approvals Inbox (`approvals/index.blade.php:13-41`) | **Genuine duplication** | Mixes executive approval into Reception screen when `/approvals` already exists for GM. |
| **D6** | **Redundant Intake Statuses (14 statuses for 6 real operational states)** | `AdmissionIntake.php:14-40` (`awaiting_clinical` vs `pending_assessment`; `draft` vs `pending_documentation`; `clinical_completed` vs `awaiting_doctor`; `not_approved` vs `withdrawn` vs `external_medical_referral`) | **Over-engineered duplication** | Forces 12 filter pills on Reception screen and confuses front-desk staff. |
| **D7** | **Two overlapping reporting locations** | `/reception/reports` (`ReceptionController@reports`) vs `/reports` (`ReportHubController@index` + `RPT-02` Intake Sheet + `RPT-20` DCEA Summary) | **Genuine duplication** | Fragments institutional reporting; Receptionists don't run executive conversion analytics. |
| **D8** | **Two conflicting intake queues in Doctor workspace** | `clinical/doctor.blade.php:40-77` (Residential Intakes queue) AND `clinical/doctor.blade.php:84-110` (Legacy OPD queue + top counter `doc_opd`) | **Legacy overlap** | Doctor sees an `"OPD 0"` badge and empty OPD queue box above active residents even in a residential-only centre. |
| **D9** | **Sponsor & Demographics re-collected on Client Edit, Reception, and Admissions** | `reception/index.blade.php:362-423`, `admissions/create.blade.php:135-232`, `clients/show.blade.php` (`editClientDrawer`) | **Partially intentional** (Client 360 edit needed for corrections), **genuinely redundant** in `/admissions/create` | Staff re-type the same name, phone, NIDA, guardian, and sponsor twice. |

---

## 5. Feature Classification & Unnecessary Feature Register

Every existing Reception feature classified strictly by operational value:

| Feature | Evidence | Classification | Reason | Impact if Removed/Changed | Dependencies | Owner Approval? |
|---|---|---|---|---|---|---|
| **Log Phone / Walk-In Inquiry + Convert to Arrival** | `reception/index.blade.php:445-592`, `ReceptionController@storeInquiry` | **ESSENTIAL** | Captures family calls without creating premature Client/Admission records. | High — callers would be forced into fake client records or lost on paper. | `inquiries` table, `converted_intake_id` | Keep (simplify UI) |
| **Live Returning-Client / Duplicate Check** | `ReceptionController@searchClients`, `reception/index.blade.php:71-78` | **ESSENTIAL** | Prevents duplicate client files for returning/relapsed residents. | High — duplicate client files & split history. | `clients` table | Keep (move inside New Arrival flow only!) |
| **Register New Residential Arrival (Core Admin Form)** | `ReceptionController@storeIntake`, `ResidentialIntakeService@createOrUpdateIntake` | **ESSENTIAL** | Core job of Reception: identity, guardian/self-referral, arrival time, basic reason, documents. | Critical — breaks entry into rehab. | `admission_intakes`, `clients`, `client_guardians` | Keep (streamline fields) |
| **Save Draft & Resume Draft** | `reception/index.blade.php:430-433`, `ReceptionController@updateIntake` | **USEFUL** | Helps when family arrives without ID/documents and returns later the same day. | Low-medium — Reception would have to re-type interrupted arrivals. | `intake_stage = draft` | Keep |
| **Immediate Emergency Clinical Alert** | `reception/index.blade.php:247-268`, `ResidentialIntakeService@triggerEmergencyAlert` | **ESSENTIAL** | Safety-critical for acute overdose/withdrawal crisis at the gate; bypasses billing without admitting. | High safety risk if removed. | Clinical alerts (`clinical.doctor`, `clinical.nurse`) | Keep (make cleaner one-click action) |
| **Hand Over to Clinical Team (Lock Reception Edits)** | `ResidentialIntakeService.php:247-322` | **ESSENTIAL** | Hard boundary ending Reception's ownership cleanly. | Critical — breaks departmental separation. | `ClinicalController` queues | Keep |
| **Private Supporting Document Upload (at Arrival)** | `ResidentialIntakeService.php:60-72`, `SecureFileController@intakeDocument` | **USEFUL** | Stores NIDA copy, referral letters, police/court letters securely on private disk. | Medium — paper letters wouldn't attach digitally. | `files.intake.document` | Keep (restrict post-handover uploads) |
| **12 Pipeline Stage Filter Pills on Reception Workspace** | `reception/index.blade.php:82-106` | **UNNECESSARY** | Exposes 8 downstream departmental stages Reception cannot act on; causes severe visual clutter. | Zero functional loss — replace with 3–4 simple Reception buckets (`Today / Drafts`, `Handed Over / In Progress`, `Admitted / Closed`, `Emergency`). | None (UI filter only) | **Yes** |
| **5-Input Advanced Filter & Sort Bar (`arrival_mode`, `date_from`, `date_to`, `sort`)** | `reception/index.blade.php:109-130` | **UNNECESSARY** | Over-engineered for front-desk daily desk work; adds a 3rd search box. | Zero loss — single search box + simple status filter suffices. | None | **Yes** |
| **Standalone `/reception/reports` Page** | `ReceptionController@reports`, `reception/reports.blade.php` | **WRONG DEPARTMENT / REDUNDANT** | Management analytics belong in `/reports` (`ReportHubController`), not Reception's daily desk; 2 computed lists (`emergencyList`, `rejectedList`) aren't even rendered. | None for Receptionists; move intake summary metrics into `/reports` Hub for Management. | Route `reception.reports`, 1 test assertion in `ReceptionAndCashierSystemTest` | **Yes** |
| **Stage 5A Centre Recommendation Form on Reception Detail** | `reception/show.blade.php:131-141`, `ReceptionController@recommendIntake` | **WRONG DEPARTMENT** | Centre Manager / Head Supervisor operational review is Admissions/Management, not Reception. | Moves form to Admissions/Centre queue or Approvals; keeps `Reception` purely Reception. | `ResidentialIntakeService@submitCentreRecommendation`, `ReceptionAndCashierSystemTest` | **Yes** |
| **Stage 5B GM Final Decision Form on Reception Detail** | `reception/show.blade.php:143-161`, `ReceptionController@decideIntake` | **WRONG DEPARTMENT & REDUNDANT** | Already lives in `/approvals` (`approvals/index.blade.php:13-41`)! Duplicated inside Reception. | Zero loss — GM uses `/approvals` as single inbox. Keep POST route or alias under `/approvals`. | `approvals/index.blade.php` posts to `reception.intakes.decision` | **Yes** |
| **`Open Finance Clearance` & `Admit to Bed` buttons inside Reception** | `reception/index.blade.php:185-190`, `reception/show.blade.php:43-54` | **WRONG DEPARTMENT** | Finance clearance belongs in `/cashier`; bed assignment belongs in `/admissions`. | Cleaner role separation; Cashier sees approved intakes on `/cashier`, Admissions sees cleared intakes on `/admissions/create`. | None (other modules already have their own queues) | **Yes** |
| **Reception Post-Handover Cancel/Withdraw Intake Form** | `reception/show.blade.php:167-176`, `ReceptionController@withdrawIntake` | **WRONG DEPARTMENT (after handover)** | Reception should cancel only **Drafts**; once handed to Clinical/GM/Finance, only Admissions/GM should withdraw. | Prevents Reception from silently cancelling clinically active or GM-approved cases. | `ResidentialIntakeService@withdrawIntake` | **Yes** |
| **Sidebar Duplicate Item `"OPD & Intake Queue"`** | `NavigationRegistry.php:95-103`, `lang/en/shms.php:2163` | **REDUNDANT & MISLEADING** | Still named `"OPD & Intake Queue"` for a residential-only centre; duplicates `Reception & Enquiries`. | Eliminates instant sidebar confusion; consolidate to one `"Reception"` item. | `NavigationArchitectureTest.php` | **Yes** |
| **Dashboard OPD Counter (`$opdTodayCount`)** | `DashboardService.php:165-173, 608-610, 682-684, 819-826` | **BROKEN** | Queries `OpdConsultation` instead of `AdmissionIntake`, always showing `0` for new residential arrivals. | Fixing it makes Dashboard accurately reflect residential arrivals. | `DashboardRedesignTest.php` | **Yes** |
| **Orphaned Route `PUT /reception/inquiries/{inquiry}`** | `routes/web.php:66`, `ReceptionController@updateInquiry` | **BROKEN / DISCONNECTED** | Backend method exists, zero UI form/button invokes it. | Either add a small inline "Update Follow-Up" action or remove dead route. | None | **Yes** |
| **Orphaned Route `POST /reception/intakes/{intake}/emergency`** | `routes/web.php:61`, `ReceptionController@triggerEmergency` | **BROKEN / DISCONNECTED** | Backend route exists, zero UI button on `reception/show.blade.php` invokes it. | Wire a single emergency button on Draft detail or remove if handled on arrival form. | None | **Yes** |
| **23+ Unrendered Validated Fields + 4 Dead Lookups in `ReceptionController`** | `ReceptionController.php:157-168, 1080-1174` | **UNNECESSARY** | Controller queries `tribes`, `substance_routes`, `legal_statuses`, `religions` and validates 23+ fields that don't exist on the form (including clinical substance dosage/frequency/relapse reason). | Faster page loads, cleaner validation, zero accidental clinical field capture at Reception. | None | **Yes** |
| **Legacy `POST /reception/walk-in` & `updateConsultationStatus`** | `routes/web.php:68-69`, `ReceptionController.php:631-1075` (444 lines!) | **REDUNDANT (Legacy Compatibility)** | 444 lines of legacy OPD code sitting inside `ReceptionController`, not reachable from any UI. | Removing immediately would break 4 legacy PHPUnit test files (`ShmsPhaseOneTest`, `ShmsFullSystemTest`, `ShmsPhaseTwoClientIntakeTest`, `ShmsEndToEndImprovementsTest`). Isolate to a `LegacyOpdController` or retire when tests migrate. | 4 legacy test files + historical `opd_consultations` records | **Yes** |
| **`/admissions/create` Empty New-Client Form When `?intake_id=` Passed** | `admissions/create.blade.php:102, 117` | **BROKEN** | Checks `@if($opdVisit)` instead of `@if($opdVisit || $residentialIntake)`, forcing duplicate client typing even for cleared intakes. | Fixes Stage 7 handover immediately. | `AdmissionController@create` | **Yes** |
| **`ClientController` Ignoring `admissionIntakes` in Directory & Global Search** | `ClientController.php:48-51, 161-164`, `AdmissionController.php:66-72` | **BROKEN** | Clients registered via Reception are invisible in `/clients` Directory and Global Search until admitted. | Fixes broken cross-module visibility. | `ClientController`, `AdmissionController` | **Yes** |

---

## 6. Wrong-Department Functionality Register

| Item Currently Inside Reception | Actual Owner Department | Evidence | Where It Belongs |
|---|---|---|---|
| **Centre Operational Review & Recommendation (`Stage 5A`)** | Centre Management (`admissions.manage`) | `reception/show.blade.php:131-141`, `routes/web.php:63` | Admissions / Centre Queue (`/admissions`) |
| **General Manager Final Admission Decision (`Stage 5B`)** | Executive / General Manager (`admissions.approve`) | `reception/show.blade.php:143-161`, `routes/web.php:64` | Unified Approvals Inbox (`/approvals` — **already exists there!**) |
| **Financial Clearance Action Link (`Open Finance Clearance`)** | Cashier / Finance (`finance.billing`) | `reception/show.blade.php:43-47` | Cashier Dashboard (`/cashier` — **already lists approved intakes!**) |
| **Bed Assignment Action Link (`Admit to Bed`)** | Admissions (`admissions.manage`) | `reception/index.blade.php:185-190`, `reception/show.blade.php:49-53` | Admissions Queue (`/admissions/create`) |
| **Management Intake & Conversion Analytics (`/reception/reports`)** | Management / Reporting (`reports.executive` / `admissions.manage`) | `reception/reports.blade.php`, `routes/web.php:56` | Official Reports Hub (`/reports`) |
| **Detailed Substance History Validation (`frequency`, `dosage`, `route`, `prior_treatments`, `relapse_reason`, `motivation_notes`, `criminal_record`)** | Clinical Team (Nurse / Doctor / Psychologist) | `ReceptionController.php:1126-1140`, `ResidentialIntakeService.php:154-166` | Clinical Assessment (PIMIFO Form on Clinical workspace) |
| **Post-Handover Withdrawal of Clinically Active / Approved Intakes** | Admissions / General Manager | `reception/show.blade.php:167-176`, `ReceptionController@withdrawIntake` | Admissions / Approvals (Reception cancels **Drafts only**) |
| **Tracking 8 Downstream Departmental Stages on Reception Desk** | Clinical, Doctor, Centre Mgmt, GM, Finance, Admissions | `reception/index.blade.php:88-96` | Each department's own workspace + Management Overview |

---

## 7. UX Problems & Evidence

1. **Identity Crisis (4 Conflicting Labels):**
   - Sidebar shows **`OPD & Intake Queue`** + **`Reception & Enquiries`** (`lang/en/shms.php:2163-2164`).
   - Browser `<title>` says **`Intake — SHMS`** (`reception/index.blade.php:3`).
   - Page `<h1>` says **`Reception`** (`reception/index.blade.php:32`).
   - Default tab says **`Intake Pipeline`** (`reception/index.blade.php:58`).
   - *Result:* A new receptionist has no clear mental model of where Reception starts or ends, and sees "OPD" even though Sobber House has no OPD.
2. **Three Competing Search Bars on One Screen:**
   - Topbar `Search client, ID, or phone...` (`layouts/app.blade.php:123`) + Mid-page `Search existing clients...` (`reception/index.blade.php:71`) + Filter bar `Search residents...` (`reception/index.blade.php:111`).
   - *Result:* Immediate decision paralysis; typing into the wrong box returns "No records found" for a real arrival.
3. **12-Pill Visual Overload:**
   - `reception/index.blade.php:82-106` renders 12 filter pills in a dense cluster right above a 5-control filter bar and an 8-column table. Most pills show `0` and represent departments Reception does not control.
4. **Redundant Buttons & Navigation Paths:**
   - `+ Register New Arrival` (top right) and `New Arrival` (tab directly below) go to the exact same URL (`?tab=arrival`).
   - `+ Log Phone Inquiry` opens a drawer from the header, while `Inquiries Register` tab and `Reception & Enquiries` sidebar item open the inquiries table—which has **no** `+ New Inquiry` button inside the tab itself.
5. **Unnecessarily Long Arrival Form (`?tab=arrival`) with Hidden Complexity:**
   - Screen B asks **21 visible fields** + **12 more inside `<details>`** = **33 fields**, including `home_phone`, `secondary_phone`, `children_count`, `marital_status`, `education_level`, `occupation`, `ward`, `sponsor_full_name`, `sponsor_phone`, `prior_rehab_history`, and `administrative_notes`.
   - Worse, the bright red **Emergency Clinical Alert box** sits at the very top of every routine registration (`reception/index.blade.php:247-268`), adding visual anxiety even for calm family arrivals, AND submits the same `<form>`—meaning if a receptionist clicks "Send Emergency Alert Now" before typing a first name, validation can still trip if they aren't careful.
6. **Zero Feedback on Inquiry Close & Missing Inquiry Follow-Up Editing:**
   - Clicking `Close` on `reception/index.blade.php:493-499` immediately closes the inquiry with no modal, no confirmation, and a hardcoded `"Closed by Reception"` reason.
   - No UI exists to update an inquiry's follow-up date or log call-back notes (`PUT /reception/inquiries/{inquiry}` is unreachable).
7. **Confusing Technical Audit Action Slugs in Reception Detail:**
   - `reception/show.blade.php:182` prints raw developer event keys like `intake.created`, `intake.handed_over`, `intake.doctor_cleared` instead of plain English/Kiswahili labels.
8. **Misleading `Next Responsible Department` / Progress Bar for Reception:**
   - Showing Receptionist a 4-stage box (`Admin -> Doctor Section R -> GM Decision -> Finance`) with `Doctor's Name`, `GM Decision Status`, and `Financial Clearance Status` (`reception/show.blade.php:58-87`) exposes downstream status jargon Reception cannot act on.

---

## 8. Permission & Privacy Audit Findings

Comparing **actual codebase authorization** against the **approved Sobber House Governance Model (`PHASE-1.2-FINAL-RESIDENTIAL-ARCHITECTURE.md`)**:

| Check | Approved Governance Rule | Actual Implementation Today | Status | Exact Evidence |
|---|---|---|---|---|
| **Can Reception view Clinical Assessments / Diagnoses / Vitals / Therapy?** | **NO** — Strict clinical confidentiality (`clinical.*` required) | **YES (CRITICAL PRIVACY LEAK!)** — `receptionist` has `clients.view` (`OrganizationSeeder.php:158`). On `/clients/{client}`, `AuthorizationService::canViewClinicalRecords()` (`line 159`) and `ClientController::show()` (`lines 252-344`) and `clients/show.blade.php:10` fall back to `$user->roleEnum()->canViewClinicalRecords()`, which returns `TRUE` for any `role_key` except `Cook` and `Accountant`! A Receptionist sees **Vitals, Therapy Summaries, PIMIFO Suicide/Withdrawal Risk, Clinical Impression, Screening Scores, and Doctor Comments**! | **FAIL (P0 SECURITY DEFECT)** | `app/Services/AuthorizationService.php:152-160`, `app/Http/Controllers/ClientController.php:185, 252-344`, `resources/views/clients/show.blade.php:9-10`, `app/Enums/UserRole.php:95-98` |
| **Can Reception view Doctor Section R clinical notes?** | **NO** — Only non-clinical cleared/pending status if authorized | **PARTIAL FAIL** — On `/reception/intakes/{intake}`, `doctor_clearance_summary` is NOT rendered (PASS), **HOWEVER** on `/clients/{client}` timeline (`ClientController.php:327`), `$as->medical_officer_comments` IS rendered to Receptionist via the P0 bug above! | **FAIL (via Client 360)** | `app/Http/Controllers/ClientController.php:321-331` |
| **Can Reception view Confidential Psychologist Notes?** | **NO** (`clinical.confidential` required) | **PASS** — `therapy_sessions.confidential_notes` is gated by `clinical.confidential` / `canViewConfidentialPsychologyNotes()`. | **PASS** | `app/Enums/UserRole.php:167-170` |
| **Can Reception view Financial Balances / Invoices?** | **NO** — Unless also holding `finance.billing` | **PARTIAL FAIL** — Billing tab on `/clients/{client}` is gated by `finance.billing` (`ClientController.php:383`) and Reception screens hide money (PASS). **HOWEVER**, `reception/show.blade.php:82-84` shows exact `financial_clearance_status` (`unpaid`, `formally_waived`, `fully_sponsored`, `approved_payment_plan`) to Receptionists even though Reception doesn't need financial waiver/sponsorship details! | **PARTIAL** | `resources/views/reception/show.blade.php:80-86` |
| **Can Reception record payments?** | **NO** — Requires explicit `finance.billing` | **PASS** — `/cashier/*` and legacy `storeWalkIn` (`collect_fee_now`) strictly enforce `finance.billing`. | **PASS** | `CashierController.php`, `ReceptionController.php:716-718` |
| **Can Reception approve admissions?** | **NO** — General Manager (`admissions.approve`) only | **PASS** — `decideIntake` enforces `admissions.approve` (`manager` only). | **PASS** | `ResidentialIntakeService.php:487-491` |
| **Can Reception assign beds?** | **NO** — Requires `admissions.manage` + hard gates | **PASS on backend**, **FAIL on Client 360 UI** — `AdmissionController@store` enforces `admissions.manage` (`line 111`), **HOWEVER** `clients/show.blade.php:84` checks `$role->canManageAdmissions()` so a Receptionist with `role_key = assistant_supervisor` sees the `+ Admit to Bed` and `Edit` buttons (and `ClientController::update`, `storeGuardian`, `storeBelonging` STILL check `$user->roleEnum()->canManageAdmissions()` — allowing a pure Receptionist to **bypass `admissions.manage` and edit Client Master Files, Guardians, and Resident Belongings!!**). | **FAIL (P0 ACCESS BYPASS)** | `app/Http/Controllers/ClientController.php:457, 534, 578, 597, 623`, `resources/views/clients/show.blade.php:84, 94` |
| **Can Reception modify intake after handover?** | **NO** — Locked after handover | **PARTIAL FAIL** — `updateIntake()` blocks edits after handover (PASS), **HOWEVER** `withdrawIntake()` (`ResidentialIntakeService.php:558`) allows `reception.manage` to **cancel an intake even after Clinical/Doctor/GM approval**, and `storeDocument()` (`ReceptionController.php:421`) allows post-handover uploads without checking `isEditableByReception()`. | **PARTIAL FAIL** | `app/Services/ResidentialIntakeService.php:558`, `app/Http/Controllers/ReceptionController.php:421`, `resources/views/reception/show.blade.php:167` |
| **Client Photo Privacy (`Client::photoUrl()`)** | Must stream via authorized private route (`files.client.photo`) | **BROKEN** — `ResidentialIntakeService.php:58` stores photos on `'local'` (private), but `Client::photoUrl()` (`Client.php:291`) returns `asset('storage/...')` (broken link on `clients/show.blade.php:56`). | **BROKEN** | `app/Models/Client.php:291`, `resources/views/clients/show.blade.php:56` |

---

## 9. Client Registration Field Ownership Matrix (`docs/fomu ya client.pdf`)

Every field on the official 6-page **Pillimissanah Foundation Client Intake Form & Client Agreement Contract** (`docs/fomu ya client.pdf`) mapped to its **single true owner department** and **exact collection stage** (collect once, reuse everywhere):

| Paper Form Section & Field (`fomu ya client.pdf`) | Page | Single Owner Dept | Collection Stage | Reception | Clinical | Finance | Admissions / House Ops |
|---|---|---|---|---|---|---|---|
| **Intake Date & Arrival Time** | p.1 | **Reception** | Stage 2 (Arrival) | **Collect** | Read | Read | Read |
| **First, Middle, Last Name & Common Name (Alias)** | p.1 | **Reception** | Stage 2 (Arrival) | **Collect** | Read | Read | Read |
| **Date of Birth & Sex (Male/Female)** | p.1 | **Reception** | Stage 2 (Arrival) | **Collect** | Read | Read | Read |
| **National ID (NIDA) & Client Photo** | p.1 | **Reception** | Stage 2 (Arrival) | **Collect** | Read | — | Read |
| **Client Contacts (Mobile 1, Mobile 2, Home Tel, Email)** | p.1 | **Reception** | Stage 2 (Arrival) | **Collect** | Read | Read | Read |
| **Residential Address (Street, Ward, District, Region)** | p.1 | **Reception** | Stage 2 (Arrival — optional/expandable) | **Collect** | Read | — | Read |
| **Religion, Marital Status, Children, Education, Profession, Occupation** | p.1 | **Admissions / Social Intake** (or optional at Reception) | Stage 2 or Stage 7 Onboarding | Optional | Read | — | **Complete at Onboarding** |
| **Physical Fitness / Disability** | p.1 | **Clinical (Nurse)** | Stage 4A (Clinical Assessment) | **Exclude** *(clinical)* | **Collect** | — | Read (accommodations only) |
| **2a. Drug Use History (Type, Age of First Use, Mode of Use)** | p.2 | **Clinical** *(Reception captures 1 broad "Primary Substance / Stated Concern" only for routing)* | Stage 4A (Clinical) | Broad concern only | **Collect full history** | — | — |
| **2b. Substance Frequency & Dosage** | p.2 | **Clinical** | Stage 4A (Clinical) | **Exclude** | **Collect** | — | — |
| **3a–3b. Prior Addiction Treatment History (Year, Place, Treatment, Clean Time)** | p.2 | **Clinical** | Stage 4A (Clinical) | **Exclude** | **Collect** | — | — |
| **3c–3d. Reason for Relapse & Motivation for Treatment** | p.2 | **Clinical (Psychologist / Counsellor)** | Stage 4A (Psychosocial) | **Exclude** *(sensitive)* | **Collect** | — | — |
| **4. Criminal Records (Convicted / Detained / Incarcerated + Details)** | p.2 | **Clinical / Admissions Management** | Stage 4A / Stage 5A | **Exclude** *(sensitive legal)* | **Collect** | — | Read (risk review) |
| **5. Medical History (HIV/AIDS, Hepatitis B/C, Diabetes, Hypertension, TB, Mental Illness, Other)** | p.3 | **Clinical (Nurse & Doctor)** | Stage 4A / 4B | **STRICTLY EXCLUDE (PHI)** | **Collect** | — | — |
| **6. Next of Kin / Guardian (Name, Relationship, Address, Home Tel, Mobile, Email)** | p.3 | **Reception** *(skipped cleanly for Adult Self-Referral)* | Stage 2 (Arrival) | **Collect** | Read | Read | Read |
| **7. Sponsor (if different from Next of Kin — Name, Relationship, Address, Phone, Email)** | p.3 | **Finance / Cashier** *(Reception may note name/phone if sponsor walks in)* | Stage 6 (Billing Setup) | Optional quick note | — | **Collect & Verify** | Read |
| **Office Use Only: Registration Number, Received By, Title, Signature, Date** | p.3 | **System / Reception** | Auto-generated at Stage 2 | **Auto (`INT-...`, `created_by`, timestamp)** | Read | Read | Read |
| **Client Agreement Contract: 90-Day Probation Rules & Terms** | pp.4–5 | **Admissions / House Manager** | Stage 7 (Bed Assignment & Onboarding) | **Exclude** | — | — | **Collect & Sign** |
| **Medical Examination Certificate Submission** | p.5 §4d | **Clinical (Doctor Section R)** | Stage 4B (Doctor Clearance) | Upload letter if brought at gate | **Verify & Clear** | — | Read (cleared status) |
| **Fees Payable: Caution Money (Refundable) + Residency Fees (Months)** | p.5 §4e | **Finance / Cashier** | Stage 6 (Billing & Clearance) | **Exclude** | — | **Collect & Receipt** | Read (cleared gate only) |
| **Drug & Alcohol Test upon Arrival** | p.5 §4f | **Clinical (Nurse / Doctor)** | Stage 4A / 4B | **Exclude** | **Conduct & Record** | — | — |
| **4-Party Contract Signatures (House Manager, Witness, Resident, Parent/Guardian)** | p.6 | **Admissions / House Manager** | Stage 7 (Onboarding) | **Exclude** | — | — | **Collect & Sign** |

**Key Insight from the Paper Form:** Pages 2–3 of `fomu ya client.pdf` contain heavy **Clinical PHI** (HIV/AIDS, Hepatitis B/C, Mental Illness, Substance Dosage, Relapse, Criminal History), while Pages 4–6 are the **Admissions & Financial Contract** (90-day rules, caution money, monthly fees, 4-party signatures). Attempting to cram the whole paper form into Reception is the root cause of form bloat and clinical privacy leaks!

---

## 10. Proposed Simplified Reception Architecture

### Should Reception Have 2 Screens or 3 Screens?
**Recommendation: ONE Unified Reception Page with 2 Primary Views (Tabs) + 1 Dedicated Arrival Form = Effectively 2 Workspaces (3 Tabs max, zero separate `/reception/reports`, zero 12-pill pipeline, zero wrong-department forms).**

Why **2 Workspaces + 1 Lightweight Inquiry Register** (`Reception Desk`, `Register Arrival`, `Phone Inquiries`) is the absolute minimum clean structure:
- **Fewer than 2 screens (combining Arrivals + Form on one page)** creates a giant cluttered scroll page.
- **More than 3 screens (adding Reception Reports + complex Intake Detail management + duplicate sidebar entries)** re-introduces the exact bloat the Owner wants eliminated.
- **Sidebar reduces from 2 confusing links (`OPD & Intake Queue`, `Reception & Enquiries`) to ONE clean link: `Reception`** (`Mapokezi`), opening `/reception`.

### Screen-by-Screen Simplified Specification

#### Screen 1 — **Reception Desk** (`GET /reception`, default view)
- **Purpose:** Show Reception ONLY what Reception needs to act on today, plus a simple non-clinical status check for families who call back asking *"What is the status of our relative?"*.
- **Header (Clean, Single-Action Hierarchy):**
  - Title: **`Reception`** + Centre Badge + Today's Date.
  - Primary CTA: **`+ Register Arrival`** (switches to Screen 2 — **NOT duplicated in the tab bar**).
  - Secondary CTA: **`+ Log Inquiry`** (opens quick Inquiry Drawer).
  - *Removed:* `Reception Reports` button, duplicate `New Arrival` tab, middle duplicate-search bar.
- **Simple 4-Bucket Filter Strip (Replaces 12 Pills):**
  1. **Needs Reception Action** (`Draft` / `Missing Docs`) — count badge
  2. **Urgent Alert** (`Emergency Hold`) — shown in red only when count > 0
  3. **Handed to Clinical** (all in-progress downstream stages grouped cleanly as one non-clinical bucket: `"In Progress — [Department]"`)
  4. **Completed / Closed** (`Admitted`, `Not Approved`, `Referred`, `Cancelled`)
- **Single Search Box:** One clean search input (`Name, Phone, Ref, or Guardian`) filtering the Reception list.
- **Table Columns (6 clean columns instead of 8):**
  `Ref` | `Client & Phone` | `Arrival Time` | `Guardian / Arrival Mode` | `Current Stage (Plain Label)` | `Action`
- **Actions Available:**
  - If `Draft`: **`Continue`** (resumes Screen 2) or **`Cancel Draft`** (with confirmation + reason).
  - If `Handed Over` or `Completed`: **`View Receipt / Summary`** (opens compact read-only Slide-Over Drawer or minimal summary card showing ONLY Reception's own administrative record, uploaded documents, and one-line `"Currently With: Clinical Team / Doctor / Management / Finance / Admitted"` — **zero Clinical PHI, zero GM/Centre approval forms, zero Finance/Bed buttons**).
- **Information Strictly Excluded:** Doctor clearance notes, clinical assessments, suicide/withdrawal risk, financial balances/waiver reasons, GM decision forms, Centre recommendation forms, Bed assignment buttons.

#### Screen 2 — **Register New Arrival** (`GET /reception?view=arrival` or `/reception/arrivals/create`)
- **Purpose:** Fast, 2-minute administrative registration of a person physically arriving at the centre—always checking for returning clients first.
- **Step 0 (Top of Form — Only Place Duplicate Search Lives):**
  - *"Returning client? Search by name, phone, or NIDA first"* → 1-click **"Reuse Existing Profile"** (blocks if already actively admitted).
- **Compact Core Form (Only ~11 Required/Essential Fields):**
  1. **Centre** (auto-selected & hidden if user only has 1 centre!)
  2. **Identity:** First Name\*, Middle Name, Last Name\*, Alias, Sex\*, Date of Birth, Phone, NIDA ID, Photo (optional).
  3. **Arrival & Companion:** Arrival Mode\* (`With Guardian`, `Adult Self-Referral`, `Institutional Referral`), Referring Institution (shown only if Referral), Guardian Name / Relationship / Phone (required only if `With Guardian`; hidden for `Adult Self-Referral`).
  4. **Brief Intake Reason & Routing:** Primary Stated Concern\* (broad lookup: Alcohol, Cannabis, Heroin, Polydrug, etc. — for routing only), Reason for Seeking Help\* (short text), Supporting Document upload (optional: ID / Referral Letter).
  5. **Optional "More Address & Background Details" accordion** (collapsed by default: Region, District, Ward, Street, Secondary Phone, Referral Source, Admin Note — **no clinical or sponsor billing fields**).
- **Clear Actions at Bottom:**
  - **`Save Draft`** (if waiting for documents/family)
  - **`Hand Over to Clinical Team ->`** (locks Reception edits, notifies Nurse & Doctor, returns to Reception Desk)
  - Separate subtle red link/button in header: **`Medical Emergency at Gate?`** (opens focused 2-field Urgent Clinical Alert modal: Client Name/Identifier + Crisis Description → notifies Doctor & Nurse immediately without requiring the full form and without creating an Admission).
- **Where Data Goes Next:** `admission_intakes` (`awaiting_clinical`) → **Clinical Team (Nurse / Doctor)** owns Stage 4 immediately.

#### Screen 3 — **Phone Inquiries** (`GET /reception?view=inquiries`, Tab 2 next to Reception Desk)
- **Purpose:** Track people who call, WhatsApp, or walk in just asking for information—completely separate from Client records.
- **Simple 3-Bucket Filter:** `Open` (`new` + `follow_up`), `Arrived` (`converted`), `Closed`.
- **Fields (Quick Drawer — 7 fields):** Centre (auto if single-centre), Caller Name\*, Caller Phone\*, Relationship\*, Channel (`Phone / WhatsApp / Walk-In / Referral`), Prospective Client Name/Alias, Stated Concern\*, Follow-Up Date, Notes.
- **Actions Available:**
  - **`Arrived -> Register`** (pre-fills Screen 2 and marks Inquiry converted on save)
  - **`Log Follow-Up`** (wires the currently orphaned `updateInquiry` endpoint to update date & call notes!)
  - **`Close`** (prompts for a brief reason with confirmation instead of silent hardcoded close)
- **Information Excluded:** Client codes, clinical data, financial data, admissions.

---

## 11. Proposed Simplified Workflow Diagram

```mermaid
flowchart LR
    A["Phone Call / Walk-In Question\n(Reception: Inquiries Tab)"] -->|"Person Arrives"| B["Check Returning Client\n& Register Basic Arrival\n(Reception: New Arrival)"]
    W["Direct Walk-In Arrival"] --> B
    B -->|"Missing Info"| D["Save Draft\n(Editable by Reception)"]
    D --> B
    B -->|"Acute Crisis at Gate"| E["Urgent Clinical Alert\n(Notifies Doctor & Nurse;\nNO Admission Created)"]
    B -->|"Hand Over to Clinical"| C["END OF RECEPTION OWNERSHIP\n(Record Locked for Reception)"]
    C --> CL["Clinical Team\n(Nurse Triage + Full PIMIFO Form)"]
    E --> CL
    CL --> DOC["Doctor\n(Sole Section R Medical Clearance)"]
    DOC --> MGMT["Centre Review -> GM Approval\n(Admissions / Approvals Inbox)"]
    MGMT --> FIN["Cashier / Finance\n(Billing, Caution Deposit & Clearance)"]
    FIN --> ADM["Admissions\n(Bed Assignment & 90-Day Contract)"]
```

---

## 12. Features Recommended for Retention

| Feature | Implementation Evidence | Why Essential | Dependent Modules | Owner Approval |
|---|---|---|---|---|
| **Residential-Only `admission_intakes` Table & Model** | `2026_12_24_100001_...php`, `AdmissionIntake.php` | Cleanly separates pre-admission residential arrivals from legacy OPD and active beds. | Clinical, Cashier, Approvals, Admissions | Retain |
| **Inquiry Register & One-Click Convert to Arrival** | `Inquiry.php`, `ReceptionController@storeInquiry` | Prevents polluting `clients` table with callers who never arrive. | `admission_intakes.inquiry_id` | Retain (wire follow-up edit + close reason) |
| **Live Returning-Client Duplicate Check** | `ReceptionController@searchClients` | Critical to prevent duplicate resident profiles for relapsed clients. | `clients` table | Retain (move exclusively inside New Arrival form) |
| **Save Draft / Resume Draft** | `ResidentialIntakeService@createOrUpdateIntake` | Prevents data loss when families arrive with incomplete details. | `admission_intakes` | Retain |
| **Adult Self-Referral Support** | `arrival_mode = adult_self_referral` | Avoids forcing staff to invent fake guardians for independent adults. | `admission_intakes`, `client_guardians` | Retain |
| **Immediate Emergency Clinical Alert** | `ResidentialIntakeService@triggerEmergencyAlert` | Life-safety gate for acute withdrawal/overdose without bypassing admission governance. | `AlertService`, Clinical Doctor/Nurse | Retain (move to clean modal trigger) |
| **Private Supporting Document Streaming** | `SecureFileController@intakeDocument` | Protects referral letters & NIDA copies with auth + centre scope + audit logs. | `files.intake.document` | Retain |
| **Hard Multi-Stage Admission Gates (Doctor → GM → Finance → Bed)** | `ResidentialIntakeService.php:356-680` | Enforces institutional governance, SoD, and Caution Deposit liability isolation. | Clinical, Approvals, Cashier, Admissions | Retain & close `/admissions/create` bypass! |

---

## 13. Features Recommended for Removal or Relocation

| Feature | Evidence | Action | Impact if Removed/Relocated | Cross-Module Dependencies | Owner Approval? |
|---|---|---|---|---|---|
| **Duplicate Sidebar Menu `"OPD & Intake Queue"`** | `NavigationRegistry.php:95-112` | **REMOVE duplicate & RENAME single item to `"Reception"`** | Eliminates sidebar confusion & outdated "OPD" terminology. | Update `NavigationArchitectureTest.php` | **Required** |
| **12 Pipeline Stage Filter Pills & 5-Control Filter Bar** | `reception/index.blade.php:82-130` | **SIMPLIFY to 4 Reception buckets + 1 search bar** | Cuts visual clutter by ~70%; Reception focuses on its own work. | None | **Required** |
| **Mid-Page Duplicate Search Bar on Workspace & Inquiries Tabs** | `reception/index.blade.php:71-78` | **RELOCATE inside "Register Arrival" form only** | Reduces search bars on Reception Desk from 3 to 1 (plus fixed global topbar search). | None | **Required** |
| **Duplicate `+ Register New Arrival` Button vs `New Arrival` Tab** | `reception/index.blade.php:41-44, 60-63` | **REMOVE duplicate tab link** (keep 1 primary CTA button) | Single clear path to start an arrival. | None | **Required** |
| **Centre Recommendation Form inside Reception Detail** | `reception/show.blade.php:131-141` | **RELOCATE to Admissions / Centre Management view** | Restores clean departmental boundary. | Keep/move `POST` route; update `ReceptionAndCashierSystemTest` | **Required** |
| **GM Final Decision Form inside Reception Detail** | `reception/show.blade.php:143-161` | **REMOVE from Reception** (keep ONLY in `/approvals`) | Eliminates duplicate approval UI; GM uses `/approvals` exclusively. | `/approvals` posts to `reception.intakes.decision` (keep backend route or move to `/approvals/intakes/{intake}/decision`) | **Required** |
| **Finance Clearance & Admit-to-Bed Buttons inside Reception** | `reception/index.blade.php:185-190`, `reception/show.blade.php:43-54` | **REMOVE from Reception UI** (already present in `/cashier` & `/admissions`) | Reception stops trying to be Finance/Admissions. | None | **Required** |
| **Standalone `/reception/reports` Page** | `ReceptionController@reports`, `reception/reports.blade.php` | **RELOCATE into `/reports` Hub** (as an Intake & Conversion report for Management) | Removes executive analytics from Reception desk; consolidates reporting. | `ReceptionAndCashierSystemTest` route check | **Required** |
| **23+ Unrendered Validated Clinical/Background Fields & 4 Dead Lookups** | `ReceptionController.php:157-168, 1080-1174` | **REMOVE from Reception validation & queries** (keep Clinical fields in Clinical module) | Prevents clinical data capture at Reception; reduces DB queries on every load. | None | **Required** |
| **Post-Handover Cancel/Withdraw & Upload for `reception.manage`** | `reception/show.blade.php:116-127, 167-176` | **RESTRICT to Draft / Pending Documentation only** for Reception | Prevents Reception modifying/cancelling cases already owned by Clinical/GM/Finance. | Update `ResidentialIntakeService@withdrawIntake` | **Required** |
| **444 Lines of Legacy OPD Code in `ReceptionController`** | `ReceptionController.php:631-1075` | **ISOLATE into `LegacyOpdController` (or retire after updating 4 legacy tests)** | Cuts `ReceptionController` in half and removes all OPD code from Reception. | 4 legacy tests (`ShmsPhaseOneTest`, `ShmsFullSystemTest`, `ShmsPhaseTwoClientIntakeTest`, `ShmsEndToEndImprovementsTest`) | **Required** |
| **P0 Privacy Leak (`AuthorizationService::canViewClinicalRecords` & `ClientController`)** | `AuthorizationService.php:152-160`, `ClientController.php:252-344, 457-625` | **REPAIR immediately** (strictly permission-based, zero `roleEnum()` fallback when DB roles exist) | Closes P0 clinical PHI exposure and unauthorized edit bypass for Receptionists. | `ClientController`, `clients/show.blade.php`, `AuthorizationService` | **Required (Security P0)** |
| **Broken Dashboard OPD Counter (`$opdTodayCount`)** | `DashboardService.php:165-173` | **REPAIR to count `AdmissionIntake` instead of `OpdConsultation`** | Dashboard shows real residential arrivals instead of `0`. | `DashboardRedesignTest.php` | **Required** |
| **Broken `/admissions/create` Intake Prefill & Direct Bypass** | `admissions/create.blade.php:102, 117`, `AdmissionController.php:196-206` | **REPAIR prefill & enforce residential intake gate** | Stops double data entry and enforces Doctor + GM + Finance gates consistently. | Legacy admission tests must be checked before enforcing hard gate on all admissions | **Required** |

---

## 14. Risks and Dependencies of Simplification

1. **Automated Test Coupling (High Visibility, Easy to Manage):**
   - `NavigationArchitectureTest.php` expects current sidebar domain structure (`reception_opd` / `reception_enquiries`).
   - `DashboardRedesignTest.php` asserts Dashboard KPI labels/counts for `reception.manage`.
   - `ReceptionAndCashierSystemTest.php` exercises `reception.reports`, `reception.intakes.recommend`, and `reception.intakes.decision`.
   - 4 legacy test files (`ShmsPhaseOneTest`, `ShmsFullSystemTest`, `ShmsPhaseTwoClientIntakeTest`, `ShmsEndToEndImprovementsTest`) still POST to `/reception/walk-in` and `/admissions` without an `admission_intake_id`.
   - *Mitigation:* Never delete legacy backend endpoints blindly until tests are updated in the same controlled sprint; isolate legacy OPD into a dedicated controller first.
2. **Existing Data Safety:**
   - **Zero database drops or destructive migrations are required.** Simplification is primarily UI, routing, navigation, controller cleanup, and authorization hardening over the existing `admission_intakes`, `inquiries`, and `clients` tables.
3. **Multi-Role Staff (e.g., Head Supervisor who also covers Reception):**
   - Because SHMS allows one employee to hold multiple roles (e.g., `receptionist` + `admissions.manage`), removing Centre Recommendation / Bed Assignment from Reception's screen must ensure those staff still have a **clear, 1-click home** for those actions in **Admissions (`/admissions`)** and **Approvals (`/approvals`)** without losing speed.
4. **Client Visibility in `/clients` Directory:**
   - Adding `orWhereHas('admissionIntakes', ...)` to `ClientController::index()` and `ClientController::lookup()` must be paired with the **P0 Clinical Privacy Fix** in `AuthorizationService::canViewClinicalRecords()` first, so expanding directory visibility never exposes Clinical PHI to Receptionists.

---

## 15. Recommended Implementation Sequence (Awaiting Owner Approval)

Execute in **4 small, safe, testable phases** (zero schema destruction):

1. **Phase 1 — Security & Broken Cross-Module Links (Highest Priority, Zero UI Risk):**
   - Fix `AuthorizationService::canViewClinicalRecords()` and `ClientController` (`show`, `update`, `storeGuardian`, `storeBelonging`, `clients/show.blade.php`) so pure Receptionists NEVER see Clinical PHI or bypass `admissions.manage`.
   - Fix `Client::photoUrl()` to use the authorized private route `route('files.client.photo', $this)`.
   - Include `admissionIntakes` in `ClientController::index()` & `ClientController::lookup()` so residential arrivals are searchable globally.
   - Fix `DashboardService` to count `AdmissionIntake` instead of legacy `OpdConsultation`.
   - Lock `withdrawIntake()` & `storeDocument()` for `reception.manage` to Draft / Pending-Doc intakes only.
2. **Phase 2 — Navigation & Terminology Cleanup:**
   - Merge sidebar `OPD & Intake Queue` + `Reception & Enquiries` into ONE clean item: **`Reception`** (`Mapokezi`).
   - Standardize all EN/SW labels (`Reception`, `New Arrival`, `Phone Inquiries`) — removing all `"OPD"` wording from active UI.
3. **Phase 3 — Simplify Reception Screens & Relocate Wrong-Department Features:**
   - Simplify `reception/index.blade.php` to the 2-tab Reception Desk + Phone Inquiries layout (4 simple status buckets, 1 search bar, 1 primary `+ Register Arrival` CTA, clean Inquiry Follow-Up edit & Close reason modal).
   - Streamline Screen B (`New Arrival`) to the ~11 essential administrative fields + Returning-Client Search at top + clean Emergency Alert modal.
   - Simplify `reception/show.blade.php` into a read-only Administrative Summary (removing Centre Recommendation, GM Decision, Finance/Bed buttons, and raw audit slugs).
   - Move Centre Operational Recommendation & Ready-for-Bed queue cleanly into Admissions (`/admissions`), keep GM Decisions strictly in `/approvals`, fix `admissions/create.blade.php` intake prefill, and move Reception intake metrics into `/reports` Hub.
4. **Phase 4 — Legacy OPD Isolation & Full Verification:**
   - Move the 444 lines of legacy OPD methods out of `ReceptionController` into `LegacyOpdController` (keeping historical routes intact if needed) and run the full PHPUnit + Pint + Vite + Live EN/SW QA gate.
