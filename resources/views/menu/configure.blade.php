<x-app-layout>
@section('title', 'Varian & pilihan')
<div class="[max-width:1280px] [margin:auto] p-7 [color:#18372d] max-[701px]:[padding:20px_16px]"><x-page-header>
<div class="[font-size:11px] font-bold [letter-spacing:0.14em] uppercase [color:#647c72]">PENGATURAN KATALOG</div><h1 class="[font-size:clamp(24px,_3vw,_34px)] font-bold [letter-spacing:-0.04em] [line-height:1.2] [margin:8px_0]">Pilihan produk dan layanan.</h1><p class="[color:#65796f] [font-size:13px] [line-height:1.6]">Varian memakai harga dan stoknya sendiri. Topping menambah harga. Resep dasar dipakai untuk setiap porsi, termasuk varian; gunakan satuan kecil seperti gram atau ml.</p>
<div class="flex gap-3 items-center flex-wrap mt-4"><a href="{{ route('products.create') }}" class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px] ![background:#17694d] !text-white ![border-color:#17694d] hover:![background:#12523d]">Tambah item</a>@if(auth()->user()->tenant->hasBusinessModule('food'))<a href="{{ route('materials.index') }}" class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px]">Kelola bahan baku</a>@endif<a href="{{ route('getting-started') }}" class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px]">Impor / ekspor item</a></div>
</x-page-header>
<form method="get" class="flex flex-wrap items-end gap-3 p-4 mt-6 bg-white border rounded-lg border-border-200">
    <label class="configure-field">Cari item<input name="search" value="{{ $search }}" maxlength="100" placeholder="Nama item"></label>
    <button class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px]">Cari</button>
    @if($search !== '')<a class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px]" href="{{ route('menu.configure') }}">Semua item</a>@endif
</form>
@forelse($products as $product)
<details class="bg-white [border:1px_solid_#e1e9e4] rounded-lg [padding:22px] [box-shadow:0_2px_5px_#17392c03] max-[701px]:[padding:18px] mt-6"><summary class="cursor-pointer"><strong>{{ $product->product_name }}</strong><span class="[color:#65796f] [font-size:13px] [line-height:1.6] ml-3">Rp {{ number_format($product->sell_price,0,',','.') }} · {{ $product->variants->count() }} varian · {{ $product->addons->count() }} topping</span></summary>
<div class="grid [gap:18px] mt-5 [grid-template-columns:repeat(auto-fit,minmax(215px,1fr))]">
@foreach(['variant' => ['Varian / ukuran', $product->variants], 'addon' => ['Topping / tambahan', $product->addons], 'recipe' => ['Resep per porsi', $product->materials]] as $kind => [$label,$entries])
@continue($kind === 'recipe' && !auth()->user()->tenant->hasBusinessModule('food'))
<section x-data="{ modalOpen: false }"><h2 class="font-semibold">{{ $label }}</h2><div class="configure-table-wrap"><table class="configure-table">
<thead>
    <tr>
        <th>{{ $kind === 'recipe' ? 'Bahan' : 'Nama' }}</th>
        @if($kind === 'recipe')
            <th>Takaran</th>
        @else
            <th>Harga</th>
            @if($kind === 'variant')
                <th>Stok</th>
            @endif
        @endif
        <th>Aksi</th>
    </tr>
</thead>
<tbody>
    @forelse($entries as $entry)
        <tr>
            <td class="configure-table-name">{{ $entry->name }}</td>
            @if($kind === 'recipe')
                <td>{{ \App\Support\NumberFormat::quantity($entry->pivot->quantity) }} {{ $entry->unit }}</td>
            @else
                <td>Rp {{ number_format($entry->price,0,',','.') }}</td>
                @if($kind === 'variant')
                    <td>{{ number_format($entry->stock,0,',','.') }}</td>
                @endif
            @endif
            <td>
                <form action="{{ route('menu.configure.destroy', $product) }}" method="post">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="kind" value="{{ $kind }}">
                    <input type="hidden" name="id" value="{{ $entry->id }}">
                    <button class="configure-delete-button" aria-label="Hapus {{ $entry->name }}">Hapus</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td class="configure-table-empty" colspan="{{ $kind === 'variant' ? 4 : 3 }}">Belum ada {{ $kind === 'recipe' ? 'bahan resep' : ($kind === 'addon' ? 'topping' : 'varian') }}.</td></tr>
    @endforelse
</tbody>
</table></div>
<button type="button" x-ref="modalTrigger" @click="modalOpen = true" :aria-expanded="modalOpen.toString()" aria-haspopup="dialog" class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_14px] mt-3 [border:1px_solid_#dce5de] rounded-lg bg-[#f7faf8] [color:#17694d] [font-size:13px] font-semibold hover:bg-[#eef6f1] focus-visible:outline focus-visible:outline-3 focus-visible:outline-[#90b9a5] focus-visible:[outline-offset:2px]"><span aria-hidden="true">+</span>{{ $kind === 'variant' ? 'Tambah varian' : ($kind === 'addon' ? 'Tambah topping' : 'Tambah bahan') }}</button>
<template x-teleport="body"><div x-show="modalOpen" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click.self="modalOpen = false" @keydown.escape.window="modalOpen = false" @keydown.tab.prevent="const items = [...$el.querySelectorAll('button:not([disabled]), input:not([disabled]), select:not([disabled])')]; const index = items.indexOf(document.activeElement); items[$event.shiftKey ? (index <= 0 ? items.length - 1 : index - 1) : (index === items.length - 1 ? 0 : index + 1)]?.focus()" x-init="$watch('modalOpen', open => { document.body.classList.toggle('overflow-y-hidden', open); document.getElementById('app-shell')?.toggleAttribute('inert', open); document.getElementById('main-content')?.classList.toggle('overflow-hidden', open); if (open) $nextTick(() => $refs.firstField?.focus()); else $nextTick(() => $refs.modalTrigger?.focus()) })" class="configure-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="configure-modal-title-{{ $product->id }}-{{ $kind }}">
    <section x-show="modalOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0 scale-100" x-transition:leave-end="opacity-0 translate-y-2 scale-95" class="configure-modal-panel" @click.stop>
        <header class="configure-modal-header"><div><h2 id="configure-modal-title-{{ $product->id }}-{{ $kind }}">{{ $kind === 'variant' ? 'Tambah varian' : ($kind === 'addon' ? 'Tambah topping' : 'Tambah bahan resep') }}</h2><p>{{ $product->product_name }}</p></div><button type="button" @click="modalOpen = false" class="configure-modal-close" aria-label="Tutup">×</button></header>
        <form action="{{ route('menu.configure.store', $product) }}" method="post" class="configure-modal-form" @submit="$el.querySelectorAll('[data-rupiah-input]').forEach(input => input.value = input.value.replace(/\D/g, ''))">@csrf<input type="hidden" name="kind" value="{{ $kind }}">
            @if($kind === 'recipe')
                <label class="configure-field">Bahan<select x-ref="firstField" name="material_id" required><option value="">Pilih bahan</option>@foreach($materials as $material)<option value="{{ $material->id }}">{{ $material->name }} ({{ $material->unit }})</option>@endforeach</select></label>
                <label class="configure-field">Jumlah per porsi<input type="number" min="1" name="quantity" placeholder="Mis. 150" required></label>
            @else
                <label class="configure-field">Nama<input x-ref="firstField" name="name" placeholder="{{ $kind === 'variant' ? 'Mis. Large' : 'Mis. Extra shot' }}" maxlength="100" required></label>
                <label class="configure-field">{{ $kind === 'variant' ? 'Harga jual (Rp)' : 'Tambahan harga (Rp)' }}<input type="text" inputmode="numeric" data-rupiah-input @input="$el.value = $el.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')" name="price" placeholder="Mis. 18.000" required></label>
                <label class="configure-field">{{ $kind === 'variant' ? 'Stok' : 'Modal tambahan (Rp), opsional' }}<input type="{{ $kind === 'variant' ? 'number' : 'text' }}" @if($kind !== 'variant') data-rupiah-input inputmode="numeric" @input="$el.value = $el.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')" @endif name="{{ $kind === 'variant' ? 'stock' : 'cost' }}" min="0" placeholder="{{ $kind === 'variant' ? '0' : 'Mis. 5.000' }}"></label>
            @endif
            <footer class="configure-modal-actions"><button type="button" @click="modalOpen = false" class="configure-button-secondary">Batal</button><button type="submit" class="configure-button-primary">{{ $kind === 'recipe' ? 'Simpan resep' : 'Simpan pilihan' }}</button></footer>
        </form>
    </section>
</div></template></section>
@endforeach
</div><a class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px] mt-5" href="{{ route('products.edit',$product) }}">Edit harga, modal & pelacakan stok</a></details>
@empty<div class="text-center [color:#75867b] [font-size:13px] bg-white [border:1px_solid_#e1e9e4] rounded-lg [padding:22px] [box-shadow:0_2px_5px_#17392c03] max-[701px]:[padding:18px] mt-6">Belum ada item. Tambahkan item terlebih dahulu.</div>@endforelse
<div class="mt-6">{{ $products->links() }}</div>
</div></x-app-layout>
