<?php

namespace App\Http\Controllers;

use App\Models\Order;

/** Digital receipt behind a signed link, so a customer can open it from WhatsApp without an account. */
class PublicReceiptController extends Controller
{
    public function show(int $order)
    {
        $order = Order::withoutGlobalScopes()->with(['items', 'tenant', 'user', 'customer'])->findOrFail($order);

        return response()->view('receipts.public', ['order' => $order])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
