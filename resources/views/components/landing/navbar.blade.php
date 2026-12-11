<nav x-data="{ open: false, scrolled: false }" x-init="scrolled = window.scrollY > 24;
window.addEventListener('scroll', () => { scrolled = window.scrollY > 24 }, { passive: true })"
    :data-solid="(scrolled || open).toString()" data-solid="false"
    class="group/nav fixed inset-x-0 top-0 z-50 border-b border-transparent bg-transparent text-white transition-all duration-300 data-[solid=true]:border-pos-border data-[solid=true]:bg-pos-canvas/90 data-[solid=true]:text-ink-900 data-[solid=true]:shadow-sm data-[solid=true]:backdrop-blur-xl"
    aria-label="Navigasi utama">
    <div class="mx-auto flex h-[72px] max-w-7xl items-center justify-between gap-6 px-5 sm:px-8">
        <a href="/" class="inline-flex shrink-0 items-center gap-2 text-xl font-semibold tracking-[-0.04em]">
            <img src="{{ asset('img/growpos-logo-96.webp') }}" class="h-9 w-9 object-contain" alt="">
            <span>GrowPOS<span class="text-brand-lime group-data-[solid=true]/nav:text-primary-500">.</span></span>
        </a>
        <div class="hidden items-center gap-8 md:flex">
            <x-landing.nav-link href="#usaha">Jenis usaha</x-landing.nav-link>
            <x-landing.nav-link href="#fitur">Fitur</x-landing.nav-link>
            <x-landing.nav-link href="#pengalaman">Demo</x-landing.nav-link>
            <x-landing.nav-link href="#harga">Harga</x-landing.nav-link>
        </div>
        <div class="hidden items-center gap-2 md:flex">
            <a href="{{ route('login') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-medium opacity-80 transition hover:bg-white/10 hover:opacity-100 group-data-[solid=true]/nav:hover:bg-ink-900/5">Masuk</a>
            <a href="{{ route('register') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-lime px-5 text-sm font-semibold text-brand-forest transition hover:-translate-y-px hover:shadow-md active:translate-y-0 active:scale-[0.98] group-data-[solid=true]/nav:bg-brand-forest group-data-[solid=true]/nav:text-white group-data-[solid=true]/nav:hover:bg-brand-forest-hover">Mulai
                gratis <span class="ml-2" aria-hidden="true">↗</span></a>
        </div>
        <button type="button"
            class="inline-flex h-11 w-11 items-center justify-center rounded-lg ring-1 ring-current md:hidden"
            @click="open = !open" :aria-expanded="open.toString()" aria-controls="landing-mobile-menu"
            :aria-label="open ? 'Tutup menu' : 'Buka menu'">
            <span x-show="!open"><x-icon class="fa-solid fa-bars" /></span>
            <span x-show="open" x-cloak class="[&[x-cloak]]:!hidden"><x-icon class="fa-solid fa-xmark" /></span>
        </button>
    </div>
    <div id="landing-mobile-menu" x-show="open" x-cloak @keydown.escape.window="open=false"
        class="border-t border-pos-border bg-pos-canvas px-5 pb-6 pt-3 text-ink-900 md:hidden">
        <div class="flex flex-col gap-1">
            <a href="#usaha" @click="open=false" class="py-3 text-sm font-medium">Jenis usaha</a>
            <a href="#fitur" @click="open=false" class="py-3 text-sm font-medium">Fitur</a>
            <a href="#pengalaman" @click="open=false" class="py-3 text-sm font-medium">Demo</a>
            <a href="#harga" @click="open=false" class="py-3 text-sm font-medium">Harga</a>
            <a href="{{ route('login') }}" class="py-3 text-sm font-medium">Masuk</a>
            <a href="{{ route('register') }}"
                class="mt-3 rounded-xl bg-brand-forest px-5 py-3 text-center text-sm font-semibold text-white">Mulai
                gratis ↗</a>
        </div>
    </div>
</nav>
