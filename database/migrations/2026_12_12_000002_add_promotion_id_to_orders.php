<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Which promotion a sale used, for per-customer limits and reporting. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('orders', 'promotion_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->foreignId('promotion_id')->nullable()->constrained('promotions')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'promotion_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropConstrainedForeignId('promotion_id');
            });
        }
    }
};
