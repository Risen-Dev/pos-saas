# GrowPOS UI/UX Audit Remediation Plan

**Goal:** Resolve audit findings F01–F19 while preserving transaction calculations, authorization, tenant isolation, payment integrations, and existing local work.

**Architecture:** Continue using Laravel Blade, Alpine, Tailwind, and existing format helpers. Add review stages and clearer presentation at the UI boundary; keep posting endpoints and authoritative server calculations intact. Reuse current routes and permission gates while aligning their labels and workspaces.

**Tech Stack:** Laravel Blade, Alpine.js, Tailwind CSS, Vite.

**Spec:** `docs/ui-ux-audit/02-laporan-audit.md` and `docs/ui-ux-audit/03-proposal-produk-dan-alur.md`.

## Global Constraints

- Preserve all files and uncommitted changes already present in the workspace.
- Preserve payment state transitions, transaction totals, stock/HPP calculations, role gates, tenant isolation, and route authorization.
- Do not add dependencies or modify backend calculation rules.
- Do not add or run test suites in this pass; run the production asset build and inspect its output.

## Review Focus

- Stock and purchase confirmation summaries must preserve precision, units, and submitted values.
- UI review steps must not duplicate a transaction or payment request.
- Narrow layouts must keep dates, prices, units, and primary actions readable.
- Role and plan gates must remain attached to the same routes and actions.
- Labels and headings must continue to reflect tenant-specific catalog terminology.

## Tasks

1. Render `/activity-logs` as a tenant-scoped, paginated human-readable audit trail without exposing raw JSON (F01).
2. Format stock quantities with units and add a review-before-post stage to stocktake and purchase receiving, retaining current handlers and formulas (F02–F04).
3. Make report filters full-width on mobile, expose financial caveats at AA contrast, and reduce nested report surfaces (F05, F13, F19).
4. Rework the POS catalog/cart/toolbar for 320–390 px and desktop checkout; make pending sync status explicit and method states accessible (F06–F08, F15–F17).
5. Put sales and actionable exceptions first on dashboard; bring product search/results ahead of secondary metrics on small screens (F09–F10).
6. Make settings a clear hub and align navigation labels with page headings without changing routes or permissions (F11–F12).
7. Consolidate the POS's repeated color and control treatment using existing semantic tokens, and give cashier navigation a consistent return path between sales and production workspaces (F14, F18).

## Verification

- Build production assets and inspect the full command output.
- Review the source diff for business-logic, role-gate, route, and tenant-scope changes.
- Record any finding that cannot be fully resolved without product policy or data not available in the repository.
