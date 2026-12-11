<x-app-layout>
    @section('title', 'Detail Pelanggan')
    <div class="max-w-6xl p-4 mx-auto space-y-4 sm:p-6" x-data="{ copied: false, async copyCard(url) { try { await navigator.clipboard.writeText(url); this.copied = true; setTimeout(() => this.copied = false, 1800); } catch { window.prompt('Salin tautan kartu', url); } } }">
        <x-page-header stacked>
            <div>
                <a href="{{ route('customers.index') }}" class="app-action-link">Kembali ke pelanggan</a>
                <h1 class="tracking-[-0.03em] mt-2 text-2xl font-semibold">{{ $customer->name }}</h1>
                <p class="mt-1 text-sm text-ink-700">{{ $customer->phone ?: 'Nomor kontak belum diisi' }}</p>
            </div>
        </x-page-header>
        <dl class="grid gap-4 sm:grid-cols-3">
            @can('feature-loyalty')
            <div class="p-5 bg-white border rounded-lg border-border-200"><dt>Status</dt><dd class="mt-2 font-bold">{{ $customer->is_member ? 'Member' : 'Pelanggan umum' }}</dd></div>
            <div class="p-5 bg-white border rounded-lg border-border-200"><dt>{{ $loyaltyProgramType === 'stamps' ? 'Stamp loyalitas' : 'Poin loyalitas' }}</dt><dd class="mt-2 font-bold">{{ number_format($loyaltyBalance,0,',','.') }} {{ $loyaltyProgramType === 'stamps' ? 'stamp' : 'poin' }}</dd></div>
            @endcan
            <div class="p-5 bg-white border rounded-lg border-border-200"><dt>Sisa piutang</dt><dd class="mt-2 font-bold">Rp {{ number_format($customer->total_debt,0,',','.') }}</dd></div>
        </dl>
        @if (in_array(auth()->user()->role, ['admin', 'manager'], true))
            <form method="post" action="{{ route('customers.terms', $customer) }}" class="p-5 bg-white border rounded-lg border-border-200" data-testid="customer-terms">
                @csrf @method('PATCH')
                <h2 class="font-semibold">Harga & batas bon</h2>
                <p class="mt-1 text-sm text-ink-700">Grup harga memakai harga khusus produk (mis. Reseller). Batas bon menolak transaksi bon baru bila sisa bon melebihi batas. Kosongkan bila tidak dipakai.</p>
                <div class="flex flex-wrap items-end gap-3 mt-4">
                    @module('wholesale')
                    <label class="text-sm font-semibold text-ink-900">Grup harga<input name="price_group" list="customer-price-groups" maxlength="30" value="{{ old('price_group', $customer->price_group) }}" placeholder="Mis. Reseller" class="block w-48 mt-1 rounded-md min-h-11 border-border-200"></label>
                    <datalist id="customer-price-groups">@foreach (\App\Models\Customer::where('tenant_id', $customer->tenant_id)->whereNotNull('price_group')->distinct()->pluck('price_group')->push('Reseller')->unique() as $name)<option value="{{ $name }}"></option>@endforeach</datalist>
                    @else
                    <input type="hidden" name="price_group" value="{{ $customer->price_group }}">
                    @endmodule
                    <label class="text-sm font-semibold text-ink-900">Batas bon (Rp)<input name="credit_limit" type="text" data-rupiah-input value="{{ old('credit_limit', $customer->credit_limit !== null ? (int) $customer->credit_limit : '') }}" placeholder="Tanpa batas" class="block w-48 mt-1 rounded-md min-h-11 border-border-200"></label>
                    <button class="px-4 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover">Simpan</button>
                </div>
                @if ($customer->credit_limit !== null)
                    <p class="mt-3 text-sm text-ink-700">Sisa ruang bon: <strong class="tabular-nums text-ink-900">Rp {{ number_format(max(0, $customer->credit_limit - $customer->total_debt), 0, ',', '.') }}</strong></p>
                @endif
                @error('credit_limit')<p class="mt-2 text-sm text-semantic-danger">{{ $message }}</p>@enderror
            </form>
        @endif
        @can('feature-loyalty')
            @if ($customer->is_member && $loyaltyCardUrl)
                <section class="p-5 space-y-3 bg-white border rounded-lg border-border-200">
                    <div>
                        <h2 class="font-semibold">Kartu loyalitas digital</h2>
                        <p class="mt-1 text-sm text-ink-700">Kode member: <strong>{{ $customer->loyalty_member_code }}</strong></p>
                    </div>
                    <label class="block text-xs font-semibold">Tautan kartu
                        <input readonly value="{{ $loyaltyCardUrl }}" class="block w-full mt-1 text-sm rounded-md border-border-200" aria-label="Tautan kartu loyalitas">
                    </label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="copyCard(@js($loyaltyCardUrl))" class="inline-flex items-center min-h-11 px-4 text-sm font-semibold text-white rounded-md bg-primary-700 hover:bg-primary-900"> <span x-text="copied ? 'Tautan tersalin' : 'Salin tautan'"></span></button>
                        @if ($whatsappShareUrl)
                            <a href="{{ $whatsappShareUrl }}" target="_blank" rel="noopener noreferrer" class="app-action-link text-sm text-ink-900">Bagikan lewat WhatsApp</a>
                        @endif
                        <a href="{{ $loyaltyCardUrl }}" target="_blank" rel="noopener noreferrer" class="app-action-link text-sm text-ink-900">Lihat kartu</a>
                    </div>
                    <p class="text-xs text-ink-700">Admin meninjau pesan di WhatsApp lalu mengirimkannya. Tautan ini tetap sama untuk pembelian berikutnya.</p>
                </section>
            @elseif ($customer->phone)
                <form method="POST" action="{{ route('customers.loyalty.join', $customer) }}" class="flex flex-wrap items-center justify-between gap-3 p-5 bg-white border rounded-lg border-border-200">
                    @csrf
                    <div><h2 class="font-semibold">Buat kartu loyalitas</h2><p class="mt-1 text-sm text-ink-700">Pelanggan dapat melihat {{ $loyaltyProgramType === 'stamps' ? 'stamp' : 'poin' }} melalui tautan kartu digital.</p></div>
                    <button class="min-h-11 px-4 text-sm font-semibold text-white rounded-md bg-primary-700">Daftarkan sebagai member</button>
                </form>
            @endif
        @endcan
        @php($customerPackages = \App\Models\CustomerPackage::where('customer_id', $customer->id)->latest('id')->limit(20)->get())
        @if ($customerPackages->isNotEmpty())
            <section class="p-5 bg-white border rounded-lg border-border-200" data-testid="customer-packages">
                <h2 class="font-semibold">Paket jasa</h2>
                <ul class="mt-3 divide-y divide-border-200">
                    @foreach ($customerPackages as $package)
                        <li class="flex items-center justify-between gap-3 py-3 text-sm">
                            <div><p class="font-semibold text-ink-900">{{ $package->name }}</p><p class="text-xs text-ink-700">Dibeli {{ $package->created_at->format('d M Y') }}{{ $package->status === 'refunded' ? ' · diretur' : '' }}</p></div>
                            <p class="font-semibold tabular-nums {{ $package->sessions_left ? 'text-primary-600' : 'text-ink-500' }}">{{ $package->sessions_left }} / {{ $package->sessions_total }} sesi</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        @can('feature-loyalty')
            <section class="p-5 bg-white border rounded-lg border-border-200">
                <h2 class="font-semibold">Riwayat {{ $loyaltyProgramType === 'stamps' ? 'stamp' : 'poin' }}</h2>
                <div class="mt-3 overflow-x-auto">
                    <div class="data-table-frame" role="region" tabindex="0" aria-label="Tabel data. Geser horizontal untuk melihat kolom lainnya."><table class="data-table w-full text-sm text-left"><thead><tr class="border-b"><th class="py-2 pr-4">Aktivitas</th><th class="py-2 pr-4">Tanggal</th><th class="py-2 text-right">Perubahan</th></tr></thead>
                        <tbody>@forelse($loyaltyActivity as $entry)@php($delta = (int) ($loyaltyProgramType === 'stamps' ? $entry->stamps_delta : $entry->points_delta))<tr class="border-b"><td class="py-3 pr-4">{{ $entry->description ?: str($entry->type)->replace('_', ' ')->ucfirst() }}</td><td class="py-3 pr-4 whitespace-nowrap">{{ $entry->created_at->format('d/m/Y H:i') }}</td><td class="py-3 text-right font-semibold {{ $delta > 0 ? 'text-primary-700' : '' }}">{{ $delta > 0 ? '+' : '' }}{{ number_format($delta,0,',','.') }} {{ $loyaltyProgramType === 'stamps' ? 'stamp' : 'poin' }}</td></tr>@empty<tr><td colspan="3" class="py-4 text-center text-ink-700">Belum ada aktivitas {{ $loyaltyProgramType === 'stamps' ? 'stamp' : 'poin' }}.</td></tr>@endforelse</tbody>
                    </table></div>
                </div>
            </section>
        @endcan
        <div class="overflow-x-auto bg-white border rounded-lg border-border-200">
            <div class="data-table-frame" role="region" tabindex="0" aria-label="Tabel data. Geser horizontal untuk melihat kolom lainnya."><table class="data-table w-full text-sm text-left"><caption class="p-4 font-semibold text-left">Riwayat transaksi{{ auth()->user()->role === 'kasir' ? ' yang Anda proses' : '' }}. Buka nota untuk menerima pembayaran bon.</caption>
                <thead><tr class="border-b"><th class="p-4">Nota</th><th class="p-4">Tanggal</th><th class="p-4">Total</th><th class="p-4">Pembayaran</th></tr></thead>
                <tbody>@forelse($orders as $order)<tr class="border-b"><td class="p-4"><a class="app-inline-link" href="{{ route('orders.show',$order) }}">{{ $order->invoice_number }}</a></td><td class="p-4 whitespace-nowrap">{{ ($order->sold_at ?? $order->created_at)->format('d/m/Y H:i') }}</td><td class="p-4 whitespace-nowrap">Rp {{ number_format($order->grand_total,0,',','.') }}</td><td class="p-4">{{ $order->order_status === 'cancelled' ? 'Dibatalkan' : ($order->payment_status === 'paid' ? 'Lunas' : 'Belum lunas') }}</td></tr>@empty<tr><td colspan="4" class="p-6 text-center">Belum ada transaksi yang dapat ditampilkan.</td></tr>@endforelse</tbody>
            </table></div>
        </div>
        {{ $orders->links() }}
    </div>
</x-app-layout>
