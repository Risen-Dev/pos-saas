{{-- Splash pertama per sesi browser. Script kecil ini harus jalan sebelum splash tergambar. --}}
<script>
    try {
        if (sessionStorage.getItem('growpos.splash')) document.documentElement.classList.add('growpos-splash-seen');
        else sessionStorage.setItem('growpos.splash', '1');
    } catch (error) {}
</script>
<div id="growpos-splash" aria-hidden="true"
    class="growpos-splash pointer-events-none fixed inset-0 z-[200] flex flex-col items-center justify-center bg-brand-forest">
    <div class="growpos-splash-mark flex flex-col items-center">
        <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/15">
            <img src="{{ asset('img/growpos-logo-96.webp') }}" width="40" height="40" class="h-10 w-10 object-contain"
                alt="">
        </span>
        <p class="mt-5 text-xl font-semibold tracking-[-0.04em] text-white">GrowPOS<span
                class="text-brand-lime">.</span></p>
        <p class="mt-1 text-sm text-white/60">Menyiapkan tokomu…</p>
    </div>
    <div class="mt-8 h-1 w-32 overflow-hidden rounded-full bg-white/10">
        <div class="growpos-splash-bar h-full w-2/5 rounded-full bg-brand-lime"></div>
    </div>
</div>
