<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_wallets', function (Blueprint $table) {
            $table->timestamp('bank_account_changed_at')->nullable()->after('account_name');
        });
    }

    public function down(): void
    {
        Schema::table('tenant_wallets', function (Blueprint $table) {
            $table->dropColumn('bank_account_changed_at');
        });
    }
};
