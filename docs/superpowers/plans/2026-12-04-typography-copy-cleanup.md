# GrowPOS Typography and Copy Cleanup Implementation Plan

> **For agentic workers:** Implement this plan inline, following the existing Blade and Tailwind patterns.

**Goal:** Apply all six findings in the typography and copy audit while keeping visible text concise and clear for Indonesian small business operators.

**Architecture:** Add the missing heading font role and use Inter for UI body text with Plus Jakarta Sans for headings. Make small, local copy edits to the measured finance, supplier, inventory, and export screens; keep current route and business behavior intact.

**Tech Stack:** Laravel Blade, Tailwind CSS.

**Spec:** [ux-audit-typografi-copy-growpos-2026-12-04.md](../../ux-audit-typografi-copy-growpos-2026-12-04.md)

## Global Constraints

- Preserve all pre-existing local changes in the working tree.
- Use concise Indonesian; remove avoidable English and unexplained acronyms.
- Keep the existing POS and business behavior; change copy and font utilities only.
- Do not add or run tests unless requested.

## Review Focus

- Tailwind emits `font-heading` after the new family is defined.
- Landing/auth body uses Inter and headings use the heading family.
- Money amounts and transaction counts remain clearly distinct.
- Supplier names use one Indonesian term.
- Export failure points to an existing way to request another export.

## Tasks

### Task 1 — Restore typography roles

- Add `fontFamily.heading` for Plus Jakarta Sans.
- Set landing and guest layout body to `font-body`; add `font-heading` to their heading elements.
- Raise the dashboard/report financial helper lines from 11px to 12px.
- Review heading and body font classes in affected views for duplicate or contradictory utilities.

### Task 2 — Simplify operational copy

- Change the dashboard revenue label to “Penjualan lunas”.
- Standardize supplier copy to “Pemasok”; remove duplicate title words and define/remove TOP.
- Replace “snapshot modal” and abbreviations where a shorter plain-language phrase is clear.
- Give failed exports a direct link to the existing report/export request screen.
- Update matching supplier success messages where they appear to users.

### Task 3 — Review the diff

- Inspect only this task’s hunks against the existing working tree.
- Confirm the six audit findings have direct fixes and no unrelated application behavior changed.
- No automated tests are run under the task constraints.
