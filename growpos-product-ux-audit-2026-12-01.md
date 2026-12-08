# GrowPOS — Product & UX Audit

**Status:** proposed findings for product/design review; no product code or business behavior changed.  
**Audit date:** 1 December 2026.  
**Scope:** authenticated GrowPOS, POS, onboarding/catalog, dashboard and major operational areas represented in the application.  
**Evidence:** live Safari at http://127.0.0.1:8000 (owner demo account, Kedai Senja Demo; desktop viewport about 1468×922), accessibility tree/screenshots, plus route/view/theme inspection. Browser tasks: dashboard, POS readiness, search with no match, setup recovery, item detail dialog, and empty required-field validation. No order, catalog record, shift, refund, import, or payment was committed. Other modules were mapped from route/navigation/view source, not individually tested in browser. Responsive/mobile behavior is unverified.

## 1. Executive summary

GrowPOS has a capable operational foundation: a role-gated multi-module POS, a focused cashier surface, business-type-aware catalog setup, offline queue concepts, and a visual system encoded in Tailwind. The tested “search menu → recover to setup” path is direct, and the catalog form explains that name and price are enough to start.

The main experience risk is breadth. Sales, customers/bon, promotions, shifts, QRIS review, catalog, stock, purchases, suppliers, kitchen, service jobs, cash, finance, reports and AI appear across a long back-office navigation. This is powerful but increases scanning cost and leaves overlapping concepts such as “Transaksi”, “Riwayat transaksi”, “Kas & Pengeluaran” and “Keuangan & Dompet Toko”. The dashboard offers useful operational signals, but its zero-data state is quiet and several empty metrics do not resolve to one obvious next action.

### Recommended priorities

1. Replace browser-native English validation with inline Indonesian errors and clear recovery.
2. Make onboarding role- and business-type-aware, with a prominent next action and clear distinction between sample and live catalog data.
3. Group navigation around user jobs and clarify destinations while preserving role and feature gates.
4. Make POS loading, empty, cart, pending, success and offline-queued states unmistakable and accessible.
5. Validate responsive and keyboard/screen-reader flows before calling core checkout complete.

## 2. Product experience

### Roles and primary jobs

| Role | Primary job | Outcome | Access constraints to preserve |
|---|---|---|---|
| Owner / tenant admin | Set up business, catalog and staff; review performance and money | Open for business and understand daily operations | Tenant/profile/billing/employee actions are admin-gated; finance has its own permission |
| Manager | Maintain catalog, stock, suppliers, promos, reports and operations | Accurate records and resolved exceptions | Manager middleware gates catalog, inventory, reports and related routes |
| Cashier | Complete sales, accept payment, manage shift and recover connectivity | Accurate sale with clear paid/pending status | Separate cashier shell and authorized order/cash/shift actions |
| Kitchen / service operator | Progress work from orders | Know what to prepare or service next | Kitchen/service routes are separate operational tasks |
| Platform admin | Review tenant withdrawals | Resolve platform finance operations | Platform-admin-only console |

Likely business objective: make daily selling and business operations reliable, with less transaction friction and fewer inventory/payment errors. This is inferred from the implemented feature set; customer research and analytics were not supplied.

### Strengths observed

- POS keeps search, categories, product tiles, order summary and payment actions in one workspace.
- Item detail supports quantity, add-ons and notes.
- An empty search offers a direct “Siapkan atau impor menu” recovery path; tested successfully.
- Catalog creation progressively discloses advanced settings and explains the minimum required information.
- Setup includes manual entry, spreadsheet import, business-type samples and configuration links.
- Tailwind defines brand colors, typography, spacing, radii, breakpoints and reduced-motion behavior.
- POS header exposes online/offline, session and queue signals.

### Product-level risks

- Setup presents multiple ways to populate a catalog, but sample items become real catalog records. The warning exists; the action itself could make that consequence clearer.
- The owner/manager IA presents many destinations as peers while cashier work benefits from a focused workflow.
- Retail, food, service, bon, stock, QRIS and kitchen introduce distinct terminology; labels and setup defaults should adapt to business type while preserving shared concepts.
- No user research or analytics was provided, so frequency, abandonment and task success cannot be quantified.

## 3. Audit findings

Severity: P0 blocks or risks core task; P1 materially increases friction/error likelihood; P2 consistency/discoverability cost; P3 polish. Confidence describes evidence strength.

| ID | Severity | Confidence | Evidence and impact | Recommendation |
|---|---|---|---|---|
| F1 | P1 | High | Live catalog form with blank required field displayed Safari’s English “Fill out this field” bubble while the UI was Indonesian. | Use localized, application-owned inline validation; associate message to field, preserve input, focus first invalid field and announce errors. |
| F2 | P1 | Medium | Back-office navigation has many grouped destinations and concepts that overlap: transactions, customers/bon, cash, QRIS settlement and reports. | Group around jobs: Jualan, Kelola usaha, Uang, Laporan. Clarify names and validate with role-based findability tasks. Keep existing gates. |
| F3 | P1 | Medium | Setup sample action “Tambahkan 4 contoh” creates real catalog records. Supporting warning says examples become real catalog. | Preview sample records and state that prices/items become live before confirming; keep manual/import choices available. |
| F4 | P1 | Medium | Dashboard showed no-issue copy plus several separate no-transaction/no-payment empty states with no dominant next action. | Consolidate the first-use empty state and surface one relevant action such as tambah menu, buka shift or mulai penjualan. |
| F5 | P1 | Medium | POS dynamic content looked blank on the first immediate render and appeared after refresh. This may be a transient hydration timing issue, not a confirmed defect. | Verify cold-load skeleton, timeout/error recovery and duplicate-safe retry; measure time to usable. |
| F6 | P1 | High | Item dialog’s accessibility name was generic (“Detail kasir”) while its content varied by selected item/task. | Use a dynamic title via aria-labelledby; verify initial focus, containment, Escape behavior and focus return. |
| F7 | P1 | Medium | POS shows “Antrean 0”; pending versus completed transactions are financially consequential and require interpretation. | Use plain language for sync state, show count/last attempt/retry result and announce transitions without excessive live updates. |
| F8 | P2 | High | No-result query showed “Tidak ada menu yang cocok” and a useful recovery link. Whether query/filter survives navigation was not tested. | Preserve context, provide clear-search action and distinguish empty catalog from no matching result. |
| F9 | P2 | Medium | Item detail showed quantity, add-ons and note; visual dialog was clear, but keyboard and required-choice behavior were not tested. | Mark optional/required choices, show price deltas and resulting total, support touch/keyboard and avoid silent loss on close. |
| F10 | P2 | Medium | Dashboard freshness text is supporting copy (“diperbarui saat dimuat”). | Show a readable last-updated timestamp and stale/offline state when relevant. |
| F11 | P2 | Medium | App shell has main content landmark but no visible-on-focus skip link in inspected layout; landing page does have one. | Add “Lewati ke konten utama” and preserve focus after Turbo page changes. |
| F12 | P2 | Low | Wide desktop screenshot appeared to constrain dashboard content with large side gutters; screenshot alone is insufficient to call this a defect. | Check actual content density at target desktop widths and tune max width/grid from that evidence. |
| F13 | P2 | Low | POS source hints horizontal swiping of top actions below 901px. Actual mobile was not tested. | Test 360/390/768px; keep primary actions visible and use labeled overflow if swiping hides features. |
| F14 | P2 | Medium | Sidebar disclosure groups are nested; collapsed keyboard navigation and all role states were not audited. | Verify expanded/current states, visible active child, accessible icon-only labels and predictable focus order. |
| F15 | P2 | Medium | Reports explain paid-sale and bon metric definitions; equivalent definitions should be consistent across dashboard, reports and exports. | Reuse clear definitions for gross/net, bon, returns and payment-date semantics. |
| F16 | P3 | Medium | Brand tokens are coherent, but POS defines local visual overrides. | Document POS-specific semantic tokens and map values to shared design tokens to prevent drift. |

## 4. Existing user flow mapping

These flows combine browser-observed and route/view-mapped behavior. Source-mapped steps need runtime validation.

### Search missing menu item → setup recovery (observed)

POS → search with no match → “Tidak ada menu yang cocok” → “Siapkan atau impor menu” → getting-started → manual entry / import / sample / configure options.

Recovery destination is relevant and direct. Verify query context retention and return-to-POS behavior. Sample records are live data.

### Add item to cart (observed through item detail; no order committed)

POS → choose category/search product → item detail → quantity/add-ons/note → add to order → order summary → continue payment.

Test opened the detail dialog with quantity, two add-ons and note. Escape closed it and cart stayed at zero. Add-to-cart and payment were not submitted.

### New business / first sale (source-mapped, partially observed)

Sign-in/email verification → create/select business → getting-started → populate catalog → configure variants/options if needed → POS → shift/session decision → cart → payment → paid / awaiting confirmation / bon / offline queue.

Actual gates depend on tenant, subscription, role, business type, shift and payment setup. Preserve current permission and business rules.

### Daily owner/manager review (source-mapped)

Dashboard → review alerts, sales, transactions and incoming payments → order/inventory/cash/report detail → resolve stock, reconcile payment, record expense or export.

### Cashier sale and recovery (source-mapped; status cues observed)

Open POS → check connectivity/session/queue → search/select item → configure line → cart → customer/bon if available → cash/QRIS/manual transfer/other enabled method → paid OR pending review OR queued offline → receipt/detail → next sale.

Payment pending, failure, timeout, cancellation, retry and duplicate prevention need runtime verification.

## 5. Proposed improved user flows

Proposals only; these preserve the current feature set, rules and permission gates.

### First value onboarding

Create/select business → confirm business type only if unknown → choose add first item/import/preview sample → validate with row-level errors and preserve data → review catalog summary → confirm write/import → optional variants/payment/shift checklist → enter POS with readiness status and next step.

Make optional setup skippable, disclose what can be completed later and do not label the business ready if a required prerequisite is missing.

### Fast repeat sale

POS ready state → search/barcode or favorite/category → add directly only when no required choices remain → select required modifiers when present → cart line shows item/options/quantity/price → payment CTA names next step and total → select method → confirm amount/balance → explicit paid, pending, bon or queued result with receipt and next-sale action.

Pending must never be presented as paid. Retries should be tied to the same order where safe and communicate duplicate-safe outcome.

### Recover a no-result search

Show query and active category → clear search/switch category → secondary link to add/import catalog → open setup in separate task context → return to POS with safe prior context → after save offer “Kembali ke kasir”.

### Resolve an operational exception

Dashboard exception with impact, affected record and timestamp → one action opens filtered destination → resolve with before/after values → confirmation and audit trail → return to dashboard with updated status.

### Proposed mobile cashier structure (unverified)

Top bar with connection/session/overflow → searchable catalog/category chips → persistent order total and “Lihat pesanan” action → full-screen order review → payment → clear completion. Validate against real mobile devices before adopting.

## 6. Proposed information architecture

Re-group labels/destinations only after verifying role access. Do not change routes or permission rules as part of this proposal.

| Group | Destinations |
|---|---|
| Ringkasan | Dashboard |
| Jualan | Kasir, Riwayat transaksi, Pelanggan & bon, Promo, Shift kasir, Verifikasi pembayaran |
| Kelola usaha | Katalog (Produk/Menu, Kategori, Varian/tambahan/resep); Persediaan (Stok, Mutasi, Pembelian, Pemasok, Hitung stok); Dapur; Pengerjaan jasa |
| Uang | Kas & pengeluaran; Saldo QRIS & pencairan; Penarikan dana |
| Laporan | Laporan penjualan; Unduhan laporan; Analisis AI |
| Pengaturan & bantuan | Profil/bisnis/workspace, karyawan, paket/tagihan, aktivitas, bantuan |
| Konsol platform | Platform-only withdrawal review |

Reasoning: the groups reflect user jobs; keep the existing separate cashier shell and hide unauthorized/plan-restricted items as today. Use “Katalog” as stable parent label and business-specific “Menu” or “Produk” within it. Distinguish transaction list from cash ledger and settlement. Confirm whether “Periksa QRIS” handles payment methods beyond QRIS before renaming it “Verifikasi pembayaran”.

## 7. Page-by-page recommendations

Status: **Observed** means inspected in browser; **Mapped** means route/view inspected, runtime still unverified.

| Page | Status | Recommendations |
|---|---|---|
| Dashboard | Observed | Prioritize actionable exceptions; make empty metrics explain period and next action; show freshness; align metric definitions; validate width on desktop. |
| POS | Observed | Explicit loading/error states; improve queue language; keep key actions discoverable at narrow widths; validate offline, touch and keyboard; separate paid/pending clearly. |
| Item detail | Observed | Specific dialog title; required/optional markers; price deltas and updated total; retain choices appropriately; restore focus. |
| Search empty state | Observed | Preserve search/filter across recovery; provide clear action; distinguish empty catalog from no result. Existing setup link is useful. |
| Getting started | Observed | Make next step dominant; show required/optional; preview samples before writing; explain import limits and row-level recovery; offer return-to-POS. |
| Catalog create | Observed | Replace native English bubble; mark required fields; preserve optional advanced settings; show save confirmation and recovery destination. |
| Product list/edit | Mapped | Standardize Produk/Menu labels; responsive table/card behavior; explicit stock state; specific reversible delete confirmation. |
| Categories and variants | Mapped | Explain category vs sale modifier vs recipe; preview effects on one item; avoid conflating organization and pricing choices. |
| Orders/detail/receipt | Mapped | Put payment state, amount due, method, timeline and receipt first; separate refund/cancel/bon collection; gate and explain irreversible actions. |
| Customers/bon | Mapped | Separate customer profile from receivable; show due balance/history; permit lookup without granting customer-management powers. |
| Inventory/history | Mapped | Show quantity/unit/threshold; adjustment reason and before/after; filterable stock movement history. |
| Purchases/suppliers/stocktake | Mapped | Distinguish draft/ordered/received/completed; show line-level discrepancies; confirm posting receipt because stock changes. |
| Cash/expenses/shifts | Mapped | Persistent active shift status; opening/expected closing amount; simple expense fields; explain close variance. |
| Finance/QRIS/withdrawal | Mapped | Separate available/pending/withdrawn; show settlement time and reconciliation; clear permission/eligibility state. |
| Reports/export/AI | Mapped | Shared date filters and metric definitions; export progress/expiry/recovery; identify AI insight source period and uncertainty. |
| Kitchen/service queue | Mapped | Prioritize age/urgency; touch-friendly status changes; empty/delayed/reconnect states; do not encode state by color alone. |
| Help/settings/profile/employees/billing | Mapped | Group by account/business/workspace; explain plan limits in context; clear save and unsaved-change feedback. |

## 8. UI, interaction and accessibility direction

- Preserve the green, warm-neutral and orange identity. Keep existing tokens as source of truth rather than introducing an unrelated style.
- Keep screens operational and scan-friendly. Reserve orange for warning/promotion and green for primary/positive state; use text/icon too.
- Use Plus Jakarta Sans for headings, Inter for body/UI, mono for aligned currency or identifiers where useful.
- Keep 4px spacing rhythm, 6/10/16px radii and existing breakpoints as starting points. Verify actual contrast and rendered type sizes.
- Motion should clarify continuity, loading or status; honor reduced-motion preference and avoid decorative checkout animation.
- Add skip link to app shell; update page title and focus after Turbo navigation.
- Dialogs need task-specific accessible names, managed focus, Escape semantics and touch/keyboard close.
- Announce errors and meaningful payment/queue transitions; do not announce every changing counter.
- Localize field errors, preserve input, summarize multiple errors and link summary to fields.
- Verify 44px touch controls where practical, keyboard-only tasks, zoom/reflow and screen-reader use.

## 9. Established product patterns reviewed

- Square POS item details allow variation/modifier/quantity/note configuration and can skip customization only when no choice is required. This supports GrowPOS’s item dialog and suggests only bypassing it when required decisions are resolved. [Square: Manage item details settings](https://squareup.com/help/us/en/article/8634-customize-item-details-settings)
- GOV.UK form validation recommends field-level errors plus summary, specific recovery instructions and preserved entered values. This supports the localized catalog validation recommendation. [GOV.UK: Error message](https://design-system.service.gov.uk/components/error-message/) and [Validation pattern](https://design-system.service.gov.uk/patterns/validation/)
- Shopify POS guidance places checkout after adding items and makes local/external payment confirmation explicit. The relevant pattern is clear payment state and next action; GrowPOS payment rules remain authoritative. [Shopify POS: Accepting local payment methods](https://help.shopify.com/en/manual/sell-in-person/shopify-pos/payment-management/accepting-local-payments)

These are interaction references, not visual identities or business rules to copy.

## 10. Prioritized roadmap

No work below has been implemented.

| Stage | Scope | Outcome / dependency |
|---|---|---|
| 0 — Validate | Observe owner/cashier tasks on desktop/mobile; confirm metric definitions, sample policy, role/plan variants, payment/offline states; establish baseline. | Resolve low-confidence assumptions. |
| 1 — Core clarity | Localized validation; dialog naming/focus; skip link and Turbo focus/title; coherent loading/pending/paid/queued status. | Reduce errors without changing business rules. |
| 2 — First value | Onboarding next action; sample preview/confirmation; import errors/recovery; return to POS. | Improve time to first sale while keeping sample data transparent. |
| 3 — Navigation/dashboard | Re-group by job; clarify overlapping terms; improve exception-first empty dashboard and metric definitions. | Improve findability; requires role/permission review. |
| 4 — Responsive hardening | Test POS and tables at 360/390/768/1024/1440; refine touch, overflow, focus and safe areas. | Confirm supported cashier devices. |
| 5 — Operational recovery | Payment pending, QRIS reconciliation, offline queue, cancellation, bon collection, stock receipt and export failure journeys. | Improve recovery and avoid duplicate operations; coordinate providers. |

Suggested measures: time to first catalog item and completed sale; checkout task success; correction/void rate; payment-pending resolution time; offline duplicate rate; no-result recovery; catalog validation error rate; navigation findability; mobile task completion. Define privacy/retention before instrumentation.

## 11. UX acceptance criteria and testing scenarios

### Acceptance criteria

1. Required-field errors render in Indonesian beside the associated field; preserve entered data, focus first invalid control and announce error accessibly. No browser-native English bubble is needed.
2. Manual catalog creation/import works; row errors identify row and column; recoverable input is preserved; sample records are previewed and explicitly confirmed as live data.
3. POS cold load has visible loading and reaches usable catalog/cart or recoverable error; no indefinite blank area; retry cannot duplicate an order.
4. Item dialog title identifies item/task; required modifiers are explicit; total updates; close behavior does not silently add/discard unintended content; focus returns to trigger.
5. No-result state echoes query, allows clearing filters and setup recovery; return preserves safe context without duplicate lines.
6. Enabled payment methods result in distinct paid/pending/failed/cancelled states; pending is never represented as paid; retries and permissions are safe.
7. Offline queue explains pending sync, identity/amount, retry and result; reconnection does not duplicate order/charge.
8. Role-specific navigation exposes only authorized destinations; active route and parent state are clear; keyboard can navigate; skip link works; back/forward agrees with URL.
9. At 360, 390, 768, 1024 and 1440px, primary POS action is discoverable; no unintended page-level horizontal scroll; cart/filter/dialog work with touch and zoom.
10. Dashboard/report show period, freshness and metric definitions; empty states provide relevant next action; values agree with export/order definitions.
11. Reduced-motion removes nonessential transitions; focus is visible; status is not color-only; controls have accessible names; contrast and touch target size are verified against WCAG 2.2 AA.

### Testing scenarios

| Scenario | Setup and task | Verify |
|---|---|---|
| First sale, food business | Fresh tenant/admin, empty catalog; perform shortest setup and reach checkout | Next action, sample transparency, modifier rules and permission gates |
| Import recovery | Empty catalog, valid and malformed CSV/XLSX fixtures | Row/column errors, no silent partial import, preserved data and retry |
| No-result recovery | Catalog populated; search absent item, clear filters, open setup and return | Query state and no unintended duplicate item/order |
| Fast repeat checkout | Existing item with no required modifiers | Keyboard/touch add, correct total and sandbox receipt state |
| Modifier checkout | Item with required and optional modifiers | Missing-choice error, totals, note, close/Escape, focus, receipt/ticket |
| Pending QRIS/transfer | Provider sandbox | Pending/confirm/reject/timeout/retry; pending never paid; no duplicate |
| Offline queue | Controlled disconnect in test environment | Queue status, reconnect outcome and duplicate safety |
| Cashier role | Cashier account with active/inactive shift | Authorized actions only; understandable shift gate; no manager settings |
| Owner/manager IA | Owner, manager and restricted-plan accounts | Find catalog, stock, bon, cash, reports, QRIS; direct URL remains authorized |
| Keyboard and assistive tech | Safari/VoiceOver plus Chromium/NVDA or equivalent | Navigation, invalid forms, dialog focus, dynamic status and Turbo transitions |
| Responsive cashier | 360/390/768px in portrait/landscape | Add item, review order, see total, open payment, safe areas and visible actions |
| Dashboard/report consistency | Controlled sales, returns, bon and payment fixtures | Date-boundary behavior and matching metrics across dashboard, report and export |

## 12. Evidence limits and review decisions

- Live browser coverage: dashboard, POS ready state, no-result search, setup recovery, item dialog, catalog form validation. Screenshots were captured during the audit session but not exported as repository image assets.
- One owner demo account and desktop session were used; this was not a usability study and no conversion/time-saved claims are made.
- Mobile, keyboard-only completion, assistive technology, payment provider, offline sync, QRIS review, import errors and full permission matrix were not exercised live.
- Review before implementation: preferred IA labels; sample catalog preview/confirmation policy; target cashier device; onboarding checklist vs wizard; supported pending states by payment provider.
