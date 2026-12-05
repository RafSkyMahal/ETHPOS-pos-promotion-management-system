<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'product_id',
        'product_sku',
        'product_name',
        'unit',
        'qty',
        'returned_qty',
        'base_price',
        'unit_price',
        'cost_price',
        'price_source',
        'price_note',
        'subtotal',
        'total_cost',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    /**
     * Relasi ke header transaksi penjualan.
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * Relasi ke master produk terkait.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Accessor sisa qty yang masih dapat diretur dari item transaksi asal.
     */
    public function getReturnableQtyAttribute(): int
    {
        return max(0, $this->qty - $this->returned_qty);
    }
}
