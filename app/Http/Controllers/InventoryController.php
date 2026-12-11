<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockMovement;
use App\Services\ReorderSuggestion;
use App\Services\StockAdjustment;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->validate(['search' => 'nullable|string|max:100'])['search'] ?? '';
        $products = Product::with('variants')->where('type', 'product')->where('manage_stock', true)
            ->when($search, fn ($query) => $query->where(fn ($query) => $query->where('product_name', 'like', '%'.$search.'%')->orWhere('sku', 'like', '%'.$search.'%')->orWhere('barcode', 'like', '%'.$search.'%')))
            ->latest()->paginate(10)->withQueryString();

        $expiryAlert = $request->user()->tenant?->hasModule('goods') ? $this->expiringCount() : 0;
        $reorderGroups = ReorderSuggestion::groups($request->user()->tenant_id);

        return view('inventory.index', compact('products', 'expiryAlert', 'reorderGroups'));
    }

    public function quick(Request $request, StockAdjustment $stock)
    {
        $data = $request->validate([
            'product_id' => 'required|integer',
            'operation_key' => 'required|uuid',
            'quantity' => 'required|numeric|decimal:0,3|gt:0|max:1000000',
            'purchase_price' => 'nullable|numeric|min:0|max:100000000',
            'note' => 'nullable|string|max:255',
            'expires_at' => 'nullable|date|after:2000-01-01|before:2100-01-01',
            'batch_code' => 'nullable|string|max:60',
        ]);
        $batch = array_intersect_key($data, array_flip(['expires_at', 'batch_code']));
        $data = array_diff_key($data, $batch);
        $data['type'] = 'stock_in';
        $data['note'] = $data['note'] ?? 'Tambah stok cepat';
        $movement = $stock->product($request->user(), $data);
        if (! empty($batch['expires_at']) && $request->user()->tenant?->hasModule('goods')
            && ! ProductBatch::where('stock_movement_id', $movement->id)->exists()) {
            ProductBatch::create(['tenant_id' => $request->user()->tenant_id, 'product_id' => $movement->product_id, 'stock_movement_id' => $movement->id,
                'batch_code' => $batch['batch_code'] ?? null, 'expires_at' => $batch['expires_at'], 'quantity' => $movement->quantity]);
        }

        return back()->with('success', 'Stok masuk tersimpan. Modal rata-rata diperbarui jika harga modal diisi. Pembayaran pembelian belum dicatat sebagai pengeluaran kas.');
    }

    public function adjust(Request $request, StockAdjustment $stock)
    {
        $data = $request->validate([
            'product_id' => 'required|integer',
            'variant_id' => 'nullable|integer',
            'type' => 'required|in:stock_in,stock_out,adjustment',
            'quantity' => 'required|numeric|decimal:0,3|min:0|max:1000000000',
            'note' => 'required|string|max:255',
        ]);
        $stock->product($request->user(), $data);

        return back()->with('success', 'Stok kasir dan inventori berhasil diperbarui.');
    }

    /** Batch dengan tanggal kedaluwarsa; sisa diperkirakan dari stok sekarang (barang lama dianggap terjual duluan). */
    public function expiry(Request $request)
    {
        $days = (int) ($request->validate(['days' => 'nullable|integer|min:1|max:365'])['days'] ?? 30);
        $batches = ProductBatch::with('product:id,product_name,stock,base_unit,sku')->whereNull('cleared_at')->get()
            ->groupBy('product_id')
            ->flatMap(fn ($rows) => ProductBatch::withRemaining($rows, (float) $rows->first()->product?->stock))
            ->filter(fn ($batch) => $batch->product && $batch->remaining > 0)
            ->sortBy(fn ($batch) => $batch->expires_at->timestamp)->values();
        $today = now()->startOfDay();
        $expired = $batches->filter(fn ($batch) => $batch->expires_at->lt($today))->count();
        $soon = $batches->filter(fn ($batch) => $batch->expires_at->gte($today) && $batch->expires_at->lte($today->copy()->addDays($days)))->count();

        $reorderGroups = ReorderSuggestion::groups($request->user()->tenant_id);

        return view('inventory.expiry', compact('batches', 'days', 'expired', 'soon', 'today', 'reorderGroups'));
    }

    private function expiringCount(int $days = 30): int
    {
        $limit = now()->startOfDay()->addDays($days);

        return ProductBatch::with('product:id,stock')->whereNull('cleared_at')->get()->groupBy('product_id')
            ->flatMap(fn ($rows) => ProductBatch::withRemaining($rows, (float) $rows->first()->product?->stock))
            ->filter(fn ($batch) => $batch->remaining > 0 && $batch->expires_at->lte($limit))->count();
    }

    public function clearBatch(Request $request, ProductBatch $batch, StockAdjustment $stock)
    {
        abort_unless($batch->tenant_id === $request->user()->tenant_id, 404);
        $data = $request->validate(['discard' => 'sometimes|boolean']);
        if ($request->boolean('discard') && ! $batch->cleared_at) {
            $rows = ProductBatch::where('product_id', $batch->product_id)->whereNull('cleared_at')->get();
            $remaining = (float) (ProductBatch::withRemaining($rows, (float) $batch->product->stock)->firstWhere('id', $batch->id)?->remaining ?? 0);
            if ($remaining > 0) {
                $stock->product($request->user(), ['product_id' => $batch->product_id, 'type' => 'stock_out', 'quantity' => $remaining,
                    'note' => 'Barang kedaluwarsa dibuang'.($batch->batch_code ? ' (batch '.$batch->batch_code.')' : '')]);
            }
        }
        $batch->update(['cleared_at' => now()]);

        return back()->with('success', $request->boolean('discard') ? 'Batch ditandai dibuang dan stok dikurangi.' : 'Batch ditandai sudah habis.');
    }

    public function history()
    {
        $movements = StockMovement::with(['product', 'material', 'user'])->latest()->paginate(20);

        return view('inventory.history', compact('movements'));
    }
}
