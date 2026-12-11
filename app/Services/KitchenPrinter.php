<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use App\Support\NumberFormat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Printer dapur jaringan (ESC/POS, umumnya port 9100) lewat aplikasi jembatan di toko.
 * Server menyimpan antrean tiket; jembatan mengambilnya dengan token outlet, mengirim ke
 * printer, lalu melaporkan berhasil/gagal. Tiket cetak manual tetap jadi cadangan.
 */
class KitchenPrinter
{
    /** Jembatan dianggap terhubung bila menghubungi server dalam selang waktu ini. */
    public const ONLINE_SECONDS = 60;

    /** Tiket yang diambil tapi tidak dilaporkan dalam selang ini dicoba lagi. */
    public const CLAIM_TIMEOUT_SECONDS = 45;

    public const MAX_ATTEMPTS = 3;

    public const KEYS = ['kitchen_printer_active', 'kitchen_printer_host', 'kitchen_printer_port', 'kitchen_printer_paper', 'kitchen_bridge_token', 'kitchen_bridge_seen_at'];

    public function settings(int $tenantId): array
    {
        $values = Setting::withoutGlobalScopes()->where('tenant_id', $tenantId)->whereIn('key', self::KEYS)->pluck('value', 'key');
        $seen = $values['kitchen_bridge_seen_at'] ?? null;

        return [
            'active' => ($values['kitchen_printer_active'] ?? '0') === '1',
            'host' => (string) ($values['kitchen_printer_host'] ?? ''),
            'port' => (int) ($values['kitchen_printer_port'] ?? 9100) ?: 9100,
            'paper' => (int) ($values['kitchen_printer_paper'] ?? 58) === 80 ? 80 : 58,
            'has_token' => ! empty($values['kitchen_bridge_token']),
            'seen_at' => $seen ? Carbon::parse($seen) : null,
            'online' => $seen && Carbon::parse($seen)->gt(now()->subSeconds(self::ONLINE_SECONDS)),
        ];
    }

    public function save(int $tenantId, array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::withoutGlobalScopes()->updateOrCreate(['tenant_id' => $tenantId, 'key' => $key], ['value' => $value]);
        }
    }

    /** Buat token jembatan baru (yang lama langsung tidak berlaku). Token asli hanya ditampilkan sekali. */
    public function issueToken(int $tenantId): string
    {
        $token = 'gpk_'.Str::random(40);
        $this->save($tenantId, ['kitchen_bridge_token' => hash('sha256', $token)]);

        return $token;
    }

    public function tenantForToken(?string $token): ?int
    {
        if (! $token || ! str_starts_with($token, 'gpk_')) {
            return null;
        }
        $tenantId = Setting::withoutGlobalScopes()->where('key', 'kitchen_bridge_token')->where('value', hash('sha256', $token))->value('tenant_id');

        return $tenantId ? (int) $tenantId : null;
    }

    /** Masukkan tiket ke antrean printer bila printer dapur outlet ini aktif. Tidak pernah menggagalkan pesanan. */
    public function queue(Order $order): bool
    {
        if (! $order->kitchen_status || $order->payment_status !== 'paid') {
            return false;
        }
        $settings = $this->settings($order->tenant_id);
        if (! $settings['active'] || $settings['host'] === '') {
            return false;
        }
        DB::table('kitchen_print_jobs')->insert(['tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);

        return true;
    }

    /** Ambil tiket yang menunggu (dan yang macet) untuk dicetak jembatan, lengkap dengan data ESC/POS. */
    public function claim(int $tenantId, int $limit = 5): array
    {
        $settings = $this->settings($tenantId);
        $this->save($tenantId, ['kitchen_bridge_seen_at' => now()->toDateTimeString()]);
        if (! $settings['active'] || $settings['host'] === '') {
            return [];
        }

        $jobs = DB::transaction(function () use ($tenantId, $limit) {
            $jobs = DB::table('kitchen_print_jobs')->where('tenant_id', $tenantId)
                ->where(fn ($query) => $query->where('status', 'pending')
                    ->orWhere(fn ($stale) => $stale->where('status', 'printing')->where('claimed_at', '<', now()->subSeconds(self::CLAIM_TIMEOUT_SECONDS))))
                ->orderBy('id')->limit($limit)->lockForUpdate()->get();
            foreach ($jobs as $job) {
                if ($job->attempts >= self::MAX_ATTEMPTS) {
                    DB::table('kitchen_print_jobs')->where('id', $job->id)->update(['status' => 'failed', 'error' => $job->error ?: 'Printer tidak menjawab.', 'updated_at' => now()]);

                    continue;
                }
                DB::table('kitchen_print_jobs')->where('id', $job->id)->update(['status' => 'printing', 'claimed_at' => now(), 'attempts' => $job->attempts + 1, 'updated_at' => now()]);
            }

            return $jobs->filter(fn ($job) => $job->attempts < self::MAX_ATTEMPTS);
        });

        $orders = Order::withoutGlobalScopes()->with(['items', 'user:id,name'])->where('tenant_id', $tenantId)->whereIn('id', $jobs->pluck('order_id'))->get()->keyBy('id');

        return $jobs->map(fn ($job) => [
            'id' => $job->id,
            'host' => $settings['host'],
            'port' => $settings['port'],
            'data' => base64_encode($this->escpos($orders[$job->order_id], $settings['paper'])),
        ])->values()->all();
    }

    public function report(int $tenantId, int $jobId, bool $printed, ?string $error): bool
    {
        $job = DB::table('kitchen_print_jobs')->where('tenant_id', $tenantId)->where('id', $jobId)->first();
        if (! $job || $job->status === 'printed') {
            return (bool) $job;
        }
        DB::table('kitchen_print_jobs')->where('id', $jobId)->update($printed
            ? ['status' => 'printed', 'printed_at' => now(), 'error' => null, 'updated_at' => now()]
            : ['status' => $job->attempts >= self::MAX_ATTEMPTS ? 'failed' : 'pending', 'error' => Str::limit((string) $error, 250, ''), 'updated_at' => now()]);

        return true;
    }

    /**
     * Status cetak terakhir per pesanan untuk tampilan dapur/kasir:
     * printed, waiting (baru dikirim), late (belum tercetak > 1 menit), failed. Pesanan tanpa antrean tidak ada di hasil.
     *
     * @return array<int, array{status: string, error: ?string}>
     */
    public function statuses(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }
        $latest = DB::table('kitchen_print_jobs')->whereIn('order_id', $orderIds)->orderBy('id')->get()->keyBy('order_id');

        return $latest->map(fn ($job) => [
            'status' => match (true) {
                $job->status === 'printed' => 'printed',
                $job->status === 'failed' => 'failed',
                Carbon::parse($job->created_at)->lt(now()->subMinute()) => 'late',
                default => 'waiting',
            },
            'error' => $job->error,
        ])->all();
    }

    /** Tiket dapur sebagai perintah ESC/POS mentah: besar, tebal, lalu potong kertas. */
    public function escpos(Order $order, int $paper = 58): string
    {
        $width = $paper === 80 ? 48 : 32;
        $esc = "\x1B";
        $gs = "\x1D";
        $text = fn (?string $value) => Str::ascii((string) $value);
        $wrap = fn (string $value, int $cols, string $indent = '') => wordwrap($text($value), $cols, "\n".$indent, true);
        $items = $order->items->filter(fn ($item) => $item->requires_preparation ?? true)->values();
        $items = $items->isEmpty() ? $order->items : $items;
        $heading = $order->order_type === 'dine_in'
            ? ($order->table_number ? 'MEJA '.strtoupper($order->table_number) : 'MAKAN DI TEMPAT')
            : ($order->order_type === 'delivery' ? 'DIANTAR' : 'BAWA PULANG');

        $out = $esc.'@'.$esc."t\x00"; // reset, code page PC437
        $out .= $esc."a\x01".'TIKET DAPUR'."\n";
        $out .= $gs."!\x11".$esc."E\x01".$wrap($heading, intdiv($width, 2))."\n".$gs."!\x00".$esc."E\x00";
        $out .= ($order->sold_at ?? $order->created_at)->timezone(config('app.timezone'))->format('d/m H:i').' - '.Str::limit($order->invoice_number, 16, '')."\n";
        $out .= $esc."a\x00".str_repeat('-', $width)."\n";
        foreach ($items as $item) {
            $qty = NumberFormat::quantity($item->quantity).'x ';
            $out .= $gs."!\x01".$esc."E\x01".$wrap($qty.strtoupper($item->product_name), $width, str_repeat(' ', strlen($qty)))."\n".$gs."!\x00".$esc."E\x00";
            foreach ($item->addons ?? [] as $addon) {
                $out .= $wrap('   + '.($addon['name'] ?? ''), $width, '     ')."\n";
            }
            if ($item->note) {
                $out .= $wrap('   * '.$item->note, $width, '     ')."\n";
            }
        }
        if ($order->note) {
            $out .= str_repeat('-', $width)."\n".$wrap('CATATAN: '.$order->note, $width)."\n";
        }
        $out .= str_repeat('-', $width)."\n";
        $out .= $esc."a\x01".'Kasir: '.$text($order->user->name ?? '-')."\n";
        $out .= "\n\n\n".$gs."V\x42\x00"; // feed, partial cut

        return $out;
    }
}
