# Table Visual Consistency Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Give every in-app data table a consistent GrowPOS visual style and predictable narrow-screen behavior.

**Architecture:** Define reusable data-table styles in `resources/css/app.css` using existing Tailwind tokens, then apply the shared table and scroll-wrapper classes to each in-app data table. Preserve page-specific cell alignment, number formats, actions, and data.

**Tech Stack:** Laravel Blade, Tailwind CSS, Vite.

**Spec:** `docs/superpowers/specs/2026-12-01-table-visual-consistency-design.md`

## Global Constraints

- Use the existing GrowPOS palette, typefaces, spacing, and border-radius tokens.
- Keep each table's columns, contents, sorting, filters, and actions intact.
- Keep wide in-app tables horizontally scrollable on small screens.
- Exclude billing invoice, printed receipt, and email presentation tables.
- Do not add dependencies or alter table data behavior.

## Review Focus

- Existing alignment and semantic cell emphasis still override shared table styling.
- Tables inside forms and tables with `colspan` retain their structure.
- Tables that are loaded from generated report markdown follow the same style.
- Document tables retain their print/email-specific design.
- No in-app table is left with the old standalone gray style or an unscrollable wide layout.

### Task 1: Define the shared table style

**Files:**
- Modify: `resources/css/app.css`

**Interfaces:**
- Produces shared `data-table-frame`, `data-table`, and `data-table-markdown` styles using the existing GrowPOS tokens.

- [x] Define the common frame, header, cell, divider, hover, focus, and responsive overflow rules.

### Task 2: Apply the shared table style across the app

**Files:**
- Modify: `resources/views/admin/withdrawals/index.blade.php`
- Modify: `resources/views/cash/index.blade.php`
- Modify: `resources/views/categories/index.blade.php`
- Modify: `resources/views/customers/index.blade.php`
- Modify: `resources/views/customers/show.blade.php`
- Modify: `resources/views/discounts/index.blade.php`
- Modify: `resources/views/employees/index.blade.php`
- Modify: `resources/views/finance/index.blade.php`
- Modify: `resources/views/finance/withdrawals.blade.php`
- Modify: `resources/views/inventory/history.blade.php`
- Modify: `resources/views/inventory/index.blade.php`
- Modify: `resources/views/material/index.blade.php`
- Modify: `resources/views/orders/index.blade.php`
- Modify: `resources/views/products/index.blade.php`
- Modify: `resources/views/purchases/index.blade.php`
- Modify: `resources/views/purchases/show.blade.php`
- Modify: `resources/views/reports/exports-list.blade.php`
- Modify: `resources/views/reports/index.blade.php`
- Modify: `resources/views/reports/ai-analysis.blade.php`
- Modify: `resources/views/shifts/index.blade.php`
- Modify: `resources/views/stocktakes/index.blade.php`
- Modify: `resources/views/stocktakes/show.blade.php`
- Modify: `resources/views/suppliers/index.blade.php`
- Modify: `resources/views/tenants/index.blade.php`

**Interfaces:**
- Consumes: shared styles from Task 1.
- Produces: all in-app data tables styled with the shared contract; markdown-generated report tables use the same contract.

- [x] Apply the shared table class and scroll frame to every listed table, retaining cell alignment, statuses, forms, links, and buttons.
- [x] Leave billing invoice, printed receipt, and email presentation tables unchanged.

### Task 3: Check the implementation

**Files:**
- Review all files listed above.

- [ ] Run the production asset build and inspect the final diff for accidental behavior or content changes.
