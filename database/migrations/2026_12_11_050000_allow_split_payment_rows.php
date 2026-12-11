<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bayar satu nota dengan beberapa metode: setiap bagian dicatat sebagai baris di tabel payments.
 * Kolom metode lama berupa enum tanpa 'qris_manual', jadi diganti menjadi string biasa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('payment_method', 30)->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('payment_method', ['cash', 'transfer', 'ewallet', 'qris', 'credit_card'])->change();
        });
    }
};
