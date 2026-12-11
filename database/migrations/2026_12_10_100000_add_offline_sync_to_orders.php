<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Ditandai saat transaksi tunai dari antrean offline baru diterima server.
            $table->timestamp('offline_synced_at')->nullable();
            // Selisih total yang ditagih saat offline dengan harga server ketika disinkronkan.
            $table->bigInteger('price_adjustment')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['offline_synced_at', 'price_adjustment']);
        });
    }
};
