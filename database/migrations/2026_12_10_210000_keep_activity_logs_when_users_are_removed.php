<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Activity logs are an audit trail: system events (webhooks, scheduled reconciliation) have no user,
 * and removing a user must not erase what they did. user_id becomes nullable and is nulled on delete.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
        // The old column cannot hold system rows; attribute them to the business owner instead of deleting them.
        DB::table('activity_logs')->whereNull('user_id')->update([
            'user_id' => DB::raw('(select tenants.user_id from tenants where tenants.id = activity_logs.tenant_id)'),
        ]);
        DB::table('activity_logs')->whereNull('user_id')->delete();
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
