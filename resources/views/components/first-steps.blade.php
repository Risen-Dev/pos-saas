@props(['hasMenu' => false, 'guide' => false])
@php
    $catalog = strtolower(auth()->user()->tenant?->catalogLabel() ?? 'Produk');
    $btnPrimary = 'inline-flex items-center justify-center gap-2 min-h-11 px-4 rounded-md bg-brand-lime text-brand-forest text-sm font-semibold hover:bg-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-lime';
    $btnGhost = 'inline-flex items-center justify-center gap-2 min-h-11 px-4 rounded-md border border-white/20 text-white text-sm font-semibold hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-lime';
@endphp
<section data-motion-item data-testid="first-steps" aria-labelledby="first-steps-title" class="p-6 text-white rounded-2xl bg-brand-forest sm:p-7">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-semibold text-brand-lime">Langkah pertama</p>
            <h2 id="first-steps-title" class="mt-1 text-xl font-semibold tracking-[-0.02em] sm:text-2xl">Tambah {{ $catalog }}, lalu buka kasir.</h2>
            <p class="mt-1 text-sm text-white/70">Dua langkah ini cukup untuk transaksi pertama. Pengaturan lain bisa menyusul.</p>
        </div>
        @if ($guide)
            <a href="{{ route('getting-started') }}" data-turbo-frame="app-content" class="text-sm font-semibold underline text-white/80 underline-offset-4 hover:text-white">Panduan lengkap</a>
        @endif
    </div>
    <ol class="grid gap-3 mt-5 md:grid-cols-2">
        <li class="flex gap-4 p-4 border rounded-xl border-white/10 bg-white/5">
            <span @class(['grid w-8 h-8 text-sm font-bold rounded-full place-items-center shrink-0', 'bg-brand-lime text-brand-forest' => true])>
                @if ($hasMenu)<x-icon class="fa-solid fa-check" /><span class="sr-only">Selesai</span>@else 1 @endif
            </span>
            <div class="flex-1 min-w-0">
                <h3 class="font-semibold">Tambah {{ $catalog }}</h3>
                <p class="mt-1 text-sm text-white/70">{{ $hasMenu ? ucfirst($catalog) . ' sudah ada di kasir.' : 'Cukup nama dan harga. Stok dan foto boleh diisi nanti.' }}</p>
                <a href="{{ route($hasMenu ? 'products.index' : 'products.create') }}" data-turbo-frame="app-content" class="mt-3 {{ $hasMenu ? $btnGhost : $btnPrimary }}">{{ $hasMenu ? 'Lihat ' . $catalog : 'Tambah ' . $catalog }}</a>
            </div>
        </li>
        <li class="flex gap-4 p-4 border rounded-xl border-white/10 bg-white/5">
            <span @class(['grid w-8 h-8 text-sm font-bold rounded-full place-items-center shrink-0', 'bg-brand-lime text-brand-forest' => $hasMenu, 'bg-white/10 text-white' => !$hasMenu])>2</span>
            <div class="flex-1 min-w-0">
                <h3 class="font-semibold">Buka kasir</h3>
                <p class="mt-1 text-sm text-white/70">Isi uang awal laci (boleh 0), lalu catat penjualan pertama.</p>
                <a href="{{ route('pos.index') }}" data-turbo-frame="_top" class="mt-3 {{ $hasMenu ? $btnPrimary : $btnGhost }}">Buka kasir <x-icon class="fa-solid fa-arrow-right" /></a>
            </div>
        </li>
    </ol>
</section>
