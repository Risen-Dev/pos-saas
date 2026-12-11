<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Models\User;
use App\Support\NumberFormat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pindahkan stok barang dari outlet yang sedang dibuka ke outlet lain milik pemilik yang sama.
 * Barang dicocokkan lewat SKU (varian lewat SKU varian atau namanya). Stok asal dikurangi dan
 * stok tujuan ditambah dalam satu transaksi database, dengan riwayat stok di kedua outlet.
 */
class StockTransfer
{
    /**
     * @param  array{target_id: int, operation_key: string, note?: ?string, lines: array<int, array{product_id: int, variant_id?: ?int, quantity: float|string}>}  $data
     */
    public function send(User $actor, array $data): int
    {
        $source = $actor->tenants()->findOrFail($actor->tenant_id);
        $target = $actor->tenants()->findOrFail($data['target_id']);
        if ($source->id === $target->id) {
            throw ValidationException::withMessages(['target_id' => 'Pilih outlet tujuan yang berbeda.']);
        }
        $hash = hash('sha256', json_encode([$actor->id, $source->id, $data]));

        $transferId = DB::transaction(function () use ($actor, $source, $target, $data, $hash) {
            // Kunci kedua outlet dengan urutan id tetap agar dua transfer berlawanan arah tidak saling menunggu.
            Tenant::whereIn('id', [$source->id, $target->id])->orderBy('id')->lockForUpdate()->get();
            $existing = DB::table('stock_transfers')->where('operation_key', $data['operation_key'])->first();
            if ($existing) {
                if ($existing->request_hash !== $hash) {
                    throw ValidationException::withMessages(['lines' => 'Referensi transfer sudah dipakai untuk isi berbeda.']);
                }

                return (int) $existing->id;
            }

            $transferId = DB::table('stock_transfers')->insertGetId([
                'source_tenant_id' => $source->id, 'target_tenant_id' => $target->id, 'user_id' => $actor->id,
                'operation_key' => $data['operation_key'], 'request_hash' => $hash, 'note' => $data['note'] ?? null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $summary = [];
            $seen = [];
            foreach ($data['lines'] as $index => $line) {
                $field = "lines.$index.product_id";
                $product = Product::withoutGlobalScopes()->where('tenant_id', $source->id)->whereKey($line['product_id'])->lockForUpdate()->first();
                if (! $product || $product->type !== 'product' || ! $product->manage_stock) {
                    throw ValidationException::withMessages([$field => 'Pilih barang yang stoknya dilacak di outlet ini.']);
                }
                $sourceVariant = ! empty($line['variant_id']) ? $product->variants()->whereKey($line['variant_id'])->lockForUpdate()->first() : null;
                if (! empty($line['variant_id']) && ! $sourceVariant) {
                    throw ValidationException::withMessages([$field => 'Varian '.$product->product_name.' tidak ditemukan.']);
                }
                if (! $sourceVariant && $product->variants()->exists()) {
                    throw ValidationException::withMessages([$field => 'Pilih varian '.$product->product_name.' yang dipindahkan.']);
                }
                $key = $product->id.'-'.($sourceVariant?->id ?? 0);
                if (isset($seen[$key])) {
                    throw ValidationException::withMessages([$field => $product->product_name.' tercantum dua kali. Gabungkan jumlahnya.']);
                }
                $seen[$key] = true;
                $quantity = (float) $line['quantity'];
                RetailQuantity::requireWhole($quantity, $product->allow_fraction);
                $from = $sourceVariant ?? $product;
                if (RetailQuantity::ticks($from->stock) < RetailQuantity::ticks($quantity)) {
                    throw ValidationException::withMessages(["lines.$index.quantity" => 'Stok '.$product->product_name.($sourceVariant ? ' · '.$sourceVariant->name : '').' di outlet ini hanya '.NumberFormat::quantity($from->stock).'.']);
                }

                $targetProduct = Product::withoutGlobalScopes()->where('tenant_id', $target->id)->where('type', 'product')
                    ->whereRaw('LOWER(sku) = ?', [mb_strtolower($product->sku)])->lockForUpdate()->first();
                if (! $targetProduct) {
                    throw ValidationException::withMessages([$field => $product->product_name.' (SKU '.$product->sku.') belum ada di '.$target->name.'. Salin katalog ke outlet itu dulu.']);
                }
                if (! $targetProduct->manage_stock) {
                    throw ValidationException::withMessages([$field => 'Aktifkan pelacakan stok '.$targetProduct->product_name.' di '.$target->name.' dulu.']);
                }
                $targetVariant = null;
                if ($sourceVariant) {
                    $targetVariant = $targetProduct->variants()->lockForUpdate()->get()->first(fn ($variant) => ($sourceVariant->sku && $variant->sku && mb_strtolower($variant->sku) === mb_strtolower($sourceVariant->sku))
                        || mb_strtolower($variant->name) === mb_strtolower($sourceVariant->name));
                    if (! $targetVariant) {
                        throw ValidationException::withMessages([$field => 'Varian '.$sourceVariant->name.' belum ada di '.$target->name.'.']);
                    }
                } elseif ($targetProduct->variants()->exists()) {
                    throw ValidationException::withMessages([$field => $targetProduct->product_name.' di '.$target->name.' memakai varian, sedangkan di sini tidak.']);
                }
                $to = $targetVariant ?? $targetProduct;
                $name = $product->product_name.($sourceVariant ? ' · '.$sourceVariant->name : '');

                $fromBefore = (float) $from->stock;
                $from->update(['stock' => RetailQuantity::number(RetailQuantity::ticks($fromBefore) - RetailQuantity::ticks($quantity))]);
                $toBefore = (float) $to->stock;
                $toChanges = ['stock' => RetailQuantity::number(RetailQuantity::ticks($toBefore) + RetailQuantity::ticks($quantity))];
                if (! $targetVariant && $product->cost_price > 0) {
                    // Harga pokok tujuan mengikuti rata-rata tertimbang, seperti stok masuk dari pemasok.
                    $toChanges['cost_price'] = round((max(0, $toBefore) * $targetProduct->cost_price + $quantity * $product->cost_price) / (max(0, $toBefore) + $quantity), 2);
                }
                $to->update($toChanges);

                $itemId = DB::table('stock_transfer_items')->insertGetId([
                    'stock_transfer_id' => $transferId, 'source_product_id' => $product->id, 'target_product_id' => $targetProduct->id,
                    'source_variant_id' => $sourceVariant?->id, 'target_variant_id' => $targetVariant?->id,
                    'product_name' => $name, 'quantity' => $quantity, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $common = ['user_id' => $actor->id, 'quantity' => $quantity, 'reference_type' => 'stock_transfer_item', 'reference_id' => $itemId];
                StockMovement::withoutGlobalScopes()->create($common + ['tenant_id' => $source->id, 'product_id' => $product->id, 'type' => 'stock_out',
                    'before_stock' => $fromBefore, 'after_stock' => $from->stock, 'note' => 'Transfer ke '.$target->name.($sourceVariant ? ' ('.$sourceVariant->name.')' : '')]);
                StockMovement::withoutGlobalScopes()->create($common + ['tenant_id' => $target->id, 'product_id' => $targetProduct->id, 'type' => 'stock_in',
                    'before_stock' => $toBefore, 'after_stock' => $to->stock, 'note' => 'Transfer dari '.$source->name.($targetVariant ? ' ('.$targetVariant->name.')' : '')]);
                $summary[] = NumberFormat::quantity($quantity).' '.$name;
            }

            $details = implode(', ', $summary).(empty($data['note']) ? '' : '; catatan: '.$data['note']);
            ActivityLog::withoutGlobalScopes()->create(['tenant_id' => $source->id, 'user_id' => $actor->id, 'action' => 'stock.transfer_out', 'description' => 'Transfer stok #'.$transferId.' ke '.$target->name.': '.$details]);
            ActivityLog::withoutGlobalScopes()->create(['tenant_id' => $target->id, 'user_id' => $actor->id, 'action' => 'stock.transfer_in', 'description' => 'Transfer stok #'.$transferId.' dari '.$source->name.': '.$details]);

            return $transferId;
        }, 3);

        Cache::forget("tenant_{$source->id}_products_pos");
        Cache::forget("tenant_{$target->id}_products_pos");

        return $transferId;
    }
}
