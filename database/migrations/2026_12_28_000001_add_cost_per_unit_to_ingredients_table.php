<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ingredients') || Schema::hasColumn('ingredients', 'cost_per_unit')) {
            return;
        }

        Schema::table('ingredients', function (Blueprint $table) {
            $table->decimal('cost_per_unit', 12, 4)->default(0)->after('quantity_on_hand');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ingredients') || ! Schema::hasColumn('ingredients', 'cost_per_unit')) {
            return;
        }

        Schema::table('ingredients', function (Blueprint $table) {
            $table->dropColumn('cost_per_unit');
        });
    }
};
