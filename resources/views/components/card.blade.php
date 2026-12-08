<div {{ $attributes->merge(['class' => 'content-card']) }}>
    @if (isset($title))
        <div class="px-5 py-4 font-semibold text-ink-900 border-b border-border-200">
            {{ $title }}
        </div>
    @endif
    <div class="p-5">
        {{ $slot }}
    </div>
</div>
