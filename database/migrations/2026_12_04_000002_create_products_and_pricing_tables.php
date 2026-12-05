<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('barcode')->nullable()->index();
            $table->string('name');
            $table->string('category')->default('Umum');
            $table->string('unit')->default('pcs');
            $table->decimal('cost_price', 15, 2)->default(0); // HPP
            $table->decimal('base_price', 15, 2)->default(0); // Harga Retail Default
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(5);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_price_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('customer_level_id')->constrained('customer_levels')->cascadeOnDelete();
            $table->decimal('price', 15, 2);
            $table->timestamps();

            $table->unique(['product_id', 'customer_level_id']);
        });

        Schema::create('product_quantity_pricings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('customer_level_id')->nullable()->constrained('customer_levels')->cascadeOnDelete();
            $table->unsignedInteger('min_qty');
            $table->decimal('price', 15, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_quantity_pricings');
        Schema::dropIfExists('product_price_levels');
        Schema::dropIfExists('products');
    }
};
