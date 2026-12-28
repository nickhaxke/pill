# SHMS — OWNER DECISIONS REQUIRED

**Baseline:** Commit `a56e7f5` (`main`) | **Scope:** Strictly unresolved institutional, clinical, financial, and governance decisions NOT already answered by existing PIMIFO documentation or confirmed Owner rulings.

> **Already Confirmed (NOT Re-Asked Here):** Option A Top Director clinical separation; strict separation of `psychologist` (`clinical.psychology` + `clinical.confidential`) vs `counsellor` (`clinical.counselling`); retirement of `clinical.psychologist`; `clinical.confidential.break_glass` never granting direct access; strictly residential sober-house model (zero OPD); `TZS` currency & PIMIFO identity; `RPT-01` raw vitals hidden from non-clinical viewers; Active Residents denied to `Cashier` & `HR Manager`.

---

## `DEC-01` — Admission Approval Sequence & Stage 5A Recommendation (`AUD-016`)
- **Decision Required:** Between Doctor Section R clearance (`STAGE_CLINICAL_COMPLETED`) and Bed Allocation (`STAGE_READY_FOR_BED`), what is the exact required sequence between **Management Admission Approval** and **Cashier Financial Clearance**, and is **Stage 5A (`recommendIntake`)** actually needed?
- **Available Alternatives:**
  - **Option A (Recommended):** `Doctor Cleared → Management Admission Approval (1 step) → Cashier Billing & Payment → Ready for Bed`. Retire Stage 5A (`recommendIntake`).
  - **Option B:** `Doctor Cleared → Cashier Billing & Payment → Management Final Approval → Ready for Bed`.
  - **Option C:** Keep two-step `Stage 5A Recommendation → Stage 5B Final Approval` (build UI for Stage 5A).
- **Operational Consequences:** Option A prevents Cashier from collecting fees for a prospective client whom Management later rejects (avoiding immediate refund friction) and removes an unnecessary extra click (Stage 5A). Option B requires refunding fees whenever Management declines admission.
- **Recommended Option:** **Option A.**
- **Can Development Continue Without This Decision?** **Yes** for Phases 0, 1, and 2. **Required before Phase 3.**

---

## `DEC-02` — Operational Meaning of Section R `Special Observation` (`AUD-019`)
- **Decision Required:** When a Doctor selects Section R decision **`Special Observation`**, does the client stay in pre-admission hold or proceed to residential admission under high-observation nursing protocol?
- **Available Alternatives:**
  - **Option A:** Pre-admission clinical hold (blocks Cashier & Bed Allocation until Doctor re-assesses and upgrades to `Cleared`).
  - **Option B (Recommended for Sober House):** Admittable high-observation residential status (proceeds to Admission/Bed with mandatory high-frequency vitals & Doctor review watchlist).
- **Operational Consequences:** Option A prevents admitting unstable clients who need closer medical vetting first; Option B allows admitting withdrawal/vulnerable residents into a monitored bed with mandatory nursing alerts.
- **Recommended Option:** **Clinical Owner / Medical Director confirmation** (Option B is common in residential detox/sober houses if 24/7 nursing exists; Option A if nursing is daytime-only).
- **Can Development Continue Without This Decision?** **Yes** for Phases 0–4. **Required before Phase 5.**

---

## `DEC-03` — Institutional AMA (Against Medical Advice), Absconded & Record Retention Protocols (`AUD-019`, `AUD-002`)
- **Decision Required:** Confirm three institutional clinical/legal policies:
  1. **AMA / Absconded Protocol:** Who authorizes immediate bed release after AMA/absconding, when are guardians legally notified, and how is financial follow-up handled without detaining a departing adult?
  2. **Detox Watchlist Default Window:** How many days (e.g., 7 vs 14 days) should a `Detox Supervision` flag stay active before mandatory Doctor review?
  3. **Medical & Financial Record Retention Period:** Confirm PIMIFO's approved statutory/institutional retention duration (Tanzania legal review) and disposal authorization rule.
- **Available Alternatives:** Institutional policy parameters configured by PIMIFO leadership + legal/clinical advisors.
- **Operational Consequences:** Determines exact state transitions for AMA/absconded discharge, MAR immediate closure, guardian notification rules, and retention/legal-hold flags.
- **Recommended Option:** Clinical Director + Legal Advisor confirm written policy; system stores configurable retention duration with hard delete permanently disabled (`RESTRICT`).
- **Can Development Continue Without This Decision?** **Yes** for Phases 0–4. **Required before Phase 5.**

---

## `DEC-04` — Reports Hub Access & Consolidation Policy (`AUD-013`, `AUD-020`, `AUD-032`)
- **Decision Required:** Confirm three reporting boundaries:
  1. **Standalone vs Unified Reports:** Should `reception.reports` and `cashier.reports` be folded into the Official Reports Hub (e.g., upgrading `RPT-13` and adding Reception Intake Funnel) or kept as separate module pages?
  2. **Inter-Clinical Report Separation (`RPT-08` & `RPT-09`):** Should Nurse MAR (`RPT-08`) and Doctor Lab/HIV/TB Register (`RPT-09`) be restricted to `clinical.doctor|clinical.nurse` (blocking Addiction Counsellors), while keeping `RPT-10` for the full clinical team?
  3. **Financial Summary Visibility on `RPT-01` & `RPT-03`:** Should non-billing staff holding `reports.parent` (`Program Manager`, `Centre Manager`) see fee totals on `RPT-01`, and should non-billing `clients.view` staff (`Receptionist`, `Nurse`, `Aftercare`) see exact financial balances on `RPT-03` Discharge Clearance Certificate (or only a `CLEARED / PENDING` status badge)?
- **Available Alternatives:**
  - **Recommended:** (1) Fold `reception.reports` & `cashier.reports` into Reports Hub (with quick links from modules); (2) Restrict `RPT-08`/`RPT-09` to Doctor/Nurse; (3) Show only `CLEARED / PENDING` financial badge on `RPT-03` for non-billing roles (exact TZS figures only for `finance.billing`), and hide fee summaries on `RPT-01` unless actor has `finance.billing` (or explicit approval).
- **Operational Consequences:** Enforces clean minimum-necessary financial and clinical privacy and removes duplicate report screens.
- **Recommended Option:** Recommended bundle above.
- **Can Development Continue Without This Decision?** **Yes** for Phases 0–7 (`RPT-03` balance masking can be done in Phase 1 if approved immediately; Hub consolidation happens in Phase 8).

---

## `DEC-05` — Settings Consolidation & Which of the 31 Dead Settings Must Be Active (`AUD-033`, `AUD-034`)
- **Decision Required:**
  1. Authorize retiring legacy `/settings` by moving `Master Lookups`, `Rooms & Beds`, and `Tariffs` into `/settings/center`, and merging `/admin/users` + `/settings/center/users` into **one** User & Access Manager.
  2. Confirm which currently unimplemented settings in `/settings/center` should be **wired into live code** vs **removed** (e.g., password policy `min:8`, session timeout, login lockout, probation days, centre-specific caution deposit amount, centre-specific receipt payment accounts/paybills, configurable approval thresholds for waivers/refunds/forfeitures/stock-takes).
- **Available Alternatives:**
  - **Option A (Recommended):** Consolidate onto `/settings/center` + single User Manager; wire core Security, Approval Ceilings, Probation, and Per-Centre Finance/Receipt overrides; **delete** unbuilt SMS/WhatsApp API/backup-cloud toggles until real integrations are commissioned.
  - **Option B:** Wire all 39 settings including external SMS/SMTP/cloud integrations (higher cost & timeline).
- **Operational Consequences:** Option A eliminates false security assurance immediately and keeps admin UX clean and truthful.
- **Recommended Option:** **Option A.**
- **Can Development Continue Without This Decision?** **Yes** for Phases 0–7. **Required before Phase 8.**

---

## `DEC-06` — Residential Room Searches, Contraband Seizures & Bed Board Scope (`AUD-022`)
- **Decision Required:** Confirm whether PIMIFO wants structured **Room Search / Contraband Seizure Logs** and a **Visual Bed Board** inside Residential Operations in Phase 6 (and whether urine drug screening belongs in Clinical Nursing or House Operations).
- **Available Alternatives:**
  - **Option A (Recommended):** Add Operations Bed Board (with intra-centre bed swap) + Room Search/Contraband Custody Log in Operations; keep urine drug screening strictly in Clinical (Doctor/Nurse) as clinical PHI.
  - **Option B:** Keep current Operations modules (bug fixes only) and defer Room Searches/Bed Board.
- **Operational Consequences:** Option A covers a core sober-house safety/contraband workflow while keeping medical drug tests cleanly inside the clinical PHI firewall.
- **Recommended Option:** **Option A.**
- **Can Development Continue Without This Decision?** **Yes** for Phases 0–5. **Required before Phase 6.**

---

## `DEC-07` — HR & Tanzanian Payroll Scope (`AUD-029`)
- **Decision Required:** Should SHMS implement full Tanzanian statutory payroll (PAYE brackets, NSSF 10%/10%, NHIF, WCF, SDL, payslips, Finance disbursement) OR keep HR focused on **Staff Directory, Attendance, Shift Rosters, and Leave Management** while payroll runs in external accounting software?
- **Available Alternatives:**
  - **Option A (Recommended for Speed & Reliability):** Fix Attendance, Leave, Shift Rosters, and Staff Directory + export clean Monthly Attendance/Hours CSV for external payroll, OR implement basic gross/allowance/custom-deduction payroll with Finance disbursement approval (no hardcoded `750,000` / `10%` assumptions).
  - **Option B:** Build full TRA/PAYE/NSSF/WCF/SDL Tanzanian statutory payroll engine inside SHMS.
- **Operational Consequences:** Option B adds ongoing statutory tax-table maintenance liability; Option A delivers reliable daily HR operations quickly without statutory miscalculation risk.
- **Recommended Option:** **Option A** (or clarify if full TRA statutory payroll is mandatory).
- **Can Development Continue Without This Decision?** **Yes** for Phases 0–6. **Required before Phase 7.**

---

## `DEC-08` — Cashier Shift Drawer Scope for Petty Cash (Marejesho) & Resident Pocket Money (`AUD-027`)
- **Decision Required:** At PIMIFO centres, are **Petty Cash Expense Disbursements / Returned Change (*Marejesho*)** and **Resident Pocket Money Cash Deposits/Withdrawals** physically handled inside the same **Cashier Shift cash drawer** as client fee collections, or in separate petty-cash / house-supervisor safes?
- **Available Alternatives:**
  - **Option A:** Same Cashier drawer — link cash disbursements, returned change, and pocket money directly into `cashier_shifts` expected-cash reconciliation.
  - **Option B:** Separate Petty Cash Float / Pocket Money Custody Safe — track them in dedicated float ledgers reconciled independently from the fee-collection shift drawer (while still routing Expense/Marejesho approvals through `/approvals`).
- **Operational Consequences:** Directly determines how Cashier shift expected-cash variance is calculated daily.
- **Recommended Option:** Match PIMIFO's actual physical cash box practice at the centres (Option B is standard accounting practice when fee collections must be banked intact without dipping into fee cash for expenses!).
- **Can Development Continue Without This Decision?** **Yes** for Phases 0–3. **Required before Phase 4.**
