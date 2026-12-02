<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'calories')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->unsignedInteger('calories')->nullable()->after('vat_rate');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'calories')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn('calories');
            });
        }
    }
};
