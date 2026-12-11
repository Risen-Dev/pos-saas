@php
    $types = [
        [
            'icon' => 'fa-tags', 'name' => 'Retail', 'who' => 'Butik, toko sepatu, aksesori',
            'span' => 'lg:col-span-2',
            'features' => [
                'Varian ukuran dan warna dalam satu produk, stoknya terpisah per varian.',
                'Tukar barang: retur dari transaksi lama, lalu pilih barang penggantinya di kasir.',
                'Scan barcode di kasir dan cetak label harga.',
            ],
        ],
        [
            'icon' => 'fa-basket-shopping', 'name' => 'Kelontong', 'who' => 'Warung, toko sembako, minimarket',
            'span' => 'lg:col-span-2',
            'features' => [
                'Catat tanggal kedaluwarsa per batch dan lihat yang hampir lewat.',
                'Harga reseller per pelanggan, jual per pcs, pak, atau dus.',
                'Batas bon per pelanggan dengan tanggal jatuh tempo.',
            ],
        ],
        [
            'icon' => 'fa-utensils', 'name' => 'Kuliner', 'who' => 'Kafe, warung makan, restoran',
            'span' => 'lg:col-span-2',
            'features' => [
                'Papan meja per area: terisi atau kosong terlihat sekilas.',
                'Pisah tagihan, boleh bayar dengan metode berbeda, plus service charge otomatis.',
                'Tiket pesanan langsung ke dapur.',
            ],
        ],
        [
            'icon' => 'fa-calendar-check', 'name' => 'Jasa', 'who' => 'Salon, barbershop, bengkel, laundry',
            'span' => 'lg:col-span-3',
            'features' => [
                'Booking dengan jam dan petugas yang dipilih.',
                'Komisi petugas dihitung otomatis dari setiap layanan.',
                'Paket sesi: pelanggan bayar di muka, sesi dipakai satu per satu.',
            ],
        ],
        [
            'icon' => 'fa-sliders', 'name' => 'Campuran', 'who' => 'Toko HP, toko bangunan, usaha dua lini',
            'span' => 'lg:col-span-3',
            'features' => [
                'Nyalakan sendiri modul yang dipakai: barang, satuan grosir, jasa, atau kuliner.',
                'Barang dan jasa masuk ke satu struk.',
                'Usaha berkembang? Modul bisa diubah kapan saja di profil bisnis.',
            ],
        ],
    ];
@endphp
<section id="usaha" class="bg-pos-canvas py-20 scroll-mt-20 sm:py-28">
    <div class="px-5 mx-auto max-w-7xl sm:px-8">
        <div class="mb-4 flex flex-col justify-between gap-5 rounded-2xl bg-white p-6 ring-1 ring-pos-border md:p-9 md:flex-row md:items-end">
            <div>
                <p class="mb-4 text-sm font-medium text-primary-600">Cocok untuk usahamu</p>
                <h2
                    class="font-heading max-w-2xl text-3xl font-semibold leading-[1.08] tracking-[-0.045em] text-ink-900 sm:text-4xl md:text-5xl">
                    Satu aplikasi.<br><span class="text-pos-muted">Menu sesuai jenis usaha.</span></h2>
            </div>
            <p class="max-w-sm text-sm leading-7 text-pos-muted">Pilih jenis usaha saat daftar. GrowPOS hanya
                menampilkan menu yang kamu perlukan, sisanya tidak mengganggu.</p>
        </div>
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-6" data-motion-stagger>
            @foreach ($types as $type)
                <article @class([
                    'flex h-full flex-col rounded-2xl bg-white p-7 ring-1 ring-pos-border',
                    $type['span'],
                    'md:col-span-2' => $loop->last,
                ]) data-testid="usaha-card">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-lime-soft text-primary-600"
                            aria-hidden="true"><x-icon class="fa-solid {{ $type['icon'] }}" /></span>
                        <div>
                            <h3 class="font-heading text-xl font-semibold tracking-[-0.03em] text-ink-900">{{ $type['name'] }}</h3>
                            <p class="text-xs text-pos-muted">{{ $type['who'] }}</p>
                        </div>
                    </div>
                    <ul class="mt-6 space-y-3 text-sm leading-6 text-ink-900">
                        @foreach ($type['features'] as $feature)
                            <li class="flex gap-2.5"><x-icon class="fa-solid fa-check mt-1 shrink-0 text-primary-600" /><span>{{ $feature }}</span></li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    </div>
</section>
