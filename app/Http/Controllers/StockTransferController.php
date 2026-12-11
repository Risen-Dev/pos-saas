<?php

namespace App\Http\Controllers;

use App\Services\StockTransfer;
use Illuminate\Http\Request;

class StockTransferController extends Controller
{
    public function store(Request $request, StockTransfer $transfer)
    {
        $data = $request->validate([
            'target_id' => 'required|integer',
            'operation_key' => 'required|uuid',
            'note' => 'nullable|string|max:300',
            'lines' => 'required|array|min:1|max:50',
            'lines.*.item' => ['required', 'string', 'regex:/^\d+(-\d+)?$/'],
            'lines.*.quantity' => 'required|numeric|decimal:0,3|min:0.001|max:1000000000',
        ], [], ['lines.*.item' => 'barang', 'lines.*.quantity' => 'jumlah', 'target_id' => 'outlet tujuan']);
        // "item" = id produk, atau "produk-varian" untuk barang bervarian.
        $data['lines'] = array_map(function ($line) {
            [$productId, $variantId] = array_pad(explode('-', $line['item']), 2, null);

            return ['product_id' => (int) $productId, 'variant_id' => $variantId ? (int) $variantId : null, 'quantity' => $line['quantity']];
        }, $data['lines']);
        $id = $transfer->send($request->user(), $data);

        return redirect()->route('outlets.index')->with('success', 'Transfer stok #'.$id.' tercatat. Stok outlet ini berkurang dan stok outlet tujuan bertambah.');
    }
}
