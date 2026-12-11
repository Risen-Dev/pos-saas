<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Simple service tools: duration and commission on services, staff commission, and bookings. Additive only. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_minutes')->nullable()->after('type');
            $table->decimal('commission_percent', 5, 2)->nullable()->after('duration_minutes');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('commission_percent', 5, 2)->nullable()->after('role');
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('commission_amount', 15, 2)->default(0)->after('subtotal');
        });
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 30)->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('starts_at');
            $table->string('status', 20)->default('scheduled');
            $table->string('notes', 300)->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['tenant_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('commission_amount'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('commission_percent'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['duration_minutes', 'commission_percent']));
    }
};
