@props(['type' => 'submit', 'variant' => 'primary'])

@php
    $classes = [
        'primary' => 'border-brand-forest bg-brand-forest text-white hover:bg-brand-forest-hover active:bg-brand-forest-hover focus-visible:ring-primary-100',
        'danger' => 'border-semantic-danger bg-semantic-danger text-white hover:opacity-90 active:opacity-80 focus-visible:ring-red-100',
        'success' => 'border-semantic-success bg-semantic-success text-white hover:opacity-90 active:opacity-80 focus-visible:ring-green-100',
        'secondary' => 'border-pos-border bg-white text-ink-900 hover:border-pos-border-hover hover:bg-pos-hover active:bg-border-200 focus-visible:ring-primary-100',
    ][$variant] ?? 'border-brand-forest bg-brand-forest text-white hover:bg-brand-forest-hover active:bg-brand-forest-hover focus-visible:ring-primary-100';
@endphp

<button type="{{ $type }}"
    {{ $attributes->merge(['class' => "inline-flex min-h-11 items-center justify-center gap-2 rounded-md border px-4 py-2 text-sm font-semibold shadow-sm transition duration-150 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-white disabled:cursor-not-allowed disabled:opacity-50 $classes"]) }}>
    {{ $slot }}
</button>
