<?php

namespace App\Services;

use App\Models\Order;
use App\Support\PaymentMethod;
use Illuminate\Support\Facades\URL;

/** Plain-text receipt for WhatsApp, plus the signed public link customers can open without an account. */
class ReceiptText
{
    public function publicUrl(Order $order): string
    {
        return URL::signedRoute('receipts.public', ['order' => $order->id]);
    }

    public function for(Order $order): string
    {
        $order->loadMissing(['items', 'tenant']);
        $money = fn ($value) => 'Rp '.number_format((float) $value, 0, ',', '.');
        $lines = ['*'.$order->tenant->name.'*', 'Struk '.$order->invoice_number, ($order->sold_at ?? $order->created_at)->timezone(config('app.timezone'))->translatedFormat('d M Y H:i'), ''];
        foreach ($order->items as $item) {
            $lines[] = $this->quantity($item->quantity).' x '.$item->product_name.' = '.$money($item->subtotal);
        }
        $lines[] = '';
        $lines[] = 'Subtotal: '.$money($order->subtotal);
        if ((float) $order->discount > 0) {
            $lines[] = 'Diskon: -'.$money($order->discount);
        }
        if ((float) $order->loyalty_discount > 0) {
            $lines[] = 'Potongan member: -'.$money($order->loyalty_discount);
        }
        if ((float) $order->service_charge > 0) {
            $lines[] = 'Service charge: '.$money($order->service_charge);
        }
        if ((float) $order->tax > 0) {
            $lines[] = 'Pajak: '.$money($order->tax);
        }
        $lines[] = '*Total: '.$money($order->grand_total).'*';
        if ($order->payment_status === 'paid') {
            $lines[] = 'Dibayar ('.($order->payment_method === 'split' ? PaymentMethod::summary($order) : $this->method($order->payment_method)).'): '.$money($order->paid_amount);
            if ((float) $order->change_amount > 0) {
                $lines[] = 'Kembalian: '.$money($order->change_amount);
            }
        } else {
            $lines[] = 'Status: belum lunas'.($order->debt_due_date ? ', jatuh tempo '.$order->debt_due_date->translatedFormat('d M Y') : '');
        }
        $lines[] = '';
        $lines[] = 'Lihat struk: '.$this->publicUrl($order);
        $lines[] = 'Terima kasih!';

        return implode("\n", $lines);
    }

    private function quantity(mixed $quantity): string
    {
        return rtrim(rtrim(number_format((float) $quantity, 3, ',', '.'), '0'), ',');
    }

    private function method(string $method): string
    {
        return ['cash' => 'tunai', 'midtrans' => 'QRIS', 'transfer' => 'transfer', 'qris_manual' => 'QRIS toko'][$method] ?? $method;
    }
}
