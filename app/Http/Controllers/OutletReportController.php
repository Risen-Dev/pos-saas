<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\SalesDataset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Multi-outlet = beberapa bisnis milik pemilik yang sama. Stok dan laporan tetap per bisnis
 * (seperti sebelumnya); halaman ini menggabungkannya dan membandingkan stok per outlet.
 */
class OutletReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d', 'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'q' => 'nullable|string|max:100',
        ]);
        $start = ($data['start_date'] ?? now()->startOfMonth()->toDateString()).' 00:00:00';
        $end = ($data['end_date'] ?? now()->endOfMonth()->toDateString()).' 23:59:59';
        $outlets = $request->user()->tenants()->orderBy('id')->get(['id', 'name', 'business_type']);
        $ids = $outlets->pluck('id')->all();
        $dataset = app(SalesDataset::class);

        $rows = $outlets->map(function (Tenant $outlet) use ($dataset, $start, $end) {
            $sales = $dataset->between($outlet->id, $start, $end);
            $refunds = (float) DB::table('order_returns')->where('tenant_id', $outlet->id)->whereBetween('created_at', [$start, $end])->sum('amount');
            $stock = Product::withoutGlobalScopes()->where('tenant_id', $outlet->id)->where('type', 'product')->where('manage_stock', true);

            return [
                'outlet' => $outlet,
                'sales' => (float) (clone $sales)->sum('grand_total'),
                'refunds' => $refunds,
                'transactions' => (clone $sales)->count(),
                'debt' => (float) Customer::withoutGlobalScopes()->where('tenant_id', $outlet->id)->sum('total_debt'),
                'stock_value' => (float) (clone $stock)->selectRaw('SUM(stock * cost_price) as value')->value('value'),
                'low_stock' => (clone $stock)->whereColumn('stock', '<=', 'min_stock')->count(),
            ];
        });
        $totals = [
            'sales' => $rows->sum('sales'), 'refunds' => $rows->sum('refunds'), 'transactions' => $rows->sum('transactions'),
            'debt' => $rows->sum('debt'), 'stock_value' => $rows->sum('stock_value'), 'low_stock' => $rows->sum('low_stock'),
        ];

        $topProducts = $ids ? DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.tenant_id', $ids)->where('orders.payment_status', 'paid')->where('orders.order_status', 'completed')
            ->whereBetween(DB::raw('COALESCE(orders.sold_at, orders.created_at)'), [$start, $end])
            ->select('order_items.product_name', DB::raw('SUM(order_items.quantity) as qty'), DB::raw('SUM(order_items.subtotal) as sales'), DB::raw('COUNT(DISTINCT orders.tenant_id) as outlets'))
            ->groupBy('order_items.product_name')->orderByDesc('qty')->limit(10)->get() : collect();

        // Bandingkan stok barang yang sama (SKU atau nama sama) di semua outlet.
        $stockRows = collect();
        if (! empty($data['q']) && $ids) {
            $term = '%'.$data['q'].'%';
            $stockRows = Product::withoutGlobalScopes()->whereIn('tenant_id', $ids)->where('type', 'product')
                ->where(fn ($query) => $query->where('product_name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('barcode', 'like', $term))
                ->orderBy('product_name')->limit(200)->get(['id', 'tenant_id', 'product_name', 'sku', 'stock', 'min_stock', 'manage_stock', 'base_unit'])
                ->groupBy(fn ($product) => mb_strtolower($product->sku ?: $product->product_name))
                ->take(30)
                ->map(fn ($group) => ['name' => $group->first()->product_name, 'sku' => $group->first()->sku, 'unit' => $group->first()->base_unit, 'by_outlet' => $group->keyBy('tenant_id')]);
        }

        // Transfer stok: barang berstok di outlet yang sedang dibuka, plus riwayat transfer masuk/keluar.
        $current = $request->user()->tenant_id;
        $transferItems = $outlets->count() > 1 ? Product::with('variants:id,product_id,name,stock')->where('type', 'product')->where('manage_stock', true)
            ->orderBy('product_name')->limit(1000)->get(['id', 'product_name', 'sku', 'stock', 'base_unit', 'allow_fraction'])
            ->flatMap(fn (Product $product) => $product->variants->isEmpty()
                ? [['value' => (string) $product->id, 'label' => $product->product_name.' ('.$product->sku.')', 'stock' => (float) $product->stock, 'unit' => $product->base_unit]]
                : $product->variants->map(fn ($variant) => ['value' => $product->id.'-'.$variant->id, 'label' => $product->product_name.' · '.$variant->name.' ('.$product->sku.')', 'stock' => (float) $variant->stock, 'unit' => $product->base_unit])->all())
            ->values() : collect();
        $transfers = DB::table('stock_transfers')->where(fn ($query) => $query->where('source_tenant_id', $current)->orWhere('target_tenant_id', $current))
            ->latest('id')->limit(10)->get();
        $transferLines = DB::table('stock_transfer_items')->whereIn('stock_transfer_id', $transfers->pluck('id'))->get()->groupBy('stock_transfer_id');

        return view('outlets.index', [
            'transferItems' => $transferItems, 'transfers' => $transfers, 'transferLines' => $transferLines,
            'rows' => $rows, 'totals' => $totals, 'topProducts' => $topProducts, 'stockRows' => $stockRows, 'outlets' => $outlets,
            'startDate' => substr($start, 0, 10), 'endDate' => substr($end, 0, 10), 'q' => $data['q'] ?? '',
            'current' => $request->user()->tenant_id,
        ]);
    }

    /** Salin katalog outlet aktif ke outlet lain milik pemilik yang sama (tanpa stok); SKU yang sudah ada dilewati. */
    public function copyCatalog(Request $request)
    {
        $data = $request->validate(['target_id' => 'required|integer']);
        $source = $request->user()->tenants()->findOrFail($request->user()->tenant_id);
        $target = $request->user()->tenants()->findOrFail($data['target_id']);
        abort_if($source->id === $target->id, 422, 'Pilih outlet tujuan yang berbeda.');
        $plan = $target->currentPlan();

        $copied = 0;
        DB::transaction(function () use ($source, $target, $plan, &$copied) {
            $existingSkus = Product::withoutGlobalScopes()->where('tenant_id', $target->id)->pluck('sku')->map(fn ($sku) => mb_strtolower($sku))->flip();
            $count = Product::withoutGlobalScopes()->where('tenant_id', $target->id)->count();
            $categories = Category::withoutGlobalScopes()->where('tenant_id', $target->id)->get()->keyBy(fn ($category) => mb_strtolower($category->name));
            $products = Product::withoutGlobalScopes()->with(['category', 'units', 'variants'])->where('tenant_id', $source->id)
                ->whereIn('type', ['product', 'service'])->orderBy('id')->get();
            foreach ($products as $product) {
                if ($existingSkus->has(mb_strtolower($product->sku))) {
                    continue;
                }
                if ($plan && ! $plan->allowsProducts($count + 1)) {
                    throw ValidationException::withMessages(['target_id' => 'Batas produk paket outlet tujuan tercapai setelah '.$copied.' produk.']);
                }
                $categoryId = null;
                if ($product->category) {
                    $key = mb_strtolower($product->category->name);
                    $categories[$key] ??= Category::withoutGlobalScopes()->create(['tenant_id' => $target->id, 'name' => $product->category->name, 'slug' => Str::slug($product->category->name).'-'.Str::lower(Str::random(5))]);
                    $categoryId = $categories[$key]->id;
                }
                $copy = $product->replicate(['tenant_id', 'category_id', 'stock', 'image', 'package_service_id', 'package_sessions']);
                $copy->forceFill(['tenant_id' => $target->id, 'category_id' => $categoryId, 'stock' => 0, 'image' => null])->save();
                foreach ($product->units as $unit) {
                    $copy->units()->create($unit->only(['name', 'factor', 'price']));
                }
                foreach ($product->variants as $variant) {
                    $copy->variants()->create(array_merge($variant->only(['name', 'size', 'color', 'sku', 'price']), ['stock' => 0]));
                }
                $count++;
                $copied++;
            }
        });
        Cache::forget("tenant_{$target->id}_products_pos");

        return back()->with('success', $copied ? $copied.' produk disalin ke '.$target->name.' (stok 0). Isi stok awal di outlet itu.' : 'Semua produk sudah ada di '.$target->name.'.');
    }
}
