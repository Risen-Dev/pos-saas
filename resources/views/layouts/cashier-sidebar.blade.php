<aside id="cashier-navigation" x-cloak
    :class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen }"
    class="fixed inset-y-0 left-0 z-50 flex flex-col w-[248px] h-screen transition-transform duration-200 border-r bg-brand-forest border-brand-forest text-white -translate-x-full lg:translate-x-0 lg:static shrink-0">
    <div class="flex items-center gap-3 h-16 px-4 border-b border-white/10 shrink-0">
        <span class="flex items-center justify-center w-10 h-10 text-base font-bold text-brand-forest rounded-md bg-brand-lime font-heading shrink-0" aria-hidden="true">GP</span>
        <div class="min-w-0">
            <p class="text-sm font-bold leading-tight truncate font-heading text-white">{{ auth()->user()->tenant?->name ?? 'GrowPOS' }}</p>
            <p class="mt-0.5 text-[11px] font-medium text-brand-lime">Workspace kasir</p>
        </div>
        <button type="button" @click="sidebarOpen = false" class="p-2 ml-auto rounded-md text-white/70 hover:bg-white/10 lg:hidden"
            aria-label="Tutup navigasi kasir">
            <x-icon class="fa-solid fa-xmark" />
        </button>
    </div>

    <nav aria-label="Navigasi kasir" class="flex-1 px-3 py-4 overflow-y-auto">
        <ul class="space-y-1">
            @foreach (\App\Support\CashierNavigation::items(auth()->user()->tenant) as $item)
                {{-- On these pages the cashier is never on a POS panel or workspace route, so only real route patterns can be current. --}}
                @php($active = $item['patterns'] !== [] && request()->routeIs(...$item['patterns']))
                <li>
                    <a href="{{ route($item['route'], $item['query']) }}"
                        @if ($item['route'] !== 'pos.index') data-turbo-frame="app-content" data-nav-patterns="{{ implode(',', $item['patterns']) }}" data-nav-active-class="bg-white/10 text-white" data-nav-idle-class="text-white/70 hover:bg-white/5 hover:text-white" @endif
                        @if ($active) aria-current="page" @endif
                        class="flex items-center gap-3 h-11 px-3 text-sm font-semibold rounded-md {{ $active ? 'bg-white/10 text-white' : 'text-white/70 hover:bg-white/5 hover:text-white' }}">
                        <x-icon class="w-5 text-center fa-solid {{ $item['icon'] }}" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

</aside>
