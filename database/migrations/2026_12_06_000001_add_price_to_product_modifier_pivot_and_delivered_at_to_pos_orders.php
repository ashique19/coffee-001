<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_product_modifier') && ! Schema::hasColumn('product_product_modifier', 'price_ex_vat')) {
            Schema::table('product_product_modifier', function (Blueprint $table): void {
                $table->decimal('price_ex_vat', 10, 2)->nullable();
            });
        }

        if (Schema::hasTable('pos_orders') && ! Schema::hasColumn('pos_orders', 'delivered_at')) {
            Schema::table('pos_orders', function (Blueprint $table): void {
                $table->timestamp('delivered_at')->nullable()->after('paid_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('product_product_modifier') && Schema::hasColumn('product_product_modifier', 'price_ex_vat')) {
            Schema::table('product_product_modifier', function (Blueprint $table): void {
                $table->dropColumn('price_ex_vat');
            });
        }

        if (Schema::hasTable('pos_orders') && Schema::hasColumn('pos_orders', 'delivered_at')) {
            Schema::table('pos_orders', function (Blueprint $table): void {
                $table->dropColumn('delivered_at');
            });
        }
    }
};
