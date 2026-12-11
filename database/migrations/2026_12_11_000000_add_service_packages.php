<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Prepaid service packages: buy N sessions of one service, use them one by one at the till. Additive only. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('package_service_id')->nullable()->after('commission_percent')->constrained('products')->nullOnDelete();
            $table->unsignedSmallInteger('package_sessions')->nullable()->after('package_service_id');
        });
        Schema::create('customer_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('service_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('order_item_id')->nullable();
            $table->string('name');
            $table->unsignedInteger('sessions_total');
            $table->unsignedInteger('sessions_left');
            $table->decimal('session_value', 15, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->index(['tenant_id', 'customer_id', 'status']);
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_package_id')->nullable()->after('commission_amount');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('customer_package_id'));
        Schema::dropIfExists('customer_packages');
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('package_service_id');
            $table->dropColumn('package_sessions');
        });
    }
};
