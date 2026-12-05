<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerLevel extends Model
{
    protected $fillable = [
        'code',
        'name',
        'badge_color',
        'description',
        'priority_order',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    /**
     * Relasi ke daftar customer yang tergabung pada level ini.
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * Relasi ke daftar harga khusus produk untuk level ini.
     */
    public function priceLevels(): HasMany
    {
        return $this->hasMany(ProductPriceLevel::class);
    }
}
