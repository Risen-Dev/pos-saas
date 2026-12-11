<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerPackage;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CashLedger;
use App\Services\KitchenPrinter;
use App\Services\CustomerPoints;
use App\Services\CustomerStamps;
use App\Services\LoyaltyProgram;
use App\Services\MidtransGateway;
use App\Services\OrderPaymentService;
use App\Services\OrderPricing;
use App\Services\ReceiptText;
use App\Services\RecipeStock;
use App\Services\RetailQuantity;
use App\Services\ServiceCommission;
use App\Support\PaymentMethod;
use App\Support\StoreQris;
use App\Support\WhatsApp;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    /** Batas selisih jam perangkat yang masih ditoleransi. */
    private const CLOCK_SKEW_MINUTES = 10;

    /** Transaksi tunai yang dicatat lebih lama dari ini dianggap kiriman ulang antrean offline. */
    private const LATE_SYNC_MINUTES = 2;

    /** Selisih harga antrean offline yang diterima: 10% dari total, minimal Rp 1.000. */
    private const OFFLINE_PRICE_TOLERANCE = 0.10;

    private const OFFLINE_PRICE_TOLERANCE_MIN = 1000;

    public function index()
    {
        $tenantId = auth()->user()?->tenant_id;
        $userId = auth()->id();

        $categories = Category::where('tenant_id', $tenantId)->get();
        $settings = Setting::where('tenant_id', $tenantId)->pluck('value', 'key')->toArray();
        $pricing = app(OrderPricing::class);
        $products = Product::where('tenant_id', $tenantId)->where('is_active', true)
            ->with(['discounts', 'variants', 'addons', 'units'])->get()->map(function ($product) use ($pricing) {
                $unit = $pricing->unitPrice($product);
                $product->sell_price = $unit['price'];
                $product->final_price = $unit['final'];
                $product->discount_applied = $unit['discount'];
                $product->discount_name = $unit['discount_name'];
                $product->price_tiers = collect($product->price_tiers ?? [])->map(fn ($tier) => array_merge($tier, ['discount' => $pricing->unitPrice($product, (float) $tier['price'])['discount']]))->all();
                foreach ($product->units as $saleUnit) {
                    $saleUnit->discount = $pricing->unitPrice($product, (float) $saleUnit->price)['discount'];
                }
                foreach ($product->variants as $variant) {
                    $variantUnit = $pricing->unitPrice($product, (float) $variant->price);
                    $variant->discount = $variantUnit['discount'];
                }

                return $product;
            });

        $customers = Customer::where('tenant_id', $tenantId)
            ->select(['id', 'name', 'is_member', 'points', 'loyalty_member_code', 'price_group', 'credit_limit', 'total_debt'])
            ->withSum('loyaltyStampTransactions as stamp_balance', 'stamps_delta')
            ->orderBy('name')->limit(50)->get();

        $activeShift = Shift::where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('status', 'open')
            ->first();

        if ($activeShift instanceof Shift) {
            /** @var Shift $activeShift */
            session(['active_shift_id' => $activeShift->id]);
            $hasShift = true;
        } else {
            session()->forget('active_shift_id');
            $hasShift = false;
        }

        $pendingPayments = Order::where('tenant_id', $tenantId)->where('user_id', $userId)
            ->where('payment_method', 'midtrans')->where('payment_status', 'unpaid')
            ->where('order_status', '!=', 'cancelled')->latest()->limit(50)->get()
            ->map(fn (Order $order) => ['order_id' => $order->id, 'invoice_number' => $order->invoice_number,
                'payment_method' => 'midtrans', 'grand_total' => (float) $order->grand_total, 'qr_url' => $order->qr_url]);

        // Riwayat cepat POS: kasir hanya melihat transaksi yang ia proses sendiri.
        // Admin tetap dapat melihat riwayat tenant lengkap melalui halaman back-office.
        $recentOrders = Order::with(['customer', 'items'])
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->latest('sold_at')
            ->latest('id')
            ->limit(20)
            ->get();

        // Petugas jasa dan booking yang dibuka dari daftar booking ("Jadikan transaksi").
        $servicesOn = (bool) auth()->user()->tenant?->hasModule('services');
        $staff = $servicesOn ? User::where('tenant_id', $tenantId)->where('status', 'active')->orderBy('name')->get(['id', 'name']) : collect();
        $prefill = null;
        if ($servicesOn && request()->filled('booking')) {
            $booking = Booking::with('customer:id,name,is_member,points,loyalty_member_code')->where('tenant_id', $tenantId)
                ->where('status', 'scheduled')->whereNull('order_id')->find((int) request('booking'));
            if ($booking) {
                $prefill = ['booking_id' => $booking->id, 'product_id' => $booking->product_id, 'staff_id' => $booking->staff_id,
                    'customer' => Gate::allows('feature-crm') ? $booking->customer : null,
                    'label' => $booking->customer_name.' · '.$booking->starts_at->format('d M H:i')];
            }
        }

        $exchange = null;
        if (request()->filled('exchange')) {
            $source = Order::where('tenant_id', $tenantId)->find((int) request('exchange'));
            $credit = $source ? (int) DB::table('order_returns')->where('tenant_id', $tenantId)->where('order_id', $source->id)->whereNull('exchange_order_id')->sum('amount') : 0;
            if ($source && $credit > 0) {
                $exchange = ['order_id' => $source->id, 'invoice' => $source->invoice_number, 'credit' => $credit];
            }
        }

        $storeQrisUrl = StoreQris::url($tenantId);

        return view('pos.index', compact('customers', 'categories', 'products', 'settings', 'hasShift', 'activeShift', 'pendingPayments', 'recentOrders', 'staff', 'prefill', 'exchange', 'storeQrisUrl'));
    }

    public function store(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $data = $request->validate([
            'items' => 'required|array|min:1|max:200',
            'items.*.id' => 'required|integer',
            'items.*.variant_id' => 'nullable|integer',
            'items.*.unit_id' => 'nullable|integer',
            'items.*.addon_ids' => 'nullable|array|max:20',
            'items.*.addon_ids.*' => 'integer',
            'items.*.note' => 'nullable|string|max:300',
            'items.*.package_id' => 'nullable|integer',
            'checkout_key' => 'required_if:payment_method,midtrans,transfer,qris_manual,split|nullable|uuid',
            'shift_id' => 'nullable|integer',
            'sold_at' => 'nullable|date',
            'items.*.quantity' => 'required|numeric|decimal:0,3|min:0.001|max:100000',
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->where('tenant_id', $tenantId)],
            'points_to_redeem' => 'sometimes|integer|min:0|max:100000000',
            'redeem_stamp_reward' => 'sometimes|boolean',
            'payment_method' => 'required|in:cash,midtrans,transfer,qris_manual,split',
            'manual_confirmed' => Rule::when(in_array($request->input('payment_method'), ['transfer', 'qris_manual'], true) || ($request->input('payment_method') === 'split' && self::splitHasNonCash($request->input('splits'))), ['required', 'accepted'], ['exclude']),
            'splits' => Rule::when($request->input('payment_method') === 'split', ['required', 'array', 'min:2', 'max:'.count(PaymentMethod::SPLIT_METHODS)], ['exclude']),
            'splits.*.method' => ['required', 'distinct', Rule::in(PaymentMethod::SPLIT_METHODS)],
            'splits.*.amount' => 'required|numeric|min:1|max:999999999999',
            'payment_reference' => 'nullable|string|max:100',
            'payment_status' => 'required|in:paid,unpaid',
            'paid_amount' => 'required|numeric|min:0|max:999999999999',
            'grand_total' => 'nullable|numeric|min:0|max:999999999999',
            'order_type' => 'required|in:dine_in,takeaway,delivery',
            'table_number' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:2000',
            'debt_due_date' => 'nullable|date_format:Y-m-d',
            'assigned_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('tenant_id', $tenantId)->where('status', 'active')],
            'booking_id' => 'nullable|integer',
            'exchange_from_order_id' => 'nullable|integer',
        ]);
        abort_if($data['payment_method'] === 'midtrans' && Gate::denies('feature-qris'), 403, 'Paket Anda tidak mendukung QRIS.');
        abort_if(! empty($data['customer_id']) && Gate::denies('feature-crm'), 403, 'Pelanggan dan bon memerlukan paket aktif.');

        $manual = in_array($data['payment_method'], ['transfer', 'qris_manual', 'split'], true);
        if ($manual && $data['payment_status'] !== 'paid') {
            throw ValidationException::withMessages(['payment_status' => 'Pembayaran manual harus sudah diterima dan diperiksa. Gunakan bon untuk tagihan belum lunas.']);
        }

        $hash = hash('sha256', json_encode($data));

        // Transaksi tunai yang dikirim ulang dari antrean offline (dicatat > 2 menit lalu)
        // sudah dibayar dan barangnya sudah diserahkan: server harus menerimanya selama masih wajar.
        $soldAt = isset($data['sold_at']) ? Carbon::parse($data['sold_at']) : null;
        if ($soldAt && $soldAt->gt(now()->addMinutes(self::CLOCK_SKEW_MINUTES))) {
            throw ValidationException::withMessages(['sold_at' => 'Jam perangkat lebih cepat dari server. Periksa pengaturan jam perangkat.']);
        }
        if ($soldAt && $soldAt->gt(now())) {
            $soldAt = now(); // toleransi selisih jam perangkat
        }
        $lateSync = $soldAt && $data['payment_method'] === 'cash' && $soldAt->lt(now()->subMinutes(self::LATE_SYNC_MINUTES));

        $order = DB::transaction(function () use ($data, $tenantId, $hash, $soldAt, $lateSync) {
            // Serializes the monthly quota and checkout/shift close for this tenant/user.
            $tenant = Tenant::lockForUpdate()->findOrFail($tenantId);
            if (! empty($data['checkout_key'])) {
                $previous = Order::where('tenant_id', $tenantId)->where('checkout_key', $data['checkout_key'])->first();
                if ($previous) {
                    abort_unless($previous->user_id === auth()->id() && $previous->request_hash === $hash, 409, 'Referensi transaksi sudah digunakan dengan isi berbeda.');

                    return $previous;
                }
            }
            $booking = null;
            if (! empty($data['booking_id'])) {
                $booking = Booking::where('tenant_id', $tenantId)->whereKey($data['booking_id'])->lockForUpdate()->first();
                if (! $booking || $booking->order_id || $booking->status !== 'scheduled') {
                    throw ValidationException::withMessages(['booking_id' => 'Booking ini sudah diproses atau dibatalkan.']);
                }
            }
            $exchangeFrom = null;
            if (! empty($data['exchange_from_order_id'])) {
                $exchangeFrom = Order::where('tenant_id', $tenantId)->whereKey($data['exchange_from_order_id'])->first();
                if (! $exchangeFrom) {
                    throw ValidationException::withMessages(['exchange_from_order_id' => 'Nota asal tukar barang tidak ditemukan.']);
                }
            }
            if ($tenant->isTransactionLimitReached()) {
                throw ValidationException::withMessages(['items' => 'Batas transaksi paket telah tercapai.']);
            }
            $shift = Shift::where('tenant_id', $tenantId)->where('user_id', auth()->id())->where('status', 'open')->lockForUpdate()->first();
            if (! $shift || (isset($data['shift_id']) && (int) $data['shift_id'] !== $shift->id)) {
                // Antrean offline boleh masuk ke shift asalnya, termasuk yang sudah ditutup,
                // selama waktu transaksi berada di dalam rentang shift tersebut.
                $shift = $lateSync && isset($data['shift_id'])
                    ? Shift::where('tenant_id', $tenantId)->where('user_id', auth()->id())->whereKey($data['shift_id'])->lockForUpdate()->first()
                    : null;
                if (! $shift || ($shift->end_time && $soldAt->gt(Carbon::parse($shift->end_time, config('app.timezone'))->addMinutes(self::CLOCK_SKEW_MINUTES)))) {
                    throw ValidationException::withMessages(['shift' => $lateSync ? 'Shift asal transaksi offline tidak ditemukan atau waktunya di luar shift.' : 'Mulai jualan sebelum melakukan transaksi.']);
                }
            }

            if ($soldAt && $soldAt->lt(Carbon::parse($shift->start_time, config('app.timezone'))->subMinutes($lateSync ? self::CLOCK_SKEW_MINUTES : 0))) {
                throw ValidationException::withMessages(['sold_at' => 'Waktu transaksi berada di luar shift aktif.']);
            }
            $products = Product::where('tenant_id', $tenantId)->where('is_active', true)
                ->whereIn('id', array_column($data['items'], 'id'))->orderBy('id')->lockForUpdate()->with(['discounts', 'materials'])->get()->keyBy('id');
            $subtotal = $discount = 0;
            $lines = [];
            $packageUse = [];
            $packages = [];
            $materialTotals = [];
            $stockTotals = [];
            $buyer = ! empty($data['customer_id']) ? Customer::where('tenant_id', $tenantId)->find($data['customer_id']) : null;
            $priceGroup = $tenant->hasModule('wholesale') ? $buyer?->price_group : null;
            foreach ($data['items'] as $item) {
                $product = $products->get($item['id']);
                if (! $product) {
                    throw ValidationException::withMessages(['items' => 'Produk tidak tersedia di toko ini.']);
                }
                $variant = ! empty($item['variant_id']) ? $product->variants()->lockForUpdate()->find($item['variant_id']) : null;
                if (! empty($item['variant_id']) && ! $variant) {
                    throw ValidationException::withMessages(['items' => 'Varian tidak tersedia untuk menu ini.']);
                }
                RetailQuantity::requireWhole($item['quantity'], $product->allow_fraction);
                $saleUnit = ! empty($item['unit_id']) ? $product->units()->find($item['unit_id']) : null;
                if (! empty($item['unit_id']) && (! $saleUnit || $variant)) {
                    throw ValidationException::withMessages(['items' => 'Kemasan tidak tersedia atau tidak dapat digabungkan dengan varian.']);
                }
                $factor = $saleUnit?->factor ?? 1;
                $baseQuantity = RetailQuantity::base($item['quantity'], $factor);
                RetailQuantity::requireWhole($baseQuantity, $product->allow_fraction);
                $addonIds = $item['addon_ids'] ?? [];
                $addons = $product->addons()->whereIn('id', $addonIds)->get();
                if ($addons->count() !== count($addonIds)) {
                    throw ValidationException::withMessages(['items' => 'Tambahan menu tidak valid.']);
                }
                $stockModel = $variant ?? $product;
                $stockKey = ($variant ? 'variant-' : 'product-').$stockModel->id;
                $tracked = $product->type === 'product' && $product->manage_stock;
                $stockTotals[$stockKey] = ($stockTotals[$stockKey] ?? 0) + ($tracked ? $baseQuantity : 0);
                if ($tracked && ! $lateSync && RetailQuantity::ticks($stockModel->stock) < RetailQuantity::ticks($stockTotals[$stockKey])) {
                    throw ValidationException::withMessages(['items' => "Stok {$product->product_name} tidak mencukupi."]);
                }
                $pricing = app(OrderPricing::class);
                $unit = $pricing->unitPrice($product, $saleUnit ? (float) $saleUnit->price : ($variant ? (float) $variant->price : $pricing->retailPrice($product, (float) $item['quantity'])));
                $groupPrice = ! $saleUnit && ! $variant ? $product->groupPrice($priceGroup) : null;
                if ($groupPrice !== null && $groupPrice < $unit['final']) {
                    // Harga grup pelanggan tidak digabung dengan promo.
                    $unit = ['price' => $groupPrice, 'discount' => 0, 'final' => $groupPrice, 'discount_name' => null];
                }
                $price = $unit['price'] + $addons->sum('price');
                $lineSubtotal = (int) round($price * $item['quantity']);
                $lineDiscount = (int) round($unit['discount'] * $item['quantity']);
                $customerPackage = null;
                if ($product->type === 'package' && (! $tenant->hasModule('services') || ! $product->package_service_id || ! $product->package_sessions || $variant || $saleUnit || $addons->isNotEmpty())) {
                    throw ValidationException::withMessages(['items' => "Paket {$product->product_name} belum diatur lengkap."]);
                }
                if (! empty($item['package_id'])) {
                    // Sesi paket: layanan sudah dibayar saat paket dibeli, jadi barisnya bernilai nol.
                    $customerPackage = $packages[$item['package_id']] ??= CustomerPackage::where('tenant_id', $tenantId)->whereKey($item['package_id'])->lockForUpdate()->first();
                    $packageUse[$item['package_id']] = ($packageUse[$item['package_id']] ?? 0) + (float) $item['quantity'];
                    if (! $customerPackage || $customerPackage->status !== 'active' || (int) $customerPackage->customer_id !== (int) ($data['customer_id'] ?? 0)
                        || (int) $customerPackage->service_product_id !== $product->id || $variant || $saleUnit || $addons->isNotEmpty()
                        || floor((float) $item['quantity']) != (float) $item['quantity'] || $packageUse[$item['package_id']] > $customerPackage->sessions_left) {
                        throw ValidationException::withMessages(['items' => "Sesi paket untuk {$product->product_name} tidak cukup atau bukan milik pelanggan ini."]);
                    }
                    $price = $lineSubtotal = $lineDiscount = 0;
                }
                $subtotal += $lineSubtotal;
                $discount += $lineDiscount;
                $reserved = [];
                foreach ($product->type === 'service' ? [] : $product->materials as $material) {
                    $reserved[$material->id] = $material->pivot->quantity * $baseQuantity;
                    $materialTotals[$material->id] = ($materialTotals[$material->id] ?? 0) + $reserved[$material->id];
                }
                $costKnown = ! $variant && $product->cost_price > 0 && $addons->every(fn ($addon) => $addon->cost !== null);
                $lines[] = ['allow_fraction' => $product->allow_fraction, 'requires_preparation' => $product->type === 'product' && (bool) ($product->requires_preparation ?? (auth()->user()->tenant->businessType() === 'food')), 'unit_name' => $saleUnit?->name ?? $product->base_unit, 'unit_factor' => $factor, 'discount_amount' => $lineDiscount, 'product_id' => $product->id, 'variant_id' => $variant?->id,
                    'product_name' => $product->product_name.($variant ? ' · '.$variant->name : '').($customerPackage ? ' · sesi paket' : ''),
                    'quantity' => $item['quantity'], 'price' => $price, 'subtotal' => $lineSubtotal,
                    'reserved_stock' => $tracked ? $baseQuantity : 0, 'reserved_materials' => $reserved,
                    'addons' => $addons->map->only(['id', 'name', 'price'])->values()->all(), 'note' => $item['note'] ?? null,
                    'unit_cost' => $costKnown ? $product->cost_price * $factor + $addons->sum('cost') : null,
                    'customer_package_id' => $customerPackage?->id];
            }
            $settings = Setting::where('tenant_id', $tenantId)->pluck('value', 'key');
            $loyaltyProgram = app(LoyaltyProgram::class)->type($settings->all());
            // Service charge (food businesses) is taken on the net sale; tax is taken on net sale + service.
            $serviceRate = self::serviceRate($settings->all(), auth()->user()->tenant->hasModule('food'));
            $serviceCharge = (int) round(($subtotal - $discount) * $serviceRate / 100);
            $taxRate = min(100, max(0, (float) ($settings['tax_percentage'] ?? 0)));
            $tax = ($settings['tax_active'] ?? '0') === '1' ? (int) round(($subtotal - $discount + $serviceCharge) * $taxRate / 100) : 0;
            $beforeLoyaltyTotal = $subtotal - $discount + $serviceCharge + $tax;
            $pointsToRedeem = (int) ($data['points_to_redeem'] ?? 0);
            $redeemStampReward = (bool) ($data['redeem_stamp_reward'] ?? false);
            $stampsToRedeem = 0;
            $loyaltyDiscount = 0;
            if ($loyaltyProgram === 'stamps' && $pointsToRedeem > 0) {
                throw ValidationException::withMessages(['points_to_redeem' => 'Program toko menggunakan stamp, bukan poin.']);
            }
            if ($loyaltyProgram !== 'stamps' && $redeemStampReward) {
                throw ValidationException::withMessages(['redeem_stamp_reward' => 'Program stamp tidak aktif untuk toko ini.']);
            }
            if ($redeemStampReward) {
                if (empty($data['customer_id'])) {
                    throw ValidationException::withMessages(['customer_id' => 'Pilih member untuk menggunakan reward stamp.']);
                }
                if ($data['payment_method'] === 'cash' && $data['payment_status'] === 'unpaid') {
                    throw ValidationException::withMessages(['redeem_stamp_reward' => 'Reward stamp hanya dapat digunakan pada transaksi yang dibayar.']);
                }
                $member = Customer::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($data['customer_id']);
                $loyaltyDiscount = app(CustomerStamps::class)->redemptionDiscount($member, $beforeLoyaltyTotal, $settings->all());
                $stampsToRedeem = max(2, (int) ($settings['stamp_reward_goal'] ?? 8));
            } elseif ($pointsToRedeem > 0) {
                if (empty($data['customer_id'])) {
                    throw ValidationException::withMessages(['points_to_redeem' => 'Pilih member untuk menggunakan poin.']);
                }
                $member = Customer::where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($data['customer_id']);
                $loyaltyDiscount = app(CustomerPoints::class)->redemptionDiscount($member, $pointsToRedeem, $beforeLoyaltyTotal, $settings->all());
            }
            $total = $beforeLoyaltyTotal - $loyaltyDiscount;
            $priceAdjustment = 0;
            if ($lateSync && isset($data['grand_total']) && (float) $data['grand_total'] !== (float) $total) {
                // Harga berubah setelah transaksi offline dicatat: pakai total yang benar-benar
                // ditagih ke pelanggan bila selisihnya wajar, dan catat selisihnya.
                $clientTotal = (int) round((float) $data['grand_total']);
                if (abs($clientTotal - $total) <= max(self::OFFLINE_PRICE_TOLERANCE_MIN, (int) round($total * self::OFFLINE_PRICE_TOLERANCE))) {
                    $priceAdjustment = $clientTotal - $total;
                    $total = $clientTotal;
                }
            }
            if ($total > 999999999999 || (isset($data['grand_total']) && (float) $data['grand_total'] !== (float) $total)) {
                throw ValidationException::withMessages(['grand_total' => $lateSync
                    ? 'Harga berubah terlalu jauh sejak transaksi offline dicatat. Catat ulang transaksi ini dengan harga terbaru.'
                    : 'Total berubah. Muat ulang kasir dan periksa harga terbaru.']);
            }
            $digital = $data['payment_method'] === 'midtrans';
            $split = $data['payment_method'] === 'split';
            $parts = $split ? self::splitParts($data['splits'], $total, (float) $data['paid_amount']) : [];
            // Transfer/QRIS toko dicek manual oleh kasir; nota gabungan juga bila ada bagian non-tunai.
            $manual = in_array($data['payment_method'], ['transfer', 'qris_manual'], true) || ($split && self::splitHasNonCash($data['splits']));
            $paid = ! $digital && $data['payment_status'] === 'paid';
            if ($manual && ! $split && (float) $data['paid_amount'] !== (float) $total) {
                throw ValidationException::withMessages(['paid_amount' => 'Nominal pembayaran manual harus sama dengan total tagihan.']);
            }
            if ($paid && $data['paid_amount'] < $total) {
                throw ValidationException::withMessages(['paid_amount' => 'Uang tunai kurang.']);
            }
            if ($digital && $total < 1) {
                throw ValidationException::withMessages(['grand_total' => 'Nominal QRIS harus lebih dari nol.']);
            }
            $sellsPackage = $products->contains(fn ($product) => $product->type === 'package');
            if ($sellsPackage && (empty($data['customer_id']) || ! $paid || $digital)) {
                throw ValidationException::withMessages(['customer_id' => 'Paket hanya bisa dijual ke pelanggan terdaftar dengan pembayaran tunai, transfer, atau QRIS toko yang langsung lunas.']);
            }
            if (! $digital && ! $paid && empty($data['customer_id'])) {
                throw ValidationException::withMessages(['customer_id' => 'Pilih pelanggan untuk transaksi bon.']);
            }
            if (! $digital && ! $paid && $buyer && $buyer->credit_limit !== null && (float) $buyer->total_debt + $total > (float) $buyer->credit_limit) {
                throw ValidationException::withMessages(['customer_id' => 'Melebihi batas bon '.$buyer->name.' (Rp '.number_format((float) $buyer->credit_limit, 0, ',', '.').'). Sisa bon sekarang Rp '.number_format((float) $buyer->total_debt, 0, ',', '.').'.']);
            }

            $hasService = $products->contains(fn ($product) => $product->type === 'service');
            if ($booking && ! $hasService) {
                throw ValidationException::withMessages(['booking_id' => 'Transaksi booking harus berisi layanan jasa.']);
            }
            $order = Order::create([
                'payment_reference' => $manual ? ($data['payment_reference'] ?? null) : null,
                'payment_verified_at' => $manual ? now() : null,
                'payment_verified_by' => $manual ? auth()->id() : null,
                'payment_attention' => $digital,
                'checkout_key' => $data['checkout_key'] ?? null, 'request_hash' => $hash,
                'service_status' => $hasService ? 'queued' : null,
                'assigned_user_id' => $hasService && $tenant->hasModule('services') ? ($data['assigned_user_id'] ?? null) : null,
                'kitchen_status' => auth()->user()->tenant->hasModule('food') && collect($lines)->contains(fn ($line) => $line['requires_preparation']) ? 'queued' : null, 'sold_at' => $soldAt ? $soldAt->copy()->setTimezone(config('app.timezone')) : now(),
                'offline_synced_at' => $lateSync ? now() : null, 'price_adjustment' => $priceAdjustment,
                'tenant_id' => $tenantId, 'user_id' => auth()->id(), 'shift_id' => $shift->id,
                'customer_id' => $data['customer_id'] ?? null,
                'loyalty_program_type' => $loyaltyProgram,
                'stamp_minimum_purchase' => $loyaltyProgram === 'stamps' ? (int) ($settings['stamp_minimum_purchase'] ?? 0) : null,
                'invoice_number' => 'INV-'.($data['checkout_key'] ?? Str::uuid()),
                'order_type' => $data['order_type'], 'table_number' => $data['table_number'] ?? null,
                'subtotal' => $subtotal, 'discount' => $discount, 'tax' => $tax, 'service_charge' => $serviceCharge, 'grand_total' => $total,
                'debt_due_date' => ! $paid && ! $digital ? ($data['debt_due_date'] ?? null) : null,
                'points_redeemed' => $pointsToRedeem, 'loyalty_discount' => $loyaltyDiscount,
                'stamps_redeemed' => $stampsToRedeem,
                'payment_method' => $data['payment_method'], 'payment_status' => $paid ? 'paid' : 'unpaid',
                'paid_amount' => $paid ? $data['paid_amount'] : 0,
                'change_amount' => $paid ? $data['paid_amount'] - $total : 0,
                'order_status' => $paid ? 'completed' : 'pending', 'note' => $data['note'] ?? null,
            ]);
            foreach ($parts as $part) {
                // Satu baris per metode, nominal bersih (bagian tunai sudah dikurangi kembalian).
                Payment::create(['tenant_id' => $tenantId, 'order_id' => $order->id, 'user_id' => auth()->id(), 'payment_method' => $part['method'],
                    'amount' => $part['amount'], 'reference_number' => $part['method'] === 'cash' ? null : ($data['payment_reference'] ?? null), 'paid_at' => now()]);
            }
            app(CustomerPoints::class)->redeemForOrder($order);
            app(CustomerStamps::class)->redeemForOrder($order);
            app(CashLedger::class)->checkout($order);
            foreach ($lines as $line) {
                $orderItem = $order->items()->create($line);
                $sold = $products[$line['product_id']];
                if ($sold->type === 'package') {
                    $sessions = (int) $sold->package_sessions * (int) $line['quantity'];
                    CustomerPackage::create(['tenant_id' => $tenantId, 'customer_id' => $order->customer_id, 'package_product_id' => $sold->id,
                        'service_product_id' => $sold->package_service_id, 'order_id' => $order->id, 'order_item_id' => $orderItem->id,
                        'name' => $sold->product_name, 'sessions_total' => $sessions, 'sessions_left' => $sessions,
                        'session_value' => $sessions ? round(($line['subtotal'] - $line['discount_amount']) / $sessions, 2) : 0]);
                }
                if ($line['customer_package_id']) {
                    $packages[$line['customer_package_id']]->decrement('sessions_left', (int) $line['quantity']);
                }
                if ($line['reserved_stock']) {
                    $stockModel = $line['variant_id'] ? $products[$line['product_id']]->variants()->findOrFail($line['variant_id']) : $products[$line['product_id']];
                    $beforeStock = $stockModel->stock;
                    $stockModel->decrement('stock', $line['reserved_stock']);
                    StockMovement::create(['tenant_id' => $tenantId, 'product_id' => $line['product_id'], 'user_id' => auth()->id(), 'type' => 'sales', 'quantity' => $line['reserved_stock'], 'before_stock' => $beforeStock, 'after_stock' => $stockModel->stock, 'note' => 'Penjualan '.$order->invoice_number, 'reference_type' => 'order_item', 'reference_id' => $orderItem->id]);
                }
            }
            app(RecipeStock::class)->deduct($tenantId, $materialTotals, $order, allowNegative: $lateSync);
            if ($order->assigned_user_id) {
                app(ServiceCommission::class)->apply($order);
            }
            $booking?->update(['status' => 'done', 'order_id' => $order->id]);
            if ($exchangeFrom) {
                // Tukar barang: retur sebelumnya sudah mengeluarkan uang dari kas, nota baru ini barang penggantinya.
                $order->update(['exchange_from_order_id' => $exchangeFrom->id]);
                DB::table('order_returns')->where('tenant_id', $tenantId)->where('order_id', $exchangeFrom->id)->whereNull('exchange_order_id')->update(['exchange_order_id' => $order->id]);
            }
            if ($lateSync && $shift->status === 'closed' && $paid && $total > 0) {
                // Uang tunai sudah ada di laci saat shift ditutup; perbarui rekap kas shift itu.
                $expected = $shift->cash_expected + $total;
                $shift->update(['cash_expected' => $expected, 'cash_difference' => $shift->cash_actual - $expected]);
            }
            if ($paid) {
                app(CustomerPoints::class)->award($order);
                app(CustomerStamps::class)->award($order);
            } elseif (! $digital) {
                Customer::where('tenant_id', $tenantId)->whereKey($order->customer_id)->increment('total_debt', $total);
            }

            return $order;
        });

        if ($order->wasRecentlyCreated && $order->order_status !== 'cancelled') {
            DiningTable::occupyFor($order);
            // Printer dapur jaringan: tiket masuk antrean jembatan cetak. Gagal di sini tidak membatalkan pesanan.
            rescue(fn () => app(KitchenPrinter::class)->queue($order), report: true);
        }

        // Commit the invoice before talking to the provider. A timeout must not erase
        // the reference needed to reconcile a charge that may already have succeeded.
        if ($order->payment_method !== 'midtrans' || ! $order->wasRecentlyCreated) {
            return $this->receiptResponse($order);
        }
        try {
            $qrUrl = app(MidtransGateway::class)->charge($order->invoice_number, (int) $order->grand_total);
            if (! $qrUrl) {
                throw new \RuntimeException('Gateway tidak mengembalikan kode QR.');
            }
            $order->update(['qr_url' => $qrUrl, 'payment_attention' => false]);
        } catch (\Throwable $exception) {
            report($exception);
            app(OrderPaymentService::class)->apply($order->id, [
                'order_id' => $order->invoice_number, 'gross_amount' => $order->grand_total, 'transaction_status' => 'expire',
            ]);
            $order->refresh();
            if ($order->payment_status === 'paid') {
                return $this->receiptResponse($order);
            }

            Order::whereKey($order->id)->where('payment_status', 'unpaid')->update(['payment_attention' => true]);

            return response()->json(['success' => false, 'order_id' => $order->id, 'order_status' => $order->order_status, 'message' => 'QRIS belum dapat dibuat. Stok telah dilepas; periksa status nota ini sebelum membuat pembayaran baru.'], 503);
        }

        return $this->receiptResponse($order->refresh());
    }

    private static function splitHasNonCash(mixed $splits): bool
    {
        return is_array($splits) && collect($splits)->contains(fn ($part) => is_array($part) && ($part['method'] ?? 'cash') !== 'cash');
    }

    /**
     * Periksa pembagian bayar satu nota ke beberapa metode dan kembalikan nominal bersih per metode.
     * Hanya bagian tunai yang boleh lebih (kembalian diambil dari tunai), dan bagian non-tunai
     * tidak boleh melebihi total karena uangnya tidak bisa dikembalikan dari laci.
     *
     * @return array<int, array{method: string, amount: float}>
     */
    private static function splitParts(array $splits, float $total, float $paidAmount): array
    {
        $amounts = collect($splits)->mapWithKeys(fn ($part) => [$part['method'] => (int) round((float) $part['amount'])]);
        $cash = (int) ($amounts['cash'] ?? 0);
        $nonCash = $amounts->except('cash')->sum();
        $sum = $cash + $nonCash;
        if ($total < 1) {
            throw ValidationException::withMessages(['splits' => 'Nota tanpa tagihan tidak perlu dibagi ke beberapa metode.']);
        }
        if ($nonCash > $total) {
            throw ValidationException::withMessages(['splits' => 'Bagian transfer/QRIS melebihi total tagihan. Kembalian hanya bisa dari uang tunai.']);
        }
        if ($sum < $total) {
            throw ValidationException::withMessages(['splits' => 'Pembayaran masih kurang Rp '.number_format($total - $sum, 0, ',', '.').'.']);
        }
        $change = $sum - (int) $total;
        if ($amounts->has('cash') && $cash - $change <= 0) {
            throw ValidationException::withMessages(['splits' => 'Bagian non-tunai sudah menutup tagihan. Hapus bagian tunai atau pakai satu metode saja.']);
        }
        if ((int) round($paidAmount) !== $sum) {
            throw ValidationException::withMessages(['paid_amount' => 'Jumlah dibayar tidak sama dengan total bagian pembayaran.']);
        }

        return $amounts->map(fn ($amount, $method) => ['method' => $method, 'amount' => (float) ($method === 'cash' ? $amount - $change : $amount)])->values()->all();
    }

    /** Service charge percentage for a tenant's settings; only food businesses charge it. */
    public static function serviceRate(array $settings, bool $food): float
    {
        if (! $food || ($settings['service_charge_active'] ?? '0') !== '1') {
            return 0;
        }

        return min(30, max(0, (float) ($settings['service_charge_percentage'] ?? 0)));
    }

    private function receiptResponse(Order $order)
    {
        $loyalty = [];
        $customer = $order->customer;
        if ($customer?->is_member && Gate::allows('feature-loyalty')) {
            $customer->ensureLoyaltyCard();
            $cardUrl = route('loyalty.card', $customer->loyalty_card_token);
            $phone = preg_replace('/\D+/', '', (string) $customer->phone);
            if (str_starts_with($phone, '0')) {
                $phone = '62'.substr($phone, 1);
            }
            $message = 'Kartu member '.$order->tenant->name.' untuk '.$customer->name.': '.$cardUrl;
            $programType = $order->loyalty_program_type ?? app(LoyaltyProgram::class)->type(app(CustomerPoints::class)->settings($order->tenant_id));
            $loyalty = [
                'loyalty_card_url' => $cardUrl,
                'whatsapp_share_url' => 'https://wa.me/'.($phone ?: '').'?text='.rawurlencode($message),
                'loyalty_program_type' => $programType,
                'points_awarded' => (int) $order->points_awarded,
                'points_balance' => (int) $customer->fresh()->points,
                'points_redeemed' => (int) $order->points_redeemed,
                'stamps_awarded' => (int) $order->stamps_awarded,
                'stamp_balance' => app(CustomerStamps::class)->balance($customer->fresh()),
                'stamps_redeemed' => (int) $order->stamps_redeemed,
                'loyalty_discount' => (int) $order->loyalty_discount,
            ];
        }

        $receipt = app(ReceiptText::class);
        $receiptText = $receipt->for($order);
        $loyalty += [
            'receipt_text' => $receiptText,
            'receipt_url' => $receipt->publicUrl($order),
            'customer_phone' => WhatsApp::phone($customer?->phone),
            'receipt_whatsapp_url' => WhatsApp::link($customer?->phone, $receiptText),
            'kitchen_ticket_url' => $order->kitchen_status ? route('kitchen.ticket', $order, absolute: false) : null,
            'kitchen_printing' => $order->kitchen_status ? isset(app(KitchenPrinter::class)->statuses([$order->id])[$order->id]) : false,
            'service_charge' => (float) $order->service_charge,
            'tax' => (float) $order->tax,
        ];

        return response()->json(array_merge(['success' => true, 'status' => $order->payment_status, 'order_id' => $order->id, 'invoice_number' => $order->invoice_number, 'payment_method' => $order->payment_method, 'payment_status' => $order->payment_status, 'payment_parts' => PaymentMethod::parts($order), 'order_status' => $order->order_status, 'grand_total' => (float) $order->grand_total, 'qr_url' => $order->qr_url], $loyalty));
    }

    public function checkStatus(int $id)
    {
        $order = Order::where('tenant_id', auth()->user()->tenant_id)->findOrFail($id);
        if ($order->payment_status !== 'paid' && $order->payment_method === 'midtrans') {
            try {
                $status = app(MidtransGateway::class)->status($order->invoice_number);
                app(OrderPaymentService::class)->apply($order->id, $status);
                $order->refresh();
            } catch (\Throwable $e) {
                report($e);

                return response()->json(['success' => false, 'message' => 'Status pembayaran belum dapat diperiksa. Silakan coba lagi.'], 503);
            }
        }

        if ($order->payment_status === 'paid') {
            return $this->receiptResponse($order);
        }

        return response()->json(['success' => true, 'status' => $order->order_status === 'cancelled' ? 'cancelled' : 'unpaid']);
    }
}
