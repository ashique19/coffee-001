<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_product_modifier') || Schema::hasColumn('product_product_modifier', 'cost_per_unit')) {
            return;
        }

        Schema::table('product_product_modifier', function (Blueprint $table) {
            $table->decimal('cost_per_unit', 12, 4)->nullable()->default(null)->after('price_ex_vat');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_product_modifier') || ! Schema::hasColumn('product_product_modifier', 'cost_per_unit')) {
            return;
        }

        Schema::table('product_product_modifier', function (Blueprint $table) {
            $table->dropColumn('cost_per_unit');
        });
    }
};
