<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\StockAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Size × colour grid for retail products; each cell is one product_variants row with its own stock. */
class VariantMatrixController extends Controller
{
    public function show(Request $request, Product $product)
    {
        $this->guard($request, $product);
        $variants = $product->variants()->orderBy('id')->get();
        $sizes = $variants->pluck('size')->filter()->unique()->values();
        $colors = $variants->pluck('color')->filter()->unique()->values();
        $grid = $variants->filter(fn ($v) => $v->size || $v->color)->keyBy(fn ($v) => ($v->size ?? '').'|'.($v->color ?? ''));
        $others = $variants->reject(fn ($v) => $v->size || $v->color)->values();

        return view('products.variants', compact('product', 'sizes', 'colors', 'grid', 'others', 'variants'));
    }

    public function generate(Request $request, Product $product)
    {
        $this->guard($request, $product);
        $data = $request->validate([
            'sizes' => 'nullable|string|max:300',
            'colors' => 'nullable|string|max:300',
            'price' => 'nullable|integer|min:0|max:100000000',
            'stock' => 'nullable|integer|min:0|max:1000000',
        ]);
        $split = fn ($text) => collect(explode(',', (string) $text))->map(fn ($v) => Str::limit(trim($v), 40, ''))->filter()->unique()->values();
        $sizes = $split($data['sizes'] ?? '');
        $colors = $split($data['colors'] ?? '');
        if ($sizes->isEmpty() && $colors->isEmpty()) {
            throw ValidationException::withMessages(['sizes' => 'Isi minimal satu ukuran atau warna.']);
        }
        $sizes = $sizes->isEmpty() ? collect([null]) : $sizes;
        $colors = $colors->isEmpty() ? collect([null]) : $colors;
        if ($sizes->count() * $colors->count() > 120) {
            throw ValidationException::withMessages(['sizes' => 'Maksimal 120 kombinasi sekali buat.']);
        }
        $created = 0;
        DB::transaction(function () use ($product, $sizes, $colors, $data, &$created) {
            $existing = $product->variants()->lockForUpdate()->get();
            foreach ($sizes as $size) {
                foreach ($colors as $color) {
                    if ($existing->contains(fn ($v) => (string) $v->size === (string) $size && (string) $v->color === (string) $color)) {
                        continue;
                    }
                    $name = collect([$size, $color])->filter()->implode(' / ');
                    $sku = Str::limit(($product->sku ?: 'VAR-'.$product->id).'-'.Str::upper(Str::slug($name)), 240, '');
                    if ($product->variants()->where('sku', $sku)->exists()) {
                        $sku .= '-'.Str::upper(Str::random(4));
                    }
                    $product->variants()->create([
                        'name' => $name, 'size' => $size, 'color' => $color, 'sku' => $sku,
                        'price' => $data['price'] ?? (int) $product->sell_price, 'stock' => $data['stock'] ?? 0,
                    ]);
                    $created++;
                }
            }
        });
        Cache::forget("tenant_{$product->tenant_id}_products_pos");

        return back()->with('success', $created ? $created.' varian baru dibuat.' : 'Semua kombinasi sudah ada.');
    }

    public function update(Request $request, Product $product, StockAdjustment $adjustment)
    {
        $this->guard($request, $product);
        $data = $request->validate([
            'stock' => 'array', 'stock.*' => 'nullable|integer|min:0|max:1000000',
            'price' => 'array', 'price.*' => 'nullable|integer|min:0|max:100000000',
        ]);
        $variants = $product->variants()->get()->keyBy('id');
        $changed = 0;
        foreach ($data['price'] ?? [] as $id => $price) {
            $variant = $variants->get((int) $id);
            if ($variant && $price !== null && (int) $variant->price !== (int) $price) {
                $variant->update(['price' => (int) $price]);
                $changed++;
            }
        }
        foreach ($data['stock'] ?? [] as $id => $stock) {
            $variant = $variants->get((int) $id);
            if (! $variant || $stock === null || (float) $variant->stock === (float) $stock) {
                continue;
            }
            if ($product->manage_stock) {
                $adjustment->product($request->user(), [
                    'product_id' => $product->id, 'variant_id' => $variant->id, 'type' => 'adjustment',
                    'quantity' => (int) $stock, 'note' => 'Atur stok varian '.$variant->name,
                ]);
            } else {
                $variant->update(['stock' => (int) $stock]);
            }
            $changed++;
        }
        Cache::forget("tenant_{$product->tenant_id}_products_pos");

        return back()->with('success', $changed ? 'Harga & stok varian tersimpan.' : 'Tidak ada perubahan.');
    }

    public function destroy(Request $request, Product $product, ProductVariant $variant)
    {
        $this->guard($request, $product);
        abort_unless($variant->product_id === $product->id, 404);
        if ($product->orderItems()->where('variant_id', $variant->id)->exists()) {
            throw ValidationException::withMessages(['variant' => 'Varian sudah pernah terjual, jadi tidak bisa dihapus. Set stoknya ke 0 saja.']);
        }
        $variant->delete();
        Cache::forget("tenant_{$product->tenant_id}_products_pos");

        return back()->with('success', 'Varian dihapus.');
    }

    private function guard(Request $request, Product $product): void
    {
        abort_unless($product->tenant_id === $request->user()->tenant_id, 404);
        abort_unless($product->type === 'product', 404);
    }
}
