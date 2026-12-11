<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\KitchenPrinter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KitchenController extends Controller
{
    public function index()
    {
        $statuses = ['queued', 'preparing', 'ready'];
        $baseQuery = Order::where('payment_status', 'paid')
            ->where('order_status', 'completed')
            ->whereIn('kitchen_status', $statuses);
        $kitchenCounts = (clone $baseQuery)
            ->select('kitchen_status', DB::raw('COUNT(*) as total'))
            ->groupBy('kitchen_status')
            ->pluck('total', 'kitchen_status')
            ->map(fn ($total) => (int) $total)
            ->all();
        $queues = [];

        foreach ($statuses as $status) {
            $queues[$status] = (clone $baseQuery)
                ->with('items')
                ->where('kitchen_status', $status)
                ->orderBy('created_at')
                ->orderBy('id')
                ->cursorPaginate(20, ['*'], $status.'_cursor')
                ->withQueryString();
        }

        $printer = app(KitchenPrinter::class);
        $orderIds = collect($queues)->flatMap(fn ($page) => collect($page->items())->pluck('id'))->all();
        $printStatuses = $printer->statuses($orderIds);
        $printerSettings = $printer->settings(auth()->user()->tenant_id);

        return view('kitchen.index', compact('queues', 'kitchenCounts', 'printStatuses', 'printerSettings'));
    }

    /** Kitchen ticket for a thermal printer, printed from the browser. Only lines that go to the kitchen. */
    public function ticket(Request $request, Order $order)
    {
        $order->load('items', 'user:id,name');
        $items = $order->items->filter(fn ($item) => $item->requires_preparation ?? true)->values();

        return view('kitchen.ticket', ['order' => $order, 'items' => $items->isEmpty() ? $order->items : $items, 'paper' => $request->integer('paper', 58) === 80 ? 80 : 58]);
    }

    /** Kirim ulang tiket ke printer dapur jaringan (lewat jembatan cetak di toko). */
    public function reprint(Order $order)
    {
        $queued = app(KitchenPrinter::class)->queue($order);

        return back()->with($queued ? 'success' : 'error', $queued ? 'Tiket dikirim ulang ke printer dapur.' : 'Printer dapur belum diatur. Cetak tiket manual.');
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate(['status' => 'required|in:preparing,ready,served']);
        DB::transaction(function () use ($data, $order) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            abort_unless($order->payment_status === 'paid' && $order->order_status === 'completed', 422);
            $next = ['queued' => 'preparing', 'preparing' => 'ready', 'ready' => 'served'];
            if ($order->kitchen_status === $data['status']) {
                return;
            }
            abort_unless(($next[$order->kitchen_status] ?? null) === $data['status'], 409, 'Status pesanan sudah berubah. Muat ulang antrean.');
            $order->update(['kitchen_status' => $data['status']]);
        });

        return back()->with('success', 'Status dapur diperbarui.');
    }
}
