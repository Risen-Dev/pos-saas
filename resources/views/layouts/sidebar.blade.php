@php
    $user = auth()->user();
    $tenant = $user->tenant;
    $isAdmin = $user->role === 'admin';
    $platformAdmin = \Illuminate\Support\Facades\Gate::allows('platform-admin');
    $businessCount = $isAdmin ? $user->tenants()->count() : 1;

    $canQris = \Illuminate\Support\Facades\Gate::allows('manage-finance') && \Illuminate\Support\Facades\Gate::allows('feature-qris');
    $paymentReviewCount = $canQris && $tenant ? \App\Models\Order::needsPaymentReview()->count() : 0;
    $hasStock = (bool) $tenant?->hasModule('goods', 'food');

    $catalogItems = [
        ['route' => 'products.index', 'label' => $tenant?->catalogLabel() ?? 'Produk', 'icon' => 'fa-box', 'patterns' => ['products.index']],
        ['route' => 'categories.index', 'label' => 'Kategori', 'icon' => 'fa-layer-group', 'patterns' => ['categories.*']],
        ['route' => 'menu.configure', 'label' => $tenant?->hasModule('food') ? 'Varian, tambahan & resep' : 'Varian & pilihan', 'icon' => 'fa-sliders', 'patterns' => ['menu.configure']],
    ];

    // Order follows the working day: selling and running orders first, then customers,
    // catalog and stock, money, reports, and settings last. Visibility mirrors the route
    // middleware: shifts = every role, reports = admin & manager, cash = admin,
    // finance = tenant owner, settings = admin. Cashiers use cashier-sidebar.
    // Payment checks are not a menu: they surface as alerts on Ringkasan and Riwayat transaksi.
    $groups = [
        [
            'label' => 'Jualan',
            'items' => [
                ['route' => 'orders.index', 'label' => 'Riwayat transaksi', 'icon' => 'fa-receipt', 'patterns' => ['orders.*', 'payments.*'], 'visible' => true, 'badge' => $paymentReviewCount, 'badge_label' => $paymentReviewCount . ' pembayaran QRIS perlu dicek'],
                ['route' => 'kitchen.index', 'label' => 'Dapur', 'icon' => 'fa-utensils', 'patterns' => ['kitchen.*'], 'visible' => $tenant?->hasModule('food')],
                ['route' => 'tables.index', 'label' => 'Meja', 'icon' => 'fa-table-cells-large', 'patterns' => ['tables.*'], 'visible' => $tenant?->hasModule('food')],
                ['route' => 'services.index', 'label' => 'Pengerjaan jasa', 'icon' => 'fa-screwdriver-wrench', 'patterns' => ['services.index', 'services.update'], 'visible' => $tenant?->hasModule('services')],
                ['route' => 'bookings.index', 'label' => 'Booking', 'icon' => 'fa-calendar-check', 'patterns' => ['bookings.*'], 'visible' => $tenant?->hasModule('services')],
            ],
        ],
        [
            'label' => 'Pelanggan & promo',
            'items' => [
                ['route' => 'customers.index', 'label' => 'Pelanggan & bon', 'icon' => 'fa-users', 'patterns' => ['customers.*'], 'visible' => \Illuminate\Support\Facades\Gate::allows('feature-crm')],
                ['route' => 'discounts.index', 'label' => 'Promo', 'icon' => 'fa-tag', 'patterns' => ['discounts.*'], 'visible' => true],
            ],
        ],
        [
            'label' => $hasStock ? 'Katalog & stok' : 'Katalog',
            // A catalog-only business gets its catalog pages directly instead of one lone sub-menu.
            'items' => $hasStock ? [
                [
                    'label' => 'Katalog',
                    'icon' => 'fa-boxes-stacked',
                    'patterns' => ['products.*', 'categories.*', 'menu.configure'],
                    'children' => $catalogItems,
                    'visible' => true,
                ],
                [
                    'label' => 'Persediaan',
                    'icon' => 'fa-cubes',
                    'patterns' => ['inventory.*', 'materials.*', 'suppliers.*', 'purchases.*', 'stocktakes.*', 'stock-movements.*'],
                    'children' => [
                        ['route' => 'inventory.index', 'label' => 'Stok', 'icon' => 'fa-boxes-packing', 'patterns' => ['inventory.index', 'inventory.expiry']],
                        ['route' => 'stock-movements.index', 'label' => 'Riwayat stok', 'icon' => 'fa-arrow-right-arrow-left', 'patterns' => ['inventory.history', 'stock-movements.*']],
                        ['route' => 'purchases.index', 'label' => 'Belanja stok', 'icon' => 'fa-cart-flatbed', 'patterns' => ['purchases.*']],
                        ['route' => 'suppliers.index', 'label' => 'Pemasok', 'icon' => 'fa-truck-field', 'patterns' => ['suppliers.*']],
                        ['route' => 'stocktakes.index', 'label' => 'Hitung stok', 'icon' => 'fa-clipboard-check', 'patterns' => ['stocktakes.*']],
                        ['route' => 'materials.index', 'label' => 'Bahan baku', 'icon' => 'fa-bowl-food', 'patterns' => ['materials.*'], 'visible' => $tenant?->hasModule('food')],
                    ],
                    'visible' => true,
                ],
            ] : array_map(fn ($item) => $item + ['visible' => true], $catalogItems),
        ],
        [
            'label' => 'Uang',
            'items' => [
                ['route' => 'shifts.index', 'label' => 'Shift kasir', 'icon' => 'fa-clock-rotate-left', 'patterns' => ['shifts.*'], 'visible' => true],
                ['route' => 'cash.index', 'label' => 'Kas & pengeluaran', 'icon' => 'fa-wallet', 'patterns' => ['cash.*'], 'visible' => $isAdmin],
                ['route' => 'finance.index', 'label' => 'Saldo & tarik dana', 'icon' => 'fa-building-columns', 'patterns' => ['finance.*'], 'visible' => $canQris],
            ],
        ],
        [
            // Downloads are not a menu of their own: "Ekspor Excel" and "File unduhan" live on the report page.
            'label' => 'Laporan',
            'items' => [
                ['route' => 'reports.index', 'label' => 'Laporan penjualan', 'icon' => 'fa-chart-line', 'patterns' => ['reports.index', 'reports.export-excel', 'reports.exports-*', 'reports.download-file'], 'visible' => true],
                ['route' => 'services.commissions', 'label' => 'Komisi petugas', 'icon' => 'fa-hand-holding-dollar', 'patterns' => ['services.commissions*'], 'visible' => $tenant?->hasModule('services')],
                ['route' => 'outlets.index', 'label' => 'Semua outlet', 'icon' => 'fa-store', 'patterns' => ['outlets.*'], 'visible' => $isAdmin && $businessCount > 1],
                ['route' => 'reports.ai', 'label' => 'Tanya AI', 'icon' => 'fa-wand-magic-sparkles', 'patterns' => ['reports.ai*'], 'visible' => \Illuminate\Support\Facades\Gate::allows('feature-ai-analytics')],
            ],
        ],
        [
            // One destination needs no group heading; a divider separates it from the groups above.
            'label' => null,
            'name' => 'Pengaturan',
            'items' => [
                ['route' => 'workspace.settings', 'label' => 'Pengaturan usaha', 'icon' => 'fa-gears', 'patterns' => ['workspace.settings', 'business.*', 'employees.*', 'settings.*', 'tenants.*', 'billing.*', 'activity-logs.*'], 'visible' => $isAdmin],
            ],
        ],
    ];
@endphp

<aside x-cloak
    :class="{
        'translate-x-0': sidebarOpen,
        '-translate-x-full': !sidebarOpen,
        'lg:w-[260px]': !sidebarCollapsed,
        'lg:w-[72px]': sidebarCollapsed
    }"
    class="[&[x-cloak]]:!hidden fixed w-[260px] inset-y-0 left-0 z-50 flex flex-col h-screen transition-all duration-200 border-r bg-brand-forest border-brand-forest text-white lg:translate-x-0 lg:static lg:inset-0 shrink-0">

    <div class="flex items-center justify-between h-16 px-4 border-b border-white/10 shrink-0">
        <div class="flex items-center min-w-0 gap-3">
            <a href="{{ route('dashboard') }}" data-turbo-frame="app-content" class="flex items-center gap-3 min-w-0" aria-label="Ringkasan usaha">
                @if ($tenant?->img_logo)
                    <span class="flex items-center justify-center w-10 h-10 overflow-hidden border rounded-md border-white/10 bg-white shrink-0">
                        <img src="{{ asset('storage/' . $tenant->img_logo) }}" alt="" class="object-cover w-full h-full">
                    </span>
                @else
                    <span class="flex items-center justify-center w-10 h-10 text-base font-bold text-brand-forest rounded-md bg-brand-lime font-heading shrink-0" aria-hidden="true">GP</span>
                @endif
            </a>
            <div class="flex flex-col min-w-0" :class="{ 'lg:hidden': sidebarCollapsed }">
                <span class="text-sm font-bold leading-tight truncate font-heading text-white">{{ $tenant?->name ?? 'GrowPOS' }}</span>
                <span class="mt-0.5 text-[11px] font-medium text-brand-lime">{{ $tenant ? \App\Support\BusinessProfile::TYPES[$tenant->businessType()] : 'Workspace usaha' }}</span>
            </div>
        </div>

        <button type="button" @click="sidebarOpen = false" class="p-2 rounded-md text-white/70 hover:bg-white/10 lg:hidden"
            aria-label="Tutup navigasi">
            <x-icon class="text-lg fa-solid fa-xmark" />
        </button>
    </div>

    @if ($isAdmin && $businessCount > 1)
        <a href="{{ route('tenants.index') }}" data-turbo-frame="app-content" :class="{ 'lg:hidden': sidebarCollapsed }"
            class="flex items-center justify-between gap-2 px-3 py-2 mx-3 mt-3 text-xs font-semibold rounded-md bg-white/5 text-white/80 hover:bg-white/10 hover:text-white"
            aria-label="Pilih bisnis aktif: {{ $tenant?->name }}">
            <span class="truncate">{{ $tenant?->name ?? 'Pilih bisnis' }}</span>
            <span class="shrink-0">Ganti</span>
        </a>
    @endif

    <div class="px-3 pt-3 shrink-0">
        <a href="{{ route('pos.index') }}" data-turbo-frame="_top"
            @if (request()->route()?->getName() === 'pos.index') aria-current="page" @endif
            :title="sidebarCollapsed ? 'Kasir' : ''"
            class="flex items-center justify-center gap-3 h-11 px-3 text-sm font-semibold text-brand-forest rounded-md bg-brand-lime hover:bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-lime">
            <x-icon class="w-5 text-center fa-solid fa-cash-register" />
            <span :class="{ 'lg:hidden': sidebarCollapsed }">Kasir</span>
        </a>
    </div>

    <nav id="business-sidebar" aria-label="Navigasi usaha" x-ref="sidebarNav"
        x-init="$nextTick(() => { $refs.sidebarNav.scrollTop = Number(sessionStorage.getItem('growpos:sidebar-scroll') || 0) })"
        @scroll.debounce.100ms="sessionStorage.setItem('growpos:sidebar-scroll', $refs.sidebarNav.scrollTop)"
        class="flex flex-col flex-1 min-h-0 px-3 py-3 space-y-4 overflow-y-auto [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar]:h-1.5 [&::-webkit-scrollbar-track]:bg-transparent [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-white/20">
        <a href="{{ route('dashboard') }}" data-turbo-frame="app-content" data-nav-patterns="dashboard"
            data-nav-active-class="bg-white/10 text-white" data-nav-idle-class="text-white/70 hover:bg-white/5 hover:text-white"
            @if (request()->route()?->getName() === 'dashboard') aria-current="page" @endif
            :title="sidebarCollapsed ? 'Ringkasan' : ''"
            class="flex shrink-0 items-center gap-3 h-11 px-3 text-sm font-semibold rounded-md transition-colors {{ request()->routeIs('dashboard') ? 'bg-white/10 text-white' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
            <x-icon class="w-5 text-center fa-solid fa-chart-pie" />
            <span :class="{ 'lg:hidden': sidebarCollapsed }">Ringkasan</span>
        </a>

        @foreach ($groups as $groupIndex => $group)
            @php
                $visibleItems = collect($group['items'])->filter(fn ($item) => $item['visible'] ?? true);
            @endphp
            @if ($visibleItems->isNotEmpty())
                {{-- When the rail is collapsed the headings hide, so a divider keeps groups apart. --}}
                <section aria-label="{{ $group['label'] ?? $group['name'] }}"
                    @class(['border-t border-white/10 pt-3' => $group['label'] === null])
                    @if ($group['label'] !== null) :class="{ 'lg:border-t lg:border-white/10 lg:pt-3': sidebarCollapsed }" @endif>
                    @if ($group['label'] !== null)
                        <h2 :class="{ 'lg:hidden': sidebarCollapsed }" class="px-3 mb-1 text-[11px] font-semibold uppercase tracking-[0.08em] text-white/60">{{ $group['label'] }}</h2>
                    @endif
                    <div class="space-y-0.5">
                        @foreach ($visibleItems as $itemIndex => $item)
                            @php
                                $active = request()->routeIs(...$item['patterns']);
                                $panelId = 'sidebar-group-' . $groupIndex . '-' . $itemIndex;
                            @endphp
                            @if (isset($item['children']))
                                <div x-data="{ open: @js($active) }" data-sidebar-group-patterns="{{ implode(',', $item['patterns']) }}" class="space-y-0.5">
                                    <button type="button" aria-controls="{{ $panelId }}"
                                        :aria-expanded="open.toString()" @click="open = !open"
                                        :title="sidebarCollapsed ? 'Buka ' + @js($item['label']) : ''"
                                        data-nav-patterns="{{ implode(',', $item['patterns']) }}" data-nav-active-class="bg-white/10 text-white" data-nav-idle-class="text-white/70 hover:bg-white/5 hover:text-white"
                                        class="flex items-center w-full gap-3 h-11 px-3 text-sm font-medium text-left rounded-md transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-lime {{ $active ? 'bg-white/10 text-white' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                                        <x-icon class="w-5 text-center fa-solid {{ $item['icon'] }}" />
                                        <span class="flex-1 truncate" :class="{ 'lg:hidden': sidebarCollapsed }">{{ $item['label'] }}</span>
                                        <x-icon class="text-[10px] transition-transform duration-150 fa-solid fa-chevron-down" ::class="(open ? 'rotate-180' : '') + (sidebarCollapsed ? ' lg:hidden' : '')" />
                                    </button>
                                    <div id="{{ $panelId }}" x-show="open" x-cloak
                                        x-transition:enter="transition ease-out duration-150"
                                        x-transition:enter-start="opacity-0 -translate-y-1"
                                        x-transition:enter-end="opacity-100 translate-y-0"
                                        x-transition:leave="transition ease-in duration-100"
                                        x-transition:leave-start="opacity-100 translate-y-0"
                                        x-transition:leave-end="opacity-0 -translate-y-1"
                                        class="[&[x-cloak]]:!hidden ml-2 space-y-0.5 border-l border-white/10 pl-2">
                                        @foreach ($item['children'] as $child)
                                            @if ($child['visible'] ?? true)
                                                @php($childActive = request()->routeIs(...$child['patterns']))
                                                <a href="{{ route($child['route']) }}" data-turbo-frame="app-content" data-nav-patterns="{{ implode(',', $child['patterns']) }}"
                                                    data-nav-active-class="bg-white/10 text-white" data-nav-idle-class="text-white/70 hover:bg-white/5 hover:text-white"
                                                    @if ($childActive) aria-current="page" @endif
                                                    :title="sidebarCollapsed ? @js($child['label']) : ''"
                                                    class="flex items-center gap-2.5 min-h-11 px-2.5 py-2 text-sm font-medium rounded-md transition-colors {{ $childActive ? 'bg-white/10 text-white' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                                                    <x-icon class="w-4 text-center fa-solid {{ $child['icon'] }}" />
                                                    <span class="truncate" :class="{ 'lg:hidden': sidebarCollapsed }">{{ $child['label'] }}</span>
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <a href="{{ route($item['route']) }}" data-turbo-frame="app-content" data-nav-patterns="{{ implode(',', $item['patterns']) }}"
                                    data-nav-active-class="bg-white/10 text-white" data-nav-idle-class="text-white/70 hover:bg-white/5 hover:text-white"
                                    @if ($active) aria-current="page" @endif
                                    :title="sidebarCollapsed ? @js($item['label']) : ''"
                                    class="flex items-center gap-3 h-11 px-3 text-sm font-medium rounded-md transition-colors {{ $active ? 'bg-white/10 text-white' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                                    <span class="relative inline-flex">
                                        <x-icon class="w-5 text-center fa-solid {{ $item['icon'] }}" />
                                        @if (($item['badge'] ?? 0) > 0)
                                            <span class="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-brand-lime ring-2 ring-brand-forest hidden" :class="{ 'lg:block': sidebarCollapsed }" aria-hidden="true"></span>
                                        @endif
                                    </span>
                                    <span class="flex-1 truncate" :class="{ 'lg:hidden': sidebarCollapsed }">{{ $item['label'] }}</span>
                                    @if (($item['badge'] ?? 0) > 0)
                                        <span class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full bg-brand-lime text-brand-forest text-[11px] font-bold tabular-nums" :class="{ 'lg:hidden': sidebarCollapsed }" data-testid="sidebar-badge">
                                            {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}<span class="sr-only">, {{ $item['badge_label'] ?? '' }}</span>
                                        </span>
                                    @endif
                                </a>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach

        @if ($platformAdmin)
            <section aria-label="Konsol platform">
                <h2 :class="{ 'lg:hidden': sidebarCollapsed }" class="px-3 mb-1 text-[11px] font-semibold uppercase tracking-[0.08em] text-white/60">Konsol platform</h2>
                <a href="{{ route('admin.withdrawals.index') }}" data-turbo-frame="app-content" data-nav-patterns="admin.withdrawals.*"
                    data-nav-active-class="bg-white/10 text-white" data-nav-idle-class="text-white/70 hover:bg-white/5 hover:text-white"
                    @if (request()->routeIs('admin.withdrawals.*')) aria-current="page" @endif
                    :title="sidebarCollapsed ? 'Pencairan' : ''"
                    class="flex items-center gap-3 h-11 px-3 text-sm font-medium rounded-md transition-colors {{ request()->routeIs('admin.withdrawals.*') ? 'bg-white/10 text-white' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                    <x-icon class="w-5 text-center fa-solid fa-building-columns" />
                    <span :class="{ 'lg:hidden': sidebarCollapsed }">Pencairan</span>
                </a>
            </section>
        @endif
    </nav>
</aside>
