@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex gap-2 items-center justify-between">

        @if ($paginator->onFirstPage())
            <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-ink-700 bg-white border border-border-200 cursor-not-allowed leading-5 rounded-md dark:text-ink-400 dark:bg-gray-700 dark:border-gray-600">
                {!! __('pagination.previous') !!}
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center px-4 py-2 text-sm font-medium text-ink-900 bg-white border border-border-200 leading-5 rounded-md hover:text-ink-700 focus:outline-none focus:ring ring-border-200 focus:border-primary-100 active:bg-surface-100 active:text-ink-900 transition ease-in-out duration-150 dark:bg-brand-forest dark:border-gray-600 dark:text-gray-200 dark:focus:border-primary-600 dark:active:bg-gray-700 dark:active:text-ink-400 hover:bg-surface-100 dark:hover:bg-brand-forest dark:hover:text-gray-200">
                {!! __('pagination.previous') !!}
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center px-4 py-2 text-sm font-medium text-ink-900 bg-white border border-border-200 leading-5 rounded-md hover:text-ink-700 focus:outline-none focus:ring ring-border-200 focus:border-primary-100 active:bg-surface-100 active:text-ink-900 transition ease-in-out duration-150 dark:bg-brand-forest dark:border-gray-600 dark:text-gray-200 dark:focus:border-primary-600 dark:active:bg-gray-700 dark:active:text-ink-400 hover:bg-surface-100 dark:hover:bg-brand-forest dark:hover:text-gray-200">
                {!! __('pagination.next') !!}
            </a>
        @else
            <span class="inline-flex items-center px-4 py-2 text-sm font-medium text-ink-700 bg-white border border-border-200 cursor-not-allowed leading-5 rounded-md dark:text-ink-400 dark:bg-gray-700 dark:border-gray-600">
                {!! __('pagination.next') !!}
            </span>
        @endif

    </nav>
@endif
