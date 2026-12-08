<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesReturnService
{
    public function previewReturn(Sale $sale, array $returnQuantities, bool $returnBonusPhysically = true): array
    {
        $sale->loadMissing(['items', 'bonuses.bonusProduct']);

        // Hitung qty yang masih pending pada pengajuan retur lain agar tidak double-return
        $pendingBySaleItem = SalesReturnItem::whereHas('salesReturn', function ($q) use ($sale) {
            $q->where('sale_id', $sale->id)->where('status', 'pending');
        })->where('item_type', 'paid')->get()->groupBy('sale_item_id')->map->sum('qty');

        $paidLines = [];
        $grossReturnAmount = 0;
        $remainingPaidQtyByProduct = [];

        foreach ($sale->items as $item) {
            $reqQty = max(0, (int) ($returnQuantities[$item->id] ?? 0));
            $pendingQty = (int) ($pendingBySaleItem[$item->id] ?? 0);
            $maxReturnable = max(0, $item->returnable_qty - $pendingQty);

            if ($reqQty > $maxReturnable) {
                throw ValidationException::withMessages([
                    'items' => "Jumlah retur untuk {$item->product_name} melebihi sisa yang dapat diretur ({$maxReturnable} {$item->unit}).",
                ]);
            }

            $remainingAfterReturn = $item->qty - $item->returned_qty - $pendingQty - $reqQty;
            $remainingPaidQtyByProduct[$item->product_id] = ($remainingPaidQtyByProduct[$item->product_id] ?? 0) + $remainingAfterReturn;

            if ($reqQty > 0) {
                $lineSubtotal = $reqQty * (float) $item->unit_price;
                $grossReturnAmount += $lineSubtotal;
                $paidLines[] = [
                    'sale_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product_name,
                    'unit' => $item->unit,
                    'qty' => $reqQty,
                    'unit_price' => (float) $item->unit_price,
                    'subtotal' => $lineSubtotal,
                ];
            }
        }

        // Hitung dampak retur terhadap bonus promo transaksi awal
        $bonusAdjustments = [];
        $bonusPenaltyAmount = 0;

        foreach ($sale->bonuses as $bonus) {
            $remainingTriggerQty = $remainingPaidQtyByProduct[$bonus->trigger_product_id] ?? 0;

            if ($remainingTriggerQty < $bonus->trigger_buy_qty) {
                $newEntitledBonus = 0;
            } else {
                $mult = $bonus->is_multiple
                    ? (int) floor($remainingTriggerQty / $bonus->trigger_buy_qty)
                    : 1;
                $newEntitledBonus = $mult * $bonus->trigger_get_qty;
            }

            $currentlyKeptBonus = $bonus->bonus_qty - $bonus->returned_bonus_qty;
            $bonusToReturn = max(0, $currentlyKeptBonus - $newEntitledBonus);

            if ($bonusToReturn > 0) {
                $bonusUnitValue = $bonus->bonusProduct
                    ? (float) $bonus->bonusProduct->base_price
                    : (float) $bonus->cost_price;

                $penalty = $returnBonusPhysically ? 0 : ($bonusToReturn * $bonusUnitValue);
                $bonusPenaltyAmount += $penalty;

                $bonusAdjustments[] = [
                    'sale_bonus_id' => $bonus->id,
                    'promotion_name' => $bonus->promotion_name,
                    'bonus_product_id' => $bonus->bonus_product_id,
                    'bonus_product_name' => $bonus->bonus_product_name,
                    'bonus_unit' => $bonus->bonus_unit,
                    'qty_to_return' => $bonusToReturn,
                    'unit_value' => $bonusUnitValue,
                    'penalty_if_not_returned' => $bonusToReturn * $bonusUnitValue,
                    'returned_physically' => $returnBonusPhysically,
                ];
            }
        }

        $netAmount = $grossReturnAmount - $bonusPenaltyAmount;
        $refundAmount = max(0, $netAmount);
        $customerDueAmount = max(0, -$netAmount);

        return [
            'paid_lines' => $paidLines,
            'bonus_adjustments' => $bonusAdjustments,
            'gross_return_amount' => $grossReturnAmount,
            'bonus_penalty_amount' => $bonusPenaltyAmount,
            'refund_amount' => $refundAmount,
            'customer_due_amount' => $customerDueAmount,
        ];
    }

    /**
     * Kasir mengajukan retur (status = pending), menunggu persetujuan Kepala Gudang.
     */
    public function submitReturnRequest(Sale $sale, array $payload, int $userId): SalesReturn
    {
        return DB::transaction(function () use ($sale, $payload, $userId) {
            $sale = Sale::with(['items', 'bonuses.bonusProduct'])
                ->lockForUpdate()
                ->findOrFail($sale->id);

            $returnBonusPhysically = (bool) ($payload['return_bonus_physically'] ?? true);
            $preview = $this->previewReturn(
                $sale,
                $payload['items'] ?? [],
                $returnBonusPhysically
            );

            if (empty($preview['paid_lines'])) {
                throw ValidationException::withMessages([
                    'items' => 'Pilih minimal 1 barang yang akan diretur.',
                ]);
            }

            $salesReturn = SalesReturn::create([
                'return_number' => $this->generateReturnNumber(),
                'sale_id' => $sale->id,
                'user_id' => $userId,
                'return_date' => now(),
                'reason' => $payload['reason'],
                'refund_method' => $payload['refund_method'] ?? $sale->payment_method,
                'gross_return_amount' => $preview['gross_return_amount'],
                'bonus_penalty_amount' => $preview['bonus_penalty_amount'],
                'refund_amount' => $preview['refund_amount'],
                'customer_due_amount' => $preview['customer_due_amount'],
                'status' => 'pending',
                'return_bonus_physically' => $returnBonusPhysically,
                'notes' => $payload['notes'] ?? null,
            ]);

            foreach ($preview['paid_lines'] as $line) {
                SalesReturnItem::create([
                    'sales_return_id' => $salesReturn->id,
                    'sale_item_id' => $line['sale_item_id'],
                    'product_id' => $line['product_id'],
                    'item_type' => 'paid',
                    'qty' => $line['qty'],
                    'unit_price' => $line['unit_price'],
                    'subtotal' => $line['subtotal'],
                ]);
            }

            foreach ($preview['bonus_adjustments'] as $adj) {
                if (!$adj['returned_physically']) {
                    continue;
                }

                SalesReturnItem::create([
                    'sales_return_id' => $salesReturn->id,
                    'sale_bonus_id' => $adj['sale_bonus_id'],
                    'product_id' => $adj['bonus_product_id'],
                    'item_type' => 'bonus',
                    'qty' => $adj['qty_to_return'],
                    'unit_price' => 0,
                    'subtotal' => 0,
                ]);
            }

            return $salesReturn->load(['items.product', 'sale', 'user']);
        });
    }

    /**
     * Kepala Gudang menyetujui retur -> baru mengembalikan stok dan update transaksi asal.
     */
    public function approveReturn(SalesReturn $salesReturn, int $approverId): SalesReturn
    {
        return DB::transaction(function () use ($salesReturn, $approverId) {
            $salesReturn = SalesReturn::with(['items', 'sale.items', 'sale.bonuses'])
                ->lockForUpdate()
                ->findOrFail($salesReturn->id);

            if ($salesReturn->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan retur ini sudah diproses sebelumnya.',
                ]);
            }

            $sale = $salesReturn->sale;

            foreach ($salesReturn->items as $retItem) {
                if ($retItem->item_type === 'paid' && $retItem->sale_item_id) {
                    $saleItem = $sale->items->firstWhere('id', $retItem->sale_item_id);
                    if (!$saleItem || $retItem->qty > $saleItem->returnable_qty) {
                        throw ValidationException::withMessages([
                            'items' => 'Jumlah retur melebihi sisa transaksi asal.',
                        ]);
                    }
                    $saleItem->increment('returned_qty', $retItem->qty);
                } elseif ($retItem->item_type === 'bonus' && $retItem->sale_bonus_id) {
                    $saleBonus = $sale->bonuses->firstWhere('id', $retItem->sale_bonus_id);
                    if ($saleBonus) {
                        $saleBonus->increment('returned_bonus_qty', $retItem->qty);
                    }
                }

                $product = Product::lockForUpdate()->findOrFail($retItem->product_id);
                $before = $product->stock;
                $product->increment('stock', $retItem->qty);

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $approverId,
                    'type' => 'return_in',
                    'qty' => $retItem->qty,
                    'stock_before' => $before,
                    'stock_after' => $before + $retItem->qty,
                    'reference_type' => SalesReturn::class,
                    'reference_id' => $salesReturn->id,
                    'notes' => $retItem->item_type === 'bonus'
                        ? "Pengembalian Bonus Promo {$salesReturn->return_number} (Disetujui Kepala Gudang)"
                        : "Retur Penjualan {$salesReturn->return_number} (Ref: {$sale->invoice_number})",
                ]);
            }

            $salesReturn->update([
                'status' => 'approved',
                'approved_by' => $approverId,
                'approved_at' => now(),
            ]);

            $sale->refresh();
            $allReturned = $sale->items->every(fn ($i) => $i->returned_qty >= $i->qty);
            $sale->update([
                'status' => $allReturned ? 'returned' : 'partial_return',
            ]);

            return $salesReturn->fresh(['items.product', 'sale', 'user', 'approver']);
        });
    }

    /**
     * Kepala Gudang menolak pengajuan retur.
     */
    public function rejectReturn(SalesReturn $salesReturn, int $approverId, ?string $reason = null): SalesReturn
    {
        return DB::transaction(function () use ($salesReturn, $approverId, $reason) {
            $salesReturn = SalesReturn::lockForUpdate()->findOrFail($salesReturn->id);

            if ($salesReturn->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan retur ini sudah diproses sebelumnya.',
                ]);
            }

            $salesReturn->update([
                'status' => 'rejected',
                'approved_by' => $approverId,
                'approved_at' => now(),
                'rejection_reason' => $reason ?: 'Ditolak oleh Kepala Gudang.',
            ]);

            return $salesReturn->fresh(['items.product', 'sale', 'user', 'approver']);
        });
    }

    protected function generateReturnNumber(): string
    {
        $prefix = 'RET-' . now()->format('Ymd') . '-';
        $last = SalesReturn::where('return_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $next = $last ? ((int) substr($last->return_number, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
