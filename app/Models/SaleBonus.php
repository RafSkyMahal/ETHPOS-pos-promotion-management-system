<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleBonus extends Model
{
    protected $fillable = [
        'sale_id',
        'promotion_id',
        'promotion_name',
        'trigger_product_id',
        'trigger_buy_qty',
        'trigger_get_qty',
        'is_multiple',
        'bonus_product_id',
        'bonus_product_sku',
        'bonus_product_name',
        'bonus_unit',
        'bonus_qty',
        'returned_bonus_qty',
        'cost_price',
        'total_cost',
    ];

    protected $casts = [
        'is_multiple' => 'boolean',
        'cost_price' => 'decimal:2',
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
     * Relasi ke aturan promo asal.
     */
    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    /**
     * Relasi ke master produk barang bonus.
     */
    public function bonusProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'bonus_product_id');
    }

    /**
     * Accessor sisa qty bonus yang belum dikembalikan.
     */
    public function getReturnableBonusQtyAttribute(): int
    {
        return max(0, $this->bonus_qty - $this->returned_bonus_qty);
    }
}
