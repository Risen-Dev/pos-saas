# GrowPOS Design System

**Purpose:** source-derived reference for the current GrowPOS interface and future UX review. Captures existing visual language and recommended usage; it does not authorize implementation or change business behavior. Derived from Tailwind theme, shared layouts, CSS/motion and inspected screens. No Stitch project was connected for this audit.

## Product context

GrowPOS is a multi-role point-of-sale and business operations app for small businesses. Owner/manager surfaces support setup, catalog, inventory, money and reports; cashier mode is focused on transactions; kitchen/service screens support work progression. Share the same identity while prioritizing current transaction state in cashier UI.

## Visual principles

1. Operational clarity: surface next action and current state before decoration.
2. Trust with money and stock: show amount, unit, status and before/after effects.
3. Progressive disclosure: keep minimum setup short; make advanced options discoverable.
4. Warm confidence: green anchors identity; warm neutrals calm dense screens; orange highlights attention.
5. Consistent semantics: pair state color with text or icon.

## Color tokens

| Token | Value | Use |
|---|---|---|
| primary-900 | #0B3D2E | Deep brand emphasis |
| primary-700 | #12664B | Strong navigation emphasis |
| primary-600 | #16805F | Primary action and active navigation |
| primary-500 | #1FA179 | Positive state and progress |
| primary-100 | #DCF3E9 | Soft selected/positive background |
| primary-50 | #F1FAF6 | Subtle selected background |
| accent-700 | #B45309 | Dark accent text when contrast is needed |
| accent-500 | #F0932B | Warning or promotional accent |
| accent-100 | #FDEBD3 | Soft warning/promo background |
| ink-900 | #1A2421 | Primary text |
| ink-700 | #465550 | Secondary text |
| ink-400 | #8B9994 | Placeholder/disabled; verify contrast before small text |
| surface-0 | #FFFFFF | Cards, dialogs and fields |
| surface-100 | #F7F9F8 | Page background |
| border-200 | #E3E9E6 | Dividers and borders |
| success | #1FA179 | Positive state with label/icon |
| warning | #F0932B | Attention/pending with label/icon |
| danger | #E24C4B | Error/destructive with label |
| info | #3B82C4 | Informational state with label |

Use green for the leading local action. Reserve orange for warning/promotion rather than a generic second primary. Check foreground/background contrast at rendered font sizes; tokens alone do not guarantee WCAG conformance.

## Typography

| Role | Family | Use |
|---|---|---|
| Headings | Plus Jakarta Sans, 600–700 | Page titles and short section headings |
| Body and controls | Inter, 400–600 | Labels, helper text, navigation and tables |
| Amounts/identifiers | IBM Plex Mono or JetBrains Mono | Currency totals and identifiers where alignment improves scanning |

Use Indonesian sentence case. Prefer explicit labels such as “Pembayaran menunggu konfirmasi” to status codes. Let long content wrap rather than clip.

## Layout and spacing

- Base spacing is 4px. Common steps: 4, 8, 12, 16, 20, 24, 32, 40, 48, 64px.
- Radius: 6px compact controls, 10px buttons/small cards, 16px major cards/dialogs, pill only for badges/tags/avatars.
- Shadows are restrained: small 0 1px 2px / 6%, medium 0 4px 12px / 8%, large 0 12px 32px / 12%. Separate dense data with spacing/borders first.
- Existing breakpoints: 360, 768, 1024 and 1440px. Validate real reflow at each.
- Existing max widths include 720px tablet, 1080px laptop, 1060px reading content and 1680px desktop. Choose width according to task density.
- Back office uses persistent navigation and independently scrollable content. POS should keep catalog, order and total related; narrow layouts must keep the next action discoverable.

## Component guidance

### Buttons

- Primary: one leading action per local context, green fill, white text, visible focus, clear disabled/busy state.
- Secondary: neutral surface and border with explicit action wording.
- Destructive: red treatment plus confirmation that states the effect.
- Aim for 44px minimum touch height for primary actions where practical.

### Forms

- Persistent visible labels; use hint text for format, consequence or useful context.
- Mark required/optional fields. Use Indonesian app-owned inline errors with accessible association and an error summary for multi-field forms.
- Preserve entered values after errors and focus the first invalid control.
- Label advanced settings clearly and preview what they include.
- Show saving, saved, failed and retry states; prevent double submit without trapping users indefinitely.

### Navigation

- Mark current route with active style and aria-current; disclose groups with aria-expanded and a connected control.
- Icon-only navigation requires accessible names and visible tooltips.
- Provide skip-to-main and maintain focus, URL and title across Turbo navigation.
- Existing roles, permissions and feature entitlements govern visibility; visual styling never overrides authorization.

### Tables, cards and empty states

- Keep column labels, units, currency, status and row actions clear. On small screens use a readable alternate layout or labeled horizontal-scroll region.
- Empty states say what is absent, the period/context and the next useful action.
- Loading preserves page structure and resolves to data or a recoverable error.
- Charts include text summary, date range, units and accessible alternative.

### Dialogs and overlays

- Title names the current item or task, not a generic area.
- Move focus into the dialog, manage keyboard focus, restore focus on close and provide a labeled close action.
- Escape may close reversible selection dialogs; payment/destructive confirmation needs explicit intent.
- On small screens, a full-screen sheet must keep close and primary action clear above safe areas.

### POS states

- Distinguish ready, loading, offline, queued, payment pending, paid, failed and cancelled using text/icon/color.
- Show item choices, quantity, modifiers, note and calculated price in order lines.
- Never show pending external payment as paid. Explain queue recovery and protect against duplicates.
- Keep search, category, cart and payment accessible to keyboard and touch.

## Motion

- Existing CSS uses short transitions and shimmer. Keep motion only where it clarifies progress or continuity.
- Respect prefers-reduced-motion; remove nonessential transitions/shimmer while retaining the state change.
- Avoid decorative checkout animation. Use restrained acknowledgement for add-to-cart/status.
- Async feedback remains visible and understandable without animation.

## Accessibility baseline

- Target WCAG 2.2 AA; verify actual component/state contrast and keyboard focus.
- Use landmarks, descriptive page H1, heading hierarchy, accessible labels and useful link names.
- Keep visible focus and avoid keyboard traps outside correctly managed dialogs.
- Associate localized form errors; announce meaningful async updates; use table headers and non-color status cues.
- Test reflow at 320 CSS px and zoom without losing core task; avoid unintended horizontal page scroll.
- Use adequate pointer targets for touch checkout.
- Test with keyboard, screen reader and reduced-motion preference in addition to automated checks.

## Content and localization

- App language is Indonesian (lang=id); browser-generated text should not be the main error experience.
- Use concise direct verbs: “Simpan katalog”, “Kembali ke kasir”, “Coba lagi”.
- Format Rupiah consistently and state whether amount is gross, net, paid or due.
- Explain operational terms (bon, mutasi, saldo QRIS, resep) at the relevant decision point.
- Confirm labels and dates for cashier, retail, food and service contexts.

## Source mapping

- Tailwind theme in tailwind.config.js defines core colors, typography, spacing, radii, shadows, breakpoints and max widths.
- Shared shell and navigation are in resources/views/layouts; cashier surface is resources/views/pos/index.blade.php.
- Reduced-motion and transition support are in resources/css/app.css and resources/js/motion.js.
- Dashboard, setup and catalog creation informed the audit guidance.

## Open design decisions

1. Is cashier expected mainly on desktop, tablet, phone or dedicated hardware?
2. Should the shared catalog parent be “Katalog” with business-specific “Menu/Produk” inside?
3. Are sample items intended as live data or preview only? Current behavior creates catalog records.
4. Should mobile/tablet cashier use bottom order drawer or split layout?
5. Which freshness and payment statuses are guaranteed by each provider and offline sync path?
