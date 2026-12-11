<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Services get a cost (what it costs you to deliver them), and every sold line
 * keeps the unit cost at the time of sale, so profit reports stay correct when
 * prices or costs change later.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'service_cost')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('service_cost', 12, 2)->nullable()->after('service_price');
            });
        }
        if (!Schema::hasColumn('order_items', 'unit_cost')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->decimal('unit_cost', 12, 2)->nullable()->after('unit_price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('order_items', 'unit_cost')) {
            Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('unit_cost'));
        }
        if (Schema::hasColumn('products', 'service_cost')) {
            Schema::table('products', fn (Blueprint $table) => $table->dropColumn('service_cost'));
        }
    }
};
