<?php

namespace App\Support;

use App\Models\Order;

final class PaymentMethod
{
    public const LABELS = [
        'cash' => 'Tunai',
        'midtrans' => 'QRIS otomatis',
        'transfer' => 'Transfer bank (manual)',
        'qris_manual' => 'QRIS toko (manual)',
        'split' => 'Beberapa metode',
    ];

    /**
     * Metode yang boleh digabung dalam satu nota. QRIS otomatis tidak termasuk: lunasnya baru
     * diketahui lewat webhook, sementara bagian tunai sudah masuk laci saat kasir menekan konfirmasi.
     */
    public const SPLIT_METHODS = ['cash', 'transfer', 'qris_manual'];

    public static function label(?string $method): string
    {
        return self::LABELS[$method] ?? 'Metode lain';
    }

    /**
     * Bagian pembayaran nota gabungan, sudah dikurangi kembalian: [['method' => 'cash', 'label' => 'Tunai', 'amount' => 50000.0], ...].
     * Nota satu metode mengembalikan array kosong.
     */
    public static function parts(Order $order): array
    {
        if ($order->payment_method !== 'split') {
            return [];
        }

        return $order->payments->sortBy('id')->map(fn ($payment) => [
            'method' => $payment->payment_method,
            'label' => self::label($payment->payment_method),
            'amount' => (float) $payment->amount,
        ])->values()->all();
    }

    /** Label metode untuk struk: nota gabungan ditulis per bagian, mis. "Tunai Rp 50.000 + QRIS toko (manual) Rp 50.000". */
    public static function summary(Order $order): string
    {
        $parts = self::parts($order);
        if ($parts === []) {
            return self::label($order->payment_method);
        }

        return implode(' + ', array_map(fn ($part) => $part['label'].' Rp '.number_format($part['amount'], 0, ',', '.'), $parts));
    }
}
