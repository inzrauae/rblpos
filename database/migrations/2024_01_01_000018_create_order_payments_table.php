<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->enum('method', ['cash','card','digital_wallet','bank_transfer']);
            $table->decimal('amount', 12, 2);
            $table->string('reference')->nullable();
            $table->string('card_last_four')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('order_payments'); }
};
