<x-app-layout>
    @section('title', 'Kas & Pengeluaran')

    @php
        $kindMeta = [
            'sale' => ['label' => 'Penjualan', 'icon' => 'fa-receipt', 'badge' => 'bg-primary-50 text-primary-700'],
            'payment' => ['label' => 'Pembayaran Bon', 'icon' => 'fa-hand-holding-dollar', 'badge' => 'bg-primary-50 text-primary-600'],
            'expense' => ['label' => 'Pengeluaran', 'icon' => 'fa-arrow-up-from-bracket', 'badge' => 'bg-red-50 text-semantic-danger'],
            'refund' => ['label' => 'Refund', 'icon' => 'fa-rotate-left', 'badge' => 'bg-accent-100 text-accent-700'],
        ];
    @endphp

    <div class="px-4 py-6 mx-auto md:px-6 lg:px-8 max-w-desktop">
        <x-page-header split>
            <div>
                <div class="flex items-center gap-2 mb-2 text-[10px] font-bold tracking-widest uppercase text-primary-600">
                    <x-icon class="fa-solid fa-book-open" />
                    Operasional Kas
                </div>
                <h1 class="tracking-[-0.03em] font-heading font-semibold text-2xl md:text-[28px] text-ink-900 leading-tight">Kas & Pengeluaran</h1>
                <p class="max-w-2xl mt-1 text-xs leading-relaxed font-body text-ink-700 md:text-sm">
                    Pantau uang tunai yang benar-benar bergerak pada shift. Penjualan, pembayaran bon, refund, dan pengeluaran tercatat dalam satu riwayat.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="openGrowposDialog('cashExpenseModal')"
                    class="inline-flex items-center justify-center h-10 gap-2 px-4 text-xs font-semibold text-white transition-colors rounded-md bg-brand-forest hover:bg-brand-forest-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600">
                    <x-icon class="fa-solid fa-plus" /> Catat pengeluaran
                </button>
                <a href="{{ route('shifts.index') }}"
                    class="inline-flex items-center justify-center h-10 gap-2 px-4 text-xs font-semibold transition-colors border rounded-md border-border-200 text-ink-700 bg-surface-0 hover:bg-surface-100">
                    <x-icon class="fa-solid fa-user-clock" /> Sesi kasir
                </a>
            </div>
        </x-page-header>

        @if ($errors->any())
            <div role="alert" class="p-4 mb-5 border rounded-lg bg-red-50 border-red-100 text-semantic-danger">
                <div class="flex items-center gap-2 mb-2 text-sm font-semibold"><x-icon class="fa-solid fa-circle-exclamation" /> Periksa kembali data berikut</div>
                <ul class="pl-5 space-y-1 text-xs list-disc">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 mb-6 sm:grid-cols-2 xl:grid-cols-4" data-motion-stagger>
            <div class="p-5 border rounded-lg shadow-sm bg-surface-0 border-border-200">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-[10px] font-bold tracking-widest uppercase text-ink-400">Kas Shift Saat Ini</span>
                    <span class="flex items-center justify-center w-8 h-8 rounded-md bg-primary-50 text-primary-600"><x-icon class="fa-solid fa-wallet" /></span>
                </div>
                <p class="font-mono text-xl font-semibold text-ink-900">{{ $currentCash === null ? '—' : 'Rp '.number_format($currentCash, 0, ',', '.') }}</p>
                <p class="mt-1 text-[11px] text-ink-400">{{ $currentShift ? 'Shift #'.$currentShift->id.' · '.($currentShift->user?->name ?? 'Admin') : 'Belum ada shift admin yang terbuka' }}</p>
            </div>

            <div class="p-5 border rounded-lg shadow-sm bg-surface-0 border-border-200">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-[10px] font-bold tracking-widest uppercase text-ink-400">Kas Masuk Hari Ini</span>
                    <span class="flex items-center justify-center w-8 h-8 rounded-md bg-primary-50 text-primary-600"><x-icon class="fa-solid fa-arrow-down" /></span>
                </div>
                <p class="font-mono text-xl font-semibold text-primary-600">Rp {{ number_format($todayIn, 0, ',', '.') }}</p>
                <p class="mt-1 text-[11px] text-ink-400">Penjualan tunai dan pembayaran bon</p>
            </div>

            <div class="p-5 border rounded-lg shadow-sm bg-surface-0 border-border-200">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-[10px] font-bold tracking-widest uppercase text-ink-400">Kas Keluar Hari Ini</span>
                    <span class="flex items-center justify-center w-8 h-8 rounded-md bg-red-50 text-semantic-danger"><x-icon class="fa-solid fa-arrow-up" /></span>
                </div>
                <p class="font-mono text-xl font-semibold text-semantic-danger">Rp {{ number_format($todayOut, 0, ',', '.') }}</p>
                <p class="mt-1 text-[11px] text-ink-400">Pengeluaran operasional dan refund</p>
            </div>

            <div class="p-5 border rounded-lg shadow-sm bg-surface-0 border-border-200">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-[10px] font-bold tracking-widest uppercase text-ink-400">Net Hari Ini</span>
                    <span class="flex items-center justify-center w-8 h-8 rounded-md bg-accent-100 text-accent-700"><x-icon class="fa-solid fa-scale-balanced" /></span>
                </div>
                <p class="font-mono text-xl font-semibold {{ ($todayIn - $todayOut) >= 0 ? 'text-ink-900' : 'text-semantic-danger' }}">{{ ($todayIn - $todayOut) < 0 ? '-Rp ' . number_format(abs($todayIn - $todayOut), 0, ',', '.') : 'Rp ' . number_format($todayIn - $todayOut, 0, ',', '.') }}</p>
                <p class="mt-1 text-[11px] text-ink-400">Kas masuk dikurangi kas keluar</p>
            </div>
        </div>

        <div data-motion-stagger>
            <section class="overflow-hidden border rounded-lg shadow-sm bg-surface-0 border-border-200">
                <div class="flex flex-col justify-between gap-3 p-5 border-b sm:flex-row sm:items-center border-border-200">
                    <div>
                        <h2 class="text-base font-semibold font-heading text-ink-900">Riwayat Mutasi Kas</h2>
                        <p class="mt-0.5 text-[11px] text-ink-400">30 mutasi terbaru per halaman.</p>
                    </div>
                    <span class="inline-flex items-center self-start gap-2 px-2.5 py-1 text-[10px] font-semibold rounded-full bg-surface-100 text-ink-700 sm:self-auto">
                        <x-icon class="fa-solid fa-clock-rotate-left" /> {{ $entries->total() }} catatan
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <div class="data-table-frame" role="region" tabindex="0" aria-label="Tabel data. Geser horizontal untuk melihat kolom lainnya."><table class="data-table w-full text-left">
                        <thead class="border-b bg-surface-100 border-border-200">
                            <tr>
                                <th class="px-5 py-3 text-[10px] font-bold tracking-wider uppercase text-ink-400">Waktu</th>
                                <th class="px-5 py-3 text-[10px] font-bold tracking-wider uppercase text-ink-400">Jenis</th>
                                <th class="px-5 py-3 text-[10px] font-bold tracking-wider uppercase text-ink-400">Keterangan</th>
                                <th class="px-5 py-3 text-[10px] font-bold tracking-wider uppercase text-ink-400">Referensi</th>
                                <th class="px-5 py-3 text-[10px] font-bold tracking-wider uppercase text-right text-ink-400">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-200">
                            @forelse ($entries as $entry)
                                @php($meta = $kindMeta[$entry->kind] ?? ['label' => ucfirst($entry->kind), 'icon' => 'fa-circle', 'badge' => 'bg-surface-100 text-ink-700'])
                                <tr class="transition-colors hover:bg-surface-100/60">
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <p class="text-xs font-semibold text-ink-900">{{ $entry->created_at->format('d M Y') }}</p>
                                        <p class="text-[10px] text-ink-400">{{ $entry->created_at->format('H:i') }} · Shift #{{ $entry->shift_id }}</p>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-semibold {{ $meta['badge'] }}">
                                            <x-icon class="fa-solid {{ $meta['icon'] }}" />{{ $meta['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 min-w-[220px]">
                                        <p class="text-xs leading-relaxed text-ink-700">{{ $entry->reason ?: '—' }}</p>
                                        <p class="mt-1 text-[10px] text-ink-400">{{ $entry->user?->name ?? 'User #'.$entry->user_id }}</p>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        @if($entry->order)
                                            <a href="{{ route('orders.show', $entry->order) }}" class="app-inline-link text-xs">{{ $entry->order->invoice_number }}</a>
                                        @else
                                            <span class="text-xs text-ink-400">Operasional</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-right whitespace-nowrap">
                                        <span class="font-mono text-sm font-semibold {{ $entry->amount >= 0 ? 'text-primary-600' : 'text-semantic-danger' }}">
                                            {{ $entry->amount >= 0 ? '+' : '-' }}Rp {{ number_format(abs((float) $entry->amount), 0, ',', '.') }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-16 text-center">
                                    <div class="flex items-center justify-center w-12 h-12 mx-auto mb-3 rounded-full bg-surface-100 text-ink-400"><x-icon class="fa-solid fa-book-open" /></div>
                                    <p class="text-sm font-semibold text-ink-900">Belum ada mutasi kas</p>
                                    <p class="max-w-sm mx-auto mt-1 text-xs leading-relaxed text-ink-400">Penjualan dan aktivitas kas baru akan muncul di sini. Penjualan lama tetap diperhitungkan pada saldo shift.</p>
                                </td></tr>
                            @endforelse
                        </tbody>
                    </table></div>
                </div>

                @if($entries->hasPages())
                    <div class="px-5 py-4 border-t border-border-200">{{ $entries->links() }}</div>
                @endif
            </section>
        </div>

        <div data-dialog id="cashExpenseModal"
            @class(['fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-900/40 backdrop-blur-[2px]', 'hidden' => !$errors->any()])>
            <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto p-5 border rounded-lg shadow-xl bg-surface-0 border-border-200">
                <div class="flex items-start justify-between gap-4 pb-4 mb-4 border-b border-border-200">
                    <div>
                        <h2 class="text-base font-semibold font-heading text-ink-900">Catat pengeluaran</h2>
                        <p class="mt-1 text-xs leading-relaxed text-ink-400">Pengeluaran mengurangi saldo shift yang aktif.</p>
                    </div>
                    <button type="button" data-dialog-close onclick="closeGrowposDialog('cashExpenseModal')"
                        class="inline-flex items-center justify-center w-9 h-9 text-ink-500 rounded-md hover:bg-surface-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-600"
                        aria-label="Tutup">&times;</button>
                </div>

                @if (!$currentShift)
                    <div class="p-3 mb-4 text-xs leading-relaxed border rounded-md bg-accent-100/50 border-accent-500/20 text-accent-700">
                        <x-icon class="mr-1 fa-solid fa-triangle-exclamation" /> Mulai shift terlebih dahulu untuk mencatat pengeluaran.
                    </div>
                @endif

                <form action="{{ route('cash.expenses') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="operation_key" value="{{ old('operation_key', (string) Illuminate\Support\Str::uuid()) }}">
                    <div>
                        <label for="cash_amount" class="block mb-1.5 text-xs font-semibold text-ink-700">Nominal</label>
                        <div class="relative">
                            <span class="absolute text-xs font-semibold -translate-y-1/2 left-3 top-1/2 text-ink-400">Rp</span>
                            <input id="cash_amount" type="text" data-rupiah-input name="amount" min="1" max="999999999999" required value="{{ old('amount') }}"
                                class="w-full h-11 pl-10 pr-3 text-sm border rounded-md border-border-200 bg-surface-0 text-ink-900 focus:border-primary-500 focus:ring-primary-500"
                                placeholder="0">
                        </div>
                    </div>
                    <div>
                        <label for="cash_reason" class="block mb-1.5 text-xs font-semibold text-ink-700">Keperluan</label>
                        <textarea id="cash_reason" name="reason" maxlength="500" required rows="3"
                            class="w-full px-3 py-2.5 text-sm border rounded-md resize-none border-border-200 bg-surface-0 text-ink-900 focus:border-primary-500 focus:ring-primary-500"
                            placeholder="Contoh: beli gas, parkir, ongkir">{{ old('reason') }}</textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" data-dialog-close onclick="closeGrowposDialog('cashExpenseModal')"
                            class="h-10 px-4 text-xs font-semibold border rounded-md border-border-200 text-ink-700 hover:bg-surface-100">Batal</button>
                        <button type="submit" @disabled(!$currentShift)
                            class="inline-flex items-center justify-center h-10 gap-2 px-4 text-xs font-semibold text-white transition-colors rounded-md bg-brand-forest hover:bg-brand-forest-hover disabled:cursor-not-allowed disabled:opacity-50">
                            Simpan pengeluaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
