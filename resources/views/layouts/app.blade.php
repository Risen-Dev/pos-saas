<!DOCTYPE html>
<html
    class="motion-safe:scroll-smooth [&_*]:[-webkit-tap-highlight-color:transparent] motion-reduce:[&_*]:!scroll-auto motion-reduce:[&_*]:!transition-none motion-reduce:[&_*]:!animate-none motion-reduce:[&_*::before]:!animate-none motion-reduce:[&_*::after]:!animate-none"
    lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">

    <title>GrowPOS - @yield('title', 'SaaS POS UMKM')</title>
    <!-- Google Fonts: Geist -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script>
        window.growposPageCleanups ??= [];
        window.registerGrowposPageCleanup ??= (cleanup) => {
            if (typeof cleanup === 'function') window.growposPageCleanups.push(cleanup);
        };
    </script>
    <link
        href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
    // Cashiers work in their own header shell on the operational pages; the list of
    // destinations is shared with the cashier sidebar and the phone bottom bar.
    $cashierWorkspace = auth()->user()->role === 'kasir'
        && request()->routeIs(...\App\Support\CashierNavigation::workspaceRoutes());
    $currentCashierWorkspace = \App\Support\CashierNavigation::current();
@endphp

<body class="antialiased font-body text-ink-900 {{ $cashierWorkspace ? 'bg-pos-canvas' : 'bg-surface-100' }} selection:bg-primary-100 selection:text-primary-700">
    <x-splash />

    <!-- Offline Mode Banner -->
    <div x-data="{ isOffline: !navigator.onLine }" x-init="window.addEventListener('online', () => isOffline = false);
    window.addEventListener('offline', () => isOffline = true);" x-show="isOffline" x-cloak
        class="[&[x-cloak]]:!hidden fixed top-0 inset-x-0 z-[110] bg-accent-500 text-white text-xs font-semibold py-2 px-4 text-center flex items-center justify-center gap-2 shadow-sm">
        <x-icon class="fa-solid fa-wifi-slash" />
        <span>Koneksi terputus. Layar kasir yang pernah dibuka di perangkat ini tetap bisa dipakai untuk transaksi tunai; antrean dikirim otomatis saat online.</span>
    </div>

    <div id="app-shell" class="flex h-screen overflow-hidden" x-data="{ sidebarOpen: false, sidebarCollapsed: localStorage.getItem('growpos:sidebar-collapsed') === '1' }" x-init="$watch('sidebarCollapsed', value => localStorage.setItem('growpos:sidebar-collapsed', value ? '1' : '0'))" @keydown.escape.window="sidebarOpen = false">

        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-black/30 lg:hidden" aria-hidden="true"></div>
        @unless ($cashierWorkspace)
            @if (auth()->user()->role === 'kasir')
                @include('layouts.cashier-sidebar')
            @else
                @include('layouts.sidebar')
            @endif
        @endif

        <div class="flex flex-col flex-1 min-w-0 overflow-hidden">

            @if (auth()->user()->role !== 'kasir')
                @include('layouts.navbar')
            @elseif ($cashierWorkspace)
                <x-cashier-workspace-header :current="$currentCashierWorkspace" />
            @else
                <header class="flex items-center h-16 gap-3 px-4 border-b bg-surface-0 border-border-200 shrink-0">
                    <button type="button" aria-label="Buka navigasi kasir" aria-controls="cashier-navigation"
                        :aria-expanded="sidebarOpen.toString()" @click="sidebarOpen = true"
                        class="inline-flex items-center justify-center w-10 h-10 rounded-md text-ink-700 hover:bg-surface-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600 lg:hidden">
                        <x-icon class="fa-solid fa-bars" />
                    </button>
                    <div class="min-w-0">
                        <p data-shell-page-title class="text-sm font-bold truncate text-ink-900">@yield('title', 'Operasional')</p>
                        <p class="text-xs text-ink-700">{{ auth()->user()->tenant?->name ?? 'GrowPOS' }} · Mode Kasir</p>
                    </div>
                    <div class="ml-auto">
                        @include('layouts.user-menu')
                    </div>
                </header>
            @endif

            <!-- Main Content Area -->
            <main id="main-content"
                class="flex-1 overflow-y-auto max-lg:pb-[calc(4rem+env(safe-area-inset-bottom))] scroll-smooth focus:outline-none {{ $cashierWorkspace ? 'bg-pos-canvas [&::-webkit-scrollbar-track]:bg-pos-canvas' : 'bg-surface-100 [&::-webkit-scrollbar-track]:bg-surface-100' }} [&::-webkit-scrollbar]:w-1.5 [&::-webkit-scrollbar]:h-1.5 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-ink-400">
                <a href="#page-content" class="skip-link">Lewati ke konten utama</a>
                <turbo-frame id="app-content" @unless ($cashierWorkspace) data-turbo-action="advance" @endunless class="block min-h-full {{ $cashierWorkspace ? 'bg-pos-canvas' : '' }}">
                    <div id="page-content" tabindex="-1" data-page-context data-route-name="{{ request()->route()?->getName() }}"
                        @if ($cashierWorkspace) data-workspace-route="{{ $currentCashierWorkspace }}" @endif
                        data-page-title="GrowPOS - @yield('title', 'SaaS POS UMKM')" class="min-h-full {{ $cashierWorkspace ? 'bg-pos-canvas' : '' }}">

                    @if ($errors->any())
                        <div id="form-error-summary" role="alert" tabindex="-1" class="p-4 m-4 border border-red-200 rounded-lg bg-red-50">
                            <p class="font-semibold">Periksa kembali isian berikut. Pilih pesan untuk menuju kolomnya.</p>
                            <ul class="mt-2 space-y-1 list-disc list-inside">
                                @foreach ($errors->getMessages() as $field => $messages)
                                    <li id="error-{{ str_replace('.', '-', $field) }}"
                                        data-field-error="{{ $field }}">{{ implode(' ', $messages) }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <x-toast-stack />

                    {{ $slot ?? ($slot ?? '') }}
                    @yield('content')
                    </div>
                </turbo-frame>
            </main>
            @include('layouts.bottom-nav')
        </div>
    </div>
</body>

</html>
