<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Transfer stok antar-outlet milik pemilik yang sama. Mutasi stoknya tetap tercatat di stock_movements
 * kedua outlet (stok keluar di asal, stok masuk di tujuan); tabel ini menyimpan bukti transfernya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignId('target_tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('operation_key')->unique();
            $table->string('request_hash', 64);
            $table->string('note', 300)->nullable();
            $table->timestamps();
            $table->index(['source_tenant_id', 'created_at']);
            $table->index(['target_tenant_id', 'created_at']);
        });
        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('target_product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('source_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignId('target_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('product_name');
            $table->decimal('quantity', 15, 3);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
    }
};
