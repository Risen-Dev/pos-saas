<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** A plain appointment list for service businesses: one day at a time, no calendar grid. */
class BookingController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['date' => 'nullable|date_format:Y-m-d']);
        $date = Carbon::parse($data['date'] ?? today()->toDateString(), config('app.timezone'))->startOfDay();
        $bookings = Booking::with(['product:id,product_name,duration_minutes', 'staff:id,name'])
            ->whereBetween('starts_at', [$date, $date->copy()->endOfDay()])->orderBy('starts_at')->get();

        // Two scheduled bookings for the same staff member whose times overlap.
        $clashes = [];
        $active = $bookings->where('status', 'scheduled')->whereNotNull('staff_id')->values();
        foreach ($active as $i => $a) {
            foreach ($active->slice($i + 1) as $b) {
                if ($a->staff_id === $b->staff_id && $a->starts_at->lt($b->endsAt()) && $b->starts_at->lt($a->endsAt())) {
                    $clashes[$a->id] = $clashes[$b->id] = true;
                }
            }
        }
        $upcoming = Booking::where('status', 'scheduled')->where('starts_at', '>', $date->copy()->endOfDay())
            ->where('starts_at', '<=', $date->copy()->addDays(7)->endOfDay())->count();
        $services = Product::where('type', 'service')->where('is_active', true)->orderBy('product_name')->get(['id', 'product_name', 'duration_minutes']);
        $staff = User::where('tenant_id', $request->user()->tenant_id)->where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('bookings.index', compact('bookings', 'date', 'clashes', 'upcoming', 'services', 'staff'));
    }

    public function store(Request $request)
    {
        $tenantId = $request->user()->tenant_id;
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'time' => 'required|date_format:H:i',
            'customer_name' => 'required|string|max:120',
            'customer_phone' => 'nullable|string|max:30',
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('tenant_id', $tenantId)->where('type', 'service')],
            'staff_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('tenant_id', $tenantId)->where('status', 'active')],
            'notes' => 'nullable|string|max:300',
        ], [], ['product_id' => 'layanan', 'staff_id' => 'petugas', 'customer_name' => 'nama pelanggan', 'time' => 'jam']);
        $customer = filled($data['customer_phone'] ?? null) && Gate::allows('feature-crm')
            ? Customer::where('tenant_id', $tenantId)->where('phone', $data['customer_phone'])->first()
            : null;
        $booking = Booking::create([
            'tenant_id' => $tenantId,
            'customer_id' => $customer?->id,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'] ?? null,
            'product_id' => $data['product_id'],
            'staff_id' => $data['staff_id'] ?? null,
            'starts_at' => Carbon::parse($data['date'].' '.$data['time'], config('app.timezone')),
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('bookings.index', ['date' => $booking->starts_at->toDateString()])->with('success', 'Booking dicatat.');
    }

    public function update(Request $request, Booking $booking)
    {
        $data = $request->validate(['status' => 'required|in:scheduled,cancelled,no_show']);
        abort_if($booking->order_id, 422, 'Booking ini sudah menjadi transaksi.');
        $booking->update(['status' => $data['status']]);

        return back()->with('success', 'Status booking diperbarui.');
    }
}
