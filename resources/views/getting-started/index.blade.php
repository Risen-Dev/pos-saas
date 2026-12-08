<x-app-layout>
@section('title', 'Mulai berjualan')
@php($tenant = auth()->user()->tenant)
<div class="[max-width:1280px] [margin:auto] p-7 [color:#18372d] max-[701px]:[padding:20px_16px]">
    <x-page-header split>
        <div>
            <div class="[font-size:11px] font-bold [letter-spacing:0.14em] uppercase [color:#647c72]">SELAMAT DATANG DI GROWPOS</div>
            <h1 class="[font-size:clamp(24px,_3vw,_34px)] font-bold [letter-spacing:-0.04em] [line-height:1.2] [margin:8px_0]">Dari katalog pertama,<br>ke pelanggan pertama.</h1>
            <p class="[color:#65796f] [font-size:13px] [line-height:1.6]">Siapkan {{ $tenant->name }} sesuai kebutuhan {{ \App\Support\BusinessProfile::TYPES[$tenant->businessType()] }}.</p>
        </div>
        @if(auth()->user()->role === 'admin')<a class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px]" href="{{ route('business.edit') }}">Atur jenis usaha & fitur</a>@endif
    </x-page-header>
    @if(!$tenant->currentPlan())<div class="[padding:13px_16px] rounded-md [background:#fff6df] [color:#81591c] [font-size:13px] [line-height:1.6] mt-6">Pilih paket untuk mengaktifkan katalog dan transaksi. <a class="app-action-link min-h-9 px-3 text-xs" href="{{ route('billing.index') }}">Lihat paket →</a></div>@endif
    @if($tenant->currentPlan())
        @if(!$hasMenu)
            <section role="status" class="flex flex-wrap items-center justify-between gap-3 p-4 mt-6 border rounded-lg bg-primary-50 border-primary-100">
                <div><p class="font-semibold text-primary-900">Langkah berikutnya: tambahkan item pertama.</p><p class="mt-1 text-sm text-ink-700">Isi nama dan harga untuk mulai menjual. Pengaturan lain bisa dilengkapi nanti.</p></div>
                <a href="{{ route('products.create') }}" class="inline-flex items-center justify-center min-h-11 px-4 rounded-md bg-primary-600 text-white text-sm font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-900">Tambah item</a>
            </section>
        @elseif(!$hasShift)
            <section role="status" class="flex flex-wrap items-center justify-between gap-3 p-4 mt-6 border rounded-lg bg-primary-50 border-primary-100">
                <div><p class="font-semibold text-primary-900">Katalog siap. Buka kasir untuk memulai shift.</p><p class="mt-1 text-sm text-ink-700">Catat uang awal di laci, atau isi 0 jika tidak ada.</p></div>
                <a href="{{ route('pos.index') }}" class="inline-flex items-center justify-center min-h-11 px-4 rounded-md bg-primary-600 text-white text-sm font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-900">Buka kasir</a>
            </section>
        @elseif(!$hasSale)
            <section role="status" class="flex flex-wrap items-center justify-between gap-3 p-4 mt-6 border rounded-lg bg-primary-50 border-primary-100">
                <div><p class="font-semibold text-primary-900">Siap mencoba transaksi pertama?</p><p class="mt-1 text-sm text-ink-700">Pilih item di kasir, periksa total, lalu pilih cara pembayaran.</p></div>
                <a href="{{ route('pos.index') }}" class="inline-flex items-center justify-center min-h-11 px-4 rounded-md bg-primary-600 text-white text-sm font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-900">Mulai transaksi</a>
            </section>
        @endif
    @endif
    <div class="grid [gap:18px] mt-6 [grid-template-columns:repeat(auto-fit,minmax(230px,1fr))]" data-motion-stagger>
        @foreach([[$tenant->catalogLabel(), 'Tambahkan barang atau layanan beserta harga yang benar.', $hasMenu, route('products.create'), 'Isi katalog'], ['Mulai jualan', 'Isi uang awal laci. Jika tidak ada uang awal, isi 0.', $hasShift, route('pos.index'), 'Buka kasir'], ['Transaksi pertama', 'Pilih barang atau jasa, terima pembayaran, lalu cetak struk.', $hasSale, route('pos.index'), 'Mulai transaksi']] as $step)
        <div class="bg-white [border:1px_solid_#e1e9e4] rounded-lg [padding:22px] [box-shadow:0_2px_5px_#17392c03] max-[701px]:[padding:18px] flex [gap:15px] [align-items:flex-start]"><div class="w-9 h-9 grid place-items-center rounded-full [background:#edf5ee] [color:#17694d] font-bold shrink-0">@if($step[2])<x-icon class="fa-solid fa-check" />@else{{ $loop->iteration }}@endif</div><div><h2 class="font-semibold">{{ $step[0] }}</h2><p class="[color:#65796f] [font-size:13px] [line-height:1.6] mt-2">{{ $step[1] }}</p><a class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px] mt-4" href="{{ $step[3] }}">{{ $step[4] }} →</a></div></div>
        @endforeach
    </div>
    @if(auth()->user()->role === 'admin')
    <div class="grid [gap:18px] [grid-template-columns:1.5fr_1fr] max-[1001px]:[grid-template-columns:1fr] mt-6">
        <section class="bg-white [border:1px_solid_#e1e9e4] rounded-lg [padding:22px] [box-shadow:0_2px_5px_#17392c03] max-[701px]:[padding:18px]">
            <h2 class="font-semibold text-lg">Pindahkan katalog dalam satu file.</h2>
            <p class="[color:#65796f] [font-size:13px] [line-height:1.6] mt-2">Excel atau CSV, maksimal 500 baris. Kolom type: product untuk barang, service untuk jasa. Jasa tidak memotong stok. Template lama enam kolom tetap diterima sebagai barang.</p>
            <div class="flex gap-3 items-center flex-wrap mt-4"><a class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px]" href="{{ route('menu.template') }}">Unduh template</a><a class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px]" href="{{ route('menu.export') }}">Ekspor katalog</a></div>
            <form action="{{ route('getting-started.import') }}" method="post" enctype="multipart/form-data" novalidate class="mt-4" x-data="{ importing: false }" @submit="importing=true">@csrf<label class="block [font-size:12px] font-semibold [color:#536b5e] [&_input]:block [&_input]:w-full [&_input]:[margin-top:7px] [&_input]:[border:1px_solid_#dce5de] [&_input]:[border-radius:9px] [&_input]:[padding:11px] [&_input]:bg-white [&_input]:[font-size:14px] [&_input]:[color:#18372d] [&_input]:min-h-11 [&_select]:block [&_select]:w-full [&_select]:[margin-top:7px] [&_select]:[border:1px_solid_#dce5de] [&_select]:[border-radius:9px] [&_select]:[padding:11px] [&_select]:bg-white [&_select]:[font-size:14px] [&_select]:[color:#18372d] [&_select]:min-h-11 [&_textarea]:block [&_textarea]:w-full [&_textarea]:[margin-top:7px] [&_textarea]:[border:1px_solid_#dce5de] [&_textarea]:[border-radius:9px] [&_textarea]:[padding:11px] [&_textarea]:bg-white [&_textarea]:[font-size:14px] [&_textarea]:[color:#18372d] [&_textarea]:min-h-11">File katalog (Excel atau CSV, maksimal 500 baris)<input id="catalog-file" type="file" name="file" accept=".xlsx,.csv" required></label><button :disabled="importing" class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px] ![background:#17694d] !text-white ![border-color:#17694d] hover:![background:#12523d] mt-4" x-text="importing ? 'Mengimpor katalog…' : 'Impor katalog'">Impor katalog</button></form>
        </section>
        <section x-data="{ sampleDialog: false }" class="bg-white [border:1px_solid_#e1e9e4] rounded-lg [padding:22px] [box-shadow:0_2px_5px_#17392c03] max-[701px]:[padding:18px]">
            <h2 class="font-semibold text-lg">Contoh sesuai jenis usahamu</h2>
            <p class="[color:#65796f] [font-size:13px] [line-height:1.6] mt-2">{{ implode(', ', array_column(\App\Support\BusinessProfile::samples($tenant->businessType()), 'name')) }}. Contoh menjadi katalog sungguhan; sesuaikan harga, modal, dan stok sebelum menjual.</p>
            @if(!$hasMenu)
                <button type="button" @click="sampleDialog=true" class="inline-flex items-center justify-center gap-2 min-h-11 mt-4 px-4 rounded-md border border-border-200 bg-white text-sm font-semibold text-primary-700 hover:bg-primary-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">Tinjau contoh katalog</button>
                <div data-dialog x-show="sampleDialog" x-cloak
                    x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                    @click.self="sampleDialog=false" class="fixed inset-0 z-[100] grid place-items-center bg-black/40 p-4">
                    <section class="w-full max-w-lg rounded-xl bg-white p-6 shadow-lg">
                        <h2 class="text-lg font-bold text-ink-900">Tambahkan contoh ke katalog?</h2>
                        <p class="mt-2 text-sm leading-relaxed text-ink-700">GrowPOS akan membuat item sungguhan yang muncul di kasir. Periksa nama dan harga berikut, lalu sesuaikan sebelum menerima penjualan.</p>
                        <ul class="mt-4 space-y-2 rounded-lg bg-surface-100 p-4 text-sm text-ink-900">
                            @foreach(\App\Support\BusinessProfile::samples($tenant->businessType()) as $sample)
                                <li class="flex justify-between gap-4"><span>{{ $sample['name'] }}</span><span class="shrink-0 font-semibold">Rp {{ number_format($sample['price'], 0, ',', '.') }}</span></li>
                            @endforeach
                        </ul>
                        <div class="mt-5 flex flex-wrap justify-end gap-3">
                            <button type="button" data-dialog-close @click="sampleDialog=false" class="inline-flex min-h-11 items-center justify-center rounded-md border border-border-200 px-4 text-sm font-semibold text-ink-700">Kembali</button>
                            <form method="post" action="{{ route('getting-started.sample') }}">@csrf<button class="inline-flex min-h-11 items-center justify-center rounded-md bg-primary-600 px-4 text-sm font-semibold text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-900">Tambahkan ke katalog</button></form>
                        </div>
                    </section>
                </div>
            @else<p class="inline-block [padding:5px_10px] rounded-full [background:#edf5ee] [color:#356649] [font-size:11px] font-semibold mt-4">Katalog sudah terisi</p>@endif
            <a class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px] mt-4" href="{{ route('menu.configure') }}">{{ $tenant->hasBusinessModule('food') ? 'Varian, tambahan & resep' : 'Varian & pilihan' }} →</a>
        </section>
    </div>
    @endif
    <a class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white [color:#234a3b] [font-size:13px] font-semibold cursor-pointer hover:[background:#f1f7f3] disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px] mt-6" href="{{ route('help') }}">Panduan operasional →</a>
</div>
</x-app-layout>
