# SHMS — Implementation Tracker & QA Log

**Hati hii ni "living board"** ya kufuatilia utekelezaji wa `docs/08-DESIGN-AUDIT-AND-ERP-REMEDIATION-PLAN.md`.
Inatumika kuzuia agents wengi kugongana kwenye faili moja, kumbukumbu ya nani anafanya nini, na QA log ya bugs zilizogunduliwa kabla ya commit.

- **Tarehe ya snapshot:** 16 Desemba 2026
- **Baseline commit:** `326832b` (Expand client profile audit)
- **Tests za mwisho:** `28/29 passed` (1248 assertions, 66.7s) — **1 failing** (ona QA-001)
- **Blade compile:** `php artisan view:cache` — OK
- **Kumbuka:** faili zenye `M`/`??` kwenye `git status` ni kazi ya agents wengine (bado hazija-commit). Tracker hii haigusi faili zao.

---

## 1. Kanuni za Ushirikiano (Coordination Rules)

1. **Claim kabla ya kugusa:** kabla ya kuanza kazi, ongeza jina/workstream yako kwenye jedwali la "Active Workstreams" au tuambie; usiguse faili zilizoainishwa kwa mtu mwingine.
2. **Faili moja, mmiliki mmoja:** isipokuwa faili za shared (`lang/*`, `layouts/app.blade.php`, `css/app.css`, `components/*`). Kwa shared files, mabadiliko ya kila agent yawe madogo na yaainishwe kwenye workstream yake.
3. **Commit ndogo:** commit kwa workstream yako pekee (`git add <files zako>`), sio `git add -A` wakati agents wengine wana kazi hewani.
4. **Definition of Done (DoD) kwa kila item:**
   - [ ] Code imekamilika na inafuata design standards za `docs/08` sehemu 2
   - [ ] Hakuna `@endif>`/`@endforeach>`/`</div>>` stray output kwenye faili
   - [ ] Strings zote zina key EN + SW kwenye `lang/*` (hakuna `shms.xxx` raw kwenye UI)
   - [ ] `npm run build` kama CSS/Tailwind classes zimebadilika
   - [ ] `php artisan view:cache` inapita
   - [ ] `php artisan test --compact` inapita (au failing test imeelezwa kwenye QA log)
   - [ ] Kupimwa live kwenye screen 1296px + 1000px (na mobile 390px kwa pages za mobile)
   - [ ] Item imewekwa `Done` kwenye tracker hii na `docs/08` sehemu husika imesasishwa kama inahitajika

---

## 2. Active Workstreams (Snapshot)

| Workstream | Doc 08 ref | Faili zinazoguswa (working tree) | Status | Mwenye kazi |
|---|---|---|---|---|
| **Error pages 403/404/419/500/503** | 3.20, Phase 0 | `resources/views/errors/*`, `layouts/error.blade.php`, `partials/error-shell.blade.php`, lang | In progress — kuna QA blockers (QA-004, QA-005, QA-006) | Agent (errors) |
| **Login demo mode badge** | 3.1 | `auth/login.blade.php`, lang | In progress — bado Quick Role Access inaonyeshwa kwa local; config gating production haijathibitishwa | Agent (auth) |
| **Blade components + tokens** | 2.2, Phase 1 | `resources/views/components/*` (9), `resources/css/app.css`, lang | In progress — kuna QA blockers (QA-003, QA-007, QA-008) | Agent (design system) |
| **Client register** | 3.5 | `clients/index.blade.php`, `ClientController.php`, lang | In progress — **1 failing test** + QA blockers (QA-001, QA-002, QA-009) | Agent (clients index) |
| **Client 360 safety banner** | 3.6.1 | `clients/show.blade.php`, `components/safety-banner.blade.php`, lang | In progress — banner imeunganishwa; sticky header/footer drawers bado | Agent (client profile) |
| **Doctor allergy warning** | 3.7 | `clinical/doctor.blade.php`, lang | In progress — allergy warning kwenye prescription form imeongezwa; interaction check bado | Agent (doctor) |
| **Roll Call redesign** | 3.10 | `operations/roll-call.blade.php`, `partials/error-shell`? (hapana), lang | In progress — sticky save bar, search/filter, lock disabled, confirm mark all; **haijapimwa** | Agent (roll call) |
| **Mobile shell safe-area** | 3.22, Phase 0 | `layouts/app.blade.php`, `css/app.css` | In progress — `pb-24`, safe-area, `@stack('scripts')`, ESC close imeongezwa; glyphs za bottom nav bado (doc 3.22 #3) | Agent (layout) |

> **Onyo la faili za shared:** `lang/en/shms.php`, `lang/sw/shms.php`, `resources/css/app.css`, `resources/views/layouts/app.blade.php` zina matumizi kutoka workstreams nyingi. Kabla ya ku-commit, `git diff` ya faili hizo iwe reviewed ili mabadiliko ya agent mwingine yasichukuliwe kwa bahati mbaya.

---

## 3. QA Findings Log (bugs zilizogunduliwa kwenye kazi ya sasa)

| ID | Severity | Sehemu | Tatizo | Ushahidi | Fix inayopendekezwa | Status |
|---|---|---|---|---|---|---|
| **QA-001** | High (test failing) | Client register | Key ya tafsiri **`shms.probation` haipo** kwenye `lang/en/shms.php` na `lang/sw/shms.php`; UI inaonyesha `shms.probation 1/90d` na test inashindwa | `ShmsPhaseTwoClientIntakeTest::test_admission_with_90_day_probation_caution_money_and_4_party_contract` line 158; `clients/index.blade.php:199,287`; `lang/*` ina `days` tu | Ongeza `'probation' => 'Probation'` (EN) na `'probation' => 'Kipindi cha Majaribio'` (SW) kwenye `lang/*`, kisha `php artisan test --compact` | Open |
| **QA-002** | Medium | Client register (mobile) | Badge ya mobile inaonyesha **`Days ` tupu** kwa client asiye kwenye probation/active (mf. prospect) kwa sababu `$stayDays` ni `null`; pia kuna `hidden` balance div na `>` stray | `clients/index.blade.php:287` (`$stayDays` null), test HTML inaonyesha `Days ` kwa Nasri S. (prospect) | Fanya badge conditionally: `$inProbation` → probation badge; `$isActiveStay` → `Day X`; vinginevyo status label (Prospect/Discharged) au ficha | Open |
| **QA-003** | Medium | New components | **Stray `>`** baada ya `@endif` nje ya tag — inaonyesha herufi `>` kwenye UI | `components/confirm-dialog.blade.php:80`, `drawer:51`, `empty-state:26`, `page-header:28`, `safety-banner:40`, `toast:42,52`; `layouts/error.blade.php:44,49`; `partials/error-shell.blade.php:52,57`; `clients/index:58,124,206,217,230,241,282,296,311`; `roll-call:42,92` | Ondoa `>` ya ziada; ongeza check ya `@endif>` kwenye QA checklist | Open |
| **QA-004** | High | Drawer component | **Backdrop iko `hidden` kila wakati** (`class="... hidden {{ $open ? '' : 'hidden' }}"`) na ni sibling wa panel; `openShmsDrawer(id)` inaondoa `hidden` kwenye panel pekee hivyo backdrop haionekani | `components/drawer.blade.php:25-29`; `layouts/app.blade.php` JS `openShmsDrawer` | Backdrop iwe ndani ya container `[data-shms-drawer]` au `openShmsDrawer` itoggle backdrop pamoja na panel; hakikisha `aria-label` na click-to-close inafanya kazi | Open |
| **QA-005** | High | Drawer/Confirm components | **Close icon inaonyesha `A-`** badala ya `×` (encoding mojibake); confirm-dialog loading text ina `Loading�?�` | `components/drawer.blade.php:47`, `confirm-dialog.blade.php:46,66-67` | Badilisha na SVG × au `&times;` / `&#10005;` (UTF-8 safi); tumia `__('shms.loading')` kwa loading | Open |
| **QA-006** | High | Error pages | (a) `partials/error-shell.blade.php:32` ina link ya "Back to Dashboard" **fixed katikati ya screen** (`top-1/2 left-1/2 z-50 hidden sm:block`) inayoonekana juu ya content kwenye desktop; (b) `envHint` inaonyesha **"Demo Mode"** kwenye kila error page kila mazingira; (c) kuna **nakala mbili** za error layout (`layouts/error.blade.php` na `partials/error-shell.blade.php`) — moja haitumiki | `partials/error-shell.blade.php:32,15-24,54`; `layouts/error.blade.php` duplicate; `errors/*.blade.php:7` | Ondoa link ya floating fixed; `envHint` ionyeshwe tu kama `app()->environment('local')`; futa moja ya layouts/move kwenda `layouts/error` moja | Open |
| **QA-007** | High | Confirm dialog JS | `closeShmsConfirm()` na `openShmsConfirm()` **hazipo kwenye `layouts/app.blade.php`** (script ina `toggleShmsMobileDrawer`, `openShmsDrawer`, `closeShmsDrawer` tu); cancel/close ya confirm dialog haitafanya kazi | `components/confirm-dialog.blade.php:40,53`; `layouts/app.blade.php` scripts | Ongeza JS functions kwenye layout (au `@push('scripts')` component) + focus trap + focus return; thibitisha `openShmsConfirm` inatumika | Open |
| **QA-008** | Medium | Drawer component | **Hakuna slot/`$footer` ya sticky footer**; `drawer` ina header + body pekee; ombi la doc 08 (sticky footer) halijatekelezwa kwenye component | `components/drawer.blade.php:31-57` | Ongeza prop/slot `footer` (`@if(isset($footer)) <div class="shrink-0 border-t ...">{{ $footer }}</div> @endif`) na `@props` support | Open |
| **QA-009** | Medium | Client register | Icon ya row action ni **`<span viewBox=...>` badala ya `<svg>`** — icon haionekani; `clients/index:246` | `clients/index.blade.php:246` | Badilisha `span` → `svg` | Open |
| **QA-010** | Medium | Login | `@if($demoUsers->isNotEmpty())` inaonyesha badge "Demo Mode" na Quick Role Switcher kila panapokuwa na demo users; **hakuna gating ya `APP_ENV=production`** kwenye view/controller (bado wazi) | `auth/login.blade.php:27,84`; tafuta `demoUsers` kwenye `app/Http/Controllers` | Hakikisha `demoUsers` inarudi empty kwenye production (au gate kwa `config('app.env') === 'local'`) + test ya production mode | Open |
| **QA-011** | Low | Error pages | `errors/403-500` zina `@props(['exception'])` ndani ya plain view (sio Blade component) — `$exception` ya Laravel inaweza kufunikwa na `null`; kwa sasa haitumiki lakini ni hatari | `errors/403.blade.php:1` n.k. | Ondoa `@props`; tumia `$exception` ya view moja kwa moja kama inahitajika | Open |
| **QA-012** | Low | Roll Call | Emoji glyphs kwenye status buttons (`&#128308;` red circle, `&#128722;` shopping bags, `&#9888;` warning) na `.rc-status-btn` `text-[10px]` — tap target/readability ndogo kwenye tablet | `operations/roll-call.blade.php:12-16` | Tumia SVG icons 16px; review ukubwa wa button ≥32px kwenye mobile | Open |

---

## 4. Test & Verification Log

| Tarehe/Saa | Amri | Matokeo | Maelezo |
|---|---|---|---|
| 16 Dec 2026 | `php artisan view:clear && php artisan view:cache` | ✅ PASS | Blade templates zote zinacompile |
| 16 Dec 2026 | `php artisan test --compact` | ❌ 28/29 passed, 1248 assertions, 66.7s | 1 failure: `ShmsPhaseTwoClientIntakeTest:158` — `shms.probation` raw key (QA-001) |
| 16 Dec 2026 | `git status --short` | 10 modified + 4 untracked | Kazi za agents wengine bado hazija-commit; **usifanye `git add -A`** |

### Vitu bado havijapimwa live (browser)
- Error pages 403/404/419/500/503 — hakuna screenshot bado; ondoa QA-004/QA-005/QA-006 kwanza.
- Roll Call redesign — hakuna uthibitisho wa 86 rows, locked state, sticky save bar kwenye 1296px/1000px/390px.
- Drawers (new `<x-drawer>` + `<x-confirm-dialog>`) — hakuna uthibitisho wa open/close/ESC/focus trap/backdrop.
- Login production-mode gating (QA-010).

---

## 5. Progress Overview (kulingana na docs/08)

| Phase | Items kuu | Status |
|---|---|---|
| **Phase 0 — Trust & Safety** | Error pages custom; login production gating; clean demo data; clinical safety alerts; confirm dialogs; mobile safe-area | 🟡 In progress — error pages/components/login/doctor/safety-banner/roll-call zinaendelea; demo data cleaning, allergy/interaction kwenye doctor, confirm JS bado |
| **Phase 1 — Navigation, Tables, Workflows** | Design tokens + components; IA cleanup; tables standard; Roll Call; Clients register; Inventory; Billing; Reports; Settings | 🟡 In progress — tokens + components 9 zimeanzishwa; clients index imeanza; modules nyingine hazijaanza |
| **Phase 2 — Clinical & Finance Depth** | Doctor cockpit; Nurse station; Psychology; Billing aging; Expenses stepper; Settings drawers; Staff matrix; Audit log | ⚪ Not started |
| **Phase 3 — ERP Scale** | Omni-search; approvals inbox; reports filters/preview; offline draft; skeleton; training/glossary | ⚪ Not started |
| **Phase 4 — Future Modules** | Pharmacy, labs, appointments, HR/payroll, SMS/WhatsApp, offline sync, analytics | ⚪ Not started |

**Modules ambazo hakuna agent aliyezishika bado (snapshot hii):** Billing/Tariffs, Inventory, Kitchen, Maintenance, Requisitions, Reception, Admissions, Operations (Sessions/Incidents/Visitors/Handover), Clinical Nurse, Psychology, Reports, Settings, Admin (Staff & Audit Logs), Print/Documents.

---

## 6. Jinsi ya ku-update tracker hii

1. Ukimaliza item: badilisha status yake kwenye **Active Workstreams** → `Needs QA` kisha `Done`.
2. Ukigundua bug: ongeza row kwenye **QA Findings Log** na ID inayofuata (`QA-013`, ...), severity, ushahidi, fix, na status.
3. Kila baada ya ku-commit: ongeza row kwenye **Test & Verification Log** (`php artisan test --compact`, `npm run build`, `php artisan view:cache`).
4. Usiweke `Done` bila: test inapita, view:cache inapita, na live screenshot/verification imefanyika (isipokuwa imeelezwa kwa maandishi kwa nini haikuwezekana).

---

**Mwisho wa tracker.** Hati hii ni ya kufuatilia; maelezo kamili ya mapungufu na plan yapo `docs/08-DESIGN-AUDIT-AND-ERP-REMEDIATION-PLAN.md`.
