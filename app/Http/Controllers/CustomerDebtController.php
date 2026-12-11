<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Support\WhatsApp;
use Illuminate\Http\Request;

/** Bon reminders: who owes what, what is overdue, and a one-tap WhatsApp message for each customer. */
class CustomerDebtController extends Controller
{
    public function index(Request $request)
    {
        $tenant = $request->user()->tenant;
        $today = today();
        $open = Order::where('payment_method', 'cash')->where('payment_status', 'unpaid')
            ->where('order_status', 'pending')->whereNotNull('customer_id')
            ->get(['id', 'customer_id', 'grand_total', 'paid_amount', 'debt_due_date', 'sold_at', 'created_at'])
            ->groupBy('customer_id');

        $rows = Customer::where('total_debt', '>', 0)->orderByDesc('total_debt')->get()
            ->map(function (Customer $customer) use ($open, $today, $tenant) {
                $orders = $open->get($customer->id, collect());
                $due = $orders->pluck('debt_due_date')->filter()->sort()->first();
                $oldest = $orders->map(fn ($order) => $order->sold_at ?? $order->created_at)->filter()->sort()->first();
                $daysLate = $due && $due->lt($today) ? (int) $due->diffInDays($today) : 0;
                $status = match (true) {
                    $daysLate > 0 => ['overdue', 'Lewat '.$daysLate.' hari'],
                    $due && $due->isSameDay($today) => ['today', 'Jatuh tempo hari ini'],
                    (bool) $due => ['upcoming', 'Jatuh tempo '.$due->translatedFormat('d M')],
                    default => ['none', 'Tanpa jatuh tempo'],
                };
                $amount = 'Rp '.number_format((float) $customer->total_debt, 0, ',', '.');
                $message = 'Halo '.$customer->name.', kami dari '.$tenant->name.'. Sekadar mengingatkan, sisa bon Anda '.$amount
                    .($due ? ' dengan jatuh tempo '.$due->translatedFormat('d M Y') : '')
                    .'. Pembayaran bisa langsung di toko atau hubungi kami. Terima kasih.';

                return [
                    'customer' => $customer,
                    'amount' => $amount,
                    'bon_count' => $orders->count(),
                    'oldest_days' => $oldest ? (int) $oldest->copy()->startOfDay()->diffInDays($today) : null,
                    'due' => $due,
                    'status' => $status[0],
                    'status_label' => $status[1],
                    'phone' => WhatsApp::phone($customer->phone),
                    'whatsapp_url' => WhatsApp::link($customer->phone, $message),
                    'sort' => [$daysLate > 0 ? 0 : ($status[0] === 'today' ? 1 : ($due ? 2 : 3)), $due?->timestamp ?? PHP_INT_MAX, -(float) $customer->total_debt],
                ];
            })
            ->sortBy('sort')->values();

        return view('customers.debts', [
            'rows' => $rows,
            'overdueCount' => $rows->whereIn('status', ['overdue', 'today'])->count(),
            'total' => (float) $rows->sum(fn ($row) => $row['customer']->total_debt),
        ]);
    }
}
