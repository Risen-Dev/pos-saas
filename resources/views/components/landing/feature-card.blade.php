@props(['title', 'desc', 'eyebrow' => '', 'image' => null, 'variant' => 'large', 'icon' => 'fa-arrow-up-right'])
@php
    $dark = $variant === 'dark';
    $large = $variant === 'large';
@endphp
<article @class([
    'group relative flex h-full min-h-[340px] flex-col overflow-hidden rounded-2xl p-7 transition duration-300 sm:p-9',
    'bg-brand-forest text-white' => $dark,
    'bg-white text-ink-900 ring-1 ring-pos-border hover:-translate-y-1 hover:shadow-lg' => !$dark,
    'hover:-translate-y-1 hover:shadow-lg' => $dark,
    'lg:min-h-[440px]' => $large,
])>
    <div class="relative z-10 max-w-md">
        <p @class([
            'mb-5 text-xs font-medium tabular-nums',
            'text-brand-lime' => $dark,
            'text-primary-600' => !$dark,
        ])>{{ $eyebrow }}</p>
        <h3 class="font-heading max-w-sm text-3xl font-semibold leading-[1.1] tracking-[-0.035em] sm:text-[2rem]">
            {{ $title }}</h3>
        <p @class([
            'mt-4 max-w-sm text-sm leading-7',
            'text-white/70' => $dark,
            'text-pos-muted' => !$dark,
        ])>{{ $desc }}</p>
    </div>
    @if ($image)
        <div
            class="relative -mb-9 -mr-9 mt-8 min-h-[320px] flex-1 overflow-hidden rounded-tl-2xl bg-pos-canvas ring-1 ring-pos-border sm:min-h-[360px]">
            <img src="{{ asset('img/' . $image) }}" loading="lazy" alt="Pratinjau fitur {{ $title }}"
                class="absolute inset-0 h-full w-full object-cover object-left-top transition-transform duration-700 group-hover:scale-[1.02]"
                onerror="this.style.display='none'">
        </div>
    @elseif ($slot->isNotEmpty())
        <div class="relative z-10 mt-auto pt-10">{{ $slot }}</div>
    @else
        <div class="mt-auto flex justify-end pt-10">
            <span @class([
                'flex h-14 w-14 items-center justify-center rounded-2xl text-lg transition group-hover:-translate-y-1',
                'bg-brand-lime text-brand-forest' => $dark,
                'bg-brand-lime-soft text-primary-600' => !$dark,
            ]) aria-hidden="true"><x-icon class="fa-solid {{ $icon }}" /></span>
        </div>
    @endif
</article>
