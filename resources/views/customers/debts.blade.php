<x-app-layout>
    @section('title', 'Pengingat bon')

    <div class="px-4 py-6 mx-auto md:px-6 lg:px-8 max-w-desktop">
        <x-page-header split>
            <div>
                <a href="{{ route('customers.index') }}" data-turbo-frame="app-content" class="inline-flex items-center gap-2 text-sm font-semibold text-primary-700 hover:text-primary-900">
                    <x-icon class="fa-solid fa-arrow-left" /> Pelanggan & bon
                </a>
                <h1 class="mt-2 tracking-[-0.03em] font-heading font-semibold text-2xl md:text-[28px] text-ink-900 leading-tight">Pengingat bon</h1>
                <p class="mt-1 text-sm text-ink-700">Yang lewat jatuh tempo ada di paling atas. Satu ketukan membuka WhatsApp dengan pesan pengingat yang sudah terisi.</p>
            </div>
            <div class="grid grid-cols-2 gap-3 text-right">
                <div class="px-4 py-3 border rounded-lg bg-surface-0 border-border-200">
                    <p class="text-xs font-semibold text-ink-700">Total bon</p>
                    <p class="mt-1 text-lg font-semibold tabular-nums text-ink-900">Rp {{ number_format($total, 0, ',', '.') }}</p>
                </div>
                <div class="px-4 py-3 border rounded-lg bg-surface-0 border-border-200">
                    <p class="text-xs font-semibold text-ink-700">Perlu ditagih</p>
                    <p class="mt-1 whitespace-nowrap text-lg font-semibold tabular-nums {{ $overdueCount ? 'text-semantic-danger' : 'text-ink-900' }}">{{ $overdueCount }} pelanggan</p>
                </div>
            </div>
        </x-page-header>

        @if ($rows->isEmpty())
            <div class="p-10 mt-6 text-center border border-dashed rounded-xl border-border-200 bg-surface-0">
                <p class="font-semibold text-ink-900">Tidak ada bon yang belum lunas.</p>
                <p class="mt-1 text-sm text-ink-700">Bon baru dicatat dari kasir dengan metode "Catat bon".</p>
            </div>
        @else
            <ul class="mt-6 space-y-3" data-motion-stagger data-testid="debt-reminders">
                @foreach ($rows as $row)
                    <li data-motion-item class="flex flex-col gap-4 p-5 border rounded-xl bg-surface-0 border-border-200 md:flex-row md:items-center md:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('customers.show', $row['customer']) }}" data-turbo-frame="app-content" class="font-semibold text-ink-900 hover:text-primary-700">{{ $row['customer']->name }}</a>
                                <span @class([
                                    'px-2 py-0.5 text-xs font-semibold rounded-full',
                                    'bg-red-50 text-semantic-danger' => $row['status'] === 'overdue',
                                    'bg-accent-100 text-accent-700' => $row['status'] === 'today',
                                    'bg-primary-50 text-primary-700' => $row['status'] === 'upcoming',
                                    'bg-surface-100 text-ink-700' => $row['status'] === 'none',
                                ])>{{ $row['status_label'] }}</span>
                            </div>
                            <p class="mt-1 text-sm text-ink-700">
                                <span class="font-semibold tabular-nums text-ink-900">{{ $row['amount'] }}</span>
                                @if ($row['bon_count']) · {{ $row['bon_count'] }} nota @endif
                                @if ($row['oldest_days'] !== null) · bon tertua {{ $row['oldest_days'] }} hari @endif
                                · {{ $row['phone'] ? '+'.$row['phone'] : 'Belum ada nomor WhatsApp' }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2 shrink-0">
                            <a href="{{ $row['whatsapp_url'] }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center justify-center gap-2 px-4 text-sm font-semibold text-white rounded-md min-h-11 bg-primary-700 hover:bg-brand-forest">
                                <x-icon class="fa-brands fa-whatsapp" /> Ingatkan via WhatsApp
                            </a>
                            <a href="{{ route('customers.show', $row['customer']) }}" data-turbo-frame="app-content"
                                class="inline-flex items-center justify-center px-4 text-sm font-semibold border rounded-md min-h-11 border-border-200 text-ink-700 hover:bg-surface-100">Lihat bon</a>
                        </div>
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 text-xs text-ink-700">Tanpa nomor, WhatsApp tetap terbuka dan kamu bisa memilih kontaknya sendiri. GrowPOS tidak mengirim pesan otomatis.</p>
        @endif
    </div>
</x-app-layout>
