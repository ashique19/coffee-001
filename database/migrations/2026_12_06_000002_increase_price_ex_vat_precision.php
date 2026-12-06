<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'price_ex_vat')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->decimal('price_ex_vat', 12, 4)->change();
            });
        }

        if (Schema::hasTable('product_product_modifier') && Schema::hasColumn('product_product_modifier', 'price_ex_vat')) {
            Schema::table('product_product_modifier', function (Blueprint $table): void {
                $table->decimal('price_ex_vat', 12, 4)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'price_ex_vat')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->decimal('price_ex_vat', 10, 2)->change();
            });
        }

        if (Schema::hasTable('product_product_modifier') && Schema::hasColumn('product_product_modifier', 'price_ex_vat')) {
            Schema::table('product_product_modifier', function (Blueprint $table): void {
                $table->decimal('price_ex_vat', 10, 2)->nullable()->change();
            });
        }
    }
};
