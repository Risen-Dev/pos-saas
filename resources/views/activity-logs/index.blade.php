<x-app-layout>
    @section('title', 'Riwayat perubahan')

    <div class="max-w-6xl px-4 py-6 mx-auto space-y-5 sm:px-6 lg:px-8">
        <x-page-header stacked>
            <div>
                <h1 class="tracking-[-0.03em] text-2xl font-semibold text-ink-900">Riwayat perubahan</h1>
                <p class="mt-1 text-sm text-ink-700">Perubahan yang dicatat untuk bisnis ini, terbaru lebih dulu.</p>
            </div>
        </x-page-header>

        <form method="GET" action="{{ route('activity-logs.index') }}" class="flex flex-col gap-3 md:flex-row md:items-end">
            <label class="w-full min-w-0 text-sm font-medium text-ink-700 md:flex-1">
                Cari aktivitas
                <input type="search" name="search" value="{{ request('search') }}" maxlength="120"
                    placeholder="Pelaku, tindakan, atau detail"
                    class="block w-full min-h-11 mt-1 rounded-md border-border-200">
            </label>
            <label class="w-full text-sm font-medium text-ink-700 md:w-64">
                Jenis perubahan
                <select name="action" class="block w-full min-h-11 mt-1 rounded-md border-border-200">
                    <option value="">Semua perubahan</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(request('action') === $action)>{{ str($action)->replace(['.', '_'], ' ')->headline() }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex gap-2">
                <button class="inline-flex items-center justify-center min-h-11 px-4 text-sm font-semibold text-white rounded-md bg-primary-700 hover:bg-primary-800">Terapkan</button>
                @if (request()->filled('search') || request()->filled('action'))
                    <a href="{{ route('activity-logs.index') }}" class="inline-flex items-center justify-center min-h-11 px-4 text-sm font-semibold rounded-md bg-surface-100 text-ink-700 hover:bg-border-200">Hapus filter</a>
                @endif
            </div>
        </form>

        <section aria-label="Daftar perubahan" class="overflow-hidden bg-white border rounded-lg border-border-200">
            <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-border-200">
                <p class="text-sm text-ink-700">{{ number_format($logs->total(), 0, ',', '.') }} aktivitas</p>
                <p class="text-xs text-ink-700">Maksimal 30 per halaman</p>
            </div>
            <ol class="divide-y divide-border-200">
                @forelse ($logs as $log)
                    <li class="grid gap-2 p-4 sm:grid-cols-[180px_minmax(0,1fr)] sm:gap-5">
                        <time datetime="{{ $log->created_at->toIso8601String() }}" class="text-sm font-medium text-ink-700">
                            {{ $log->created_at->timezone(config('app.timezone'))->translatedFormat('d M Y, H:i') }}
                        </time>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="text-sm font-semibold text-ink-900">{{ $log->user?->name ?? ($log->user_id ? 'Pengguna tidak tersedia' : 'Sistem GrowPOS') }}</span>
                                <span class="px-2 py-0.5 text-xs font-medium rounded-full bg-surface-100 text-ink-700">{{ str($log->action)->replace(['.', '_'], ' ')->headline() }}</span>
                            </div>
                            @if ($log->description)
                                <p class="mt-1 text-sm leading-relaxed text-ink-700 break-words">{{ $log->description }}</p>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-12 text-center">
                        <h2 class="text-base font-semibold text-ink-900">Belum ada aktivitas</h2>
                        <p class="mt-1 text-sm text-ink-700">Perubahan yang dicatat akan muncul di sini.</p>
                    </li>
                @endforelse
            </ol>
            @if ($logs->hasPages())
                <nav class="px-4 py-3 border-t border-border-200" aria-label="Halaman riwayat perubahan">
                    {{ $logs->links() }}
                </nav>
            @endif
        </section>
    </div>
</x-app-layout>
