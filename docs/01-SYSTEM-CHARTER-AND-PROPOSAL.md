# Sober House Operations & Care Management System (SHMS)
## System Charter, Strategic Objectives & Proposal Foundation

**Status:** Pre-Development Architectural Blueprint (Proposal & Engineering Baseline)  
**Target Stack:** Laravel (PHP 8.4) + MySQL/MariaDB + Mobile-First Blade/Livewire & Tailwind CSS (Standalone Web Application)  
**Primary Languages:** Bilingual UI — **Kiswahili** (Frontline Simplicity) & **English** (Clinical / Executive / Official Reports)

---

## 1. What Is This System? (*Hii ni Nini?*)

The **Sober House Operations & Care Management System (SHMS)** is a dedicated, multi-centre operational, clinical, and financial accountability platform designed with the **structure, clinical discipline, and billing precision of a Hospital Management Information System (HMIS/EMR)**—tailored specifically for the daily residential workflow of a Sober House.

Instead of running daily operations on loose sheets of paper, WhatsApp photo updates, physical patient folders, and unverified cash requests, SHMS brings **all centres, all staff roles, all client recovery records, hospital-style client billing & cashiers, kitchen inventory, and facility expenses** into one unified, mobile-friendly digital system.

> **Important Scope Boundary (Phase 1 Baseline):**  
> This system is designed as a **standalone internal operations platform**. It does **not** connect to or sync from any public marketing website at this stage. All client inquiries, walk-ins, admissions, fees, clinical notes, and centre operations live securely inside this platform.

---

## 2. The Core Problems Being Solved (*Changamoto Zinazotatuliwa*)

| # | Current Manual Reality | Operational Risk / Pain Point | How SHMS Solves It |
|---|---|---|---|
| 1 | **Paper Intake & Physical Client Files** | Files get misplaced, damaged, or scattered across desks; hard to trace full history when a client transfers or returns. | **Digital Client Dossier ("Faili Moja"):** Every client receives a permanent chronological timeline from day 1 to discharge/alumni. |
| 2 | **Paper Daily Logs Sent via WhatsApp** | Management cannot verify at a glance whether every centre completed roll call, taught sessions, or served meals; WhatsApp threads bury critical alerts. | **Daily Guided Checklist & Compliance Grid:** Staff tap checklists in < 3 minutes/day; HQ sees green/red daily status across all centres in real time. |
| 3 | **Manual Nurse, Doctor & Psychologist Notes** | Prescriptions are written on paper; lab results are photographed; clinical continuity is weak and difficult to compile cleanly. | **Connected Clinical Loop:** Doctor writes digital prescription → Nurse immediately sees today's Medication Queue (MAR) → Psychologist records encrypted/privacy-scoped notes. |
| 4 | **Parent / Guardian Progress Requests** | Producing a parent update requires flipping through multiple folders and asking supervisors, nurses, and counselors separately. | **1-Click Master Parent Report (PDF):** Automatically compiles admission summary, attendance, classes, supervisors, behavior, health status, and parent-safe psychological progress. |
| 5 | **Manual Client Fees & Consultation Tracking** | Hard to track who paid consultation fees, monthly balances, partial sponsorships, or overdue installments. | **Client Billing & Fee Ledger:** Tracks consultation fees, monthly tariffs (Standard/VIP), sponsorships/waivers, installments, balances, and PDF receipts. |
| 6 | **Unstructured Kitchen & Food Tracking** | No clear link between daily headcount, meals cooked, pantry stock remaining, and food purchase requests. | **Kitchen Daily Log & Pantry Store:** Links daily meals and active resident count to stock-in/stock-out balances and low-stock reorder requests. |
| 7 | **Broken Items & Cash Accountability (*Marejesho*)** | When a gate, pump, or bed breaks, staff struggle to prove urgency to leadership, and reconciling cash spent vs. returned change is slow and breeds mistrust. | **Photo-Backed Requisition → Approval → Retirement Loop:** Damage photo → approval chain → cash release → mandatory receipt photo + after-repair photo + returned change entry. |

---

## 3. Strategic Objectives (*Malengo Makuu ya Mfumo*)

1. **Zero Friction for Paper-Trained Staff (*Rahisi Kuliko Karatasi*):**  
   Staff transitioning from paper must find the system *faster* than writing on paper—using mobile-friendly large tap targets, Kiswahili/English toggle, pre-filled checklists, dropdowns, and direct phone camera uploads instead of long essays.
2. **Daily Habit & Continuous Accountability:**  
   Every operational role logs in daily to complete a short, clear list of *"Kazi za Leo"* (Today's Tasks). Missed logs or late updates surface automatically to supervisors and HQ management.
3. **Client-Centric Single Source of Truth (*Mteja Ndiye Msingi*):**  
   Every session, behavioral observation, vital sign, medication dose, doctor referral, counseling note, and payment links back to the Client record—building one trustworthy institutional memory.
4. **Total Financial, Billing & Asset Trust:**  
   Client charging operates like a disciplined hospital billing counter (tariff catalogue, consultation fees, itemized client folios, sponsorship splits, receipts, and strict void/discount controls), while internal spending tracks *why* money is requested (photos/stock levels), *who* approved it, *receipts*, and *returned change*.
5. **Accountable Reporting & Alerts (*Namna ya Kutuma Taarifa*):**  
   Internal red flags notify leadership immediately inside the system, while external Parent Progress Reports and Fee Statements are generated in 1 click, dispatched via PDF / Email / WhatsApp share, and logged for audit accountability.
6. **Multi-Centre Oversight With Strict Boundaries:**  
   HQ Management (3 levels) sees all centres simultaneously, while centre staff see only their own centre, and rotating clinical specialists see only the specific centre(s) assigned to them.

---

## 4. High-Level Architecture: The 8 Core Modules

```
                     ┌──────────────────────────────────────┐
                     │   HQ MULTI-CENTRE COMMAND DASHBOARD  │
                     │ (Top Director / Manager / Asst Mgr)  │
                     └──────────────────┬───────────────────┘
                                        │
        ┌───────────────────────────────┼───────────────────────────────┐
        ▼                               ▼                               ▼
┌───────────────────┐         ┌───────────────────┐         ┌───────────────────┐
│  PILLAR 1: CLIENT │         │ PILLAR 2: CLINIC  │         │ PILLAR 3: FINANCE │
│   & DAILY CARE    │         │  & PSYCHOSOCIAL   │         │   & OPERATIONS    │
├───────────────────┤         ├───────────────────┤         ├───────────────────┤
│ 1. Admissions &   │         │ 4. Doctor, Nurse  │         │ 6. Client Billing │
│    Client File    │────────▶│    (MAR) &        │         │    & Consultation │
│ 2. Daily Centre   │         │    Psychologist   │         │    Fees           │
│    Ops & Lessons  │         │ 5. 1-Click Parent │         │ 7. Kitchen & Food │
│ 3. Behavior &     │         │    Master Report  │         │    Pantry Store   │
│    Incidents      │         │                   │         │ 8. Maintenance &  │
└───────────────────┘         └───────────────────┘         │    Petty Cash     │
                                                            │    (Marejesho)    │
                                                            └───────────────────┘
```

### Module Summary
1. **Admissions, OPD Visits & Client Master File (`Faili Moja` — Hospital EMR Style):** Walk-in/consultation registration, formal residential admission (`IPD`), room/bed assignment, sticky EMR Patient Banner (ID, centre/bed, allergies, active meds, balance due), authorized guardians, belongings checklist, and readmission history.
2. **Daily Centre Operations:** Morning/evening roll call, lessons & 12-step circles (facilitator + client attendance), daily supervisor shift handover, daily compliance monitor.
3. **Behavior, Discipline & Milestones:** Quick daily mood/conduct tags, urgent incident escalation, recovery milestones.
4. **Clinical & Psychosocial Care:**
   - **Doctor:** Consultations, external hospital screening/lab uploads, chargeable order triggers, digital prescriptions.
   - **Nurse:** Triage/vitals, auto-generated daily Medication Administration Record (MAR), detox monitoring, clinic supplies.
   - **Psychologist:** Therapy notes, relapse triggers, progress scores, confidential vs. parent-safe summary separation.
5. **Unified Client Dossier, Parent Report & Dispatch Logs (*Namna ya Kutuma Taarifa*):** Chronological life-in-centre timeline, one-click PDF Parent Progress Report, internal alert center, and audited delivery logs (PDF / Email / WhatsApp Share).
6. **Hospital-Style Client Billing, Tariff Engine & Cashier Counter:** Service Tariff Catalogue (consultation, admission kit, VIP/Standard bed rates, labs, meds, damages), automated + manual itemized client folio (*bill*), split billing (Family vs. Sponsor), discounts/credit notes with approval, official receipts, cashier shift close, and discharge financial clearance.
7. **Kitchen, Meals & Multi-Store Stock (*Stoo Zote*):** Daily meal counts tied to active centre occupancy, unified inventory across **4 stores** (*Kitchen Food*, *Pharmacy/Medical & Test Kits with Batch/Expiry tracking*, *Housekeeping/Intake Kits*, *Maintenance Spares*), Purchase vs Donation stock-in, HQ-to-Centre bulk transfers, physical stock-take audits, low-stock alerts, and linked requisitions.
8. **Facility Maintenance & Expense Accountability:** Asset registry, damage reporting with camera proof, multi-tier requisition approvals, disbursement tracking, and mandatory receipt/change retirement (*Marejesho*).

---

## 5. UX Standard: Designing for Non-Technical Frontline Staff

To ensure 100% adoption by cooks, supervisors, nurses, and administrators:
- **Bilingual Switch (SW / EN):** Instant switcher in the top bar; every form label, status badge, and button has natural Kiswahili and English phrasing.
- **Role-Focused Home Screen:**
  - *Cook* sees: Today's Headcount + Log Today's Meals + Pantry Stock + Request Food.
  - *Nurse* sees: Meds Due Now (Morning/Afternoon/Evening) + Record Vitals + Clinic Stock.
  - *Supervisor* sees: Today's Roll Call + Today's Session + Log Behavior/Issue + Request Repair/Cash.
- **Maximum 3 Taps for Routine Logs:** Attendance and medication rounds default to clean card checklists rather than opening individual forms per client.
- **Camera-First Uploads:** Direct image compression on upload so staff on regular smartphones can snap a broken gate or paper receipt in seconds without heavy data usage.

---

## 6. Phased Delivery Roadmap (*Tunaanzia Wapi → Tunafika Wapi*)

| Phase | Focus Area | Key Deliverables | Outcome for Client |
|---|---|---|---|
| **Phase 1** | **Foundation, Client Registry & Daily Ops** | Auth, Bilingual UI, Multi-Centre & Multi-Site Staff Assignment, Role Permissions, Audit Logs, Client Intake + Beds + Belongings, Roll Call, Lessons/12-Step, Behavior Logs, HQ Compliance Grid. | Paper intake & WhatsApp daily supervisor reports are retired immediately. |
| **Phase 2** | **Clinical Loop & Unified Parent Report** | Doctor Consultations + Lab Uploads + Digital Prescriptions, Nurse Daily MAR & Vitals, Psychologist Sessions (Confidential + Parent-Safe), **1-Click Parent Progress Report (PDF)**. | Medical/therapy care becomes traceable; parents get professional unified reports in seconds. |
| **Phase 3** | **Client Billing, Kitchen & Expense Accountability** | Consultation & Monthly Client Fees, Sponsorships & Receipts, Kitchen Meals & Pantry Stock, Maintenance Tickets (Photo Proof) + Requisition → Approval → Retirement (*Marejesho*) Loop. | Total financial transparency—every client payment, bag of rice, and gate repair is accounted for. |
| **Phase 4** | **Executive Intelligence, DCEA Exports & Rollout** | HQ Analytics (Occupancy, Arrears, Unretired Cash, Clinical Alerts), DCEA-formatted Periodic Summaries, Staff Role Training (UAT), Live Production Deployment. | Leadership runs all centres from one dashboard with zero paper chaos. |
