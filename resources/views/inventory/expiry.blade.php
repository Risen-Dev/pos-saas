<x-app-layout>
    @section('title', 'Kedaluwarsa')

    <div class="px-4 py-6 mx-auto md:px-6 lg:px-8 max-w-desktop">
        <x-page-header split>
            <div>
                <a href="{{ route('inventory.index') }}" class="inline-flex items-center gap-2 mb-2 text-xs font-semibold text-primary-600 hover:text-primary-700"><x-icon class="text-xs fa-solid fa-arrow-left" /><span>Kembali ke Stok</span></a>
                <h1 class="tracking-[-0.03em] font-heading font-semibold text-2xl md:text-[28px] text-ink-900 leading-tight">Kedaluwarsa</h1>
                <p class="mt-1 text-sm text-ink-700">Batch dicatat saat "Tambah stok" dengan tanggal kedaluwarsa. Sisa per batch diperkirakan dari stok sekarang, dengan anggapan barang lama terjual duluan.</p>
            </div>
            <div class="grid grid-cols-2 gap-3 text-right">
                <div class="px-4 py-3 border rounded-lg bg-surface-0 border-border-200">
                    <p class="text-xs font-semibold text-ink-700">Sudah lewat</p>
                    <p class="mt-1 text-lg font-semibold tabular-nums text-semantic-danger">{{ $expired }}</p>
                </div>
                <div class="px-4 py-3 border rounded-lg bg-surface-0 border-border-200">
                    <p class="text-xs font-semibold text-ink-700">≤ {{ $days }} hari</p>
                    <p class="mt-1 text-lg font-semibold tabular-nums text-accent-700">{{ $soon }}</p>
                </div>
            </div>
        </x-page-header>

        <x-reorder-panel :groups="$reorderGroups ?? collect()" class="mt-4" />

        <form method="get" class="flex flex-wrap items-end gap-3 mt-4">
            <label class="text-sm font-semibold text-ink-900">Peringatan sebelum (hari)<input type="number" name="days" min="1" max="365" value="{{ $days }}" class="block w-28 mt-1 rounded-md min-h-11 border-border-200"></label>
            <button class="px-4 text-sm font-semibold border rounded-md min-h-11 border-border-200 bg-surface-0 hover:bg-surface-100">Terapkan</button>
        </form>

        @if ($batches->isEmpty())
            <div class="p-10 mt-6 text-center border border-dashed rounded-xl border-border-200 bg-surface-0">
                <p class="font-semibold text-ink-900">Belum ada batch dengan tanggal kedaluwarsa.</p>
                <p class="mt-1 text-sm text-ink-700">Isi kolom "Kedaluwarsa" saat Tambah stok di halaman Stok.</p>
            </div>
        @else
            <div class="mt-6 overflow-x-auto border rounded-xl bg-surface-0 border-border-200">
                <table class="min-w-full text-sm" data-testid="expiry-table">
                    <thead class="bg-surface-100">
                        <tr class="text-xs font-semibold text-left text-ink-700">
                            <th class="px-4 py-3">Barang</th><th class="px-4 py-3">Batch</th><th class="px-4 py-3">Kedaluwarsa</th><th class="px-4 py-3 text-right">Perkiraan sisa</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border-200">
                        @foreach ($batches as $batch)
                            @php($daysLeft = (int) $today->diffInDays($batch->expires_at, false))
                            <tr>
                                <td class="px-4 py-3"><p class="font-semibold text-ink-900">{{ $batch->product->product_name }}</p><p class="text-xs text-ink-500">{{ $batch->product->sku }}</p></td>
                                <td class="px-4 py-3 text-ink-700">{{ $batch->batch_code ?: '—' }}<p class="text-xs text-ink-500">Masuk {{ $batch->created_at->format('d M Y') }} · {{ \App\Support\NumberFormat::quantity($batch->quantity) }} {{ $batch->product->base_unit }}</p></td>
                                <td class="px-4 py-3 font-semibold tabular-nums text-ink-900">{{ $batch->expires_at->format('d M Y') }}</td>
                                <td class="px-4 py-3 font-semibold text-right tabular-nums text-ink-900">{{ \App\Support\NumberFormat::quantity($batch->remaining) }} {{ $batch->product->base_unit }}</td>
                                <td class="px-4 py-3">
                                    @if ($daysLeft < 0)
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full whitespace-nowrap bg-red-50 text-semantic-danger">Lewat {{ abs($daysLeft) }} hari</span>
                                    @elseif ($daysLeft <= $days)
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full whitespace-nowrap bg-accent-100 text-accent-700">{{ $daysLeft === 0 ? 'Hari ini' : $daysLeft.' hari lagi' }}</span>
                                    @else
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-primary-50 text-primary-700">Aman</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <form method="post" action="{{ route('inventory.batches.clear', $batch) }}">@csrf @method('PATCH')<button class="px-3 text-xs font-semibold border rounded-md min-h-9 border-border-200 text-ink-700 hover:bg-surface-100">Sudah habis</button></form>
                                        <form method="post" action="{{ route('inventory.batches.clear', $batch) }}">@csrf @method('PATCH')<input type="hidden" name="discard" value="1"><button class="px-3 text-xs font-semibold rounded-md min-h-9 text-semantic-danger hover:bg-red-50">Buang & kurangi stok</button></form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-app-layout>
