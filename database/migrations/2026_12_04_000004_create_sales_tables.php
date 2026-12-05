<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('customer_level_id')->constrained('customer_levels')->restrictOnDelete();
            $table->string('customer_level_name');
            $table->decimal('subtotal', 15, 2); // Total harga normal retail
            $table->decimal('discount_amount', 15, 2)->default(0); // Selisih harga level/qty
            $table->decimal('total_amount', 15, 2); // Total bayar
            $table->decimal('total_cost', 15, 2)->default(0); // Total HPP (termasuk barang bonus)
            $table->enum('payment_method', ['cash', 'transfer'])->default('cash');
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('change_amount', 15, 2)->default(0);
            $table->string('payment_reference')->nullable();
            $table->enum('status', ['completed', 'partial_return', 'returned'])->default('completed');
            $table->text('notes')->nullable();
            $table->timestamp('sold_at');
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('product_sku');
            $table->string('product_name');
            $table->string('unit');
            $table->unsignedInteger('qty');
            $table->unsignedInteger('returned_qty')->default(0);
            $table->decimal('base_price', 15, 2); // Snapshot harga retail
            $table->decimal('unit_price', 15, 2); // Snapshot harga final
            $table->decimal('cost_price', 15, 2); // Snapshot HPP
            $table->enum('price_source', ['retail', 'level', 'qty_pricing'])->default('retail');
            $table->string('price_note')->nullable();
            $table->decimal('subtotal', 15, 2);
            $table->decimal('total_cost', 15, 2);
            $table->timestamps();
        });

        Schema::create('sale_bonuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('promotion_id')->nullable()->constrained('promotions')->nullOnDelete();
            $table->string('promotion_name');
            $table->foreignId('trigger_product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedInteger('trigger_buy_qty');
            $table->unsignedInteger('trigger_get_qty');
            $table->boolean('is_multiple')->default(true);
            $table->foreignId('bonus_product_id')->constrained('products')->restrictOnDelete();
            $table->string('bonus_product_sku');
            $table->string('bonus_product_name');
            $table->string('bonus_unit');
            $table->unsignedInteger('bonus_qty');
            $table->unsignedInteger('returned_bonus_qty')->default(0);
            $table->decimal('cost_price', 15, 2);
            $table->decimal('total_cost', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_bonuses');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
};
