@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-primary-600 text-start text-base font-medium text-primary-700 bg-primary-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-100 transition-colors duration-150'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-ink-700 hover:text-ink-900 hover:bg-surface-100 hover:border-border-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-100 transition-colors duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
