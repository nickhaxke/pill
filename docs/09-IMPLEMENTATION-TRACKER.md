# SHMS — Implementation Tracker & QA Log

**Hati hii ni "living board"** ya kufuatilia utekelezaji wa `docs/08-DESIGN-AUDIT-AND-ERP-REMEDIATION-PLAN.md`.
Inatumika kuzuia agents wengi kugongana kwenye faili moja, kumbukumbu ya nani anafanya nini, na QA log ya bugs zilizogunduliwa kabla ya commit.

- **Tarehe ya snapshot:** 18 Desemba 2026 (page-by-page remediation ya §3.1–§3.22, table accessibility, localization, print/layout residuals)
- **Baseline commit:** `dcd2f93` (Design audit remediation: Settings §3.18)
- **Tests za mwisho:** `29/29 passed` (1,248 assertions, 105.3s) — `php artisan test --compact`
- **Targeted tests:** `3/3 passed` (876 assertions, 90.4s) — audit/PIMIFO/ITP suite
- **Blade compile:** `php artisan view:cache` — PASS
- **Assets:** `npm run build` — PASS (CSS 110.28 kB, JS 0.00 kB)
- **Localization:** `lang/en/shms.php` = 2,012 keys, `lang/sw/shms.php` = 2,012 keys; key sets identical; 0 missing literal keys (dynamic prefixes resolved at runtime); duplicate keys only pre-existing `male`/`female` x2 kwenye faili zote mbili
- **Table semantics:** scanner ya `resources/views` — 0 tables zilizokosa `<caption>` au `th scope="col"`
- **Raw-text scanner:** 27 files zina residual matches; zote ni symbols (`&bull;`, `&rarr;`, `&times;`, `&mdash;`), currency (`TZS`), units (`mmHg`, `bpm`, `kg`, `°C`, `%`, `mg`), brand suffix (`SHMS`), unused default `welcome.blade.php`, au JS dynamic false positives; hakuna raw `shms.*` keys
- **Pint (`vendor/bin/pint --dirty --format agent`):** PASS (imerudisha `app/Models/ClientAssessment.php`); **repo-wide `pint --test` bado ina faili 2 za awali zisizohusiana** (`database/migrations/2026_12_15_200001_expand_clients_guardians_and_admissions_for_pimifo_intake.php`, `database/seeders/BusySimulationSeeder.php`) — QA-016, hazikuguswa
- **Git:** `boost.json` ni mabadiliko ya awali yasiyohusiana — hayakuaddiwa/kucommit; mabadiliko ya remediation yamegawanywa kwenye commits za logical chunks (tazama `git log`)
- **Live browser QA:** **haijafanyika** kwenye snapshot hii kwa sababu hakuna browser session/tab iliyounganishwa kwenye environment hii. Kwa mujibu wa DoD, items zote hapa chini zimewekwa `Code done - live QA pending` badala ya `Done` (QA-015).

---

## 1. Kanuni za Ushirikiano (Coordination Rules)

1. **Claim kabla ya kugusa:** kabla ya kuanza kazi, ongeza jina/workstream yako kwenye jedwali la "Active Workstreams" au tuambie; usiguse faili zilizoainishwa kwa mtu mwingine.
2. **Faili moja, mmiliki mmoja:** isipokuwa faili za shared (`lang/*`, `layouts/app.blade.php`, `css/app.css`, `components/*`).
3. **Commit ndogo:** commit kwa workstream yake pekee (`git add <files zako>`), sio `git add -A`.
4. **Definition of Done (DoD) kwa kila item:**
   - [ ] Code imekamilika na inafuata design standards za `docs/08` sehemu 2
   - [ ] Hakuna stray `@endif>`/`@endforeach>`/`</div>>` output kwenye faili
   - [ ] Strings zote zina key EN + SW kwenye `lang/*` (hakuna `shms.xxx` raw kwenye UI; JS localStorage keys zisianze na `shms.`)
   - [ ] `npm run build` kama CSS/Tailwind classes zimebadilika
   - [ ] `php artisan view:cache` inapita
   - [ ] `php artisan test --compact` inapita
   - [ ] Kupimwa live kwenye screen 1296px + 1000px (na mobile 390px kwa pages za mobile) — **bado kwa snapshot hii**
   - [ ] Item imewekwa `Done` kwenye tracker hii

---

## 2. Active Workstreams (Snapshot 18 Dec 2026)

| Workstream | Doc 08 ref | Faili zinazoguswa | Status | Mwenye kazi |
|---|---|---|---|---|
| **Shared shell, navigation & components** | 2.2, 3.20, 3.22 | `layouts/app.blade.php`, `layouts/partials/nav-links.blade.php`, `components/*`, `partials/error-shell.blade.php`, `errors/*`, `lang/*` | **Code done** — role-adaptive sidebar + mobile bottom nav (SVG icons, `aria-current="page"`), mobile menu drawer yenye focus trap/ESC/scroll lock/`aria-expanded`/`aria-hidden`/focus return, notification dropdown yenye unread badge + link `dashboard#alerts-feed`, global `/` search + `/clients/lookup` results dropdown, global drawer/confirm JS, top progress bar, submit disabling, error pages 403/404/419/500/503 zenye layout moja (`partials/error-shell`), `layouts/error.blade.php` imefutwa. **Residual:** breadcrumb slot ipo lakini inatumika roll-call pekee; hakuna dedicated notifications actions page; dark mode (P3) haijafanywa | Code done - live QA pending |
| **Login & auth hardening** | 3.1 | `auth/login.blade.php`, `Auth/LoginController.php`, `config/shms.php`, lang | **Code done** — demo users gated local-only + `config('shms.demo_login_enabled')`, rate limit 5/60s, EN/SW labels, password visibility, forgot-password help, fallback alert, localized EN/SW/LOCAL ONLY | Code done - live QA pending |
| **Dashboard** | 3.2 | `dashboard/index.blade.php`, controllers/lang | **Code done** — localized role-adaptive KPI strip, approvals inbox, clinical risk/ITP worklists, compliance matrix, alerts feed with dismiss confirm, residents search + risk badges, centre focus logic, SVG/no emoji headings | Code done - live QA pending |
| **Reception / Intake / Inquiries** | 3.3 | `reception/index.blade.php`, `ReceptionController.php`, lang | **Code done (queue + inquiries + intake localization)** — latest-assessment risk badges, search/stage/date filters, pagination 25, sticky thead, semantic status maps (`new`/`consulted`/`admitted`/`closed`, billing clearance, consultation status), payment method labels, inquiries table caption + scope, intake drawer ARIA, waive/push confirms. **Residual:** intake form remains single-step drawer (not multi-step kama admissions) | Code done (partial: multi-step intake) - live QA pending |
| **Admissions Wizard** | 3.4 | `admissions/create.blade.php`, lang | **Code done** — step progress/counter, step validation + scroll/focus handling, section headers, `admission-wizard-draft` localStorage autosave/resume, final fees/caution summary, localized payment method labels, submit idempotency guard | Code done - live QA pending |
| **Client register** | 3.5 | `clients/index.blade.php`, `ClientController.php`, lang | **Code done** — SVGs, localized statuses/stages, aging-based overdue, `per_page`, filters/reset, sticky thead + sort aria, mobile cards, empty states, `/clients/lookup` endpoint | Code done - live QA pending |
| **Client 360 / profile tabs & drawers** | 3.6 | `clients/show.blade.php`, `clients/partials/*`, `ClientController.php`, `ClientAssessment.php`, lang | **Code done** — sticky patient banner, safety banner, role-filtered tabs, semantic badges, mobile/desktop tab switcher, localized assessment + ITP tabs (205 + 67 keys, canonical stored values preserved), MAR/invoice/receipt/belongings/residency sections, captions + `scope="col"` kwenye tables zote, drawers ARIA + sticky footers + validation summary, transfer/discharge confirms, localized AA/NA/ITP/90-in-90 labels | Code done - live QA pending |
| **Clinical - Doctor** | 3.7 | `clinical/doctor.blade.php`, `ClinicalController.php`, lang | **Code done** — risk badges, safety banner, allergy warning, live + server drug interaction check with acknowledge gate, sticky-footer drawers ARIA, confirm stop medication, route/dosage localized (canonical values), 3 tables caption + scope, lab/consult/rx empty CTAs | Code done - live QA pending |
| **Clinical - Nurse & MAR** | 3.8 | `clinical/nurse.blade.php`, `ClinicalController.php`, lang | **Code done** — pharmacy low-stock/expiry alerts, slot tabs, due/overdue timers, semantic MAR statuses, per-action confirms, mobile MAR cards, sticky thead, recent vitals panel with CIWA tones, localized MAR/CIWA/OPD/BP labels, ARIA vitals drawer + validation | Code done - live QA pending |
| **Clinical - Psychology / Counselling** | 3.9 | `clinical/psychologist.blade.php`, `ClinicalController.php`, lang | **Code done** — queue risk badges, risk summary cards, semantic relapse risk, confidential note slate/lock + restricted notice, empty-state CTA, ARIA sticky-footer drawer, localized labels, `therapy-draft-*` localStorage autosave/restore/discard (key haianzi na `shms.`) | Code done - live QA pending |
| **Operations - Roll Call** | 3.10 | `operations/roll-call.blade.php`, lang | **Code done** — segmented markup, hidden status input, single save button (`form="rollCallForm"`), SVG status icons, mark-all confirm, toast/unsaved logic, `roll-call-draft-*` localStorage draft; **offline sync (Phase 4) haijajengwa** | Code done - live QA pending |
| **Operations - Sessions / Incidents / Visitors / Handover** | 3.11 | `operations/sessions.blade.php`, `incidents.blade.php`, `visitors.blade.php`, `handover.blade.php`, lang | **Code done** — create/log forms kwenye ARIA drawers, semantic severity colors, attendance summary, visitor pass status/SVG/time/search/print, structured handover template/sections/history, local status maps, sticky footers | Code done - live QA pending |
| **Billing / Tariffs / Receipt / Shifts** | 3.12 | `billing/index.blade.php`, `billing/tariffs.blade.php`, `billing/receipt.blade.php`, `BillingController.php`, lang | **Code done** — aging badges/filters/search, pagination, Generate Monthly confirm/preview/idempotency (prior commit `a09bdc2`), caution semantic badge, tariff Standard/VIP labels, payment method labels, localized receipt + print header/footer/page numbers/signatures/TZS/`d M Y`. **Residual:** QR verification code kwenye receipt (P2) haijaongezwa | Code done (partial: QR) - live QA pending |
| **Requisitions / Expenses** | 3.13 | `requisitions/index.blade.php`, `MaintenanceAndExpenseController.php`, lang | **Code done** — workflow stepper kwenye drawer, confirm dialogs + receipt photo preview, mobile cards, overdue link/priority, localized payment labels, table/toolbar semantics | Code done - live QA pending |
| **Inventory** | 3.14 | `inventory/index.blade.php`, `InventoryAndKitchenController.php`, lang | **Code done** — sticky thead, pagination 25, search/low-stock/expiry filtering, expiry/low-stock alerts, check confirm, localized movement types + labels + placeholders, drawers ARIA, table caption/scope, mojibake arrows fixed (`&#8593;`/`&#8595;`) | Code done - live QA pending |
| **Kitchen / Meals** | 3.15 | `kitchen/meals.blade.php`, `InventoryAndKitchenController.php`, lang | **Code done** — today summary, low-stock/restock alerts, 7-day history, meal time tabs, toast/draft (`meal-draft-*`), localized labels | Code done - live QA pending |
| **Maintenance** | 3.16 | `maintenance/index.blade.php`, `MaintenanceAndExpenseController.php`, lang | **Code done** — Add Asset drawer, photo preview, resolve confirm + note/after photo, search/filter, localized requisitions/retirement labels. **Residual:** assets pagination (P2) haijaongezwa | Code done (partial: assets pagination) - live QA pending |
| **Reports Hub & Report Views** | 3.17 | `reports/hub.blade.php`, `reports/show.blade.php`, `reports/parent-report.blade.php`, `reports/client-document.blade.php`, `ReportHubController.php`, lang | **Code done** — catalogue search/filter/recent (`report-recent-codes`), category metadata, badges/actions, CSV loading/empty confirm, report show filters/print CSS/header/footer/signatures/TZS/`d M Y`; parent report preview modal, DRAFT watermark + status badge, dispatch audit log, guardian checks; client statement/intake/clearance cert localized + print header/footer/signatures. **Residual:** `reports/show` haina row pagination kwa report kubwa | Code done (partial: report pagination) - live QA pending |
| **Settings** | 3.18 | `settings/index.blade.php`, `SettingsController.php`, lang | **Code done (prior commit `dcd2f93` + snapshot)** — lookups drawer, toggle-with-confirm, search, centre/beds matrix + occupancy, readable policy labels, last updated/audit link, placeholder localization. **Residual:** lookups pagination haijaongezwa | Code done (partial: lookups pagination) - live QA pending |
| **Admin - Staff & Audit Logs** | 3.19 | `admin/users.blade.php`, `admin/audit-logs.blade.php`, `GovernanceController.php`, `routes/web.php`, lang | **Code done** — Add/Edit Staff drawers ARIA, password show/hide + confirm, role description, centre dependency, single Save, localized language options; audit logs date/user/action filters, search, pagination, CSV export (`admin.audit.export`), old/new diff drawer, a11y table. **Residual:** password generator kwenye Add Staff drawer haijaongezwa | Code done (partial: password generator) - live QA pending |
| **Error pages / system states** | 3.20 | `partials/error-shell.blade.php`, `errors/403.blade.php`, `404`, `419`, `500`, `503` | **Code done** — single shell, localized EN/SW copy, Dashboard/Back actions, 403 scope explanation, 419 session-expired guidance + back-to-form note, debug-safe 500 reference; top progress bar. **Residual:** skeleton loading states (Phase 3) hazijafanywa | Code done (partial: skeletons) - live QA pending |
| **Print & Documents** | 3.21 | `billing/receipt.blade.php`, `reports/client-document.blade.php`, `reports/parent-report.blade.php`, `reports/show.blade.php`, lang | **Code done** — zote 4 zina `@media print`, `@page` margin boxes yenye `counter(page)/counter(pages)`, `.print-only`/`.no-print`, print headers (centre/reference/date), signatures/footer, TZS formatting, `d M Y` dates; parent report ina DRAFT watermark/badge + preview modal + dispatch log. **Residual:** QR verification code kwenye receipt (P2); fonts ni system fonts (hakuna custom print font embedding) | Code done (partial: QR) - live QA pending |
| **Layout & Navigation residual** | 3.22 | `layouts/app.blade.php`, `layouts/partials/nav-links.blade.php`, `layouts/partials/section-tabs.blade.php` (existing), `components/page-header.blade.php` | **Code done** — sidebar labels/sub-tabs/page titles aligned, active sidebar teal + left bar + `aria-current="page"`, mobile bottom nav SVG 20px + safe-area + `pb-24` + active state/`aria-current`, mobile drawer icons/user/sign-out/centre selector/ESC/focus trap, `/` search focus + results dropdown, notification dropdown unread badge, centre selector label ("All Centres (N)") na single-centre pill. **Residual:** breadcrumb slot ipo lakini inatumika roll-call pekee, si kila page; dedicated notifications actions page haipo; dark mode P3 haijafanywa | Code done (partial: breadcrumb coverage) - live QA pending |

> **Onyo la faili za shared:** `lang/en/shms.php`, `lang/sw/shms.php`, `layouts/app.blade.php`, `components/*` zinatumika na workstreams nyingi; mabadiliko yao yamehakikiwa kwa key scanner + table scanner + tests. `boost.json` ni mabadiliko ya awali yasiyohusiana — hayakuaddiwa kwenye commit.

---

## 3. QA Findings Log

| ID | Severity | Sehemu | Tatizo | Ushahidi | Fix / Ushahidi wa kufungwa | Status |
|---|---|---|---|---|---|---|
| **QA-001** | High (test failing) | Client register | Key ya tafsiri `shms.probation` haikuwa kwenye `lang/*`; UI ilionyesha `shms.probation 1/90d` | `ShmsPhaseTwoClientIntakeTest:158` | Key imeongezwa; tests zinapita | **Fixed** |
| **QA-002** | Medium | Client register (mobile) | Badge ya mobile ilionyesha `Days ` tupu kwa client asiye kwenye active stay | `clients/index.blade.php` | View imeandikwa upya: non-active rows zinaonyesha `statusLabel`; active zinaonyesha probation/day badge | **Fixed** |
| **QA-003** | Medium | New components / views | Stray `>` baada ya `@endif`/`@endforeach` nje ya tag | Components/roll-call/clients index | Shared components, clients index/show, roll-call, error shell zimesafishwa; `view:cache` + tests zinapita | **Fixed** |
| **QA-004** | High | Drawer component | Backdrop ilikuwa `hidden` kila wakati; sibling wa panel | `components/drawer.blade.php` | Component rewrite: wrapper `[data-shms-drawer]` yenye backdrop ndani; global JS ina-toggle wrapper + focus trap | **Fixed** |
| **QA-005** | High | Drawer/Confirm components | Close icon mojibake / `A-`; loading text mojibake | `drawer`, `confirm-dialog` | SVG close icons + `aria-label`; toast/confirm strings safi | **Fixed** |
| **QA-006** | High | Error pages | Floating dashboard link; "Demo Mode" hint kila mazingira; duplicate layout | `partials/error-shell.blade.php`, `layouts/error.blade.php` | Layout moja (`partials/error-shell.blade.php`); `layouts/error.blade.php` imefutwa; hint ni local-only | **Fixed** |
| **QA-007** | High | Confirm dialog JS | `openShmsConfirm`/`closeShmsConfirm` zilikuwa roll-call pekee | `layouts/app.blade.php` | Global drawer/confirm JS + `shmsConfirmAction` + capturing `data-confirm` submit handler imehamishiwa layout | **Fixed** |
| **QA-008** | Medium | Drawer component | Hakuna footer slot ya sticky footer | `components/drawer.blade.php` | `footer` slot imeongezwa; views zinatumia sticky footer pattern | **Fixed** |
| **QA-009** | Medium | Client register | Icon ya row action ilikuwa `<span viewBox>` badala ya `<svg>` | `clients/index.blade.php` | Imebadilishwa kuwa `<svg>`; view imeandikwa upya | **Fixed** |
| **QA-010** | Medium | Login | Demo accounts zilionyeshwa bila gating ya production | `LoginController.php`, `config/shms.php` | Gating `app()->environment('local')` + `config('shms.demo_login_enabled')`; rate limiting 5/60s | **Fixed** |
| **QA-011** | Low | Error pages | `@props(['exception'])` ndani ya plain views | `errors/403-503.blade.php` | `@props` imeondolewa | **Fixed** |
| **QA-012** | Low | Roll Call | Emoji glyphs (`&#128308;` n.k.) kwenye status buttons | `operations/roll-call.blade.php` | SVG icons zimewekwa; segmented markup + hidden input verified; live QA bado | **Fixed (code)** |
| **QA-013** | High (localization) | Client register / SW | SW `probation` ilikuwa `'Amani'` | `lang/sw/shms.php` | Tafsiri sahihi + `overdue`, `balance_due`, `sort`, `demo_mode`; key scanner EN/SW 0 missing | **Fixed** |
| **QA-014** | Medium | Psychology / JS HTML scan | `localStorage` key `shms.therapy.draft.*` ilifanya test ya translation-key scan kushindwa | `ShmsAllPagesAuditTest` | Key imebadilishwa kuwa `therapy-draft-*`; tests zinapita | **Fixed** |
| **QA-015** | High (process) | Verification | Hakuna live browser/visual verification kwa pages zilizorekebishwa (desktop 1296/1000 + mobile 390) | Snapshot 18 Dec | Environment haina browser session/tab iliyounganishwa; kwa mujibu wa DoD items zote ni `Code done - live QA pending`, hazijawekwa `Done` | **Open** |
| **QA-016** | Medium (pre-existing) | Repo-wide Pint | Faili 2 za awali hazipiti Pint | migration ya PIMIFO intake + `BusySimulationSeeder` | Haziko kwenye mabadiliko ya remediation; `--dirty` inapita; hazikuguswa | **Open (pre-existing)** |
| **QA-017** | Medium | Remaining scope | Phase 4 modules hazijajengwa; Phase 3 residuals (skeleton, notifications actions, glossary/help, PWA/offline sync) na minor page residuals bado zipo | Sehemu ya 5 hapa chini | Hazijadaiwa kuwa `Done`; zimeorodheshwa kwa uwazi | **Open (tracked)** |

---

## 4. Test & Verification Log

| Tarehe/Saa | Amri | Matokeo | Maelezo |
|---|---|---|---|
| 16 Dec 2026 | `php artisan view:cache` | PASS | Blade templates zote zinacompile |
| 16 Dec 2026 | `php artisan test --compact` (awali) | 28/29 passed, 1248 assertions, 66.7s | 1 failure: `ShmsPhaseTwoClientIntakeTest:158` — `shms.probation` raw key (QA-001) |
| 16 Dec 2026 | `php artisan test --compact` (baada ya fix) | 29/29 passed, 1248 assertions, 53.9s | QA-001 imerekebishwa |
| 17 Dec 2026 | Key scanner (EN/SW vs `resources/views`) | 0 missing EN, 0 missing SW, 0 duplicate keys | Updated after every page batch |
| 17 Dec 2026 | `php artisan view:cache` | PASS | Baada ya psychologist/nurse/doctor/reception/audit/parent report batch |
| 17 Dec 2026 | `npm run build` | PASS (821ms) | CSS 105.35 kB, JS 0.00 kB |
| 17 Dec 2026 | `vendor/bin/pint --dirty --format agent` | PASS | Fixed 4 files: `LoginController`, `ClinicalController`, `GovernanceController`, `routes/web.php` |
| 17 Dec 2026 | `php artisan test --compact` | 28/29 passed, 625 assertions, 72.3s | 1 failure: `ShmsAllPagesAuditTest` — raw `shms.therapy` kwenye psychologist HTML (QA-014) |
| 17 Dec 2026 | `php artisan test --compact --filter=ShmsAllPagesAuditTest` | 2/2 passed, 850 assertions, 36.4s | Baada ya kubadilisha localStorage key (QA-014) |
| 17 Dec 2026 | `php artisan test --compact` (final 17 Dec) | 29/29 passed, 1246 assertions, 53.4s | Suite nzima ilipita |
| 18 Dec 2026 | Assessment/ITP rewrite + lang key validation | 205 assessment keys + 67 ITP keys, EN/SW complete; duplicates only pre-existing `male`/`female` | Canonical stored values preserved; localized labels via EN/SW maps |
| 18 Dec 2026 | `php artisan view:cache` | PASS | Baada ya assessment/ITP/inventory/reception/doctor/nurse/clients-show/shared-layout edits |
| 18 Dec 2026 | Key scanner (EN/SW) | EN=2012, SW=2012; key diff = 0; 0 missing literal keys | Dynamic prefixes (`status_`, `domain_`, `outcome_`, `approval_`, `mnt_*`, `shift_`, `report_title_`, `severity_`, `req_*`) zina resolve; duplicates only pre-existing `male`/`female` x2 kwenye faili zote mbili |
| 18 Dec 2026 | Table semantics scanner (`resources/views`) | 0 tables missing caption; 0 `th` missing `scope="col"` | Views zote (isipokuwa unused `welcome.blade.php`) zimepimwa |
| 18 Dec 2026 | Raw-text scanner | 27 files residual | Symbols/currency/units/brand suffix/unused default/JS false positives pekee; no raw `shms.*` |
| 18 Dec 2026 | `npm run build` | PASS (1.09s) | CSS 110.28 kB (gzip 19.58 kB), JS 0.00 kB |
| 18 Dec 2026 | `vendor/bin/pint --dirty --format agent` | PASS | Fixed `app/Models/ClientAssessment.php`; repo-wide pre-existing 2 files bado (QA-016) |
| 18 Dec 2026 | Targeted tests (`test_every_route_and_tab...mobile_drawer`, `ShmsPhaseThreePimifoChartTest`, `ShmsAllPagesAuditTest`) | 3/3 passed, 876 assertions, 90.4s | Audit/PIMIFO/ITP regression |
| 18 Dec 2026 | `php artisan test --compact` (final) | **29/29 passed**, 1,248 assertions, 105.3s | Suite nzima imepita baada ya mabadiliko yote ya code |
| 18 Dec 2026 | `git diff --check` | PASS | Trailing blank lines za EOF kwenye components 4 + inventory zimesafishwa |
| 18 Dec 2026 | Git working tree | Committed in logical chunks | `boost.json` imebaki modified, haijaaddiwa/kucommit |

### Vitu bado havijapimwa live (browser) — QA-015
- Shared shell: mobile bottom nav/drawer, notification dropdown, `/` search + lookup dropdown, global confirm/drawer ESC/focus trap, top progress bar, submit disabling, `aria-current` states.
- Login: local demo tabs, production gating, show/hide password, rate-limit message.
- Client 360: sticky banner, tab switcher mobile/desktop, assessment/ITP tabs, details drawers (sticky footer + validation + confirm), vitals/MAR/billing/belongings sections.
- Client register: sort/aria, `per_page`, aging badges, mobile cards, lookup route.
- Clinical Doctor/Nurse/Psychology: interaction check UX, MAR confirm dialogs, pharmacy alerts, due/overdue timers, risk summary, draft autosave/restore.
- Reception: risk badges, filters/date range, pagination, waive/push confirms, inquiries table, intake drawer.
- Admissions wizard: step validation, draft resume, final summary, mobile step counter.
- Operations: roll-call segmented control/mark-all/locked state, sessions/incidents/visitors/handover drawers + confirm dialogs, visitors print view.
- Billing/Tariffs/Receipt/Requisitions/Inventory/Kitchen/Maintenance: aging/confirm/print layouts, mobile cards, drawers, alerts, drafts.
- Reports: hub search/filter/recent, parent report preview modal + DRAFT watermark + dispatch, client document/statement print.
- Admin: Staff Add/Edit drawers + centre dependency; Audit logs filters/export/diff drawer.
- Settings: lookups drawer/search/toggle-confirm, beds matrix/occupancy, policies readable labels.
- Error pages: 403/404/419/500/503 kwa locale zote.

---

## 5. Progress Overview (kulingana na docs/08)

| Phase | Items kuu | Status |
|---|---|---|
| **Phase 0 - Trust & Safety** | Error pages custom; login production gating; clinical safety alerts; confirm dialogs; mobile safe-area; global confirm/drawer | **Code done** — error pages, login, safety banner, global confirm/drawer, SVG icons, mobile shell; **live QA pending** |
| **Phase 1 - Navigation, Tables, Workflows** | Design tokens + components; IA cleanup; tables standard; Roll Call; Clients register; Inventory; Billing; Reports; Settings | **Code done** — components/tokens, sidebar/bottom nav/aria-current, table captions + scope, clients register, roll call, inventory, billing, repairs/settings; **live QA pending** |
| **Phase 2 - Clinical & Finance Depth** | Doctor cockpit; Nurse station; Psychology; Reception; Admissions; Billing aging; Expenses stepper; Settings drawers; Staff matrix; Audit log | **Code done** — Doctor/Nurse/Psychology/Reception/Admissions/Billing/Requisitions/Settings/Admin users/Audit logs zimefanyiwa kazi; **live QA pending** |
| **Phase 3 - ERP Scale** | Omni-search; approvals inbox; reports filters/preview; offline draft; skeleton; training/glossary; notifications actions; PWA/offline sync | **Partial** — `/clients/lookup` + global search dropdown, approvals inbox kwenye dashboard, parent report preview, audit CSV export, recent report codes, drafts (admissions `admission-wizard-draft`, psychology `therapy-draft-*`, roll-call `roll-call-draft-*`, kitchen `meal-draft-*`) zimefanyika; **hazijafanywa:** skeleton loading, notifications actions page, glossary/help, PWA manifest/service worker, broad offline sync |
| **Phase 4 - Future Modules** | Pharmacy, labs, appointments, HR/payroll, SMS/WhatsApp, offline sync, analytics | **Not started** — hakuna module mpya iliyojengwa; pharmacy alerts ni zile za stock zilizopo |

**Remaining gaps (honest list):**
- **QA-015 (High/process):** Live browser QA haijafanyika (hakuna browser session/tab kwenye environment); kila item iko `Code done - live QA pending`.
- **Phase 4:** pharmacy, labs, appointments, HR/payroll, SMS/WhatsApp, offline sync, analytics hazijajengwa.
- **Phase 3 residuals:** skeleton loading states, dedicated notifications actions page, glossary/help/training, PWA manifest/service worker, broad offline sync.
- **Minor page residuals:** Reception intake form ni single-step drawer (si multi-step); `reports/show` haina row pagination; Maintenance assets pagination haijaongezwa; Admin Add Staff password generator haijaongezwa; Settings lookups pagination haijaongezwa; Billing receipt QR verification code haijaongezwa; breadcrumb slot inatumika roll-call pekee; dark mode (P3) haijafanywa.
- **Pre-existing:** repo-wide Pint faili 2 (QA-016); duplicate lang keys `male`/`female` za awali hazikuguswa; unused `resources/views/welcome.blade.php` haikuguswa.
- **`boost.json`:** mabadiliko ya awali yasiyohusiana hayakuaddiwa/kucommit.

---

## 6. Jinsi ya ku-update tracker hii

1. Ukimaliza item: badilisha status yake kwenye **Active Workstreams** kuwa `Needs QA` kisha `Done` baada ya live verification.
2. Ukigundua bug: ongeza row kwenye **QA Findings Log** na ID inayofuata (`QA-018`, ...), severity, ushahidi, fix, na status.
3. Kila baada ya ku-commit: ongeza row kwenye **Test & Verification Log** (`php artisan test --compact`, `npm run build`, `php artisan view:cache`, pint).
4. Usiweke `Done` bila: test inapita, view:cache inapita, na live screenshot/verification imefanyika (isipokuwa imeelezwa kwa maandishi kwa nini haikuwezekana).

---

**Mwisho wa tracker.** Hati hii ni ya kufuatilia; maelezo kamili ya mapungufu na plan yapo `docs/08-DESIGN-AUDIT-AND-ERP-REMEDIATION-PLAN.md`.
