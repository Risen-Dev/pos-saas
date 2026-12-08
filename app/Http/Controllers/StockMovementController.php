<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;

class StockMovementController extends Controller
{
    public function index()
    {
        $movements = StockMovement::with(['product', 'material', 'user'])->latest()->paginate(20);

        return view('inventory.history', compact('movements'));
    }
}
