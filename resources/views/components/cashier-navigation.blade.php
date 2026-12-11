@props(['current' => 'pos', 'live' => false, 'hasShift' => null])

@php
    $user = auth()->user();
    $tenant = $user?->tenant;
    $items = collect(\App\Support\CashierNavigation::items($tenant));
    $groups = array_values(array_filter([
        ['label' => 'Penjualan dan shift', 'items' => $items->whereIn('key', ['pos', 'history', 'shift'])->values()->all()],
        ['label' => 'Pesanan berjalan', 'items' => $items->whereNotIn('key', ['pos', 'history', 'shift'])->values()->all()],
    ], fn ($group) => $group['items'] !== []));
    $currentLabel = $items->firstWhere('key', $current)['label'] ?? 'Jual';
    $hasOpenShift = $hasShift ?? \App\Models\Shift::query()
        ->where('tenant_id', $user?->tenant_id)
        ->where('user_id', $user?->id)
        ->where('status', 'open')
        ->exists();
@endphp

<div class="flex w-full min-w-0 flex-col gap-2 md:w-auto lg:flex-row lg:items-center lg:justify-between">
    <nav aria-label="Navigasi kasir" data-cashier-navigation tabindex="0"
        x-init="$nextTick(() => $el.querySelector('[aria-current=page]')?.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }))"
        class="w-full min-w-0 overflow-x-auto lg:w-auto">
        <div class="inline-flex min-w-max items-center gap-2">
            @foreach ($groups as $group)
                <div role="group" aria-label="{{ $group['label'] }}" class="inline-flex min-h-11 items-center gap-1 rounded-lg bg-pos-canvas p-1">
                    @foreach ($group['items'] as $workspace)
                        @php($active = $current === $workspace['key'])
                        <a href="{{ route($workspace['route'], $workspace['query'] ?? []) }}"
                                @if ($active) aria-current="page" @endif
                                data-turbo-frame="app-content"
                                data-workspace-route="{{ $workspace['key'] }}"
                                data-nav-active-class="bg-brand-forest text-white"
                                data-nav-idle-class="text-ink-700 hover:bg-white"
                                @if ($workspace['key'] === 'shift') title="{{ $hasOpenShift ? 'Shift aktif' : 'Buka shift kasir' }}" @endif
                                class="inline-flex min-h-9 shrink-0 items-center justify-center gap-2 rounded-md px-3 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 {{ $active ? 'bg-brand-forest text-white' : 'text-ink-700 hover:bg-white' }}">
                                <x-icon class="fa-solid {{ $workspace['icon'] }}" />
                                <span>{{ $workspace['label'] }}</span>
                                @if ($workspace['key'] === 'shift')
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $hasOpenShift ? 'bg-semantic-success' : 'bg-ink-300' }}"></span>
                                @endif
                            </a>
                    @endforeach
                </div>
            @endforeach
        </div>
    </nav>

    @unless ($live)
        <div x-data="{ online: navigator.onLine, shiftOpen: @js($hasOpenShift) }"
            @online.window="online = true" @offline.window="online = false"
            @growpos:shift-change.window="shiftOpen = $event.detail.open"
            class="flex min-h-9 shrink-0 flex-wrap items-center gap-x-3 gap-y-1 text-xs font-medium text-ink-700">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2 w-2 rounded-full" :class="online ? 'bg-semantic-success' : 'bg-semantic-warning'" aria-hidden="true"></span>
                <span x-text="online ? 'Terhubung' : 'Koneksi terputus'">Terhubung</span>
            </span>
            <span class="inline-flex items-center gap-1.5" role="status" aria-live="polite">
                <x-icon class="fa-solid fa-clock" />
                <span x-text="shiftOpen ? 'Shift aktif' : 'Shift belum dibuka'">{{ $hasOpenShift ? 'Shift aktif' : 'Shift belum dibuka' }}</span>
            </span>
        </div>
    @endunless

    <span class="sr-only">Workspace saat ini: {{ $currentLabel }}</span>
</div>
