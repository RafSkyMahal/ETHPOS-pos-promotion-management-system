<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductQuantityPricing extends Model
{
    protected $fillable = [
        'product_id',
        'customer_level_id',
        'min_qty',
        'price',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke produk terkait.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relasi ke level customer tertentu (null berarti berlaku untuk semua level).
     */
    public function customerLevel(): BelongsTo
    {
        return $this->belongsTo(CustomerLevel::class);
    }
}
