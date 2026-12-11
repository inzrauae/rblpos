<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds a "pending" order status: an invoice issued but not yet fully paid.
 */
return new class extends Migration
{
    private function setStatuses(array $statuses): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'])) {
            $list = implode(',', array_map(fn ($s) => "'".$s."'", $statuses));
            DB::statement("ALTER TABLE orders MODIFY status ENUM($list) NOT NULL DEFAULT 'completed'");
            return;
        }

        Schema::table('orders', function (Blueprint $table) use ($statuses) {
            $table->enum('status', $statuses)->default('completed')->change();
        });
    }

    public function up(): void
    {
        $this->setStatuses(['pending', 'completed', 'partial_refund', 'refunded', 'void']);
    }

    public function down(): void
    {
        DB::table('orders')->where('status', 'pending')->update(['status' => 'completed']);
        $this->setStatuses(['completed', 'partial_refund', 'refunded', 'void']);
    }
};
