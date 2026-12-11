<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Denah meja: posisi kotak meja di kanvas area-nya, dalam per mil (0–1000) lebar dan tinggi kanvas,
 * sehingga denah tetap sama di layar ponsel maupun desktop. Meja tanpa posisi ditata otomatis.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dining_tables', function (Blueprint $table) {
            $table->unsignedSmallInteger('pos_x')->nullable()->after('sort');
            $table->unsignedSmallInteger('pos_y')->nullable()->after('pos_x');
            $table->string('shape', 10)->default('square')->after('pos_y');
        });
    }

    public function down(): void
    {
        Schema::table('dining_tables', function (Blueprint $table) {
            $table->dropColumn(['pos_x', 'pos_y', 'shape']);
        });
    }
};
