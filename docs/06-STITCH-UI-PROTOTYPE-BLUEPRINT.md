# Google Stitch UI/UX Prototype Blueprint (End-to-End Screen Map)

This blueprint defines the complete visual design language, hospital-grade layout anatomy, and all **16 prototype screens** for **Google Stitch** to generate from start to finish before Laravel implementation begins.

---

## 1. Visual Direction: Hospital Precision + Human Dignity

The interface should immediately feel like a **modern Hospital Management & EMR System (HMIS)**—clean, trustworthy, high-contrast, clinical, and structured—while keeping frontline daily buttons ultra-simple for staff moving off paper.

### Color Palette & Tokens
| Role | Token | Hex | Usage |
|---|---|---|---|
| **Clinical Canvas** | `--bg-canvas` | `#F8FAFC` | Crisp light workspace background for readability during long clinical/ops shifts |
| **Pure Card Surface** | `--surface` | `#FFFFFF` | Forms, client cards, tables, and printable PDF containers (`1px solid #E2E8F0`) |
| **Institutional Navy** | `--navy-900` | `#0B1F3A` | Primary navigation sidebar, clinical headers, modal titles |
| **Medical Teal** | `--teal-600` | `#0D9488` | Primary clinical actions, active tabs, hospital care accents |
| **Trust Emerald** | `--emerald-600` | `#059669` | Completed daily tasks, paid invoices, cleared status, present roll call |
| **Attention Amber** | `--amber-500` | `#F59E0B` | Pending approvals, partial balances, low pantry stock, awaiting retirement |
| **Critical Crimson** | `--red-600` | `#DC2626` | Missing client roll call, critical behavior alert, allergies, overdue cash (>72h) |

### Typography
- **UI & Clinical Headings:** `Plus Jakarta Sans` (clean, legible across mobile & desktop)
- **Codes, IDs, Vitals & Money:** `JetBrains Mono` (`SH-KIG-2026-014`, `REC-2026-0082`, `BP 120/80`, `TZS 450,000`)

---

## 2. Standard Layout Chrome & Hospital Patient Banner

Every authenticated screen shares consistent chrome:
1. **Top Header Bar:** System Title (`SoberCare HMIS`), **Centre Context Selector** (locked label for single-centre staff; dropdown switcher for rotating clinical staff & HQ), **Global Client Search** (`Name / Code / Phone`), **SW | EN Language Switcher**, **Alerts Bell** (with critical counter), and **User Role Pill**.
2. **Role-Adaptive Navigation:** Desktop collapsible sidebar + mobile bottom quick-bar showing *only* the modules permitted for the logged-in user's role.
3. **Sticky Hospital EMR Client Banner (on all Client Screens):**
   - Photo/Avatar · Full Name + Optional Alias Badge · Client ID (`JetBrains Mono`)
   - Centre & Bed (`Kigamboni VIP • Suite 04`) · Stay Day (`Day 42 / 180`)
   - Medical Alerts (`Allergy: Penicillin` / `Detox Day 3`) · Active Meds Count
   - Financial Status Pill (`Balance: TZS 250,000` or `Cleared`)
   - Quick Action Buttons: `+ Write Bill`, `Parent Report PDF`, `Discharge / Transfer`.

---

## 3. Complete 16-Screen Prototype Inventory (Start to Finish)

### Group A — Entry & HQ Multi-Centre Command
| # | Screen Name | Primary User(s) | Core Components & Actions |
|---|---|---|---|
| **01** | **Sign In & Bilingual Entry** | All Staff | Clean clinical split-screen login, `SW / EN` toggle, centre status indicator, confidential system notice. |
| **02** | **HQ Multi-Centre Command Dashboard** | Top Director, Manager, Asst Manager | 4-Centre KPI cards (Occupancy, Today's Collections, Arrears, Unretired Cash), **Daily Compliance Traffic-Light Grid** (AM/PM Roll Call, Sessions, Meals, MAR per centre), Critical Alerts feed, Pending Approvals queue. |

### Group B — Hospital Reception, OPD Consultation & Client Master EMR
| # | Screen Name | Primary User(s) | Core Components & Actions |
|---|---|---|---|
| **03** | **Reception, Inquiries & OPD Queue** | Head Sup, Asst Sup, Manager | New Walk-in/Inquiry drawer, Hospital Queue columns (`Awaiting Consult Fee` → `Triage/Vitals` → `With Doctor/Counselor` → `Ready to Admit`), 1-click "Bill Consultation Fee" & "Admit to Bed". |
| **04** | **Residential Admission Wizard (*Mapokezi*)** | Head Sup, Manager | Stepper form: Client Identity/Alias → Visual Centre & Bed Picker → Guardian(s) + Report Permissions → Substance & Hospital Screening Checklist → Personal Belongings Custody → Fee Plan & Sponsorship Split. |
| **05** | **Client Master File (`Faili Moja` / EMR Dossier)** | Authorized Care & Mgmt | Sticky Hospital Client Banner + 8 Sub-Tabs: `Timeline`, `Attendance & Sessions`, `Behavior`, `Vitals & MAR`, `Doctor & Labs`, `Psychology`, `Billing & Folio`, `Belongings`. |

### Group C — Frontline Daily Operations (Mobile-First)
| # | Screen Name | Primary User(s) | Core Components & Actions |
|---|---|---|---|
| **06** | **Supervisor Home (*Kazi za Leo*) & Roll Call** | Head Sup, Asst Sup | Today's Pending Task Cards + 1-tap Morning/Evening Roll Call grid (`Present`, `Sick`, `Hospital`, `Leave`, `Absent/Missing` triggering immediate red banner). |
| **07** | **Daily Sessions, 12-Step & Behavior Log** | Head Sup, Asst Sup, Psychologist | Session creator (Topic, Type, Facilitator) + 1-tap client attendance checkboxes & participation tags + `+ Log Behavior / Incident` slide-over drawer with urgency flag & photo upload. |

### Group D — Clinical & Psychosocial Suite
| # | Screen Name | Primary User(s) | Core Components & Actions |
|---|---|---|---|
| **08** | **Doctor Consultation & Prescriptions** | Doctor | Multi-centre switcher, Consultation Queue, SOAP clinical notes, Partner Hospital Lab/Referral upload, Digital Prescription Builder (`Morning/Noon/Evening/Night` slots) + automatic Billing Order trigger. |
| **09** | **Nurse Triage, Vitals & Medication Queue (MAR)** | Nurse | Time-slot tabs (`Morning`, `Noon`, `Evening`, `Night`), due medication cards with 1-tap `Given` / `Refused` / `Held` / `Missed`, plus Vitals & Detox Withdrawal Monitoring panel. |
| **10** | **Psychologist Counseling Workspace** | Psychologist | Therapy session form (Individual/Group/Family, Mood, Relapse Risk, Progress 1–5) + clearly separated dual boxes: 🔒 **Confidential Clinical Notes** vs. ✅ **Parent-Safe Progress Summary**. |

### Group E — Hospital-Grade Client Billing & Cashier Counter
| # | Screen Name | Primary User(s) | Core Components & Actions |
|---|---|---|---|
| **11** | **Client Billing Folio & Cashier Counter (*Andika Bill*)** | Manager, Asst Mgr, Head Sup*, Director | Itemized Client Folio (Consultation, Intake Kit, Monthly VIP/Standard Stay, Labs, Damages), `+ Add Charge from Tariff`, Split Billing bar (`Family` vs `Sponsor`), Record Payment (`Cash / M-Pesa / Mixx / Airtel / Bank`), Official Receipt modal, Credit Note/Discount approval modal, Discharge Financial Clearance status. |
| **12** | **Service Tariff Master & Daily Cashier Shift Close** | Manager, Top Director | Editable Tariff Price List (per centre tier) + End-of-day Cashier Shift Reconciliation (`Opening + Cash + Mobile + Bank - Counted = Variance`). |

### Group F — Kitchen, Maintenance & Petty Cash Accountability (*Marejesho*)
| # | Screen Name | Primary User(s) | Core Components & Actions |
|---|---|---|---|
| **13** | **Kitchen Daily Meals & Pantry Store (`Jiko & Stoo`)** | Cook, Head Sup | Today's Active Resident Headcount card, Meal Slot loggers (Breakfast/Lunch/Dinner/Fruits), Pantry Stock Table (`Current vs Reorder Level`), Stock In/Out buttons, and 1-tap "Request Food Purchase". |
| **14** | **Facility Maintenance & Photo Proof (`Uharibifu`)** | All Staff / Supervisors | Report Broken Item (e.g., *Main Gate Broken*), Centre, Asset tag, Urgency, mandatory Before-Photo uploader, status progression linked to Requisition. |
| **15** | **Expense Requisition, Approval & Retirement (`Marejesho`)** | Supervisors, HQ Mgmt | Visual 4-step tracker (`Requested → Endorsed → Approved → Disbursed → Retired`), itemized request lines, Upload Receipt Photo(s), Change Returned calculator, After-Repair Photo, and Red Overdue Advances banner. |

### Group G — Parent Report & Communication Dispatch
| # | Screen Name | Primary User(s) | Core Components & Actions |
|---|---|---|---|
| **16** | **1-Click Parent Report & Dispatch Center (*Kutuma Taarifa*)** | Head Sup, Manager, Top Director | Clean A4 hospital-grade Parent Progress Report preview (Admission + Attendance + Sessions + Supervisors + Behavior + Health + Psychologist Parent-Safe Summary + Optional Fee Statement) + Dispatch Controls (`Download PDF`, `Email Guardian`, `1-Click WhatsApp Summary`) + **Dispatch Audit Log** table. |

---

## 4. Generated Google Stitch Prototype Registry (Verified Live)

- **Stitch Project:** `SHMS — Sober House Operations & Clinical HMIS` (`projects/1424272185921284239`)
- **Stitch URL:** https://stitch.withgoogle.com/projects/1424272185921284239
- **Design System Asset:** `assets/4098677209702248619` (`SHMS Hospital HMIS Design System`)

| # | Screen Title in Stitch | Device | Resolution | Stitch Screen ID |
|---|---|---|---|---|
| **01** | SHMS Sign In & Bilingual Entry | `DESKTOP` | `2560x2048` | `1e853aad4c7d4f5e871ddaa88c4e6995` |
| **02** | SHMS HQ Multi-Centre Command Dashboard | `DESKTOP` | `2560x2048` | `75bccc9933064018b96b525abc2c5ff7` |
| **03** | SHMS Reception & OPD Consultation Queue | `DESKTOP` | `2560x2048` | `652d2ddaae2940f7abb06f50d0d097f7` |
| **04** | SHMS Formal Residential Admission Wizard (Mapokezi) | `DESKTOP` | `2560x2296` | `143007e5597442bf85588bcbfaa4c2a3` |
| **05** | SHMS Unified Client Master File (Faili Moja) | `DESKTOP` | `2560x2470` | `5d52e5f93bd74723bec44b449132eac7` |
| **06** | SHMS Mobile Supervisor Home & 1-Tap Roll Call | `MOBILE` | `780x1990` | `ed494d2e68c84da3b60dca374fabc3a2` |
| **07** | SHMS Daily Lessons, 12-Step Circles & Behavior Incident Log | `DESKTOP` | `2560x2268` | `71853169208843c9bea8a96022820abc` |
| **08** | SHMS Doctor Consultation, Partner Lab Results & Digital Prescription Builder | `DESKTOP` | `2560x2048` | `61f38941968d49709f9ce614f7df335d` |
| **09** | SHMS Mobile Nurse Triage, Vitals & MAR Queue | `MOBILE` | `780x1768` | `0c8c52f783e045558ac435b279155c14` |
| **10** | SHMS Psychologist & Counseling Workspace | `DESKTOP` | `2560x2048` | `92d4cabc77fa4cfdbac4ba99db34deb5` |
| **11** | SHMS Client Billing Folio & Cashier Counter | `DESKTOP` | `2560x2048` | `d02f46d1b66e42e88771db3695d6224b` |
| **12** | SHMS Service Tariff Master & Daily Cashier Shift Close | `DESKTOP` | `2560x2396` | `3f458d6884df46758cf48c69cfc76a7e` |
| **13** | SHMS Mobile Kitchen Daily Meals & Pantry Store (Jiko & Stoo) | `MOBILE` | `780x2006` | `4b97adba0f924e9391c851f8d0e2e15e` |
| **14** | SHMS Mobile Facility Maintenance & Photo Proof (Ripoti Uharibifu) | `MOBILE` | `780x2298` | `63f81de854eb483d9a7baa8b85d581e7` |
| **15** | SHMS Expense Requisition, Multi-Tier Approval & Mandatory Retirement (Maombi ya Fedha & Marejesho) | `DESKTOP` | `2560x2704` | `2980112e66ac47498dcd707d2a24a640` |
| **16** | SHMS 1-Click Parent Progress Report Preview & Dispatch Center (Ripoti ya Mzazi & Kutuma Taarifa) | `DESKTOP` | `2560x2778` | `bdc161e98ed34f7fa8f47b67a9f18965` |
