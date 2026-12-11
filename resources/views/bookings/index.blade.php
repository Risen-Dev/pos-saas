<x-app-layout>
    @section('title', 'Booking')
    @php
        $badges = [
            'scheduled' => 'bg-primary-50 text-primary-700',
            'done' => 'bg-surface-100 text-ink-700',
            'cancelled' => 'bg-red-50 text-semantic-danger',
            'no_show' => 'bg-accent-100 text-accent-700',
        ];
        $isToday = $date->isToday();
    @endphp

    <div class="px-4 py-6 mx-auto md:px-6 lg:px-8 max-w-desktop">
        <x-page-header split>
            <div>
                <h1 class="tracking-[-0.03em] font-heading font-semibold text-2xl md:text-[28px] text-ink-900 leading-tight">Booking</h1>
                <p class="mt-1 text-sm text-ink-700">Catat janji pelanggan, lalu ubah jadi transaksi saat layanan dimulai. Petugas, layanan, dan pelanggan langsung terisi di kasir.</p>
            </div>
            <form method="get" action="{{ route('bookings.index') }}" data-turbo-frame="app-content" class="flex items-end gap-2 shrink-0">
                <a href="{{ route('bookings.index', ['date' => $date->copy()->subDay()->toDateString()]) }}" data-turbo-frame="app-content" aria-label="Hari sebelumnya" class="inline-flex items-center justify-center border rounded-md min-h-11 w-11 border-border-200 bg-surface-0 text-ink-700 hover:bg-surface-100"><x-icon class="fa-solid fa-chevron-left" /></a>
                <label class="text-xs font-semibold text-ink-700">Tanggal<input type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.requestSubmit()" class="block mt-1 rounded-md min-h-11 border-border-200"></label>
                <a href="{{ route('bookings.index', ['date' => $date->copy()->addDay()->toDateString()]) }}" data-turbo-frame="app-content" aria-label="Hari berikutnya" class="inline-flex items-center justify-center border rounded-md min-h-11 w-11 border-border-200 bg-surface-0 text-ink-700 hover:bg-surface-100"><x-icon class="fa-solid fa-chevron-right" /></a>
                @unless ($isToday)
                    <a href="{{ route('bookings.index') }}" data-turbo-frame="app-content" class="inline-flex items-center px-3 text-sm font-semibold min-h-11 text-primary-700">Hari ini</a>
                @endunless
            </form>
        </x-page-header>

        <div class="grid gap-6 mt-6 lg:grid-cols-[minmax(0,1fr)_360px]">
            <section>
                <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
                    <h2 class="text-base font-semibold text-ink-900">{{ $isToday ? 'Hari ini, ' : '' }}{{ $date->translatedFormat('l, d M Y') }}</h2>
                    <p class="text-sm text-ink-700">{{ $bookings->where('status', 'scheduled')->count() }} terjadwal @if ($upcoming) · {{ $upcoming }} lagi dalam 7 hari ke depan @endif</p>
                </div>
                @if ($bookings->isEmpty())
                    <div class="p-10 text-center border border-dashed rounded-xl border-border-200 bg-surface-0">
                        <p class="font-semibold text-ink-900">Belum ada booking di tanggal ini.</p>
                        <p class="mt-1 text-sm text-ink-700">Isi formulir di samping untuk mencatat janji pelanggan.</p>
                    </div>
                @else
                    <ul class="space-y-3" data-motion-stagger data-testid="booking-list">
                        @foreach ($bookings as $booking)
                            <li data-motion-item class="flex flex-col gap-4 p-5 border rounded-xl bg-surface-0 border-border-200">
                                <div class="flex min-w-0 gap-4">
                                    <div class="text-center shrink-0 w-16">
                                        <p class="text-lg font-semibold tabular-nums text-ink-900">{{ $booking->starts_at->format('H:i') }}</p>
                                        <p class="text-xs tabular-nums text-ink-700">s.d. {{ $booking->endsAt()->format('H:i') }}</p>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="font-semibold text-ink-900">{{ $booking->customer_name }}</p>
                                            <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $badges[$booking->status] ?? $badges['done'] }}">{{ \App\Models\Booking::STATUSES[$booking->status] ?? $booking->status }}</span>
                                            @isset($clashes[$booking->id])
                                                <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-red-50 text-semantic-danger"><x-icon class="fa-solid fa-triangle-exclamation" /> Jadwal petugas bentrok</span>
                                            @endisset
                                        </div>
                                        <p class="mt-1 text-sm text-ink-700">
                                            {{ $booking->product?->product_name ?? 'Layanan dihapus' }}
                                            · {{ $booking->staff?->name ?? 'Petugas belum dipilih' }}
                                            @if ($booking->customer_phone) · {{ $booking->customer_phone }} @endif
                                        </p>
                                        @if ($booking->notes)<p class="mt-1 text-xs text-ink-700">{{ $booking->notes }}</p>@endif
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2 pl-20">
                                    @if ($booking->status === 'scheduled')
                                        @if ($booking->product)
                                            <a href="{{ route('pos.index', ['booking' => $booking->id]) }}" data-turbo-frame="_top"
                                                class="inline-flex items-center justify-center gap-2 px-4 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover">
                                                <x-icon class="fa-solid fa-cash-register" /> Jadikan transaksi
                                            </a>
                                        @endif
                                        <form method="post" action="{{ route('bookings.update', $booking) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="no_show"><button class="px-3 text-sm font-semibold border rounded-md min-h-11 border-border-200 text-ink-700 hover:bg-surface-100">Tidak datang</button></form>
                                        <form method="post" action="{{ route('bookings.update', $booking) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="cancelled"><button class="px-3 text-sm font-semibold border rounded-md min-h-11 border-border-200 text-semantic-danger hover:bg-red-50">Batal</button></form>
                                    @elseif ($booking->order_id)
                                        <a href="{{ route('orders.show', $booking->order_id) }}" data-turbo-frame="app-content" class="inline-flex items-center px-4 text-sm font-semibold border rounded-md min-h-11 border-border-200 text-ink-700 hover:bg-surface-100">Lihat transaksi</a>
                                    @else
                                        <form method="post" action="{{ route('bookings.update', $booking) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="scheduled"><button class="px-3 text-sm font-semibold border rounded-md min-h-11 border-border-200 text-ink-700 hover:bg-surface-100">Jadwalkan lagi</button></form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <aside>
                <form method="post" action="{{ route('bookings.store') }}" class="p-5 space-y-4 border rounded-xl bg-surface-0 border-border-200" data-testid="booking-form">
                    @csrf
                    <h2 class="text-base font-semibold text-ink-900">Catat booking</h2>
                    @if ($services->isEmpty())
                        <p class="text-sm text-ink-700">Tambahkan layanan jasa di katalog dulu, lalu kembali ke sini.</p>
                    @else
                        <div class="grid grid-cols-2 gap-3">
                            <label class="text-sm font-semibold text-ink-900">Tanggal<input type="date" name="date" required value="{{ old('date', $date->toDateString()) }}" class="block w-full mt-1 rounded-md min-h-11 border-border-200"></label>
                            <label class="text-sm font-semibold text-ink-900">Jam<input type="time" name="time" required value="{{ old('time') }}" class="block w-full mt-1 rounded-md min-h-11 border-border-200"></label>
                        </div>
                        @error('time')<p class="text-sm text-semantic-danger">{{ $message }}</p>@enderror
                        <label class="block text-sm font-semibold text-ink-900">Nama pelanggan<input name="customer_name" required maxlength="120" value="{{ old('customer_name') }}" class="block w-full mt-1 rounded-md min-h-11 border-border-200"></label>
                        @error('customer_name')<p class="text-sm text-semantic-danger">{{ $message }}</p>@enderror
                        <label class="block text-sm font-semibold text-ink-900">No. WhatsApp (opsional)<input name="customer_phone" inputmode="tel" maxlength="30" value="{{ old('customer_phone') }}" class="block w-full mt-1 rounded-md min-h-11 border-border-200"><span class="block mt-1 text-xs font-normal text-ink-700">Kalau nomornya sudah terdaftar, pelanggan otomatis terpilih di kasir.</span></label>
                        <label class="block text-sm font-semibold text-ink-900">Layanan<select name="product_id" required class="block w-full mt-1 rounded-md min-h-11 border-border-200">
                            @foreach ($services as $service)<option value="{{ $service->id }}" @selected(old('product_id') == $service->id)>{{ $service->product_name }}{{ $service->duration_minutes ? ' · '.$service->duration_minutes.' menit' : '' }}</option>@endforeach
                        </select></label>
                        @error('product_id')<p class="text-sm text-semantic-danger">{{ $message }}</p>@enderror
                        <label class="block text-sm font-semibold text-ink-900">Petugas<select name="staff_id" class="block w-full mt-1 rounded-md min-h-11 border-border-200">
                            <option value="">Belum dipilih</option>
                            @foreach ($staff as $person)<option value="{{ $person->id }}" @selected(old('staff_id') == $person->id)>{{ $person->name }}</option>@endforeach
                        </select></label>
                        <label class="block text-sm font-semibold text-ink-900">Catatan (opsional)<input name="notes" maxlength="300" value="{{ old('notes') }}" class="block w-full mt-1 rounded-md min-h-11 border-border-200"></label>
                        <button class="w-full px-4 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover">Simpan booking</button>
                    @endif
                </form>
            </aside>
        </div>
    </div>
</x-app-layout>
