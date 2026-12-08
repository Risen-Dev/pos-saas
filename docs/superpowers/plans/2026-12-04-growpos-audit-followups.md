# GrowPOS Audit Follow-ups Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Apply the approved audit follow-ups: consistent select arrows, bounded kitchen queues, semantic POS tokens, and current local verification.

**Architecture:** Keep Laravel Blade and Tailwind. Put select behavior in shared CSS, expose POS colors through Tailwind theme tokens, and bound kitchen rendering with independent cursor paginators plus grouped counts.

**Tech Stack:** Laravel 13, PHP 8.3+, Blade, Tailwind CSS, Alpine.js, PHPUnit, Playwright.

**Spec:** `docs/superpowers/specs/2026-12-04-growpos-audit-followups-design.md`

## Global Constraints

- Preserve all existing local changes and all payment, stock, tenant, role, and kitchen transition rules.
- Do not hide or discard active kitchen orders; provide navigation to every page of each status.
- All single-choice `<select>` controls use a single visible chevron and at least 2.75rem right padding; multi-selects are excluded.
- Preserve the existing POS palette and do not add dependencies.
- Local checks do not establish production readiness or staging performance.

## Review Focus

- Duplicate or native select arrows across Safari/Chromium: force one arrow and retain native keyboard behavior.
- Long select labels on narrow screens: reserved arrow padding prevents overlap.
- More than 20 kitchen orders per status: counts remain global and cursor links expose all orders.
- Equal order timestamps: include a unique tie-breaker so cursor traversal has no gaps.
- Working-tree changes already present in POS/CSS/tests: preserve them and review the combined diff.

---

### Task 1: Normalize dropdown arrows globally

**Files:**
- Modify: `resources/css/app.css`
- Modify: `tests/Feature/TailwindAssetsTest.php`
- Modify: `tests/e2e/operations.spec.js`

- [x] Add failing CSS/source contract coverage for one high-contrast single-select arrow and reserved right padding.
- [x] Add browser coverage that visits representative pages with select controls and checks computed appearance, background arrow, and right padding.
- [x] Add a global rule excluding multi-select/listbox controls; verify no template includes a second custom chevron next to a select.
- [x] Run the focused PHP and browser checks.

### Task 2: Bound each kitchen status column

**Files:**
- Modify: `app/Http/Controllers/KitchenController.php`
- Modify: `resources/views/kitchen/index.blade.php`
- Modify: `tests/Feature/Pos/CafeWorkflowTest.php`

- [x] Add a failing feature test for per-status page limits, full counts, and next-page reachability.
- [x] Return oldest-first cursor-paginated orders per status, with an ID tie-breaker and eager-loaded items.
- [x] Show global status counts and per-column pagination without changing state actions or refresh behavior.
- [x] Run the focused feature test.

### Task 3: Move repeated POS colors into tokens

**Files:**
- Modify: `tailwind.config.js`
- Modify: `resources/views/pos/index.blade.php`
- Modify: `tests/Feature/TailwindAssetsTest.php`

- [x] Add a failing token contract check for repeated POS canvas, primary, ink, muted, border, hover, and focus colors.
- [x] Add named POS theme colors and replace repeated literals in the POS view; retain rare semantic/status colors.
- [x] Run the Tailwind asset build and focused source test.

### Task 4: Add smooth transitions to all modals

**Files:**
- Modify: all Blade templates containing `data-dialog` without a leave transition
- Modify: `resources/views/pos/index.blade.php`
- Modify: `resources/views/components/modal.blade.php`
- Modify: `resources/views/loyalty/card.blade.php` and its page CSS if needed
- Modify: `tests/Feature/TailwindAssetsTest.php`
- Modify: `tests/e2e/operations.spec.js`

- [x] Add failing coverage that every modal has an enter and leave transition and honors reduced motion.
- [x] Apply one short fade timing contract to all Alpine modals and animate the native QR dialog where supported.
- [x] Verify open and close motion in the browser without changing focus trapping or modal close behavior.

### Task 5: Run available release checks and record limits

**Files:**
- Review: `.github/workflows/ci.yml`
- Update: `docs/OPERATIONS_RUNBOOK.md` only if the existing runbook lacks staging evidence checks.

- [x] Run PHP tests, JavaScript tests, formatting check, production build, and browser regressions using isolated test fixtures.
- [x] Check local MySQL availability; Docker exists but its daemon is unavailable, so MySQL concurrency/backup checks could not run.
- [x] Record unavailable remote CI/staging checks and their required inputs; do not report them as passed.
- [x] Review the combined changes while preserving all pre-existing working-tree changes.

### Task 6: Restore POS cleanly after Turbo navigation

**Files:**
- Modify: `resources/js/app.js`
- Modify: `tests/e2e/operations.spec.js`

- [x] Reproduce duplicate POS catalog cards after Kasir → Dapur → back.
- [x] Tear down the POS Alpine tree before Turbo snapshots the page.
- [x] Verify catalog cards restore once and remain populated.

### Task 7: Close dependency security advisories

**Files:**
- Modify: `composer.lock`
- Modify: `package-lock.json`

- [x] Update allowed patch/minor dependency versions after reviewing Composer dry-run output.
- [x] Confirm Composer and npm audits report no advisories.

**Verification limits:** MySQL service/daemon is unavailable locally. Remote CI and staging performance/a11y checks require a staging URL and authorized access.
