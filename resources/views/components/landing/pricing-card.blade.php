@props([
    'planId' => null,
    'title',
    'desc',
    'price',
    'period',
    'cta',
    'features' => [],
    'capacity' => null,
    'popular' => false,
    'actionUrl' => null,
    'monthlyPrice' => null,
])
<article x-data="{ monthlyPrice: @js((float) ($monthlyPrice ?? 0)) }" @class([
    'relative flex h-full flex-col rounded-2xl p-7 sm:p-8 transition',
    'bg-brand-forest text-white shadow-lg lg:-translate-y-3' => $popular,
    'bg-white text-ink-900 ring-1 ring-pos-border hover:shadow-md' => !$popular,
])>
    @if ($popular)
        <span
            class="mb-6 inline-flex w-fit rounded-full bg-brand-lime px-3 py-1 text-xs font-semibold text-brand-forest">Pilihan
            populer</span>
    @endif
    <h3 class="font-heading text-xl font-semibold tracking-tight">{{ $title }}</h3>
    <p @class([
        'mt-2 min-h-12 text-sm leading-6',
        'text-white/70' => $popular,
        'text-pos-muted' => !$popular,
    ])>{{ $desc }}</p>
    <div class="flex flex-wrap items-baseline gap-2 mt-7"><strong
            class="text-4xl font-semibold tracking-[-0.04em] tabular-nums" x-text="monthlyPrice === 0 ? 'Rp 0' : 'Rp ' + Number(monthlyPrice * (billingPeriod === 'yearly' ? 10 : 1)).toLocaleString('id-ID')">{{ $price }}</strong><span
            @class([
                'text-xs',
                'text-white/60' => $popular,
                'text-pos-muted' => !$popular,
            ]) x-text="monthlyPrice === 0 ? 'selamanya' : (billingPeriod === 'yearly' ? 'per tahun' : 'per bulan')">/ {{ $period }}</span></div>
    @if ((float) ($monthlyPrice ?? 0) > 0)
        <p class="mt-2 text-xs opacity-75" x-show="billingPeriod === 'yearly'">Bayar 10 bulan, pakai 12 bulan. Setara Rp {{ number_format(round($monthlyPrice * 10 / 12), 0, ',', '.') }} per bulan.</p>
        <p class="mt-2 text-xs opacity-75" x-show="billingPeriod !== 'yearly'">Atau Rp {{ number_format($monthlyPrice * 10, 0, ',', '.') }} per tahun, hemat 2 bulan.</p>
    @endif
    @if ($capacity)
        <p @class([
            'mt-4 text-xs leading-6',
            'text-white/70' => $popular,
            'text-pos-muted' => !$popular,
        ])>{{ $capacity }}</p>
    @endif
    <div @class([
        'my-7 h-px',
        'bg-white/20' => $popular,
        'bg-pos-border' => !$popular,
    ])></div>
    <ul class="flex-1 space-y-3 mb-9">
        @foreach ($features as $feature => $included)
            @php
                $enabled = is_int($feature) ? true : (bool) $included;
                $label = is_int($feature) ? $included : $feature;
            @endphp
            <li @class([
                'flex items-start gap-3 text-sm leading-6',
                'text-ink-400 line-through decoration-ink-300' => !$enabled && !$popular,
                'text-white/50 line-through' => !$enabled && $popular,
            ])><span @class(['mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px]', 'bg-brand-lime text-brand-forest' => $popular && $enabled, 'bg-brand-lime-soft text-primary-600' => !$popular && $enabled, 'bg-pos-canvas text-pos-muted' => !$enabled])
                    aria-hidden="true"><x-icon class="fa-solid {{ $enabled ? 'fa-check' : 'fa-xmark' }}" /></span><span>{{ $label }}</span></li>
        @endforeach
    </ul>
    @auth
        @if ($planId)
            <form action="{{ route('billing.subscribe') }}" method="POST">@csrf<input type="hidden" name="plan_id"
                    value="{{ $planId }}"><input type="hidden" name="billing_period" :value="monthlyPrice === 0 ? 'monthly' : billingPeriod"><button type="submit" @class([
                        'flex min-h-12 w-full items-center justify-center rounded-xl px-4 text-sm font-semibold transition',
                        'bg-brand-lime text-brand-forest hover:brightness-95' => $popular,
                        'bg-brand-forest text-white hover:bg-brand-forest-hover' => !$popular,
                    ])>{{ $cta }}
                    ↗</button></form>
        @else<a href="{{ route('billing.index') }}" @class([
            'flex min-h-12 items-center justify-center rounded-xl px-4 text-sm font-semibold',
            'bg-brand-lime text-brand-forest' => $popular,
            'bg-brand-forest text-white' => !$popular,
        ])>{{ $cta }} ↗</a>
        @endif
@else<a href="{{ route('register') }}" @class([
    'flex min-h-12 items-center justify-center rounded-xl px-4 text-sm font-semibold transition',
    'bg-brand-lime text-brand-forest hover:brightness-95' => $popular,
    'bg-brand-forest text-white hover:bg-brand-forest-hover' => !$popular,
])>{{ $cta }} ↗</a>@endauth
</article>
