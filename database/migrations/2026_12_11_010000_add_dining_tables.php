<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A simple table list for food businesses: name, seats, and whether it is occupied. Additive only. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dining_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name', 30);
            $table->string('area', 40)->nullable();
            $table->unsignedSmallInteger('seats')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->dateTime('occupied_since')->nullable();
            $table->foreignId('current_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dining_tables');
    }
};
