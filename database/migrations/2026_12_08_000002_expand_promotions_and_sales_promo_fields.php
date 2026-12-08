<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah promo_type agar mendukung buy_x_get_y, discount, dan cashback,
        // serta buat kolom Buy X Get Y menjadi nullable untuk jenis promo lain.
        DB::statement("ALTER TABLE promotions MODIFY COLUMN promo_type ENUM('buy_x_get_y', 'discount', 'cashback') NOT NULL DEFAULT 'buy_x_get_y'");
        DB::statement("ALTER TABLE promotions MODIFY COLUMN buy_product_id BIGINT UNSIGNED NULL");
        DB::statement("ALTER TABLE promotions MODIFY COLUMN buy_qty INT UNSIGNED NULL");
        DB::statement("ALTER TABLE promotions MODIFY COLUMN get_product_id BIGINT UNSIGNED NULL");
        DB::statement("ALTER TABLE promotions MODIFY COLUMN get_qty INT UNSIGNED NULL");

        Schema::table('promotions', function (Blueprint $table) {
            $table->enum('discount_type', ['percentage', 'fixed'])->nullable()->after('get_qty');
            $table->decimal('discount_value', 15, 2)->nullable()->after('discount_type');
            $table->decimal('max_discount', 15, 2)->nullable()->after('discount_value');
            $table->decimal('min_purchase', 15, 2)->nullable()->after('max_discount');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('promo_discount_amount', 15, 2)->default(0)->after('discount_amount');
            $table->decimal('cashback_amount', 15, 2)->default(0)->after('promo_discount_amount');
            $table->json('applied_promos')->nullable()->after('cashback_amount');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['promo_discount_amount', 'cashback_amount', 'applied_promos']);
        });

        Schema::table('promotions', function (Blueprint $table) {
            $table->dropColumn(['discount_type', 'discount_value', 'max_discount', 'min_purchase']);
        });

        DB::statement("ALTER TABLE promotions MODIFY COLUMN promo_type ENUM('buy_x_get_y') NOT NULL DEFAULT 'buy_x_get_y'");
    }
};
