@props(['disabled' => false])

<input @disabled($disabled)
    {{ $attributes->merge(['class' => 'min-h-11 rounded-md border border-border-200 bg-surface-0 px-3 text-sm text-ink-900 placeholder:text-ink-400 shadow-sm transition-colors focus:border-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-100 disabled:cursor-not-allowed disabled:bg-surface-100 disabled:opacity-60']) }}>
