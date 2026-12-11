<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Codes were unique across the whole platform, so one shop's SKU blocked every
    // other shop (and leaked that it existed). Uniqueness now holds per business.
    // Adding composite indexes before dropping the global ones keeps MySQL's
    // foreign keys on tenant_id/product_id backed by an index throughout.
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unique(['tenant_id', 'sku']);
            $table->index(['tenant_id', 'barcode']);
        });
        Schema::table('products', fn (Blueprint $table) => $table->dropUnique(['sku']));

        Schema::table('materials', fn (Blueprint $table) => $table->unique(['tenant_id', 'sku']));
        Schema::table('materials', fn (Blueprint $table) => $table->dropUnique(['sku']));

        Schema::table('categories', fn (Blueprint $table) => $table->unique(['tenant_id', 'slug']));
        Schema::table('categories', fn (Blueprint $table) => $table->dropUnique(['slug']));

        // Variants carry no tenant_id; they are unique per product here and per
        // business in validation (ProductVariantController).
        Schema::table('product_variants', fn (Blueprint $table) => $table->unique(['product_id', 'sku']));
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropUnique(['sku']));
    }

    public function down(): void
    {
        // Restoring global uniqueness fails if two businesses now share a code;
        // resolve duplicates before rolling back. MySQL may have dropped the implicit
        // foreign-key index once the composite index existed, so give each foreign
        // key a plain index back before removing the composite one.
        Schema::table('product_variants', fn (Blueprint $table) => $table->unique('sku'));
        if (! Schema::hasIndex('product_variants', ['product_id'])) {
            Schema::table('product_variants', fn (Blueprint $table) => $table->index('product_id'));
        }
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropUnique(['product_id', 'sku']));

        foreach (['categories' => 'slug', 'materials' => 'sku', 'products' => 'sku'] as $tableName => $column) {
            Schema::table($tableName, fn (Blueprint $table) => $table->unique($column));
            if (! Schema::hasIndex($tableName, ['tenant_id'])) {
                Schema::table($tableName, fn (Blueprint $table) => $table->index('tenant_id'));
            }
        }
        Schema::table('categories', fn (Blueprint $table) => $table->dropUnique(['tenant_id', 'slug']));
        Schema::table('materials', fn (Blueprint $table) => $table->dropUnique(['tenant_id', 'sku']));
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'barcode']);
            $table->dropUnique(['tenant_id', 'sku']);
        });
    }
};
