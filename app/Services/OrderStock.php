<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;

class OrderStock
{
    /** Caller holds tenant and order locks; status transitions guarantee exactly one movement. */
    /**
     * Restore or re-take the stock reserved by an order. With $allowShortfall (a payment that already
     * arrived for a cancelled order) stock may go below zero instead of blocking the payment; the names
     * of the items that ran short are returned so they can be checked.
     */
    public function change(Order $order, bool $restore, bool $allowShortfall = false): array
    {
        $shortfalls = [];
        foreach ($order->items()->orderBy('product_id')->orderBy('variant_id')->orderBy('id')->get() as $item) {
            if (! $item->reserved_stock) {
                continue;
            }
            $product = Product::withoutGlobalScopes()->where('tenant_id', $order->tenant_id)->whereKey($item->product_id)->lockForUpdate()->firstOrFail();
            $stock = $item->variant_id ? $product->variants()->whereKey($item->variant_id)->lockForUpdate()->firstOrFail() : $product;
            $before = (float) $stock->stock;
            if (! $restore && RetailQuantity::ticks($before) < RetailQuantity::ticks($item->reserved_stock)) {
                if (! $allowShortfall) {
                    throw new \RuntimeException('Pembayaran terlambat membutuhkan rekonsiliasi stok untuk '.$order->invoice_number);
                }
                $shortfalls[] = $product->product_name;
            }
            $stock->increment('stock', $restore ? $item->reserved_stock : -$item->reserved_stock);
            StockMovement::create([
                'tenant_id' => $order->tenant_id, 'product_id' => $item->product_id, 'user_id' => $order->user_id,
                'type' => $restore ? 'return' : 'sales', 'quantity' => $item->reserved_stock,
                'before_stock' => $before, 'after_stock' => $stock->stock,
                'reference_type' => 'order_item', 'reference_id' => $item->id,
                'note' => ($restore ? 'Pemulihan reservasi ' : 'Reservasi pembayaran terlambat ').$order->invoice_number.($stock->stock < 0 ? ' (stok kurang, cek fisik)' : ''),
            ]);
        }
        if ($restore) {
            app(PackageSessions::class)->release($order);
            app(RecipeStock::class)->restore($order);
        } else {
            app(PackageSessions::class)->retake($order);
            app(RecipeStock::class)->deduct($order->tenant_id, app(RecipeStock::class)->quantities($order), $order, $allowShortfall);
        }

        return $shortfalls;
    }
}
