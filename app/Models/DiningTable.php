<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class DiningTable extends Model
{
    use BelongsToTenant;

    /** Bentuk kotak meja di denah: kotak, bulat, atau memanjang (meja panjang/bar). */
    public const SHAPES = ['square' => 'Kotak', 'round' => 'Bulat', 'wide' => 'Panjang'];

    protected $fillable = ['tenant_id', 'name', 'area', 'seats', 'sort', 'pos_x', 'pos_y', 'shape', 'occupied_since', 'current_order_id'];

    protected $casts = ['occupied_since' => 'datetime', 'pos_x' => 'integer', 'pos_y' => 'integer'];

    /** Data denah untuk kasir dan halaman meja: posisi, bentuk, dan status kosong/terisi. */
    public static function planData(): array
    {
        return static::with('currentOrder:id,grand_total')->orderBy('sort')->orderBy('name')->get()
            ->map(fn (self $table) => [
                'id' => $table->id, 'name' => $table->name, 'area' => $table->area ?: 'Semua meja', 'seats' => $table->seats,
                'shape' => $table->shape ?: 'square', 'x' => $table->pos_x, 'y' => $table->pos_y,
                'busy' => (bool) $table->occupied_since,
                'since' => $table->occupied_since?->format('H:i'),
                'total' => $table->currentOrder ? (float) $table->currentOrder->grand_total : null,
            ])->values()->all();
    }

    public function currentOrder()
    {
        return $this->belongsTo(Order::class, 'current_order_id');
    }

    /** Mark the table named on a dine-in order as occupied, keeping the time it was first taken. */
    public static function occupyFor(Order $order): void
    {
        if ($order->order_type !== 'dine_in' || blank($order->table_number)) {
            return;
        }
        $table = static::withoutGlobalScopes()->where('tenant_id', $order->tenant_id)->where('name', trim($order->table_number))->first();
        $table?->update(['occupied_since' => $table->occupied_since ?? now(), 'current_order_id' => $order->id]);
    }
}
