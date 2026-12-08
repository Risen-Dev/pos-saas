# Stock Movements Navigation Design

## Intent

Make the “Mutasi stok” sidebar item open a usable stock movement history page. The menu currently targets a normal Turbo frame, but its controller responds with paginated JSON, so the browser cannot render the expected page.

## Scope

- Audit the back-office navigation targets for GET routes that return raw data instead of a page or redirect.
- Reuse the existing stock history screen for the stock-movements route.
- Remove the duplicate sidebar item that would open the same history screen.
- Keep API and fetch endpoints returning JSON.
- Do not redesign the history screen or change inventory behavior.

## Approaches

1. Point the sidebar item to `inventory.history`. This is the smallest route change, but leaves `stock-movements.index` returning raw JSON for any other page navigation.
2. Make `StockMovementController@index` render the existing `inventory.history` view with the tenant-scoped, paginated movement data. This keeps the named route working and provides a real page. **Chosen** because the existing view already implements the intended history UI.

## Design

The `stock-movements.index` action will load `product`, `material`, and `user` relations, paginate the latest movements, and return `inventory.history` with the `movements` variable expected by the Blade template. The existing `BelongsToTenant` model scope remains in effect. The sidebar will retain “Mutasi stok” as its single history entry; the inventory page's “Riwayat Mutasi” button continues to use `inventory.history`. The navigation audit found no other menu or frame-navigation GET route that intentionally returns raw JSON.

## Acceptance

- Clicking “Mutasi stok” renders the existing “Riwayat Mutasi Stok” table in `app-content`.
- Pagination remains available.
- Existing JSON endpoints remain unchanged.
