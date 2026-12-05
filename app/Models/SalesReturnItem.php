<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesReturnItem extends Model
{
    protected $fillable = [
        'sales_return_id',
        'sale_item_id',
        'sale_bonus_id',
        'product_id',
        'item_type',
        'qty',
        'unit_price',
        'subtotal',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    /**
     * Relasi ke header dokumen retur.
     */
    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class);
    }

    /**
     * Relasi ke item penjualan berbayar asal (jika tipe = paid).
     */
    public function saleItem(): BelongsTo
    {
        return $this->belongsTo(SaleItem::class);
    }

    /**
     * Relasi ke item bonus promo asal (jika tipe = bonus).
     */
    public function saleBonus(): BelongsTo
    {
        return $this->belongsTo(SaleBonus::class);
    }

    /**
     * Relasi ke master produk yang diretur.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
