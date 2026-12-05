<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Promotion extends Model
{
    protected $fillable = [
        'name',
        'promo_type',
        'buy_product_id',
        'buy_qty',
        'get_product_id',
        'get_qty',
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
     * Mengecek apakah promo sedang aktif dan berlaku pada tanggal tertentu.
     */
    public function isValidOn(string $date): bool
    {
        return $this->is_active
            && $this->start_date->format('Y-m-d') <= $date
            && $this->end_date->format('Y-m-d') >= $date;
    }
}
