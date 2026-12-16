# SHMS — Design Audit & ERP Remediation Plan
### Sober House Management System (Clinical ERP / EMR)
**Tarehe:** 16 Desemba 2026
**Marejeo:** 16 Desemba 2026
**Aina ya hati:** Ripoti ya mapungufu ya muonekano/UX + Mpango kamili wa kurekebisha na sheria za kusimamia
**Hali:** Rasimu ya kufanyiwa kazi (Action Plan)

---

## 0. Dhana ya Msingi: SHMS ni ERP ya Kliniki, si Website

SHMS ni **Enterprise Resource Planning (ERP) / Electronic Medical Record (EMR) system** inayotumiwa na wafanyakazi wa kliniki na makao ya matibabu kila siku (intake, uandikishaji, matibabu, dawa, ufuatiliaji wa tabia, jikoni, stoo, fedha, ripoti, na usimamizi). Hii **si website ya matangazo wala portal ya wateja**. Kwa hivyo vigezo vya design ni tofauti kabisa:

| Kanuni ya ERP | Maana kwa SHMS |
|---|---|
| **Speed & Efficiency** | Mhudumu anapaswa kumaliza kazi kwa clicks chache, sekunde chache. Fomu ndefu zisizohitajika ni kosa la design. |
| **Clinical Safety** | Taarifa za mgonjwa (risk, allergy, dawa, dozi, mabadiliko) zionekane kwa uwazi; makosa ya kuingiza data yazuilike. |
| **Information Density with Clarity** | ERP inaonyesha taarifa nyingi kwa wakati mmoja, lakini kwa mpangilio: kichwa → hali → kitendo → maelezo. |
| **Role-Based Workspace** | Kila role inaona kile inachohitaji tu, kwa mpangilio wake wa kazi (workflow), si menu moja kwa wote. |
| **Consistency** | Kitufe kimoja kinaonekana na kutenda sawa kila page; jedwali lina muundo mmoja; rangi zina maana moja. |
| **Auditability & Trust** | Kila kitendo muhimu kinaonekana/kinaonyesha nani, lini, na kimekamilika; error pages ni za system, si za Laravel. |
| **Low-bandwidth / Field use** | Tablet na simu kwenye kituo; inafanya kazi bila internet ya kasi; fit kwenye screen 768px–1366px. |
| **Localization** | Kiswahili na Kiingereza kamili, sawa kwenye page zote, tarehe za Kiswahili, TZS format moja. |
| **Scalability** | Muundo wa components, jedwali lenye pagination/sorting/filters, ripoti zinazoweza kukua, nafasi ya modules za baadaye (HR, payroll, pharmacy, labs, SMS/WhatsApp, offline). |

**Tathmini ya jumla kwa sasa:** 7.5/10 kwa muonekano wa jumla, 6/10 kwa ukomavu wa design/ERP.

---

## 1. Muhtasari wa Mapungufu Makuu (Executive Summary)

### 1.1 Mapungufu ya P0 (hatari kwa imani, usalama, na matumizi)
1. **Error pages hazina design kabisa** — 403/404/419/500 zinaonyesha ukurasa mweupe wa Laravel (`403 | You are not authorized for this centre.`) bila layout, sidebar, logo, Kiswahili, wala njia ya kurudi.
2. **Login inaonyesha demo accounts na one-click sign-in** — `director@shms.local`, `password`, majina yote ya staff. Ni prototype UI kwenye production; hatari ya usalama na inavunja imani.
3. **Data ya majaribio/sample iko kwenye data halisi** — alerts ("sample - sdasda", "SHMS Full Operations Initialized"), majina ("mbutuli investment", "nun"), invoices zenye mistari 6 inayofanana, na majina yenye role kwenye mabano ("Amina M. (Manager)").
4. **Mobile/tablet haijakamilika** — bottom nav isiyo na safe-area, glyphs badala ya icons, tables zisizofaa kwenye 768–1023px, content inaingiliwa na fixed bar.
5. **Accessibility ndogo** — maandishi 10–11px, `text-slate-400` kwenye white hayapiti WCAG AA, focus rings hazipo kwa buttons nyingi, tap targets ndogo, rangi peke yake inabeba maana.

### 1.2 Mapungufu ya P1 (uzalishaji wa kazi / workflow)
6. **IA na navigation haikubaliani** — majina ya sidebar (*House Ops*, *Stock & Ops*, *Finance*) hayalingani na page titles (*Intake*, *Inventory*, *Expenses*, *Maintenance*); sub-tabs zinaonekana kwenye modules chache; active state dhaifu.
7. **Roll Call ni page kubwa mno na ni ngumu kutumia** — rows 86 × buttons 5 = controls 430 kwenye page moja; hakuna sticky save bar; locked state haionyeshi kuwa buttons zimezimwa; note input kila row.
8. **Clients: data visualisation haitoi maana** — avatar kubwa navy kila row; balance zote amber bila kuzitofautisha (0, credit, overdue); "Day 155" green kwa wote; "Open" button inarudiwa kila row; rows 3 za filters kabla ya jedwali; hakuna sort/sticky header.
9. **Inventory: button hierarchy mbaya na redundancy** — kila row ina `+ In` (green), `- Issue` (navy), `Audit` (white); "Issue" inaonekana kama primary action; item name ina Kiingereza + Kiswahili + code + centre; "All Stores" inarudia vitu vya centre moja mara nne; hakuna sticky header.
10. **Billing: ufuatiliaji dhaifu wa madeni** — Client Balances rows zinafanana kabisa (7,200,000 zote), hakuna aging/overdue, filter tabs ni kubwa kupita kiasi, orodha ina nested scroll, invoice line items zinarudiwa.
11. **Reports: uzito wa visual haulingani** — dark KPI peke yake, RPT-01 block ni kubwa kuliko page header, mixed SW/EN ("Kitchen, Stock & Marejesho"), categories zina ukubwa tofauti, CSV vs View haijaelezwa.
12. **Settings na Staff & Roles ni DB admin screens** — form ya lookup ("English Label* / Kiswahili Label / Order") haionekani kama module ya mtumiaji; Staff table ina Save/Edit kila row na checkboxes nyingi ndogo.
13. **Clinical workspaces** — Doctor/Psychologist queues zilikuwa zinakatisha rows bila cue (imefanyiwa fade sasa); Psychology empty state inaacha nafasi nyeupe kubwa; Nurse MAR page ndefu 2907px bila sticky headers; hakuna allergy/alert banner ya muhimu kwenye kichwa cha mgonjwa.
14. **Reception** — toolbar ina pills za rangi tano zinazoshindana; "Assign Bed" green kwenye kila row inashindana na "Mark Paid / Waive"; action row inagawanyika mistari.
15. **Client 360** — button "Billing" juu ya tab "Billing" (utata); tabs 10 zinahitaji horizontal scroll bila cue; "—" nyingi kwenye Profile Snapshot; header actions 4 zimejaa.
16. **Forms na drawers hazina standard** — baadhi ya forms bado ziko inline (Add Asset kwenye Maintenance, Settings lookups); drawers hazina sticky footer; width `max-w-md` haitoshelezi forms za column 2; hakuna focus trap/ESC policy rasmi.

### 1.3 Mapungufu ya P2 (design system & scalability)
17. **Hakuna component library / design tokens** — kila blade inaandika classes upya; button/table/card/badge/spacing/radius/shadow tofauti kwenye page tofauti.
18. **Typographia na ALL CAPS kupita kiasi** — kila card header ni uppercase 11–12px; hierarchy ni nyembamba (h1 18px, h2 14px); monospace imetumika kwenye kila kitu.
19. **Rangi hazina mfumo wa semantic** — teal = primary/active/link/tab/status; amber = warning/pending/low stock/balance; emerald vs teal; Roll Call statuses zinakaribiana.
20. **Table pattern haijasawazishwa** — row heights 50–75px, headers tofauti, hakuna sorting/filters/sticky/pagination/empty state/loading state; tables hazina `scope`, `aria-sort`.
21. **Empty/loading/error/toast states** — empty states ni `text-xs text-slate-400` tu; hakuna skeleton; flash banner inapotea kwenye navigation; hakuna undo kwa dismiss ya alert; hakuna confirm dialogs za hatari (discharge, retire, adjust, transfer stock).
22. **Lugha na formats** — mixed SW/EN, tarehe tatu tofauti (`16 Dec 2026`, `2026-12-16`, `12/16/2026`), "1 tabs"/"13 items" na namba nyingine bila format standard, TZS imesawazishwa lakini columns zingine zinaonyesha namba pekee.
23. **Branding hafifu** — logo ni `+` teal kwenye square; hakuna jina kamili "SHMS — Sober House Management System" kwenye login/sidebar; favicon/brand elements hazipo.
24. **Idempotency/duplicate actions** — hakuna loading state kwenye submit (risk ya double-click kwenye uandikishaji/roll-call/malipo); hakuna optimistic UI; hakuna offline draft kwa Roll Call/yatima.

---

## 2. Design System & ERP Standards (Sheria za Msingi)

Kabla ya kurekebisha page moja moja, system inahitaji **design contract** moja. Kila page mpya au iliyorekebishwa lazima ifuate:

### 2.1 Design Tokens
| Token | Thamani | Matumizi |
|---|---|---|
| Font | Plus Jakarta Sans (UI), JetBrains Mono (codes/amounts only) | Monospace **si** kwa majina ya watu au vitu |
| Type scale | 11 (micro), 12 (body-sm), 13 (body), 14 (subheading), 16 (card title), 20 (page title mobile), 24 (page title desktop) | Hakuna 10px kwenye maandishi ya kawaida; 11px kwa labels za table pekee |
| Spacing | 4px base: 1,1.5,2,3,4,5,6,8 | Page padding `p-5` desktop, `p-3.5` mobile |
| Radius | `rounded-md` (6px) buttons/inputs; `rounded-xl` (12px) cards; `rounded-full` pills only | |
| Elevation | 2 levels: `shadow-xs` cards, `shadow-xl` drawers/modals | Hakuna `shadow-2xs`/`shadow-xs` mchanganyiko |
| Colors (semantic) | **Navy 900/800** = structure/headings; **Teal 600** = primary action only; **Emerald 600** = success/completed; **Amber 600** = warning/pending; **Red 600** = danger/overdue/critical; **Slate** = neutrals, **Slate 500** min text on white | Teal isitumike kama status badge au link kila mahali |
| Button hierarchy | `Primary` (teal solid) 1 per screen; `Secondary` (white border); `Ghost` (text); `Danger` (red); `Icon` (36×36) | Hakuna navy button ya "Issue" kama ni secondary |
| Focus ring | `focus-visible:ring-2 ring-[#0D9488] ring-offset-2` kila interactive element | Inaonekana kwa keyboard navigation |
| Touch target | Angalau 36×36px desktop, 44×44px mobile | Kwa tablets kwenye kituo |

### 2.2 Component Standards (Blade Components)
Kila kitu lazima kiwe component moja yenye $variants:
- `<x-page-header title subtitle actions>` — header ya kila page.
- `<x-stat-card label value delta icon tone>` — KPI cards.
- `<x-badge tone="success|warning|danger|info|neutral" size>` — badges zote; hakuna `inline-flex px-... rounded ...` iliyoandikwa upya.
- `<x-button variant size icon loading>` — buttons zote; loading state ina disable mara ya kwanza ya submit.
- `<x-table :columns :rows>` — header sticky, sort, pagination, empty state, loading skeleton, mobile card mode.
- `<x-drawer id title width footer>` — sticky header/footer, focus trap, ESC close, scroll lock, width `sm|md|lg` (default lg kwa forms 2-col).
- `<x-empty-state icon title description action>` — badala ya `text-slate-400`.
- `<x-tabs>` — horizontal scroll fade + arrow + active state wazi.
- `<x-form-field label error hint required>` — error chini ya field, aria-describedby, validation summary juu.
- `<x-confirm-dialog>` — kwa vitendo vya hatari.
- `<x-toast>` — feedback ya kitendo (success/error) inayodumu kwa sekunde 4–6.

### 2.3 Table Standard (kwa ERP)
- Row height 44–48px desktop; 56px mobile.
- Header: `text-[11px] font-semibold uppercase tracking-wide text-slate-500`, sticky (`sticky top-0 z-10 bg-slate-50`).
- Column yenye namba/fedha: `text-right tabular-nums` (font-variant-numeric), TZS kwenye header au kila cell consistent.
- Primary column clickable; actions za secondary zimefichwa kwenye `⋯` menu; action moja tu ya primary.
- Filters ndani ya toolbar moja: search + chips + filter button; chips zaidi ya 5 ziwe dropdown.
- Pagination: 25/50/100 per page; `Showing 1–25 of 409`; pagination ya Laravel yenye mobile layout.
- Kila table ina **empty state**, **loading skeleton**, na **error state**.
- Mobile: table inabadilika kuwa card list kwa columns muhimu (jina, hali, balance, action) — si horizontal scroll ya lazima.

### 2.4 Form & Drawer Standard
- Fomu za kuunda/kuongeza: **drawer** (slide-over), si kadi ya kudumu kwenye page.
- Fomu 2-col kwenye desktop, 1-col kwenye mobile.
- Footer ya drawer (`Save`, `Cancel`) ni sticky chini.
- Validation: errors chini ya field + summary juu kwa screen reader; counter kwa maandishi marefu; required fields zinaonyeshwa.
- Placeholder si label; label inaonekana kila wakati.
- Submit button ina loading state na inazuiwa double-submit.
- CSRF/redirect errors zinaonyeshwa kwa banner ya kawaida (si error page ya Laravel).

### 2.5 Accessibility & Language Standard
- WCAG 2.1 AA: contrast ratio ≥4.5:1 kwa body text, ≥3:1 kwa UI components; hakuna `text-slate-400` kwenye white kwa text ≤12px.
- `aria-label` kwa icon-only buttons; `role="dialog" aria-modal="true"` kwa drawers/modals; focus trap; ESC close; focus return.
- Tables: `<th scope="col">`, `<caption class="sr-only">`, `aria-sort` kwa sortable.
- Lugha: kila string inatumia `__('shms.xxx')`; hakuna mixed SW/EN kwenye title au label; tarehe `d M Y` kwa UI, `Y-m-d` kwa data/monospace; TZS `TZS 1,234,567`.
- Maandishi ya Kiswahili yaliyokamilika kwenye `lang/sw/shms.php`; review na mzungumzaji wa Kiswahili.

### 2.6 Performance & Reliability Standard
- Kila page ya register ina tabia ya upakiaji `<500ms` local, `<2s` kwa data kubwa; hakuna `N+1` (eager loading lazima kwa lists).
- Kila page ina `loading` state kwa actions; roll-call hifadhi draft kwenye localStorage kama mtandao unakatika.
- Idempotency keys kwa submit za malipo/uandikishaji.
- Audit log inaonekana kwenye UI kwa vitendo vyote vya hatari.

---

## 3. Ukaguzi wa Kila Page (Page-by-Page Defects & Fix Plan)

> Alama: **P0** = hatari/safety/trust; **P1** = kazi ya kila siku/uzalishaji; **P2** = polish/design system.

### 3.1 Login & Authentication (`/login`, `/logout`, `/`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Quick Role Access inaonyesha demo accounts na `password` kwa wote; inaonekana kama prototype | Izuie kwa `APP_ENV=local` + `config('shms.demo_login_enabled')`; production ionyeshe login ya kawaida tu; ondoa orodha ya emails kwenye UI | P0 |
| 2 | Branding dhaifu: logo `+` tu, "SHMS / Sober House EMR" ndogo; nafasi nyeusi kubwa | Logo/wordmark kamili, jina "SHMS — Sober House Management System", tagline fupi, background yenye texture/pattern nyepesi au split-screen ya taarifa (si picha za wateja) | P1 |
| 3 | Hakuna "Forgot password"/"Contact admin"; error messages za login zinaweza kuwa generic | Ongeza link ya msaada (kwa admin/support), rate-limit message, show/hide password toggle | P1 |
| 4 | EN/SW toggle kwenye login ndogo na iko juu ya form | Weka juu kulia kwa card au kwenye header ya page; thibitisha strings zote za Kiswahili | P2 |
| 5 | Hakuna info ya environment (e.g. demo mode) | Kama demo mode imewaka, onyesha badge "Demo Mode — not production" | P1 |

### 3.2 Dashboard (`/dashboard`) — role-adaptive
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Sections nyingi mno (KPI → Focus strip → Risk Queue → ITP → Compliance → Alerts → Residents) | Kwa kila role, onyesha **max 4 sections**; kwa global: KPI + Compliance + Alerts + Residents; Risk/ITP ziwe kwenye tab/juu kwa clinical roles tu | P1 |
| 2 | Alerts za sample na test data | Clean seed/DB; ondoa demo strings kwenye production; weka rule ya kuzuia test data kwenye environment | P0 |
| 3 | "Overdue Advances 1" ina border nyekundu kama critical risk; KPI cards zina uzito sawa | Tone kwa severity: critical = red border + badge; warning = amber; info = neutral; KPI card moja tu ya primary metric iwe highlighted | P1 |
| 4 | Clinical Risk Queue heading ina emoji ⚠️ na ALL CAPS nyekundu | Tumia `<x-badge tone="danger">` + icon ya system; heading kawaida | P2 |
| 5 | ITP list ina "All active residents have an ITP." au "No ..." simple | Empty state yenye icon/action; kama kuna missing ITP, kuwa link ya "Create ITP" moja kwa wote | P2 |
| 6 | Alerts: dismiss `×` ndogo, hakuna undo/confirm; notification ya "x" inaweza kubofya kwa bahati mbaya | Button 36×36 yenye aria-label, undo toast; dismiss ya alert isibadilishe kitu muhimu bila confirm | P2 |
| 7 | Focus strip ya single-centre ilikuwa inaonyeshwa kwa "All Centres" (ime rekebishwa) | Thibitisha kwa role zote; kwa global aliye-chagua centre ionyeshe kituo hicho | P1 |
| 8 | Residents list inaonyesha `Day 2`, `Room 2 • Bed B`; hakuna search/filter | Ongeza link "View all" na search; onyesha badge ya phase/risk kama ipo | P2 |
| 9 | Mobile: bottom nav inavuka cards (fixed); content padding | Safe-area, `pb-24`, na drawer ya menu kwa simu | P1 |

### 3.3 Reception / Intake (`/reception`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Toolbar pills nyingi za rangi (Queue, Inquiries, New Intake, Unpaid, Triage, Doctor, Cleared) | Gawanya: left = view tabs (Queue/Inquiries) chips za neutral; right = stats compact; rangi kwa status pekee | P1 |
| 2 | "Assign Bed" green kwenye kila row inashindana na "Mark Paid/Waive" ya row ya malipo | Primary action ya row iwe "Assign Bed" tu kwa rows zilizolipwa; kwa unpaid primary ni "Mark Paid", "Assign Bed" iwe secondary/disabled | P1 |
| 3 | Actions column inagawanyika mistari 2 na kusukuma row | Weka actions kwenye flex-row yenye fixed widths; secondary kwenye `⋯`; kwa mobile row card yenye action moja | P1 |
| 4 | Queue ina rows 22 bila pagination/filter ya haraka; table header haiko sticky | Pagination 25/page, sticky thead, search client, date filter | P1 |
| 5 | Visit code + date inaonekana sawa; doctor review & billing status mbili tofauti | Unganisha kwenye "Stage" moja yenye pipeline (Paid → In Consult → Cleared → Admitted) au progress dots | P2 |
| 6 | New Intake / Inquiries / Walk-in forms zinaonekana kama cards kwenye page | Hakikisha zote ziko drawer/modal; fomu ya intake iwe multi-step kama admissions | P1 |
| 7 | Hakuna dalili ya mgonjwa hatari (suicide/withdrawal) kwenye queue | Ongeza risk badge (kutoka latest assessment) kwenye row ya client | P0 (clinical safety) |

### 3.4 Admissions Wizard (`/admissions/create`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Steps 4 nzuri lakini hakuna progress line/step status kwenye mobile | Progress bar yenye step labels, current/completed state; kwenye mobile step counter "2/4" | P2 |
| 2 | Hakuna validation summary kwa step; mtumiaji hajui kama step 1 haijakamilika | Validate step kwa step; disable Next au onyesha errors za step; scroll to first error | P1 |
| 3 | Form fields mengi; hakuna section sub-headers kwenye steps | Weka micro-headings ("Client Identity", "Kin/Guardian", "Clinical intake") na helper text | P2 |
| 4 | Error/back handling: kama session expires, taratibu zote zinapotea | Draft autosave kwenye localStorage + resume banner; idempotent submit | P1 |
| 5 | Hatua ya mwisho haina malipo/ada summary iliyo wazi | Onyesha summary ya fees, caution, malipo yanayotakiwa kabla ya submit | P1 |

### 3.5 Clients Register (`/clients`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Avatars kubwa za navy kila row | Punguza ukubwa (32px) au ondoa; tumia avatar ya rangi nyepesi kwa initials | P2 |
| 2 | Balance zote amber bila maana; zero/credit hazitofautiani | Semantic colors: 0 = slate, due >0 = amber (au red kama overdue >30d), credit/advance = emerald; onyesha "Overdue" badge | P1 |
| 3 | "Day 155" green badge kwa wote | Badge iwe neutral; rangi itumike kwa probation (≤90d) vs post-90d; show phase (Detox/Rehab/Reintegration) kama ipo | P1 |
| 4 | "Open" button inarudiwa kila row | Fanya row clickable; button (`→`) tu kwenye hover/desktop, mobile chevron | P1 |
| 5 | Client code mono chini ya jina kinapambana na jina | Punguza ukubwa/rangi ya code; weka code kwenye column yake kwenye desktop | P2 |
| 6 | Rows 3 za filters kabla ya table; pills 7 | Unganisha kwenye single toolbar: search + chips (horizontal scroll kwa mobile) + Filters dropdown | P1 |
| 7 | Header "STAGE & PROBATION" inagawanyika mistari 2 | Refine header labels fupi ("Status") na tooltip kwa maelezo | P2 |
| 8 | Hakuna sort/sticky header; pagination inaonekana chini tu | Sticky thead, sortable columns (jina, day, centre, balance), pagination yenye page size | P1 |
| 9 | Mobile: table inaonekana kama grid iliyobanwa | Mobile card list: jina, code, day/probation, balance, chevron | P1 |

### 3.6 Client 360 / Client Profile (`/clients/{client}` — tabs 10, partials 2, drawers 12)

> **Hii ni page muhimu zaidi ya EMR** — kila clinical role, supervisor, accountant na director hupitia hapa. Ukaguzi wa kina umefanywa kwa kila sehemu ya page (`clients/show.blade.php`, `clients/partials/tab-assessment.blade.php`, `tab-itp.blade.php`, `drawers-profile.blade.php`).

#### 3.6.1 Patient Header & Actions
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Header imeandikwa "Crisp EMR Sticky Patient Banner" lakini **haiko sticky** (`show.blade.php:33` haina `sticky`) — mtumiaji akiscroll tabs ndefu (Roll, MAR, ITP) hupoteza jina, risk na actions | Weka header + tabs sticky chini ya topbar au sticky tabs peke yake; scroll margin ya kutosha | P1 |
| 2 | **Primary buttons 3 zinazoshindana** kwenye header: `+ Admit to Bed` (emerald), `Billing` (navy), `Parent PDF` (teal) + `Edit` na `Transfer/Discharge` (white). Hakuna hierarchy ya wazi | Primary moja kwa role (clinical = clinical action; admissions = Admit/Transfer); secondary kwenye `⋯`; PDFs kwenye menu ya Print | P1 |
| 3 | Button **"Billing"** iko juu ya tab **"Billing"** na inapeleka kwenye billing module (sio tab) — utata | Badilisha kuwa "Open Cashier" (module) au ondoa; tab ya Billing ibaki; au button iwe shortcut inayochagua tab | P1 |
| 4 | Risk/allergy badges zipo (suicide, withdrawal, allergies — nzuri kwa clinical safety), lakini ziko ndani ya mstari wa jina, ALL CAPS 11px, zinajichanganya na badges za status/code na **zinascroll zikapotea** | Dedicated safety banner sticky chini ya jina: icon + rangi semantic (suicide = red solid, withdrawal = amber/red kulingana na level, allergy = red outline, guardian/legal = slate); fallback "No allergy recorded" kwa clinical roles | P0 |
| 5 | Badge ya status inaonyesha raw value (`active`, `opd_intake` → `opd intake`), sio label iliyotafsiriwa | Tumia enum label EN/SW (`Admitted`, `OPD Intake`) | P2 |
| 6 | Age/gender/substances ni mstari mmoja `mwanaume, 34y • Cannabis + Alcohol`; hakuna badge ya age/gender wazi; clinical info inaonekana kwa wasio clinical? (gated kwa `$canClinical` — sawa) | Onyesha age + gender kama chips; substances kwenye sub-line moja yenye truncate + tooltip | P2 |
| 7 | Snapshot tiles 4: labels `text-[10px] uppercase text-slate-400` (contrast hafifu), "Day 155" teal badala ya neutral/probation, "AA/NA & ITP" imechanganyika kwenye tile moja, balance tile haina overdue/aging semantics | Labels 11px `slate-500`; tiles ziwe semantic (probation amber, day neutral, balance red kama overdue >30d); "Cleared ✓" ni emerald — sawa | P1/P2 |
| 8 | Idadi ya tiles inabadilika kwa role (2–4), grid `grid-cols-2 lg:grid-cols-4` inaacha clicks tupu kwa non-clinical/non-billing | Grid adaptive (`auto-fit minmax`) au hide tiles kwa upole | P2 |
| 9 | `Parent PDF` kwa Kiingereza tu; actions zote hazina uniform height/focus ring | Badge/label localized; button standard 36px + focus-visible | P2 |

#### 3.6.2 Tabs (10) & Navigation
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Tabs 10 (`Overview, Assessment, ITP, Medical & Labs, Vitals & MAR, Therapy, AA/NA & Roll, Behavior, Billing, Contract & Stays`) kwenye `overflow-x-auto` **bila fade/arrow** na active tab haijiscroll into view | Fade za pande zote + scroll active tab into view; au group kwenye sections (Clinical / Care / Admin) kwa mobile | P1 |
| 2 | Kila tab switch inafanya **full page reload** (query param) — scroll inarudi juu, hakuna loading state | Weka loading indicator/transition; au client-side tab switching izokuwa progressive enhancement; hifadhi state ya scroll kwenye tab | P2 |
| 3 | Labels za tabs mchanganyiko SW/EN na zingine hazitafsiriwi (`Vitals & MAR`, `AA/NA & Roll` zi tabo zote) | Tafsiri kamili: `Vipimo & Dawa`, `AA/NA & Mahudhurio` | P2 |
| 4 | Kwenye mobile tabs zinaonekana kama mistari mirefu ya vidonge; hakuna ishara ya tabs zilizofichwa | Ongeza counter/scroll indicator; kwenye mobile tumia `<select>` ya tab au segmented scroll | P1 |

#### 3.6.3 Overview (`tab=timeline`) — Activity Timeline + Profile Snapshot + Kin
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | **Profile Snapshot ina "—" nyingi** na labels hardcoded Kiingereza (`NIDA / ID`, `Mobile`, `Location`, `Marital / Kids`, `Work`) hata kwenye locale ya Kiswahili | Tafsiri labels; empty values "Not recorded" + action ya kuongeza (kama role inaruhusiwa) au ficha field; kama data ipo onyesha formatted | P1 |
| 2 | Snapshot ni compact list ya `text-slate-400` labels 11px kwenye bg slate-50 — contrast ndogo | Labels `slate-500`, font-weight 600; values `slate-900` | P2 |
| 3 | `Consent ✓ / No Consent` badge ni 10px; `Reports Enabled / Restricted` + `Restrict / Allow` ni 10.5px underline text, **hakuna confirm** — mtu anaweza kuzuia ripoti za mzazi kwa kubofya moja | Badge 11px; toggle iwe switch yenye confirm + audit log + toast; activity log | P0/P1 |
| 4 | `+ Add` guardian ni link ndogo ya teal; guardian cards zinaonyesha phone `font-mono`; mahali pa "nun" ni test data | Button labeled "Add Kin"; clean data; validation ya jina/phone kwenye form | P1/P2 |
| 5 | Activity timeline: filter chips (All/Ops/Clinical/Billing) ni 11px, active navy (sambamba na tabs navy), hakuna date grouping (Today/Yesterday/This week) | Group kwa siku; filter chips neutral; onyesha count | P2 |
| 6 | Timeline entry: badge 10.5px + title + meta teal + body; meta na body zinaweza kuchanganya; `font-mono` kwenye tarehe | Muundo mmoja: date column kushoto (desktop), badge, title, meta, body; tarehe sans-serif | P2 |
| 7 | Empty state ya timeline ni `text-xs text-slate-400` "No data" | Empty state yenye icon + maelezo | P2 |

#### 3.6.4 Clinical Tabs
| Tab | Matatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| **Assessment (`tab-assessment`)** | 4 drawers (Triage, Safety & MSE, Psychosocial, Log Score) — zote `max-w-lg/xl/md`, **footer haiko sticky** (scrolls ndani ya form), close `✕` 12px; 4 tiles + red/amber safety cards + MSE + psychosocial: nyingi sana kwa screen moja; `h-13` header; scores table `thead` nyeupe; `font-mono` kila kitu; "Awaiting MO" etc. hardcoded EN; BMI na withdrawal risk ALL CAPS | Drawer component yenye sticky footer + focus trap; summary tiles 4 za juu; sections collapsible (MSE, Psychosocial); onyesha "Last updated by/at"; progress ya assessment (Triage/MSE/Psychosocial/Score) 4/4 | P1 |
| **ITP (`tab-itp`)** | Toolbar buttons 4+ (`Edit ITP`, `Outcomes`, `Discharge Plan`, `Approve`) bila hierarchy; approval slot kwa role; `truncate max-w-xs` kwenye clinician notes inakata maandishi muhimu; drawers 3 bila sticky footer; outcomes table 6 cols inahitaji horizontal scroll; "ITP signed X/5" badge ni ndogo | Stepper ya approvals (1/5 … 5/5) kwenye header; clickable approval cards; notes ziwe multi-line (line-clamp-2 + expand); sticky footer drawers | P1 |
| **Medical & Labs (`tab=doctor`)** | Consultations cards: `findings | Plan:` kwenye sentensi moja; prescriptions table haina `thead` (columns hazina majina); tarehe `d M` bila mwaka (`10 Dec – 20 Dec` inaweza kuwa 2025 au 2026); prescription status ALL CAPS; lab test type ALL CAPS; empty state ni "No data" tu; hakuna action ya "Add consultation/lab" hapa (ni link kwenda Doctor workspace) | Add thead; dates na mwaka; structured card (Diagnosis, Findings, Plan, Doctor, Date); empty states zenye CTA kwa doctor; badge za status semantic | P1/P2 |
| **Vitals & MAR (`tab=vitals`)** | Tables 6 cols zinabanwa; **withdrawal score ni `text-amber-700` kila wakati** hata 0/low (false alarm); MAR status: only `given` = emerald, `missed/refused/held` zote amber (missed inapaswa kuwa red); "No vitals recorded yet." plain; snapshots za vitals za hivi karibuni hazipo (ni history tu) | Onyesha latest vitals kama summary cards (BP, Pulse, Temp, SpO₂, CIWA) + trend mini; semantic status colors (given emerald, due/held amber, refused slate, missed red); thead sticky; units nzuri | P0 (safety) |
| **Therapy (`tab=psychology`)** | Confidential note iko kwenye **red box** (inaonekana kama error) na 🔒 emoji; text ya restricted notes ni 11px `slate-400`; Parent-Safe Summary emerald; risk score `Score 3/5 • Risk: HIGH` mono; "Counselling & Psychotherapy Sessions" heading; link `+ Record Session →` | Confidential box iwe purple/slate yenye lock icon ya SVG; Parent-safe summary tofauti kwa rangi; risk badge semantic (low/medium/high); headings zilizotafsiriwa; onyesha trend ya score | P0/P1 |
| **AA/NA & Roll (`tab=sessions`)** | Stat tiles 4 `text-center` wakati tabs nyingine zina align kushoto (pattern tofauti); tables `thead` nyeupe (nyingine slate-50); "No data" plain; hakuna action ya ku-log attendance hapa | Tiles za kushoto; thead consistent; empty state; link "View Roll Call/Log Attendance" kwa role inayoruhusiwa | P2 |
| **Behavior (`tab=behavior`)** | Severity badge: **critical = red, nyingine zote slate** (`high`, `medium`, `low` hazitofautiani); "Acknowledge" button ni 10.5px black (tap target ndogo, hakuna confirm); cards zinaonyesha "(category)" raw; `Action:` teal | Semantic severity colors (critical red, high orange, medium amber, low slate); confirm dialog kwa acknowledge + undo; button 36px; category label iliyotafsiriwa | P1 |

#### 3.6.5 Billing & Contract Tabs
| Tab | Matatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| **Billing (`tab=billing`)** | Invoice header: `Net: 7,200,000 • Paid: 0 • Bal: 7,200,000` **bila TZS** kwenye Net/Paid/Bal (line items zina TZS) — kinyume na standard; `Bal:` ni red kila wakati hata 0; caution deposit ni teal ALL CAPS `(HELD)`; invoice items zinarudiwa (6 × "Monthly Residential Care"); receipts table haina `thead`; "Statement PDF" / "Cashier →" ni actions ndogo; Dates; `Caution Deposit` ni badge ndefu | Format `TZS` consistent kwenye kila amount; group recurring line items; aging/overdue badge; caution status semantic (held amber, refunded emerald, forfeited red); add thead kwa receipts; receipts table paginated; quick action "Record Payment" kwa billing roles | P0/P1 |
| **Contract & Stays (`tab=belongings`)** | Custody status inaonyeshwa **raw enum** `held_in_safe` kwa `font-mono` (underscores); **inline form** (select 11px + Save) kwenye kila row — inakinzana na kauli "Zero Inline Forms"; hakuna `thead` kwenye tables zote 3 (Belongings, Residency Episodes); contract signatures kwenye emerald box bila maana ya rangi; "ACTIVE" uppercase kwenye date range; `—` nyingi; Intake/Clearance PDF buttons | Label za custody (`Held in safe`, `With client`, `Returned`) zenye badge; badilisha select kuwa action menu/drawer yenye confirm; add thead; signature box neutral yenye check mark kama imesainiwa; date range `d M Y` | P1/P2 |

#### 3.6.6 Drawers (12 kwenye Client Profile)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Drawers 12: Edit client, Add guardian, Add belonging, Log incident, Transfer/Discharge (5 kwenye `drawers-profile`) + 4 PIMIFO (Assessment) + 3 ITP = 12; zote zinatumia markup ile ile ya mkono, si component | `<x-drawer>` moja: sticky header, sticky footer, scroll body, focus trap, ESC, `aria-labelledby`, scroll lock, return focus | P1 |
| 2 | Footer (Cancel/Save) iko ndani ya `<form class="flex-1 overflow-y-auto">` — **inascroll na kuondoka** kwenye fomu ndefu (PIMIFO/ITP) | Footer nje ya scroll area (`shrink-0 border-t p-4 flex justify-end gap-2`) | P1 |
| 3 | Widths: `max-w-md` kwa forms zenye fields 2-col (Edit client max-w-lg; Transfer/Discharge max-w-md; Add guardian/belonging `max-w-md`) — nyembamba kwa desktop | Width tokens `sm|md|lg` (default lg forms 2-col, md kwa confirm) | P2 |
| 4 | Close button ni `✕` (`&#10005;`) 12px `text-xs`, hakuna `aria-label`, tap target <24px | Icon button 36×36 yenye SVG × na `aria-label="Close"`; ESC close | P1 |
| 5 | Edit Client Drawer inatumia `request()->boolean('edit')` kufungua auto; guardian `+ Add` meza; **hakuna validation summary** na labels zote Kiingereza | Standard field component (label, error, hint, required); validation summary juu; localized | P1/P2 |
| 6 | Transfer/Discharge na Add belonging ni hatari lakini hazina confirm/step (discharge inaweza kukamilishwa kwa bahati mbaya) | Confirm dialog yenye summary (client, centre, bed, discharge date, balance) + loading state + audit | P0 (data integrity) |
| 7 | Hakuna `loading` state kwenye submit yoyote ya drawers (double-click risk) | Button loading state + disable on submit | P1 |

#### 3.6.7 Role Visibility & Data Integrity
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Confidential psych notes zinaingia kwenye red box kwa `canViewConfidentialPsychologyNotes` (nzuri), lakini **hakuna lock/notice kwa tabs zote** na Counsellor anapata angalau notice ya 11px slate-400; hakuna test ya role gating kwenye view | Policy/Gate moja; tests za kila role; onyesha lock panel yenye maelezo wazi kwa wasioruhusiwa | P0 |
| 2 | Roll Call tab (`sessions`) inaonyesha attendance summary kwa `canClinical` tu? (tabs zinazofichwa kwa non-clinical) — supervisor hana access? | Thibitisha role matrix: Head/Assistant Supervisor wanapaswa kuona tab hii kwa kituo chao (canWriteDailyOps) | P1 |
| 3 | Data ya test: guardian "nun", "mbutuli investment", "sample - sdasda", invoices duplicate lines, staff names zenye role kwenye mabano | Clean seed/DB; rules za data production (ona 5.1) | P0 |
| 4 | `Contract & Stays` tab inaonyesha `Intake PDF` na `Clearance PDF` kwa roles zote zenye access, bila kuzingatia privacy/fee | Review print permissions; audit log kwa downloads | P2 |
| 5 | Profile Snapshot haiweki `updated_at`/`updated_by` — hakuna audit trail ya nani alibadilisha profile | Onyesha "Last updated by/at" + link kwenye Audit Log | P1 |
| 6 | Guardian toggle "Restrict/Allow" reports bila confirm; hii inaathiri privacy ya parent report (dispatch) | Confirm dialog + audit log + toast | P0/P1 |
| 7 | Print/PDF ya Parent Report haina preview na hakuna uthibitishaji wa guardian info | Preview modal (guardian, period, summary) kabla ya dispatch | P1 |

> **Kumbukumbu:** Ukaguzi wa mwonekano wa awali uligundua pia **403 plain page** (`/clients/9` kwa supervisor wa kituo kingine) — inaunganishwa na 3.22 Error pages. Hii inaweza kutokea kwa mtu yeyote anayebofya link ya client wa kituo kingine.

#### 3.6.8 Pendekezo la Muundo mpya wa Client Profile (target design)
1. **Sticky patient bar**: jina + code + status + age/gender; **safety banner** ya kudumu (risk/allergy/legal) yenye icons na rangi semantic; primary action moja kwa role + `⋯` menu.
2. **Sticky tabs** zilizogawanywa: *Clinical* (Assessment, ITP, Medical & Labs, Vitals & MAR, Therapy), *Care* (Behavior, AA/NA & Roll), *Admin* (Billing, Contract & Stays); active tab scroll into view.
3. Kila tab ina **header yenye jina, subtitle, primary action moja** + **summary cards** 2–4 juu + table/cards chini; empty state yenye CTA; sticky thead; hakuna inline forms.
4. **Drawers 12 → component moja** yenye sticky footer, focus trap, ESC, loading state, confirm kwa hatari.
5. **Formats**: TZS kila amount, tarehe `d M Y`, `d M Y, H:i` kwa timeline, labels zote EN/SW, hakuna raw enum kwenye UI.
6. **Data**: clean demo; validation ya guardian; invoice line items zisirudiwe; `updated_by`/audit kwenye profile na guardian toggles.

### 3.7 Clinical — Doctor (`/clinical/doctor`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | OPD Queue + Active Residents zina max-h scroll yenye fade (imeongezwa); bado rows zinaonekana nusu | Ongeza scroll cue wazi (fade + scrollbar nyembamba + "scroll for more" au pagination), au uweke queue kwenye panel ya kushoto na consultation kwenye right | P1 |
| 2 | Selected patient header ina badges nyingi na buttons 3 ("Review & Clear OPD" amber, "+ Consultation" navy, "+ Lab Result" white); hierarchy isiyo wazi | Primary moja kwa kulingana na state; secondary kwenye menu; badges za risk/allergy juu ya jina | P1 |
| 3 | OPD queue haina risk indicator; female client "Cannabis + Alcohol • Kilimanjaro • Nyakyusa" info ni nyingi | Risk badge + age; substance info kwenye sub-line moja yenye truncate; age/gender kwenye badge | P0 (risk) |
| 4 | Prescriptions table, Consultations table, Lab records table: empty states ni "No prescriptions recorded." | Empty state yenye action ("Write first prescription") kwa doctor | P2 |
| 5 | Hakuna drug interaction/allergy warning | Ongeza allergy field kwenye client header na warning kabla ya kuandika prescription | P0 (clinical safety) |
| 6 | Mobile: panel ya kopia inakuwa full width na charts/notes | Hakikisha consultation form inafunguka drawer kwenye mobile; sticky save | P1 |
| 7 | Doctor anaona Nursing & Psychology kwenye sub-tabs (imeondolewa kwa clinical specialist) | Thibitisha; doctor aside aonekana tu Doctor workspace + clients | P1 |

### 3.8 Clinical — Nursing & MAR (`/clinical/nurse`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Page ndefu 2907px; MAR schedule table kubwa | Sticky table headers; group by time-slot/round; collapsible past rounds | P1 |
| 2 | Hakuna "due now" emphasis vs "given" vs "missed" | Segmented status: Due (amber), Given (emerald), Missed (red), Refused (slate); onyesha time remaining | P0 (clinical safety) |
| 3 | Vitals form inaonekana kama sehemu ya page | Fomu ya vitals iwe drawer iliyofunguliwa kwa button "Record Vitals"; vitals za hivi karibuni ziwe summary | P1 |
| 4 | MAR record action inaweza kuhitaji double-click; hakuna confirm/loading | Button loading state + audit trail; undo/time log kwa emergency? | P1 |
| 5 | Inventory link ya pharmacy ipo kwenye sidebar; hakuna low-stock/expiry alert live kwenye MAR | Onyesha alert ya dawa zinazoisha/expiry kwenye header ya MAR kama zipo | P0 (safety) |
| 6 | Mobile: table ya MAR haiingii kwenye screen | Mobile card per resident/time-slot yenye "Given/Missed" buttons kubwa | P1 |

### 3.9 Clinical — Psychology (`/clinical/psychologist`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Empty state inaacha nafasi nyeupe ~60% | Empty state iliyoundwa: icon, maelezo, CTA ("Schedule first session" / "Select a resident") | P1 |
| 2 | Queue list max-h-[540px] scroll | Fade + scrollbar + count; pagination/search resident | P1 |
| 3 | Session form/notes confidentiality | Lock icon + access note; autosave draft; notes hazipatikani kwa role zisizoruhusiwa | P0 |
| 4 | Risk scores na PIMIFO summary hazionekani wazi | Onyesha risk summary (suicide/withdrawal) na trend kwa mgonjwa aliyechaguliwa | P0 |
| 5 | Sidebar/sub-tabs: psychology heading kwenye TopDirector ni consolidated | Thibitisha workspace moja kwa role | P1 |

### 3.10 Operations — Roll Call (`/operations/roll-call`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | 86 rows × 5 buttons = 430 controls kwenye page moja | Compact segmented control (Present/Sick/Hospital/Pass/Missing) yenye icons; default Present kwa wote na "Mark All Present"; bulk actions | P1 |
| 2 | Locked state: banner ipo lakini buttons zinaonekana active | Disable buttons (`disabled:opacity-50 cursor-not-allowed`) + show tooltip "Locked — requires override"; override reason field inaonekana kwenye modal/drawer | P0 (data integrity) |
| 3 | Hakuna sticky save bar; mtumiaji anashuka 86 rows kuhifadhi | Sticky footer bar yenye "Save Roll Call" + count waliohudhuria + "unsaved changes" indicator | P1 |
| 4 | Note input kila row inachukua nafasi; kwenye mobile haifai | Onyesha note button/icon inayofungua field ya row; kwenye desktop kama ni lazima iwe input ndogo yenye default empty | P1 |
| 5 | Hakuna search/filter (e.g. Missing only, bed/room) | Search resident + filter by status/room; pagination kwa wingi mkubwa | P1 |
| 6 | Date picker inatumia format ya browser (12/16/2026) | Tumia `d M Y` display; date picker attribute `lang`; default leo | P2 |
| 7 | Mark All Present inaweza kubadilisha status zilizowekwa kwa bahati mbaya | Confirm dialog + undo toast | P1 |

### 3.11 Operations — Sessions (`/operations/sessions`), Incidents (`/operations/incidents`), Visitors (`/operations/visitors`), Handover (`/operations/handover`)
| Page | Matatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| Sessions | Badge "AA NA MEETING" inagawanyika mistari 2; form inaonekana inline; hakuna attendance summary | Badges nowrap; session log form iwe drawer; attendance count + facilitator; empty states | P1/P2 |
| Incidents | Severity badges ALL CAPS; form ya incident inaonekana kwenye page; review action haionyeshi status workflow | Drawer ya kuunda; severity color semantic (critical red, high orange, medium amber, low slate); timeline ya review; confirm kwa resolve | P1 |
| Visitors | Form ya pass ipo kwenye page; pass status (active/completed) haionyeshi muda uliobaki; hakuna search | Drawer ya kuunda; status chips (On site, Overdue, Departed) + time; search; printable pass | P1/P2 |
| Handover | Empty states plain; hakuna template ya shift handover; hakuna distinction ya shift (day/night) kwa ufuatiliaji | Structured handover form (sections: incidents, medications, behavior, pending issues); history timeline; required fields | P1 |

### 3.12 Billing (`/billing`), Tariffs & Shifts (`/billing/tariffs`), Receipt (`/billing/payments/{payment}/receipt`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Client Balances list rows zinafanana (7,200,000 zote) — hakuna aging/overdue | Ongeza columns/badges: 0–30d, 31–60d, 60+d; overdue red; total arrears breakdown; search/filter | P1 |
| 2 | Filter tabs "All / Arrears / Cleared" ni kubwa (full width) | Segment control ndogo upande wa kulia wa search; neutral active state | P1 |
| 3 | Invoice ya mteja ina mistari 6 inayofanana "Monthly Residential Care" | Rekebisha seed/logic ya kuzalisha invoice; kwenye UI group recurring charges ("Monthly fee × 6" au item moja) | P0 (data integrity) |
| 4 | "Caution: 100,000 (HELD)" ALL CAPS; mikono ya summary | Badge semantic (Held amber, Refunded emerald, Forfeited red); summary grid consistent | P2 |
| 5 | Nested scroll ya orodha ya clients ~400px | Panua urefu wa list au toa sticky header; kwa mobile list iwe drawer/page tofauti | P1 |
| 6 | Hakuna confirm kwa "Generate Monthly" (inaweza kuunda invoices nyingi) | Confirm dialog yenye preview count + month; idempotency | P0 |
| 7 | Payment/Charge/Pocket money/Adjustment buttons zote kwenye row moja; secondary actions nyingi | Primary = "+ Payment"; wengine kwenye menu au tabs ndani ya mteja | P1 |
| 8 | Receipt: remove inline formatting? Receipt nzuri kwa print | Thibitisha print layout kwenye A5/A4; ongeza QR/receipt no ya kuthibitisha | P2 |
| 9 | Tariffs & Shifts: `h-13` headers, tables nzuri; hakuna distinction ya shift open/closed | Status chip ya shift; summary ya variance kwa rangi; confirm kwenye close shift (fedha) | P1 |
| 10 | Hakuna RBAC ya data nyeti ya billing kwa supervisors wa kituo? | Review permission: Head Supervisor anaona billing ya kituo chake tu | P0 (security/UX) |

### 3.13 Expenses / Requisitions (`/requisitions`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | "APPROVED / RETIRED" header inagawanyika mistari 2 | Header fupi ("Approved") au column widths zaidi; tooltip | P2 |
| 2 | Titles/requester zinakatwa kwa `truncate` — bila line ya pili | Ruhusu line 2 kwa title kwa max 2 lines; weka code/centre kwenye column tofauti kwenye desktop | P2 |
| 3 | Workflow buttons (Endorse, Approve & Pay, Retire, Details) zinaonekana tofauti kwa role; hakuna workflow stepper | Onyesha stepper ya status kwenye drawer ya details (Submitted → Endorsed → Approved → Disbursed → Retired); actions kulingana na step | P1 |
| 4 | Hakuna confirm ya kufuta/retire; hakuna receipt photo preview | Confirm dialogs; preview ya picha za risiti kwenye drawer | P1 |
| 5 | Mobile: table 6 cols haiingii; min-w inahitaji scroll | Mobile card: title, req no, amount, status, action | P1 |
| 6 | Overdue banner nzuri | Ongeza link ya moja kwa moja kwenye requisition husika (imeshaonekana?) | P2 |

### 3.14 Inventory (`/inventory`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Kila row ina buttons 3: `+ In` green, `- Issue` navy, `Audit` white | Primary per row = `Issue` (teal/outline); `+ In` secondary; `Audit` kwenye `⋯`; kwa stock take mode tofauti | P1 |
| 2 | Item name ina Kiingereza + Kiswahili + code + centre (redundancy) | Jina moja kwa locale (EN: Beans; SW: Maharage); code ndogo chini; Kiswahili kama secondary pekee kama inahitajika | P2 |
| 3 | "All Stores" inarudia item ya centre moja mara nne | Group by item au by centre; default filter = store moja; "All Stores" ionyeshe pivot/centre summary | P1 |
| 4 | Hakuna sticky header wala pagination kwa 58+ rows | Sticky thead; pagination 25/page; search na low-stock filter | P1 |
| 5 | Low stock indicator ndogo (`Min: 10`) haitoshi | Badge `LOW` + restock button kwenye row (tayari ipo kwa kitchen; thibitisha kwa stores zote); alert count kwenye tab | P1 |
| 6 | Expiry/expired batches (kwa pharmacy) hazionekani kama alerts kwenye header | Ongeza section/badge "Expiring soon (N)" yenye link; ruhusu filter | P0 (safety) |
| 7 | Buttons na forms za stock take/transfer ziko drawers (safi) | Hakikisha drawers zote zina sticky footer, width ya kutosha, na confirm ya stock take | P1/P2 |
| 8 | Hakuna colour semantic kwa unit/category? | Badge ya store (`Kitchen & Food`, `Pharmacy & Medical`) kwa rangi nyepesi tofauti | P2 |

### 3.15 Kitchen / Meals (`/kitchen/meals`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Content chache, nafasi nyeupe kubwa chini | Ongeza summary ya meals leo (2/3), ingredient stock alerts, na weekly trend mini; weka layout 2-col kwenye desktop | P2 |
| 2 | Low stock ya kitchen haionekani kwa nguvu | Amber row/badge `LOW` + link "Restock" | P1 |
| 3 | Hakuna tarehe range au history ya meals | History ya siku 7 kwenye table/card; meal time tabs (Breakfast/Lunch/Dinner) | P1 |
| 4 | Cook dashboard "Kazi Zangu" ina nafasi nyeupe chini | Compact KPI + quick action "Log Meal"; onyesha pending tasks tu | P2 |
| 5 | Hakuna confirmation ya kupika/kuandika chakula? | Toast confirmation + timestamp | P2 |

### 3.16 Maintenance (`/maintenance`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Form ya Add Asset bado inline kwenye page (hata baada ya kuhamisha ticket form kwenye drawer) | Hamishia Add Asset kwenye drawer ya "Assets" au modal; page iwe tickets + assets registers | P1 |
| 2 | Tickets cards nzuri; status "IN PROGRESS" badge; picha za before/after? | Hakikisha preview ya picha; workflow ya resolve (Mark Fixed) ina confirm + note ya after photo; history | P1 |
| 3 | Assets list ina condition badges (Needs Repair red, Good green) nzuri | Ongeza search/filter kwa centre/condition; pagination kama assets nyingi | P2 |
| 4 | "Requisitions & Marejesho" button ni mixed SW/EN | "Requisitions & Retirement" EN / "Maombi na Marejesho" SW | P2 |

### 3.17 Reports Hub (`/reports`) & Report Views (`/reports/{code}`, parent report, client statement, intake sheet, clearance cert, CSV)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | KPI ya kwanza ni dark navy peke yake | Tumia tone sawa kwa KPI zote; au dark card kwa "Executive Summary" tu ikiwa na label wazi | P2 |
| 2 | Mixed SW/EN kwenye category "Kitchen, Stock & Marejesho" (ime rekebishwa RPT-01 jina) | Audit strings zote za catalogue; glossary ya Kiswahili kwa "Retirement" = "Marejesho" consistent | P1 |
| 3 | RPT-01 launcher ni block kubwa kuliko page header | Punguza kuwa card ndogo ya quick action kwenye header au tab ya kwanza; hifadhi page header kama kiongozi | P1 |
| 4 | Categories 6 zina ukubwa tofauti; category 6 ya peke yake | Panga grid ya categories 2-col yenye cards sawa urefu kwa `items-start` (imefanyika); category 6 iwe full-width au iongezwe na quick links | P2 |
| 5 | "View" green kila row + "CSV" white; hakuna distinction ya reports zenye parameters | Badge ya aina (PDF/Print/CSV/Interactive); button "Open" secondary; csv as icon button yenye label | P2 |
| 6 | Report show pages (`reports/show`) — table headings na print layout | Hakikisha kila report ina header (jina la kituo, period, tarehe), filter ya date/centre kwenye UI, print CSS, na pagination | P1 |
| 7 | Parent report: preview/dispatch haipo; inaweza kutumwa kwa guardian asiye kwenye list | Preview modal + confirm guardian contact + audit log ya dispatch | P0 (privacy) |
| 8 | Client statement / intake sheet: format pesa & lugha | Standardize TZS, date format, na Swahili labels | P2 |
| 9 | CSV export: hakuna loading state/empty data confirmation | Disable loading state; empty CSV isiwe download bila confirm | P2 |
| 10 | Reports catalogue inaonyesha "20 / 20 Reports" | Ongeza search/filter ya ripoti; favorites/recent kwa role | P2 |

### 3.18 Settings (`/settings`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Master Lookups: pill strip ya categories 17 inascroll horizontally; edge inakatika | Ongeza arrow/fade + sticky; kwa desktop sidebar ya categories (imeboreshwa kwa pills; sidebar bora zaidi kwa 17+) | P1 |
| 2 | Form ya kuongeza lookup ("English Label* / Kiswahili Label / Order / + Add Item") inaonekana kama DB admin | Weka kwenye drawer ya "Add Lookup Item" + table ikiwa na inline edit toggle; label zaidi ya kirafiki | P1 |
| 3 | Table ya lookups haina search/sort; "ACTIVE" badge si clickable ingawa kuna route ya toggle | Badge iwe toggle yenye confirm; pagination kwa items nyingi | P1 |
| 4 | Centres & Beds: form za kuongeza centre/bed zinaonekana kama kadi nyingi? | Review layout 2-col; bed management iwe matrix ya centre → rooms → beds; onyesha occupancy | P1 |
| 5 | Fees & Policies: policies form | Hakikisha labels na maelezo ya sera (`keys`) yanaeleweka, si raw keys | P2 |
| 6 | Hakuna audit trail link kwenye mabadiliko ya settings | Onyesha "last updated by/at"; link kwenye Audit Log | P1 |

### 3.19 Admin — Staff & Roles (`/admin/users`) na Audit Logs (`/admin/audit-logs`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Staff table ina Save + Edit kila row; checkboxes 4 + Active | Rows 52px sasa nzuri; hakikisha kwenye screen ndogo checkboxes zina-wrap vizuri (grid 2×2 au popover ya centres) | P1 |
| 2 | "SINGLE / MULTI / GLOBAL" badges dhaifu; hakuna maelezo | Badge + tooltip ("Global = all centres", "Single = one centre", "Multi = selected centres") | P2 |
| 3 | Demos names zina role kwenye mabano ("Amina M. (Manager)") | Clean seeder names; production hakuna role kwenye jina | P2/P0(data) |
| 4 | Add Staff drawer: hakuna password strength/confirm; role list | Ongeza password generator/confirm, role description chini ya select, centre assignment inayotegemeana na role (global role haitaji centres) | P1 |
| 5 | Edit Staff drawer: checkboxes centres, active | Hakikisha Save moja (drawer) badala ya per-row Save/kwa wote; audit log ya mabadiliko | P1 |
| 6 | Audit Logs: table plain; hakuna filters (user, action, date) | Filters + search + pagination + export; onyesha before/after diff kwenye drawer | P1 |

### 3.20 Error Pages & System States (403, 404, 419, 500, maintenance/offline)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | 403 ni ukurasa mweupe wa Laravel kwa Kiingereza, hakuna layout/navigation | Custom `resources/views/errors/403.blade.php`, `404`, `419`, `500`, `503` zenye layout ya SHMS, logo, ujumbe wa Kiswahili/EN, button "Back to Dashboard", maelezo ya nini kifanyike (kwa 403: "Huna ruhusa ya kituo hiki. Wasiliana na msimamizi.") | P0 |
| 2 | 419 (session expired) inaweza kupoteza form | Onyesha page ya "Session imeisha — rudi kwenye fomu" + preserve old input kwenye session; au auto-refresh CSRF kwa AJAX | P1 |
| 3 | 500 inaonyesha stack trace kwenye debug mode | Hakikisha `APP_DEBUG=false` production; error page rafiki yenye reference ID ya log | P0 |
| 4 | Hakuna offline/loading state kwa pages kubwa | Ongeza top progress bar (Livewire/Alpine) na skeleton kwenye lists | P2 |

### 3.21 Print & Documents (Receipt, Parent Report, Client Statement, Intake Sheet, Clearance Cert, Reports)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Print CSS imezimwa kwa aside/header/nav | Thibitisha kila document ina print header (kituo, tarehe, reference), footer (page X/Y, signature), na fonts zinazochapishika | P1 |
| 2 | Documents zinachanganya lugha na formats | Template ya document moja kwa lugha iliyochaguliwa; TZS format sawa; tarehe `d M Y` | P1 |
| 3 | Hakuna watermark/preview ya "DRAFT" kwa reports za parent | Preview modal + status badge; dispatch log | P1 |

### 3.22 Layout, Navigation & Mobile Shell (`layouts/app.blade.php`, `nav-links`, `section-tabs`)
| # | Tatizo | Kurekebisha | Kipaumbele |
|---|---|---|---|
| 1 | Majina ya sidebar hayalingani na pages | Sidebar: Dashboard, Intake, Clients, Clinical, Daily Operations, Finance, Inventory & Kitchen, Maintenance, Reports, Admin; sub-tabs za kila module zinaonyesha pages halisi; page title sawa na sidebar label | P1 |
| 2 | Active state ya sidebar (teal full) na sub-tab (underline) | Sidebar active = teal background + left bar; sub-tab active = white card/tab yenye teal text + border; breadcrumb kwenye page | P1 |
| 3 | Bottom nav ya mobile: glyphs (`▣`, `✓`, `☰`), 4 items tu, inaingiliana content | SVG icons 20px, safe-area padding, active pill, 4–5 items kwa role (Cook: Dashboard, Meals, Inventory, Expenses; Clinical: Dashboard, Clients, Workspace, Reports), `pb-24` kwa main | P0/P1 |
| 4 | Mobile menu drawer: toggle inafanya kazi? | Hakikisha drawer ya menu ina icons, user info, sign out, centre selector, na ESC/focus trap | P1 |
| 5 | Search ya global inaonyesha `kbd /`; shortcut `/` inafanya kazi? | Hakikisha `/` inaleta focus, ESC inafunga; search inaonyesha results drawer, sio full page reload tu | P1 |
| 6 | Notification bell inaonyesha idadi, inaenda dashboard#alerts-feed | Badilisha iende ukurasa wa notifications au dropdown; badge red kwa critical tu | P2 |
| 7 | Centre selector inaonyesha "All Centres (4)" kwa default kwa global; single-centre inaonyesha pill | Thibitisha; kwa single-centre hakuna dropdown (nzuri); kwa global weka label ya scope | P2 |
| 8 | Core JS: openShmsDrawer/closeShmsDrawer hazina focus trap/ESC/aria-hidden toggle? | Ongeza focus trap, ESC, body scroll lock, `aria-expanded`, focus return; drawer stack support | P1 |
| 9 | Dark mode? | Si lazima kwa sasa kwa ERP; kama itaongezwa baadaye, tokens ziwe tayari | P3 |

---

## 4. Ukaguzi wa Kila Role (Role-by-Role Defects & Plan)

> Roles 12 kutoka `App\Enums\UserRole`. Kila role inahitaji workspace inayolingana na kazi yake, sio menu moja ya wote.

### 4.1 Top Director (`top_director`) — Global, HQ
- **Anahitaji:** picha kamili ya vituo 4, fedha (collections/arrears), compliance, risk, ripoti za DC/board, audit, staff & settings.
- **Matatizo ya sasa:** Dashboard inaweza kuwa ndefu (sections 7); "All Centres" haiwezi kuona focus actions za kituo (imefanywa kwa makusudi); anaona Clinical workspaces zote (Doctor/Nurse/Psychology) kupitia sub-tabs — hii ni nzuri kwa supervision lakini inaweza kuchanganya; Billing & Expenses zina data nyingi bila filters za kituo (kuna centre selector tu).
- **Plan:** Dashboard ya director = KPI 4 + Compliance table + Alerts + quick links (Reports, Audit, Billing). Centre switch iathiri pages zote kwa uthabiti. Ripoti za Executive ziwe na export ya PDF/Excel.

### 4.2 General Manager (`manager`) — Global, HQ
- **Anahitaji:** approvals (requisitions, billing adjustments, transfers/discharges), compliance, reports, staff oversight.
- **Matatizo:** anakutana na approvals kwenye pages tofauti (Expenses, Billing, Transfers) — hakuna inbox ya approvals moja; dashboard KPI haionyeshi "Pending approvals" kama primary action; anaweza kuchanganyikiwa kati ya "All Centres" na kazi za kituo kimoja.
- **Plan:** "My Approvals" worklist (pending requisitions, bill adjustments, transfer/discharge requests, shift verifications) kwenye dashboard; badge ya pending kwenye sidebar Finance/Operations; one-click approve/deny yenye confirm na note.

### 4.3 Program Manager (`program_manager`) — Global, HQ
- **Anahitaji:** ufuatiliaji wa programu (sessions, ITP, roll-call, behavior, psychology overview), usimamizi wa wahudumu/program, ripoti za programu.
- **Matatizo:** canWriteDailyOps + canAccessPsychologistWorkspace; anaona "Psychology" na "Sessions/House Ops" lakini muundo wa navigation unamfanya awe kama supervisor; ITP missing list ipo dashboard lakini haina bulk actions; reports za program zimechanganyika kwenye hub kubwa.
- **Plan:** Program worklist (missing ITPs, high-risk, sessions leo, roll-call compliance); daily/weekly program report shortcuts; capacity ya kuona kituo kimoja kwa wakati mmoja kwa default.

### 4.4 Assistant Manager (`assistant_manager`) — Global, HQ
- **Anahitaji:** admissions/reception, billing, kitchen, operations, approvals (requisitions endorsement?), supervision ya vituo.
- **Matatizo:** role inaonekana kama Manager mdogo lakini haina approvals zote (canApproveRequisition false, canApproveBillingAdjustments false) — UI inaweza kuonyesha buttons zisizofanya kazi au kuzificha; dashboard ina data sawa na Manager lakini bila contextual help.
- **Plan:** Role capability matrix ionekane kwenye Staff & Roles UI; UI ijizuie buttons zisizoruhusiwa (isifanye kuonekana kisha kukataa kwa 403); worklist ya kazi zake (admissions pending, endosements, kitchen/ops compliance).

### 4.5 Accountant (`accountant`) — Global, HQ, Finance only
- **Anahitaji:** Billing, Tariffs/Shifts, Requisitions/Expenses, Reports za fedha, clients (kwa billing context tu), zero clinical clutter.
- **Matatizo:** anaona Clients register (inamruhusu kuona clinical fields? `canViewClinicalRecords` false lakini clients list ina substance na stage); Billing ina nested scroll na hakuna aging; Expenses ina buttons za endorse; Reports hub ina ripoti za clinical ambazo hazimhusu — zinaonekana locked? Au zinampeleka 403? (has access restrictions kwenye parent reports tu); Login demo nayo inaonyesha "Accountant Faraja N.".
- **Plan:** Finance workspace: Dashboard (collections, arrears aging, cash float, pending retirements) + Billing + Tariffs + Requisitions + Finance Reports pekee. Clients list iwe `clients?view=billing` yenye columns za billing tu. Ripoti zisizomhusu zisifichwe kwa 403 bali ziondolewe kwenye catalogue yake (role-aware catalogue).

### 4.6 Head Supervisor (`head_supervisor`) — Single centre (default KIG-ME / centre husika)
- **Anahitaji:** kila kitu cha kituo chake: intake/admissions, roll-call, sessions, incidents, visitors, handover, kitchen supervision, inventory, maintenance, requisitions, billing ya kituo, staff wa kituo, reports.
- **Matatizo:** anaweza kuona dashibodi ya kituo kimoja (nzuri), lakini amekutana na **403 plain page** akijaribu kufungua client wa kituo kingine (kwa link/URL); sidebar ina "Finance" na "Stock & Ops" na "House Ops" nyingi (kazi nyingi kwa mtu mmoja); roll-call ndefu; approvals (endorse requisition) ziko Expenses; canApproveBillingAdjustments false lakini anaona Billing.
- **Plan:** Centre Commander workspace: dashboard ya kituo (compliance, roll-call pending, low stock, overdue requisitions, cash shift status, alerts); navigation yenye modules zote za kituo; 403 friendly yenye maelezo na link ya kituo chake; shortcuts za kazi za kila siku (Morning Roll Call, Log Meal, Shift Close).

### 4.7 Assistant Supervisor (`assistant_supervisor`) — Single centre
- **Anahitaji:** msaada wa operations (roll-call, sessions, incidents, visitors, handover, kitchen), intake/admissions, inventory, maintenance, requisitions.
- **Matatizo:** hana billing (canManageBilling false) lakini roles mingine ya supervisor ina; UI inapaswa kuficha billing/modules zisizohusika; kaonekana kama Head Supervisor mdogo kwenye UI (labels sawa); anahitaji msaada wa kuingiza data kwa haraka (tablets).
- **Plan:** Operations-focused workspace; mobile-first kwa Roll Call/Visitors/Incidents; hide Finance/Admin; “My Shift” tasks list.

### 4.8 Cook (`cook`) — Single centre
- **Anahitaji:** Meals (3 kwa siku), Kitchen inventory (Kitchen & Food pekee), Requisitions/Expenses za kitchen, dashboard ya Kiswahili "Kazi Zangu".
- **Matatizo:** server-side scoping ipo nzuri (`InventoryAndKitchenController` inaruhusu Cook `kitchen_food` pekee, na kuzuia store nyingine kwa 403 — lakini 403 hiyo ni page mbaya ya Laravel default); `/kitchen/meals` na dashboard ya Kiswahili zina nafasi nyeupe kubwa chini; inventory rows zinaonyesha "Beans (Maharage)" (jina la Kiingereza + Kiswahili); sidebar/mobile nav zina Meals/Inventory/Expenses; hakuna confirm ya ku-log meal mara mbili; hakuna offline draft kwa jikoni.
- **Plan:** Role-scoped inventory query (Cook = kitchen_food only; server-side, sio link tu); simpler "Meal Card" kwa kila mlo (Breakfast/Lunch/Dinner) yenye status kubwa; low-stock alert kwenye dashboard; hide Maintenance/Warehouse nyingine; offline-friendly meal logging.

### 4.9 Doctor (`doctor`) — Multi centre
- **Anahitaji:** OPD queue, active residents, consultation notes, prescriptions, labs, review/clear OPD, ITP/assessments.
- **Matatizo:** queue scroll ndefu na max-h; hakuna allergy/interaction warning; consultation form inaweza kuwa inline kwenye page ndefu; OPD vs Resident contexts zinaweza kuchanganyika; navigation inaonyesha "Clinical" tu (sidebar Clinical) lakini sub-tabs zilikuwa zinajirudia (imeondolewa); mobile consultation form haitotoshi.
- **Plan:** Doctor cockpit: left queue (search/risk badge), right consultation workspace (sticky patient header + risk/allergy banner); drawer/modal ya consultation kwa mobile; prescription form yenye drug allergy check; draft autosave; "Clear OPD" confirm.

### 4.10 Nurse (`nurse`) — Multi centre
- **Anahitaji:** vitals, MAR, prescriptions schedule, inventory ya pharmacy, handover.
- **Matatizo:** Nursing & MAR page ndefu 2907px; MAR rounds zinaweza kuchanganyika kwa wingi wa wateja; hakuna "Due Now" queue; vitals form iko kwenye page; pharmacy low-stock/expiry alerts hazionekani kwenye MAR; mobile tables hazifai.
- **Plan:** Nurse station: "Due Now" worklist (medication due, vitals due) + residents list; MAR round mode (radio/kubofya) yenye time slot; medicine administration confirmation + reason kwa missed/refused; vitals drawer; expiry alert kwenye header; mobile-first rounds.

### 4.11 Psychologist (`psychologist`) — Multi centre
- **Anahitaji:** caseload, sessions, PIMIFO assessments, ITP, confidential notes, high-risk follow-up.
- **Matatizo:** empty state nyeupe; queue max-h scroll; confidentiality notes gating inahitaji uthibitisho; risk alerts hazionekani kwenye caseload; hakuna session scheduler/reminder; notes form inaweza kuwa ndefu.
- **Plan:** Caseload dashboard (high risk, sessions due, assessments due, missing ITPs); session drawer yenye templates; locked confidential section yenye explicit access; history timeline; calendar/reminders.

### 4.12 Counsellor (`counsellor`) — Multi centre
- **Anahitaji:** sessions, AA/NA & roll, behavior, assessments, clients, reports (program).
- **Matatizo:** role inaonekana kama Psychologist mdogo kwenye UI; canWriteDailyOps true (sessions/roll-call) lakini hana clinical doctor/nurse; labels "Counsellor" vs "Psychologist" zinabadilika kwenye nav (`$isCounsellorRole`), mara nyingine inaitwa Psychologist kwenye headings (Psychologist/Clinical workspace title ni "Psychology" kwa wote); hakuna program-focused dashboard.
- **Plan:** Counsellor workspace = "Recovery & Sessions": sessions log, roll-call/behavior, caseload, PIMIFO (non-confidential), reports; title ya page iitwe "Recovery & Counselling" au role-specific; hide confidential psych notes.

---

## 5. Mapungufu ya Kimuundo (System-Wide, sio Page Moja)

1. **Data Quality & Demo Contamination**: seeder/demo data iko kwenye DB halisi; hakuna environment beacon. **Rule:** production seed ni roles + centres + tariffs pekee; demo data ina `is_demo` flag au database tofauti; test data haipatikani production; validation ya field (guardian name/phone, invoice items, alerts) kwenye backend.
2. **Error Handling UX**: Laravel default pages; validation errors ni banner moja tu juu (haielekezi field). **Rule:** errors zote ziende kwenye design system; 4xx/5xx pages custom; 419 handler.
3. **Authorization UX**: role isiyoruhusiwa inagonga 403 (au button haipo). **Rule:** UI isionyeshe action isiyoruhusiwa; kama 403 inatokea kwa URL, onyesha page rafiki yenye maelezo ya role/centre + link; kila policy ijaribiwe na test ya role.
4. **Navigation & IA**: modules zimegawanyika kwa role lakini labels hazilingani na pages; hakuna breadcrumb; hakuna global search ya all entities (client, staff, requisition, invoice). **Rule:** IA rasmi (module → sub pages), breadcrumbs, global omni-search (CMD+K) inayoheshimu role scope.
5. **Role Permission Matrix**: `UserRole` ina methods nyingi; UI na routes zinaweza kutofautiana. **Rule:** central Policy/Gate moja kwa kila action; matrix ya role × permission ionekani kwenye Staff & Roles; test coverage kwa kila role kwenye critical routes.
6. **Clinical Safety Gaps**: hakuna allergy banner, drug interaction check, risk indicator kwenye queues, expiry alerts kwenye nursing, confirmation ya "Mark All Present", locked roll-call inaonekana active. **Rule:** clinical safety checklist lazima ipite kwa kila release; "never do harm" UI review.
7. **Data Integrity / Idempotency**: invoice duplicates, double-submit risks (payments, roll call, meals, admissions), no optimistic locking. **Rule:** idempotency keys, unique constraints, DB transactions, audit log, confirm dialogs; tests za duplicate submission.
8. **Performance & Scalability**: pages 4700px, 86+ rows kwenye DOM, N+1 risks, hakuna pagination. **Rule:** pagination default 25 (had 100), eager loading lazima, server-side filtering/sorting, page size tests, DB indexes kwenye columns za filter/sort, caching kwa lookups.
9. **Offline/Low-bandwidth**: hakuna offline mode/draft kwa roll-call, meals, vitals — kituo kikiwa na mtandao hafifu kazi inakwama. **Rule:** localStorage draft + resume, retry queue kwa AJAX (baadaye), PWA shell (phase 4).
10. **Documentation & Training**: docs 01–07 ziko nzuri lakini UI haina contextual help; hakuna onboarding tour kwa role mpya; Kiswahili glossary haipo rasmi. **Rule:** in-app help chips kwa modules, training mode/demo environment, glossary ya maneno (Marejesho, Pungufu, Zamu, n.k.).
11. **Print/Export**: hakuna standard ya print; PDFs zina lugha mchanganyiko. **Rule:** template moja ya print, header/footer, preview, dispatch log.
12. **Design System Governance**: hakuna Storybook/component catalogue; hakuna lint ya classes; blade partials zina classes za `px-...` za ad-hoc. **Rule:** components lazima; PR review checklist ya design; hakuna ukurasa mpya bila kutumia components; tokens kwenye `tailwind.config`/CSS variables.

---

## 6. Sheria za Kusimamia (Governance Rules — "Sheria za System")

### 6.1 Sheria za Design & UX (kila PR/page)
1. **No Custom One-Offs:** page yoyote mpya lazima itumie `<x-page-header>`, `<x-table>`, `<x-drawer>`, `<x-badge>`, `<x-button>`, `<x-empty-state>`; classes za ad-hoc haziruhusiwi kwa elements hizi.
2. **One Primary Action per View:** kila page/row ina primary button moja tu; secondary kwenye menu.
3. **Zero Permanent Forms:** fomu zote za kuunda/kuhariri ziko drawer/modal; page inaonyesha data + button.
4. **ERP Density Rule:** kwenye desktop table rows 44–48px; mobile card list; hakuna page inayozidi sections 4 bila tabs.
5. **Sticky Rule:** jedwali refu lina sticky thead; fomu ndefu zina sticky footer; header ya mgonjwa iko sticky.
6. **State Rule:** kila data view ina loading, empty, error, na success states.
7. **Accessibility Gate:** WCAG AA contrast, focus-visible, 36/44px targets, aria-labels, semantic tables; `npm run a11y` (au axe check) lazima ipite kwenye CI.
8. **Bilingual Gate:** hakuna string ngumu (hardcoded) kwenye blade; kila key ipo EN na SW; UI review ya Kiswahili kabla ya release.
9. **Format Rule:** tarehe `d M Y`, muda `H:i`, fedha `TZS 1,234,567`, namba `1,234`; code/mono kwa IDs pekee.
10. **Mobile Gate:** kila page inajaribiwa kwenye 390px, 768px, 1024px, 1440px; bottom nav/table/modal zinafanya kazi; safe-area.
11. **Clinical Safety Gate:** risk/allergy/expiry alerts zinaonekana kwenye header/worklist; confirmations kwa vitendo vya hatari (discharge, transfer, roll-call lock/override, stock issue, payments, invoice generation).
12. **Performance Gate:** page <2s kwenye data ya 500+ rows (local), pagination na eager loading; no N+1 (Laravel Debugbar/Telescope check).

### 6.2 Sheria za Data & Usalama
13. **Environment Separation:** demo/seed data haipo production; `APP_DEBUG=false`; quick login imezimwa production (`APP_ENV !== local`).
14. **Least Privilege:** role inaona tu data/modules zinazohusiana na kazi yake; centre scoping ni server-side kwenye kila query; Cook/Accountant hawaoni clinical records kamwe.
15. **Audit Everything:** vitendo vya kuunda/kubadilisha/kufuta (payments, admissions, discharge, transfers, invoices, stock, settings, staff, roles) vinaandikwa kwenye `audit_logs` na vinaonekana kwenye UI.
16. **Soft Deletes & Reversals:** hakuna kufuta kwa hard delete data ya kliniki/fedha; marekebisho ni kwa reversal entry yenye audit trail.
17. **Consent & Privacy:** parent reports zinatumwa kwa guardian aliyeruhusiwa tu; psych notes zina lock ya role; kila dispatch inaogwa.
18. **Backup & Recovery:** backup ya kila siku ya DB + files; restoration drill robo mwaka; RPO ≤24h, RTO ≤4h (kwa phase 3).

### 6.3 Sheria za Uchambuzi na Uboreshaji (System Smarter)
19. **Monthly UX Review:** kila mwezi, angalia metrics: time-to-complete roll-call, time-to-admit, time-to-prescribe, error/403 rate, pages zenye bounce, support tickets; fix top 3.
20. **Role Playtesting:** kila release, mtu mmoja afanye kazi halisi kama Cook, Nurse, Head Supervisor kwenye tablet — checklist ya clicks.
21. **Bug Triage:** kila bug inapewa page, role, severity (P0–P3), na acceptance criteria; P0 inarekebishwa ndani ya siku 1–2.
22. **Change Log & Docs:** kila release ina update `docs/` na release notes; sheria hii inadumisha "system kubwa" bila kuchanganyikiwa.
23. **Scalability Review (quarterly):** index review, query performance, storage ya files, backup size, role/modules expansion (pharmacy, HR, SMS, offline).

---

## 7. Mpango wa Utekelezaji (Phased Roadmap)

### Phase 0 — Haraka / Trust & Safety (Siku 1–3)
- Custom error pages 403/404/419/500 (layout + SW/EN + navigation).
- Zima Quick Role Access kwenye production; disable demo data kwenye production; clean sample alerts/invoice duplicates/names.
- Fix clinical safety blockers: risk badge kwenye queues za reception/doctor, allergy/alert banner kwenye client header, disable locked roll-call buttons, confirm dialogs kwa hatari (generate monthly, discharge, retire, stock issue, mark all present).
- Mobile safe-area + `pb-24` kwa bottom nav.
- **Acceptance:** hakuna page ya Laravel default; demo login haionekani production; clinical alert banners zinaonekana; tests zinapita.

### Phase 1 — Navigation, Tables & Core Workflows (Wiki 1–2)
- Design tokens + components za msingi (`button`, `badge`, `card`, `page-header`, `drawer`, `empty-state`, `table` wrapper, `stat-card`, `tabs`).
- IA cleanup: sidebar labels = page titles, breadcrumbs, active states, role workspaces.
- Tables: sticky thead, sort, pagination, mobile card mode kwa Clients, Inventory, Reception, Roll Call, Billing.
- Roll Call redesign: compact status control, sticky save bar, search/filter, lock disable, default present.
- Clients visual semantics; Inventory grouping + button hierarchy; Billing aging + list layout; Reports hub cleanup; Settings drawers + search.
- **Acceptance:** kila page kuu inatumia components; mobile usable; roll-call inaweza kukamilishwa kwenye tablet kwa dakika <3; hakuna mixed languages kwenye top 20 pages.

### Phase 2 — Clinical & Finance Depth (Wiki 3–4)
- Doctor cockpit (risk/allergy, prescription safety, draft autosave); Nurse station (due now, MAR rounds, expiry alerts); Psychology caseload & confidential lock; Counsellor workspace.
- Billing workflow: confirm generate monthly, aging filters, invoice grouping, approval inbox; Expenses stepper; Maintenance asset drawer + photo preview.
- Settings: lookup drawer, centre/bed matrix, policy labels; Staff & Roles capability matrix + role-aware drawer; Audit log filters/diff.
- **Acceptance:** role playtests zimefanyika kwa kila role; clinical safety checklist imepita; refund/invoice duplicate tests.

### Phase 3 — ERP Scale & Smartness (Mwezi 2–3)
- Global omni-search (CMD+K) + notification center.
- Approvals inbox kwa Manager/TopDirector; role dashboards zilizopangwa (max 4 sections).
- Reports: date/centre filters, preview modal kwa parent report, print templates, role-aware catalogue, CSV loading/empty.
- Offline draft kwa roll-call/meals/vitals; PWA installable shell; performance budgets & indexes; pagination everywhere; skeleton loading.
- In-app help + training mode + glossary; design documentation/Storybook-like catalogue.
- **Acceptance:** KPI za utendaji zimefikiwa; hakuna page >2s kwa data kubwa; roll-call offline draft inafanya kazi.

### Phase 4 — Future Modules (Baada ya Mwezi 3)
- Pharmacy module (dispensing, stock linkage, expiry), lab module, appointments/calendar, HR/payroll (staff shifts), SMS/WhatsApp reminders, offline sync, advanced analytics dashboard, multi-language completion, dark mode (kama inahitajika), API/mobile app integration.

---

## 8. Viwango vya Kufanikiwa (Acceptance KPIs)
| KPI | Lengo |
|---|---|
| Idadi ya clicks kwa admission mpya | ≤ 6 clicks hadi kwenye summary; ≤ 2 dakika kukamilisha |
| Roll Call ya wateja 86 | Kukamilisha na kuhifadhi ≤ 3 dakika kwenye tablet |
| Time kufungua page ya list (500 rows) | ≤ 1.5s local, pagination inafanya kazi |
| Pages zenye 403/404 default | 0 |
| Mixed SW/EN strings kwenye top 20 pages | 0 |
| WCAG AA violations kwenye axe (critical/serious) | 0 |
| Mobile usability (390/768) kwa pages kuu | 100% zina card layout/sticky actions |
| Duplicate submission bugs | 0 (idempotency + loading) |
| Clinical safety: risk/allergy/expiry alerts | 100% kwenye worklists/headers |
| Test suite | 29+ tests zinapita; tests mpya kwa roles/route guards |

---

## 9. Risk Register & Change Management
| Risk | Athari | Kupunguza |
|---|---|---|
| Kurekebisha UI kuvunja tests/roles | High | Feature tests kwa kila role; rollout kwa phase; staging kwanza |
| Data demo kuchanganyika na production | High | Environment separation + seed rules + backup kabla ya clean |
| Scope creep (modules nyingi kwa mara moja) | Medium | Phase gates; kila phase ina acceptance criteria |
| Upinzani wa watumiaji kwa mabadiliko | Medium | Training mode, role playtests, release notes za Kiswahili, champions kwa kila kituo |
| Performance regression kwa pagination/refactor | Medium | Performance gate, Telescope check, benchmarks |
| Kupoteza kumbukumbu/audit kwa clean data | High | Backup + audit log preserved; clean kwa script yenye report |

**Change Control:** kila mabadiliko yanaandikwa kwenye `docs/09-RELEASE-LOG.md` (au release notes) yenye: tarehe, page/role, tatizo, fix, tests, mwenye kuthibitisha.

---

## 10. Viambatanisho

### A. Page Inventory (35 views → 25+ routes)
`/login`, `/dashboard`, `/reception`, `/admissions/create`, `/clients`, `/clients/{id}` (tabs 10 + drawers), `/clinical/doctor`, `/clinical/nurse`, `/clinical/psychologist`, `/operations/roll-call`, `/operations/sessions`, `/operations/incidents`, `/operations/visitors`, `/operations/handover`, `/billing`, `/billing/tariffs`, `/billing/payments/{id}/receipt`, `/requisitions`, `/inventory`, `/kitchen/meals`, `/maintenance`, `/reports`, `/reports/{code}`, `/reports/parent/{client}`, `/reports/client/{client}/statement`, `/reports/admission/{admission}/intake-sheet`, `/reports/admission/{admission}/clearance-cert`, `/reports/{code}/csv`, `/settings`, `/admin/users`, `/admin/audit-logs`, error pages 403/404/419/500.

### B. Role × Module Matrix (muhtasari)
| Role | Scope | Modules kuu |
|---|---|---|
| Top Director | Global | Dashboard, Clients, Clinical (all), Ops, Billing, Inventory, Kitchen, Maintenance, Requisitions, Reports, Admin |
| Manager | Global | Dashboard, Clients, Clinical oversight, Ops, Billing, Inventory, Kitchen, Maintenance, Requisitions, Reports, Admin |
| Program Manager | Global | Dashboard, Clients, Ops, Psychology/Program, Reports |
| Assistant Manager | Global | Dashboard, Reception/Admissions, Clients, Ops, Billing, Kitchen, Inventory, Maintenance, Requisitions, Reports |
| Accountant | Global | Dashboard, Clients (billing), Billing, Tariffs, Requisitions, Finance Reports |
| Head Supervisor | Single | Centre dashboard, Reception/Admissions, Clients, Ops, Billing, Inventory, Kitchen, Maintenance, Requisitions, Centre Reports |
| Assistant Supervisor | Single | Centre dashboard, Reception/Admissions, Clients, Ops, Inventory, Kitchen, Maintenance, Requisitions |
| Cook | Single | Dashboard (Kazi Zangu), Meals, Kitchen Inventory, Expenses |
| Doctor | Multi | Dashboard, Clients, OPD queue, Consultations, Prescriptions, Labs, ITP/Assessments |
| Nurse | Multi | Dashboard, Clients, Vitals, MAR, Pharmacy inventory, Handover |
| Psychologist | Multi | Dashboard, Clients, Caseload, Sessions, PIMIFO, Confidential notes |
| Counsellor | Multi | Dashboard, Clients, Sessions/AA-NA, Roll Call/Behavior, PIMIFO, Reports |

### C. Page QA Checklist (kila page kabla ya release)
- [ ] Layout inafanya kazi 390/768/1024/1440px; hakuna horizontal overflow isipokuwa table yenye scroll cue.
- [ ] Header ina title, subtitle/context, primary action moja; breadcrumb ipo.
- [ ] Hakuna fomu ya kudumu kwenye page; drawers zina sticky footer/focus trap/ESC.
- [ ] Table ina sticky header, sort, pagination, empty state, loading state; mobile card mode.
- [ ] Rangi zina maana (semantic); badges/tone consistent; hakuna ALL CAPS isiyo ya lazima.
- [ ] Contrast ≥4.5:1; focus-visible; aria-labels; tap targets ≥36/44px.
- [ ] Strings zote EN/SW; tarehe `d M Y`; fedha `TZS 1,234,567`.
- [ ] Vitendo vya hatari vina confirm + loading + audit log; double submit imezuiwa.
- [ ] Role isiyoruhusiwa haioni action; 403/404 ni custom pages.
- [ ] Page ina <2s load kwa data kubwa; hakuna N+1.

---

**Mwisho wa hati.** Hati hii ni rasimu ya kufanyiwa kazi; kila mabadiliko yafuatwe na update ya sehemu husika, release log, na acceptance criteria.
