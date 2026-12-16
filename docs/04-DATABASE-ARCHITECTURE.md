# Database Architecture & Laravel Data Model (ERD Blueprint)

All tables use **InnoDB / `utf8mb4_unicode_ci`**, **UTC/EAT (`Africa/Dar_es_Salaam`) timestamps**, **Soft Deletes** (`deleted_at`) on critical operational/financial tables, and foreign keys enforcing strict referential integrity.

---

## 1. Core Organization, Access & Audit Tables

| Table | Key Columns | Purpose & Relationships |
|---|---|---|
| `centres` | `id`, `code` (unique), `name`, `tier` (`standard_men`, `standard_women`, `vip`, `mixed`), `region`, `address`, `phone`, `bed_capacity`, `is_active` | Represents each Sober House branch (e.g., Kigamboni VIP, Kigamboni Men, Kigamboni Women, Mwanza). |
| `rooms_beds` | `id`, `centre_id`, `room_name`, `bed_label`, `status` (`available`, `occupied`, `maintenance`), `is_active` | Tracks physical beds per centre so admissions never overbook capacity. |
| `users` | `id`, `name`, `email`, `phone`, `password`, `role_key`, `scope_mode` (`global`, `single`, `multi`), `preferred_lang` (`sw`, `en`), `is_active`, `last_login_at` | Staff accounts across all 9 roles. |
| `centre_user` | `id`, `user_id`, `centre_id`, `is_primary` | Pivot supporting 1-centre staff AND rotating multi-centre clinical specialists (Doctor, Nurse, Psychologist). |
| `audit_logs` | `id`, `user_id`, `role_key`, `centre_id`, `action`, `auditable_type`, `auditable_id`, `old_values` (JSON), `new_values` (JSON), `ip_address`, `created_at` | Immutable change log for clinical, client, and financial governance. |

---

## 2. Client Registry, Admissions & Master Dossier Tables

| Table | Key Columns | Purpose & Relationships |
|---|---|---|
| `inquiries` | `id`, `ref_code`, `centre_id`, `caller_name`, `caller_phone`, `relationship`, `client_alias`, `substance_concern`, `status` (`new`, `consulted`, `admitted`, `closed`), `handled_by`, `notes` | Standalone pre-admission walk-in / phone inquiry tracker. |
| `opd_consultations` | `id`, `visit_no` (unique), `centre_id`, `client_id`, `inquiry_id` (nullable), `visit_date`, `consultation_status` (`waiting_payment`, `triage_ready`, `in_consultation`, `completed`, `converted_to_admission`), `billing_clearance_status` (`unpaid`, `paid`, `waived`, `folio`), `triage_nurse_id`, `attending_user_id` | Hospital-style OPD / walk-in consultation queue before or independent of residential admission. |
| `clients` | `id`, `client_code` (unique), `full_name`, `alias_name`, `gender`, `dob`, `phone`, `national_id`, `photo_path`, `home_address`, `primary_substance`, `allergies`, `wallet_credit_balance`, `status` (`prospect`, `active`, `discharged`, `aftercare`), `created_by` | Master identity of the client (persists across consultations and readmissions). |
| `client_guardians` | `id`, `client_id`, `full_name`, `relationship`, `phone`, `alt_phone`, `email`, `is_primary`, `can_receive_reports`, `can_authorize_discharge` | Authorized parents/guardians (*Mzazi/Mlezi*) eligible to receive progress & fee reports. |
| `admissions` | `id`, `admission_code`, `client_id`, `centre_id`, `bed_id`, `inquiry_id` (nullable), `admitted_at`, `planned_months`, `expected_discharge_at`, `actual_discharge_at`, `discharge_type` (`graduated`, `transferred`, `left_against_advice`, `referred`), `admission_status` (`active`, `on_leave`, `discharged`), `intake_notes`, `admitted_by` | Represents each stay episode; cleanly supports readmissions and inter-centre transfers. |
| `client_belongings` | `id`, `admission_id`, `item_name`, `quantity`, `condition_notes`, `custody_status` (`held_in_safe`, `with_client`, `returned_at_discharge`), `logged_by`, `returned_by` | Accountability for phones, cash, IDs, and personal items received at intake. |
| `centre_transfers` | `id`, `admission_id`, `from_centre_id`, `to_centre_id`, `from_bed_id`, `to_bed_id`, `reason`, `approved_by`, `transferred_at` | Audit trail whenever a client moves between centres. |

---

## 3. Daily Operations, Sessions & Behavior Tables

| Table | Key Columns | Purpose & Relationships |
|---|---|---|
| `daily_roll_calls` | `id`, `centre_id`, `admission_id`, `client_id`, `roll_date`, `shift` (`morning`, `evening`), `status` (`present`, `sick`, `hospital`, `authorized_leave`, `absent_missing`), `note`, `recorded_by` | Daily attendance with unique constraint `(admission_id, roll_date, shift)`. |
| `program_sessions` | `id`, `centre_id`, `session_date`, `start_time`, `end_time`, `session_type` (`twelve_step`, `life_skills`, `vocational`, `spiritual`, `fitness`, `relapse_prevention`, `group_therapy`), `topic`, `facilitator_user_id` (nullable), `facilitator_name`, `summary_notes`, `logged_by` | Tracks daily lessons/classes and who led them. |
| `session_attendances` | `id`, `program_session_id`, `admission_id`, `client_id`, `attended` (bool), `participation_level` (`active`, `quiet`, `resistant`, `absent`), `remark` | Links each client to every class/circle attended for the Parent Master Report. |
| `behavior_incidents` | `id`, `centre_id`, `admission_id`, `client_id`, `occurred_at`, `category` (`milestone`, `mood_craving`, `rule_violation`, `contraband_alert`, `emergency`), `severity` (`info`, `low`, `medium`, `critical`), `title`, `description`, `action_taken`, `share_with_parent` (bool), `photo_path`, `reported_by`, `reviewed_by` | Tracks behavior progress, misconduct, and alerts HQ when critical. |
| `daily_centre_handovers` | `id`, `centre_id`, `log_date`, `summary_notes`, `urgent_flags`, `submitted_by`, `verified_by`, `submitted_at` | Supervisor end-of-day sign-off replacing WhatsApp reports. |

---

## 4. Clinical & Psychosocial Care Tables

| Table | Key Columns | Purpose & Relationships |
|---|---|---|
| `medical_consultations` | `id`, `centre_id`, `admission_id`, `client_id`, `doctor_id`, `consulted_at`, `chief_complaint`, `clinical_findings`, `diagnosis`, `treatment_plan`, `hospital_referral_name`, `parent_safe_note` | Doctor consultations & clinical evaluations. |
| `clinical_lab_records` | `id`, `centre_id`, `admission_id`, `client_id`, `consultation_id` (nullable), `test_type` (`hiv`, `hep_b`, `tb`, `urinalysis_tox`, `general`, `other`), `facility_name`, `tested_at`, `result_summary`, `attachment_path`, `is_confidential` (bool), `uploaded_by` | Partner hospital screenings & toxicology/lab document storage. |
| `prescriptions` | `id`, `centre_id`, `admission_id`, `client_id`, `consultation_id` (nullable), `doctor_id`, `drug_name`, `dosage`, `route`, `freq_morning` (bool), `freq_noon` (bool), `freq_evening` (bool), `freq_night` (bool), `start_date`, `end_date`, `instructions`, `status` (`active`, `completed`, `discontinued`) | Digital prescriptions that drive the Nurse daily MAR schedule. |
| `medication_administrations` | `id`, `prescription_id`, `admission_id`, `client_id`, `centre_id`, `scheduled_date`, `slot` (`morning`, `noon`, `evening`, `night`), `status` (`given`, `refused`, `held`, `missed`), `administered_at`, `nurse_id`, `note` | Daily Nurse MAR ticks; unique constraint `(prescription_id, scheduled_date, slot)`. |
| `nursing_vitals` | `id`, `centre_id`, `admission_id`, `client_id`, `nurse_id`, `recorded_at`, `bp_systolic`, `bp_diastolic`, `pulse`, `temp_c`, `weight_kg`, `withdrawal_score`, `nursing_note` | Nurse vital signs & withdrawal monitoring logs. |
| `therapy_sessions` | `id`, `centre_id`, `admission_id`, `client_id`, `psychologist_id`, `session_date`, `mode` (`individual`, `group`, `family`), `mood_state`, `relapse_risk` (`low`, `medium`, `high`), `progress_score` (1–5), `triggers_noted`, `confidential_clinical_notes`, `parent_safe_summary`, `next_goal` | Psychologist records enforcing strict separation between confidential notes and parent-safe summary. |

---

## 5. Hospital-Grade Client Billing, Tariffs & Cashier Tables

| Table | Key Columns | Purpose & Relationships |
|---|---|---|
| `service_tariffs` | `id`, `code` (unique), `centre_id` (nullable = global), `tier_scope` (`all`, `standard`, `vip`), `category` (`consultation`, `intake_kit`, `monthly_stay`, `lab_screening`, `medication`, `therapy`, `damage_fee`, `deposit`), `name`, `default_price`, `currency` (`TZS`, `USD`), `is_taxable`, `is_active` | Master hospital-style price list for all billable items & packages. |
| `client_billing_agreements` | `id`, `admission_id` (nullable), `opd_consultation_id` (nullable), `client_id`, `payer_mode` (`family`, `partial_sponsor`, `full_sponsor`), `sponsor_name`, `monthly_agreed_fee`, `sponsor_monthly_share`, `family_monthly_share`, `billing_cycle_day`, `financial_clearance_status` (`open`, `cleared`, `credit_approved`), `created_by` | Locks stay/sponsorship pricing terms and discharge financial clearance state. |
| `client_invoices` | `id`, `invoice_no` (unique), `agreement_id` (nullable), `client_id`, `centre_id`, `payer_type` (`family`, `sponsor`), `billing_period` (e.g. `2026-12`), `subtotal`, `discount_total`, `net_total`, `amount_paid`, `due_date`, `status` (`draft`, `issued`, `partial`, `paid`, `voided`, `waived`), `issued_by` | Official client or sponsor bill / proforma folio summary. |
| `client_bill_items` | `id`, `invoice_id`, `client_id`, `centre_id`, `tariff_id` (nullable), `source_type` (`manual`, `opd_consultation`, `admission_cycle`, `lab_order`, `prescription`, `damage_incident`), `source_id` (nullable), `description`, `quantity`, `unit_price`, `line_total`, `posted_by` | Line-item charges posted automatically from clinical/intake triggers or written manually by cashier. |
| `bill_adjustments` | `id`, `invoice_id`, `client_id`, `adjustment_type` (`discount`, `waiver`, `credit_note`, `void_reversal`), `amount`, `reason`, `status` (`pending`, `approved`, `rejected`), `requested_by`, `approved_by`, `approved_at` | Enforces governance—no silent price changes or deletions without approval. |
| `client_payments` | `id`, `receipt_no` (unique), `invoice_id` (nullable for advance deposit), `client_id`, `centre_id`, `cashier_shift_id` (nullable), `amount`, `payment_method` (`cash`, `mpesa`, `mixx`, `airtel`, `bank`), `reference_no`, `payer_name`, `paid_at`, `received_by`, `verified_by`, `verification_status` (`verified`, `pending_hq`) | Records installments/deposits, links to cashier shift, and issues sequential PDF receipts. |
| `cashier_shifts` | `id`, `shift_no` (unique), `centre_id` (nullable = HQ), `cashier_user_id`, `opened_at`, `closed_at`, `opening_cash`, `cash_collected`, `mobile_collected`, `bank_collected`, `counted_cash`, `variance_amount`, `status` (`open`, `closed_pending_verify`, `verified`), `verified_by` | Daily hospital-style cashier close & cash-in reconciliation. |

---

## 6. Kitchen, Multi-Store Stock, Maintenance & Expense Accountability Tables

| Table | Key Columns | Purpose & Relationships |
|---|---|---|
| `daily_meal_logs` | `id`, `centre_id`, `meal_date`, `meal_slot` (`breakfast`, `lunch`, `dinner`, `fruits_special`), `menu_description`, `active_headcount`, `portions_served`, `special_diet_notes`, `logged_by` | Links daily meals served to actual centre occupancy; unique `(centre_id, meal_date, meal_slot)`. |
| `inventory_items` | `id`, `sku` (unique), `centre_id` (nullable = HQ central store), `store_category` (`kitchen_food`, `pharmacy_medical`, `housekeeping_supplies`, `maintenance_spares`), `item_name`, `unit` (`kg`, `liters`, `tablets`, `kits`, `pieces`, `bags`), `current_stock`, `reorder_level`, `unit_avg_cost`, `tracks_expiry` (bool), `is_active` | Unified hospital-grade inventory catalogue across Food, Medical/Pharmacy, Housekeeping, and Spares. |
| `inventory_batches` | `id`, `inventory_item_id`, `centre_id`, `batch_no`, `expiry_date` (nullable), `qty_remaining`, `unit_cost`, `source_type` (`purchase`, `donation`, `hq_transfer`), `is_expired_locked` (bool) | Tracks batch numbers and expiry dates (prevents dispensing expired meds or drug-test kits). |
| `inventory_movements` | `id`, `inventory_item_id`, `batch_id` (nullable), `centre_id`, `movement_type` (`purchase_in`, `donation_in`, `hq_transfer_in`, `hq_transfer_out`, `meal_issue_out`, `clinical_issue_out`, `housekeeping_out`, `expired_writeoff`, `stock_take_adjustment`), `quantity`, `unit_cost`, `reference_requisition_id` (nullable), `donor_name` (nullable), `note`, `recorded_by`, `approved_by` (nullable), `moved_at` | Complete Bin Card ledger for every unit entering or leaving any store. |
| `stock_transfers` | `id`, `transfer_no` (unique), `from_centre_id` (nullable = HQ), `to_centre_id`, `status` (`dispatched`, `received_verified`, `disputed`), `dispatched_by`, `received_by`, `dispatched_at`, `received_at`, `notes` | Tracks HQ bulk purchases distributed to Kigamboni VIP/Men/Women or Mwanza. |
| `stock_takes` | `id`, `audit_no` (unique), `centre_id`, `store_category`, `audit_date`, `system_qty_total`, `physical_qty_total`, `variance_value`, `status` (`draft`, `submitted`, `approved_hq`), `conducted_by`, `approved_by` | Physical stock count & shrinkage/variance governance. |
| `facility_assets` | `id`, `centre_id`, `asset_code`, `name`, `category` (`gate_security`, `plumbing`, `electrical`, `furniture`, `kitchen_equip`, `medical`, `vehicle`), `condition_status` (`good`, `needs_repair`, `out_of_service`) | Tracks gates, water pumps, beds, kitchen equipment, etc. |
| `maintenance_tickets` | `id`, `ticket_no` (unique), `centre_id`, `asset_id` (nullable), `title`, `description`, `urgency` (`low`, `medium`, `critical`), `before_photo_path`, `after_photo_path`, `status` (`reported`, `assessed`, `in_progress`, `fixed`, `verified_closed`), `reported_by`, `verified_by`, `resolved_at` | Broken item reports backed by mandatory photo proof. |
| `expense_requisitions` | `id`, `req_no` (unique), `centre_id`, `category` (`maintenance`, `kitchen_food`, `medical_pharmacy`, `utilities`, `operations`), `maintenance_ticket_id` (nullable), `title`, `justification`, `estimated_total`, `approved_total`, `quote_photo_path`, `status` (`draft`, `submitted`, `endorsed_centre`, `approved_hq`, `rejected`, `disbursed`, `retired_pending_verify`, `closed`), `requested_by`, `endorsed_by`, `approved_by` | Central expense request tied to operational need. |
| `expense_requisition_items` | `id`, `requisition_id`, `item_name`, `quantity`, `unit_price`, `line_total` | Line-by-line cost breakdown for transparent approvals. |
| `expense_disbursements` | `id`, `requisition_id`, `custodian_user_id`, `disbursed_amount`, `channel` (`cash`, `mpesa`, `bank`), `transaction_ref`, `disbursed_at`, `retirement_due_at`, `disbursed_by` | Records exact cash released and sets the mandatory retirement deadline. |
| `expense_retirements` | `id`, `disbursement_id`, `actual_spent`, `change_returned`, `excess_reimbursed`, `receipt_photo_paths` (JSON), `after_work_photo_path` (nullable), `notes`, `submitted_by`, `submitted_at`, `verified_by`, `verified_at`, `status` (`submitted`, `verified`, `disputed`) | Mandatory receipt & change reconciliation closing the financial loop (*Marejesho*). |

---

## 7. Notifications & Report Dispatch Tables (*Namna ya Kutuma Taarifa*)

| Table | Key Columns | Purpose & Relationships |
|---|---|---|
| `system_notifications` | `id`, `user_id`, `centre_id` (nullable), `severity` (`info`, `warning`, `critical`), `category` (`roll_call_missing`, `behavior_alert`, `mar_due`, `compliance_late`, `cash_overdue`, `billing_due`), `title`, `message`, `action_url`, `read_at`, `created_at` | Internal real-time notification inbox & alert badges for staff and HQ. |
| `report_dispatch_logs` | `id`, `client_id`, `admission_id` (nullable), `guardian_id`, `report_type` (`parent_progress_pdf`, `fee_statement`, `official_invoice`, `official_receipt`), `channel` (`pdf_download`, `print`, `email`, `whatsapp_share`, `sms_future`), `recipient_contact`, `summary_snapshot` (TEXT), `dispatched_by`, `approved_by` (nullable), `dispatched_at` | Complete audit trail proving which guardian received which report/bill, via which channel, and who sent it. |
