<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('size', 40)->nullable()->after('name');
            $table->string('color', 40)->nullable()->after('size');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('exchange_from_order_id')->nullable()->constrained('orders')->nullOnDelete();
        });
        Schema::table('order_returns', function (Blueprint $table) {
            $table->foreignId('exchange_order_id')->nullable()->constrained('orders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_returns', fn (Blueprint $table) => $table->dropConstrainedForeignId('exchange_order_id'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('exchange_from_order_id'));
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn(['size', 'color']));
    }
};
