# Client Proposal Readiness, Rollout & Change Management Plan

This document prepares the team to present a clear, persuasive, standard **Project Proposal** to the Sober House leadership—and ensures smooth adoption once development begins.

---

## 1. Proposal Executive Talking Points (*Kwa Nini Mfumo Huu?*)

When presenting to the Sober House leadership, focus on the **five business outcomes** rather than technical jargon:

1. **One Master Client File (*Faili Moja la Mteja*) — Zero Lost History:**  
   When a parent calls asking for an update, leadership prints or sends **one complete report** in seconds showing admission date, classes attended, supervisors, behavior, health care, counseling summary, and fee balance.
2. **End of Blind WhatsApp Reporting:**  
   Every centre submits structured daily roll calls, lessons, behavior logs, meals, and medication rounds in under 3 minutes on any phone—giving HQ a live dashboard across all centres.
3. **Clinical Continuity & Privacy:**  
   Doctors write prescriptions once; nurses automatically see today's medication queue; psychologists maintain strictly confidential clinical notes alongside clean parent-safe progress updates.
4. **Clear Client Fee & Consultation Control:**  
   Full visibility into consultation fees, monthly residential agreements, partial/full sponsorships, installment receipts, and overdue balances.
5. **100% Proof on Repairs & Petty Cash (*Marejesho*):**  
   No more guessing why cash is requested or where change went—every repair starts with a damage photo, passes through clear approvals, and closes only when receipt photos, returned change, and after-repair photos are uploaded.

---

## 2. Standard Technical & Operational Guarantees

- **Technology Stack:** **Laravel (PHP 8.4) + MySQL/MariaDB + Tailwind CSS + Livewire** — fast on low-bandwidth mobile connections, easy to deploy on standard cPanel/VPS hosting, and cleanly maintainable.
- **Standalone Security:** Completely isolated from public marketing websites (zero public exposure of client records, clinical notes, or internal cash flows).
- **Daily Automated Backups:** Scheduled daily database & uploaded-document backups with role-based access and full audit logs.
- **Kiswahili & English Native Support:** Staff never struggle with unfamiliar English medical/system jargon.

---

## 3. Paper-to-Digital Transition & Staff Training Plan (7-Day Rollout)

Because frontline staff currently operate on paper and WhatsApp, rollout follows a low-stress **Parallel-to-Live** approach:

| Day | Activity | Participants | Goal |
|---|---|---|---|
| **Day 1** | **Configuration & Data Seeding** | Project Team + HQ Manager | Set up all active centres, rooms/beds, fee plans, pantry items, and staff accounts/role assignments. |
| **Day 2** | **Pilot Client Migration** | Head Supervisors + Asst Supervisors | Enter current active residents (*Mapokezi*), bed assignments, guardian contacts, and current fee balances. |
| **Day 3** | **Frontline Hands-On Workshop (2 hrs)** | Supervisors + Cooks | Practice 1-tap Roll Call, Daily Sessions, Meal Logs, Pantry Stock, and taking photos of maintenance issues/receipts on phones. |
| **Day 4** | **Clinical Hands-On Workshop (2 hrs)** | Doctors + Nurses + Psychologists | Practice Consultation → Digital Prescription → Nurse Daily MAR → Psychologist Confidential vs. Parent-Safe notes. |
| **Day 5** | **HQ & Financial Controls Workshop** | Top Director + Manager + Asst Manager | Practice Multi-Centre Dashboard, Client Billing Receipts, Requisition Approvals, and Mandatory Retirements (*Marejesho*). |
| **Day 6–7** | **Shadow Operations + Go-Live** | All Staff | Run digital logs alongside paper for 48 hours to catch questions; verify 100% daily compliance; retire WhatsApp paper reports. |

---

## 4. Acceptance Criteria Before Sign-Off (Definition of Done)

The system is considered ready for full handover when the client verifies all 8 criteria:
1. A new client can be admitted, assigned a bed, billed for consultation/monthly fees, and issued a receipt.
2. Daily roll call, 12-step/lesson attendance, and behavior alerts work in both **Kiswahili** and **English** on a mobile browser.
3. Rotating clinical staff assigned to 2+ centres can switch centres cleanly, while single-centre staff remain strictly isolated to their centre.
4. A Doctor's prescription immediately generates the Nurse's daily medication checklist (MAR).
5. A Psychologist's confidential notes stay hidden from unauthorized roles while their parent-safe summary appears in the **1-Click Parent Report PDF**.
6. Cooks can log daily meals against active centre headcount and update pantry stock IN/OUT.
7. A broken item ticket with a photo flows through Requisition → Approval → Disbursement → Retirement (receipt photo + returned change + after photo), and overdue advances alert HQ.
8. HQ Management views live occupancy, daily log compliance, arrears, and cash status across all centres from one screen.

---

## 5. Quick Confirmation Checklist for Your Client Proposal Meeting

Ask the Sober House leadership these 6 practical policy questions during the proposal review so we configure exact numbers in Laravel:

1. **Exact List of Centres & Bed Capacities:** Confirm the active centres, bed/room names, and gender rules (e.g., VIP, Men, Women, Mwanza).
2. **Fee Structure & Consultation Rules:** What are the standard consultation fee, intake kit fee (if any), and monthly rates per centre tier? Who is allowed to approve fee waivers/sponsorships?
3. **Approval Thresholds (*Viwango vya Uidhinishaji*):** Up to what amount (TZS) can a **General Manager** approve alone vs. what amount requires **Top Director** sign-off?
4. **Retirement Deadline (*Muda wa Marejesho*):** After cash is disbursed, how many hours (e.g., `48` or `72 hours`) before it is flagged overdue? Should overdue staff be blocked from requesting new cash until settled?
5. **Dedicated Finance / Accountant Role:** Will HQ start with the 3 Management Tiers handling fee/cash approvals, or should we activate a dedicated `Accountant / Mhasibu` role?
6. **Parent Report Sign-Off & Dispatch Channels:** Can a **Head Supervisor** send the Parent Master Report directly, or must **Manager / Top Director** approve it first? Is PDF + Email + 1-click WhatsApp Share sufficient at launch before adding automated paid SMS/WhatsApp APIs?
7. **Consultation & Discharge Gate Rules:** Must the **Consultation Fee** always be paid/waived before Doctor assessment (`Strict Prepaid`), and should unpaid client balances strictly block discharge unless Manager/Director approves a Payment Plan?
