@php
    $home = auth()->check() ? (auth()->user()->tenant_id ? route('dashboard') : url('/')) : url('/');
    $homeLabel = auth()->check() && auth()->user()->tenant_id ? 'Ke ringkasan usaha' : 'Ke beranda GrowPOS';
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <title>{{ $code }} · {{ $title }} — GrowPOS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="h-full antialiased font-body text-ink-900 bg-pos-canvas">
    <main class="flex flex-col min-h-full px-6 py-7 sm:px-10">
        <header class="flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 text-xl font-bold tracking-[-0.04em] text-ink-900" aria-label="GrowPOS beranda">
                <img src="{{ asset('img/growpos-logo-96.webp') }}" alt="" class="object-contain h-9 w-9">
                <span>GrowPOS<span class="text-primary-500">.</span></span>
            </a>
        </header>
        <section class="flex flex-col items-start justify-center flex-1 w-full max-w-xl py-16 mx-auto">
            <p class="font-heading text-[88px] font-semibold leading-none tracking-[-0.06em] text-brand-forest sm:text-[120px] tabular-nums">{{ $code }}</p>
            <h1 class="mt-6 font-heading text-3xl font-semibold tracking-[-0.045em] sm:text-4xl">{{ $title }}</h1>
            <p class="max-w-md mt-3 text-sm leading-6 text-ink-700 sm:text-base">{{ $message }}</p>
            <div class="flex flex-wrap gap-3 mt-8">
                <a href="{{ $home }}" class="inline-flex items-center justify-center px-5 text-sm font-semibold text-white transition min-h-11 rounded-xl bg-brand-forest hover:bg-brand-forest-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">{{ $homeLabel }} <span class="ml-2" aria-hidden="true">→</span></a>
                @if ($retry ?? false)
                    <a href="{{ url()->current() }}" class="inline-flex items-center justify-center px-5 text-sm font-semibold transition border min-h-11 rounded-xl border-border-200 bg-surface-0 text-ink-900 hover:bg-surface-100">Coba lagi</a>
                @endif
            </div>
        </section>
        <footer class="flex flex-wrap items-center justify-between gap-3 pt-5 text-xs border-t border-border-200 text-ink-400">
            <span>© {{ date('Y') }} GrowPOS</span>
            <span>Dirancang untuk UMKM Indonesia.</span>
        </footer>
    </main>
</body>
</html>
