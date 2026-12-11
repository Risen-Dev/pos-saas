@props(['current' => 'pos', 'hasShift' => null])

@php($queueStorageKey = 'growpos:'.auth()->user()->tenant_id.':'.auth()->id().':v1')

<header id="cashier-workspace-header" data-cashier-shell
    class="relative z-20 flex min-h-[68px] flex-wrap items-center justify-between gap-4 border-b border-pos-border bg-white/85 px-4 py-3 backdrop-blur md:px-6">
    <div class="flex min-w-0 items-center gap-3">
        <a href="{{ route('pos.index') }}" data-turbo-frame="app-content"
            class="grid h-11 w-11 shrink-0 place-items-center rounded-md bg-brand-forest text-brand-lime transition-colors hover:bg-brand-forest-hover focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 focus-visible:ring-offset-2"
            aria-label="Buka kasir" title="Buka kasir">
            <x-icon class="fa-solid fa-store" />
        </a>
        <div class="min-w-0">
            <p class="truncate text-sm font-bold text-ink-900">{{ auth()->user()->tenant?->name ?? 'GrowPOS' }}</p>
            <p class="truncate text-xs text-ink-700">{{ auth()->user()->name }} · Workspace kasir</p>
        </div>
    </div>

    <div class="flex w-full min-w-0 flex-wrap items-center justify-between gap-3 md:w-auto md:flex-1 md:justify-end">
        <x-cashier-navigation :current="$current" :has-shift="$hasShift" />
        <div x-data="{
            storageKey: @js($queueStorageKey),
            queueCount: 0,
            refreshQueue() {
                try {
                    this.queueCount = JSON.parse(localStorage.getItem(this.storageKey) || '{}').queue?.length || 0;
                } catch {
                    this.queueCount = 0;
                }
            },
            init() {
                this.refreshQueue();
                this.onQueueChange = (event) => { this.queueCount = Number(event.detail?.count || 0); };
                this.onStorageChange = (event) => { if (!event.key || event.key === this.storageKey) this.refreshQueue(); };
                window.addEventListener('growpos:queue-change', this.onQueueChange);
                window.addEventListener('storage', this.onStorageChange);
            },
            destroy() {
                window.removeEventListener('growpos:queue-change', this.onQueueChange);
                window.removeEventListener('storage', this.onStorageChange);
            },
            openQueue(url) {
                const pos = document.querySelector('#pos-workspace');
                const state = pos && window.Alpine?.$data(pos);
                if (state) {
                    state.modal = 'queue';
                    return;
                }
                window.Turbo?.visit(url, { frame: 'app-content', action: 'advance' });
            }
        }" class="flex shrink-0 items-center gap-2">
            <a href="{{ route('pos.index', ['panel' => 'queue']) }}" data-turbo-frame="app-content"
                @click.prevent="openQueue($el.href)"
                :aria-label="'Antrean transaksi: ' + queueCount"
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg border border-border-200 bg-surface-0 px-3 text-sm font-semibold text-ink-700 transition-colors hover:bg-surface-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600">
                <x-icon class="fa-solid fa-cloud-arrow-up" />
                <span>Antrean</span>
                <span class="tabular-nums inline-flex min-w-6 items-center justify-center rounded-full bg-pos-canvas px-1.5 py-1 text-xs font-semibold text-pos-ink" x-text="queueCount">0</span>
            </a>
            <a href="{{ route('help') }}" data-turbo-frame="app-content" data-nav-patterns="help"
                data-nav-active-class="bg-primary-50 text-primary-700" data-nav-idle-class="text-ink-700 hover:bg-surface-100"
                @if (request()->routeIs('help')) aria-current="page" @endif
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg border border-border-200 bg-surface-0 px-3 text-sm font-semibold text-ink-700 transition-colors hover:bg-surface-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 {{ request()->routeIs('help') ? 'bg-primary-50 text-primary-700' : '' }}">
                <x-icon class="fa-regular fa-circle-question" />
                <span>Bantuan</span>
            </a>
        </div>
        @include('layouts.user-menu')
    </div>
</header>
