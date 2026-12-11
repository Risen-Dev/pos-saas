<x-app-layout>
    @section('title', 'Ringkasan Usaha')

    <div class="min-h-screen px-4 py-8 mx-auto space-y-6 max-w-7xl sm:px-6 lg:px-8 bg-surface-100">

        <!-- Header & Quick CTA -->
        @php
            $hour = now()->hour;
            $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
            $today = now()->toDateString();
            $presets = [
                ['label' => 'Hari ini', 'start' => $today, 'end' => $today],
                ['label' => '7 hari', 'start' => now()->subDays(6)->toDateString(), 'end' => $today],
                ['label' => '30 hari', 'start' => now()->subDays(29)->toDateString(), 'end' => $today],
            ];
            $activePreset = collect($presets)->search(fn ($preset) => $preset['start'] === $start->toDateString() && $preset['end'] === $end->toDateString());
        @endphp
        <x-page-header split stacked>
            <div>
                <p class="text-[13px] text-pos-muted">{{ $greeting }} · {{ $start->translatedFormat('d M Y') }}{{ $start->isSameDay($end) ? '' : ' — ' . $end->translatedFormat('d M Y') }}</p>
                <h1 class="mt-1 text-[32px] font-semibold leading-tight tracking-[-0.035em] text-ink-900 md:text-[40px]">Ringkasan usaha <span class="block text-primary-600 md:inline">{{ auth()->user()->tenant->name }}.</span></h1>
                <p class="mt-2 text-sm text-ink-700">Transaksi lunas untuk rentang tanggal terpilih, diperbarui saat halaman dibuka.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2" x-data="{ custom: {{ $activePreset === false ? 'true' : 'false' }} }">
                <nav aria-label="Rentang waktu" class="flex gap-1 p-1 rounded-md bg-border-200/70">
                    @foreach ($presets as $index => $preset)
                        <a href="{{ route('dashboard', ['start_date' => $preset['start'], 'end_date' => $preset['end']]) }}" data-turbo-frame="app-content"
                            @if ($activePreset === $index) aria-current="true" @endif
                            class="inline-flex items-center min-h-10 px-3.5 rounded-[9px] text-[13px] font-semibold transition-colors {{ $activePreset === $index ? 'bg-white text-ink-900 shadow-sm' : 'text-pos-muted hover:text-ink-900' }}">{{ $preset['label'] }}</a>
                    @endforeach
                    <button type="button" @click="custom = !custom" :aria-expanded="custom.toString()" aria-controls="dashboard-custom-range"
                        class="inline-flex items-center min-h-10 px-3.5 rounded-[9px] text-[13px] font-semibold transition-colors {{ $activePreset === false ? 'bg-white text-ink-900 shadow-sm' : 'text-pos-muted hover:text-ink-900' }}">Pilih tanggal</button>
                </nav>
                <form id="dashboard-custom-range" method="get" x-show="custom" x-cloak class="[&[x-cloak]]:!hidden flex flex-wrap items-end gap-2">
                    <label class="text-xs font-semibold text-ink-700">Mulai
                        <input id="field-start_date" type="date" name="start_date" value="{{ $start->toDateString() }}" required
                            class="block mt-1 min-h-10 py-2 pl-3 pr-2 text-sm border rounded-md text-ink-900 bg-white border-pos-border focus:ring-2 focus:ring-primary-600 focus:border-primary-600">
                    </label>
                    <label class="text-xs font-semibold text-ink-700">Sampai
                        <input id="field-end_date" type="date" name="end_date" value="{{ $end->toDateString() }}" required
                            class="block mt-1 min-h-10 py-2 pl-3 pr-2 text-sm border rounded-md text-ink-900 bg-white border-pos-border focus:ring-2 focus:ring-primary-600 focus:border-primary-600">
                    </label>
                    <button type="submit" class="min-h-10 px-4 text-sm font-semibold text-white rounded-md bg-brand-forest hover:bg-brand-forest-hover">Tampilkan</button>
                </form>
            </div>
        </x-page-header>

        <!-- Langkah pertama -->
        @if (!$hasMenu || !$hasSale)
            <x-first-steps :has-menu="$hasMenu" :guide="auth()->user()->role === 'admin'" />
        @endif

        <x-payment-review-alert :count="$paymentReviewCount ?? 0" />

        <!-- Key Metrics Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5" data-motion-stagger>
            <!-- Metric 1: Revenue -->
            <div data-motion-item class="flex flex-col justify-between p-6 text-white shadow-md sm:col-span-2 bg-brand-forest rounded-2xl">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[13px] font-medium text-white/70">Penjualan lunas</span>
                        <span class="p-2 rounded-lg bg-white/10 text-brand-lime">
                            <x-icon class="fa-solid fa-wallet" />
                        </span>
                    </div>
                    <p class="mt-3 text-[40px] font-semibold leading-none tracking-[-0.03em] tabular-nums text-white">Rp {{ number_format($revenue, 0, ',', '.') }}</p>
                    <p class="mt-3 text-xs leading-relaxed text-white/70">Termasuk pajak, sebelum retur. Saldo pencairan dapat berbeda.</p>
                </div>
                <div class="pt-3 mt-3 text-xs border-t border-white/10">
                    @if ($change === null)
                        <span class="text-white/60">Belum ada pembanding</span>
                    @else
                        <span class="font-bold {{ $change >= 0 ? 'text-brand-lime' : 'text-red-300' }}">
                            @if ($change >= 0)
                                <x-icon class="fa-solid fa-arrow-up text-[10px]" />
                            @else
                                <x-icon class="fa-solid fa-arrow-down text-[10px]" />
                            @endif
                            {{ abs($change) }}%
                        </span>
                        <span class="text-white/70"> vs periode lalu</span>
                    @endif
                </div>
            </div>

            <!-- Metric 2: Orders -->
            <div data-motion-item class="flex flex-col justify-between p-5 border shadow-sm bg-surface-0 rounded-xl border-border-200">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[13px] font-medium text-pos-muted">Transaksi lunas</span>
                        <span class="p-2 rounded-lg bg-primary-50 text-primary-600">
                            <x-icon class="fa-solid fa-receipt" />
                        </span>
                    </div>
                    <p class="mt-3 text-[26px] font-semibold leading-tight tracking-[-0.02em] tabular-nums text-ink-900">{{ number_format($orderCount) }}</p>
                </div>
                <div class="pt-3 mt-3 text-xs border-t border-border-200 text-ink-700">
                    Rata-rata: <span
                        class="font-semibold text-ink-900">Rp {{ number_format($orderCount ? $revenue / $orderCount : 0, 0, ',', '.') }}</span>
                    / nota
                </div>
            </div>

            <!-- Metric 3: Gross Profit -->
            <div data-motion-item class="flex flex-col justify-between p-5 border shadow-sm bg-surface-0 rounded-xl border-border-200">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[13px] font-medium text-pos-muted">Estimasi Laba Kotor</span>
                        <span class="p-2 rounded-lg bg-accent-100 text-accent-700">
                            <x-icon class="fa-solid fa-chart-line" />
                        </span>
                    </div>
                    <p class="mt-3 text-[26px] font-semibold leading-tight tracking-[-0.02em] tabular-nums text-ink-900">
                        {{ $grossProfit === null ? '—' : 'Rp ' . number_format($grossProfit, 0, ',', '.') }}
                    </p>
                </div>
                <div class="pt-3 mt-3 text-xs border-t border-border-200 text-ink-700">
                    {{ $grossProfit === null ? 'Lengkapi data modal produk.' : 'Penjualan bersih dikurangi modal produk.' }}
                </div>
            </div>

            <!-- Metric 4: Cash Variance -->
            <div data-motion-item class="flex flex-col justify-between p-5 border shadow-sm bg-surface-0 rounded-xl border-border-200">
                <div>
                    <div class="flex items-center justify-between">
                        <span class="text-[13px] font-medium text-pos-muted">Selisih Kas Shift</span>
                        <span
                            class="p-2 rounded-lg {{ $cashDifference != 0 ? 'bg-amber-100 text-semantic-warning' : 'bg-surface-100 text-ink-400' }}">
                            <x-icon class="fa-solid fa-scale-unbalanced" />
                        </span>
                    </div>
                    <p class="mt-3 text-[26px] font-semibold leading-tight tracking-[-0.02em] tabular-nums text-ink-900">{{ $cashDifference < 0 ? '-Rp ' . number_format(abs($cashDifference), 0, ',', '.') : 'Rp ' . number_format($cashDifference, 0, ',', '.') }}
                    </p>
                </div>
                <div class="pt-3 mt-3 text-xs border-t border-border-200">
                    <a href="{{ route('shifts.index') }}"
                        class="inline-flex items-center gap-1 font-semibold text-primary-600 hover:text-primary-700">
                        <span>{{ $shiftIssueCount }} shift perlu diperiksa</span>
                        <x-icon class="fa-solid fa-chevron-right text-[10px]" />
                    </a>
                </div>
            </div>
        </div>

        <!-- Section: Insights & Top Selling -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2" data-motion-stagger>
            <!-- Warnings & Alerts -->
            <div data-motion-item class="flex flex-col justify-between p-6 border shadow-sm bg-surface-0 rounded-xl border-border-200">
                <div>
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-border-200">
                        <div class="flex items-center gap-2">
                            <x-icon class="fa-solid fa-circle-exclamation text-semantic-warning" />
                            <h2 class="text-[17px] font-semibold text-ink-900">Perlu Diperhatikan</h2>
                        </div>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-surface-100 text-ink-700 border border-border-200">
                            Peringatan Otomatis
                        </span>
                    </div>

                    <div class="space-y-3">
                        @if ($change !== null && $change < 0)
                            <a href="{{ route('reports.index', ['start_date' => $start->toDateString(), 'end_date' => $end->toDateString()]) }}"
                                class="flex items-start gap-3 p-3 transition-colors border border-red-100 rounded-lg bg-red-50/50 hover:bg-red-50">
                                <x-icon class="mt-1 fa-solid fa-arrow-trend-down text-semantic-danger" />
                                <div class="text-xs">
                                    <p class="font-bold text-ink-900">Penjualan turun {{ abs($change) }}%</p>
                                    <p class="text-ink-700 mt-0.5">Periode sebelumnya
                                        Rp {{ number_format($previousRevenue, 0, ',', '.') }}. Periksa perbandingan item
                                        terjual.</p>
                                </div>
                            </a>
                        @endif

                        @foreach ($lowStock as $product)
                            <a href="{{ route('inventory.index') }}"
                                class="flex items-start gap-3 p-3 transition-colors border rounded-lg bg-amber-50/50 hover:bg-amber-50 border-amber-100">
                                <x-icon class="mt-1 fa-solid fa-box-open text-semantic-warning" />
                                <div class="text-xs">
                                    <p class="font-bold text-ink-900">Stok Menipis: {{ $product->product_name }}</p>
                                    <p class="text-ink-700 mt-0.5">Sisa {{ \App\Support\NumberFormat::quantity($product->stock) }} (Batas minimal
                                        {{ \App\Support\NumberFormat::quantity($product->min_stock) }}).</p>
                                </div>
                            </a>
                        @endforeach

                        @foreach ($lowMaterials as $material)
                            <a href="{{ route('materials.index') }}"
                                class="flex items-start gap-3 p-3 transition-colors border rounded-lg bg-amber-50/50 hover:bg-amber-50 border-amber-100">
                                <x-icon class="mt-1 fa-solid fa-cubes text-semantic-warning" />
                                <div class="text-xs">
                                    <p class="font-bold text-ink-900">Bahan Baku Menipis: {{ $material->name }}</p>
                                    <p class="text-ink-700 mt-0.5">Sisa {{ \App\Support\NumberFormat::quantity($material->stock) }} {{ $material->unit }}.
                                        Segera jadwalkan pengadaan.</p>
                                </div>
                            </a>
                        @endforeach

                        @foreach ($shiftIssues->take(3) as $shift)
                            <a href="{{ route('shifts.index') }}"
                                class="flex items-start gap-3 p-3 transition-colors rounded-lg bg-surface-100 hover:bg-border-200">
                                <x-icon class="mt-1 fa-solid fa-user-clock text-ink-400" />
                                <div class="text-xs">
                                    <p class="font-bold text-ink-900">Selisih Kas Shift: {{ $shift->user?->name }}</p>
                                    <p class="text-ink-700 mt-0.5">Terdapat perbedaan kas sebesar
                                        Rp {{ number_format($shift->cash_difference, 0, ',', '.') }}.</p>
                                </div>
                            </a>
                        @endforeach

                        @if ($lowStock->isEmpty() && $lowMaterials->isEmpty() && $shiftIssues->isEmpty() && !($change !== null && $change < 0))
                            <div class="py-8 text-center text-ink-400">
                                <x-icon class="mb-2 text-2xl fa-solid fa-circle-check text-primary-600" />
                                <p class="text-xs font-semibold">Semua aman! Tidak ada kendala stok atau kas shift.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Top Products -->
            <div data-motion-item class="flex flex-col justify-between p-6 border shadow-sm bg-surface-0 rounded-xl border-border-200">
                <div>
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-border-200">
                        <div class="flex items-center gap-2">
                            <x-icon class="fa-solid fa-fire text-accent-700" />
                            <h2 class="text-[17px] font-semibold text-ink-900">Produk Terlaris</h2>
                        </div>
                        <span class="text-xs text-ink-400">Berdasarkan volume</span>
                    </div>

                    <div class="space-y-4">
                        @forelse($topProducts as $product)
                            @php
                                $percent = ($product->quantity / max(1, $topProducts->max('quantity'))) * 100;
                            @endphp
                            <div>
                                <div class="flex items-center justify-between mb-1 text-xs">
                                    <span class="font-semibold text-ink-900 truncate max-w-[200px] sm:max-w-[280px]">
                                        {{ $product->product_name }}
                                    </span>
                                    <span class="font-bold text-primary-600">{{ \App\Support\NumberFormat::quantity($product->quantity) }} terjual</span>
                                </div>
                                <progress aria-label="Penjualan {{ $product->product_name }}" value="{{ $percent }}" max="100" class="block w-full h-2 overflow-hidden rounded-full appearance-none border-0 bg-surface-100 [&::-webkit-progress-bar]:bg-surface-100 [&::-webkit-progress-value]:bg-primary-600 [&::-moz-progress-bar]:bg-primary-600"></progress>
                            </div>
                        @empty
                            <div class="py-8 text-center text-ink-400">
                                <x-icon class="mb-2 text-2xl fa-solid fa-chart-bar" />
                                <p class="text-xs">Belum ada produk terjual pada rentang tanggal ini.</p>
                                <a href="{{ route('pos.index') }}" class="app-action-link mt-2 text-xs">Buka kasir</a>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <x-business-overview :overview="$overview" />
        @include('reports.partials.cash-summary')

        <!-- Section: Recent Transactions & Payment Channels -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2" data-motion-stagger>
            <!-- Recent Transactions -->
            <div data-motion-item class="p-6 border shadow-sm bg-surface-0 rounded-xl border-border-200">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-border-200">
                    <div class="flex items-center gap-2">
                        <x-icon class="fa-solid fa-clock-rotate-left text-ink-400" />
                        <h2 class="text-[17px] font-semibold text-ink-900">Transaksi Terbaru</h2>
                    </div>
                    <a href="{{ route('orders.index') }}"
                        class="flex items-center gap-1 text-xs font-semibold text-primary-600 hover:text-primary-700">
                        Semua Nota <x-icon class="fa-solid fa-chevron-right text-[10px]" />
                    </a>
                </div>

                <div class="divide-y divide-border-200">
                    @forelse($recentOrders as $order)
                        <a href="{{ route('orders.show', $order) }}"
                            class="flex items-center justify-between px-2 py-3 transition-colors rounded-lg hover:bg-surface-100/50">
                            <div class="flex items-center gap-3">
                                <div
                                    class="flex items-center justify-center w-8 h-8 text-xs font-bold rounded-full bg-primary-50 text-primary-600">
                                    <x-icon class="fa-solid fa-user" />
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-ink-900">
                                        {{ $order->customer?->name ?? 'Pelanggan Umum' }}</p>
                                    <p class="text-[11px] text-ink-400">
                                        {{ $order->user?->name }} •
                                        {{ ($order->sold_at ?? $order->created_at)->format('d M H:i') }}
                                    </p>
                                </div>
                            </div>
                            <span class="text-xs font-bold text-ink-900">
                                Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                            </span>
                        </a>
                    @empty
                        <div class="py-8 text-center text-ink-400">
                            <p class="text-xs">Belum ada transaksi lunas pada rentang tanggal ini.</p>
                            <a href="{{ route('pos.index') }}" class="app-action-link mt-2 text-xs">Mulai transaksi</a>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Payment Methods -->
            <div data-motion-item class="flex flex-col justify-between p-6 border shadow-sm bg-surface-0 rounded-xl border-border-200">
                <div>
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-border-200">
                        <div class="flex items-center gap-2">
                            <x-icon class="fa-solid fa-credit-card text-ink-400" />
                            <h2 class="text-[17px] font-semibold text-ink-900">Pembayaran Masuk</h2>
                        </div>
                        <span class="text-xs text-ink-400">Berdasarkan Kanal</span>
                    </div>

                    <div class="space-y-3">
                        @forelse($paymentMethods as $method)
                            <div
                                class="flex items-center justify-between p-3 border rounded-lg border-border-200 bg-surface-100/30">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="p-2 text-xs border rounded-lg bg-surface-0 border-border-200 text-primary-600">
                                        @if ($method->payment_method === 'cash')
                                            <x-icon class="fa-solid fa-money-bill-wave" />
                                        @else
                                            <x-icon class="fa-solid fa-qrcode" />
                                        @endif
                                    </span>
                                    <span class="text-xs font-bold text-ink-900">
                                        {{ \App\Support\PaymentMethod::label($method->payment_method) }}
                                    </span>
                                </div>
                                <span class="text-xs font-bold text-ink-900">
                                    Rp {{ number_format($method->amount, 0, ',', '.') }}
                                </span>
                            </div>
                        @empty
                            <div class="py-8 text-center text-ink-400">
                                <p class="text-xs">Belum ada pembayaran masuk pada rentang tanggal ini.</p>
                                <a href="{{ route('pos.index') }}" class="app-action-link mt-2 text-xs">Buka kasir</a>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="pt-4 mt-6 border-t border-border-200">
                    <p class="text-xs text-ink-400 leading-relaxed">
                        <x-icon class="fa-solid fa-circle-info" /> Penjualan termasuk pajak. Nilai pencairan QRIS dapat berkurang karena biaya layanan.
                    </p>
                    @can('manage-finance')
                        <a href="{{ route('finance.index') }}"
                            class="inline-flex items-center justify-center w-full gap-2 px-4 py-2 mt-3 text-xs font-semibold transition-colors rounded-lg bg-surface-100 hover:bg-border-200 text-ink-900">
                            <span>Lihat Dompet Toko</span>
                            <x-icon class="fa-solid fa-arrow-right text-[10px]" />
                        </a>
                    @endcan
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
