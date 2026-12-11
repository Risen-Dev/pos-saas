<x-app-layout>
    @section('title', 'Semua outlet')
    @php($rp = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.'))

    <div class="px-4 py-6 mx-auto md:px-6 lg:px-8 max-w-desktop">
        <x-page-header split>
            <div>
                <h1 class="tracking-[-0.03em] font-heading font-semibold text-2xl md:text-[28px] text-ink-900 leading-tight">Semua outlet</h1>
                <p class="mt-1 text-sm text-ink-700">Setiap bisnis yang kamu miliki dihitung sebagai satu outlet. Stok dan kasir tetap terpisah per outlet, dan halaman ini merangkum semuanya.</p>
            </div>
            <a href="{{ route('tenants.add') }}" class="inline-flex items-center gap-2 px-4 text-sm font-semibold border rounded-md min-h-11 border-border-200 bg-surface-0 hover:bg-surface-100"><x-icon class="fa-solid fa-plus" /> Tambah outlet</a>
        </x-page-header>

        <form method="get" class="flex flex-wrap items-end gap-3 mt-4">
            <label class="text-sm font-semibold text-ink-900">Dari<input type="date" name="start_date" value="{{ $startDate }}" class="block mt-1 rounded-md min-h-11 border-border-200"></label>
            <label class="text-sm font-semibold text-ink-900">Sampai<input type="date" name="end_date" value="{{ $endDate }}" class="block mt-1 rounded-md min-h-11 border-border-200"></label>
            @if ($q)<input type="hidden" name="q" value="{{ $q }}">@endif
            <button class="px-4 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover">Terapkan</button>
        </form>

        <div class="grid gap-3 mt-6 sm:grid-cols-2 lg:grid-cols-4" data-motion-stagger>
            @foreach ([['Penjualan gabungan', $rp($totals['sales']), $totals['transactions'] . ' transaksi'], ['Retur', $rp($totals['refunds']), 'Uang dikembalikan'], ['Sisa bon pelanggan', $rp($totals['debt']), 'Semua outlet'], ['Nilai stok (modal)', $rp($totals['stock_value']), $totals['low_stock'] . ' barang stok menipis']] as [$label, $value, $hint])
                <div data-motion-item class="p-5 border rounded-xl bg-surface-0 border-border-200">
                    <p class="text-xs font-semibold text-ink-700">{{ $label }}</p>
                    <p class="mt-2 text-xl font-semibold tabular-nums text-ink-900">{{ $value }}</p>
                    <p class="mt-1 text-xs text-ink-500">{{ $hint }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-6 overflow-x-auto border rounded-xl bg-surface-0 border-border-200">
            <table class="min-w-full text-sm whitespace-nowrap" data-testid="outlet-table">
                <thead class="bg-surface-100">
                    <tr class="text-xs font-semibold text-left text-ink-700">
                        <th class="px-4 py-3">Outlet</th><th class="px-4 py-3 text-right">Penjualan</th><th class="px-4 py-3 text-right">Transaksi</th><th class="px-4 py-3 text-right">Retur</th><th class="px-4 py-3 text-right">Sisa bon</th><th class="px-4 py-3 text-right">Nilai stok</th><th class="px-4 py-3 text-right">Stok menipis</th><th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-200">
                    @foreach ($rows as $row)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-ink-900">{{ $row['outlet']->name }}</p>
                                @if ($row['outlet']->id === $current)<span class="text-xs font-semibold text-primary-700">Sedang dibuka</span>@endif
                            </td>
                            <td class="px-4 py-3 font-semibold text-right tabular-nums text-ink-900">{{ $rp($row['sales']) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($row['transactions'], 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $rp($row['refunds']) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $rp($row['debt']) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $rp($row['stock_value']) }}</td>
                            <td @class(['px-4 py-3 text-right tabular-nums', 'font-semibold text-semantic-danger' => $row['low_stock'] > 0])>{{ $row['low_stock'] }}</td>
                            <td class="px-4 py-3 text-right">
                                @if ($row['outlet']->id !== $current)
                                    <form method="post" action="{{ route('tenants.switch', $row['outlet']->id) }}">@csrf<button class="px-3 text-xs font-semibold border rounded-md min-h-9 border-border-200 hover:bg-surface-100">Buka outlet</button></form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t bg-surface-100 border-border-200">
                    <tr class="font-semibold text-ink-900">
                        <td class="px-4 py-3">Total</td><td class="px-4 py-3 text-right tabular-nums">{{ $rp($totals['sales']) }}</td><td class="px-4 py-3 text-right tabular-nums">{{ number_format($totals['transactions'], 0, ',', '.') }}</td><td class="px-4 py-3 text-right tabular-nums">{{ $rp($totals['refunds']) }}</td><td class="px-4 py-3 text-right tabular-nums">{{ $rp($totals['debt']) }}</td><td class="px-4 py-3 text-right tabular-nums">{{ $rp($totals['stock_value']) }}</td><td class="px-4 py-3 text-right tabular-nums">{{ $totals['low_stock'] }}</td><td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="grid gap-4 mt-6 lg:grid-cols-2">
            <section class="p-5 border rounded-xl bg-surface-0 border-border-200">
                <h2 class="text-base font-semibold text-ink-900">Terlaris di semua outlet</h2>
                @forelse ($topProducts as $product)
                    <div class="flex items-center justify-between gap-3 py-2 text-sm border-b border-border-200 last:border-0">
                        <span class="min-w-0"><span class="font-semibold text-ink-900">{{ $product->product_name }}</span><span class="block text-xs text-ink-500">{{ $product->outlets }} outlet</span></span>
                        <span class="text-right tabular-nums"><strong class="text-ink-900">{{ \App\Support\NumberFormat::quantity($product->qty) }}</strong><span class="block text-xs text-ink-500">{{ $rp($product->sales) }}</span></span>
                    </div>
                @empty
                    <p class="mt-3 text-sm text-ink-700">Belum ada penjualan pada periode ini.</p>
                @endforelse
            </section>

            <section class="p-5 border rounded-xl bg-surface-0 border-border-200">
                <h2 class="text-base font-semibold text-ink-900">Salin katalog ke outlet lain</h2>
                <p class="mt-1 text-sm text-ink-700">Produk & layanan outlet yang sedang dibuka disalin ke outlet tujuan dengan stok 0. SKU yang sudah ada di tujuan dilewati.</p>
                @if ($outlets->count() > 1)
                    <form method="post" action="{{ route('outlets.copy-catalog') }}" class="flex flex-wrap items-end gap-3 mt-4" data-testid="copy-catalog">
                        @csrf
                        <label class="text-sm font-semibold text-ink-900">Outlet tujuan<select name="target_id" class="block mt-1 rounded-md min-h-11 border-border-200">@foreach ($outlets->where('id', '!=', $current) as $outlet)<option value="{{ $outlet->id }}">{{ $outlet->name }}</option>@endforeach</select></label>
                        <button class="px-4 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover">Salin katalog</button>
                    </form>
                    @error('target_id')<p class="mt-2 text-sm text-semantic-danger">{{ $message }}</p>@enderror
                @else
                    <p class="mt-3 text-sm text-ink-700">Tambah outlet kedua dulu untuk memakai fitur ini.</p>
                @endif
            </section>
        </div>

        @if ($outlets->count() > 1)
            @php($outletNames = $outlets->pluck('name', 'id'))
            <section class="p-5 mt-6 border rounded-xl bg-surface-0 border-border-200" data-testid="stock-transfer"
                x-data="{ items: @js($transferItems), lines: [{ item: '', quantity: '' }], stockOf(value) { return this.items.find((i) => i.value === value) } }">
                <h2 class="text-base font-semibold text-ink-900">Transfer stok ke outlet lain</h2>
                <p class="mt-1 text-sm text-ink-700">Stok outlet yang sedang dibuka berkurang, stok outlet tujuan bertambah. Barang dicocokkan lewat SKU, jadi pastikan barangnya sudah ada di outlet tujuan (pakai Salin katalog bila belum). Tercatat di riwayat stok dan log aktivitas kedua outlet.</p>
                @if ($transferItems->isEmpty())
                    <p class="mt-3 text-sm text-ink-700">Belum ada barang dengan stok dilacak di outlet ini.</p>
                @else
                    <form method="post" action="{{ route('outlets.stock-transfers') }}" class="mt-4 space-y-3">
                        @csrf
                        <input type="hidden" name="operation_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                        <label class="block text-sm font-semibold text-ink-900">Outlet tujuan
                            <select name="target_id" class="block mt-1 rounded-md min-h-11 border-border-200">@foreach ($outlets->where('id', '!=', $current) as $outlet)<option value="{{ $outlet->id }}" @selected(old('target_id') == $outlet->id)>{{ $outlet->name }}</option>@endforeach</select>
                        </label>
                        <template x-for="(line, index) in lines" :key="index">
                            <div class="flex flex-wrap items-end gap-2">
                                <label class="block min-w-0 text-sm font-semibold text-ink-900 grow basis-64">Barang
                                    <select :name="'lines[' + index + '][item]'" x-model="line.item" required class="block w-full mt-1 rounded-md min-h-11 border-border-200" :aria-label="'Barang baris ' + (index + 1)">
                                        <option value="">Pilih barang</option>
                                        <template x-for="item in items" :key="item.value"><option :value="item.value" x-text="item.label + ' · stok ' + item.stock.toLocaleString('id-ID') + ' ' + (item.unit || '')"></option></template>
                                    </select>
                                </label>
                                <label class="block text-sm font-semibold text-ink-900">Jumlah
                                    <input type="number" step="0.001" min="0.001" :max="stockOf(line.item)?.stock" :name="'lines[' + index + '][quantity]'" x-model="line.quantity" required class="block mt-1 rounded-md w-28 min-h-11 border-border-200" :aria-label="'Jumlah baris ' + (index + 1)">
                                </label>
                                <button type="button" x-show="lines.length > 1" @click="lines.splice(index, 1)" class="px-3 text-sm font-semibold rounded-md min-h-11 text-ink-700 hover:text-semantic-danger">Hapus</button>
                            </div>
                        </template>
                        <button type="button" @click="lines.push({ item: '', quantity: '' })" x-show="lines.length < 50" class="px-4 text-sm font-semibold border rounded-md min-h-11 border-border-200 text-ink-900 hover:bg-surface-100">Tambah barang</button>
                        <label class="block text-sm font-semibold text-ink-900">Catatan (opsional)<input name="note" maxlength="300" value="{{ old('note') }}" class="block w-full mt-1 rounded-md min-h-11 border-border-200" placeholder="Mis. Kiriman Senin pagi"></label>
                        @if ($errors->has('lines') || $errors->has('lines.*') || $errors->has('target_id'))
                            <div class="p-3 text-sm rounded-md bg-pos-danger-soft text-pos-danger-ink" role="alert">
                                @foreach ($errors->get('lines*') as $messages)@foreach ((array) $messages as $message)<p>{{ $message }}</p>@endforeach @endforeach
                                @foreach ($errors->get('target_id') as $message)<p>{{ $message }}</p>@endforeach
                            </div>
                        @endif
                        <button class="px-4 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover">Kirim stok</button>
                    </form>
                @endif
                @if ($transfers->isNotEmpty())
                    <h3 class="mt-6 text-sm font-semibold text-ink-900">Transfer terakhir</h3>
                    <ul class="mt-2 divide-y divide-border-200" data-testid="stock-transfer-history">
                        @foreach ($transfers as $transfer)
                            @php($outgoing = (int) $transfer->source_tenant_id === (int) $current)
                            <li class="py-2 text-sm">
                                <p class="font-semibold text-ink-900">#{{ $transfer->id }} · {{ $outgoing ? 'Ke '.($outletNames[$transfer->target_tenant_id] ?? 'outlet lain') : 'Dari '.($outletNames[$transfer->source_tenant_id] ?? 'outlet lain') }}
                                    <span class="font-normal text-ink-700">· {{ \Illuminate\Support\Carbon::parse($transfer->created_at)->timezone(config('app.timezone'))->format('d M H:i') }}</span></p>
                                <p class="text-ink-700">{{ ($transferLines[$transfer->id] ?? collect())->map(fn ($line) => \App\Support\NumberFormat::quantity($line->quantity).' '.$line->product_name)->implode(', ') }}@if ($transfer->note) · {{ $transfer->note }}@endif</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        <section class="p-5 mt-6 border rounded-xl bg-surface-0 border-border-200">
            <h2 class="text-base font-semibold text-ink-900">Bandingkan stok per outlet</h2>
            <form method="get" class="flex flex-wrap items-end gap-3 mt-3">
                <input type="hidden" name="start_date" value="{{ $startDate }}"><input type="hidden" name="end_date" value="{{ $endDate }}">
                <label class="flex-1 text-sm font-semibold text-ink-900">Cari barang<input type="search" name="q" value="{{ $q }}" placeholder="Nama, SKU, atau barcode" class="block w-full mt-1 rounded-md min-h-11 border-border-200"></label>
                <button class="px-4 text-sm font-semibold border rounded-md min-h-11 border-border-200 hover:bg-surface-100">Cari</button>
            </form>
            @if ($q !== '')
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full text-sm" data-testid="outlet-stock">
                        <thead><tr class="text-xs font-semibold text-left text-ink-700"><th class="py-2 pr-4">Barang</th>@foreach ($outlets as $outlet)<th class="px-4 py-2 text-right">{{ $outlet->name }}</th>@endforeach</tr></thead>
                        <tbody class="divide-y divide-border-200">
                            @forelse ($stockRows as $row)
                                <tr>
                                    <td class="py-2 pr-4"><p class="font-semibold text-ink-900">{{ $row['name'] }}</p><p class="text-xs text-ink-500">{{ $row['sku'] }}</p></td>
                                    @foreach ($outlets as $outlet)
                                        @php($item = $row['by_outlet']->get($outlet->id))
                                        <td @class(['px-4 py-2 text-right tabular-nums', 'font-semibold text-semantic-danger' => $item && $item->manage_stock && $item->stock <= $item->min_stock])>
                                            {{ $item ? ($item->manage_stock ? \App\Support\NumberFormat::quantity($item->stock) . ' ' . $row['unit'] : 'Tidak dilacak') : '—' }}
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="{{ $outlets->count() + 1 }}" class="py-4 text-ink-700">Barang tidak ditemukan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
