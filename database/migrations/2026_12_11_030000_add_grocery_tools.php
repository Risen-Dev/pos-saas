<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('batch_code', 60)->nullable();
            $table->date('expires_at');
            $table->decimal('quantity', 15, 3);
            $table->foreignId('stock_movement_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('cleared_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'expires_at']);
        });
        Schema::table('products', function (Blueprint $table) {
            $table->json('group_prices')->nullable();
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->string('price_group', 30)->nullable();
            $table->decimal('credit_limit', 15, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customers', fn (Blueprint $table) => $table->dropColumn(['price_group', 'credit_limit']));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('group_prices'));
        Schema::dropIfExists('product_batches');
    }
};
