<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique()->nullable();
            $table->enum('type', [
                'percentage','fixed_amount','buy_x_get_y',
                'package','category_discount','min_purchase'
            ]);
            $table->decimal('value', 10, 2)->default(0);
            $table->enum('applicable_to', ['all','category','product','customer_tier'])->default('all');
            $table->json('category_ids')->nullable();
            $table->json('product_ids')->nullable();
            $table->json('customer_tiers')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('usage_count')->default(0);
            $table->integer('max_usage')->nullable();
            $table->integer('max_usage_per_customer')->nullable();
            $table->decimal('min_purchase_amount', 12, 2)->nullable();
            $table->integer('buy_quantity')->nullable();
            $table->integer('get_quantity')->nullable();
            $table->foreignId('get_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->json('package_products')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('promotions'); }
};
