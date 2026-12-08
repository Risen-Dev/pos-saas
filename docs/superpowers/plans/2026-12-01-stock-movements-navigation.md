# Stock Movements Navigation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make the “Mutasi stok” navigation target render the existing stock movement history page.

**Architecture:** Keep the existing named route and history Blade view. Update the controller action to pass the paginated movement collection to that view and remove the duplicate sidebar history item.

**Tech Stack:** Laravel, Blade, Turbo Frames.

**Spec:** `docs/superpowers/specs/2026-12-01-stock-movements-navigation-design.md`

## Global Constraints

- Keep API and fetch endpoints returning JSON.
- Reuse the existing stock history view and tenant scope.
- Do not change inventory mutation behavior.

## Review Focus

- Turbo frame navigation receives HTML containing the history page.
- The history view receives the expected `movements` paginator and related models.
- JSON endpoints continue to serve their current callers.

### Task 1: Render the stock movement history page

**Files:**
- Modify: `app/Http/Controllers/StockMovementController.php`
- Modify: `resources/views/layouts/sidebar.blade.php`

**Interfaces:**
- Consumes: Existing `StockMovement` tenant scope, relationships, and pagination.
- Produces: `inventory.history` view with a `movements` paginator.

- [x] Change `index()` to load the current movement query with relations and pagination, then return `view('inventory.history', compact('movements'))`.
- [x] Keep “Mutasi stok” as the only sidebar history item; retain the inventory page's “Riwayat Mutasi” button.
- [x] Check controller PHP syntax and the registered named route without running the test suite.
