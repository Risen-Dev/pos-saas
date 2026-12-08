# GrowPOS UX Improvements Implementation Plan

**Goal:** Apply the approved audit recommendations to the existing GrowPOS experience while preserving business rules, role/feature gates and payment behavior.

**Architecture:** Keep Laravel Blade, Tailwind, Alpine and Turbo patterns already used. Prefer targeted shared components and view-level improvements over framework migration. Make interaction states explicit and retain existing route/controller contracts.

**Tech Stack:** Laravel Blade, Tailwind CSS, Alpine.js, Turbo, Playwright.

**Spec:** growpos-product-ux-audit-2026-12-01.md

## Global Constraints

- Preserve existing business logic, payment methods, tenant boundaries, role gates and feature entitlements.
- Do not mark pending payments as paid or retry a confirmed side effect with a new order identity.
- Use Indonesian application-owned validation and state copy.
- Keep keyboard, touch, visible focus and reduced-motion support.
- Build on all existing local changes; do not reset or overwrite unrelated changes.

## Review Focus

- Validation after a failed submission keeps values and points to the correct field.
- Catalog sample/import actions communicate live side effects and preserve user data.
- Cashier role and plan-gated navigation visibility remain unchanged.
- Dialog mode changes retain correct title, focus and escape behavior.
- Payment, queued/offline and loading states remain distinct and duplicate-safe.
- Narrow viewports retain discoverable primary actions and do not create page-level overflow.

---

### Task 1: Localized catalog form validation

**Files:** Modify resources/views/products/create.blade.php and shared error presentation in resources/views/layouts/app.blade.php. Add focused browser coverage in tests/e2e.

- Replace browser-native blocking bubbles with accessible inline Laravel validation.
- Associate messages with inputs, preserve values, focus first invalid field, and keep error summary.

### Task 2: Safer first-value setup

**Files:** Modify resources/views/getting-started/index.blade.php and related CSS/JS only if needed.

- Make sample records and live-data consequence explicit before the write action.
- Present onboarding readiness/next action and distinguish required from optional setup.
- Preserve manual/import/configure routes and current admin authorization.

### Task 3: Shell, navigation and dashboard

**Files:** Modify resources/views/layouts/app.blade.php, resources/views/layouts/sidebar.blade.php, resources/views/dashboard/index.blade.php and shared CSS.

- Reorganize visible labels around Jualan, Kelola usaha, Uang and Laporan without changing route or visibility gates.
- Add skip link and manage focus/title for Turbo navigation.
- Consolidate dashboard zero-data state into clear next action; show freshness context.

### Task 4: POS feedback, dialog and responsive actions

**Files:** Modify resources/views/pos/index.blade.php, resources/js and CSS only where the existing pattern requires it.

- Add meaningful startup/loading recovery and plain-language queue states.
- Give dialogs task-specific accessible titles, initial/return focus and clear option/price semantics.
- Keep primary actions visible at mobile widths and honor reduced motion.

### Task 5: Operational page consistency

**Files:** Target existing order, customer, inventory, purchase, cash, shift, finance, report, kitchen, service, help, profile and billing views.

- Make state, period, units, financial consequence, empty state and recovery/action consistent.
- Preserve existing route actions, calculations and permission guards.

### Task 6: End-to-end verification and review

**Files:** Add or update tests/e2e/operations.spec.js; no production behavior changes in this task unless required to repair a verified issue.

- Exercise validation, onboarding sample decision, cashier navigation, POS search/detail and representative mobile layout with synthetic/safe data.
- Capture any remaining unverified provider/offline states as limitations rather than simulating success.
