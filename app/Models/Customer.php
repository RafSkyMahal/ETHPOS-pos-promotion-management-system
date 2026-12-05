<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'code',
        'name',
        'phone',
        'address',
        'customer_level_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke level member/customer (Retail, Warrior, Silver, Gold, Grosir).
     */
    public function level(): BelongsTo
    {
        return $this->belongsTo(CustomerLevel::class, 'customer_level_id');
    }

    /**
     * Relasi ke riwayat transaksi penjualan milik customer ini.
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
