<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPriceLevel extends Model
{
    protected $fillable = [
        'product_id',
        'customer_level_id',
        'price',
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    /**
     * Relasi ke produk terkait.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Relasi ke level customer terkait.
     */
    public function customerLevel(): BelongsTo
    {
        return $this->belongsTo(CustomerLevel::class);
    }
}
