<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <script>
        document.documentElement.classList.add('growpos-js');
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description"
        content="GrowPOS, aplikasi kasir untuk toko, warung, kafe, salon, dan usaha campuran: catat penjualan, kelola stok, dan pantau bisnis dalam satu tempat.">
    <title>GrowPOS01 — Kasir simpel untuk usaha yang terus tumbuh</title>
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="antialiased font-body bg-pos-canvas text-ink-900 selection:bg-brand-lime">
    <x-splash />
    <a href="#main-content"
        class="sr-only focus:not-sr-only focus:absolute focus:z-[100] focus:bg-white focus:p-3">Lewati navigasi</a>
    <x-landing.navbar />
    <main id="main-content">
        <x-landing.hero />
        <x-landing.business-types />
        @php
            $demoVideoUrl = trim((string) config('services.growpos.demo_video_url', '/video/growpos-demo.mp4'));
            $demoVideoPath = parse_url($demoVideoUrl, PHP_URL_PATH) ?? $demoVideoUrl;
            $demoVideoType = str_ends_with(strtolower($demoVideoPath), '.webm') ? 'video/webm' : 'video/mp4';
        @endphp
        <section id="pengalaman" class="py-20 overflow-hidden bg-pos-canvas scroll-mt-20 sm:py-28">
            <div class="grid items-center gap-10 px-5 mx-auto max-w-7xl sm:px-8 lg:grid-cols-12 lg:gap-16">
                <div class="p-6 bg-white rounded-2xl ring-1 ring-pos-border md:p-9 lg:col-span-5">
                    <p class="mb-5 text-sm font-medium text-primary-600">Lihat langsung</p>
                    <h2
                        class="font-heading text-3xl font-semibold leading-[1.08] tracking-[-0.045em] text-ink-900 sm:text-4xl md:text-5xl">
                        Satu transaksi, tiga pekerjaan beres.
                    </h2>
                    <p class="max-w-md mt-6 text-base leading-8 text-pos-muted">
                        Begitu kasir menekan bayar, stok barang berkurang dan angkanya masuk ke laporan. Sama untuk kaos
                        di
                        butik, beras di warung, atau kopi di kafe. Di usaha jasa, komisi petugas ikut tercatat.
                    </p>
                    <p class="max-w-md mt-4 text-sm leading-7 text-pos-muted">
                        Jenis usaha yang kamu pilih saat daftar menentukan menu yang tampil, jadi kasir hanya melihat
                        yang
                        dipakai.
                    </p>
                    <div class="flex flex-wrap gap-2 text-sm font-medium mt-7 text-primary-600">
                        <span class="rounded-full bg-brand-lime-soft px-3 py-1.5">Kasir</span>
                        <span class="rounded-full bg-brand-lime-soft px-3 py-1.5">Stok</span>
                        <span class="rounded-full bg-brand-lime-soft px-3 py-1.5">Laporan</span>
                    </div>
                    <a href="{{ route('register') }}"
                        class="inline-flex items-center gap-2 px-6 mt-8 text-sm font-semibold text-white transition min-h-12 rounded-xl bg-brand-forest hover:bg-brand-forest-hover active:scale-[0.98] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                        Mulai jualan sekarang <span aria-hidden="true">↗</span>
                    </a>
                </div>
                <div class="lg:col-span-7">
                    <div
                        class="group relative aspect-video overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-pos-border sm:rounded-[1.75rem]">
                        @if ($demoVideoUrl !== '')
                            <div class="w-full h-full" x-data="{ playing: true }">
                                <video x-ref="v" class="object-cover w-full h-full" autoplay muted loop playsinline
                                    preload="metadata" aria-label="Demo alur kerja GrowPOS"
                                    poster="{{ asset('img/growpos-retail-1920.webp') }}" @play="playing = true"
                                    @pause="playing = false">
                                    <source src="{{ $demoVideoUrl }}" type="{{ $demoVideoType }}">
                                    Browser Anda tidak mendukung pemutar video.
                                </video>
                                <button type="button" @click="$refs.v.paused ? $refs.v.play() : $refs.v.pause()"
                                    :aria-label="playing ? 'Jeda video' : 'Putar video'"
                                    class="absolute flex items-center justify-center w-10 h-10 text-sm text-white transition rounded-full bottom-4 right-4 bg-brand-forest/80 backdrop-blur hover:bg-brand-forest focus-visible:outline focus-visible:outline-2 focus-visible:outline-white"
                                    x-text="playing ? '❚❚' : '▶'"></button>
                            </div>
                        @else
                            <img src="{{ asset('img/growpos-retail-1920.webp') }}" width="1672" height="941"
                                alt="Preview GrowPOS untuk membantu operasional toko" loading="lazy" decoding="async"
                                class="h-full w-full object-cover transition duration-700 group-hover:scale-[1.02]">
                            <div
                                class="absolute inset-0 bg-gradient-to-t from-brand-forest/75 via-brand-forest/10 to-transparent">
                            </div>
                            <div
                                class="absolute inset-x-0 bottom-0 flex flex-col gap-4 p-5 text-white sm:flex-row sm:items-end sm:justify-between sm:p-7">
                                <div>
                                    <span
                                        class="inline-flex rounded-full border border-white/30 bg-white/15 px-3 py-1 text-[10px] font-bold uppercase tracking-[.18em] backdrop-blur-sm">Preview
                                        produk</span>
                                    <p class="mt-3 text-lg font-bold sm:text-2xl">Kasir, stok, dan laporan dalam satu
                                        alur.</p>
                                </div>
                                <span aria-hidden="true"
                                    class="flex items-center justify-center w-12 h-12 text-lg border rounded-full shrink-0 border-white/40 bg-white/20 backdrop-blur-sm sm:h-14 sm:w-14">▶</span>
                            </div>
                            <p
                                class="absolute right-4 top-4 rounded-full border border-white/50 bg-white/90 px-3 py-1.5 text-[10px] font-bold text-primary-600 shadow-sm sm:right-5 sm:top-5 sm:text-xs">
                                Video demo segera hadir
                            </p>
                        @endif
                    </div>
                    <p class="mt-3 text-xs leading-5 text-pos-muted">
                        @if ($demoVideoUrl === '')
                            Video belum dipasang. Tambahkan URL MP4 melalui <code>GROWPOS_DEMO_VIDEO_URL</code> saat
                            aset demo siap.
                        @else
                            Kasir, stok, dan laporan: satu transaksi mengalir ke semuanya.
                        @endif
                    </p>
                </div>
            </div>
        </section>
        <section id="fitur" class="pt-4 pb-20 overflow-hidden bg-pos-canvas sm:pb-28">
            <div class="px-5 mx-auto max-w-7xl sm:px-8">
                <div
                    class="flex flex-col justify-between gap-5 p-6 mb-4 bg-white rounded-2xl ring-1 ring-pos-border md:p-9 md:flex-row md:items-end">
                    <div>
                        <p class="mb-4 text-sm font-medium text-primary-600">Kenapa GrowPOS</p>
                        <h2
                            class="font-heading max-w-2xl text-3xl font-semibold leading-[1.08] tracking-[-0.045em] text-ink-900 sm:text-4xl md:text-5xl">
                            Kerja lebih sedikit.<br><span class="text-pos-muted">Tahu lebih banyak.</span></h2>
                    </div>
                    <p class="max-w-xs text-sm leading-7 text-pos-muted">Setiap fitur dibuat dari kebiasaan kasir
                        sungguhan:
                        cepat, sedikit klik, dan susah salah.</p>
                </div>
                <div class="grid gap-4 lg:grid-cols-12" data-motion-stagger>
                    <div class="lg:col-span-7"><x-landing.feature-card variant="large" eyebrow="01 — Penjualan"
                            title="Kasir secepat antreanmu."
                            desc="Cari barang, menu, atau layanan sekali ketuk, atau scan barcode. Terima tunai atau QRIS. Pintasan keyboard siap untuk jam sibuk."
                            image="hero-screen-960.webp" /></div>
                    <div class="lg:col-span-5"><x-landing.feature-card variant="dark" eyebrow="02 — Persediaan"
                            title="Stok bukan lagi tebakan."
                            desc="Setiap penjualan memotong stok otomatis, dari kaos per ukuran sampai bahan kopi. Kamu diberi tahu sebelum barang laris habis.">
                            <div class="space-y-2.5" aria-hidden="true">
                                @foreach ([['Kaos Oversize Hitam · L', 'w-1/5', '3 pcs', true], ['Minyak goreng 1 L', 'w-3/5', '4 dus', false], ['Biji kopi arabika', 'w-4/5', '9 kg', false]] as [$item, $width, $left, $low])
                                    <div class="rounded-xl bg-white/[0.06] p-3 ring-1 ring-white/10">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-white/80">{{ $item }}</span>
                                            <span
                                                @class([
                                                    'font-medium tabular-nums',
                                                    'text-brand-lime' => $low,
                                                    'text-white/60' => !$low,
                                                ])>{{ $low ? 'Sisa ' . $left : $left }}</span>
                                        </div>
                                        <div class="mt-2 h-1.5 rounded-full bg-white/10">
                                            <div @class([
                                                'h-full rounded-full',
                                                $width,
                                                'bg-brand-lime' => $low,
                                                'bg-white/40' => !$low,
                                            ])></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </x-landing.feature-card></div>
                    <div class="lg:col-span-5"><x-landing.feature-card variant="light" eyebrow="03 — Operasional"
                            title="Tim, shift, dan laci kas."
                            desc="Buka dan tutup shift, cek selisih laci, dan beri akses pegawai sesuai perannya tanpa berbagi satu akun.">
                            <div class="p-4 rounded-xl bg-pos-canvas ring-1 ring-pos-border" aria-hidden="true">
                                <div class="flex items-center justify-between">
                                    <p class="text-xs font-medium text-pos-muted">Tutup shift · Rina</p>
                                    <span
                                        class="rounded-full bg-brand-lime-soft px-2 py-0.5 text-[11px] font-medium text-primary-600">Cocok</span>
                                </div>
                                <dl class="mt-3 space-y-2 text-sm">
                                    <div class="flex justify-between">
                                        <dt class="text-pos-muted">Kas di sistem</dt>
                                        <dd class="font-medium tabular-nums">Rp 1.250.000</dd>
                                    </div>
                                    <div class="flex justify-between">
                                        <dt class="text-pos-muted">Uang di laci</dt>
                                        <dd class="font-medium tabular-nums">Rp 1.250.000</dd>
                                    </div>
                                    <div class="flex justify-between pt-2 border-t border-dashed border-pos-border">
                                        <dt class="font-medium">Selisih</dt>
                                        <dd class="font-semibold tabular-nums text-primary-600">Rp 0</dd>
                                    </div>
                                </dl>
                            </div>
                        </x-landing.feature-card></div>
                    <div class="lg:col-span-7"><x-landing.feature-card variant="large" eyebrow="04 — Laporan"
                            title="Tahu untungmu, bukan cuma omzet."
                            desc="Barang dan layanan terlaris, jam paling ramai, dan arus kas harian dalam angka yang langsung bisa dipakai untuk ambil keputusan."
                            image="warehouse.png" /></div>
                </div>
            </div>
        </section>
        <section id="harga" class="py-20 bg-white sm:py-28" x-data="{ billingPeriod: 'monthly' }">
            <div class="px-5 mx-auto max-w-7xl sm:px-8">
                <div
                    class="max-w-3xl p-6 mx-auto mb-10 text-center bg-white rounded-2xl ring-1 ring-pos-border md:p-9">
                    <p class="mb-4 text-sm font-medium text-primary-600">Harga</p>
                    <h2
                        class="font-heading text-3xl font-semibold tracking-[-0.045em] text-ink-900 sm:text-4xl md:text-5xl">
                        Mulai gratis. Naik kelas
                        saat usahamu tumbuh.</h2>
                    <p class="mt-5 text-sm leading-7 text-pos-muted">Tanpa biaya pasang dan tanpa kontrak. Pilih paket
                        yang sesuai ukuran usahamu hari ini.</p>
                </div>
                @if (isset($plans) && $plans->count() > 0)
                    @if ($plans->contains(fn($plan) => (float) $plan->price > 0))
                        <div class="flex flex-col items-center gap-2 mb-8">
                            <div class="inline-flex gap-1 p-1 rounded-xl bg-pos-canvas ring-1 ring-pos-border"
                                role="group" aria-label="Periode pembayaran">
                                <button type="button" @click="billingPeriod = 'monthly'"
                                    :aria-pressed="billingPeriod === 'monthly'"
                                    :class="billingPeriod === 'monthly' ? 'bg-brand-forest text-white' :
                                        'text-pos-muted hover:text-ink-900'"
                                    class="px-4 py-2 text-sm font-medium transition rounded-lg">Bulanan</button>
                                <button type="button" @click="billingPeriod = 'yearly'"
                                    :aria-pressed="billingPeriod === 'yearly'"
                                    :class="billingPeriod === 'yearly' ? 'bg-brand-forest text-white' :
                                        'text-pos-muted hover:text-ink-900'"
                                    class="px-4 py-2 text-sm font-medium transition rounded-lg">Tahunan <span
                                        class="ml-1 rounded-full bg-brand-lime px-1.5 py-0.5 text-[10px] font-semibold text-brand-forest">Hemat
                                        2 bulan</span></button>
                            </div>
                            <p class="text-xs text-pos-muted">Bayar di muka sesuai periode. Tidak ada perpanjangan
                                otomatis. Harga belum termasuk PPN.</p>
                        </div>
                    @endif
                    <div class="mx-auto grid max-w-6xl items-stretch gap-5 md:grid-cols-{{ min($plans->count(), 3) }}"
                        data-motion-stagger>
                        @foreach ($plans as $plan)
                            <x-landing.pricing-card :plan-id="$plan->id" :popular="$plan->slug === 'growth'" :title="$plan->name"
                                :desc="$plan->description" :monthly-price="$plan->price" :price="$plan->price == 0
                                    ? 'Rp 0'
                                    : 'Rp ' . number_format($plan->price, 0, ',', '.')" :period="$plan->price == 0 ? 'selamanya' : 'bulan'"
                                :cta="auth()->check()
                                    ? ($plan->price == 0
                                        ? 'Pilih Starter'
                                        : 'Langganan Sekarang')
                                    : 'Mulai Sekarang'" :capacity="$plan->max_outlets .
                                    ' bisnis per akun · ' .
                                    $plan->max_users .
                                    ' pengguna · ' .
                                    $plan->productLimitLabel()" :features="$plan->advertisedFeatures()" />
                        @endforeach
                    </div>
                @else
                    <p
                        class="max-w-xl p-8 mx-auto text-sm text-center rounded-2xl bg-pos-canvas ring-1 ring-pos-border text-pos-muted">
                        Paket belum tersedia. Informasi harga akan muncul setelah paket diaktifkan.</p>
                @endif
                <p class="max-w-4xl p-5 mx-auto text-xs leading-6 text-center bg-white mt-9 rounded-2xl text-pos-muted ring-1 ring-pos-border md:px-8"
                    data-testid="landing-qris-note">QRIS
                    milik toko sendiri (GoPay, ShopeePay, bank, dan lainnya) gratis di semua paket, uangnya langsung
                    masuk ke rekening toko. QRIS otomatis yang langsung tercatat lunas tersedia mulai paket Growth,
                    tanpa komisi dari GrowPOS: toko hanya menanggung biaya payment gateway (Midtrans), tanpa markup.
                    Rincian saldo dan pencairan tersedia di aplikasi.</p>
            </div>
        </section>
        <x-landing.cta-section />
    </main>
    <x-landing.footer />
    <x-toast-stack />
</body>

</html>
