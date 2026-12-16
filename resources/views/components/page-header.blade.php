@props(['split' => false, 'stacked' => false])

<header {{ $attributes->merge(['class' => 'content-card flex flex-col items-start gap-3 p-4 md:px-6 md:py-5 ' . ($stacked ? '' : 'mb-5') . ' ' . ($split ? 'md:flex-row md:flex-wrap md:items-center md:justify-between' : '')]) }}>
    {{ $slot }}
</header>
