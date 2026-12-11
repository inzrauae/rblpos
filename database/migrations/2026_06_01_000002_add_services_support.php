<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets the catalogue hold services as well as stocked products.
 * A service has a fixed price on the product row and no stock batches,
 * so sale/return lines for services carry no batch_id.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('type', 20)->default('product')->after('category_id')->index();
            $table->decimal('service_price', 12, 2)->nullable()->after('unit');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('batch_id')->nullable()->change();
        });

        Schema::table('return_items', function (Blueprint $table) {
            $table->unsignedBigInteger('batch_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['type']);
            $table->dropColumn(['type', 'service_price']);
        });
    }
};
