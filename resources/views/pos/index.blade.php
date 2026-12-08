<!DOCTYPE html>
<html class="motion-safe:scroll-smooth [&_*]:[-webkit-tap-highlight-color:transparent] motion-reduce:[&_*]:!scroll-auto motion-reduce:[&_*]:!transition-none motion-reduce:[&_*]:!animate-none motion-reduce:[&_*::before]:!animate-none motion-reduce:[&_*::after]:!animate-none" lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Kasir · {{ auth()->user()->tenant->name }} — GrowPOS</title>

    {{-- GrowPOS Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $loyaltyProgramType = app(\App\Services\LoyaltyProgram::class)->type($settings);
    $loyaltyProgramEnabled = \Illuminate\Support\Facades\Gate::allows('feature-loyalty') && match ($loyaltyProgramType) {
        'stamps' => (int) ($settings['stamp_reward_goal'] ?? 0) >= 2 && (int) ($settings['stamp_reward_value'] ?? 0) > 0,
        'points' => ($settings['point_mode'] ?? 'disabled') !== 'disabled' && (float) ($settings['point_rule_value'] ?? 0) > 0,
        default => false,
    };
    $catalog = $products
        ->map(
            fn($p) => [
                'id' => $p->id,
                'name' => $p->product_name,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'type' => $p->type,
                'category_id' => $p->category_id,
                'base_unit' => $p->base_unit,
                'allow_fraction' => $p->allow_fraction,
                'price_tiers' => $p->price_tiers ?? [],
                'units' => $p->units
                    ->map(
                        fn($u) => [
                            'id' => $u->id,
                            'name' => $u->name,
                            'factor' => (float) $u->factor,
                            'price' => (int) $u->price,
                            'discount' => (int) $u->discount,
                        ],
                    )
                    ->values(),
                'price' => (int) $p->sell_price,
                'discount' => (int) $p->discount_applied,
                'stock' => (float) $p->stock,
                'tracked' => $p->type === 'product' && $p->manage_stock,
                'image' => $p->image ? asset('storage/' . $p->image) : null,
                'variants' => $p->variants
                    ->map(
                        fn($v) => [
                            'id' => $v->id,
                            'name' => $v->name,
                            'price' => (int) round($v->price),
                            'discount' => (int) $v->discount,
                            'stock' => (float) $v->stock,
                        ],
                    )
                    ->values(),
                'addons' => $p->addons
                    ->map(fn($a) => ['id' => $a->id, 'name' => $a->name, 'price' => (int) $a->price])
                    ->values(),
            ],
        )
        ->values();
    $posConfig = [
        'customers' => $customers,
        'customerLookup' => route('pos.customers.lookup', absolute: false),
        'canCredit' => \Illuminate\Support\Facades\Gate::allows('feature-crm'),
        'canLoyalty' => \Illuminate\Support\Facades\Gate::allows('feature-loyalty'),
        'loyaltyProgramEnabled' => $loyaltyProgramEnabled,
        'loyaltyProgramType' => $loyaltyProgramType,
        'customerStore' => route('customers.storeApi', absolute: false),
        'pointRedemptionPoints' => max(1, (int) ($settings['point_redemption_points'] ?? 100)),
        'pointRedemptionValue' => max(1, (int) ($settings['point_redemption_value'] ?? 10000)),
        'stampMinimumPurchase' => max(0, (int) ($settings['stamp_minimum_purchase'] ?? 0)),
        'stampRewardGoal' => max(2, (int) ($settings['stamp_reward_goal'] ?? 8)),
        'stampRewardValue' => max(1, (int) ($settings['stamp_reward_value'] ?? 10000)),
        'food' => auth()->user()->tenant->hasBusinessModule('food'),
        'pendingPayments' => $pendingPayments,
        'tenant' => auth()->user()->tenant_id,
        'user' => auth()->id(),
        'csrf' => csrf_token(),
        'checkout' => route('pos.store', absolute: false),
        'products' => $catalog,
        'shift' => $activeShift,
        'taxRate' =>
            ($settings['tax_active'] ?? '0') === '1' ? min(100, max(0, (float) ($settings['tax_percentage'] ?? 0))) : 0,
    ];
    $activeCashierWorkspace = request('panel') === 'shift'
        ? 'shift'
        : (request('panel') === 'history' ? 'history' : 'pos');
@endphp

<body class="antialiased font-body text-ink-900 bg-pos-canvas">
    <a href="#main-content" class="skip-link">Lewati ke kasir</a>
    <div id="app-shell" class="flex h-screen overflow-hidden">
        <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
            <x-cashier-workspace-header :current="$activeCashierWorkspace" :has-shift="$hasShift" />
            <div id="main-content" class="flex-1 overflow-y-auto bg-pos-canvas">
                <turbo-frame id="app-content" class="block min-h-full bg-pos-canvas">
                    <div id="page-content" tabindex="-1" data-page-context data-route-name="pos.index"
                        data-workspace-route="{{ $activeCashierWorkspace }}"
                        data-page-title="Kasir · {{ auth()->user()->tenant->name }} — GrowPOS" class="min-h-full bg-pos-canvas">
                        <div id="pos-workspace"
                            class="min-h-screen bg-pos-canvas font-body [&_button:focus-visible]:outline [&_button:focus-visible]:outline-3 [&_button:focus-visible]:outline-pos-focus [&_button:focus-visible]:[outline-offset:3px]"
                            x-data="growPos"
                            @keydown.f2.window.prevent="if (cart.length && !busy) pay()"
                            @keydown.f6.window.prevent="if (!busy) modal='drafts'"
                            @keydown.f8.window.prevent="if (!busy) modal='history'">
                            <script type="application/json" id="grow-pos-data">@json($posConfig)</script>
                            <div x-show="!ready" role="status" aria-live="polite" class="fixed inset-0 z-[120] grid place-items-center bg-pos-canvas px-6 text-center text-sm font-semibold text-pos-ink">
                                Menyiapkan kasir dan katalog…
                            </div>
                            @if (request('panel') === 'history')
                                <div x-init="$nextTick(() => modal = 'history')"></div>
                            @endif
                            @if (request('panel') === 'shift')
                                <div x-init="$nextTick(() => shift ? prepareClose() : modal = 'openShift')"></div>
                            @endif
                            @if (request('panel') === 'queue')
                                <div x-init="$nextTick(() => modal = 'queue')"></div>
                            @endif
    <div class="[&[x-cloak]]:!hidden mx-4 mt-4 [padding:13px_16px] rounded-md bg-pos-warning-soft text-pos-warning-ink text-sm leading-relaxed"
        x-show="!online" x-cloak>Offline. Transaksi tunai disimpan di perangkat ini dan diperiksa server saat tersambung
        kembali. QRIS otomatis dan pembayaran manual memerlukan koneksi.</div>
    <div class="[&[x-cloak]]:!hidden mx-4 mt-4 [padding:13px_16px] rounded-md bg-pos-warning-soft text-pos-warning-ink text-sm leading-relaxed !bg-pos-danger-soft !text-pos-danger-ink"
        x-show="error" x-cloak role="alert"><span x-text="error"></span><button class="float-right ml-4"
            @click="error=''" aria-label="Tutup kesalahan">×</button></div>
    <main id="pos-content" tabindex="-1"
        class="grid [grid-template-columns:minmax(0,_1fr)_380px] gap-6 p-6 [max-width:1700px] [margin:auto] max-[1001px]:[grid-template-columns:minmax(0,_1fr)_330px] max-[1001px]:gap-3.5 max-[1001px]:p-4 max-[701px]:block max-[701px]:[padding:16px_16px_92px]"
        :inert="!!modal">
        <section class="min-w-0 rounded-xl border border-pos-border bg-white p-5 shadow-sm max-[701px]:p-3">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                <div>
                    <div class="[font-size:12px] font-bold [letter-spacing:0.14em] uppercase text-pos-muted">TERMINAL
                        KASIR</div>
                    <h1 class="font-bold [letter-spacing:-0.04em] [line-height:1.2] [margin:8px_0] [font-size:27px]">Ada
                        pesanan apa?</h1>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" x-show="pendingPayments.length" x-cloak @click="modal='pendingPayments'"
                        class="[&[x-cloak]]:!hidden pos-button border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100">
                        <x-icon class="fa-solid fa-qrcode" /> QRIS <span x-text="pendingPayments.length"></span>
                    </button>
                    <button class="pos-button" @click="modal='drafts'">Pesanan tersimpan <span x-text="drafts.length"
                        class="inline-block [padding:5px_10px] rounded-full bg-pos-primary-soft text-pos-primary-strong [font-size:12px] font-semibold"></span></button>
                </div>
            </div>
            <label
                class="pos-form-label"><span
                    class="sr-only">Cari produk, layanan, atau barcode</span><input x-model.debounce.120ms="search"
                    @keydown.enter.prevent="scan($event.target.value)" type="search"
                    placeholder="Cari produk, layanan, atau barcode…" aria-label="Cari produk, layanan, atau barcode"
                    class="m-0 bg-white"></label>
            <div class="flex gap-2 overflow-auto [padding:5px_0_15px] [&_button]:whitespace-nowrap"><button
                    class="pos-button"
                    :class="category === 'all' &&
                        'pos-button-primary'"
                    @click="category='all'">Semua item</button><button
                    class="pos-button"
                    :class="category === 'favorites' &&
                        'pos-button-primary'"
                    @click="category='favorites'"><x-icon class="fa-solid fa-star" /> Favorit</button>
                @foreach ($categories as $category)
                    <button
                        class="pos-button"
                        :class="Number(category) === {{ $category->id }} &&
                            'pos-button-primary'"
                        @click="category='{{ $category->id }}'">{{ $category->name }}</button>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-3 mb-3"><label
                    class="pos-form-label">Tampilkan<select
                        x-model="itemType">
                        <option value="all">Barang & jasa</option>
                        <option value="product">Barang</option>
                        <option value="service">Jasa / layanan</option>
                    </select></label></div>
            <div class="grid gap-3.5 pos-product-grid max-[701px]:gap-2.5">
                <template x-for="p in visibleProducts" :key="p.id">
                    <article
                        class="pos-product-card bg-white border border-pos-border rounded-xl overflow-hidden relative transition-colors duration-150 hover:border-pos-primary hover:shadow-md">
                        <button
                            class="absolute [top:8px] [right:8px] [width:30px] [height:30px] rounded-full bg-white text-amber-700 [z-index:1]"
                            @click="favorite(p.id)"
                            :aria-label="(favorites.includes(p.id) ? 'Hapus favorit ' : 'Jadikan favorit ') + p.name"
                            :aria-pressed="favorites.includes(p.id)">
                            <x-icon x-show="favorites.includes(p.id)" x-cloak class="[&[x-cloak]]:!hidden fa-solid fa-star" />
                            <x-icon x-show="!favorites.includes(p.id)" x-cloak class="[&[x-cloak]]:!hidden fa-regular fa-star" />
                        </button>
                        <span x-show="productCartCount(p) > 0" x-cloak role="status" aria-live="polite"
                            :aria-label="'Jumlah di pesanan: ' + productCartSummary(p)"
                            class="absolute top-2 left-2 z-10 inline-flex h-7 min-w-7 items-center justify-center gap-1 rounded-full bg-pos-primary-strong px-2 text-xs font-semibold text-white shadow-sm">
                            <x-icon aria-hidden="true" class="fa-solid fa-basket-shopping text-[0.625rem]" />
                            <span x-text="formatQuantity(productCartCount(p))"></span>
                        </span>
                        <button
                            class="block w-full text-left p-3.5 [min-height:173px] max-[701px]:p-3"
                            @click="pick(p)">
                            <div
                                class="[height:66px] [border-radius:9px] bg-surface-100 flex items-center justify-center [font-size:28px] text-ink-700 font-bold mb-3 overflow-hidden [&_img]:w-full [&_img]:h-full [&_img]:object-cover">
                                <template x-if="p.image"><img :src="p.image" alt=""
                                        loading="lazy"></template><span x-show="!p.image"
                                    x-text="p.name.slice(0,2).toUpperCase()"></span>
                            </div>
                            <div class="text-sm font-semibold [line-height:1.35]" x-text="p.name">
                            </div>

                            <!-- Harga utama -->
                            <div class="mt-2">
                                <strong class="text-sm text-pos-primary"
                                    x-text="money(p.price - p.discount) + ' / ' + (p.base_unit || 'pcs')">
                                </strong>
                            </div>

                            <!-- Informasi harga grosir -->
                            <template x-if="p.price_tiers && p.price_tiers.length">
                                <div class="pos-tier-prices mt-2 rounded-md bg-pos-primary-soft p-2">
                                    <div class="[font-size:12px] font-semibold text-pos-primary mb-1">
                                        Harga grosir
                                    </div>

                                    <template
                                        x-for="tier in [...p.price_tiers].sort((a,b) => Number(a.min_quantity) - Number(b.min_quantity))"
                                        :key="tier.min_quantity">

                                        <div
                                            class="flex items-center justify-between gap-2 [font-size:12px] text-pos-label">

                                            <span
                                                x-text="Number(tier.min_quantity).toLocaleString('id-ID') + '+ ' + (p.base_unit || 'pcs')">
                                            </span>

                                            <strong class="text-pos-ink" x-text="money(tier.price)">
                                            </strong>
                                        </div>

                                    </template>
                                </div>
                            </template>

                            <!-- Informasi multi-unit -->
                            <template x-if="p.units && p.units.length">
                                <div class="mt-2 [padding:7px_8px] rounded-md bg-amber-50">

                                    <div class="[font-size:12px] font-semibold text-amber-900 mb-1">
                                        Pilihan satuan
                                    </div>

                                    <template x-for="unit in p.units" :key="unit.id">

                                        <div
                                            class="flex items-center justify-between gap-2 [font-size:12px] text-pos-muted">

                                            <span
                                                x-text="unit.name + ' · ' + Number(unit.factor).toLocaleString('id-ID') + ' ' + (p.base_unit || 'pcs')">
                                            </span>

                                            <strong class="text-pos-ink"
                                                x-text="money(unit.price - (unit.discount || 0))">
                                            </strong>

                                        </div>

                                    </template>
                                </div>
                            </template>

                            <!-- Fractional quantity -->
                            <div x-show="p.allow_fraction" class="mt-2 [font-size:12px] text-pos-muted">

                                ⚖ Bisa dibeli dalam jumlah pecahan
                            </div>

                            <!-- Status produk -->
                            <div class="mt-2 [font-size:12px] text-pos-muted"
                                x-text="
        p.variants.length
            ? 'Pilihan varian'
            : (
                p.type === 'service'
                    ? 'Jasa · tanpa stok'
                    : (
                        p.tracked
                            ? 'Stok ' + Number(p.stock).toLocaleString('id-ID', {maximumFractionDigits:3}) + ' ' + (p.base_unit || 'pcs')
                            : 'Tersedia'
                    )
            )
    ">
                            </div>
                        </button>
                    </article>
                </template>
            </div>
            <template x-if="!filtered.length">
                <div role="status" aria-live="polite"
                    class="text-center text-pos-muted text-sm bg-white border border-pos-border rounded-lg [padding:22px] shadow-sm max-[701px]:[padding:18px] mt-4">
                    <p x-show="search">Tidak ada hasil untuk “<span x-text="search"></span>”.</p>
                    <p x-show="!search">Tidak ada menu di kategori ini.</p>
                    <button type="button" x-show="search || category !== 'all'" @click="search=''; category='all'" class="app-action-link mt-2 min-h-9 px-3 text-xs">Hapus pencarian dan filter</button>
                    @if (auth()->user()->role === 'admin')
                        <a class="pos-button mt-4"
                            href="{{ route('getting-started') }}">Tambah atau impor katalog</a>
                    @elseif (auth()->user()->role === 'manager')
                        <a class="pos-button mt-4"
                            href="{{ route('products.create') }}">Tambah katalog</a>
                    @endif
                </div>
            </template>
            <div class="mt-5 text-sm text-ink-700" x-show="filtered.length > visibleLimit"><p x-text="'Menampilkan '+visibleProducts.length+' dari '+filtered.length+' item. Cari nama atau scan barcode untuk langsung memilih.'"></p><button type="button" @click="visibleLimit += 60" class="mt-3 min-h-11 px-4 font-semibold bg-white border rounded-md">Tampilkan 60 item berikutnya</button></div>
        </section>
        <aside
            class="flex min-h-0 flex-col bg-white border border-pos-border rounded-lg p-5 shadow-sm sticky top-5 h-[calc(100vh_-_115px)] max-h-[calc(100vh_-_115px)] overflow-hidden max-[701px]:relative max-[701px]:top-auto max-[701px]:h-auto max-[701px]:max-h-none max-[701px]:overflow-visible max-[701px]:mt-5"
            id="order-cart">
            <div class="flex flex-wrap items-center justify-between gap-3 shrink-0">
                <h2 class="text-lg font-bold">Pesanan sekarang</h2><span
                    class="inline-block [padding:5px_10px] rounded-full bg-pos-primary-soft text-pos-primary-strong [font-size:12px] font-semibold"
                    x-text="itemCount+' item'"></span>
            </div>
            <div class="pos-cart-scroll min-h-0 flex-1 overflow-y-auto overscroll-contain pr-1">
            <div class="grid [gap:18px] mt-4 [grid-template-columns:1fr_1fr] gap-2.5"><label
                    class="pos-form-label">Jenis
                    pesanan<select x-model="orderType">
                        <option value="takeaway">Bawa pulang</option>
                        @if (auth()->user()->tenant->hasBusinessModule('food'))
                            <option value="dine_in">Di tempat</option>
                        @endif
                        <option value="delivery">
                            Diantar</option>
                    </select></label><label
                    class="pos-form-label"
                    x-show="orderType==='dine_in'">Nomor meja<input x-model="table" maxlength="30"
                        placeholder="Mis. 04"></label></div>
            <div class="[padding:36px_18px] text-center text-pos-muted text-sm" x-show="!cart.length">
                <div
                    class="w-9 h-9 grid place-items-center rounded-full bg-pos-primary-soft text-pos-primary font-bold shrink-0 mx-auto mb-3">
                    ＋</div>Pilih produk atau layanan untuk memulai.<br><span
                    class="text-pos-muted text-sm leading-relaxed">Pilihan dan catatan bisa
                    ditambahkan.</span>
            </div>
            <template x-for="line in cart" :key="line.key">
                <div class="py-4 border-b border-border-200 last:border-b-0">

                    {{-- Nama + total item --}}
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <strong class="block text-sm font-semibold leading-5 text-pos-ink-strong" x-text="line.name">
                            </strong>

                            <div x-show="line.addons.length" class="mt-1 text-xs leading-5 text-pos-muted"
                                x-text="line.addons.join(', ')">
                            </div>

                            <div x-show="line.note" class="mt-1 text-xs leading-5 text-pos-muted" x-text="line.note">
                            </div>
                        </div>

                        <strong class="shrink-0 text-sm font-semibold text-pos-ink-strong"
                            x-text="money((line.price - line.discount) * line.quantity)">
                        </strong>
                    </div>

                    {{-- Harga satuan / metadata --}}
                    <div class="flex items-center gap-2 mt-2">
                        <span class="text-xs leading-5 text-pos-muted"
                            x-text="
                    money(line.price - line.discount)
                    + ' / '
                    + (line.unit_name || 'pcs')
                ">
                        </span>

                        <span x-show="cartTier(line)"
                            class="inline-flex items-center rounded-full
                       bg-pos-primary-soft
                       px-2 py-0.5
                       text-xs font-bold tracking-wide
                       text-pos-primary">
                            HARGA GROSIR
                        </span>
                    </div>

                    {{-- Quantity --}}
                    <div class="flex items-center justify-end mt-3">
                        <div
                            class="flex items-center gap-2
                       [&_button]:h-9
                       [&_button]:w-9
                       [&_button]:rounded-md
                       [&_button]:border
                       [&_button]:border-pos-border
                       [&_button]:bg-pos-canvas
                       [&_button]:font-bold
                       [&_button]:transition-colors
                       [&_button:hover]:bg-pos-primary-soft">

                            <button type="button" @click="quantity(line.key,-1)"
                                :aria-label="'Kurangi ' + line.name">
                                −
                            </button>

                            <input
                                class="h-9 w-[72px] rounded-md
                           border border-pos-border
                           bg-white px-2 text-center
                           text-sm font-semibold text-pos-ink-strong
                           focus:border-pos-primary
                           focus:outline-none
                           focus:ring-2 focus:ring-pos-primary/10"
                                type="number" :value="line.quantity" :step="line.allow_fraction ? 0.001 : 1"
                                min="0" max="100000" :aria-label="'Jumlah ' + line.name"
                                @change="setQuantity(line.key, $event.target.value)">

                            <button type="button" @click="quantity(line.key,1)" :aria-label="'Tambah ' + line.name">
                                +
                            </button>
                        </div>
                    </div>

                </div>
            </template>
            @can('feature-crm')
            <label class="block mt-4 text-xs font-semibold text-ink-700">Cari pelanggan, nomor telepon, atau kode member
                <input type="search" x-model="customerSearch" @input.debounce.300ms="lookupCustomers()" maxlength="100" class="block w-full mt-2 rounded-md border-border min-h-11" placeholder="Ketik nama, telepon, atau kode member">
            </label>
            <p class="mt-1 text-xs text-ink-500">Maksimal 50 hasil. Pelanggan terpilih tetap disertakan.</p>
            <p x-show="customerSearchError" x-text="customerSearchError" role="alert" class="text-sm text-red-700"></p>
            <label
                    class="pos-form-label mt-4">Pelanggan
                    / member<select x-model="customer">
                        <option value="">Pelanggan umum</option>
                        <template x-for="person in customerOptions" :key="person.id"><option :value="person.id" x-text="person.name + (person.is_member ? ' · Member · ' + person.points + ' poin' : '')"></option></template>
                    </select>
            </label>
            <button type="button" @click="openCustomerForm()" class="min-h-11 mt-2 px-3 text-xs font-semibold border rounded-md border-border-200 text-primary-700">+ Tambah pelanggan / member</button>
            @endcan
            <label
                class="pos-form-label mt-4">Catatan
                pesanan<input x-model="orderNote" placeholder="Mis. bungkus terpisah" maxlength="300"></label>
            </div>
            <div class="shrink-0 border-t border-pos-border bg-white pt-3">
            <div
                class="[&_>_div]:[padding:13px_0] [&_>_div]:border-b border-border-200 [&>a:not(.flex):not(.inline-flex)]:block [&_>_a]:[padding:13px_0] [&_>_a]:border-b border-border-200 [&_>_:last-child]:[border-bottom:0] mt-4 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-3"><span
                        class="text-pos-muted text-sm leading-relaxed">Subtotal</span><span
                        x-text="money(amounts.subtotal)"></span></div>
                <div class="flex flex-wrap items-center justify-between gap-3" x-show="amounts.discount"><span
                        class="text-pos-muted text-sm leading-relaxed">Diskon menu</span><span
                        x-text="'-'+money(amounts.discount)"></span></div>
                <div class="flex flex-wrap items-center justify-between gap-3" x-show="amounts.loyaltyDiscount"><span
                        class="text-pos-muted text-sm leading-relaxed">Potongan poin</span><span
                        x-text="'-'+money(amounts.loyaltyDiscount)"></span></div>
                <div class="flex flex-wrap items-center justify-between gap-3" x-show="amounts.tax"><span
                        class="text-pos-muted text-sm leading-relaxed">Pajak</span><span
                        x-text="money(amounts.tax)"></span></div>
                <div class="flex flex-wrap items-center justify-between gap-3"><strong>Total</strong><strong
                        class="text-xl" x-text="money(amounts.total)"></strong></div>
            </div>
            <button
                class="pos-button pos-button-primary w-full mt-3"
                @click="pay()" :disabled="!cart.length || busy">Lanjut pembayaran →</button><button
                class="pos-button w-full mt-2"
                @click="hold()" :disabled="!cart.length">Simpan pesanan sementara</button>
            <p class="text-pos-muted leading-relaxed text-center mt-3 [font-size:12px]">Draft disimpan pada
                perangkat ini.</p>
            </div>
        </aside>
    </main>
    <button
        class="pos-button pos-button-primary hidden max-[701px]:fixed max-[701px]:[bottom:15px] max-[701px]:[left:16px] max-[701px]:[right:16px] max-[701px]:flex max-[701px]:[z-index:30] max-[701px]:shadow-lg justify-between"
        :inert="!!modal"
        @click="document.getElementById('order-cart').scrollIntoView({behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'})"><span
            x-text="itemCount+' item · Lihat pesanan'"></span><strong x-text="money(amounts.total)"></strong></button>
    <div data-dialog-portal class="[&[x-cloak]]:!hidden fixed inset-0 [z-index:80] bg-black/40 flex items-center justify-center [padding:18px] [backdrop-filter:blur(3px)] [&_h2]:[font-size:22px] [&_h2]:font-bold"
        x-show="modal" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0" @keydown.escape.window="if(!busy)modal=''" @keydown.tab="trapFocus($event)"
        role="dialog" aria-modal="true" :aria-label="dialogLabel">
        <div data-dialog-panel
            class="w-full [max-width:480px] [max-height:90vh] overflow-auto bg-white [border-radius:18px] p-6"><button
                class="pos-button float-right ml-4"
                @click="modal=''" :disabled="busy" aria-label="Tutup dialog">×</button>
            <p class="[padding:13px_16px] rounded-md bg-pos-warning-soft text-pos-warning-ink text-sm leading-relaxed !bg-pos-danger-soft !text-pos-danger-ink mb-3 clear-both"
                x-show="error" x-text="error" role="alert"></p>
            <template x-if="modal==='item' && selected">
                <section>
                    <h2 x-text="selected.name"></h2>
                    <p class="text-pos-muted text-sm leading-relaxed mt-2">Sesuaikan pilihan pesanan.</p>
                    <!-- Ringkasan harga -->
                    <div class="mt-4 [padding:14px] rounded-lg bg-pos-canvas border border-pos-border">

                        <div class="[font-size:12px] text-pos-muted">
                            Harga satuan
                        </div>

                        <div class="mt-1 text-lg font-bold text-pos-primary"
                            x-text="money(selected.price - selected.discount) + ' / ' + (selected.base_unit || 'pcs')">
                        </div>

                        <!-- Harga grosir -->
                        <template x-if="selected.price_tiers && selected.price_tiers.length">

                            <div class="mt-4">

                                <div class="text-xs font-bold text-pos-ink">
                                    Harga grosir
                                </div>

                                <div class="mt-2 overflow-hidden rounded-md border border-pos-border">

                                    <template
                                        x-for="tier in [...selected.price_tiers].sort((a,b) => Number(a.min_quantity) - Number(b.min_quantity))"
                                        :key="tier.min_quantity">

                                        <div
                                            class="flex items-center justify-between gap-4 [padding:9px_11px] border-b border-border-200 last:border-0">

                                            <span class="[font-size:12px] text-pos-muted"
                                                x-text="'Minimal ' + Number(tier.min_quantity).toLocaleString('id-ID') + ' ' + (selected.base_unit || 'pcs')">
                                            </span>

                                            <strong class="text-xs text-pos-primary"
                                                x-text="money(tier.price) + ' / ' + (selected.base_unit || 'pcs')">
                                            </strong>

                                        </div>

                                    </template>

                                </div>

                            </div>

                        </template>

                        <!-- Multi unit -->
                        <template x-if="selected.units && selected.units.length">

                            <div class="mt-4">

                                <div class="text-xs font-bold text-pos-ink">
                                    Pilihan satuan
                                </div>

                                <template x-for="unit in selected.units" :key="unit.id">

                                    <div class="flex items-center justify-between gap-3 mt-2 text-xs">

                                        <span class="text-pos-muted"
                                            x-text="
                            unit.name +
                            ' · isi ' +
                            Number(unit.factor).toLocaleString('id-ID') +
                            ' ' +
                            (selected.base_unit || 'pcs')
                        ">
                                        </span>

                                        <strong x-text="money(unit.price - (unit.discount || 0))">
                                        </strong>

                                    </div>

                                </template>

                            </div>

                        </template>

                        <!-- Fractional -->
                        <div x-show="selected.allow_fraction"
                            class="mt-4 [padding:9px_11px] rounded-md bg-pos-primary-soft [font-size:12px] text-pos-primary-strong">

                            <x-icon class="mr-1 fa-solid fa-circle-check" /> Bisa dibeli dalam jumlah pecahan,
                            misalnya 0,5 atau 1,5
                            <span x-text="selected.base_unit || 'pcs'"></span>.

                        </div>

                    </div>
                    <div class="grid gap-3 mt-4 sm:grid-cols-2">
                        <label class="text-sm">Satuan jual<select class="w-full mt-1 border rounded-md"
                                x-model="saleUnit" @change="variant=''">
                                <option value="" x-text="selected.base_unit || 'pcs'"></option>
                                <template x-for="u in (selected.units || [])" :key="u.id">
                                    <option :value="u.id"
                                        x-text="u.name+' ('+u.factor+' '+selected.base_unit+')'"></option>
                                </template>
                            </select>
                        </label>
                        <label class="text-sm">Jumlah<input class="w-full mt-1 border rounded-md" type="number"
                                x-model.number="itemQuantity" :min="selected.allow_fraction ? 0.001 : 1"
                                :step="selected.allow_fraction ? 0.001 : 1" max="100000"></label>
                    </div>
                    <!-- Status harga aktif -->
                    <div class="mt-3">

                        <!-- Harga grosir sedang aktif -->
                        <template x-if="activeTier">
                            <div
                                class="rounded-lg border border-primary-100 bg-pos-primary-soft [padding:12px_14px]">

                                <div class="flex items-start justify-between gap-4">

                                    <div>
                                        <div class="text-xs font-bold text-pos-primary">
                                            <x-icon class="mr-1 fa-solid fa-circle-check" /> Harga grosir diterapkan
                                        </div>

                                        <div class="mt-1 [font-size:12px] text-pos-muted"
                                            x-text="
                            'Karena membeli minimal ' +
                            formatQuantity(activeTier.min_quantity) +
                            ' ' +
                            (selected.base_unit || 'pcs')
                        ">
                                        </div>
                                    </div>

                                    <div class="text-right">
                                        <div class="text-sm font-bold text-pos-primary"
                                            x-text="
                            money(
                                selectedUnit.price -
                                selectedUnit.discount
                            )
                            + ' / '
                            + (selected.base_unit || 'pcs')
                        ">
                                        </div>

                                        <div x-show="wholesaleSaving > 0"
                                            class="mt-1 [font-size:12px] text-primary-700"
                                            x-text="'Hemat ' + money(wholesaleSaving)">
                                        </div>
                                    </div>

                                </div>

                            </div>
                        </template>

                        <!-- Belum mencapai harga grosir -->
                        <template x-if="!activeTier && nextTier">
                            <div
                                class="rounded-lg border border-amber-200 bg-amber-50 [padding:11px_13px]">

                                <div class="[font-size:12px] text-amber-900"
                                    x-text="
                    'Tambah ' +
                    formatQuantity(
                        Number(nextTier.min_quantity) -
                        Number(itemQuantity)
                    ) +
                    ' ' +
                    (selected.base_unit || 'pcs') +
                    ' lagi untuk harga ' +
                    money(nextTier.price) +
                    ' / ' +
                    (selected.base_unit || 'pcs')
                ">
                                </div>

                            </div>
                        </template>

                    </div>
                    <label
                        class="pos-form-label mt-5"
                        x-show="selected.variants.length">Ukuran / varian<select x-model="variant"
                            @change="saleUnit=''">
                            <option value="">Reguler</option><template x-for="v in selected.variants"
                                :key="v.id">
                                <option :value="v.id" x-text="v.name+' · '+money(v.price-v.discount)">
                                </option>
                            </template>
                        </select></label>
                    <div x-show="selected.addons.length" class="mt-4">
                        <p class="text-xs font-semibold text-pos-label">Tambahan (opsional)</p>
                        <template x-for="a in selected.addons" :key="a.id"><label
                                class="flex flex-wrap items-center gap-3 py-3 text-sm border-b"><input type="checkbox"
                                    :value="a.id" x-model.number="addonIds"><span x-text="a.name"
                                    class="flex-1"></span><span x-text="'+'+money(a.price)"></span></label></template>
                    </div><label
                        class="pos-form-label mt-4">Catatan
                        item<input x-model="itemNote" maxlength="300"
                            placeholder="Mis. less ice, tanpa gula"></label><button
                        class="pos-button pos-button-primary w-full mt-5"
                        @click="addItem()">Tambahkan · <span
                            x-text="money(Math.round(selectedUnit.price*itemQuantity)-Math.round(selectedUnit.discount*itemQuantity))"></span></button>
                </section>
            </template>
            <section x-show="modal==='history'">
                <div class="flex items-start justify-between gap-4 mb-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.14em] text-pos-muted">Aktivitas kasir</p>
                        <h2 class="mt-1 text-xl font-bold text-pos-ink-strong">Riwayat transaksi</h2>
                        <p class="mt-1 text-xs leading-5 text-pos-muted">20 transaksi terakhir yang Anda proses.</p>
                    </div>
                    <span class="grid w-10 h-10 place-items-center rounded-full bg-pos-primary-soft text-pos-primary shrink-0">
                        <x-icon class="fa-solid fa-clock-rotate-left" />
                    </span>
                </div>

                <div class="space-y-2">
                    @forelse ($recentOrders as $order)
                        <a href="{{ route('orders.show', $order) }}"
                            class="block p-4 transition-colors bg-white border border-pos-border-soft rounded-xl hover:border-pos-border-hover hover:bg-pos-canvas">
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="grid w-8 h-8 place-items-center rounded-lg bg-pos-primary-soft text-pos-primary shrink-0">
                                            <x-icon class="text-xs fa-solid fa-receipt" />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-pos-ink-strong truncate">
                                                {{ $order->invoice_number }}</p>
                                            <p class="mt-0.5 text-xs text-pos-muted">
                                                {{ optional($order->sold_at ?? $order->created_at)->format('d M Y · H:i') }}
                                                · {{ $order->customer->name ?? 'Pelanggan umum' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <p class="text-sm font-bold text-pos-ink-strong">Rp
                                        {{ number_format($order->grand_total, 0, ',', '.') }}</p>
                                    <span
                                        class="inline-flex items-center gap-1 mt-1 text-xs font-bold {{ $order->payment_status === 'paid' ? 'text-pos-primary' : 'text-amber-700' }}">
                                        <span
                                            class="w-1.5 h-1.5 rounded-full {{ $order->payment_status === 'paid' ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                                        {{ $order->payment_status === 'paid' ? 'LUNAS' : 'BELUM LUNAS' }}
                                    </span>
                                </div>
                            </div>
                            <div
                                class="flex items-center justify-between mt-3 pt-3 border-t border-border-200 text-xs">
                                <span class="text-pos-muted">{{ $order->items->count() }} jenis item</span>
                                <span class="font-semibold text-pos-primary">Detail & struk <x-icon
                                        class="ml-1 fa-solid fa-chevron-right text-[8px]" /></span>
                            </div>
                        </a>
                    @empty
                        <div class="py-12 text-center">
                            <span
                                class="grid w-12 h-12 mx-auto place-items-center rounded-full bg-pos-primary-soft text-pos-primary"><x-icon
                                    class="fa-solid fa-receipt" /></span>
                            <h3 class="mt-3 text-sm font-bold text-pos-ink-strong">Belum ada transaksi</h3>
                            <p class="mt-1 text-xs text-pos-muted">Transaksi yang Anda proses akan muncul di sini.</p>
                        </div>
                    @endforelse
                </div>

                @if (auth()->user()->role !== 'kasir')
                    <a href="{{ route('orders.index') }}"
                        class="flex items-center justify-center w-full h-11 gap-2 mt-4 rounded-lg border border-pos-border text-xs font-semibold text-pos-ink hover:bg-pos-hover">
                        Lihat seluruh riwayat <x-icon class="text-xs fa-solid fa-arrow-right" />
                    </a>
                @endif
            </section>

            <section x-show="modal==='pay'">
                <h2>Pembayaran</h2>
                <p class="[font-size:clamp(24px,_3vw,_32px)] font-bold [letter-spacing:-0.04em] [margin:12px_0_7px] max-[701px]:[font-size:24px]"
                    x-text="money(amounts.total)"></p>
                <fieldset class="mt-4">
                    <legend class="mb-2 text-sm font-semibold text-ink-900">Metode pembayaran</legend>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <label>
                            <input class="pos-payment-radio sr-only" type="radio" name="payment_method" value="cash" x-model="method" @change="manualConfirmed=false">
                            <span class="pos-payment-choice">Tunai <x-icon aria-hidden="true" class="pos-payment-check fa-solid fa-circle-check text-pos-primary-strong" /></span>
                        </label>
                        @can('feature-qris')
                            <label>
                                <input class="pos-payment-radio sr-only" type="radio" name="payment_method" value="midtrans" x-model="method" :disabled="!online" :aria-describedby="!online ? 'payment-offline-hint' : null" @change="manualConfirmed=false">
                                <span class="pos-payment-choice">QRIS otomatis <x-icon aria-hidden="true" class="pos-payment-check fa-solid fa-circle-check text-pos-primary-strong" /></span>
                            </label>
                        @endcan
                        @can('feature-crm')
                            <label>
                                <input class="pos-payment-radio sr-only" type="radio" name="payment_method" value="credit" x-model="method" @change="manualConfirmed=false">
                                <span class="pos-payment-choice">Catat bon <x-icon aria-hidden="true" class="pos-payment-check fa-solid fa-circle-check text-pos-primary-strong" /></span>
                            </label>
                        @endcan
                        <label>
                            <input class="pos-payment-radio sr-only" type="radio" name="payment_method" value="transfer" x-model="method" :disabled="!online" :aria-describedby="!online ? 'payment-offline-hint' : null" @change="manualConfirmed=false">
                            <span class="pos-payment-choice">Transfer bank <x-icon aria-hidden="true" class="pos-payment-check fa-solid fa-circle-check text-pos-primary-strong" /></span>
                        </label>
                        <label>
                            <input class="pos-payment-radio sr-only" type="radio" name="payment_method" value="qris_manual" x-model="method" :disabled="!online" :aria-describedby="!online ? 'payment-offline-hint' : null" @change="manualConfirmed=false">
                            <span class="pos-payment-choice">QRIS toko (manual) <x-icon aria-hidden="true" class="pos-payment-check fa-solid fa-circle-check text-pos-primary-strong" /></span>
                        </label>
                    </div>
                    <p id="payment-offline-hint" x-show="!online" class="mt-2 text-sm text-ink-700">QRIS dan transfer memerlukan koneksi. Antrean pembayaran tunai tetap tersedia.</p>
                </fieldset>
                <div x-show="['transfer','qris_manual'].includes(method)" x-cloak class="p-4 mt-4 space-y-3 border rounded-md border-border-200">
                    <p class="text-sm text-ink-700">Gunakan rekening atau QRIS milik toko. GrowPOS hanya mencatat pembayaran ini; tidak memeriksa saldo bank dan tidak menambah saldo pencairan GrowPOS.</p>
                    <label class="block text-sm">Referensi pembayaran (opsional)<input x-model="paymentReference" maxlength="100" class="block w-full mt-2 border rounded-md border-border-200"></label>
                    <label class="flex items-start gap-3 text-sm"><input type="checkbox" x-model="manualConfirmed" class="mt-1"> Saya sudah memeriksa dana masuk sebesar total tagihan di rekening/aplikasi toko.</label>
                </div>
                <p x-show="method==='credit'" class="mt-4 text-sm text-ink-700">Bon dicatat sebagai piutang tanpa penerimaan tunai. Pilih pelanggan pada pesanan sebelum konfirmasi.</p>
                <div x-show="canUsePoints" x-cloak class="p-4 mt-4 border rounded-md border-border-200 bg-primary-50">
                    <p class="text-sm font-semibold text-primary-900">Poin member: <span x-text="formatQuantity(selectedCustomer?.points || 0)"></span></p>
                    <label class="block mt-3 text-xs font-semibold text-ink-900">Gunakan poin
                        <input type="number" min="0" :step="config.pointRedemptionPoints" :max="maxRedeemablePoints" x-model.number="pointsToRedeem" class="block w-full mt-1 rounded-md border-border-200">
                    </label>
                    <p class="mt-2 text-xs text-ink-700" x-text="`Setiap ${formatQuantity(config.pointRedemptionPoints)} poin memberi potongan ${money(config.pointRedemptionValue)}. Maksimal saat ini ${formatQuantity(maxRedeemablePoints)} poin.`"></p>
                </div>
                <div x-show="canUseStampReward" x-cloak class="p-4 mt-4 border rounded-md border-border-200 bg-primary-50">
                    <p class="text-sm font-semibold text-primary-900">Stamp member: <span x-text="formatQuantity(selectedCustomer?.stamp_balance || 0)"></span> / <span x-text="formatQuantity(config.stampRewardGoal)"></span></p>
                    <label class="flex items-start gap-2 mt-3 text-sm text-ink-900"><input type="checkbox" x-model="useStampReward" class="mt-1"><span>Gunakan reward potongan <strong x-text="money(config.stampRewardValue)"></strong></span></label>
                    <p class="mt-2 text-xs text-ink-700">Reward ditahan saat pembayaran diproses. Jika pembayaran QRIS gagal atau dibatalkan, stamp dikembalikan. Transaksi tetap bisa mendapat 1 stamp jika nilai belanja setelah potongan memenuhi minimum.</p>
                </div>
                <form @submit.prevent="submit()">
                    <div x-show="method==='cash'"><label
                            class="pos-form-label mt-5">Uang
                            diterima (Rp)<input type="text" inputmode="numeric" aria-describedby="cash-entry-help" :value="currencyInput(cash)"
                                @input="setCurrencyField('cash', $event.target.value); $event.target.value=currencyInput(cash)"
                                :required="method === 'cash'"></label>
                        <div class="flex flex-wrap items-center gap-3 mt-3"><button type="button"
                                class="pos-button"
                                @click="cash=amounts.total">Uang pas</button><template
                                x-for="amount in [20000,50000,100000]" :key="amount"><button type="button"
                                    class="pos-button"
                                    x-show="amount>=amounts.total" @click="cash=amount"
                                    x-text="money(amount)"></button></template></div>
                        <p id="cash-entry-help" x-show="!Number(cash) || Number(cash) < amounts.total" class="mt-2 text-sm text-ink-700" role="status">
                            Masukkan uang diterima atau pilih Uang pas. <span x-show="Number(cash) > 0" x-text="'Kurang ' + money(Math.max(0, amounts.total - Number(cash)))"></span>
                        </p>
                        <p class="text-pos-muted text-sm leading-relaxed mt-4">Kembalian <strong
                                x-text="money(Math.max(0,Number(cash)-amounts.total))"></strong></p>
                    </div>
                    <p class="text-pos-muted text-sm leading-relaxed mt-4" x-show="method==='midtrans'">
                        Buat QR, lalu tunggu konfirmasi pembayaran dari server.</p><button
                        class="pos-button pos-button-primary w-full mt-5"
                        :disabled="busy || (method==='cash' && Number(cash) < amounts.total)"
                        x-text="busy ? 'Memproses…' : method==='credit' ? 'Konfirmasi bon' : method==='cash' ? (online ? 'Konfirmasi tunai' : 'Simpan transaksi tunai di perangkat') : method==='midtrans' ? 'Buat QRIS' : method==='transfer' ? 'Konfirmasi transfer' : 'Konfirmasi QRIS toko'"></button>
                </form>
            </section>
            <section x-show="modal==='customer'" x-cloak>
                <h2>Tambah pelanggan</h2>
                <p class="mt-2 text-sm text-ink-700">Pelanggan dapat dipilih untuk nota ini.</p>
                <form @submit.prevent="saveCustomer()" class="mt-4 space-y-3">
                    <label class="block text-xs font-semibold">Nama pelanggan<input x-model.trim="newCustomerName" required maxlength="255" class="block w-full mt-1 rounded-md border-border-200"></label>
                    <label class="block text-xs font-semibold">Nomor WhatsApp<input x-model.trim="newCustomerPhone" required maxlength="20" inputmode="tel" class="block w-full mt-1 rounded-md border-border-200"></label>
                    @can('feature-loyalty')
                        <label class="flex items-start gap-2 text-sm"><input type="checkbox" x-model="newCustomerMember" class="mt-1"><span>Daftarkan sebagai member dan bagikan kartu setelah transaksi</span></label>
                    @endcan
                    <p x-show="customerCreateError" x-text="customerCreateError" role="alert" class="text-sm text-red-700"></p>
                    <button :disabled="busy" class="w-full min-h-11 px-4 text-sm font-semibold text-white rounded-md bg-primary-700">Simpan pelanggan</button>
                </form>
            </section>
            <section x-show="modal==='drafts'">
                <h2>Pesanan tersimpan</h2>
                <p class="text-pos-muted text-sm leading-relaxed mt-2">Belum dibayar dan belum memotong
                    stok.</p><template x-for="draft in drafts" :key="draft.id"><button
                        class="pos-button justify-between w-full mt-3"
                        @click="resume(draft.id)"><span x-text="draft.name"></span><span>Buka
                            →</span></button></template>
                <p class="[padding:36px_18px] text-center text-pos-muted text-sm" x-show="!drafts.length">
                    Belum ada draft pesanan.</p>
            </section>
            <section x-show="modal==='queue'">
                <h2>Antrean perangkat</h2>
                <p class="text-pos-muted text-sm leading-relaxed mt-2">Transaksi di sini belum
                    terkonfirmasi tersimpan di server. Jangan menerima pembayaran kedua kali.</p>
                <div class="flex flex-wrap items-center gap-3 mt-4"><button
                        class="pos-button"
                        @click="syncQueue()" :disabled="syncing || busy || !online"
                        x-text="syncing?'Menyinkronkan…':'Coba sinkronkan tunai'"></button><button
                        class="pos-button"
                        @click="backupQueue()" :disabled="!queue.length">Unduh cadangan</button></div><template
                    x-for="entry in queue" :key="entry.payload.checkout_key">
                    <div
                        class="bg-white border border-pos-border rounded-lg [padding:22px] shadow-sm max-[701px]:[padding:18px] mt-4">
                        <strong x-text="money(entry.payload.grand_total)"></strong>
                        <p class="text-pos-muted text-sm leading-relaxed"
                            x-text="entry.payload.payment_method+' · '+new Date(entry.payload.sold_at).toLocaleString('id-ID')">
                        </p>
                        <p class="text-pos-muted leading-relaxed break-all [font-size:12px]"
                            x-text="entry.payload.checkout_key"></p>
                        <p class="[padding:13px_16px] rounded-md bg-pos-warning-soft text-pos-warning-ink text-sm leading-relaxed mt-3"
                            x-show="entry.error" x-text="entry.error"></p><button
                            class="pos-button mt-3"
                            @click="retry(entry)" :disabled="!online || busy || syncing">Periksa / kirim
                            ulang</button>
                    </div>
                </template>
                <p class="[padding:36px_18px] text-center text-pos-muted text-sm" x-show="!queue.length"><x-icon class="mr-1 fa-solid fa-circle-check" />
                    Semua transaksi sudah tersinkron.</p><a
                    class="pos-button mt-4"
                    href="{{ route('help') }}">Cara menangani antrean tertahan</a>
            </section>
            <section x-show="modal==='pendingPayments'">
                <p class="mb-3 text-sm text-ink-700">Menampilkan maksimal 50 pembayaran terbaru. <a class="app-inline-link" href="{{ route('orders.index') }}">Lihat seluruh riwayat transaksi</a>.</p>
                <h2>QRIS menunggu konfirmasi</h2>
                <p class="text-pos-muted text-sm leading-relaxed mt-2">Buka kembali pembayaran yang sudah
                    dibuat. Periksa status sebelum menerima pembayaran lain.</p><template
                    x-for="pending in pendingPayments" :key="pending.order_id">
                    <div
                        class="bg-white border border-pos-border rounded-lg [padding:22px] shadow-sm max-[701px]:[padding:18px] mt-3">
                        <p class="break-all" x-text="pending.invoice_number"></p><strong
                            x-text="money(pending.grand_total)"></strong><button
                            class="pos-button mt-3"
                            @click="payment=pending;modal='qris';checkPayment()">Buka dan periksa</button>
                    </div>
                </template>
            </section>
            <template x-if="modal==='qris' && payment">
                <section>
                    <h2>Scan untuk membayar</h2>
                    <p class="[font-size:clamp(24px,_3vw,_32px)] font-bold [letter-spacing:-0.04em] [margin:12px_0_7px] max-[701px]:[font-size:24px]"
                        x-text="money(payment.grand_total)"></p><template x-if="payment.qr_url"><img
                            :src="payment.qr_url" alt="Kode QRIS pembayaran"
                            class="object-contain w-64 h-64 mx-auto"></template>
                    <p x-show="!payment.qr_url"
                        class="[padding:13px_16px] rounded-md bg-pos-warning-soft text-pos-warning-ink text-sm leading-relaxed">
                        Kode QR belum tersedia. Periksa status nota ini sebelum membuat pembayaran lain.</p>
                    <p class="text-pos-muted text-sm leading-relaxed mt-3">Tunggu konfirmasi server. QR ini
                        dapat dibuka kembali melalui tombol QRIS menunggu.</p><button
                        class="pos-button pos-button-primary w-full mt-4"
                        @click="checkPayment()" :disabled="busy"
                        x-text="busy?'Memeriksa…':'Periksa pembayaran'"></button>
                </section>
            </template>
            <template x-if="modal==='receipt' && receipt">
                <section><span
                        class="inline-block [padding:5px_10px] rounded-full bg-pos-primary-soft text-pos-primary-strong [font-size:12px] font-semibold">TERCATAT
                        DI SERVER</span>
                    <h2 class="mt-3">Transaksi berhasil.</h2>
                    <p class="[font-size:clamp(24px,_3vw,_32px)] font-bold [letter-spacing:-0.04em] [margin:12px_0_7px] max-[701px]:[font-size:24px]"
                        x-text="money(receipt.grand_total)"></p>
                    <p class="text-pos-muted text-sm leading-relaxed break-all"
                        x-text="receipt.invoice_number"></p><a
                        class="pos-button pos-button-primary w-full mt-5"
                        :href="'/orders/' + receipt.order_id + '/print'" target="_blank" rel="noopener">Cetak struk
                        ↗</a>
                    <p x-show="receipt.loyalty_discount && receipt.loyalty_program_type==='points'" class="mt-3 text-xs text-ink-700">Potongan poin: <strong x-text="money(receipt.loyalty_discount)"></strong> · <span x-text="formatQuantity(receipt.points_redeemed)"></span> poin digunakan</p>
                    <p x-show="receipt.loyalty_discount && receipt.loyalty_program_type==='stamps'" class="mt-3 text-xs text-ink-700">Reward stamp digunakan: <strong x-text="money(receipt.loyalty_discount)"></strong> · <span x-text="formatQuantity(receipt.stamps_redeemed)"></span> stamp</p>
                    <div x-show="receipt.loyalty_card_url" x-cloak class="p-4 mt-4 text-left border rounded-lg border-border-200 bg-primary-50">
                        <p class="text-sm font-semibold text-primary-900">Kartu loyalitas pelanggan</p>
                        <p x-show="receipt.points_awarded" class="mt-1 text-xs text-primary-900">Poin didapat: <strong x-text="'+'+formatQuantity(receipt.points_awarded)"></strong> · Saldo <strong x-text="formatQuantity(receipt.points_balance)"></strong></p>
                        <p x-show="receipt.loyalty_program_type==='stamps' && receipt.stamps_awarded" class="mt-1 text-xs text-primary-900">Stamp didapat: <strong x-text="'+'+formatQuantity(receipt.stamps_awarded)"></strong> · Saldo <strong x-text="formatQuantity(receipt.stamp_balance)"></strong></p>
                        <p class="mt-2 text-xs text-ink-700">Bagikan tautan kartu yang sama ke pelanggan. Admin meninjau pesan sebelum mengirimkannya.</p>
                        <div class="flex flex-wrap gap-2 mt-3">
                            <a :href="receipt.whatsapp_share_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center min-h-10 px-3 text-xs font-semibold text-white rounded-md bg-primary-700">Bagikan lewat WhatsApp</a>
                            <button type="button" @click="copyCardLink()" class="inline-flex items-center min-h-10 px-3 text-xs font-semibold border rounded-md border-border-200">Salin tautan kartu</button>
                            <a :href="receipt.loyalty_card_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center min-h-10 px-3 text-xs font-semibold border rounded-md border-border-200">Lihat kartu</a>
                        </div>
                    </div><button
                        class="pos-button w-full mt-2"
                        @click="location.reload()">Pesanan berikutnya</button>
                </section>
            </template>
            <section x-show="modal==='openShift'">
                <h2>Siap buka kedai?</h2>
                <p class="text-pos-muted text-sm leading-relaxed mt-2">Catat modal tunai yang ada di laci
                    sebelum transaksi pertama.</p>
                <form @submit.prevent="openShift()"><label
                        class="pos-form-label mt-5">Modal
                        awal (Rp)<input type="text" inputmode="numeric" :value="currencyInput(shiftCash)"
                            @input="setCurrencyField('shiftCash', $event.target.value); $event.target.value=currencyInput(shiftCash)"
                            required></label><button
                        class="pos-button pos-button-primary w-full mt-5"
                        :disabled="busy">Mulai jualan</button></form>
            </section>
            <section x-show="modal==='closeShift'">
                <h2>Tutup penjualan</h2>
                <p class="text-pos-muted text-sm leading-relaxed mt-2">Pastikan antrean di perangkat lain
                    juga sudah tersinkron.</p>
                <p class="text-pos-muted text-sm leading-relaxed mt-5">Kas yang diharapkan</p>
                <p class="[font-size:clamp(24px,_3vw,_32px)] font-bold [letter-spacing:-0.04em] [margin:12px_0_7px] max-[701px]:[font-size:24px]"
                    x-text="money(shiftSummary?.cash_expected)"></p>
                <form @submit.prevent="closeShift()"><label
                        class="pos-form-label">Uang
                        fisik di laci (Rp)<input type="text" inputmode="numeric" :value="currencyInput(shiftCash)"
                            @input="setCurrencyField('shiftCash', $event.target.value); $event.target.value=currencyInput(shiftCash)"
                            required></label><button
                        class="pos-button pos-button-primary w-full mt-5"
                        :disabled="busy">Simpan & tutup penjualan</button></form>
            </section>
        </div>
    </div>
    <x-toast-stack />
                        </div>
                    </div>
                </turbo-frame>
            </div>
        </div>
    </div>
</body>

</html>
