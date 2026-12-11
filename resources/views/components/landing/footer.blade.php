<footer id="about-growpos" class="bg-brand-forest text-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-5 py-16 sm:px-8 md:grid-cols-12">
        <div class="md:col-span-6">
            <a href="/" class="inline-flex items-center gap-2 text-xl font-semibold tracking-[-0.04em]">
                <img src="{{ asset('img/growpos-logo-96.webp') }}" alt="" class="h-9 w-9 object-contain">GrowPOS<span
                    class="text-brand-lime">.</span>
            </a>
            <p class="mt-5 max-w-sm text-sm leading-7 text-white/70">Kasir, stok, dan pembukuan harian untuk usaha
                yang sedang bertumbuh.</p>
        </div>
        <div class="md:col-span-3">
            <p class="mb-4 text-xs font-medium uppercase tracking-widest text-white/55">Jelajahi</p>
            <div class="flex flex-col gap-3 text-sm text-white/70">
                <a href="#fitur" class="hover:text-brand-lime">Fitur</a>
                <a href="#pengalaman" class="hover:text-brand-lime">Demo</a>
                <a href="#harga" class="hover:text-brand-lime">Harga</a>
            </div>
        </div>
        <div class="md:col-span-3">
            <p class="mb-4 text-xs font-medium uppercase tracking-widest text-white/55">Akun</p>
            <div class="flex flex-col gap-3 text-sm text-white/70">
                <a href="{{ route('register') }}" class="hover:text-brand-lime">Buat akun</a>
                <a href="{{ route('login') }}" class="hover:text-brand-lime">Masuk</a>
            </div>
        </div>
    </div>
    <div
        class="mx-auto flex max-w-7xl flex-col justify-between gap-2 border-t border-white/10 px-5 py-6 text-xs text-white/55 sm:flex-row sm:px-8">
        <span>© {{ date('Y') }} GrowPOS. All rights reserved.</span>
        <span>Dirancang untuk UMKM Indonesia.</span>
    </div>
</footer>
