<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * One list of cashier destinations, shared by the cashier sidebar, the cashier header
 * and the phone bottom bar, so names and order never drift apart. Items whose module
 * is off for the tenant are left out entirely (never shown greyed out).
 */
final class CashierNavigation
{
    /** @return list<array{key: string, label: string, icon: string, route: string, query: array<string, string>, patterns: list<string>}> */
    public static function items(?Tenant $tenant): array
    {
        $items = [
            ['key' => 'pos', 'label' => 'Jual', 'icon' => 'fa-cash-register', 'route' => 'pos.index', 'query' => [], 'patterns' => ['pos.index']],
            ['key' => 'history', 'label' => 'Riwayat', 'icon' => 'fa-clock-rotate-left', 'route' => 'pos.index', 'query' => ['panel' => 'history'], 'patterns' => []],
            ['key' => 'shift', 'label' => 'Shift', 'icon' => 'fa-clock', 'route' => 'pos.index', 'query' => ['panel' => 'shift'], 'patterns' => []],
        ];

        if ($tenant?->hasModule('food')) {
            $items[] = ['key' => 'kitchen', 'label' => 'Dapur', 'icon' => 'fa-utensils', 'route' => 'kitchen.index', 'query' => [], 'patterns' => ['kitchen.*']];
            $items[] = ['key' => 'tables', 'label' => 'Meja', 'icon' => 'fa-table-cells-large', 'route' => 'tables.index', 'query' => [], 'patterns' => ['tables.*']];
        }
        if ($tenant?->hasModule('services')) {
            $items[] = ['key' => 'services', 'label' => 'Pengerjaan jasa', 'icon' => 'fa-screwdriver-wrench', 'route' => 'services.index', 'query' => [], 'patterns' => ['services.index', 'services.update']];
            $items[] = ['key' => 'bookings', 'label' => 'Booking', 'icon' => 'fa-calendar-check', 'route' => 'bookings.index', 'query' => [], 'patterns' => ['bookings.*']];
        }

        return $items;
    }

    /** Key of the cashier destination the current request belongs to. */
    public static function current(): string
    {
        $panel = request()->query('panel');
        if (request()->routeIs('pos.index') && in_array($panel, ['history', 'shift'], true)) {
            return $panel;
        }

        foreach (['kitchen' => 'kitchen.*', 'tables' => 'tables.*', 'services' => 'services.index', 'bookings' => 'bookings.*'] as $key => $pattern) {
            if (request()->routeIs($pattern)) {
                return $key;
            }
        }

        return 'pos';
    }

    /** Back-office routes a cashier works in that render inside the cashier header shell. */
    public static function workspaceRoutes(): array
    {
        return ['kitchen.*', 'tables.*', 'services.index', 'bookings.*'];
    }
}
