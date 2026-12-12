<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - salary_payments: wages paid to workers. Counted as an expense and taken
 *   off gross profit to give net profit.
 * - orders.edited_at / edited_by: who last changed an invoice after it was made.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('salary_payments')) {
            Schema::create('salary_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('worker_name');
                $table->decimal('amount', 12, 2);
                $table->date('paid_on');
                $table->string('salary_month', 7)->nullable(); // YYYY-MM the pay is for
                $table->string('method', 30)->default('cash');
                $table->string('notes', 500)->nullable();
                $table->string('recorded_by')->nullable();
                $table->timestamps();
                $table->index('paid_on');
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'edited_at')) {
                $table->timestamp('edited_at')->nullable();
            }
            if (!Schema::hasColumn('orders', 'edited_by')) {
                $table->string('edited_by')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_payments');
        Schema::table('orders', function (Blueprint $table) {
            foreach (['edited_at', 'edited_by'] as $col) {
                if (Schema::hasColumn('orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
