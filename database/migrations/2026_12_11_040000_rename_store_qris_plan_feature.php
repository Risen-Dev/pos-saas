<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * QRIS milik toko sendiri gratis untuk semua paket. Hanya label fitur yang berganti, urutan fitur tetap.
 */
return new class extends Migration
{
    private const OLD = 'QRIS & transfer manual';

    private const NEW = 'QRIS toko sendiri (gratis) & transfer manual';

    public function up(): void
    {
        $this->rename(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->rename(self::NEW, self::OLD);
    }

    private function rename(string $from, string $to): void
    {
        if (! Schema::hasTable('plans')) {
            return;
        }
        foreach (DB::table('plans')->whereNotNull('features')->get(['id', 'features']) as $plan) {
            $features = json_decode($plan->features, true);
            if (! is_array($features) || ! array_key_exists($from, $features)) {
                continue;
            }
            $renamed = [];
            foreach ($features as $label => $included) {
                $renamed[$label === $from ? $to : $label] = $included;
            }
            DB::table('plans')->where('id', $plan->id)->update(['features' => json_encode($renamed), 'updated_at' => now()]);
        }
    }
};
