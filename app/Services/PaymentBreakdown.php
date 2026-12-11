<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rekap penerimaan per metode. Nota satu metode dihitung dari grand_total-nya; nota beberapa metode
 * dipecah sesuai baris pembayarannya, sehingga Rp100.000 = Rp50.000 tunai + Rp50.000 QRIS toko
 * muncul di dua baris, bukan satu baris "Beberapa metode".
 */
final class PaymentBreakdown
{
    /**
     * @param  Builder<Order>  $orders  nota yang sudah difilter (tenant, status, periode)
     * @return Collection<int, object{payment_method: string, total_amount: float, amount: float, platform_fee: float}>
     */
    public function fromOrders(Builder $orders): Collection
    {
        $feeRate = (float) config('platform.qris_gateway_fee_rate', 0);
        $single = (clone $orders)->where('payment_method', '!=', 'split')
            ->select('payment_method')->selectRaw('SUM(grand_total) as total')
            ->groupBy('payment_method')->pluck('total', 'payment_method');
        $split = DB::table('payments')->whereIn('order_id', (clone $orders)->where('payment_method', 'split')->select('orders.id'))
            ->select('payment_method')->selectRaw('SUM(amount) as total')
            ->groupBy('payment_method')->pluck('total', 'payment_method');

        return collect(array_keys($single->all() + $split->all()))->map(function (string $method) use ($orders, $single, $split, $feeRate) {
            $total = (float) ($single[$method] ?? 0) + (float) ($split[$method] ?? 0);

            return (object) [
                'payment_method' => $method,
                'total_amount' => $total,
                'amount' => $total,
                'platform_fee' => $method === 'midtrans' ? $this->midtransFee($orders, $feeRate) : 0.0,
            ];
        })->sortByDesc('total_amount')->values();
    }

    private function midtransFee(Builder $orders, float $rate): float
    {
        // Rounded per order, like each settlement into the wallet.
        return (float) (clone $orders)->where('payment_method', 'midtrans')->selectRaw('SUM(ROUND(grand_total * ?, 0)) as fee', [$rate])->value('fee');
    }
}
