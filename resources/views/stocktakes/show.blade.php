<x-app-layout>
    @section('title', 'Hitung stok · '.$stocktake->number)

    @php
        $countValues = $stocktake->items->mapWithKeys(fn ($line) => [$line->id => old('counts.'.$line->id)]);
    @endphp

    <div class="max-w-6xl p-4 mx-auto space-y-4 sm:p-6">
        <x-page-header stacked>
            <div>
                <h1 class="tracking-[-0.03em] text-2xl font-semibold text-ink-900">{{ $stocktake->number }}</h1>
                <p class="mt-1 text-sm text-ink-700">
                    {{ $stocktake->status === 'open' ? 'Catat jumlah fisik. Stok tidak berubah sampai Anda meninjau dan membukukan selisih.' : 'Hitung stok selesai.' }}
                </p>
            </div>
        </x-page-header>

        <a href="{{ route('stocktakes.index') }}" class="app-action-link">Daftar hitung stok / mulai sesi baru</a>

        @if ($stocktake->status === 'open')
            <form method="POST" action="{{ route('stocktakes.complete', $stocktake) }}"
                x-data="{
                    reviewing: false,
                    confirmed: false,
                    counts: @js($countValues),
                    beginReview() {
                        if (!this.$root.reportValidity()) return;
                        this.reviewing = true;
                        this.$nextTick(() => this.$refs.reviewHeading.focus());
                    },
                    quantity(value) {
                        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(Number(value) || 0);
                    },
                }"
                @submit="if (!confirmed) { $event.preventDefault(); beginReview(); }"
                class="overflow-hidden bg-white border rounded-xl">
                @csrf

                <section x-show="!reviewing" class="space-y-4">
                    <div class="data-table-frame" role="region" tabindex="0" aria-label="Daftar produk untuk dihitung">
                        <table class="data-table w-full text-sm">
                            <thead class="bg-surface-100">
                                <tr>
                                    <th class="p-3 text-left">Produk</th>
                                    <th class="p-3 text-left">Stok sistem</th>
                                    <th class="p-3 text-left">Hasil fisik</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($stocktake->items as $line)
                                    <tr class="border-t border-border-200">
                                        <td class="p-3 font-medium text-ink-900">{{ $line->product->product_name }}</td>
                                        <td class="p-3 text-ink-700">{{ \App\Support\NumberFormat::quantity($line->system_quantity) }} {{ $line->product->base_unit }}</td>
                                        <td class="p-3">
                                            <label class="block text-xs font-medium text-ink-700">
                                                <span class="sr-only">Hasil fisik {{ $line->product->product_name }}</span>
                                                <span aria-hidden="true">Jumlah fisik ({{ $line->product->base_unit }})</span>
                                                <input required aria-label="Hasil fisik {{ $line->product->product_name }} dalam {{ $line->product->base_unit }}"
                                                    name="counts[{{ $line->id }}]" type="number"
                                                    step="{{ $line->product->allow_fraction ? '0.001' : '1' }}" min="0"
                                                    value="{{ old('counts.'.$line->id) }}" x-model="counts[{{ $line->id }}]"
                                                    class="block w-36 min-h-11 mt-1 rounded-lg border-border-200">
                                            </label>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-col gap-2 p-4 border-t border-border-200 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-ink-700">Jumlah sistem memakai data saat sesi dimulai. Jika stok berubah, sesi ini akan ditolak.</p>
                        <button type="button" @click="beginReview()" class="min-h-11 px-4 font-semibold text-white rounded-lg bg-primary-700 hover:bg-primary-800">Tinjau selisih</button>
                    </div>
                </section>

                <section x-show="reviewing" x-cloak class="space-y-4 p-4 sm:p-6" aria-labelledby="stocktake-review-heading">
                    <div>
                        <h2 id="stocktake-review-heading" x-ref="reviewHeading" tabindex="-1" class="text-lg font-bold text-ink-900">Periksa perubahan stok</h2>
                        <p class="mt-1 text-sm text-ink-700">Belum ada stok yang berubah. Pastikan setiap jumlah dan satuannya benar sebelum membukukan.</p>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-border-200">
                        <table class="w-full text-sm">
                            <thead class="bg-surface-100 text-left text-ink-700">
                                <tr><th class="p-3">Produk</th><th class="p-3">Stok awal</th><th class="p-3">Fisik</th><th class="p-3">Perubahan</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($stocktake->items as $line)
                                    <tr class="border-t border-border-200">
                                        <th scope="row" class="p-3 font-semibold text-ink-900">{{ $line->product->product_name }}</th>
                                        <td class="p-3 whitespace-nowrap">{{ \App\Support\NumberFormat::quantity($line->system_quantity) }} {{ $line->product->base_unit }}</td>
                                        <td class="p-3 whitespace-nowrap" data-unit="{{ $line->product->base_unit }}" x-text="quantity(counts[{{ $line->id }}]) + ' ' + $el.dataset.unit"></td>
                                        <td class="p-3 whitespace-nowrap font-semibold" :class="Number(counts[{{ $line->id }}]) - {{ (float) $line->system_quantity }} < 0 ? 'text-semantic-danger' : 'text-primary-700'"
                                            data-unit="{{ $line->product->base_unit }}" x-text="(Number(counts[{{ $line->id }}]) - {{ (float) $line->system_quantity }} > 0 ? '+' : '') + quantity(Number(counts[{{ $line->id }}]) - {{ (float) $line->system_quantity }}) + ' ' + $el.dataset.unit"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" @click="reviewing=false; confirmed=false" class="min-h-11 px-4 font-semibold rounded-lg border border-border-200 text-ink-700 hover:bg-surface-100">Kembali ke hitung</button>
                        <button type="submit" @click="confirmed=true" class="min-h-11 px-4 font-semibold text-white rounded-lg bg-primary-700 hover:bg-primary-800">Bukukan penyesuaian stok</button>
                    </div>
                </section>
            </form>
        @else
            <section class="overflow-hidden bg-white border rounded-xl">
                <div class="data-table-frame" role="region" tabindex="0" aria-label="Hasil hitung stok">
                    <table class="data-table w-full text-sm">
                        <thead class="bg-surface-100"><tr><th class="p-3 text-left">Produk</th><th class="p-3 text-left">Stok sistem awal</th><th class="p-3 text-left">Hasil fisik</th></tr></thead>
                        <tbody>
                            @foreach ($stocktake->items as $line)
                                <tr class="border-t border-border-200">
                                    <td class="p-3">{{ $line->product->product_name }}</td>
                                    <td class="p-3">{{ \App\Support\NumberFormat::quantity($line->system_quantity) }} {{ $line->product->base_unit }}</td>
                                    <td class="p-3">{{ \App\Support\NumberFormat::quantity($line->counted_quantity) }} {{ $line->product->base_unit }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
