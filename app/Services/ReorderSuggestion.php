<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Builds "Pesan ulang" drafts for stock-tracked products at or below their minimum.
 * Each product goes to the supplier it was last bought from (purchase orders or stock-in
 * records), so one draft purchase order per supplier can be opened from the stock page.
 * Products already waiting on an open purchase order are left out to avoid double orders.
 */
final class ReorderSuggestion
{
    public const NO_SUPPLIER = 'none';

    /**
     * @return Collection<int, array{supplier: ?Supplier, key: string, lines: list<array{product_id: int, product_name: string, unit: ?string, stock: float, min_stock: float, quantity: float, unit_cost: float}>}>
     */
    public static function groups(int $tenantId): Collection
    {
        $products = Product::where('tenant_id', $tenantId)->where('type', 'product')->where('manage_stock', true)
            ->where('is_active', true)->whereColumn('stock', '<=', 'min_stock')
            ->whereNotIn('id', self::onOpenOrder($tenantId))
            ->orderBy('product_name')->get(['id', 'product_name', 'base_unit', 'stock', 'min_stock', 'cost_price', 'allow_fraction']);
        if ($products->isEmpty()) {
            return collect();
        }

        $lastPurchase = self::lastPurchases($tenantId, $products->pluck('id')->all());
        $suppliers = Supplier::where('tenant_id', $tenantId)->where('is_active', true)
            ->whereIn('id', $lastPurchase->pluck('supplier_id')->filter()->unique())->get()->keyBy('id');

        return $products->groupBy(function (Product $product) use ($lastPurchase, $suppliers) {
            $supplierId = $lastPurchase[$product->id]['supplier_id'] ?? null;

            return $supplierId && $suppliers->has($supplierId) ? (string) $supplierId : self::NO_SUPPLIER;
        })->map(fn (Collection $rows, string $key) => [
            'supplier' => $key === self::NO_SUPPLIER ? null : $suppliers[(int) $key],
            'key' => $key,
            'lines' => $rows->map(fn (Product $product) => self::line($product, $lastPurchase[$product->id]['unit_cost'] ?? null))->values()->all(),
        ])->sortBy(fn (array $group) => $group['supplier'] ? '0'.$group['supplier']->name : '1')->values();
    }

    /** Draft lines for one supplier key, ready to prefill the purchase order form. */
    public static function draft(int $tenantId, string $key): ?array
    {
        return self::groups($tenantId)->firstWhere('key', $key);
    }

    private static function line(Product $product, ?float $lastCost): array
    {
        $stock = (float) $product->stock;
        $min = (float) $product->min_stock;
        // Refill to twice the minimum so the item does not hit the warning again right away.
        $quantity = max(($min > 0 ? $min * 2 : 1) - max($stock, 0), 1);
        $quantity = $product->allow_fraction ? round($quantity, 3) : ceil($quantity);

        return [
            'product_id' => $product->id,
            'product_name' => $product->product_name,
            'unit' => $product->base_unit,
            'stock' => $stock,
            'min_stock' => $min,
            'quantity' => $quantity,
            'unit_cost' => round($lastCost ?? (float) $product->cost_price),
        ];
    }

    /** @return list<int> */
    private static function onOpenOrder(int $tenantId): array
    {
        return DB::table('purchase_order_items')
            ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->where('purchase_orders.tenant_id', $tenantId)
            ->whereIn('purchase_orders.status', ['ordered', 'partial'])
            ->whereColumn('purchase_order_items.received_quantity', '<', 'purchase_order_items.quantity')
            ->distinct()->pluck('purchase_order_items.product_id')->map(fn ($id) => (int) $id)->all();
    }

    /** Latest supplier and unit cost per product, from purchase orders and stock-in records. */
    private static function lastPurchases(int $tenantId, array $productIds): Collection
    {
        $fromOrders = DB::table('purchase_order_items')
            ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
            ->where('purchase_orders.tenant_id', $tenantId)->whereIn('purchase_order_items.product_id', $productIds)
            ->where('purchase_orders.status', '!=', 'cancelled')
            ->get(['purchase_order_items.product_id', 'purchase_orders.supplier_id', 'purchase_order_items.unit_cost', 'purchase_orders.created_at']);
        $fromStock = DB::table('stock_movements')
            ->where('tenant_id', $tenantId)->whereIn('product_id', $productIds)
            ->where('type', 'stock_in')->whereNotNull('supplier_id')
            ->get(['product_id', 'supplier_id', 'purchase_price as unit_cost', 'created_at']);

        return $fromOrders->concat($fromStock)->sortByDesc('created_at')->groupBy('product_id')
            ->map(function (Collection $rows) {
                $latest = $rows->first();

                return [
                    'supplier_id' => $rows->firstWhere('supplier_id', '!=', null)?->supplier_id,
                    'unit_cost' => (float) $latest->unit_cost > 0 ? (float) $latest->unit_cost : null,
                ];
            });
    }
}
