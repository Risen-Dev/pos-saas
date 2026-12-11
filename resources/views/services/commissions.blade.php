<x-app-layout>
    @section('title', 'Komisi petugas')
    @php($rp = fn ($value) => 'Rp ' . number_format($value, 0, ',', '.'))

    <div class="px-4 py-6 mx-auto md:px-6 lg:px-8 max-w-desktop">
        <x-page-header split>
            <div>
                <h1 class="tracking-[-0.03em] font-heading font-semibold text-2xl md:text-[28px] text-ink-900 leading-tight">Komisi petugas</h1>
                <p class="mt-1 text-sm text-ink-700">Dari transaksi jasa yang sudah lunas, menurut petugas yang ditugaskan. Persen layanan dipakai lebih dulu; kalau kosong, persen petugas.</p>
            </div>
            <form method="get" action="{{ route('services.commissions') }}" data-turbo-frame="app-content" class="flex items-end gap-2 shrink-0">
                <label class="text-xs font-semibold text-ink-700">Dari<input type="date" name="from" value="{{ $from->toDateString() }}" class="block mt-1 rounded-md min-h-11 border-border-200"></label>
                <label class="text-xs font-semibold text-ink-700">Sampai<input type="date" name="to" value="{{ $to->toDateString() }}" class="block mt-1 rounded-md min-h-11 border-border-200"></label>
                <button class="px-4 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover">Tampilkan</button>
            </form>
        </x-page-header>

        <div class="grid grid-cols-2 gap-3 mt-6 md:max-w-md">
            <div class="px-4 py-3 border rounded-lg bg-surface-0 border-border-200">
                <p class="text-xs font-semibold text-ink-700">Penjualan jasa</p>
                <p class="mt-1 text-lg font-semibold tabular-nums text-ink-900">{{ $rp($totalSales) }}</p>
            </div>
            <div class="px-4 py-3 border rounded-lg bg-surface-0 border-border-200">
                <p class="text-xs font-semibold text-ink-700">Total komisi</p>
                <p class="mt-1 text-lg font-semibold tabular-nums text-ink-900">{{ $rp($totalCommission) }}</p>
            </div>
        </div>

        <form method="post" action="{{ route('services.commissions.rates') }}" class="mt-6" data-testid="commission-table">
            @csrf @method('PATCH')
            <div class="overflow-hidden border rounded-xl bg-surface-0 border-border-200">
                <div class="data-table-frame" role="region" tabindex="0" aria-label="Tabel komisi petugas">
                    <table class="w-full text-left data-table whitespace-nowrap">
                        <thead>
                            <tr class="text-xs font-semibold text-ink-700 bg-surface-100">
                                <th class="px-5 py-3">Petugas</th>
                                <th class="px-5 py-3 text-right">Transaksi</th>
                                <th class="px-5 py-3 text-right">Penjualan jasa</th>
                                <th class="px-5 py-3 text-right">Komisi</th>
                                <th class="px-5 py-3">Persen komisi petugas</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr class="border-t border-border-200">
                                    <td class="px-5 py-3"><p class="font-semibold text-ink-900">{{ $row['user']->name }}</p><p class="text-xs capitalize text-ink-700">{{ $row['user']->role }}{{ $row['user']->status === 'active' ? '' : ' · nonaktif' }}</p></td>
                                    <td class="px-5 py-3 text-right tabular-nums">{{ $row['orders'] }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums">{{ $rp($row['sales']) }}</td>
                                    <td class="px-5 py-3 font-semibold text-right tabular-nums text-ink-900">{{ $rp($row['commission']) }}</td>
                                    <td class="px-5 py-3"><label class="inline-flex items-center gap-2 text-sm"><span class="sr-only">Persen komisi {{ $row['user']->name }}</span><input type="number" name="rates[{{ $row['user']->id }}]" min="0" max="100" step="0.5" value="{{ $row['user']->commission_percent !== null ? (float) $row['user']->commission_percent : '' }}" placeholder="0" class="w-24 rounded-md min-h-11 border-border-200"> %</label></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 mt-4">
                <p class="text-xs text-ink-700">Persen baru berlaku untuk transaksi berikutnya. Transaksi bon dihitung setelah lunas; transaksi batal tidak dihitung.</p>
                <button class="px-4 text-sm font-semibold border rounded-md min-h-11 border-border-200 text-ink-900 bg-surface-0 hover:bg-surface-100">Simpan persen komisi</button>
            </div>
        </form>
    </div>
</x-app-layout>
