<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleBonus;
use App\Models\SaleItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(
        protected PricingEngineService $pricingEngine
    ) {}

    public function processCheckout(array $payload, int $userId): Sale
    {
        // Jalankan seluruh proses checkout dalam database transaction agar atomik (semua berhasil atau semua batal)
        return DB::transaction(function () use ($payload, $userId) {
            // Hitung ulang keranjang di server agar harga tidak bisa dimanipulasi dari frontend
            $calculation = $this->pricingEngine->calculateCart(
                $payload['items'],
                (int) $payload['customer_id']
            );

            // Tolak jika keranjang kosong
            if (empty($calculation['items'])) {
                throw ValidationException::withMessages([
                    'items' => 'Keranjang transaksi tidak boleh kosong.',
                ]);
            }

            // Lock baris produk terkait (SELECT ... FOR UPDATE) untuk mencegah race condition stok
            $productIds = array_keys($calculation['stock_needs']);
            $lockedProducts = Product::whereIn('id', $productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Validasi stok akhir (gabungan item dibeli + barang bonus)
            foreach ($calculation['stock_needs'] as $pid => $neededQty) {
                $product = $lockedProducts->get($pid);
                if (!$product || $product->stock < $neededQty) {
                    $avail = $product ? $product->stock : 0;
                    $name = $product ? $product->name : "ID #{$pid}";
                    throw ValidationException::withMessages([
                        'stock' => "Transaksi ditolak! Stok {$name} tidak mencukupi (dibutuhkan {$neededQty}, tersedia {$avail}).",
                    ]);
                }
            }

            // Hitung pembayaran: Tunai wajib >= total bayar, Transfer otomatis lunas sesuai total
            $totalAmount = (float) $calculation['summary']['total_amount'];
            $paymentMethod = $payload['payment_method'];
            $paidAmount = $paymentMethod === 'cash'
                ? (float) ($payload['paid_amount'] ?? 0)
                : $totalAmount;

            if ($paymentMethod === 'cash' && $paidAmount < $totalAmount) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Jumlah uang tunai kurang dari total pembayaran.',
                ]);
            }

            $changeAmount = $paymentMethod === 'cash' ? max(0, $paidAmount - $totalAmount) : 0;

            // Simpan header transaksi penjualan (sales) beserta snapshot level customer
            $sale = Sale::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'user_id' => $userId,
                'customer_id' => $calculation['customer']['id'],
                'customer_level_id' => $calculation['customer']['level_id'],
                'customer_level_name' => $calculation['customer']['level_name'],
                'subtotal' => $calculation['summary']['subtotal_retail'],
                'discount_amount' => $calculation['summary']['discount_amount'],
                'promo_discount_amount' => $calculation['summary']['promo_discount_amount'],
                'cashback_amount' => $calculation['summary']['cashback_amount'],
                'applied_promos' => $calculation['applied_promos'],
                'total_amount' => $totalAmount,
                'total_cost' => $calculation['summary']['total_cost'],
                'payment_method' => $paymentMethod,
                'paid_amount' => $paidAmount,
                'change_amount' => $changeAmount,
                'payment_reference' => $paymentMethod === 'transfer' ? ($payload['payment_reference'] ?? 'Transfer Bank') : null,
                'status' => 'completed',
                'notes' => $payload['notes'] ?? null,
                'sold_at' => now(),
            ]);

            // Simpan setiap item berbayar (snapshot harga) dan kurangi stok gudang
            foreach ($calculation['items'] as $item) {
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'product_sku' => $item['sku'],
                    'product_name' => $item['name'],
                    'unit' => $item['unit'],
                    'qty' => $item['qty'],
                    'returned_qty' => 0,
                    'base_price' => $item['base_price'],
                    'unit_price' => $item['unit_price'],
                    'cost_price' => $item['cost_price'],
                    'price_source' => $item['price_source'],
                    'price_note' => $item['price_note'],
                    'subtotal' => $item['subtotal'],
                    'total_cost' => $item['total_cost'],
                ]);

                $product = $lockedProducts->get($item['product_id']);
                $before = $product->stock;
                $product->decrement('stock', $item['qty']);
                $after = $before - $item['qty'];

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $userId,
                    'type' => 'sale',
                    'qty' => -$item['qty'],
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                    'notes' => "Penjualan {$sale->invoice_number}",
                ]);
            }

            // Simpan setiap barang bonus promo dan tetap kurangi stok gudang
            foreach ($calculation['bonuses'] as $bonus) {
                SaleBonus::create([
                    'sale_id' => $sale->id,
                    'promotion_id' => $bonus['promotion_id'],
                    'promotion_name' => $bonus['promotion_name'],
                    'trigger_product_id' => $bonus['trigger_product_id'],
                    'trigger_buy_qty' => $bonus['trigger_buy_qty'],
                    'trigger_get_qty' => $bonus['trigger_get_qty'],
                    'is_multiple' => $bonus['is_multiple'],
                    'bonus_product_id' => $bonus['bonus_product_id'],
                    'bonus_product_sku' => $bonus['bonus_product_sku'],
                    'bonus_product_name' => $bonus['bonus_product_name'],
                    'bonus_unit' => $bonus['bonus_unit'],
                    'bonus_qty' => $bonus['bonus_qty'],
                    'returned_bonus_qty' => 0,
                    'cost_price' => $bonus['cost_price'],
                    'total_cost' => $bonus['total_cost'],
                ]);

                $bonusProduct = $lockedProducts->get($bonus['bonus_product_id']);
                $before = $bonusProduct->stock;
                $bonusProduct->decrement('stock', $bonus['bonus_qty']);
                $after = $before - $bonus['bonus_qty'];

                StockMovement::create([
                    'product_id' => $bonusProduct->id,
                    'user_id' => $userId,
                    'type' => 'bonus_out',
                    'qty' => -$bonus['bonus_qty'],
                    'stock_before' => $before,
                    'stock_after' => $after,
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                    'notes' => "Bonus Promo ({$bonus['promotion_name']}) - {$sale->invoice_number}",
                ]);
            }

            return $sale->load(['items', 'bonuses', 'customer', 'user']);
        });
    }

    protected function generateInvoiceNumber(): string
    {
        $prefix = 'INV-' . now()->format('Ymd') . '-';
        $last = Sale::where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $next = $last ? ((int) substr($last->invoice_number, -4)) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
