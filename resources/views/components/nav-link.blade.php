@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-primary-600 text-sm font-medium leading-5 text-ink-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-100 transition-colors duration-150'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-ink-700 hover:text-primary-700 hover:border-border-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-100 transition-colors duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
