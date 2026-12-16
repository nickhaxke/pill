# SHMS — Implementation Tracker & QA Log

**Hati hii ni "living board"** ya kufuatilia utekelezaji wa `docs/08-DESIGN-AUDIT-AND-ERP-REMEDIATION-PLAN.md`.
Inatumika kuzuia agents wengi kugongana kwenye faili moja, kumbukumbu ya nani anafanya nini, na QA log ya bugs zilizogunduliwa kabla ya commit.

- **Tarehe ya snapshot:** 16 Desemba 2026 (imesasishwa baada ya verification ya claims za agents)
- **Baseline commit:** `d82d2fe` (Add implementation tracker and QA log)
- **Tests za mwisho:** `29/29 passed` (1248 assertions, 53.9s) — QA-001 imerekebishwa ✅
- **Blade compile:** `php artisan view:cache` — OK
- **Pint (`vendor/bin/pint --test`):** ❌ FAIL kwenye faili 2 zisizohusiana na mabadiliko ya sasa (`database/migrations/2026_12_15_200001_expand_clients_guardians_and_admissions_for_pimifo_intake.php`, `database/seeders/BusySimulationSeeder.php`) — claim "Pint formatting passes" si sahihi kwa repo nzima
- **Git:** mabadiliko yote ya agents bado ni **working tree (uncommitted)** tangu `d82d2fe`; hakuna commit/push mpya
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
| **QA-001** | High (test failing) | Client register | Key ya tafsiri `shms.probation` haikuwa kwenye `lang/*`; UI ilionyesha `shms.probation 1/90d` na test ilishindwa | `ShmsPhaseTwoClientIntakeTest:158`; `clients/index.blade.php:199,287` | Key imeongezwa; **tests 29/29 zimepita** | **Fixed** (16 Dec) |
| **QA-002** | Medium | Client register (mobile) | Badge ya mobile inaonyesha **`Days ` tupu** kwa client asiye kwenye probation/active (mf. prospect) kwa sababu `$stayDays` ni `null` | `clients/index.blade.php:287`; bado ipo baada ya verification | Fanya badge conditionally: `$inProbation` → probation badge; `$isActiveStay` → `Day X`; vinginevyo status label (Prospect/Discharged) au ficha | Open |
| **QA-003** | Medium | New components | **Stray `>`** baada ya `@endif` nje ya tag — inaonyesha herufi `>` kwenye UI | Bado ipo: `components/drawer:51`, `confirm-dialog:80`, `safety-banner:40`, `toast:42,52`, `page-header:28`, `empty-state:26`; `partials/error-shell:52,57`; `layouts/error:44,49`; `clients/index:58,124,206,217,230,241,282,296,311`; `roll-call:42,92` | Ondoa `>` ya ziada; ongeza check ya `@endif>` kwenye QA checklist | Open |
| **QA-004** | High | Drawer component | **Backdrop iko `hidden` kila wakati** (`class="... hidden {{ $open ? '' : 'hidden' }}"`) na ni sibling wa panel; `openShmsDrawer(id)` inaondoa `hidden` kwenye panel pekee hivyo backdrop haionekani | Bado ipo: `components/drawer.blade.php:25-29` | Backdrop iwe ndani ya container `[data-shms-drawer]` au `openShmsDrawer` itoggle backdrop pamoja na panel; hakikisha `aria-label` na click-to-close inafanya kazi | Open |
| **QA-005** | High | Drawer/Confirm components | Close icon ilionyesha `A-` badala ya `×`; loading text ilikuwa mojibake `Loading�?�` | `components/drawer.blade.php:48`, `confirm-dialog.blade.php:39,63` | Imebadilishwa kuwa `x` na `Loading.` — inafanya kazi (unaweza kuboresha kuwa SVG ×) | **Fixed** (16 Dec) |
| **QA-006** | High | Error pages | (a) `partials/error-shell.blade.php:30` (na `layouts/error.blade.php:22`) ina link ya "Back to Dashboard" **fixed katikati ya screen** (`top-1/2 left-1/2 z-50 hidden sm:block`) inayoonekana juu ya content kwenye desktop; (b) `envHint` inaonyesha **"Demo Mode"** kwenye kila error page kila mazingira; (c) kuna **nakala mbili** za error layout (`layouts/error.blade.php` na `partials/error-shell.blade.php`) — moja haitumiki | Bado ipo: `partials/error-shell.blade.php:30,55-56`; `layouts/error.blade.php:22`; `errors/*.blade.php:7` | Ondoa link ya floating fixed; `envHint` ionyeshwe tu kama `app()->environment('local')`; futa moja ya layouts | Open |
| **QA-007** | High | Confirm dialog JS | `closeShmsConfirm()` na `openShmsConfirm()` hazipo kwenye `layouts/app.blade.php`; zipo **inline kwenye `operations/roll-call.blade.php` pekee** — confirm dialog itafanya kazi Roll Call lakini **haifanyi kazi kwenye page nyingine yoyote** inayotumia `<x-confirm-dialog>` | `components/confirm-dialog.blade.php:36,54`; `roll-call.blade.php:273`; `layouts/app.blade.php` haina functions | Hamishia JS functions kwenye layout (global) + focus trap + focus return | Open (partially mitigated) |
| **QA-008** | Medium | Drawer component | **Hakuna slot/`$footer` ya sticky footer**; `drawer` ina header + body pekee; ombi la doc 08 (sticky footer) halijatekelezwa kwenye component | `components/drawer.blade.php:31-57` | Ongeza prop/slot `footer` (`@if(isset($footer)) <div class="shrink-0 border-t ...">{{ $footer }}</div> @endif`) | Open |
| **QA-009** | Medium | Client register | Icon ya row action ni **`<span viewBox=...>` badala ya `<svg>`** — icon haionekani | Bado ipo: `clients/index.blade.php:246` | Badilisha `span` → `svg` | Open |
| **QA-010** | Medium | Login | Demo accounts/Quick Role Switcher zinaonyeshwa kila panapokuwa na demo users; gating ya production haikuwa imethibitishwa | `LoginController.php:17` sasa ina `app()->environment('local')`; `auth/login.blade.php:27,84` badge | Gating ni sahihi; badge "Demo Mode" inaonekana local pekee | **Fixed / Verified** (16 Dec) |
| **QA-011** | Low | Error pages | `errors/403-500` zina `@props(['exception'])` ndani ya plain view (sio Blade component) — `$exception` ya Laravel inaweza kufunikwa na `null` | `errors/403.blade.php:1` n.k. | Ondoa `@props` | Open |
| **QA-012** | Low | Roll Call | Emoji glyphs kwenye status buttons (`&#128308;` red circle, `&#128722;` shopping bags, `&#9888;` warning) na `.rc-status-btn` `text-[10px]` | `operations/roll-call.blade.php:12-16` | Tumia SVG icons 16px; buttons ≥32px kwenye mobile | Open |
| **QA-013** | High (localization) | Client register / SW | Tafsiri ya Kiswahili ya `probation` ni **`'Amani'`** (maana yake "peace") — si sahihi kwa "Probation" | `lang/sw/shms.php:134` | Badilisha kuwa `'Kipindi cha Majaribio'` au `'Muda wa Majaribio'`; review maneno mengine mapya kwenye SW | Open |

---

## 3.1 Verification ya Claims za Agent (16 Desemba 2026)

| Claim | Uhalisia (verified) | Hukumu |
|---|---|---|
| Error pages custom 403/404/419/500/503, bilingual, focus-traced | Files zipo, `view:cache` inapita; lakini **QA-006 (floating link + Demo Mode hint + duplicate layout)** na **QA-011** bado zipo; **haijapimwa live** | 🟡 Partially done |
| Demo-mode beacon on login; demo accounts gated to `APP_ENV=local` | `LoginController.php:17` ina `app()->environment('local')` ✅; badge ipo; `envHint` ya error pages bado inaonyesha "Demo Mode" kila mahali (QA-006) | 🟢 Login OK / 🔴 error hint bug |
| Mobile safe-area (`pb-24` + `env(safe-area-inset-bottom)`) | `layouts/app.blade.php` na `app.css` zina `pb-24` + `shms-safe-bottom`; **bottom nav glyphs (`▣ ☺ ✓ ☰`) bado hazijabadilishwa SVG** (doc 3.22 #3) | 🟡 Partial |
| Bilingual translation keys added | Key zimeongezwa ✅; lakini **SW `probation` = `'Amani'`** (si sahihi) — QA-013 | 🟡 With bug |
| Design system components 9 + tokens | Components zipo + tokens kwenye `app.css` ✅; lakini **QA-003 stray `>`, QA-004 backdrop hidden, QA-007 confirm JS local-only, QA-008 no footer slot** | 🟡 Partially done |
| Clinical safety: `<x-safety-banner>` + allergy warning doctor | Zimeunganishwa kwenye `clients/show` na `clinical/doctor` ✅; query: banner ipo ndani ya header row bado (haiko sticky) | 🟢 Done (needs live check) |
| Roll Call redesign (segmented, sticky save bar, search/filter, lock disable, confirm, toast) | Code ipo (`roll-call.blade.php` 411 lines changed) ✅; **haijapimwa live**; QA-012 emoji glyphs bado | 🟡 Code done, QA pending |
| Clients register semantics (avatars, balances, badges, row click, toolbar, sticky header, sort, mobile cards) | Code nyingi zipo ✅; lakini **QA-002 (`Days ` tupu), QA-009 (`span viewBox`), QA-003 stray `>`, QA-013 SW tafsiri** bado zipo | 🟡 Partially done — with blockers |
| Pint passes | `vendor/bin/pint --test` **FAIL** kwenye faili 2 zisizohusiana (migration + BusySimulationSeeder) | 🔴 Claim si sahihi (repo-wide) |
| All 29 tests pass | `php artisan test --compact` → **29/29 passed, 1248 assertions, 53.9s** ✅ | 🟢 True |
| Changes committed? | **Hapana** — bado working tree tangu `d82d2fe`; hakuna commit/push mpya | 🔴 Pending |

## 4. Test & Verification Log

| Tarehe/Saa | Amri | Matokeo | Maelezo |
|---|---|---|---|
| 16 Dec 2026 | `php artisan view:clear && php artisan view:cache` | ✅ PASS | Blade templates zote zinacompile |
| 16 Dec 2026 | `php artisan test --compact` (awali) | ❌ 28/29 passed, 1248 assertions, 66.7s | 1 failure: `ShmsPhaseTwoClientIntakeTest:158` — `shms.probation` raw key (QA-001) |
| 16 Dec 2026 | `php artisan test --compact` (baada ya fix) | ✅ **29/29 passed**, 1248 assertions, 53.9s | QA-001 imerekebishwa |
| 16 Dec 2026 | `vendor/bin/pint --test` | ❌ FAIL | Faili 2: migration ya PIMIFO intake + `BusySimulationSeeder` (haziko kwenye working diff ya sasa) |
| 16 Dec 2026 | `git status --short` | 10 modified + 4 untracked | Kazi za agents bado hazija-commit; **usifanye `git add -A`** |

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
