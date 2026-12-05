<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('promo_type', ['buy_x_get_y'])->default('buy_x_get_y');
            $table->foreignId('buy_product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('buy_qty');
            $table->foreignId('get_product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('get_qty');
            $table->foreignId('customer_level_id')->nullable()->constrained('customer_levels')->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_multiple')->default(true);
            $table->boolean('stackable_with_qty_pricing')->default(true);
            $table->unsignedInteger('priority')->default(10);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
