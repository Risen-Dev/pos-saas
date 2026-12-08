# Table Visual Consistency Design

## Intent

Make data tables across the GrowPOS back office feel like one product. Today, many tables share the established `surface` / `ink` / `border` palette, while others use gray colors, different header treatment, spacing, and overflow behavior.

## Goals

- Apply one visual contract to operational and reporting tables in the app.
- Keep each table's columns, content, actions, data formatting, and page layout intact.
- Make wide tables usable on small screens through keyboard-accessible horizontal scrolling.
- Use existing GrowPOS color, type, spacing, and radius tokens.

## Non-goals

- Change the shape or meaning of any table data.
- Redesign invoice, printed receipt, or email tables, whose layout is tied to their output medium.
- Convert table contents into cards or introduce new dependencies.

## Approaches

1. Manually tune utility classes on every table. This is direct, but duplicated class strings will drift again.
2. Add shared data-table classes in `resources/css/app.css` and apply them to in-app tables. This centralizes the visual contract while preserving each page's existing markup and content. **Recommended.**
3. Rebuild every table with nested Blade components. This enforces structure more strongly, but requires a broad markup migration around forms, `colspan`, and page-specific cells.

## Proposed design

Use existing GrowPOS tokens: surface `#FFFFFF` / `#F7F9F8`, ink `#1A2421` / `#465550`, border `#E3E9E6`, and primary `#16805F`. Table text uses Inter. Headers use the current quiet `surface-100` fill, `ink-700` text, semibold compact labels, and a consistent 48 px height. Cells use consistent 20 px horizontal and 12 px vertical spacing with thin token-colored row dividers. Keep column-specific alignment and data emphasis. Use a shared, keyboard-focusable horizontal scroll wrapper so wide tables do not break narrow layouts.

Apply the contract to every in-app data table, including nested history and report tables. Exclude billing invoices, printed order receipts, and email presentation tables. Preserve special number formatting, badges, forms, buttons, and links inside cells.

## Acceptance

- Every in-app data table uses the same header, cell, divider, and scroll-wrapper rules.
- Existing table columns, actions, sorting/filtering, and empty states remain functional.
- Document and email tables retain their medium-specific styling.
