@props(['current' => 'pos', 'live' => false, 'hasShift' => null])

@php
    $user = auth()->user();
    $tenant = $user?->tenant;
    $groups = [
        [
            'label' => 'Kasir dan dapur',
            'items' => [
                ['key' => 'pos', 'label' => 'Kasir', 'route' => 'pos.index', 'query' => [], 'icon' => 'fa-cash-register', 'enabled' => true],
                ['key' => 'kitchen', 'label' => 'Dapur', 'route' => 'kitchen.index', 'icon' => 'fa-kitchen-set', 'enabled' => $tenant?->hasBusinessModule('food')],
            ],
        ],
        [
            'label' => 'Riwayat, shift, dan jasa',
            'items' => [
                ['key' => 'history', 'label' => 'Riwayat', 'route' => 'pos.index', 'query' => ['panel' => 'history'], 'icon' => 'fa-clock-rotate-left', 'enabled' => true],
                ['key' => 'shift', 'label' => 'Shift', 'route' => 'pos.index', 'query' => ['panel' => 'shift'], 'icon' => 'fa-clock', 'enabled' => true],
                ['key' => 'services', 'label' => 'Jasa', 'route' => 'services.index', 'icon' => 'fa-screwdriver-wrench', 'enabled' => $tenant?->hasBusinessModule('services')],
            ],
        ],
    ];
    $workspaceLabels = ['pos' => 'Kasir', 'history' => 'Riwayat', 'shift' => 'Shift', 'kitchen' => 'Dapur', 'services' => 'Jasa'];
    $currentLabel = $workspaceLabels[$current] ?? 'Kasir';
    $hasOpenShift = $hasShift ?? \App\Models\Shift::query()
        ->where('tenant_id', $user?->tenant_id)
        ->where('user_id', $user?->id)
        ->where('status', 'open')
        ->exists();
@endphp

<div class="flex min-w-0 flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
    <nav aria-label="Navigasi kasir" data-cashier-navigation tabindex="0"
        x-init="$nextTick(() => $el.querySelector('[aria-current=page]')?.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }))"
        class="w-full min-w-0 overflow-x-auto lg:w-auto">
        <div class="inline-flex min-w-max items-center gap-2">
            @foreach ($groups as $group)
                <div role="group" aria-label="{{ $group['label'] }}" class="inline-flex min-h-11 items-center gap-1 rounded-lg border border-border-200 bg-surface-0 p-1">
                    @foreach ($group['items'] as $workspace)
                        @php($active = $current === $workspace['key'])
                        @if ($workspace['enabled'])
                            <a href="{{ route($workspace['route'], $workspace['query'] ?? []) }}"
                                @if ($active) aria-current="page" @endif
                                data-turbo-frame="app-content"
                                data-workspace-route="{{ $workspace['key'] }}"
                                data-nav-active-class="bg-primary-50 text-primary-700"
                                data-nav-idle-class="text-ink-700 hover:bg-surface-100"
                                @if ($workspace['key'] === 'shift') title="{{ $hasOpenShift ? 'Shift aktif' : 'Buka shift kasir' }}" @endif
                                class="inline-flex min-h-9 shrink-0 items-center justify-center gap-2 rounded-md px-3 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-600 {{ $active ? 'bg-primary-50 text-primary-700' : 'text-ink-700 hover:bg-surface-100' }}">
                                <x-icon class="fa-solid {{ $workspace['icon'] }}" />
                                <span>{{ $workspace['label'] }}</span>
                                @if ($workspace['key'] === 'shift')
                                    <span aria-hidden="true" class="h-2 w-2 rounded-full {{ $hasOpenShift ? 'bg-semantic-success' : 'bg-ink-300' }}"></span>
                                @endif
                            </a>
                        @else
                            <span @if ($active) aria-current="page" @endif data-workspace-route="{{ $workspace['key'] }}" data-nav-active-class="bg-primary-50 text-primary-700" data-nav-idle-class="text-ink-400" aria-disabled="true" title="Modul belum tersedia untuk usaha ini"
                                class="inline-flex min-h-9 shrink-0 cursor-not-allowed items-center justify-center gap-2 rounded-md px-3 text-sm font-semibold {{ $active ? 'bg-primary-50 text-primary-700' : 'text-ink-400' }}">
                                <x-icon class="fa-solid {{ $workspace['icon'] }}" />
                                <span>{{ $workspace['label'] }}</span>
                            </span>
                        @endif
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
