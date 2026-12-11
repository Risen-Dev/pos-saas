<x-app-layout>
@section('title', 'Tambah katalog')
@php($tenant = auth()->user()->tenant)
<div class="max-w-3xl px-4 py-6 mx-auto sm:px-6">
    <x-page-header>
    <a href="{{ route('products.index') }}" class="text-sm font-semibold text-primary-600">← Kembali ke {{ strtolower($tenant->catalogLabel()) }}</a>
    <h1 class="tracking-[-0.03em] mt-4 text-2xl font-semibold">Tambah {{ strtolower($tenant->catalogLabel()) }}</h1>
    <p class="mt-2 text-sm text-ink-700">Isi nama dan harga jual. Pengaturan lainnya bisa dilengkapi nanti.</p>
    </x-page-header>
    <form method="post" action="{{ route('products.store') }}" enctype="multipart/form-data" novalidate class="mt-6 space-y-5" x-data="{ type: @js(old('type', $tenant->businessType() === 'service' ? 'service' : 'product')), tracked: @js((bool) old('manage_stock', $tenant->businessType() !== 'food' && $tenant->businessType() !== 'service')), newCategory: @js((bool) old('category_name')), saving: false }" @submit="saving = true">
        @csrf
        <section class="p-5 space-y-5 bg-white border rounded-lg border-border-200">
            <div>
                <label for="product-name" class="block text-sm font-semibold">Nama {{ strtolower($tenant->catalogLabel()) }} <span class="text-semantic-danger">(wajib)</span></label>
                <input id="product-name" name="product_name" value="{{ old('product_name') }}" required maxlength="255" @error('product_name') aria-invalid="true" aria-describedby="product-name-error" @enderror class="block w-full mt-2 rounded-md border-border-200" autofocus>
                @error('product_name')<p id="product-name-error" data-inline-error="product_name" class="mt-1 text-sm text-semantic-danger">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="sell-price" class="block text-sm font-semibold">Harga jual (Rp) <span class="text-semantic-danger">(wajib)</span></label>
                <input id="sell-price" name="sell_price" type="text" inputmode="numeric" data-rupiah-input value="{{ old('sell_price') }}" required @error('sell_price') aria-invalid="true" aria-describedby="sell-price-error" @enderror class="block w-full mt-2 rounded-md border-border-200">
                @error('sell_price')<p id="sell-price-error" data-inline-error="sell_price" class="mt-1 text-sm text-semantic-danger">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="category" class="block text-sm font-semibold">Kategori</label>
                <select id="category" name="category_id" :disabled="newCategory" class="w-full mt-2 rounded-md border-border-200">
                    <option value="">Umum</option>
                    @foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach
                </select>
                <label class="flex items-center gap-2 mt-3 text-sm"><input type="checkbox" x-model="newCategory"> Buat kategori baru</label>
                <label x-show="newCategory" x-cloak class="block mt-3 text-sm">Nama kategori baru<input id="category-name" name="category_name" value="{{ old('category_name') }}" :disabled="!newCategory" :required="newCategory" maxlength="100" class="block w-full mt-2 rounded-md border-border-200">@error('category_name')<span id="category-name-error" data-inline-error="category_name" class="block mt-1 text-semantic-danger">{{ $message }}</span>@enderror</label>
            </div>
            @if($tenant->businessType() === 'mixed' || $tenant->hasModule('services'))
                <label class="block text-sm font-semibold">Jenis item<select name="type" x-model="type" class="block w-full mt-2 rounded-md border-border-200">
                    @if($tenant->businessType() === 'mixed' || $tenant->hasModule('goods'))<option value="product">Barang</option>@endif
                    <option value="service">Layanan jasa</option>
                    @module('services')<option value="package">Paket sesi jasa (mis. 10× creambath)</option>@endmodule
                </select></label>
            @else
                <input type="hidden" name="type" x-model="type">
            @endif
            @module('services')
                @php($serviceOptions = \App\Models\Product::where('type', 'service')->orderBy('product_name')->get(['id', 'product_name']))
                <div x-show="type === 'package'" x-cloak class="grid gap-4 sm:grid-cols-2" data-testid="package-fields">
                    <label class="block text-sm font-semibold">Layanan dalam paket<select name="package_service_id" :disabled="type !== 'package'" class="block w-full mt-2 rounded-md border-border-200">
                        @forelse($serviceOptions as $option)<option value="{{ $option->id }}" @selected(old('package_service_id') == $option->id)>{{ $option->product_name }}</option>@empty<option value="">Tambahkan layanan jasa dulu</option>@endforelse
                    </select>@error('package_service_id')<span data-inline-error="package_service_id" class="block mt-1 text-semantic-danger">{{ $message }}</span>@enderror</label>
                    <label class="block text-sm font-semibold">Jumlah sesi<input name="package_sessions" type="number" min="1" max="500" value="{{ old('package_sessions', 10) }}" :disabled="type !== 'package'" class="block w-full mt-2 rounded-md border-border-200"><span class="block mt-1 text-xs font-normal text-ink-700">Harga jual di atas adalah harga satu paket. Sisa sesi tersimpan di data pelanggan.</span>@error('package_sessions')<span data-inline-error="package_sessions" class="block mt-1 text-semantic-danger">{{ $message }}</span>@enderror</label>
                </div>
                <div x-show="type === 'service'" x-cloak class="grid gap-4 sm:grid-cols-2" data-testid="service-fields">
                    <label class="block text-sm font-semibold">Durasi layanan (menit)<input name="duration_minutes" type="number" min="5" max="1440" step="5" value="{{ old('duration_minutes') }}" :disabled="type !== 'service'" placeholder="Mis. 45" class="block w-full mt-2 rounded-md border-border-200"><span class="block mt-1 text-xs font-normal text-ink-700">Dipakai untuk jam selesai di daftar booking.</span>@error('duration_minutes')<span data-inline-error="duration_minutes" class="block mt-1 text-semantic-danger">{{ $message }}</span>@enderror</label>
                    <label class="block text-sm font-semibold">Komisi petugas (%)<input name="commission_percent" type="number" min="0" max="100" step="0.5" value="{{ old('commission_percent') }}" :disabled="type !== 'service'" placeholder="Ikuti komisi petugas" class="block w-full mt-2 rounded-md border-border-200"><span class="block mt-1 text-xs font-normal text-ink-700">Kosongkan untuk memakai persen komisi masing-masing petugas.</span>@error('commission_percent')<span data-inline-error="commission_percent" class="block mt-1 text-semantic-danger">{{ $message }}</span>@enderror</label>
                </div>
            @endmodule
            <div x-show="type === 'product'">
                <label class="flex items-center gap-3 text-sm font-semibold"><input type="checkbox" name="manage_stock" value="1" x-model="tracked" :disabled="type !== 'product'"> Gunakan stok</label>
                <label x-show="tracked" class="block mt-4 text-sm">Stok awal<input name="stock" type="number" min="0" max="1000000" step="0.001" value="{{ old('stock', 0) }}" :disabled="type !== 'product' || !tracked" class="block w-full mt-2 rounded-md border-border-200"></label>
            </div>
        </section>
        @module('wholesale')
            <div x-show="type === 'product'">@include('products.partials.retail')</div>
        @endmodule
        <details class="p-5 bg-white border rounded-lg border-border-200" @if($errors->hasAny(['cost_price', 'sku', 'barcode', 'min_stock', 'image', 'units', 'price_tiers', 'base_unit', 'allow_fraction']) || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'units.') || str_starts_with($key, 'price_tiers.'))) open @endif>
            <summary class="text-sm font-semibold cursor-pointer">Pengaturan lanjutan · modal, kode, foto{{ $tenant->hasModule('wholesale') ? '' : ' & satuan' }}</summary>
            <div class="mt-5 space-y-5">
                <label class="block text-sm">Harga modal per satuan dasar (Rp)<input name="cost_price" type="text" data-rupiah-input value="{{ old('cost_price', 0) }}" class="block w-full mt-2 rounded-md border-border-200"></label>
                <label class="block text-sm">Kode SKU (otomatis jika kosong)<input name="sku" value="{{ old('sku') }}" maxlength="255" class="block w-full mt-2 rounded-md border-border-200"></label>
                <label class="block text-sm">Barcode (opsional)<input name="barcode" value="{{ old('barcode') }}" maxlength="100" class="block w-full mt-2 rounded-md border-border-200"></label>
                <label x-show="type === 'product' && tracked" class="block text-sm">Peringatan stok minimum<input name="min_stock" type="number" min="0" step="0.001" value="{{ old('min_stock', 0) }}" class="block w-full mt-2 rounded-md border-border-200"></label>
                <label class="block text-sm">Foto (opsional)<input name="image" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full mt-2"><span class="text-xs text-ink-700">JPG, PNG, atau WebP, maksimal 2 MB.</span></label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))> Aktifkan di kasir</label>
                @if($tenant->hasModule('food'))<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="requires_preparation" value="1" @checked(old('requires_preparation', true))> Kirim ke antrean dapur</label>@endif
                @unless($tenant->hasModule('wholesale'))
                    @include('products.partials.retail')
                @endunless
            </div>
        </details>
        <div class="flex flex-wrap gap-3"><button :disabled="saving" class="min-h-11 px-5 py-3 font-semibold text-white rounded-md bg-brand-forest disabled:opacity-50">Simpan katalog</button><a href="{{ route('products.index') }}" class="min-h-11 px-5 py-3 text-sm">Batal</a></div>
    </form>
</div>
</x-app-layout>
