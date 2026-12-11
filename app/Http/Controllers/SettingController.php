<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\AuditTrail;
use App\Services\LoyaltyProgram;
use App\Support\StoreQris;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::where('tenant_id', auth()->user()->tenant_id)->pluck('value', 'key');
        $loyaltyProgramType = app(LoyaltyProgram::class)->type($settings->all());

        $storeQrisUrl = StoreQris::url(auth()->user()->tenant_id);

        return view('settings.index', compact('settings', 'loyaltyProgramType', 'storeQrisUrl'));
    }

    /** Unggah atau ganti gambar QRIS milik toko. Gratis untuk semua paket. */
    public function updateQris(Request $request)
    {
        $request->validate([
            // SVG sengaja ditolak: bisa memuat skrip.
            'qris_image' => 'required|file|image|mimes:png,jpg,jpeg,webp|max:'.StoreQris::MAX_KB.'|dimensions:min_width=150,min_height=150,max_width=5000,max_height=5000',
        ], [
            'qris_image.required' => 'Pilih gambar QRIS toko.',
            'qris_image.image' => 'File harus berupa gambar.',
            'qris_image.mimes' => 'Gunakan gambar PNG, JPG, atau WEBP.',
            'qris_image.max' => 'Ukuran gambar maksimal 2 MB.',
            'qris_image.dimensions' => 'Gambar terlalu kecil atau terlalu besar. Gunakan foto atau tangkapan layar QRIS yang jelas (minimal 150 × 150 piksel).',
        ]);
        $tenantId = $request->user()->tenant_id;
        $replaced = StoreQris::replace($tenantId, $request->file('qris_image'));
        app(AuditTrail::class)->record($replaced ? 'settings.qris_replaced' : 'settings.qris_uploaded', $replaced ? 'Gambar QRIS toko diganti.' : 'Gambar QRIS toko diunggah.');

        return back()->with('success', $replaced ? 'Gambar QRIS toko diganti.' : 'Gambar QRIS toko disimpan.');
    }

    public function destroyQris(Request $request)
    {
        if (StoreQris::remove($request->user()->tenant_id)) {
            app(AuditTrail::class)->record('settings.qris_removed', 'Gambar QRIS toko dihapus.');
        }

        return back()->with('success', 'Gambar QRIS toko dihapus.');
    }

    /** Sajikan gambar QRIS toko milik pengguna yang sedang masuk saja (kasir juga butuh). */
    public function showQris(Request $request)
    {
        $path = StoreQris::path($request->user()->tenant_id);
        abort_unless($path, 404);

        return Storage::disk(StoreQris::DISK)->response($path, null, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tax_active' => 'sometimes|boolean',
            'tax_percentage' => 'required|numeric|min:0|max:100',
            'service_charge_active' => 'sometimes|boolean',
            'service_charge_percentage' => 'sometimes|numeric|min:0|max:30',
            ...$this->pointRules(),
            ...$this->stampRules(),
            'loyalty_program_type' => 'sometimes|in:disabled,points,stamps',
        ]);
        $data['tax_active'] = $request->boolean('tax_active') ? '1' : '0';
        if ($request->user()->tenant?->hasModule('food')) {
            $data['service_charge_active'] = $request->boolean('service_charge_active') ? '1' : '0';
        } else {
            unset($data['service_charge_active'], $data['service_charge_percentage']);
        }
        if (isset($data['point_mode'])) {
            Gate::authorize('feature-loyalty');
            $data = $this->normalizePoints($request, $data);
        }
        $this->save($request, $data);

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function updatePoints(Request $request)
    {
        Gate::authorize('feature-loyalty');
        $data = $request->validate([
            'loyalty_program_type' => 'sometimes|in:disabled,points,stamps',
            'point_mode' => 'sometimes|in:disabled,per_investment,flat,percentage',
            ...array_diff_key($this->pointRules(), ['point_mode' => true]),
            ...$this->stampRules(),
        ]);
        $this->save($request, $this->normalizePoints($request, $data));

        return back()->with('success', 'Pengaturan poin berhasil diperbarui.');
    }

    private function pointRules(): array
    {
        return [
            'point_mode' => 'sometimes|in:disabled,per_investment,flat,percentage',
            'point_rule_value' => 'nullable|numeric|min:0|max:1000000000',
            'point_redemption_points' => 'sometimes|integer|min:1|max:100000000',
            'point_redemption_value' => 'sometimes|integer|min:1|max:999999999',
        ];
    }

    private function stampRules(): array
    {
        return [
            'stamp_minimum_purchase' => 'required_if:loyalty_program_type,stamps|nullable|integer|min:0|max:999999999999',
            'stamp_reward_goal' => 'required_if:loyalty_program_type,stamps|nullable|integer|min:2|max:12',
            'stamp_reward_value' => 'required_if:loyalty_program_type,stamps|nullable|integer|min:1|max:999999999',
        ];
    }

    private function normalizePoints(Request $request, array $data): array
    {
        if (($data['loyalty_program_type'] ?? null) === 'stamps' || ! isset($data['point_mode'])) {
            return $data;
        }

        $data['point_rule_value'] = $data['point_mode'] === 'disabled' ? 0 : ($data['point_rule_value'] ?? 0);
        $data['point_member_only'] = '1';

        return $data;
    }

    private function save(Request $request, array $data): void
    {
        DB::transaction(function () use ($request, $data) {
            foreach ($data as $key => $value) {
                Setting::updateOrCreate(['tenant_id' => $request->user()->tenant_id, 'key' => $key], ['value' => $value]);
            }
        });
    }
}
