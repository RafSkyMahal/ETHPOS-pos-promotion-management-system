<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = [
        'invoice_number',
        'user_id',
        'customer_id',
        'customer_level_id',
        'customer_level_name',
        'subtotal',
        'discount_amount',
        'promo_discount_amount',
        'cashback_amount',
        'applied_promos',
        'total_amount',
        'total_cost',
        'payment_method',
        'paid_amount',
        'change_amount',
        'payment_reference',
        'status',
        'notes',
        'sold_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'promo_discount_amount' => 'decimal:2',
        'cashback_amount' => 'decimal:2',
        'applied_promos' => 'array',
        'total_amount' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'sold_at' => 'datetime',
    ];

    /**
     * Relasi ke kasir/user yang memproses transaksi.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke customer pembeli.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Relasi ke level customer saat transaksi terjadi.
     */
    public function customerLevel(): BelongsTo
    {
        return $this->belongsTo(CustomerLevel::class);
    }

    /**
     * Relasi ke item barang berbayar pada transaksi ini.
     */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * Relasi ke item barang bonus promo Buy X Get Y pada transaksi ini.
     */
    public function bonuses(): HasMany
    {
        return $this->hasMany(SaleBonus::class);
    }

    /**
     * Relasi ke daftar pengajuan/riwayat retur atas transaksi ini.
     */
    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }
}
