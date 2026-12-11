@props(['count' => null])

@php
    // Only the business owner on a QRIS plan reviews payments; same rule as the dashboard and route.
    $count ??= \Illuminate\Support\Facades\Gate::allows('manage-finance') && \Illuminate\Support\Facades\Gate::allows('feature-qris')
        ? \App\Models\Order::needsPaymentReview()->count()
        : 0;
@endphp

@if ($count > 0)
    <a href="{{ route('payments.review') }}" data-turbo-frame="app-content" data-testid="payment-review-alert" {{ $attributes->merge(['class' => 'flex items-center justify-between gap-3 px-4 py-3 text-sm border rounded-lg border-accent-500/40 bg-accent-100 text-accent-700 hover:border-accent-500']) }}>
        <span class="flex items-center gap-2 font-semibold"><x-icon class="fa-solid fa-bell" /> {{ $count }} pembayaran QRIS belum masuk. Cek statusnya sebelum pelanggan pergi.</span>
        <span class="font-semibold shrink-0">Cek sekarang <x-icon class="fa-solid fa-arrow-right" /></span>
    </a>
@endif
