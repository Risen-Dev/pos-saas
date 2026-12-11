@props(['groups'])

{{-- "Pesan ulang": one draft purchase order per supplier for items at or below their minimum stock. --}}
@if ($groups->isNotEmpty())
    @php($total = $groups->sum(fn ($group) => count($group['lines'])))
    <section aria-labelledby="reorder-heading" data-testid="reorder-panel" {{ $attributes->merge(['class' => 'p-4 space-y-3 border rounded-lg border-accent-100 bg-accent-100/50']) }}>
        <div>
            <h2 id="reorder-heading" class="text-sm font-semibold text-ink-900"><x-icon class="mr-1 text-accent-700 fa-solid fa-circle-exclamation" /> {{ $total }} barang stok menipis</h2>
            <p class="mt-1 text-xs text-ink-700">Buat draf belanja stok sekali klik. Barang dikelompokkan ke pemasok tempat terakhir dibeli; draf baru tersimpan setelah Anda periksa.</p>
        </div>
        <ul class="space-y-2">
            @foreach ($groups as $group)
                <li class="flex flex-wrap items-center justify-between gap-3 p-3 bg-white border rounded-md border-border-200">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-ink-900">{{ $group['supplier']?->name ?? 'Belum ada pemasok' }}</p>
                        <p class="text-xs truncate text-ink-700">{{ collect($group['lines'])->pluck('product_name')->take(4)->implode(', ') }}{{ count($group['lines']) > 4 ? ' +' . (count($group['lines']) - 4) . ' lainnya' : '' }}</p>
                    </div>
                    <a href="{{ route('purchases.create', ['reorder' => $group['key']]) }}" data-turbo-frame="app-content"
                        class="inline-flex items-center justify-center gap-2 px-4 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 shrink-0">
                        <x-icon class="fa-solid fa-cart-flatbed" /> Pesan ulang {{ count($group['lines']) }} barang
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
