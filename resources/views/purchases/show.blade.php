<x-app-layout>
    @section('title', 'Pembelian · '.$purchase->number)

    @php
        $receiptFacts = $purchase->items->mapWithKeys(fn ($item) => [$item->id => [
            'product' => $item->product->product_name,
            'unit' => $item->product->base_unit,
            'ordered' => (float) $item->quantity,
            'received' => (float) $item->received_quantity,
            'stock' => (float) $item->product->stock,
            'cost' => (float) $item->product->cost_price,
            'unit_cost' => (float) $item->unit_cost,
        ]]);
        $receiptAmounts = $purchase->items->mapWithKeys(fn ($item) => [$item->id => old('items.'.$item->id, 0)]);
    @endphp

    <div class="max-w-6xl p-4 mx-auto space-y-4 sm:p-6">
        <x-page-header split stacked>
            <div>
                <h1 class="tracking-[-0.03em] text-2xl font-semibold text-ink-900">{{ $purchase->number }}</h1>
                <p class="mt-1 text-sm text-ink-700">{{ $purchase->supplier?->name ?? 'Tanpa pemasok' }} · Status {{ str($purchase->status)->headline() }}</p>
            </div>
            <a href="{{ route('purchases.index') }}" class="text-sm font-semibold text-primary-700">Kembali ke pembelian</a>
        </x-page-header>

        @if ($purchase->status !== 'received')
            <form method="POST" action="{{ route('purchases.receive', $purchase) }}"
                x-data="{
                    reviewing: false,
                    confirmed: false,
                    busy: false,
                    receiptError: '',
                    facts: @js($receiptFacts),
                    amounts: @js($receiptAmounts),
                    hasReceipt() { return Object.values(this.amounts).some(value => Number(value) > 0); },
                    beginReview() {
                        this.receiptError = '';
                        if (!this.$root.reportValidity()) return;
                        if (!this.hasReceipt()) {
                            this.receiptError = 'Masukkan jumlah yang diterima pada minimal satu produk.';
                            this.$nextTick(() => this.$root.querySelector('input[type=number]:not(:disabled)')?.focus());
                            return;
                        }
                        this.reviewing = true;
                        this.$nextTick(() => this.$refs.reviewHeading.focus());
                    },
                    quantity(value) { return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(Number(value) || 0); },
                    currency(value) { return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(value) || 0); },
                    estimatedStock(id) { return Number(this.facts[id].stock) + Number(this.amounts[id] || 0); },
                    remainingAfter(id) { return Math.max(0, Number(this.facts[id].ordered) - Number(this.facts[id].received) - Number(this.amounts[id] || 0)); },
                    estimatedCost(id) {
                        const item = this.facts[id];
                        const received = Number(this.amounts[id] || 0);
                        const oldQuantity = Math.max(0, Number(item.stock));
                        const next = oldQuantity + received;
                        return Math.round((next > 0 ? ((oldQuantity * Number(item.cost)) + (received * Number(item.unit_cost))) / next : Number(item.unit_cost)) * 100) / 100;
                    },
                }"
                @submit="if (busy) { $event.preventDefault(); return; } if (!confirmed) { $event.preventDefault(); beginReview(); } else { busy = true; }"
                class="overflow-hidden bg-white border rounded-xl">
                @csrf
                <section x-show="!reviewing">
                    <div class="data-table-frame" role="region" tabindex="0" aria-label="Item dan jumlah penerimaan pembelian">
                        <table class="data-table w-full text-sm">
                            <thead class="bg-surface-100"><tr><th class="p-3 text-left">Produk</th><th class="p-3 text-left">Dipesan</th><th class="p-3 text-left">Sudah diterima</th><th class="p-3 text-left">Harga beli</th><th class="p-3 text-left">Terima sekarang</th></tr></thead>
                            <tbody>
                                @foreach ($purchase->items as $item)
                                    @php($remaining = max(0, (float) $item->quantity - (float) $item->received_quantity))
                                    <tr class="border-t border-border-200">
                                        <th scope="row" class="p-3 text-left font-semibold text-ink-900">{{ $item->product->product_name }}</th>
                                        <td class="p-3 whitespace-nowrap">{{ \App\Support\NumberFormat::quantity($item->quantity) }} {{ $item->product->base_unit }}</td>
                                        <td class="p-3 whitespace-nowrap">{{ \App\Support\NumberFormat::quantity($item->received_quantity) }} {{ $item->product->base_unit }}</td>
                                        <td class="p-3 whitespace-nowrap">Rp {{ number_format($item->unit_cost, 0, ',', '.') }} / {{ $item->product->base_unit }}</td>
                                        <td class="p-3">
                                            <label class="block text-xs font-medium text-ink-700">
                                                <span class="sr-only">Jumlah {{ $item->product->product_name }} yang diterima sekarang ({{ $item->product->base_unit }})</span>
                                                <span aria-hidden="true">Jumlah ({{ $item->product->base_unit }})</span>
                                                <input name="items[{{ $item->id }}]" type="number" step="{{ $item->product->allow_fraction ? '0.001' : '1' }}" min="0" max="{{ $remaining }}"
                                                    value="{{ old('items.'.$item->id, 0) }}" x-model.number="amounts[{{ $item->id }}]"
                                                    class="block w-36 min-h-11 mt-1 rounded-lg border-border-200">
                                            </label>
                                            <span class="block mt-1 text-xs text-ink-700">Sisa PO: {{ \App\Support\NumberFormat::quantity($remaining) }} {{ $item->product->base_unit }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p x-show="receiptError" x-text="receiptError" role="alert" class="px-4 pt-3 text-sm font-medium text-semantic-danger"></p>
                    <div class="flex flex-col gap-2 p-4 border-t border-border-200 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-ink-700">Stok dan HPP berubah setelah konfirmasi penerimaan.</p>
                        <button type="button" @click="beginReview()" class="min-h-11 px-4 font-semibold text-white rounded-lg bg-primary-700 hover:bg-primary-800">Tinjau dampak</button>
                    </div>
                </section>

                <section x-show="reviewing" x-cloak class="space-y-4 p-4 sm:p-6" aria-labelledby="purchase-review-heading">
                    <div>
                        <h2 id="purchase-review-heading" x-ref="reviewHeading" tabindex="-1" class="text-lg font-bold text-ink-900">Tinjau penerimaan dan dampaknya</h2>
                        <p class="mt-1 text-sm text-ink-700">Periksa jumlah dan estimasi stok/HPP. Stok dan HPP belum berubah.</p>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-border-200">
                        <table class="w-full text-sm">
                            <thead class="bg-surface-100 text-left text-ink-700"><tr><th class="p-3">Produk</th><th class="p-3">Dipesan / diterima</th><th class="p-3">Terima sekarang</th><th class="p-3">Sisa PO</th><th class="p-3">Stok sebelum → setelah</th><th class="p-3">HPP rata-rata</th></tr></thead>
                            <tbody>
                                @foreach ($purchase->items as $item)
                                    <tr x-show="Number(amounts[{{ $item->id }}] || 0) > 0" class="border-t border-border-200">
                                        <th scope="row" class="p-3 font-semibold text-ink-900">{{ $item->product->product_name }}</th>
                                        <td class="p-3 whitespace-nowrap">{{ \App\Support\NumberFormat::quantity($item->quantity) }} / {{ \App\Support\NumberFormat::quantity($item->received_quantity) }} {{ $item->product->base_unit }}</td>
                                        <td class="p-3 whitespace-nowrap" data-unit="{{ $item->product->base_unit }}" x-text="quantity(amounts[{{ $item->id }}]) + ' ' + $el.dataset.unit"></td>
                                        <td class="p-3 whitespace-nowrap" data-unit="{{ $item->product->base_unit }}" x-text="quantity(remainingAfter({{ $item->id }})) + ' ' + $el.dataset.unit"></td>
                                        <td class="p-3 whitespace-nowrap" data-unit="{{ $item->product->base_unit }}"><span x-text="quantity(facts[{{ $item->id }}].stock)"></span> → <strong x-text="quantity(estimatedStock({{ $item->id }}))"></strong> <span x-text="$el.dataset.unit"></span></td>
                                        <td class="p-3 whitespace-nowrap"><span>Rp <span x-text="currency(facts[{{ $item->id }}].cost)"></span></span> → <strong>Rp <span x-text="currency(estimatedCost({{ $item->id }}))"></span></strong> / {{ $item->product->base_unit }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="text-xs leading-relaxed text-ink-700">Estimasi menggunakan stok dan HPP yang tercatat saat halaman dibuka. Saat disimpan, server tetap menjalankan perhitungan HPP yang berlaku.</p>
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" @click="reviewing=false; confirmed=false" class="min-h-11 px-4 font-semibold rounded-lg border border-border-200 text-ink-700 hover:bg-surface-100">Kembali ke penerimaan</button>
                        <button type="submit" @click="confirmed=true" :disabled="busy" class="min-h-11 px-4 font-semibold text-white rounded-lg bg-primary-700 hover:bg-primary-800 disabled:opacity-60"><span x-text="busy ? 'Mencatat…' : 'Konfirmasi penerimaan stok'"></span></button>
                    </div>
                </section>
            </form>
        @else
            <section class="p-5 bg-white border rounded-xl border-border-200">
                <h2 class="text-base font-semibold text-ink-900">Penerimaan selesai</h2>
                <p class="mt-1 text-sm text-ink-700">Semua jumlah penerimaan sudah dicatat.</p>
            </section>
        @endif
    </div>
</x-app-layout>
