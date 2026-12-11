<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Antrean cetak printer dapur. GrowPOS di cloud tidak bisa menjangkau printer di jaringan toko,
 * jadi aplikasi jembatan kecil di toko mengambil tiket dari antrean ini dan mengirimnya ke printer.
 * Pesanan tetap tercatat apa pun status cetaknya; tiket manual selalu tersedia sebagai cadangan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kitchen_print_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 12)->default('pending'); // pending, printing, printed, failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('error', 255)->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status', 'id']);
            $table->index(['order_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kitchen_print_jobs');
    }
};
