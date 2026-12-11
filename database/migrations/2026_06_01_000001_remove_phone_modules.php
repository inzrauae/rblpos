<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Removes the phone-shop specific modules (repairs, warranties, IMEI tracking
 * and mobile device fields) from databases that were created before they
 * were taken out of the app. On a fresh install this is a no-op.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['repair_payments', 'repair_items', 'repairs', 'warranties', 'imei_serials'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        $this->dropColumnsIfPresent('products', ['brand', 'model_number', 'color', 'storage_capacity', 'ram', 'condition', 'has_imei']);
        $this->dropColumnsIfPresent('order_items', ['imei_number', 'serial_number']);
    }

    public function down(): void
    {
        // Intentionally irreversible: the modules no longer exist in the app.
    }

    private function dropColumnsIfPresent(string $table, array $columns): void
    {
        $present = array_values(array_filter($columns, fn ($c) => Schema::hasColumn($table, $c)));
        if ($present) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn($present));
        }
    }
};
