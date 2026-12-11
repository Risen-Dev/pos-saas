<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Staff commission per period, from paid service orders. Rates are set on this page. */
class ServiceCommissionController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ]);
        $tz = config('app.timezone');
        $from = Carbon::parse($data['from'] ?? today()->startOfMonth()->toDateString(), $tz)->startOfDay();
        $to = Carbon::parse($data['to'] ?? today()->toDateString(), $tz)->endOfDay();
        $tenantId = $request->user()->tenant_id;

        $totals = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.tenant_id', $tenantId)
            ->whereNotNull('orders.assigned_user_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->where('orders.payment_status', 'paid')
            ->where('products.type', 'service')
            ->whereBetween('orders.sold_at', [$from, $to])
            ->groupBy('orders.assigned_user_id')
            ->selectRaw('orders.assigned_user_id as staff_id, count(distinct orders.id) as orders_count, sum(order_items.subtotal - coalesce(order_items.discount_amount, 0)) as sales, sum(order_items.commission_amount) as commission')
            ->get()->keyBy('staff_id');
        $staff = User::where('tenant_id', $tenantId)->orderBy('name')->get(['id', 'name', 'role', 'status', 'commission_percent']);
        $rows = $staff->map(fn (User $person) => [
            'user' => $person,
            'orders' => (int) ($totals[$person->id]->orders_count ?? 0),
            'sales' => (float) ($totals[$person->id]->sales ?? 0),
            'commission' => (float) ($totals[$person->id]->commission ?? 0),
        ])->filter(fn ($row) => $row['user']->status === 'active' || $row['orders'] > 0)->sortByDesc('commission')->values();

        return view('services.commissions', [
            'rows' => $rows, 'from' => $from, 'to' => $to,
            'totalCommission' => $rows->sum('commission'), 'totalSales' => $rows->sum('sales'),
        ]);
    }

    public function rates(Request $request)
    {
        $tenantId = $request->user()->tenant_id;
        $data = $request->validate(['rates' => 'required|array|max:200', 'rates.*' => 'nullable|numeric|min:0|max:100']);
        $staff = User::where('tenant_id', $tenantId)->whereIn('id', array_keys($data['rates']))->get();
        foreach ($staff as $person) {
            $rate = $data['rates'][$person->id];
            $person->update(['commission_percent' => $rate === null || $rate === '' ? null : $rate]);
        }

        return back()->with('success', 'Persen komisi petugas disimpan. Berlaku untuk transaksi berikutnya.');
    }
}
