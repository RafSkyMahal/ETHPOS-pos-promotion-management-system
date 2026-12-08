<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesReturn extends Model
{
    protected $fillable = [
        'return_number',
        'sale_id',
        'user_id',
        'return_date',
        'reason',
        'refund_method',
        'gross_return_amount',
        'bonus_penalty_amount',
        'refund_amount',
        'customer_due_amount',
        'status',
        'return_bonus_physically',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'notes',
    ];

    protected $casts = [
        'return_date' => 'datetime',
        'approved_at' => 'datetime',
        'return_bonus_physically' => 'boolean',
        'gross_return_amount' => 'decimal:2',
        'bonus_penalty_amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'customer_due_amount' => 'decimal:2',
    ];

    /**
     * Relasi ke Kepala Gudang yang menyetujui atau menolak retur.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Relasi ke transaksi penjualan asal yang diretur.
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * Relasi ke kasir/user yang mengajukan retur.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke detail item barang yang diretur (berbayar maupun bonus).
     */
    public function items(): HasMany
    {
        return $this->hasMany(SalesReturnItem::class);
    }
}
