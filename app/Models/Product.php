<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'sku',
        'barcode',
        'name',
        'image',
        'category',
        'unit',
        'pack_qty',
        'pack_unit',
        'cost_price',
        'base_price',
        'stock',
        'min_stock',
        'is_active',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'base_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke daftar harga berdasarkan level customer (Price Level).
     */
    public function priceLevels(): HasMany
    {
        return $this->hasMany(ProductPriceLevel::class);
    }

    /**
     * Relasi ke daftar harga berdasarkan jumlah pembelian (Quantity Pricing).
     */
    public function quantityPricings(): HasMany
    {
        return $this->hasMany(ProductQuantityPricing::class)->orderBy('min_qty');
    }

    /**
     * Relasi ke log pergerakan/mutasi stok produk ini.
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    /**
     * Accessor URL foto produk (menggunakan path relatif public atau fallback null).
     */
    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image) {
            return null;
        }
        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }
        return asset($this->image);
    }
}
