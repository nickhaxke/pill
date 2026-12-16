# Operational Workflows & Business Rules (*Sheria za Uendeshaji*)

This specification defines the exact step-by-step workflows and enforced system rules (*sheria*) for every daily activity inside the Sober House Operations System.

---

## Workflow 1: Hospital-Style Client Intake, OPD Consultation & Residential Admission

### Step-by-Step Flow (Reception → Triage → Consultation → Bed Admission)
1. **Walk-In / Phone Inquiry / OPD Registration:**
   - Staff records caller/guardian name, phone, relationship, preferred centre, substance concern, and creates either a quick **Inquiry** or an **Outpatient Consultation Visit (`OPD`)**.
   - **Consultation Fee Gate:** At reception, the system generates the **Consultation Fee Bill** from the Service Tariff Catalogue. Configurable policy determines whether the family pays/receives a Waiver before entering Doctor/Psychologist assessment, or is billed on the client folio.
2. **Nurse Triage & Initial Screening (Hospital Flow):**
   - Before or upon intake, Nurse records baseline **Vitals** (BP, Pulse, Temp, Weight), visible withdrawal signs, allergies, and schedules partner hospital screenings (HIV, Hep B, TB/General Checkup).
3. **Formal Residential Admission (`IPD` / Mapokezi):**
   - Search existing clients first (to handle **Readmissions** cleanly without creating duplicate people!).
   - Assign:
     - **Unique Client Code** (e.g. `SH-KIG-2026-014`) + optional **Privacy Alias** if family requests discretion.
     - **Centre & Bed/Room** (must be an unoccupied bed).
     - **Authorized Guardian(s) (`Mzazi/Mlezi`):** At least 1 primary guardian with phone, relationship, `can_receive_reports = true`, and `preferred_channel` (`PDF/Print`, `WhatsApp`, `Email`).
     - **Substance & Background Profile:** Primary/secondary substances, duration of use, allergies, medical red flags.
     - **Personal Belongings Inventory:** List of items brought & held in safe custody (phone, ID, cash, clothes) signed off at intake.
     - **Fee Plan, Initial Folio & Sponsorship Agreement:** Select Centre Fee Plan (`VIP`, `Standard`, or `Sponsored`), Intake Kit Fee, Monthly Rate, Payer Type (`Family`, `Partial Sponsor`, `Full Sponsor`), and Initial Deposit/Payment.

### Enforced Rules (*Sheria*)
- **Rule 1.1 (Episode Separation):** A person (`clients`) can have multiple `admissions` (stays) and `opd_consultations` over time. All clinical, session, and billing records tie to `client_id` (and `admission_id` when inpatient) so historical episodes remain intact forever.
- **Rule 1.2 (Bed Integrity):** Two active clients cannot occupy the same bed simultaneously. Discharging or transferring a client automatically releases their bed.
- **Rule 1.3 (Centre Transfer):** Moving a client between centres (e.g., Kigamboni Men → Kigamboni VIP) creates a logged transfer record, updates `centre_id` & `bed_id`, adjusts monthly billing rate forward if tier changes, and keeps the entire Master File intact.
- **Rule 1.4 (Hospital-Style Sticky EMR Banner):** Every client screen displays a persistent header banner with Photo, Client ID, Age/Gender, Centre & Bed, Allergies badge, Active Meds count, Current Balance Due, and Clinical/Behavior Alert flags.

---

## Workflow 2: Daily Centre Accountability Loop (*Kazi za Leo*)

Every operational user sees a **"Today's Checklist"** upon login so nobody wonders what to do:

1. **Morning & Evening Roll Call (`07:30` & `20:00`):**
   - Supervisor sees all active clients in their centre on one screen.
   - Default status is selectable in 1 tap: `Present`, `Sick / Clinic`, `Hospitalized`, `Authorized Leave`, `Absent / Missing`.
   - **Rule 2.1 (Missing Client Alert):** Marking any client `Absent / Missing` immediately triggers a high-priority alert to the Head Supervisor and all 3 HQ Management tiers.
2. **Daily Classes, Therapy Circles & Activities:**
   - Supervisor or Counselor logs a session: Session Type (*12-Step Circle*, *Life Skills*, *Vocational*, *Spiritual Care*, *Fitness*, *Relapse Prevention*), Topic Title, Facilitator Name (`Nani amesimamia`), Start/End Time.
   - Ticks attending clients in one grid + optional quick participation flag (`Active`, `Quiet`, `Disruptive`).
3. **Behavior & Incident Logging:**
   - Anytime during the day, staff tap `+ Log Behavior / Incident` on a client card:
     - Type: `Positive Milestone`, `Mood/Craving Struggle`, `Rule Violation`, `Contraband/Safety Alert`, `Medical Emergency`.
     - Severity (`Low`, `Medium`, `Critical`), short note, action taken, and optional photo.
   - **Rule 2.2 (Critical Escalation):** Any `Critical` or `Contraband/Safety Alert` notifies Head Supervisor + HQ Manager + Top Director immediately.
4. **Daily Centre Compliance Monitor (HQ View):**
   - HQ sees a live traffic-light grid per centre for today:
     - `AM Roll Call` · `PM Roll Call` · `Sessions Logged` · `Meals Logged (B/L/D)` · `Nurse Med Rounds` · `Shift Handover`.
   - Eliminates chasing WhatsApp messages every evening.

---

## Workflow 3: Connected Clinical & Psychosocial Loop

### A. Doctor (`Daktari`)
1. Opens assigned centre(s) → views Consultation Queue or selects active client.
2. Records Consultation: Vitals reference, Symptoms, Clinical Findings, Diagnosis, Partner Hospital Referral & Lab Result Upload (PDF/Photo).
3. Writes **Digital Prescription**: Medicine name, dosage (e.g. `500mg`), route, timing slots (`Morning`, `Afternoon`, `Evening`, `Night`), duration in days, instructions.

### B. Nurse (`Nesi`)
1. Opens **"Today's Medication Queue (MAR)"** — automatically populated from all active Doctor Prescriptions across their assigned centre(s).
2. During Morning/Afternoon/Evening/Night rounds, taps `Given`, `Refused`, `Held`, or `Missed` + optional note.
3. Logs client **Vitals** (BP, Temp, Pulse, Weight, Detox Withdrawal Score) and records clinic supply usage.

### C. Psychologist / Counselor (`Mwanasaikolojia`)
1. Logs Individual, Group, or Family Counseling session.
2. Fills structured progress metrics: Mood, Insight/Denial Level, Relapse Risk (`Low/Medium/High`), Key Triggers, Action Plan.
3. Completes two distinct text boxes:
   - **Confidential Clinical Note:** Strictly restricted (Psychologist, Doctor, Top Director).
   - **Parent-Safe Progress Summary:** Clear, constructive progress update approved for sharing with parents/guardians.

### Enforced Rules (*Sheria*)
- **Rule 3.1 (Prescription → MAR Integrity):** Nurses cannot dispense unprescribed scheduled medications on the MAR (over-the-counter first aid is logged separately under First Aid/Nursing Care).
- **Rule 3.2 (Clinical Confidentiality):** Financial staff, cooks, and assistant supervisors never see raw Doctor diagnoses, lab PDFs, or Confidential Psychologist notes.

---

## Workflow 4: Unified Client Master File, Parent Report & Dispatch (*Namna ya Kutuma Taarifa*)

### A. Building & Exporting the 1-Click Parent Report
When a parent or guardian asks *"Mtoto wangu anaendeleaje?"*, authorized staff (`Head Supervisor`, `Manager`, `Top Director`) click **`Generate Parent Report`**:
1. System compiles automatically from admission date to today:
   - Client Identity, Centre, Admission Date, Days in Program, Planned Duration.
   - Primary Supervisors & Clinical Team assigned.
   - Roll Call Attendance Rate & Count of Sessions/Classes Attended (with recent topics & facilitators).
   - Summary of Behavior & Recovery Milestones (excluding raw internal staff alerts unless marked shareable).
   - General Health & Clinical Clearance Summary (from Doctor/Nurse public summary — no sensitive raw lab disclosures unless authorized).
   - Psychologist's **Parent-Safe Progress Summaries**.
   - Optional Toggle: **Include Fee Statement Summary** (Total Billed, Paid, Current Balance).
2. Exports as a clean, branded **PDF** ready to print or dispatch.

### B. How Notifications & Reports Are Delivered (*Namna ya Kutuma Taarifa*)
1. **Internal Real-Time Alerts (Inside the System):**
   - **Immediate Critical Alerts (Red Badge + Bell + Optional Email/SMS hook):** Missing client on Roll Call, Critical behavior/contraband incident, Unretired petty cash past 72h.
   - **Operational Queue Alerts:** Doctor signs new Prescription → Nurse sees instant badge on MAR Queue; Lab/Charge ordered → Billing Counter sees pending folio item; Daily Compliance Reminder if a centre hasn't submitted logs by `19:30`.
2. **External Guardian Dispatch (Parent Progress Reports, Bills & Receipts):**
   - **Channel 1 — Print / Download Branded PDF:** For in-person guardian visits or manual archival.
   - **Channel 2 — 1-Click Email Dispatch:** Sends official PDF directly via system SMTP to guardian's verified email address.
   - **Channel 3 — 1-Click WhatsApp Summary Share (with Secure Summary/Link):** Generates a clean, privacy-safe Kiswahili/English WhatsApp message pre-addressed to the authorized guardian's number (and optional tokenized expiring PDF link if enabled, OR attach downloaded PDF manually in WhatsApp). Architecture also keeps a clean `NotificationGateway` interface ready for paid WhatsApp Business API / SMS providers (e.g., NextSMS/Beem) later!
3. **Communication Governance Rules (*Sheria za Kutuma Taarifa*):**
   - **Rule 4.1 (Recipient Whitelist):** Reports and bills can ONLY be dispatched to guardians marked `can_receive_reports = true` on that client's record.
   - **Rule 4.2 (Confidential Strip):** Raw `confidential_clinical_notes` and restricted lab files are programmatically excluded from every parent PDF and WhatsApp summary.
   - **Rule 4.3 (Dispatch Audit Log):** Every external send/export records `report_type`, `recipient_guardian_id`, `channel`, `sent_by_user_id`, and `sent_at` so leadership always knows *who sent what information to the family and when*.

---

## Workflow 5: Hospital-Grade Client Billing, Charging & Money Rules (*Uchajiji na Sheria za Pesa*)

### 1. Service Tariff Catalogue (Master Price List)
Just like a hospital HMIS, every billable service lives in a versioned **Service Tariff Catalogue** configurable per centre tier (`Standard` vs `VIP`):
- `Consultation / Assessment Fee` (OPD or Walk-in intake consultation)
- `Admission / Registration Kit Fee` (one-time intake package)
- `Monthly Residential Care Package` (VIP Suite vs Standard Bed rate; supports 1, 3, 6, 10-month packages or monthly recurring auto-billing)
- `Lab & Partner Hospital Screenings` (HIV, Hep B, Toxicology/Urine Drug Test, General Checkup)
- `Medications / Pharmacy Charges` (if billed outside standard package)
- `Additional Therapy / Family Workshop Fee` (if applicable)
- `Property Damage / Replacement Charge` (if a resident breaks facility property)
- `Refundable Incident / Medical Deposit` (optional security deposit held on client account)

### 2. How a Client Is Charged & How Bills Are Written (*Kumwandikia Client Bill Yake*)
- **Automatic Charge Posting (Zero Forgotten Revenue):**
  - Opening a Consultation Visit → posts `Consultation Fee` to client folio.
  - Admitting a client → posts `Intake Kit` + Month 1 (or package) residential fee.
  - Doctor/Nurse ordering a chargeable Lab Test or external medicine → posts `Pending Charge` onto the client's open bill.
  - Monthly renewal job → posts next month's stay charge on the client's billing cycle day.
- **Manual Itemized Bill Writing (`Write / Add Bill Item`):**
  - Authorized Cashier/Manager selects items from the Tariff Catalogue (or custom approved description), sets quantity/unit price, and adds directly to the client's **Open Client Folio** or issues a standalone **Proforma / Official Invoice**.
- **Split Billing & Sponsorships (*Family vs. Sponsor*):**
  - Every agreement supports **100% Family Paid**, **Partial Sponsorship** (e.g. Monthly TZS 500,000 split automatically into Family Invoice TZS 200,000 + Sponsor Ledger TZS 300,000), or **100% Sponsored / Waiver**.
- **Installments, Deposits & Official Receipts:**
  - Families can pay via **Cash**, **M-Pesa**, **Mixx by Yas**, **Airtel Money**, or **Bank Transfer** (with transaction ref).
  - Unallocated deposits can sit as `Client Wallet / Advance Credit` and automatically offset upcoming invoices.
  - Every payment generates a sequential **Official Receipt (`REC-2026-XXXX`)** showing Amount Paid, Invoice Applied, and Remaining Balance.

### 3. Strict Money Rules (*Sheria za Fedha za Mteja*)
- **Rule 5.1 (Consultation Fee Rule):** Consultation fee is automatically billed on visit creation; system policy determines whether consultation requires payment/waiver before Doctor sign-off (`Strict Prepaid`) or allows billing to open folio (`Pay at Cashier`).
- **Rule 5.2 (No Silent Price Cuts, Edits, or Deletions):** Once an invoice or receipt is finalized, no user can edit the amount or delete it. Errors, discounts, or sponsorships after billing MUST be processed via a formal **Credit Note / Discount / Void Request** requiring `Manager` or `Top Director` approval and a written reason.
- **Rule 5.3 (Discount & Waiver Ceiling):** Centre staff cannot grant ad-hoc discounts; only `Manager` (up to configurable % or TZS limit) and `Top Director` (unlimited) can approve waivers/discounts.
- **Rule 5.4 (Discharge Financial Clearance Gate):** Before a client transitions to `Graduated / Discharged`, the system performs a **Financial Clearance Check**. If `Outstanding Balance > 0`, discharge is flagged as `"Blocked — Balance Due"` unless `Manager` or `Top Director` explicitly approves a **Signed Payment Plan / Credit Clearance** with a follow-up due date.
- **Rule 5.5 (Daily Cashier Shift Close):** At the end of each day, any Cash/Mobile Money collected at a centre or HQ must be closed in a **Daily Cashier Shift Summary** (`Opening Cash + Collections by Method - Banked/Handed Over`) verified by HQ Management.

---

## Workflow 6: Kitchen Meals & Multi-Store Stock Control (*Jiko & Stoo Zote*)

A Sober House manages **four distinct store categories** inside one unified inventory engine:
1. **Kitchen & Food Store (`Stoo ya Jiko`):** Rice, maize flour, beans, cooking oil, sugar, meat, fruits, gas/charcoal.
2. **Medical & Pharmacy Store (`Stoo ya Dawa & Vipimo`):** Prescribed/OTC medicines, gloves, bandages, **Urinalysis / Drug Test Kits**, syringes — with **Batch & Expiry Date tracking**.
3. **Housekeeping & Intake Kit Store (`Stoo ya Usafi & Vifaa`):** Soap, bleach/Jik, detergent, toilet tissue, bedsheets, mattresses, mosquito nets, client intake kits.
4. **Maintenance Spares (`Stoo ya Matengenezo`):** Padlocks, bulbs, plumbing fittings, hinges kept on standby.

### Step-by-Step Stock Flow
1. **Daily Meal Log (Cook):**
   - Cook sees today's **Active Headcount** automatically (e.g., 42 clients in centre) and logs Breakfast, Lunch, Dinner, and Fruits/Special Diet.
2. **Stock In (Purchases, Donations & HQ Bulk Transfers):**
   - **Purchased Stock In:** Links directly to an approved Expense Requisition (*Marejesho*) when delivered.
   - **Donations In-Kind:** Records donated food, clothes, soap, or medical supplies with donor name and estimated value.
   - **HQ → Centre Stock Transfer:** When HQ buys bulk (e.g., 20 bags of rice or boxes of gloves), HQ logs an outgoing transfer and the receiving centre confirms exact quantity received!
3. **Daily Stock Out (Consumption & Dispensing):**
   - Cook logs food quantities issued for today's meals; Nurse dispenses/deducts clinic stock or test kits; Supervisor issues housekeeping supplies.
4. **Physical Stock-Take & Variance Audit (`Kuhesabu Stoo`):**
   - Weekly/Monthly physical count compares **System Balance vs. Physical Counted Quantity**. Any shortage, damage, or expiry write-off is flagged in a Variance Report.

### Enforced Rules (*Sheria za Stoo*)
- **Rule 6.1 (Expiry Lock on Clinical Stock):** Any medical batch past its expiry date is automatically locked from Nurse dispensing and triggers a **30/60/90-day Expiry Alert**.
- **Rule 6.2 (No Silent Stock Adjustments):** Staff cannot silently overwrite stock balances; shortages, spoilage, or damaged write-offs require a logged **Stock Adjustment / Stock-Take** endorsed by `Head Supervisor` and approved by `Manager / Top Director`.
- **Rule 6.3 (Low-Stock Reorder Trigger):** Items falling below reorder threshold trigger a 1-tap **"Create Purchase Request"** pre-filled with current stock and consumption rate.

---

## Workflow 7: Maintenance & Petty Cash Accountability (*Matengenezo na Marejesho*)

Designed specifically to solve proof of damage and cash reconciliation:

```
[1. Report Broken Item]  ──(Before Photo + Urgency)──▶ [Maintenance Ticket]
                                                               │
[2. Request Money]       ◀────(Linked Ticket / Kitchen / Meds)─┘
        │
        ▼
[3. Multi-Tier Approval]
   • Step A: Head Supervisor endorses ("Verified at centre")
   • Step B: Asst Manager / Manager reviews & approves (up to threshold)
   • Step C: Top Director approves (if above threshold or policy)
        │
        ▼
[4. Disbursement]        ──(Amount + Channel + Custodian Assigned)──▶ [Open Advance]
                                                                            │
[5. Mandatory Retirement] ◀──(Receipt Photo + Spent + Change Returned + After-Repair Photo)
        │
        ▼
[6. HQ Audit & Close]    ──(Verified Balanced)──▶ [Closed & Ticket Resolved]
```

### Enforced Rules (*Sheria za Fedha na Matengenezo*)
- **Rule 7.1 (Evidence Before Cash):** Maintenance requisitions cannot be submitted without linking the Maintenance Ticket and at least **1 photo of the broken item** (or vendor quotation).
- **Rule 7.2 (Mandatory Change & Receipt Retirement):** Every disbursed cash advance stays in `"Awaiting Retirement / Marejesho"` until the custodian submits:
  1. Itemized actual spend,
  2. Uploaded **photo(s) of paper/electronic receipts**,
  3. **Exact cash balance returned** (`Actual Spent + Returned Change = Disbursed Amount`, or excess flagged for reimbursement),
  4. **After-repair photo** (if linked to a maintenance ticket!).
- **Rule 7.3 (Overdue Advance Lock):** Any advance unretired past the configured SLA (default **72 hours**) is flagged in RED to HQ. Optionally, a custodian with overdue unretired cash is **blocked from submitting new petty cash requests** until settled.
