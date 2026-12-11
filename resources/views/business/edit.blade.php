<x-app-layout>
@section('title', 'Jenis usaha & fitur')
<div class="[max-width:1280px] [margin:auto] p-7 text-ink-900 max-[701px]:[padding:20px_16px]">
    <x-page-header>
        <div>
            <div class="text-[11px] font-bold tracking-[0.14em] uppercase text-pos-muted">GROWPOS UNTUK USAHAMU</div>
            <h1 class="[font-size:clamp(24px,_3vw,_34px)] font-semibold [letter-spacing:-0.04em] [line-height:1.2] [margin:8px_0]">Jenis usaha &amp; fitur</h1>
            <p class="text-pos-muted text-[13px] leading-[1.6]">Jenis usaha mengatur istilah dan contoh katalog. Pilih fitur operasional secara terpisah; barang dan jasa tetap bisa dijual bersama. Perubahan ini tidak menghapus data lama.</p>
        </div>
    </x-page-header>
    <form method="post" data-turbo-frame="_top" action="{{ route('business.update') }}" class="bg-white [border:1px_solid_#e1e9e4] rounded-lg [padding:22px] [box-shadow:0_2px_5px_#17392c03] max-[701px]:[padding:18px] mt-6 grid [gap:18px]">
        @csrf @method('PUT')
        <label class="block [font-size:12px] font-semibold text-pos-muted [&_input]:block [&_input]:w-full [&_input]:[margin-top:7px] [&_input]:[border:1px_solid_#dce5de] [&_input]:[border-radius:9px] [&_input]:[padding:11px] [&_input]:bg-white [&_input]:[font-size:14px] [&_input]:text-ink-900 [&_input]:min-h-11 [&_select]:block [&_select]:w-full [&_select]:[margin-top:7px] [&_select]:[border:1px_solid_#dce5de] [&_select]:[border-radius:9px] [&_select]:[padding:11px] [&_select]:bg-white [&_select]:[font-size:14px] [&_select]:text-ink-900 [&_select]:min-h-11 [&_textarea]:block [&_textarea]:w-full [&_textarea]:[margin-top:7px] [&_textarea]:[border:1px_solid_#dce5de] [&_textarea]:[border-radius:9px] [&_textarea]:[padding:11px] [&_textarea]:bg-white [&_textarea]:[font-size:14px] [&_textarea]:text-ink-900 [&_textarea]:min-h-11">Jenis usaha<select name="business_type" required>
            @foreach($types as $value => $label)<option value="{{ $value }}" @selected(old('business_type', $tenant->businessType()) === $value)>{{ $label }}</option>@endforeach
        </select></label>
        <fieldset class="grid [gap:18px]"><legend class="font-semibold mb-3">Fitur operasional</legend>
            @foreach(\App\Support\BusinessProfile::MODULES as $key => [$label, $description])
            <label class="bg-white [border:1px_solid_#e1e9e4] rounded-lg [padding:22px] [box-shadow:0_2px_5px_#17392c03] max-[701px]:[padding:18px]"><input type="checkbox" name="business_modules[]" value="{{ $key }}" @checked(in_array($key, old('business_modules', $tenant->businessModules())))> <strong>{{ $label }}</strong><p class="text-pos-muted text-[13px] leading-[1.6] mt-2">{{ $description }}</p></label>
            @endforeach
        </fieldset>
        <p class="text-pos-muted text-[13px] leading-[1.6]">Fitur pilihan tidak mengubah batas atau hak akses paket langganan.</p>
        <button class="inline-flex items-center justify-center gap-2 min-h-11 [padding:10px_17px] [border:1px_solid_#dae4dd] rounded-md bg-white text-ink-700 text-[13px] font-semibold cursor-pointer hover:bg-primary-50 disabled:[opacity:0.45] disabled:cursor-wait focus-visible:[outline:3px_solid_#90b9a5] focus-visible:[outline-offset:3px] !bg-brand-forest !text-white !border-brand-forest hover:!bg-brand-forest-hover">Simpan pengaturan usaha</button>
    </form>

    @if ($printer)
        <section id="printer-dapur" class="p-6 mt-6 bg-white border rounded-lg border-border-200" data-testid="kitchen-printer">
            <h2 class="text-lg font-semibold text-ink-900">Printer dapur</h2>
            <p class="mt-1 text-sm text-ink-700">Tiket dapur dikirim otomatis ke printer thermal jaringan di toko (ESC/POS, biasanya port 9100). Karena GrowPOS berjalan di internet, satu komputer di toko menjalankan aplikasi jembatan kecil yang meneruskan tiket ke printer. Bila jembatan atau printer mati, pesanan tetap tercatat dan tiket bisa dicetak manual dari halaman Dapur.</p>

            <p class="inline-flex items-center gap-2 px-3 py-1 mt-4 text-sm font-semibold rounded-full {{ $printer['online'] ? 'bg-primary-50 text-primary-700' : 'bg-surface-100 text-ink-700' }}" data-testid="bridge-status">
                <span class="w-2 h-2 rounded-full {{ $printer['online'] ? 'bg-semantic-success' : 'bg-ink-300' }}"></span>
                {{ $printer['online'] ? 'Jembatan cetak terhubung' : ($printer['seen_at'] ? 'Jembatan terakhir terhubung '.$printer['seen_at']->timezone(config('app.timezone'))->format('d M H:i') : 'Jembatan cetak belum pernah terhubung') }}
            </p>

            <form method="post" action="{{ route('business.kitchen-printer') }}" class="grid gap-4 mt-5 sm:grid-cols-[auto_1fr_auto_auto] sm:items-end">
                @csrf @method('PUT')
                <label class="flex items-center gap-2 text-sm font-semibold text-ink-900 min-h-11"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked(old('active', $printer['active']))> Kirim otomatis</label>
                <label class="block text-sm font-semibold text-ink-900">Alamat IP/host printer
                    <input name="host" value="{{ old('host', $printer['host']) }}" maxlength="100" placeholder="Mis. 192.168.1.50" class="block w-full mt-1 rounded-md min-h-11 border-border-200">
                </label>
                <label class="block text-sm font-semibold text-ink-900">Port
                    <input type="number" name="port" min="1" max="65535" value="{{ old('port', $printer['port']) }}" class="block w-28 mt-1 rounded-md min-h-11 border-border-200">
                </label>
                <label class="block text-sm font-semibold text-ink-900">Kertas
                    <select name="paper" class="block mt-1 rounded-md min-h-11 border-border-200">
                        <option value="58" @selected(old('paper', $printer['paper']) == 58)>58 mm</option>
                        <option value="80" @selected(old('paper', $printer['paper']) == 80)>80 mm</option>
                    </select>
                </label>
                @if ($errors->has('host') || $errors->has('port'))<p class="text-sm sm:col-span-4 text-semantic-danger">{{ $errors->first('host') ?: $errors->first('port') }}</p>@endif
                <button class="px-4 text-sm font-semibold text-white rounded-md min-h-11 bg-brand-forest hover:bg-brand-forest-hover sm:col-span-4 sm:justify-self-start">Simpan printer</button>
            </form>

            <div class="pt-5 mt-6 border-t border-border-200">
                <h3 class="text-sm font-semibold text-ink-900">Pasang jembatan cetak di komputer toko</h3>
                <ol class="mt-2 space-y-1 text-sm list-decimal list-inside text-ink-700">
                    <li>Pasang Node.js versi 18 atau lebih baru di komputer yang satu jaringan dengan printer.</li>
                    <li>Unduh <a class="font-semibold underline" href="{{ route('business.kitchen-printer.bridge') }}">aplikasi jembatan</a> ke komputer itu.</li>
                    <li>Buat token di bawah, lalu jalankan perintah yang ditampilkan dan biarkan jendelanya terbuka.</li>
                </ol>
                @if (session('bridge_token'))
                    <div class="p-4 mt-4 rounded-md bg-brand-lime-soft" data-testid="bridge-token">
                        <p class="text-sm font-semibold text-ink-900">Token baru (hanya ditampilkan sekali, simpan sekarang):</p>
                        <code class="block p-3 mt-2 overflow-x-auto text-xs bg-white rounded break-all">node growpos-printer-dapur.mjs {{ url('/') }} {{ session('bridge_token') }}</code>
                    </div>
                @endif
                <form method="post" action="{{ route('business.kitchen-printer.token') }}" class="mt-4">
                    @csrf
                    <button class="px-4 text-sm font-semibold border rounded-md min-h-11 border-border-200 text-ink-900 hover:bg-surface-100">{{ $printer['has_token'] ? 'Buat token baru (token lama berhenti)' : 'Buat token jembatan' }}</button>
                </form>
            </div>
        </section>
    @endif
</div>
</x-app-layout>
