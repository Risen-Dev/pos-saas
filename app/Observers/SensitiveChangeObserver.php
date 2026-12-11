<?php

namespace App\Observers;

use App\Models\Customer;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WithdrawlRequest;
use App\Services\AuditTrail;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes the activity log for changes that move money, access or prices. Stock changes made by
 * sales are not logged here (they already have stock movements); manual stock changes are logged
 * where they happen (StockAdjustment, stock take).
 */
class SensitiveChangeObserver
{
    public function created(Model $model): void
    {
        match (true) {
            $model instanceof Subscription => $this->log('plan.subscribed', 'Paket '.($model->plan?->name ?? '#'.$model->plan_id).' aktif sampai '.($model->end_date ?? 'tanpa batas waktu').' ('.$model->status.').', $model->tenant_id),
            $model instanceof WithdrawlRequest => $this->log('finance.withdrawal.requested', 'Pengajuan tarik dana '.AuditTrail::rupiah($model->amount).' ke '.$model->bank_name.' ('.$model->reference_number.').', $model->tenant_id),
            $model instanceof Discount => $this->log('discount.created', 'Promo "'.$model->name.'" dibuat: '.$this->discountValue($model).'.', $model->tenant_id),
            $model instanceof User && $model->tenant_id && auth()->check() => $this->log('user.created', 'Pengguna '.$model->name.' ditambahkan sebagai '.$model->role.'.', $model->tenant_id),
            default => null,
        };
    }

    public function updated(Model $model): void
    {
        $changes = [];
        $action = null;
        $tenantId = $model->tenant_id ?? null;

        if ($model instanceof Product) {
            $action = 'product.price_changed';
            $changes = $this->diff($model, ['sell_price' => 'harga jual', 'cost_price' => 'harga modal'], true);
            $label = 'Produk "'.$model->product_name.'"';
        } elseif ($model instanceof ProductVariant) {
            $action = 'product.price_changed';
            $changes = $this->diff($model, ['price' => 'harga varian'], true);
            $tenantId = $model->product?->tenant_id;
            $label = 'Varian "'.$model->name.'" pada '.($model->product?->product_name ?? 'produk');
        } elseif ($model instanceof User) {
            $action = 'user.access_changed';
            $changes = $this->diff($model, ['role' => 'peran', 'email' => 'email']);
            $label = 'Pengguna '.$model->name;
        } elseif ($model instanceof Subscription) {
            $action = 'plan.changed';
            $changes = $this->diff($model, ['plan_id' => 'paket', 'status' => 'status', 'end_date' => 'berlaku sampai']);
            $label = 'Langganan';
        } elseif ($model instanceof WithdrawlRequest) {
            $action = 'finance.withdrawal.updated';
            $changes = $this->diff($model, ['status' => 'status', 'amount' => 'jumlah']);
            $label = 'Tarik dana '.$model->reference_number;
        } elseif ($model instanceof Discount) {
            $action = 'discount.updated';
            $changes = $this->diff($model, ['value' => 'nilai', 'type' => 'jenis', 'is_active' => 'aktif']);
            $label = 'Promo "'.$model->name.'"';
        } elseif ($model instanceof Setting) {
            $action = 'settings.changed';
            $changes = $this->diff($model, ['value' => $model->key]);
            $label = 'Pengaturan';
        } elseif ($model instanceof Customer) {
            $action = 'customer.debt_changed';
            // Sales add to the debt at the till; only changes made elsewhere (payments, corrections) are logged.
            $changes = auth()->check() && ! request()->routeIs('pos.*', 'offline.*') ? $this->diff($model, ['total_debt' => 'sisa bon'], true) : [];
            $label = 'Pelanggan '.$model->name;
        }

        if ($action && $changes && $tenantId) {
            $this->log($action, $label.': '.implode('; ', $changes).'.', $tenantId);
        }
    }

    public function deleted(Model $model): void
    {
        $tenantId = $model->tenant_id ?? ($model instanceof ProductVariant ? $model->product?->tenant_id : null);
        $description = match (true) {
            $model instanceof Product => 'Produk "'.$model->product_name.'" dihapus.',
            $model instanceof ProductVariant => 'Varian "'.$model->name.'" dihapus.',
            $model instanceof Customer => 'Pelanggan '.$model->name.' dihapus (sisa bon '.AuditTrail::rupiah($model->total_debt).').',
            $model instanceof Discount => 'Promo "'.$model->name.'" dihapus.',
            $model instanceof User => 'Pengguna '.$model->name.' ('.$model->role.') dihapus.',
            default => null,
        };
        if ($description && $tenantId) {
            $this->log(str(class_basename($model))->snake().'.deleted', $description, $tenantId);
        }
    }

    private function diff(Model $model, array $fields, bool $money = false): array
    {
        $lines = [];
        foreach ($fields as $field => $label) {
            if (! $model->wasChanged($field)) {
                continue;
            }
            $old = $model->getOriginal($field);
            $new = $model->getAttribute($field);
            if ($money && round((float) $old, 2) === round((float) $new, 2)) {
                continue;
            }
            $format = fn ($value) => $money ? AuditTrail::rupiah($value) : (is_bool($value) ? ($value ? 'ya' : 'tidak') : (string) ($value ?? '-'));
            $lines[] = $label.' '.$format($old).' → '.$format($new);
        }

        return $lines;
    }

    private function discountValue(Discount $discount): string
    {
        return $discount->type === 'percentage' ? rtrim(rtrim((string) $discount->value, '0'), '.').'%' : AuditTrail::rupiah($discount->value);
    }

    private function log(string $action, string $description, ?int $tenantId): void
    {
        app(AuditTrail::class)->record($action, $description, $tenantId);
    }
}
