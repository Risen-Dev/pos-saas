<?php

namespace App\Http\Controllers;

use App\Services\KitchenPrinter;
use App\Support\BusinessProfile;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BusinessProfileController extends Controller
{
    public function edit()
    {
        $tenant = auth()->user()->tenant;

        return view('business.edit', ['tenant' => $tenant, 'types' => BusinessProfile::TYPES,
            'printer' => $tenant->hasModule('food') ? app(KitchenPrinter::class)->settings($tenant->id) : null]);
    }

    /** Printer dapur jaringan outlet ini: alamat IP/host, port, dan lebar kertas. */
    public function kitchenPrinter(Request $request, KitchenPrinter $printer)
    {
        abort_unless($request->user()->tenant->hasModule('food'), 403);
        $data = $request->validate([
            'active' => 'nullable|boolean',
            'host' => ['nullable', 'required_if:active,1', 'string', 'max:100', 'regex:/^[A-Za-z0-9.\-:\[\]]+$/'],
            'port' => 'nullable|integer|min:1|max:65535',
            'paper' => 'required|in:58,80',
        ], ['host.regex' => 'Isi alamat IP atau nama host printer, misalnya 192.168.1.50.'], ['host' => 'alamat printer']);
        $printer->save($request->user()->tenant_id, [
            'kitchen_printer_active' => ! empty($data['active']) ? '1' : '0',
            'kitchen_printer_host' => trim($data['host'] ?? ''),
            'kitchen_printer_port' => (string) ($data['port'] ?? 9100),
            'kitchen_printer_paper' => (string) $data['paper'],
        ]);

        return redirect()->to(route('business.edit').'#printer-dapur')->with('success', 'Pengaturan printer dapur tersimpan.');
    }

    public function kitchenBridgeToken(Request $request, KitchenPrinter $printer)
    {
        abort_unless($request->user()->tenant->hasModule('food'), 403);
        $token = $printer->issueToken($request->user()->tenant_id);
        \App\Models\ActivityLog::create(['tenant_id' => $request->user()->tenant_id, 'user_id' => $request->user()->id, 'action' => 'kitchen_printer.token', 'description' => 'Token jembatan cetak printer dapur dibuat ulang. Token lama tidak berlaku.']);

        return redirect()->to(route('business.edit').'#printer-dapur')->with('bridge_token', $token);
    }

    public function kitchenBridgeScript()
    {
        return response()->download(base_path('scripts/kitchen-print-bridge.mjs'), 'growpos-printer-dapur.mjs', ['Content-Type' => 'text/javascript; charset=utf-8']);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'business_type' => ['required', Rule::in(array_keys(BusinessProfile::TYPES))],
            'business_modules' => ['required', 'array', 'min:1', function ($attribute, $value, $fail) {
                if (is_array($value) && array_intersect(BusinessProfile::CORE_MODULES, $value) === []) {
                    $fail('Pilih minimal satu: barang, layanan jasa, atau kuliner.');
                }
            }],
            'business_modules.*' => ['required', 'distinct', Rule::in(array_keys(BusinessProfile::MODULES))],
        ]);
        $request->user()->tenant->update($data);

        return back()->with('success', 'Jenis usaha dan fitur tersimpan. Produk, stok, serta transaksi lama tetap tersedia.');
    }
}
