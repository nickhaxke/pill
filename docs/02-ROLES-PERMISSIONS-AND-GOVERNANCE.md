# Organizational Hierarchy, Roles & Data Governance

This document defines **who uses the system**, **which centres they can access**, **what actions they can perform**, and **what privacy boundaries protect clients, clinical records, and money**.

---

## 1. Multi-Centre Access Model (Flexible Assignment Architecture)

Every user account belongs to one of three **Scope Modes**:

| Scope Mode | Who Uses It | How It Works |
|---|---|---|
| **Global (All Centres)** | Top Director, General Manager, Assistant Manager *(+ optional HQ Accountant)* | Automatically views every active centre (e.g., Kigamboni VIP, Kigamboni Men, Kigamboni Women, Mwanza) with ability to filter by a single centre or compare all centres side-by-side. |
| **Single-Centre Scoped** | Head Supervisor, Assistant Supervisor, Cook | Hard-locked to their assigned centre. Cannot view clients, rooms, meals, or cash records of any other centre. |
| **Flexible 1-to-Many Clinical Scope** | Doctor, Nurse, Psychologist | Linked via a `centre_user` assignment table. If a specialist serves **1 centre**, the system opens directly into that centre. If a specialist rotates across **2 or more centres**, they see a clean **Centre Switcher** and an "All My Assigned Centres" task queue. |

> **Why this matters:** A doctor or psychologist may cover *Kigamboni VIP + Kigamboni Men + Kigamboni Women*, while Mwanza has its own dedicated clinical team. The same permission model handles both dedicated and rotating staff without code changes.

---

## 2. Detailed Role Definitions

### Tier A — HQ Multi-Centre Management (3 Levels)

| Role Key | Display Title (EN / SW) | Primary Mandate |
|---|---|---|
| `top_director` | **Top Director / Executive Leader** *(Mkurugenzi / Kiongozi Mkuu)* | Full system authority across all centres: final financial approval ceiling, user & role governance, audit trail inspection, clinical/parent-report oversight, high-level discharge & policy control. |
| `manager` | **General Manager** *(Meneja Mkuu)* | Day-to-day multi-centre command: reviews compliance across all centres, approves standard expense requisitions, oversees client billing & sponsorships, approves transfers/discharges, reviews behavior & clinical alerts. |
| `assistant_manager` | **Assistant Manager** *(Meneja Msaidizi)* | Operational follow-up across all centres: verifies daily supervisor & kitchen submissions, conducts preliminary checks on maintenance tickets & food requests, flags missing daily reports or overdue retirements. |

*(Recommended Optional Role for Growth: **`accountant` — HQ Finance Officer / Mhasibu**, scoped to all centres for Client Billing, Consultation Fees, Petty Cash Disbursement & Retirement Reconciliation—without access to confidential clinical/therapy notes. Until a dedicated accountant is hired, these capabilities can be assigned to `manager` / `assistant_manager` via permission toggles.)*

### Tier B — Centre Operations (Per-Centre Staff)

| Role Key | Display Title (EN / SW) | Primary Mandate |
|---|---|---|
| `head_supervisor` | **Head Supervisor** *(Msimamizi Mkuu wa Kituo)* | Runs daily centre life: client admission & bed placement, daily routine oversight, teaching/12-step session logs, behavior management, first-level endorsement of centre repair/food requests, verifying local cash receipts, drafting Parent Progress Reports, and optionally recording centre-level fee payments. |
| `assistant_supervisor` | **Assistant Supervisor** *(Msimamizi Msaidizi)* | Executes floor routines: morning/evening roll call, logging lessons/sessions & client attendance, reporting client mood/behavior incidents, logging broken facility items with photos. |
| `cook` | **Cook / Kitchen Staff** *(Mpishi)* | Logs daily meals served against resident headcount, updates daily pantry stock IN/OUT, flags low food inventory, and initiates food purchase requests. |

### Tier C — Clinical & Psychosocial Team (1 or Multiple Centres)

| Role Key | Display Title (EN / SW) | Primary Mandate |
|---|---|---|
| `doctor` | **Doctor** *(Daktari)* | Medical consultations, initial health screening review, hospital lab/referral tracking, diagnoses, writing digital prescriptions, and medical clearance for discharge. |
| `nurse` | **Nurse** *(Nesi)* | Daily Medication Administration Record (MAR) driven by doctor prescriptions, vital signs, detox/withdrawal monitoring, nursing care logs, and clinic medicine/supply stock. |
| `psychologist` | **Psychologist / Counselor** *(Mwanasaikolojia)* | Individual/group/family counseling logs, relapse trigger & insight scoring, psychological assessments, and writing parent-safe progress summaries alongside private clinical notes. |

---

## 3. Permission Matrix Across All 8 Modules

**Legend:** `F` = Full Control (Create/Read/Update/Approve) · `W` = Write/Log · `E` = Endorse/Verify · `C` = Charge Order (Posts billable request only) · `R` = Read Only · `S` = Summary Only (No raw confidential text) · `—` = No Access

| Module / Capability | Top Director | Manager | Asst Manager | Head Sup | Asst Sup | Cook | Doctor | Nurse | Psychologist |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **1. Admissions & Client Registry** | F | F | R/W | W/R | R | — | R | R | R |
| **2. Daily Roll Call & 12-Step Sessions** | R | R | R | F | W | — | R | R | W/R |
| **3. Behavior & Incident Alerts** | F | F | R | F | W | — | R | R | W/R |
| **4. Doctor Consultations & Prescriptions** | R | S | — | S | — | — | F | R | R |
| **5. Nurse Vitals & Daily Meds (MAR)** | R | S | — | S | — | — | R | F | R |
| **6. Psychologist Confidential Notes** | R | —* | — | — | — | — | R | — | F |
| **7. Psychologist Parent-Safe Summary** | F | R | R | R | — | — | R | R | F |
| **8. Unified Client File, Parent PDF & Dispatch** | F | F | R | F (Draft/Send*) | S | — | R | R | R |
| **9. Client Billing, Tariffs & Cashier Counter** | F (Void/Waive) | F (Approve/Bill) | R/W | R/W* | — | — | C (Order*) | C (Order*) | — |
| **10. Kitchen Meals & Food Store** | R | R | E | E/R | R | F | — | — | — |
| **10b. Pharmacy/Medical & General Store Stock** | F | F | E | F (General)/E | W (Issue) | — | R | F (Pharmacy) | — |
| **11. Maintenance Tickets (Broken Items)** | F | F | E | E/W | W | W | W | W | W |
| **12. Expense Requisitions & Approvals** | F (Final) | F (Tier 2) | E (Verify) | E (Tier 1)/W | W | W | W | W | W |
| **13. Cash Disbursement & Retirements** | F | F | E | W (Upload) | W (Upload) | W | — | W | — |
| **14. Staff, Roles & Audit Logs** | F | R | — | — | — | — | — | — | — |

*\*Notes on configurable governance toggles:*
- **Psychologist Confidential Notes:** By default visible only to the **Psychologist**, **Doctor** (for medical safety), and **Top Director**. General Manager and Head Supervisor see the *Parent-Safe Summary* and session attendance count without exposing deeply sensitive trauma disclosures.
- **Clinical Charge Triggers (`C = Charge Order`):** Doctor and Nurse do not collect money, edit invoices, or apply discounts—when they order a chargeable lab screening, external medical item, or extra clinical service, it can automatically post a pending bill item to the client's folio for HQ/Cashier review.
- **Client Billing at Centre Level:** Configurable per centre—either payments are collected strictly at HQ/Cashier, OR `head_supervisor` can record consultation/installment receipts which remain `"Pending HQ Verification"` until confirmed at cashier shift close.
- **External Report Dispatch Gate (`Draft/Send*`):** Head Supervisors can draft a Parent Progress Report; configurable policy determines whether they can send directly to an authorized guardian or require HQ `Manager` sign-off first. Every dispatch is logged.

---

## 4. Core Governance & Security Rules (*Sheria za Utawala na Usalama*)

1. **Zero Cross-Centre Leakage:** Every database query for centre-scoped or clinical-scoped roles MUST filter by `centre_id` (single or assigned pivot IDs). Accessing `/clients/{id}` from another centre returns `403 Forbidden`.
2. **Confidential Clinical Shield:** Financial staff, cooks, and assistant supervisors can never view raw medical diagnoses, HIV/Hep-B lab records, or confidential psychotherapy notes.
3. **No Silent Edits / Hard Deletes:** Critical records (Client Profiles, Prescriptions, Medication Administrations, Client Payments, Requisitions, Expense Retirements) use **Soft Deletes** and write an **Immutable Audit Log** entry (`user_id`, `role`, `action`, `model`, `before`, `after`, `timestamp`, `ip_address`).
4. **Time-Window Locking on Daily Logs:** Staff can edit today's roll call or meal log freely during the day; once a day is closed (or after 24 hours), edits require `head_supervisor` or `manager` override with a logged reason—preventing backdated tampering.
5. **Separation of Financial Duties:** The person who *requests* money for a broken gate or food restock **cannot** be the sole approver of their own requisition. Approval always moves up at least one authority level.
6. **Billing & Void Integrity (*Sheria ya Kufuta au Kupunguza Bill*):** Issued client bills and payment receipts can **never** be deleted or silently overwritten. Discounts, sponsorship adjustments, or wrong entries require a formal **Credit Note / Adjustment / Void Request** approved by `Manager` or `Top Director` with a mandatory written reason.
7. **Authorized Guardian Communication Rule:** Official progress reports and fee statements may ONLY be dispatched to contacts listed in `client_guardians` with `can_receive_reports = true`, and every dispatch (PDF download, Email, or WhatsApp share) is permanently logged.
