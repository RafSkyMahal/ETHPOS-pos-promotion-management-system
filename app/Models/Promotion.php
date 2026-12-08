<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promotion extends Model
{
    public const TYPE_BUY_X_GET_Y = 'buy_x_get_y';
    public const TYPE_DISCOUNT = 'discount';
    public const TYPE_CASHBACK = 'cashback';

    protected $fillable = [
        'name',
        'promo_type',
        'buy_product_id',
        'buy_qty',
        'get_product_id',
        'get_qty',
        'discount_type',
        'discount_value',
        'max_discount',
        'min_purchase',
        'customer_level_id',
        'start_date',
        'end_date',
        'is_multiple',
        'stackable_with_qty_pricing',
        'priority',
        'is_active',
        'description',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'max_discount' => 'decimal:2',
        'min_purchase' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_multiple' => 'boolean',
        'stackable_with_qty_pricing' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke produk yang harus dibeli (X) untuk memicu promo.
     */
    public function buyProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'buy_product_id');
    }

    /**
     * Relasi ke produk yang diberikan gratis (Y) sebagai bonus.
     */
    public function getProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'get_product_id');
    }

    /**
     * Relasi ke target level customer (null jika berlaku untuk semua level).
     */
    public function customerLevel(): BelongsTo
    {
        return $this->belongsTo(CustomerLevel::class);
    }

    /**
     * Label human-readable untuk jenis promo.
     */
    public function promoTypeLabel(): string
    {
        return match ($this->promo_type) {
            self::TYPE_DISCOUNT => 'Diskon',
            self::TYPE_CASHBACK => 'Cashback',
            default => 'Buy X Get Y',
        };
    }

    /**
     * Mengecek apakah promo sedang aktif dan berlaku pada tanggal tertentu.
     */
    public function isValidOn(string $date): bool
    {
        return $this->is_active
            && $this->start_date->format('Y-m-d') <= $date
            && $this->end_date->format('Y-m-d') >= $date;
    }
}
