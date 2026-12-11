<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ProductBatch extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'product_id', 'batch_code', 'expires_at', 'quantity', 'stock_movement_id', 'cleared_at'];

    protected $casts = ['expires_at' => 'date', 'cleared_at' => 'datetime', 'quantity' => 'float'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Perkiraan sisa per batch tanpa mengubah alur kasir: stok sekarang dianggap berasal dari
     * batch yang paling baru masuk (barang lama terjual duluan / FEFO).
     */
    public static function withRemaining(Collection $batches, float $stock): Collection
    {
        $left = max(0, $stock);

        return $batches->sortByDesc(fn ($batch) => [$batch->created_at?->timestamp ?? 0, $batch->id])->map(function ($batch) use (&$left) {
            $batch->remaining = $batch->cleared_at ? 0 : min($left, (float) $batch->quantity);
            $left -= $batch->remaining;

            return $batch;
        });
    }
}
