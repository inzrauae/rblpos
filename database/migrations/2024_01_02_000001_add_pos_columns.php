<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('sku_prefix', 8)->nullable()->after('icon');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->boolean('show_in_pos')->default(true)->after('image');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('sku_prefix');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('show_in_pos');
        });
    }
};
