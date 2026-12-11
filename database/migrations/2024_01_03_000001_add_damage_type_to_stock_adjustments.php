<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->setTypes(['add', 'remove', 'correction', 'damage']);
    }

    public function down(): void
    {
        $this->setTypes(['add', 'remove', 'correction']);
    }

    private function setTypes(array $types): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            $list = implode(',', array_map(fn ($t) => "'{$t}'", $types));
            DB::statement("ALTER TABLE stock_adjustments MODIFY COLUMN type ENUM({$list}) NOT NULL");
            return;
        }

        Schema::table('stock_adjustments', function (Blueprint $table) use ($types) {
            $table->enum('type', $types)->change();
        });
    }
};
