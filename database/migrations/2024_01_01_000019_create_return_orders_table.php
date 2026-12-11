<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('return_orders', function (Blueprint $table) {
            $table->id();
            $table->string('return_number')->unique();
            $table->foreignId('order_id')->constrained()->onDelete('restrict');
            $table->string('order_number');
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('refund_amount', 14, 2)->default(0);
            $table->text('reason');
            $table->text('notes')->nullable();
            $table->enum('status', ['processing','completed','rejected'])->default('completed');
            $table->string('processed_by')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('return_orders'); }
};
