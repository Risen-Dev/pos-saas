# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

GrowPOS is a multi-tenant SaaS Point of Sale built on Laravel 13 (PHP 8.3+), Blade, Tailwind CSS, Alpine.js, Turbo (`@hotwired/turbo`) and Vite. One tenant is one business; a tenant can run several outlets. The UI and most domain text/comments are in Indonesian — keep user-facing strings and comments in Indonesian to match the existing codebase unless told otherwise.

## Commands

```bash
# Setup
composer install
cp .env.example .env && php artisan key:generate
npm install
php artisan migrate

# Dev servers (app + queue + logs + vite, concurrently)
composer run dev

# Backend tests (PHPUnit, suites: Unit + Feature)
php artisan test
php artisan test --filter=test_method_name
php artisan test tests/Feature/Pos/SomeTest.php

# Frontend
npm run build              # vite build + mail CSS
npm run dev                # vite dev server
npm test                   # node --test tests/js/*.test.js
npm run format              # prettier --write (js/css/tests)
npm run format:check
npm run build:icons         # regenerate resources/icons/fontawesome.json

# E2E (Playwright)
php scripts/prepare-e2e.php   # seeds an isolated sqlite fixture (GrowPosQaSeeder)
npm run test:e2e

# Ops
php artisan growpos:backup
php artisan growpos:verify-concurrency
php artisan growpos:verify-mysql-backup <path-to-sql>
```

CI (`.github/workflows/ci.yml`) runs three jobs: `application` (phpunit + npm test/format:check/build + `composer audit`/`npm audit` on sqlite), `mysql-invariants` (migrate + `growpos:verify-concurrency` + backup/restore round-trip against real MySQL — don't assume sqlite-only behavior is safe), and `browser` (Playwright against a built app on a throwaway sqlite fixture).

When adding a new icon, register it in `resources/icons/fontawesome.json` (loaded as the `growpos.icons` singleton in `AppServiceProvider`), not by hand-editing Blade with raw SVGs.

`tests/Feature/TailwindAssetsTest.php` enforces the CSS token system: it fails if `--gp-*` CSS variables in `resources/css/app.css` or `tailwind.config.js` drift, and forbids inline `style=` attributes / `gp-*` utility classes in views — use Tailwind utilities (e.g. `tabular-nums` for aligned amounts) instead.

## Architecture

### Multi-tenancy

- `App\Models\Concerns\BelongsToTenant` is the tenant-isolation mechanism for most domain models (Product, Order, Customer, Category, Inventory, Shift, Stocktake, Supplier, Discount, Setting, TenantWallet, etc.): it adds a global scope filtering every query by `auth()->user()->tenant_id`, and auto-fills `tenant_id` on create. Use `scopeWithoutTenantScope()` only for deliberate cross-tenant/admin/job contexts.
- `User`, `Invoice`, and `ReportExport` deliberately do **not** use the trait and are filtered manually (`where('tenant_id', ...)`) at the call site — when touching those models, or adding a new model that holds tenant data, check whether it needs the trait or manual scoping, and don't assume global scoping is universal.
- `App\Http\Middleware\CheckTenant` handles the post-login state machine: unverified email → `/verify-email`; verified but no tenant and not an admin (staff whose business was deactivated) → force logout with an error; verified, no tenant, is admin → `/tenants.create`.
- A tenant can own several outlets (other tenants under the same owner `user_id`); there is no "outlet" concept *inside* a single tenant. `WorkspaceNavigationTest`-style checks forbid outlet UI/language for single-business owners — see `App\Http\Controllers\OutletReportController` and the `feature-multi-outlet` gate.

### Business types & modules

- `App\Support\BusinessProfile` defines the five business archetypes (`retail`, `grocery`, `service`, `food`, `mixed`) and the operational modules a tenant can toggle: `goods`, `wholesale`, `services`, `food` (stored as JSON in `tenants.business_modules`). At least one of `goods`/`services`/`food` (`BusinessProfile::CORE_MODULES`) must stay on.
- `Tenant::hasModule(...$modules)` is the single place module checks go through (OR semantics across the given modules). Don't query `business_modules` directly.
- Enforce module access uniformly: `Gate::define('use-module', ...)` in PHP/policies (`can:use-module,'services'` — the argument must be quoted in route definitions), and `@module('services') ... @endmodule` in Blade (registered via `Blade::if('module', ...)` in `AppServiceProvider`).

### Plans & feature gating

- `App\Support\PlanCatalog` + the `plans` table (seeded via `PlanSeeder`, see migration `2026_12_10_200000_update_plan_pricing_december_2026`) define the subscription tiers (Starter/Growth/Scale) and their limits (users, products, outlets).
- `Tenant::currentPlan()` resolves the active `Subscription`; feature gates (`feature-qris`, `feature-crm`, `feature-loyalty`, `feature-multi-outlet`, `feature-ai-analytics`) in `AppServiceProvider` check the plan slug, not the module system — modules decide *what kind of business* this is, plans decide *what tier features* are unlocked.
- `manage-finance` gate restricts bank account/payout changes to `isTenantOwner()` — staff with the `admin` role run day-to-day operations but must never redirect payouts to themselves. Money- and access-sensitive models (`Product`, `ProductVariant`, `User`, `Subscription`, `WithdrawlRequest`, `Discount`, `Setting`, `Customer`) are observed by `App\Observers\SensitiveChangeObserver` for the audit trail (`activity_logs`, via `App\Services\AuditTrail`); `activity_logs.user_id` is nullable to represent system-initiated changes.

### POS / checkout

- `App\Http\Controllers\PosController` is the largest controller and the core of the cashier flow: pricing (`App\Services\OrderPricing`), stock (`OrderStock`, `RecipeStock` for food recipes, `RetailQuantity` for fractional/wholesale units), payments (`OrderPaymentService`, `MidtransGateway` for QRIS/Snap), loyalty (`CustomerPoints`, `CustomerStamps`, `LoyaltyProgram`), cash drawer (`CashLedger`), returns/exchanges (`OrderReturnService`, via `orders.exchange_from_order_id`), and service-job commissions (`ServiceCommission`).
- Offline queue: orders carry a client-side timestamp; `PosController::LATE_SYNC_MINUTES` / `CLOCK_SKEW_MINUTES` / `OFFLINE_PRICE_TOLERANCE*` constants define how much clock drift and price staleness a resynced offline sale is allowed before being rejected. `public/sw.js` is the service worker backing offline capture.
- Dine-in: `DiningTable::occupyFor()` marks a table occupied when a `dine_in` order is paid; kitchen tickets are printed at `/kitchen/{order}/ticket`. Split-bill is per *item* (each split is its own order). Split *payment* (`payment_method = split`, rows in `payments`) allows one order to be paid with several methods, limited to `PaymentMethod::SPLIT_METHODS` (cash, transfer, QRIS toko); only the cash part goes to `CashLedger`.
- Service businesses: a staff member is assigned per order (`orders.assigned_user_id`); commission is computed in `ServiceCommission` (the product's `commission_percent` overrides the user's own) and recalculated whenever the assigned staff changes. Service packages (`product.type = package`, `customer_packages`, `App\Services\PackageSessions`) let a customer consume prepaid sessions at zero price in the POS.

### Frontend

- Page navigation is Turbo (`@hotwired/turbo`), not an SPA framework; `resources/js/skeleton.js` renders nav skeletons during Turbo visits, `resources/js/motion.js` (GSAP) drives entrance animations — the POS/cashier screen is intentionally excluded from both (keep it instant, no motion/skeleton).
- `resources/js/pos-state.js` holds client-side POS cart/offline-queue state; `resources/js/dialogs.js` manages Alpine-based modals — dialogs must be mounted *after* Alpine is ready or they silently fail to open (a real bug hit here before: a dialog created as a portal before Alpine init).
- Color/spacing/typography tokens for the current design direction (forest/lime palette, Geist fonts, tabular numerals for amounts) are documented in `DESIGN.md` — treat it as the source of truth for new UI rather than re-deriving a palette.

### Deploy

`deploy.sh` is a self-rolling-back deploy script: it refuses to run with local server edits, backs up the DB before touching code (`growpos:backup`), puts the app in maintenance mode, and on any failure before migrations run it resets to the previous commit automatically. If a migration fails partway, it deliberately does **not** auto-rollback the database — it leaves the app on the new code in maintenance mode and prints the choices (`scripts/rollback.sh --with-migrations`, restore the pre-migration backup, or fix forward). Keep this contract in mind when writing migrations: a `down()` method must actually be safe to run against partially-migrated data.

## Rules

- Jangan commit `.env` atau secret apa pun.
- Abaikan `vendor/`, `node_modules/`, `storage/`, `public/build/` saat menelusuri kode.
- Jangan ubah migration yang sudah dijalankan; buat migration baru.

## Perawatan Otomatis

- Jika saya mengoreksi kesalahan yang sama dua kali, atau berkata "ingat ini" / "jadikan aturan", tambahkan satu baris ke bagian Rules, lalu sebutkan satu kalimat apa yang ditambahkan.
- Jika perintah, stack, atau konvensi di file ini tidak lagi sesuai kode, perbaiki barisnya dan beri tahu saya.
- Kondisi kode adalah sumber kebenaran. Jika file ini berbeda dengan kode, ikuti kode dan perbaiki file ini.
- Jaga file ini di bawah sekitar 150 baris; jika mendekati, ringkas bagian paling basi sebelum menambah.
- Jangan pernah menyimpan secret, token, atau isi .env.
