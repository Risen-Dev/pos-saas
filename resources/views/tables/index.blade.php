<x-app-layout>
    @section('title', 'Meja')
    @php($canManage = in_array(auth()->user()->role, ['admin', 'manager'], true))

    <div class="px-4 py-6 mx-auto md:px-6 lg:px-8 max-w-desktop">
        <x-page-header split>
            <div>
                <h1 class="tracking-[-0.03em] font-heading font-semibold text-2xl md:text-[28px] text-ink-900 leading-tight">Meja</h1>
                <p class="mt-1 text-sm text-ink-700">Meja otomatis terisi saat pesanan "Di tempat" dibayar untuk meja itu. Ketuk meja kosong untuk langsung memesan.</p>
            </div>
            <div class="grid grid-cols-2 gap-3 text-right">
                <div class="px-4 py-3 border rounded-lg bg-surface-0 border-border-200">
                    <p class="text-xs font-semibold text-ink-700">Terisi</p>
                    <p class="mt-1 text-lg font-semibold tabular-nums text-ink-900">{{ $occupied }}</p>
                </div>
                <div class="px-4 py-3 border rounded-lg bg-surface-0 border-border-200">
                    <p class="text-xs font-semibold text-ink-700">Kosong</p>
                    <p class="mt-1 text-lg font-semibold tabular-nums text-primary-600">{{ $tables->count() - $occupied }}</p>
                </div>
            </div>
        </x-page-header>

        @if ($tables->isEmpty())
            <div class="p-10 mt-6 text-center border border-dashed rounded-xl border-border-200 bg-surface-0">
                <p class="font-semibold text-ink-900">Belum ada meja.</p>
                <p class="mt-1 text-sm text-ink-700">{{ $canManage ? 'Buat beberapa meja bernomor sekaligus di bawah.' : 'Minta admin atau manajer menambahkan meja.' }}</p>
            </div>
        @endif

        @if ($tables->isNotEmpty())
            <div x-data="{ view: 'plan' }" class="mt-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex gap-1 p-1 rounded-md bg-surface-100" role="radiogroup" aria-label="Tampilan meja">
                        <button type="button" role="radio" class="px-3 text-sm font-semibold rounded min-h-9" :class="view === 'plan' ? 'bg-surface-0 shadow-sm text-ink-900' : 'text-ink-700'" :aria-checked="(view === 'plan').toString()" @click="view = 'plan'">Denah</button>
                        <button type="button" role="radio" class="px-3 text-sm font-semibold rounded min-h-9" :class="view === 'list' ? 'bg-surface-0 shadow-sm text-ink-900' : 'text-ink-700'" :aria-checked="(view === 'list').toString()" @click="view = 'list'">Daftar</button>
                    </div>
                </div>
                <section x-show="view === 'plan'" class="mt-4" data-testid="table-plan"
                    x-data="floorPlan({ tables: @js($plan), layoutUrl: @js(route('tables.layout', absolute: false)), csrf: @js(csrf_token()) })">
                    @if ($canManage)
                        <div class="flex flex-wrap items-center gap-2 mb-3">
                            <button type="button" x-show="!editing" @click="editing = true" class="px-4 text-sm font-semibold border rounded-md min-h-11 border-border-200 text-ink-900 hover:bg-surface-100" data-testid="plan-edit">Atur denah</button>
                            <template x-if="editing">
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" @click="save()" :disabled="saving" class="px-4 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover" x-text="saving ? 'Menyimpan…' : 'Simpan denah'" data-testid="plan-save"></button>
                                    <button type="button" @click="tidy()" class="px-4 text-sm font-semibold border rounded-md min-h-11 border-border-200 text-ink-900 hover:bg-surface-100">Rapikan area ini</button>
                                    <label x-show="selected" class="flex items-center gap-2 text-sm font-semibold text-ink-900">Bentuk meja <span x-text="selected?.name"></span>
                                        <select class="text-sm rounded-md min-h-11 border-border-200" :value="selected?.shape" @change="setShape($event.target.value)">
                                            @foreach (\App\Models\DiningTable::SHAPES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                                        </select>
                                    </label>
                                    <button type="button" @click="editing = false; dirty = false; load(@js($plan))" class="px-3 text-sm font-semibold rounded-md min-h-11 text-ink-700 hover:text-ink-900">Batal</button>
                                </div>
                            </template>
                        </div>
                        <p x-show="editing" x-cloak class="mb-3 text-sm text-ink-700">Geser kotak meja ke posisinya di ruangan. Ketuk meja untuk mengganti bentuknya, atau pakai tombol panah setelah memilihnya.</p>
                    @endif
                    <x-floor-plan-canvas choose="window.location.href = '{{ route('pos.index') }}?table=' + encodeURIComponent(spot.name)" />
                    <p class="mt-2 text-sm text-ink-700" x-show="!editing">Ketuk meja untuk langsung memesan. Kosongkan meja dari tampilan Daftar.</p>
                </section>
                <div x-show="view === 'list'" x-cloak>
        @endif
        @foreach ($areas as $area => $areaTables)
            <section class="mt-6">
                @if ($areas->count() > 1)<h2 class="mb-3 text-sm font-semibold text-ink-700">{{ $area }}</h2>@endif
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6" data-motion-stagger data-testid="table-grid">
                    @foreach ($areaTables as $table)
                        @php($busy = (bool) $table->occupied_since)
                        <div data-motion-item @class([
                            'relative flex flex-col p-4 border rounded-xl min-h-[132px] transition-shadow hover:shadow-md',
                            'bg-brand-forest border-brand-forest text-white' => $busy,
                            'bg-surface-0 border-border-200 text-ink-900' => ! $busy,
                        ])>
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-2xl font-semibold tracking-[-0.04em] tabular-nums">{{ $table->name }}</p>
                                <span @class(['px-2 py-0.5 text-[11px] font-semibold rounded-full', 'bg-brand-lime text-brand-forest' => $busy, 'bg-primary-50 text-primary-700' => ! $busy])>{{ $busy ? 'Terisi' : 'Kosong' }}</span>
                            </div>
                            <p @class(['mt-1 text-xs', 'text-white/70' => $busy, 'text-ink-700' => ! $busy])>
                                @if ($busy)
                                    Sejak {{ $table->occupied_since->format('H:i') }} · {{ (int) $table->occupied_since->diffInMinutes(now()) }} mnt
                                    @if ($table->currentOrder) · Rp {{ number_format($table->currentOrder->grand_total, 0, ',', '.') }} @endif
                                @else
                                    {{ $table->seats ? $table->seats.' kursi' : 'Siap dipakai' }}
                                @endif
                            </p>
                            <div class="flex flex-wrap gap-2 pt-3 mt-auto">
                                <a href="{{ route('pos.index', ['table' => $table->name]) }}" data-turbo-frame="_top"
                                    @class(['inline-flex items-center px-3 text-xs font-semibold rounded-md min-h-9', 'bg-white text-brand-forest hover:bg-brand-lime' => $busy, 'bg-brand-forest text-white hover:bg-brand-forest-hover' => ! $busy])>{{ $busy ? 'Tambah pesanan' : 'Pesan' }}</a>
                                @if ($busy)
                                    <form method="post" action="{{ route('tables.clear', $table) }}">@csrf @method('PATCH')<button class="px-3 text-xs font-semibold border rounded-md min-h-9 border-white/30 text-white hover:bg-white/10">Kosongkan</button></form>
                                @elseif ($canManage)
                                    <form method="post" action="{{ route('tables.destroy', $table) }}">@csrf @method('DELETE')<button class="px-3 text-xs font-semibold rounded-md min-h-9 text-ink-500 hover:text-semantic-danger" aria-label="Hapus meja {{ $table->name }}">Hapus</button></form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
        @if ($tables->isNotEmpty())
                </div>
            </div>
        @endif

        @if ($canManage)
            <div class="grid gap-4 mt-8 md:grid-cols-2">
                <form method="post" action="{{ route('tables.store') }}" class="p-5 border rounded-xl bg-surface-0 border-border-200" data-testid="table-bulk">
                    @csrf
                    <h2 class="text-base font-semibold text-ink-900">Tambah meja bernomor</h2>
                    <p class="mt-1 text-sm text-ink-700">Nomor dilanjutkan dari meja yang sudah ada (01, 02, …).</p>
                    <div class="flex flex-wrap items-end gap-3 mt-4">
                        <label class="text-sm font-semibold text-ink-900">Jumlah<input type="number" name="count" min="1" max="50" value="{{ $tables->isEmpty() ? 10 : 1 }}" class="block w-24 mt-1 rounded-md min-h-11 border-border-200"></label>
                        <label class="text-sm font-semibold text-ink-900">Area (opsional)<input name="area" maxlength="40" placeholder="Mis. Lantai 2" class="block w-40 mt-1 rounded-md min-h-11 border-border-200"></label>
                        <button class="px-4 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover">Tambah</button>
                    </div>
                </form>
                <form method="post" action="{{ route('tables.store') }}" class="p-5 border rounded-xl bg-surface-0 border-border-200">
                    @csrf
                    <h2 class="text-base font-semibold text-ink-900">Tambah meja dengan nama</h2>
                    <p class="mt-1 text-sm text-ink-700">Untuk meja khusus seperti "VIP" atau "Teras 1".</p>
                    <div class="flex flex-wrap items-end gap-3 mt-4">
                        <label class="text-sm font-semibold text-ink-900">Nama<input name="name" required maxlength="30" class="block w-32 mt-1 rounded-md min-h-11 border-border-200"></label>
                        <label class="text-sm font-semibold text-ink-900">Kursi<input type="number" name="seats" min="1" max="50" class="block w-20 mt-1 rounded-md min-h-11 border-border-200"></label>
                        <label class="text-sm font-semibold text-ink-900">Area<input name="area" maxlength="40" class="block w-32 mt-1 rounded-md min-h-11 border-border-200"></label>
                        <button class="px-4 text-sm font-semibold border rounded-md min-h-11 border-border-200 text-ink-900 hover:bg-surface-100">Tambah</button>
                    </div>
                    @error('name')<p class="mt-2 text-sm text-semantic-danger">{{ $message }}</p>@enderror
                </form>
            </div>
        @endif
    </div>
</x-app-layout>
