@php
    $businessTypes = [
        'retail' => 'Retail',
        'grocery' => 'Kelontong',
        'food' => 'Kuliner',
        'service' => 'Jasa',
        'mixed' => 'Campuran',
    ];
    $tones = ['bg-primary-50 text-primary-600', 'bg-amber-50 text-amber-700', 'bg-sky-50 text-sky-700'];
    $previews = [
        'retail' => [
            'label' => 'Penjualan', 'title' => '#0142 · Butik', 'badge' => 'Varian ukuran & warna',
            'items' => [
                ['KO', 'Kaos Oversize', 'Hitam · L × 2', 'Rp 170.000'],
                ['KL', 'Kemeja Linen', 'Putih · M × 1', 'Rp 145.000'],
                ['CC', 'Celana Chino', 'Krem · 32 × 1', 'Rp 189.000'],
            ],
            'note' => 'Stok Kaos Oversize Hitam · L tinggal 3',
            'total' => '504.000', 'pay' => 'Bayar dengan QRIS',
        ],
        'grocery' => [
            'label' => 'Penjualan', 'title' => '#0142 · Warung Bu Sri', 'badge' => 'Harga grosir',
            'items' => [
                ['MG', 'Minyak Goreng 1 L', '1 dus (12 pcs)', 'Rp 204.000'],
                ['BR', 'Beras 5 kg', '1 karung', 'Rp 75.000'],
                ['SU', 'Susu UHT 200 ml', '6 pcs · ED 14 Jan 2027', 'Rp 33.000'],
            ],
            'note' => '2 batch roti tawar kedaluwarsa minggu ini',
            'total' => '312.000', 'pay' => 'Bayar tunai',
        ],
        'food' => [
            'label' => 'Pesanan', 'title' => '#0142 · Meja 4', 'badge' => 'Makan di tempat',
            'items' => [
                ['KS', 'Kopi Susu Aren', '× 2', 'Rp 36.000'],
                ['CR', 'Croissant Butter', '× 1', 'Rp 22.000'],
                ['ET', 'Es Teh Lemon', '× 1', 'Rp 12.000'],
            ],
            'note' => 'Tiket dikirim ke dapur',
            'total' => '70.000', 'pay' => 'Bayar dengan QRIS',
        ],
        'service' => [
            'label' => 'Booking', 'title' => '14.00 · Salon Ayu', 'badge' => 'Petugas: Dewi',
            'items' => [
                ['PR', 'Potong Rambut', 'Dewi · 45 menit', 'Rp 50.000'],
                ['CB', 'Creambath', 'Dewi · 60 menit', 'Rp 85.000'],
                ['MS', 'Masker Rambut', 'Pakai paket · sisa 4 sesi', 'Paket'],
            ],
            'note' => 'Komisi Dewi tercatat otomatis',
            'total' => '135.000', 'pay' => 'Bayar dengan QRIS',
        ],
        'mixed' => [
            'label' => 'Penjualan', 'title' => '#0142 · Toko HP', 'badge' => 'Barang + jasa',
            'items' => [
                ['CS', 'Casing Bening', 'Barang × 1', 'Rp 45.000'],
                ['AG', 'Pasang Anti Gores', 'Jasa · 15 menit', 'Rp 25.000'],
                ['KD', 'Kabel Data USB-C', 'Barang × 1', 'Rp 35.000'],
            ],
            'note' => 'Stok barang terpotong, jasa tidak',
            'total' => '105.000', 'pay' => 'Bayar tunai',
        ],
    ];
@endphp
<section id="beranda" class="relative isolate overflow-hidden bg-brand-forest text-white"
    x-data="{
        usaha: 'retail',
        order: @js(array_keys($businessTypes)),
        paused: false,
        stopped: false,
        timer: null,
        init() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            this.timer = setInterval(() => {
                if (this.paused || this.stopped || document.hidden) return;
                this.usaha = this.order[(this.order.indexOf(this.usaha) + 1) % this.order.length];
            }, 4500);
        },
        destroy() { clearInterval(this.timer); },
        pick(key) { this.usaha = key; this.stopped = true; clearInterval(this.timer); },
    }">
    <div aria-hidden="true"
        class="pointer-events-none absolute -right-40 -top-40 -z-10 h-[560px] w-[560px] rounded-full bg-brand-lime/10 blur-3xl">
    </div>
    <div aria-hidden="true"
        class="pointer-events-none absolute -bottom-48 -left-32 -z-10 h-[420px] w-[420px] rounded-full bg-primary-500/20 blur-3xl">
    </div>

    <div
        class="mx-auto grid min-h-[100svh] w-full max-w-7xl items-center gap-14 px-5 pb-20 pt-32 sm:px-8 lg:grid-cols-12 lg:gap-10 lg:pb-24 lg:pt-28">
        <div class="rounded-[1.75rem] bg-white/[0.04] p-6 ring-1 ring-white/10 md:p-9 lg:col-span-6">
            <div
                data-hero-enter class="mb-7 inline-flex items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-medium text-white/80 ring-1 ring-white/15">
                <span class="h-2 w-2 rounded-full bg-brand-lime"></span>
                Satu kasir untuk semua usaha kecil
            </div>
            <h1 data-hero-enter
                class="font-heading text-[clamp(2.5rem,4.6vw,4.5rem)] font-semibold leading-[0.98] tracking-[-0.05em] text-white">
                Bisnis jalan.<br><span class="text-brand-lime">Kas tetap pas.</span>
            </h1>
            <p data-hero-enter class="mt-7 max-w-[460px] text-base leading-7 text-white/70 sm:text-lg sm:leading-8">
                Untuk toko, warung, kafe, salon, dan usaha campuran. Pilih jenis usahamu, menunya menyesuaikan.
                GrowPOS mencatat setiap rupiah, memotong stok otomatis, dan tetap jalan meski internet putus.
            </p>
            <div data-hero-enter class="mt-9 flex flex-wrap gap-3">
                <a href="{{ route('register') }}"
                    class="group inline-flex min-h-12 items-center justify-center rounded-xl bg-brand-lime px-7 text-sm font-semibold text-brand-forest shadow-[0_8px_24px_-8px_rgb(200_241_105/0.6)] transition hover:-translate-y-0.5 hover:shadow-[0_14px_32px_-10px_rgb(200_241_105/0.7)] active:translate-y-0 active:scale-[0.98] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-lime">
                    Coba gratis sekarang <span class="ml-2 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5" aria-hidden="true">↗</span>
                </a>
                <a href="#pengalaman"
                    class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl px-6 text-sm font-semibold text-white ring-1 ring-white/25 transition hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    Lihat cara kerjanya <span aria-hidden="true" class="text-[10px]">▶</span>
                </a>
            </div>
            <div data-hero-enter class="mt-9">
                <p class="text-xs font-medium text-white/60" id="hero-usaha-label">Lihat contohnya untuk:</p>
                <div class="mt-3 flex flex-wrap gap-2" role="group" aria-labelledby="hero-usaha-label"
                    @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @focusout="paused = false">
                    @foreach ($businessTypes as $key => $name)
                        <button type="button" @click="pick('{{ $key }}')"
                            :aria-pressed="(usaha === '{{ $key }}').toString()"
                            aria-pressed="{{ $key === 'retail' ? 'true' : 'false' }}"
                            data-testid="hero-usaha-{{ $key }}"
                            class="min-h-10 rounded-full px-4 text-sm font-medium ring-1 transition motion-reduce:transition-none focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-lime aria-pressed:bg-brand-lime aria-pressed:text-brand-forest aria-pressed:ring-brand-lime aria-[pressed=false]:text-white/80 aria-[pressed=false]:ring-white/25 aria-[pressed=false]:hover:bg-white/10">{{ $name }}</button>
                    @endforeach
                </div>
            </div>
            <ul data-hero-enter class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-white/60">
                <li><x-icon class="fa-solid fa-check mr-1.5 text-brand-lime" />Paket gratis selamanya</li>
                <li><x-icon class="fa-solid fa-check mr-1.5 text-brand-lime" />Tetap jalan saat offline</li>
                <li><x-icon class="fa-solid fa-check mr-1.5 text-brand-lime" />Terima QRIS &amp; tunai</li>
            </ul>
        </div>

        {{-- Product preview, built from markup so it stays sharp on every screen --}}
        <div data-hero-preview class="relative lg:col-span-6" aria-hidden="true" @mouseenter="paused = true" @mouseleave="paused = false">
            <div class="relative mx-auto mb-16 mt-8 max-w-[460px] lg:mb-24 lg:ml-auto lg:mr-6">
                @foreach ($previews as $key => $preview)
                    <div @if ($key !== 'retail') x-cloak @endif x-show="usaha === '{{ $key }}'"
                        x-transition:enter="motion-safe:transition motion-safe:duration-300 motion-safe:ease-out"
                        x-transition:enter-start="opacity-0 motion-safe:translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        data-hero-card="{{ $key }}"
                        class="rounded-[1.75rem] bg-white p-5 text-ink-900 shadow-2xl ring-1 ring-black/5 sm:p-6 [&[x-cloak]]:!hidden">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs text-pos-muted">{{ $preview['label'] }}</p>
                                <p class="truncate text-lg font-semibold tracking-tight">{{ $preview['title'] }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-brand-lime-soft px-3 py-1 text-xs font-medium text-primary-600">{{ $preview['badge'] }}</span>
                        </div>
                        <div class="mt-5 space-y-3">
                            @foreach ($preview['items'] as $i => [$code, $name, $meta, $price])
                                <div class="flex items-center gap-3 rounded-xl bg-pos-canvas/70 p-2.5">
                                    <span
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-xs font-semibold {{ $tones[$i] }}">{{ $code }}</span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-medium">{{ $name }}</p>
                                        <p class="truncate text-xs text-pos-muted">{{ $meta }}</p>
                                    </div>
                                    <p class="text-sm font-semibold tabular-nums">{{ $price }}</p>
                                </div>
                            @endforeach
                        </div>
                        <p class="mt-4 flex items-center gap-2 text-xs text-pos-muted"><x-icon class="fa-solid fa-circle-info text-primary-600" />{{ $preview['note'] }}</p>
                        <div class="mt-4 flex items-end justify-between border-t border-dashed border-pos-border pt-4">
                            <p class="text-sm text-pos-muted">Total</p>
                            <p class="text-3xl font-semibold tracking-tight tabular-nums">Rp {{ $preview['total'] }}</p>
                        </div>
                        <div
                            class="mt-4 flex min-h-12 items-center justify-between rounded-xl bg-brand-forest px-4 text-sm font-semibold text-white">
                            <span>{{ $preview['pay'] }}</span><span class="text-brand-lime">→</span>
                        </div>
                    </div>
                @endforeach

                <div data-hero-float
                    class="absolute -left-4 -top-11 hidden items-center gap-3 rounded-2xl bg-brand-lime px-4 py-3 text-brand-forest shadow-lg sm:flex lg:-left-12">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-forest text-brand-lime"><x-icon
                            class="fa-solid fa-check text-xs" /></span>
                    <div>
                        <p class="text-xs font-semibold">Pembayaran diterima</p>
                        <p class="text-xs opacity-75">QRIS · baru saja</p>
                    </div>
                </div>

                <div data-hero-float
                    class="absolute -bottom-24 -right-3 hidden w-56 rounded-2xl bg-brand-forest-hover p-4 text-white shadow-2xl ring-1 ring-white/15 sm:block lg:-right-10">
                    <p class="text-xs text-white/60">Penjualan hari ini</p>
                    <p class="mt-1 text-2xl font-semibold tracking-tight tabular-nums">Rp 4,2 jt</p>
                    <div class="mt-3 flex h-10 items-end gap-1">
                        @foreach (['h-3', 'h-5', 'h-4', 'h-7', 'h-6', 'h-8', 'h-10'] as $i => $h)
                            <span
                                class="flex-1 rounded {{ $h }} {{ $loop->last ? 'bg-brand-lime' : 'bg-white/25' }}"></span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
