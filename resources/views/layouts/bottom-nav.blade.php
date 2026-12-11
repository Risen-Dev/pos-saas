@php
    // Phone-only thumb bar (hidden from lg up, where the sidebar takes over).
    $user = auth()->user();
    $tenant = $user->tenant;
    if ($user->role === 'kasir') {
        $bottomItems = collect(\App\Support\CashierNavigation::items($tenant))
            ->whereIn('key', ['pos', 'history', 'shift'])
            ->map(fn ($item) => $item + ['href' => route($item['route'], $item['query']), 'top' => true, 'title' => $item['label']])
            ->values()->all();
        $showMenu = false;
    } else {
        // The fourth slot follows the main module: stock for shops and kitchens, jobs for service-only businesses.
        $serviceFirst = ! $tenant?->hasModule('goods', 'food') && $tenant?->hasModule('services');
        $bottomItems = [
            ['label' => 'Ringkasan', 'title' => 'Ringkasan', 'icon' => 'fa-chart-pie', 'href' => route('dashboard'), 'patterns' => ['dashboard'], 'top' => false],
            ['label' => 'Kasir', 'title' => 'Kasir', 'icon' => 'fa-cash-register', 'href' => route('pos.index'), 'patterns' => [], 'top' => true],
            ['label' => 'Riwayat', 'title' => 'Riwayat transaksi', 'icon' => 'fa-receipt', 'href' => route('orders.index'), 'patterns' => ['orders.*', 'payments.*'], 'top' => false],
            $serviceFirst
                ? ['label' => 'Jasa', 'title' => 'Pengerjaan jasa', 'icon' => 'fa-screwdriver-wrench', 'href' => route('services.index'), 'patterns' => ['services.index'], 'top' => false]
                : ['label' => 'Stok', 'title' => 'Stok', 'icon' => 'fa-boxes-packing', 'href' => route('inventory.index'), 'patterns' => ['inventory.*'], 'top' => false],
        ];
        $showMenu = true;
    }
@endphp

<nav aria-label="Menu cepat" data-bottom-nav
    class="fixed inset-x-0 bottom-0 z-30 border-t lg:hidden bg-surface-0 border-border-200 pb-[env(safe-area-inset-bottom)]">
    <ul class="grid {{ $showMenu ? 'grid-cols-5' : 'grid-cols-3' }}">
        @foreach ($bottomItems as $item)
            @php($active = $item['patterns'] !== [] && request()->routeIs(...$item['patterns']))
            <li>
                <a href="{{ $item['href'] }}" title="{{ $item['title'] }}"
                    @if ($item['top']) data-turbo-frame="_top" @else data-turbo-frame="app-content" data-nav-patterns="{{ implode(',', $item['patterns']) }}" data-nav-active-class="text-primary-700" data-nav-idle-class="text-ink-700" @endif
                    @if ($active) aria-current="page" @endif
                    class="flex flex-col items-center justify-center gap-1 h-16 px-1 text-[11px] font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-600 {{ $active ? 'text-primary-700' : 'text-ink-700' }}">
                    <x-icon class="text-lg fa-solid {{ $item['icon'] }}" />
                    <span class="truncate max-w-full">{{ $item['label'] }}</span>
                </a>
            </li>
        @endforeach
        @if ($showMenu)
            <li>
                <button type="button" @click="sidebarOpen = true" aria-controls="business-sidebar" :aria-expanded="sidebarOpen.toString()"
                    class="flex flex-col items-center justify-center w-full gap-1 h-16 px-1 text-[11px] font-semibold text-ink-700 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-600">
                    <x-icon class="text-lg fa-solid fa-bars" />
                    <span>Menu</span>
                </button>
            </li>
        @endif
    </ul>
</nav>
