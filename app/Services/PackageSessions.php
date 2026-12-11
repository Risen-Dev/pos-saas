<?php

namespace App\Services;

use App\Models\CustomerPackage;
use App\Models\Order;
use App\Models\OrderItem;

/**
 * Sessions of a prepaid package that an order used. Cancelling the order gives them back;
 * a late payment for a cancelled order takes them again (never below zero).
 */
class PackageSessions
{
    public function release(Order $order): void
    {
        $this->move($order, +1);
    }

    public function retake(Order $order): void
    {
        $this->move($order, -1);
    }

    /** Give back sessions for a returned redemption line. */
    public function restoreForItem(OrderItem $item, float $quantity): void
    {
        $package = CustomerPackage::withoutGlobalScopes()->whereKey($item->customer_package_id)->lockForUpdate()->first();
        if ($package) {
            $package->update(['sessions_left' => min($package->sessions_total, $package->sessions_left + (int) $quantity)]);
        }
    }

    private function move(Order $order, int $direction): void
    {
        foreach ($order->items()->whereNotNull('customer_package_id')->get() as $item) {
            $package = CustomerPackage::withoutGlobalScopes()->where('tenant_id', $order->tenant_id)->whereKey($item->customer_package_id)->lockForUpdate()->first();
            if (! $package) {
                continue;
            }
            $left = $package->sessions_left + $direction * (int) $item->quantity;
            $package->update(['sessions_left' => max(0, min($package->sessions_total, $left))]);
        }
    }
}
