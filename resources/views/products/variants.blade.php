<x-app-layout>
    @section('title', 'Varian ' . $product->product_name)

    <div class="px-4 py-6 mx-auto md:px-6 lg:px-8 max-w-desktop">
        <x-page-header>
            <a href="{{ route('products.edit', $product) }}" class="inline-flex items-center gap-2 mb-2 text-xs font-semibold text-primary-600 hover:text-primary-700">
                <x-icon class="text-xs fa-solid fa-arrow-left" /><span>Kembali ke produk</span>
            </a>
            <h1 class="tracking-[-0.03em] font-heading font-semibold text-2xl md:text-[28px] text-ink-900 leading-tight">Varian ukuran & warna</h1>
            <p class="mt-1 text-sm text-ink-700">{{ $product->product_name }} · setiap kotak punya stok dan harga sendiri. Kasir memilih varian saat menambah barang.</p>
        </x-page-header>

        <form method="post" action="{{ route('products.variant-matrix.generate', $product) }}" class="p-5 mt-6 border rounded-xl bg-surface-0 border-border-200" data-testid="variant-generate">
            @csrf
            <h2 class="text-base font-semibold text-ink-900">Buat kombinasi</h2>
            <p class="mt-1 text-sm text-ink-700">Pisahkan dengan koma. Kombinasi yang sudah ada tidak dibuat ulang.</p>
            <div class="grid gap-3 mt-4 md:grid-cols-[2fr_2fr_1fr_1fr_auto] md:items-end">
                <label class="text-sm font-semibold text-ink-900">Ukuran<input name="sizes" value="{{ old('sizes') }}" maxlength="300" placeholder="S, M, L, XL" class="block w-full mt-1 rounded-md min-h-11 border-border-200"></label>
                <label class="text-sm font-semibold text-ink-900">Warna<input name="colors" value="{{ old('colors') }}" maxlength="300" placeholder="Hitam, Putih, Navy" class="block w-full mt-1 rounded-md min-h-11 border-border-200"></label>
                <label class="text-sm font-semibold text-ink-900">Harga (Rp)<input type="number" name="price" min="0" value="{{ old('price', (int) $product->sell_price) }}" class="block w-full mt-1 rounded-md min-h-11 border-border-200"></label>
                <label class="text-sm font-semibold text-ink-900">Stok awal<input type="number" name="stock" min="0" value="{{ old('stock', 0) }}" class="block w-full mt-1 rounded-md min-h-11 border-border-200"></label>
                <button class="px-5 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover">Buat varian</button>
            </div>
            @error('sizes')<p class="mt-2 text-sm text-semantic-danger">{{ $message }}</p>@enderror
        </form>

        @if ($variants->isEmpty())
            <div class="p-10 mt-6 text-center border border-dashed rounded-xl border-border-200 bg-surface-0">
                <p class="font-semibold text-ink-900">Belum ada varian.</p>
                <p class="mt-1 text-sm text-ink-700">Contoh: ukuran "S, M, L" dan warna "Hitam, Putih" menghasilkan 6 varian.</p>
            </div>
        @else
            @php($rows = $sizes->isEmpty() ? collect([null]) : $sizes)
            @php($cols = $colors->isEmpty() ? collect([null]) : $colors)
            <form method="post" action="{{ route('products.variant-matrix.update', $product) }}" class="mt-6">
                @csrf @method('PATCH')
                @if ($grid->isNotEmpty())
                    <div class="overflow-x-auto border rounded-xl bg-surface-0 border-border-200">
                        <table class="min-w-full text-sm" data-testid="variant-matrix">
                            <thead class="bg-surface-100">
                                <tr>
                                    <th class="px-4 py-3 text-xs font-semibold text-left text-ink-700">Ukuran \ Warna</th>
                                    @foreach ($cols as $color)<th class="px-4 py-3 text-xs font-semibold text-left text-ink-700">{{ $color ?? 'Stok' }}</th>@endforeach
                                    <th class="px-4 py-3 text-xs font-semibold text-right text-ink-700">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-200">
                                @foreach ($rows as $size)
                                    <tr>
                                        <th class="px-4 py-3 font-semibold text-left text-ink-900">{{ $size ?? '—' }}</th>
                                        @php($rowTotal = 0)
                                        @foreach ($cols as $color)
                                            @php($cell = $grid->get(($size ?? '').'|'.($color ?? '')))
                                            <td class="px-3 py-2 align-top">
                                                @if ($cell)
                                                    @php($rowTotal += (float) $cell->stock)
                                                    <div @class(['p-2 border rounded-lg min-w-[132px]', 'border-semantic-danger/40 bg-red-50' => (float) $cell->stock <= 0, 'border-border-200' => (float) $cell->stock > 0])>
                                                        <label class="block text-[11px] font-semibold text-ink-700">Stok<input type="number" min="0" name="stock[{{ $cell->id }}]" value="{{ (int) $cell->stock }}" aria-label="Stok {{ $cell->name }}" class="block w-full mt-0.5 text-sm rounded-md tabular-nums min-h-9 border-border-200"></label>
                                                        <label class="block mt-1 text-[11px] font-semibold text-ink-700">Harga<input type="number" min="0" name="price[{{ $cell->id }}]" value="{{ (int) $cell->price }}" aria-label="Harga {{ $cell->name }}" class="block w-full mt-0.5 text-sm rounded-md tabular-nums min-h-9 border-border-200"></label>
                                                    </div>
                                                @else
                                                    <span class="text-xs text-ink-500">—</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="px-4 py-3 font-semibold text-right tabular-nums text-ink-900">{{ \App\Support\NumberFormat::quantity($rowTotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($others->isNotEmpty())
                    <div class="p-5 mt-4 border rounded-xl bg-surface-0 border-border-200">
                        <h2 class="text-sm font-semibold text-ink-900">Varian lain</h2>
                        <div class="grid gap-3 mt-3 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($others as $variant)
                                <div class="p-3 border rounded-lg border-border-200">
                                    <p class="text-sm font-semibold text-ink-900">{{ $variant->name }}</p>
                                    <div class="grid grid-cols-2 gap-2 mt-2">
                                        <label class="text-[11px] font-semibold text-ink-700">Stok<input type="number" min="0" name="stock[{{ $variant->id }}]" value="{{ (int) $variant->stock }}" class="block w-full mt-0.5 text-sm rounded-md min-h-9 border-border-200"></label>
                                        <label class="text-[11px] font-semibold text-ink-700">Harga<input type="number" min="0" name="price[{{ $variant->id }}]" value="{{ (int) $variant->price }}" class="block w-full mt-0.5 text-sm rounded-md min-h-9 border-border-200"></label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-3 mt-4">
                    <p class="text-sm text-ink-700">Total stok semua varian: <strong class="tabular-nums text-ink-900">{{ \App\Support\NumberFormat::quantity($variants->sum('stock')) }}</strong>. Perubahan stok tercatat di Riwayat stok.</p>
                    <button class="px-5 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover">Simpan stok & harga</button>
                </div>
            </form>

            <details class="mt-6 border rounded-xl bg-surface-0 border-border-200">
                <summary class="p-4 text-sm font-semibold cursor-pointer text-ink-900">Hapus varian</summary>
                <div class="flex flex-wrap gap-2 px-4 pb-4">
                    @foreach ($variants as $variant)
                        <form method="post" action="{{ route('products.variant-matrix.destroy', [$product, $variant]) }}">@csrf @method('DELETE')
                            <button class="inline-flex items-center gap-2 px-3 text-xs font-semibold border rounded-md min-h-9 border-border-200 text-ink-700 hover:text-semantic-danger hover:border-semantic-danger">{{ $variant->name }}<x-icon class="fa-solid fa-trash-can" /></button>
                        </form>
                    @endforeach
                </div>
                @error('variant')<p class="px-4 pb-4 text-sm text-semantic-danger">{{ $message }}</p>@enderror
            </details>
        @endif
    </div>
</x-app-layout>
