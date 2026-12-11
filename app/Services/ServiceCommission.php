<?php

namespace App\Services;

use App\Models\CustomerPackage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

/**
 * Commission for the staff member who served an order. A service's own percentage wins;
 * otherwise the staff member's percentage applies. Only service lines earn commission,
 * on the line total after its discount, at the rates in force when it is (re)assigned.
 */
class ServiceCommission
{
    public function apply(Order $order): void
    {
        $staff = $order->assigned_user_id ? User::where('tenant_id', $order->tenant_id)->find($order->assigned_user_id) : null;
        $products = Product::withoutGlobalScopes()->where('tenant_id', $order->tenant_id)
            ->whereIn('id', $order->items()->pluck('product_id'))->get(['id', 'type', 'commission_percent'])->keyBy('id');
        foreach ($order->items()->get() as $item) {
            $product = $products->get($item->product_id);
            $rate = $staff && $product?->type === 'service' ? self::rate($product->commission_percent, $staff->commission_percent) : 0;
            // Sesi paket bernilai nol di nota; komisinya dihitung dari nilai per sesi saat paket dibeli.
            $base = $item->customer_package_id
                ? (float) CustomerPackage::withoutGlobalScopes()->whereKey($item->customer_package_id)->value('session_value') * (float) $item->quantity
                : (float) $item->subtotal - (float) $item->discount_amount;
            $amount = (int) round(max(0, $base) * $rate / 100);
            if ((float) $item->commission_amount !== (float) $amount) {
                $item->update(['commission_amount' => $amount]);
            }
        }
    }

    public static function rate($servicePercent, $staffPercent): float
    {
        $rate = $servicePercent !== null ? (float) $servicePercent : (float) ($staffPercent ?? 0);

        return min(100, max(0, $rate));
    }
}
