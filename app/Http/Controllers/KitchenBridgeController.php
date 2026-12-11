<?php

namespace App\Http\Controllers;

use App\Services\KitchenPrinter;
use Illuminate\Http\Request;

/** API untuk aplikasi jembatan cetak di toko (scripts/kitchen-print-bridge.mjs). */
class KitchenBridgeController extends Controller
{
    public function jobs(Request $request, KitchenPrinter $printer)
    {
        $tenantId = $this->tenant($request, $printer);

        return response()->json(['jobs' => $printer->claim($tenantId)]);
    }

    public function report(Request $request, int $job, KitchenPrinter $printer)
    {
        $tenantId = $this->tenant($request, $printer);
        $data = $request->validate(['status' => 'required|in:printed,failed', 'error' => 'nullable|string|max:500']);
        abort_unless($printer->report($tenantId, $job, $data['status'] === 'printed', $data['error'] ?? null), 404);

        return response()->json(['success' => true]);
    }

    private function tenant(Request $request, KitchenPrinter $printer): int
    {
        $tenantId = $printer->tenantForToken($request->bearerToken());
        abort_unless($tenantId, 401, 'Token jembatan cetak tidak valid. Buat token baru di Pengaturan usaha.');

        return $tenantId;
    }
}
