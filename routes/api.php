<?php

use App\Http\Controllers\PaymentCallbackController;
use Illuminate\Support\Facades\Route; // <--- Pastikan import ini ada

// Rute Webhook Penerima Sinyal Lunas dari Midtrans
// Route::post('/api/midtrans/callback', [App\Http\Controllers\PaymentCallbackController::class, 'handleNotification']);
// Route::post('/api/midtrans/callback', [PaymentCallbackController::class, 'handleNotification']);
Route::post('/midtrans/callback', [PaymentCallbackController::class, 'handleNotification']);

// Jembatan cetak printer dapur di toko: diautentikasi dengan token outlet, bukan sesi login.
Route::middleware('throttle:120,1')->prefix('kitchen-bridge')->group(function () {
    Route::get('/jobs', [App\Http\Controllers\KitchenBridgeController::class, 'jobs'])->name('kitchen-bridge.jobs');
    Route::post('/jobs/{job}', [App\Http\Controllers\KitchenBridgeController::class, 'report'])->whereNumber('job')->name('kitchen-bridge.report');
});
