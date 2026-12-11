<x-app-layout>
    @section('title', 'Pajak & loyalitas')

    <div class="px-4 py-6 mx-auto md:px-6 lg:px-8 max-w-modal-lg">

        <!-- Header Halaman -->
        <x-page-header>
            <h1 class="tracking-[-0.03em] font-heading font-semibold text-2xl md:text-[28px] text-ink-900 leading-tight">
                Pajak &amp; loyalitas
            </h1>
            <p class="mt-1 text-xs font-body md:text-sm text-ink-700">
                Atur konfigurasi Pajak Restoran (PB1/PPN), kalkulasi poin loyalitas pelanggan, dan kebijakan operasional
                bisnis aktif.
            </p>
        </x-page-header>

        <form action="{{ route('settings.store') }}" method="POST" class="space-y-4">
            @csrf

            <!-- Section 1: Konfigurasi Pajak (PPN/PB1) -->
            <div class="p-6 border rounded-lg shadow-sm bg-surface-0 border-border-200">
                <div class="flex items-center gap-2.5 pb-4 mb-6 border-b border-border-200">
                    <div
                        class="flex items-center justify-center w-8 h-8 text-xs font-bold rounded-md bg-primary-50 text-primary-600 font-heading">
                        <x-icon class="text-xs fa-solid fa-receipt" />
                    </div>
                    <h3 class="text-base font-semibold font-heading text-ink-900">
                        Konfigurasi Pajak Restoran / PPN
                    </h3>
                </div>

                <!-- Toggle Aktifkan Pajak -->
                <div
                    class="flex items-center justify-between p-4 mb-4 border rounded-md bg-surface-100 border-border-200">
                    <div>
                        <h4 class="text-xs font-semibold font-heading text-ink-900">Aktifkan Pajak Otomatis</h4>
                        <p class="font-body text-[11px] text-ink-400 mt-0.5">
                            Jika diaktifkan, kalkulasi total belanja di Kasir otomatis menambahkan tarif pajak.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input aria-label="Aktifkan pajak otomatis" type="checkbox" name="tax_active" value="1"
                            {{ ($settings['tax_active'] ?? '0') == '1' ? 'checked' : '' }} class="sr-only peer">
                        <div
                            class="w-11 h-6 bg-border-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-border-200 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600">
                        </div>
                    </label>
                </div>

                <!-- Persentase Pajak -->
                <div>
                    <label for="field-tax_percentage" class="block font-body text-xs font-semibold text-ink-900 mb-1.5">
                        Tarif Persentase Pajak (%)
                    </label>
                    <div class="relative max-w-xs">
                        <input id="field-tax_percentage" type="number" aria-label="Tarif persentase pajak" name="tax_percentage" value="{{ $settings['tax_percentage'] ?? '10' }}"
                            min="0" max="100" step="0.1"
                            class="w-full pl-3 pr-8 font-mono text-xs font-semibold transition-all border rounded-sm outline-none h-11 text-ink-900 bg-surface-0 border-border-200 focus:border-primary-600 focus:ring-2 focus:ring-primary-100">
                        <span class="absolute font-mono text-xs right-3 top-3 text-ink-400">%</span>
                    </div>
                </div>

                @if (auth()->user()->tenant?->hasModule('food'))
                    <!-- Service charge (kuliner) -->
                    <div class="pt-5 mt-6 border-t border-border-200" data-testid="service-charge-settings">
                        <div class="flex items-center justify-between p-4 mb-4 border rounded-md bg-surface-100 border-border-200">
                            <div>
                                <h4 class="text-xs font-semibold font-heading text-ink-900">Service charge</h4>
                                <p class="font-body text-[11px] text-ink-700 mt-0.5">
                                    Biaya layanan dari total setelah diskon. Pajak dihitung dari total plus service charge, dan keduanya tampil terpisah di struk.
                                </p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                                <input aria-label="Aktifkan service charge" type="checkbox" name="service_charge_active" value="1"
                                    {{ ($settings['service_charge_active'] ?? '0') == '1' ? 'checked' : '' }} class="sr-only peer">
                                <div
                                    class="w-11 h-6 bg-border-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-border-200 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600">
                                </div>
                            </label>
                        </div>
                        <label for="field-service_charge_percentage" class="block font-body text-xs font-semibold text-ink-900 mb-1.5">
                            Tarif service charge (%)
                        </label>
                        <div class="relative max-w-xs">
                            <input id="field-service_charge_percentage" type="number" name="service_charge_percentage" value="{{ $settings['service_charge_percentage'] ?? '5' }}"
                                min="0" max="30" step="0.1"
                                class="w-full pl-3 pr-8 font-mono text-xs font-semibold transition-all border rounded-sm outline-none h-11 text-ink-900 bg-surface-0 border-border-200 focus:border-primary-600 focus:ring-2 focus:ring-primary-100">
                            <span class="absolute font-mono text-xs right-3 top-3 text-ink-400">%</span>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Section 2: Poin loyalitas pelanggan -->
            <div class="relative p-6 overflow-hidden border rounded-lg shadow-sm bg-surface-0 border-border-200">

                <div class="flex items-center justify-between pb-4 mb-6 border-b border-border-200">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="flex items-center justify-center w-8 h-8 text-xs font-bold rounded-md bg-accent-100 text-accent-700 font-heading">
                            <x-icon class="text-xs fa-solid fa-star" />
                        </div>
                        <h3 class="text-base font-semibold font-heading text-ink-900">
                            Program loyalitas pelanggan
                        </h3>
                    </div>

                    @cannot('feature-loyalty')
                        <span
                            class="px-2.5 py-1 text-[10px] font-extrabold text-amber-900 bg-amber-100 border border-amber-300 rounded-full uppercase tracking-wider">
                            <x-icon class="fa-solid fa-lock text-[9px] mr-1" /> Paket Growth & Scale
                        </span>
                    @endcannot
                </div>

                @can('feature-loyalty')
                    <div class="max-w-xl">
                        <label for="loyalty_program_type" class="block font-body text-xs font-semibold text-ink-900 mb-1.5">Jenis program</label>
                        <select name="loyalty_program_type" id="loyalty_program_type" class="w-full px-3 text-xs transition-all border rounded-sm outline-none h-11 font-body text-ink-900 bg-surface-0 border-border-200 focus:border-primary-600">
                            <option value="disabled" @selected(old('loyalty_program_type', $loyaltyProgramType) === 'disabled')>Nonaktif</option>
                            <option value="points" @selected(old('loyalty_program_type', $loyaltyProgramType) === 'points')>Poin berdasarkan transaksi</option>
                            <option value="stamps" @selected(old('loyalty_program_type', $loyaltyProgramType) === 'stamps')>Stamp per transaksi</option>
                        </select>
                        <p class="mt-2 text-[11px] text-ink-700">Pilih satu program untuk pelanggan. Saldo poin lama tetap disimpan dan tidak dikonversi saat beralih ke stamp.</p>
                    </div>

                    <div id="points-program-fields" class="mt-5 {{ old('loyalty_program_type', $loyaltyProgramType) !== 'points' ? 'hidden' : '' }}">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <!-- Point Mode Select -->
                        <div>
                            <label for="point_mode" class="block font-body text-xs font-semibold text-ink-900 mb-1.5">
                                Skema Perhitungan Poin
                            </label>
                            <select name="point_mode" id="point_mode"
                                class="w-full px-3 text-xs transition-all border rounded-sm outline-none h-11 font-body text-ink-900 bg-surface-0 border-border-200 focus:border-primary-600">
                                <option value="disabled"
                                    {{ ($settings['point_mode'] ?? '') == 'disabled' ? 'selected' : '' }}>
                                    Nonaktifkan Poin Loyalitas
                                </option>
                                <option value="per_investment"
                                    {{ ($settings['point_mode'] ?? '') == 'per_investment' ? 'selected' : '' }}>
                                    Kelipatan Total Belanja (Rekomendasi)
                                </option>
                                <option value="flat" {{ ($settings['point_mode'] ?? '') == 'flat' ? 'selected' : '' }}>
                                    Poin Tetap Per Transaksi Nota
                                </option>
                                <option value="percentage"
                                    {{ ($settings['point_mode'] ?? '') == 'percentage' ? 'selected' : '' }}>
                                    Persentase dari Total Belanja
                                </option>
                            </select>
                        </div>

                        <!-- Rule Value Input -->
                        <div>
                            <label class="block font-body text-xs font-semibold text-ink-900 mb-1.5" id="value_label">
                                Nilai Aturan Poin
                            </label>
                            <input id="field-point_rule_value-money" type="text" inputmode="numeric" data-rupiah-input name="point_rule_value" value="{{ old('point_rule_value', $settings['point_rule_value'] ?? 0) }}" @disabled(old('point_mode', $settings['point_mode'] ?? 'disabled') !== 'per_investment') @class(['w-full px-3 font-mono text-xs font-semibold transition-all border rounded-sm outline-none h-11 text-ink-900 bg-surface-0 border-border-200 focus:border-primary-600', 'hidden' => old('point_mode', $settings['point_mode'] ?? 'disabled') !== 'per_investment'])>
                            <input id="field-point_rule_value" type="number" step="0.01" name="point_rule_value" value="{{ old('point_rule_value', $settings['point_rule_value'] ?? 0) }}" @disabled(old('point_mode', $settings['point_mode'] ?? 'disabled') === 'per_investment' || old('point_mode', $settings['point_mode'] ?? 'disabled') === 'disabled') @class(['w-full px-3 font-mono text-xs font-semibold transition-all border rounded-sm outline-none h-11 text-ink-900 bg-surface-0 border-border-200 focus:border-primary-600', 'hidden' => old('point_mode', $settings['point_mode'] ?? 'disabled') === 'per_investment' || old('point_mode', $settings['point_mode'] ?? 'disabled') === 'disabled'])>
                            <p class="font-body text-[11px] text-ink-400 mt-1" id="value_help">
                                Contoh: Isi 10000 jika ingin 1 poin setiap belanja Rp 10.000.
                            </p>
                        </div>
                    </div>

                    <input type="hidden" name="point_member_only" value="1">
                    <p class="p-3 mt-4 text-xs rounded-md bg-primary-50 text-primary-800">Poin diberikan kepada transaksi pelanggan yang terdaftar sebagai member dan sudah lunas.</p>
                    <div class="grid grid-cols-1 gap-4 mt-4 md:grid-cols-2">
                        <div>
                            <label for="point_redemption_points" class="block mb-1.5 text-xs font-semibold text-ink-900">Poin untuk ditukar</label>
                            <input id="point_redemption_points" type="number" min="1" step="1" name="point_redemption_points" value="{{ $settings['point_redemption_points'] ?? 100 }}" class="w-full px-3 text-xs border rounded-sm h-11 border-border-200">
                        </div>
                        <div>
                            <label for="point_redemption_value" class="block mb-1.5 text-xs font-semibold text-ink-900">Nilai potongan (Rp)</label>
                            <input id="point_redemption_value" type="text" inputmode="numeric" data-rupiah-input min="1" name="point_redemption_value" value="{{ $settings['point_redemption_value'] ?? 10000 }}" class="w-full px-3 text-xs border rounded-sm h-11 border-border-200">
                        </div>
                    </div>
                    <p class="mt-2 text-[11px] text-ink-700">Contoh: 100 poin ditukar dengan potongan Rp10.000. Penukaran berlaku dalam kelipatan ini.</p>
                    </div>

                    <div id="stamps-program-fields" class="mt-5 {{ old('loyalty_program_type', $loyaltyProgramType) !== 'stamps' ? 'hidden' : '' }}">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div>
                                <label for="stamp_minimum_purchase" class="block mb-1.5 text-xs font-semibold text-ink-900">Minimum belanja per stamp (Rp)</label>
                                <input id="stamp_minimum_purchase" type="text" inputmode="numeric" data-rupiah-input name="stamp_minimum_purchase" value="{{ old('stamp_minimum_purchase', $settings['stamp_minimum_purchase'] ?? 20000) }}" class="w-full px-3 text-xs border rounded-sm h-11 border-border-200">
                            </div>
                            <div>
                                <label for="stamp_reward_goal" class="block mb-1.5 text-xs font-semibold text-ink-900">Stamp untuk reward</label>
                                <input id="stamp_reward_goal" type="number" min="2" max="12" step="1" name="stamp_reward_goal" value="{{ old('stamp_reward_goal', $settings['stamp_reward_goal'] ?? 8) }}" class="w-full px-3 text-xs border rounded-sm h-11 border-border-200">
                            </div>
                            <div>
                                <label for="stamp_reward_value" class="block mb-1.5 text-xs font-semibold text-ink-900">Potongan reward (Rp)</label>
                                <input id="stamp_reward_value" type="text" inputmode="numeric" data-rupiah-input name="stamp_reward_value" value="{{ old('stamp_reward_value', $settings['stamp_reward_value'] ?? 10000) }}" class="w-full px-3 text-xs border rounded-sm h-11 border-border-200">
                            </div>
                        </div>
                        <p class="p-3 mt-4 text-xs rounded-md bg-primary-50 text-primary-800">1 transaksi lunas yang memenuhi minimum belanja mendapat 1 stamp. Maksimal 1 stamp per transaksi. {{ old('stamp_reward_goal', $settings['stamp_reward_goal'] ?? 8) }} stamp dapat ditukar dengan potongan sesuai nominal reward.</p>
                    </div>
                @else
                    <!-- TAMPILAN TERKUNCI (USER DENGAN PAKET STARTER) -->
                    <div
                        class="flex flex-col justify-between gap-4 p-4 border rounded-lg bg-amber-50/60 border-amber-200 sm:flex-row sm:items-center">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex items-center justify-center w-10 h-10 rounded-full bg-amber-100 text-amber-700 shrink-0">
                                <x-icon class="text-base fa-solid fa-crown" />
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-amber-900">Loyalty pelanggan tersedia di paket berbayar</h4>
                                <p class="text-[11px] text-amber-800 mt-0.5">
                                    Fitur loyalty dan manajemen member toko hanya tersedia pada
                                    <strong>Paket Growth</strong> dan <strong>Scale</strong>.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('billing.index') }}"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 rounded-md transition shadow-sm shrink-0">
                            <x-icon class="fa-solid fa-arrow-up-right-from-square text-[10px]" />
                            <span>Upgrade Paket</span>
                        </a>
                    </div>

                    <!-- Input Dummy Disabled (Visual Overlay) -->
                    <div class="grid grid-cols-1 gap-4 mt-4 pointer-events-none select-none md:grid-cols-2 opacity-40">
                        <div>
                            <label class="block font-body text-xs font-semibold text-ink-900 mb-1.5">Skema Perhitungan
                                Poin</label>
                            <select disabled class="w-full px-3 text-xs border rounded-sm h-11 bg-surface-100 text-ink-400">
                                <option>Nonaktifkan Poin Loyalitas</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-body text-xs font-semibold text-ink-900 mb-1.5">Nilai Aturan
                                Poin</label>
                            <input type="number" disabled value="0"
                                class="w-full px-3 text-xs border rounded-sm h-11 bg-surface-100 text-ink-400">
                        </div>
                    </div>
                @endcan

            </div>

            <!-- Submit Button Bar -->
            <div class="flex items-center justify-end p-4 border rounded-lg shadow-sm bg-surface-0 border-border-200">
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 px-6 text-xs font-semibold text-white transition-colors rounded-md shadow-sm h-11 bg-brand-forest hover:bg-brand-forest-hover active:bg-brand-forest-hover font-body md:text-sm">
                    <x-icon class="text-xs fa-solid fa-check" />
                    <span>Simpan Semua Pengaturan</span>
                </button>
            </div>
        </form>

        <!-- QRIS milik toko -->
        <section id="qris-toko" class="p-6 mt-4 border rounded-lg shadow-sm bg-surface-0 border-border-200" data-testid="store-qris-settings">
            <div class="flex items-center gap-2.5 pb-4 mb-5 border-b border-border-200">
                <div class="flex items-center justify-center w-8 h-8 text-xs font-bold rounded-md bg-primary-50 text-primary-600 font-heading">
                    <x-icon class="text-xs fa-solid fa-qrcode" />
                </div>
                <div>
                    <h3 class="text-base font-semibold font-heading text-ink-900">QRIS toko</h3>
                    <p class="text-xs text-ink-700 mt-0.5">Gratis untuk semua paket. Unggah QRIS milik toko (GoPay, ShopeePay, bank, dan lainnya). Uang masuk langsung ke rekening toko, GrowPOS hanya mencatat pembayarannya.</p>
                </div>
            </div>

            @error('qris_image')
                <p class="p-3 mb-4 text-xs rounded-md bg-red-50 text-semantic-danger" role="alert">{{ $message }}</p>
            @enderror

            <div class="grid gap-5 sm:grid-cols-[180px_1fr] items-start">
                <div class="flex items-center justify-center w-full p-2 border rounded-md aspect-square border-border-200 bg-surface-100">
                    @if ($storeQrisUrl)
                        <img src="{{ $storeQrisUrl }}" alt="QRIS toko saat ini" class="object-contain w-full h-full" data-testid="store-qris-preview">
                    @else
                        <p class="px-3 text-xs text-center text-ink-700">Belum ada gambar QRIS.</p>
                    @endif
                </div>
                <div class="space-y-4">
                    <form action="{{ route('settings.qris.update') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <label for="field-qris_image" class="block text-xs font-semibold text-ink-900">{{ $storeQrisUrl ? 'Ganti gambar QRIS' : 'Unggah gambar QRIS' }}</label>
                        <input id="field-qris_image" type="file" name="qris_image" accept="image/png,image/jpeg,image/webp" required
                            class="block w-full text-xs text-ink-700 file:mr-3 file:h-10 file:px-4 file:rounded-md file:border-0 file:bg-surface-100 file:text-ink-900 file:font-semibold">
                        <p class="text-[11px] text-ink-700">PNG, JPG, atau WEBP, maksimal 2 MB. Foto atau tangkapan layar QRIS yang jelas dan tidak terpotong.</p>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 text-xs font-semibold text-white rounded-md h-10 bg-brand-forest hover:bg-brand-forest-hover">
                            <x-icon class="text-xs fa-solid fa-upload" /> {{ $storeQrisUrl ? 'Ganti QRIS' : 'Simpan QRIS' }}
                        </button>
                    </form>
                    @if ($storeQrisUrl)
                        <form action="{{ route('settings.qris.destroy') }}" method="POST" onsubmit="return confirm('Hapus gambar QRIS toko? Kasir tidak akan melihat QRIS ini lagi.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-semantic-danger hover:underline">Hapus gambar QRIS</button>
                        </form>
                    @endif
                    <p class="text-[11px] text-ink-700">QRIS otomatis yang langsung tercatat lunas tetap tersedia di paket Growth.</p>
                </div>
            </div>
        </section>
    </div>

    <!-- Script Dynamic Help Label -->
    @can('feature-loyalty')
        <script>
            (() => {
                const pointModeSelect = document.getElementById('point_mode');
                const programSelect = document.getElementById('loyalty_program_type');
                const pointsFields = document.getElementById('points-program-fields');
                const stampsFields = document.getElementById('stamps-program-fields');
                const label = document.getElementById('value_label');
                const help = document.getElementById('value_help');
                const moneyInput = document.getElementById('field-point_rule_value-money');
                const numericInput = document.getElementById('field-point_rule_value');

                if (!pointModeSelect || !programSelect) return;

                function updateProgramFields() {
                    const pointsEnabled = programSelect.value === 'points';
                    const stampsEnabled = programSelect.value === 'stamps';
                    pointsFields.classList.toggle('hidden', !pointsEnabled);
                    stampsFields.classList.toggle('hidden', !stampsEnabled);
                    pointsFields.querySelectorAll('input,select').forEach((field) => field.disabled = !pointsEnabled);
                    stampsFields.querySelectorAll('input,select').forEach((field) => field.disabled = !stampsEnabled);
                    pointModeSelect.disabled = !pointsEnabled;
                    updatePointHelp();
                    if (!pointsEnabled) {
                        pointsFields.querySelectorAll('input,select').forEach((field) => field.disabled = true);
                    }
                }

                const digits = (value) => String(value ?? '').replace(/\D/g, '');
                const formatRupiah = (value) => {
                    const raw = digits(value);
                    return raw ? 'Rp ' + new Intl.NumberFormat('id-ID').format(Number(raw)) : '';
                };

                function updatePointHelp() {
                    const mode = pointModeSelect.value;
                    if (mode === 'per_investment') {
                        label.innerText = "Kelipatan Belanja (Rp)";
                        help.innerText = "Contoh: Isi 10000 artinya kelipatan Rp 10.000 akan mendapatkan 1 poin.";
                        if (moneyInput.disabled) moneyInput.value = formatRupiah(numericInput.value);
                        moneyInput.disabled = false;
                        numericInput.disabled = true;
                        moneyInput.classList.remove('hidden');
                        numericInput.classList.add('hidden');
                    } else if (mode === 'flat') {
                        label.innerText = "Jumlah Poin Tetap";
                        help.innerText =
                            "Contoh: Isi 5 artinya berapapun total belanjanya, pelanggan otomatis dapat 5 poin.";
                        if (numericInput.disabled) numericInput.value = digits(moneyInput.value);
                        numericInput.disabled = false;
                        moneyInput.disabled = true;
                        numericInput.classList.remove('hidden');
                        moneyInput.classList.add('hidden');
                    } else if (mode === 'percentage') {
                        label.innerText = "Persentase Poin (%)";
                        help.innerText =
                            "Contoh: Isi 1 artinya pelanggan dapat poin sebesar 1% dari total nilai transaksi.";
                        if (numericInput.disabled) numericInput.value = digits(moneyInput.value);
                        numericInput.disabled = false;
                        moneyInput.disabled = true;
                        numericInput.classList.remove('hidden');
                        moneyInput.classList.add('hidden');
                    } else {
                        label.innerText = "Nilai Aturan Poin";
                        help.innerText = "Poin loyalitas pelanggan saat ini dalam posisi nonaktif.";
                        moneyInput.disabled = true;
                        numericInput.disabled = true;
                        moneyInput.classList.add('hidden');
                        numericInput.classList.add('hidden');
                    }
                }

                pointModeSelect.addEventListener('change', updatePointHelp);
                programSelect.addEventListener('change', updateProgramFields);
                updateProgramFields();
            })();
        </script>
    @endcan
</x-app-layout>
