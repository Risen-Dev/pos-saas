@php
    $rp = fn ($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
    $tenant = $order->tenant;
    $paid = $order->payment_status === 'paid';
    $soldAt = ($order->sold_at ?? $order->created_at)->timezone(config('app.timezone'));
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <title>Struk {{ $tenant->name ?? 'GrowPOS' }} · {{ $soldAt->format('d M Y') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Geist+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full antialiased font-body text-ink-900 bg-pos-canvas">
    <main class="w-full max-w-md px-4 py-8 mx-auto sm:py-12" data-testid="public-receipt">
        <article class="overflow-hidden border shadow-sm rounded-2xl border-border-200 bg-surface-0">
            <header class="px-6 pt-7 pb-6 text-center text-white bg-brand-forest">
                @if ($tenant?->img_logo)
                    <img src="{{ asset('storage/' . $tenant->img_logo) }}" alt="" class="object-cover mx-auto mb-3 bg-white rounded-xl h-14 w-14">
                @endif
                <h1 class="font-heading text-xl font-semibold tracking-[-0.03em]">{{ $tenant->name ?? 'Struk belanja' }}</h1>
                @if ($tenant?->address)<p class="mt-1 text-xs text-white/70">{{ $tenant->address }}</p>@endif
                @if ($tenant?->phone)<p class="mt-0.5 text-xs text-white/70">Telp {{ $tenant->phone }}</p>@endif
                <p class="mt-5 text-xs font-medium tracking-wide uppercase text-white/60">Total belanja</p>
                <p class="mt-1 text-4xl font-semibold tracking-[-0.04em] tabular-nums">{{ $rp($order->grand_total) }}</p>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 mt-3 text-xs font-semibold rounded-full {{ $paid ? 'bg-brand-lime text-brand-forest' : 'bg-white/15 text-white' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $paid ? 'bg-brand-forest' : 'bg-white' }}"></span>{{ $paid ? 'Lunas' : 'Belum lunas (bon)' }}
                </span>
            </header>

            <dl class="grid grid-cols-2 px-6 py-5 text-xs border-b border-dashed gap-x-4 gap-y-3 border-border-200">
                <div><dt class="text-ink-500">Tanggal</dt><dd class="mt-0.5 font-medium tabular-nums">{{ $soldAt->format('d M Y · H:i') }}</dd></div>
                <div class="text-right"><dt class="text-ink-500">Kasir</dt><dd class="mt-0.5 font-medium">{{ $order->user->name ?? '-' }}</dd></div>
                <div class="col-span-2"><dt class="text-ink-500">No. nota</dt><dd class="mt-0.5 font-mono text-[11px] break-all text-ink-700">{{ $order->invoice_number }}</dd></div>
                @if ($order->customer)<div class="col-span-2"><dt class="text-ink-500">Pelanggan</dt><dd class="mt-0.5 font-medium">{{ $order->customer->name }}</dd></div>@endif
            </dl>

            <ul class="px-6 py-5 space-y-4 border-b border-dashed border-border-200">
                @foreach ($order->items as $item)
                    <li class="flex items-start justify-between gap-4 text-sm">
                        <div class="min-w-0">
                            <p class="font-medium">{{ $item->product_name }}</p>
                            <p class="mt-0.5 text-xs tabular-nums text-ink-500">{{ \App\Support\NumberFormat::quantity($item->quantity) }} {{ $item->unit_name }} × {{ $rp($item->price) }}</p>
                            @foreach ($item->addons ?? [] as $addon)<p class="text-xs text-ink-500">+ {{ $addon['name'] }}</p>@endforeach
                            @if ($item->note)<p class="text-xs text-ink-500">{{ $item->note }}</p>@endif
                        </div>
                        <p class="font-medium tabular-nums shrink-0">{{ $rp($item->subtotal) }}</p>
                    </li>
                @endforeach
            </ul>

            <dl class="px-6 py-5 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-ink-700">Subtotal</dt><dd class="tabular-nums">{{ $rp($order->subtotal) }}</dd></div>
                @if ($order->discount > 0)<div class="flex justify-between"><dt class="text-ink-700">Diskon</dt><dd class="tabular-nums text-primary-600">−{{ $rp($order->discount) }}</dd></div>@endif
                @if ($order->loyalty_discount > 0)<div class="flex justify-between"><dt class="text-ink-700">Potongan member</dt><dd class="tabular-nums text-primary-600">−{{ $rp($order->loyalty_discount) }}</dd></div>@endif
                @if ($order->service_charge > 0)<div class="flex justify-between"><dt class="text-ink-700">Service charge</dt><dd class="tabular-nums">{{ $rp($order->service_charge) }}</dd></div>@endif
                @if ($order->tax > 0)<div class="flex justify-between"><dt class="text-ink-700">Pajak</dt><dd class="tabular-nums">{{ $rp($order->tax) }}</dd></div>@endif
                <div class="flex justify-between pt-3 mt-1 text-base font-semibold border-t border-border-200"><dt>Total</dt><dd class="tabular-nums">{{ $rp($order->grand_total) }}</dd></div>
                @if ($paid)
                    <div class="flex justify-between text-ink-700"><dt>Bayar · {{ \App\Support\PaymentMethod::summary($order) }}</dt><dd class="tabular-nums">{{ $rp($order->paid_amount) }}</dd></div>
                    @if ($order->change_amount > 0)<div class="flex justify-between text-ink-700"><dt>Kembalian</dt><dd class="tabular-nums">{{ $rp($order->change_amount) }}</dd></div>@endif
                @elseif ($order->debt_due_date)
                    <div class="flex justify-between text-ink-700"><dt>Jatuh tempo</dt><dd class="tabular-nums">{{ $order->debt_due_date->format('d M Y') }}</dd></div>
                @endif
            </dl>

            <footer class="px-6 py-5 text-center border-t bg-surface-100 border-border-200">
                <p class="text-sm font-medium">Terima kasih sudah berbelanja!</p>
                <p class="mt-1 text-xs text-ink-500">Simpan tautan ini sebagai bukti transaksi.</p>
            </footer>
        </article>
        <p class="mt-6 text-xs text-center text-ink-500">Struk digital dari <a href="{{ url('/') }}" class="font-semibold text-primary-600 hover:text-brand-forest">GrowPOS</a></p>
    </main>
</body>
</html>
