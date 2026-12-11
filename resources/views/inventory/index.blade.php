<x-app-layout>
    <section class="p-4 m-4 space-y-4 bg-white border rounded-lg border-border-200">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="tracking-[-0.03em] text-2xl font-semibold">Stok</h1>
            <p class="text-sm text-ink-700">Pantau stok dan catat barang masuk.</p>
        </div>
        <button type="button" onclick="openGrowposDialog('quickStockModal')" class="inline-flex items-center justify-center min-h-11 gap-2 px-4 text-sm font-semibold text-white rounded-md bg-brand-forest hover:bg-brand-forest-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
            <x-icon class="fa-solid fa-plus" /> Tambah stok
        </button>
    </div>
    @if (($expiryAlert ?? 0) > 0)
        <a href="{{ route('inventory.expiry') }}" data-testid="expiry-alert" class="flex items-center justify-between gap-3 p-3 text-sm border rounded-md border-accent-100 bg-accent-100/50 text-accent-700">
            <span><x-icon class="mr-2 fa-solid fa-circle-exclamation" /><strong>{{ $expiryAlert }} batch</strong> sudah atau akan kedaluwarsa dalam 30 hari.</span><span class="font-semibold underline">Lihat</span>
        </a>
    @endif
    <x-reorder-panel :groups="$reorderGroups ?? collect()" />
    <form method="get" action="{{ route('inventory.index') }}" class="flex gap-3">
        <label class="flex-1 text-sm">Cari barang<input type="search" name="search" value="{{ request('search') }}" placeholder="Nama, SKU, atau barcode" class="block w-full mt-2 rounded-md border-border-200"></label>
        <button class="self-end min-h-11 px-4 py-2 border rounded-md">Cari</button>
    </form>
</section>
<div class="px-4 py-8 mx-auto max-w-7xl sm:px-6 lg:px-8">
        <x-page-header split>
            <div>
                <h2 class="text-lg font-bold text-ink-900">Daftar stok barang</h2>
                <p class="font-medium text-ink-500">Pantau ketersediaan barang di gudang Anda.</p>
            </div>
            <div class="flex flex-wrap gap-2">
            @module('goods')
            <a href="{{ route('inventory.expiry') }}" class="inline-flex items-center justify-center min-h-11 px-4 py-2 font-semibold text-sm text-primary-700 transition-colors bg-primary-50 rounded-md hover:bg-primary-100">Kedaluwarsa</a>
            @endmodule
            <a href="{{ route('inventory.history') }}"
                class="inline-flex items-center justify-center min-h-11 px-4 py-2 font-semibold text-sm text-primary-700 transition-colors bg-primary-50 rounded-md hover:bg-primary-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600">
                Riwayat Mutasi
            </a>
            </div>
        </x-page-header>

        <div class="bg-white rounded-[2.5rem] border border-border-200 shadow-sm overflow-x-auto">
            <div class="data-table-frame" role="region" tabindex="0" aria-label="Tabel data. Geser horizontal untuk melihat kolom lainnya."><table class="data-table w-full text-left">
                <thead class="border-b border-border-200 bg-surface-100">
                    <tr>
                        <th class="px-6 py-4 text-xs font-black tracking-widest text-ink-400 uppercase">Produk</th>
                        <th class="px-6 py-4 text-xs font-black tracking-widest text-center text-ink-400 uppercase">
                            Stok Saat Ini</th>
                        <th class="px-6 py-4 text-xs font-black tracking-widest text-center text-ink-400 uppercase">
                            Status</th>
                        <th class="px-6 py-4 text-xs font-black tracking-widest text-right text-ink-400 uppercase">Aksi
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-200">
                    @foreach ($products as $product)
                        <tr class="transition hover:bg-surface-100/50">
                            <td class="px-6 py-4">
                                <p class="text-sm font-bold text-ink-900">{{ $product->product_name }}</p>
                                <p class="text-xs text-ink-400">SKU: {{ $product->sku }}</p>
                                @foreach($product->variants as $variant)
                                    <div class="mt-2 text-sm">{{ $variant->name }}: {{ \App\Support\NumberFormat::quantity($variant->stock) }} {{ $product->base_unit }}
                                        <button type="button" class="app-action-link ml-2 min-h-9 px-3 text-xs" data-product-id="{{ $product->id }}" data-product-name="{{ $product->product_name }} / {{ $variant->name }}" data-variant-id="{{ $variant->id }}" onclick="openModal(this.dataset.productId, this.dataset.productName, this.dataset.variantId)">Ubah stok varian</button>
                                    </div>
                                @endforeach
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span
                                    class="text-lg font-black {{ $product->stock <= $product->min_stock ? 'text-red-600' : 'text-ink-900' }}">
                                    {{ \App\Support\NumberFormat::quantity($product->stock) }} {{ $product->base_unit }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if ($product->stock <= $product->min_stock)
                                    <span
                                        class="px-3 py-1 bg-red-100 text-red-600 rounded-lg text-[10px] font-black uppercase">Stok
                                        Menipis</span>
                                @else
                                    <span
                                        class="px-3 py-1 bg-brand-lime-soft text-primary-600 rounded-lg text-[10px] font-black uppercase">Aman</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <button data-product-id="{{ $product->id }}" data-product-name="{{ $product->product_name }}" onclick="openModal(this.dataset.productId, this.dataset.productName)"
                                    class="app-action-link ml-auto min-h-9 px-3 text-xs">
                                    Sesuaikan stok
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        </div>
        <div class="mt-4">{{ $products->links() }}</div>
    </div>

    <div data-dialog id="quickStockModal" @class(['fixed inset-0 z-50 flex items-center justify-center p-4 bg-brand-forest/50 backdrop-blur-sm', 'hidden' => !old('operation_key')])>
        <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto p-5 bg-white border rounded-xl shadow-xl">
            <div class="flex items-start justify-between gap-4 pb-4 mb-4 border-b">
                <div>
                    <h2 class="text-lg font-semibold text-ink-900">Tambah stok</h2>
                    <p class="mt-1 text-sm text-ink-500">Catat barang masuk untuk produk tanpa varian.</p>
                </div>
                <button type="button" data-dialog-close onclick="closeGrowposDialog('quickStockModal')" aria-label="Tutup" class="inline-flex items-center justify-center w-9 h-9 rounded-md text-ink-500 hover:bg-surface-100">&times;</button>
            </div>
            <form method="post" action="{{ route('inventory.quick') }}" class="grid gap-4 sm:grid-cols-2" x-data="{ saving: false, unit: 'satuan produk', allowFraction: false, updateProduct(event) { const option = event.target.selectedOptions[0]; this.unit = option?.dataset.unit || 'satuan produk'; this.allowFraction = option?.dataset.fraction === '1'; } }" @submit="saving = true">
                @csrf
                <input type="hidden" name="operation_key" value="{{ old('operation_key', (string) \Illuminate\Support\Str::uuid()) }}">
                <label class="text-sm">Barang<select name="product_id" required x-init="updateProduct({target: $el})" @change="updateProduct($event)" class="block w-full mt-2 rounded-md border-border-200"><option value="">Pilih barang</option>@foreach($products as $item)@if($item->variants->isEmpty())<option value="{{ $item->id }}" data-unit="{{ $item->base_unit }}" data-fraction="{{ $item->allow_fraction ? '1' : '0' }}" @selected(old('product_id') == $item->id)>{{ $item->product_name }} · {{ $item->base_unit }}</option>@endif
@endforeach</select></label>
                <label class="text-sm">Jumlah masuk (<span x-text="unit"></span>)<input name="quantity" type="number" :min="allowFraction ? '0.001' : '1'" max="1000000" :step="allowFraction ? '0.001' : '1'" value="{{ old('quantity') }}" required class="block w-full mt-2 rounded-md border-border-200"></label>
                <label class="text-sm">Modal per satuan (opsional)<input name="purchase_price" type="text" data-rupiah-input value="{{ old('purchase_price') }}" class="block w-full mt-2 rounded-md border-border-200"></label>
                <label class="text-sm">Catatan (opsional)<input name="note" maxlength="255" value="{{ old('note') }}" class="block w-full mt-2 rounded-md border-border-200"></label>
                @module('goods')
                <label class="text-sm">Kedaluwarsa (opsional)<input name="expires_at" type="date" value="{{ old('expires_at') }}" class="block w-full mt-2 rounded-md border-border-200"></label>
                <label class="text-sm">Kode batch (opsional)<input name="batch_code" maxlength="60" value="{{ old('batch_code') }}" placeholder="Mis. B2412" class="block w-full mt-2 rounded-md border-border-200"></label>
                @endmodule
                <p class="text-xs text-ink-700 sm:col-span-2">Untuk produk bervarian, gunakan tombol penyesuaian di tabel.</p>
                <div class="flex justify-end gap-2 sm:col-span-2">
                    <button type="button" data-dialog-close onclick="closeGrowposDialog('quickStockModal')" class="h-10 px-4 text-sm font-semibold border rounded-md">Batal</button>
                    <button :disabled="saving" class="min-h-10 px-4 text-sm font-semibold text-white rounded-md bg-brand-forest disabled:opacity-50">Simpan stok</button>
                </div>
            </form>
        </div>
    </div>

    <div data-dialog id="stockModal"
        class="fixed inset-0 z-50 flex items-center justify-center hidden bg-brand-forest/50 backdrop-blur-sm">
        <div class="bg-white rounded-[2.5rem] p-8 w-full max-w-md shadow-2xl">
            <h3 id="modalTitle" class="mb-6 text-xl font-black text-ink-900">Sesuaikan stok</h3>
            <form action="{{ route('inventory.adjust') }}" method="POST">
                @csrf
                <input type="hidden" name="product_id" id="modalProductId">
                <input type="hidden" name="variant_id" id="modalVariantId">

                <div class="space-y-4">
                    <div>
                        <label for="field-type" class="block mb-2 text-xs font-black text-ink-400 uppercase">Tipe Mutasi</label>
                        <select id="field-type" name="type"
                            class="w-full px-4 py-3 font-bold border-border-200 rounded-2xl bg-surface-100 focus:border-primary-500">
                            <option value="stock_in">Stok Masuk (+)</option>
                            <option value="stock_out">Stok Keluar (-)</option>
                            <option value="adjustment">Hitung fisik (jumlah stok akhir)</option>
                        </select>
                    </div>
                    <div>
                        <label for="field-quantity" class="block mb-2 text-xs font-black text-ink-400 uppercase">Jumlah</label>
                        <input id="field-quantity" type="number" name="quantity" step="0.001" required min="0"
                            class="w-full px-4 py-3 font-bold border-border-200 rounded-2xl bg-surface-100 focus:border-primary-500">
                    </div>
                    <div>
                        <label for="field-note" class="block mb-2 text-xs font-black text-ink-400 uppercase">Catatan</label>
                        <textarea id="field-note" name="note" required maxlength="255" class="w-full px-4 py-3 text-sm border-border-200 rounded-2xl bg-surface-100 focus:border-primary-500"
                            placeholder="Contoh: Restock bulanan atau barang rusak"></textarea>
                    </div>
                </div>

                <div class="flex gap-3 mt-8">
                    <button type="button" onclick="closeModal()"
                        class="flex-1 py-4 font-bold text-ink-500 transition bg-surface-100 rounded-2xl hover:bg-border-200">Batal</button>
                    <button type="submit"
                        class="flex-1 py-4 font-black text-white transition bg-brand-forest shadow-lg rounded-2xl shadow-primary-100 hover:bg-primary-600">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id, name, variantId = '') {
            document.getElementById('modalVariantId').value = variantId;
            document.getElementById('modalProductId').value = id;
            document.getElementById('modalTitle').innerText = 'Sesuaikan stok: ' + name;
            openGrowposDialog('stockModal');
        }

        function closeModal() {
            closeGrowposDialog('stockModal');
        }
    </script>
</x-app-layout>
