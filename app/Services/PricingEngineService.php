<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerLevel;
use App\Models\Product;
use App\Models\Promotion;

class PricingEngineService
{
    public function calculateCart(array $cartItems, int $customerId, ?string $date = null): array
    {
        // Tentukan tanggal transaksi untuk pengecekan masa berlaku promo
        $date = $date ?? now()->format('Y-m-d');
        // Ambil data customer beserta levelnya; jika tidak ada, gunakan level default (Retail)
        $customer = Customer::with('level')->findOrFail($customerId);
        $customerLevel = $customer->level ?? CustomerLevel::where('is_default', true)->firstOrFail();

        // Gabungkan item keranjang yang memiliki product_id sama agar qty dijumlahkan
        $normalizedItems = [];
        foreach ($cartItems as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            if (isset($normalizedItems[$productId])) {
                $normalizedItems[$productId]['qty'] += $qty;
            } else {
                $normalizedItems[$productId] = ['product_id' => $productId, 'qty' => $qty];
            }
        }

        // Ambil seluruh produk beserta aturan harga level & quantity pricing-nya dalam 1 query
        $productIds = array_keys($normalizedItems);
        $products = Product::with([
            'priceLevels',
            'quantityPricings' => fn ($q) => $q->where('is_active', true)->orderByDesc('min_qty'),
        ])->whereIn('id', $productIds)->get()->keyBy('id');

        $calculatedItems = [];
        $subtotalRetail = 0; // Total harga jika dihitung pakai harga retail normal
        $totalAmount = 0;    // Total harga final setelah diskon level / qty pricing
        $totalPaidCost = 0;  // Total HPP (harga modal) untuk barang berbayar
        $stockNeeds = [];    // Akumulasi kebutuhan stok per product_id (dibeli + bonus)

        foreach ($normalizedItems as $productId => $entry) {
            $product = $products->get($productId);
            // Lewati produk jika tidak ditemukan atau sedang nonaktif
            if (!$product || !$product->is_active) {
                continue;
            }

            $qty = $entry['qty'];
            $basePrice = (float) $product->base_price;

            // 1. Harga berdasarkan Customer Level (Warrior selalu sama dengan harga Retail)
            if ($customerLevel->code === 'warrior') {
                $retailLevel = CustomerLevel::where('code', 'retail')->first();
                $levelPriceRow = $retailLevel
                    ? $product->priceLevels->firstWhere('customer_level_id', $retailLevel->id)
                    : null;
            } else {
                $levelPriceRow = $product->priceLevels
                    ->firstWhere('customer_level_id', $customerLevel->id);
            }
            $levelPrice = ($levelPriceRow && (float) $levelPriceRow->price > 0)
                ? (float) $levelPriceRow->price
                : $basePrice;

            // 2. Harga berdasarkan Quantity Pricing (prioritas: spesifik level, lalu umum null)
            $qtyPricingRow = $product->quantityPricings
                ->filter(function ($qp) use ($qty, $customerLevel) {
                    $matchesLevel = is_null($qp->customer_level_id) || (int) $qp->customer_level_id === (int) $customerLevel->id;
                    return $matchesLevel && $qty >= $qp->min_qty;
                })
                ->sortBy([
                    ['price', 'asc'],
                    ['min_qty', 'desc'],
                ])
                ->first();

            // 3. Tentukan prioritas harga (ambil harga terbaik/terendah)
            $unitPrice = $levelPrice;
            $priceSource = $customerLevel->code === 'retail' ? 'retail' : 'level';
            $priceNote = $customerLevel->code === 'retail'
                ? 'Harga Retail'
                : 'Harga Level ' . $customerLevel->name;

            if ($qtyPricingRow && (float) $qtyPricingRow->price > 0 && (float) $qtyPricingRow->price < $levelPrice) {
                $unitPrice = (float) $qtyPricingRow->price;
                $priceSource = 'qty_pricing';
                $priceNote = 'Harga Qty (Min ' . $qtyPricingRow->min_qty . ' ' . $product->unit . ')';
            } elseif ($levelPrice < $basePrice) {
                $priceSource = 'level';
                $priceNote = 'Harga Level ' . $customerLevel->name;
            }

            $lineSubtotal = $qty * $unitPrice;
            $lineRetail = $qty * $basePrice;
            $lineCost = $qty * (float) $product->cost_price;

            $subtotalRetail += $lineRetail;
            $totalAmount += $lineSubtotal;
            $totalPaidCost += $lineCost;

            $stockNeeds[$product->id] = ($stockNeeds[$product->id] ?? 0) + $qty;

            $calculatedItems[] = [
                'product_id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'unit' => $product->unit,
                'pack_qty' => (int) ($product->pack_qty ?? 1),
                'pack_unit' => $product->pack_unit ?? 'dus',
                'qty' => $qty,
                'stock_available' => $product->stock,
                'base_price' => $basePrice,
                'level_price' => $levelPrice,
                'unit_price' => $unitPrice,
                'cost_price' => (float) $product->cost_price,
                'price_source' => $priceSource,
                'price_note' => $priceNote,
                'line_retail' => $lineRetail,
                'subtotal' => $lineSubtotal,
                'total_cost' => $lineCost,
                'savings' => max(0, $lineRetail - $lineSubtotal),
            ];
        }

        // 4. Hitung seluruh Promo aktif (Buy X Get Y, Diskon, dan Cashback)
        $bonuses = [];
        $appliedPromos = [];
        $totalBonusCost = 0;
        $promoDiscountAmount = 0;
        $cashbackAmount = 0;
        $subtotalAfterLevelQty = $totalAmount;

        if (!empty($productIds)) {
            // Ambil promo aktif yang berlaku pada tanggal transaksi & cocok dengan produk/keranjang & level customer
            $activePromos = Promotion::with(['buyProduct', 'getProduct'])
                ->where('is_active', true)
                ->whereDate('start_date', '<=', $date)
                ->whereDate('end_date', '>=', $date)
                ->where(function ($q) use ($productIds) {
                    $q->whereNull('buy_product_id')
                        ->orWhereIn('buy_product_id', $productIds);
                })
                ->where(function ($q) use ($customerLevel) {
                    $q->whereNull('customer_level_id')
                        ->orWhere('customer_level_id', $customerLevel->id);
                })
                ->orderByDesc('priority')          // Prioritas tertinggi dievaluasi lebih dulu
                ->orderByDesc('customer_level_id') // Promo khusus level didahulukan dari promo umum
                ->get();

            // 4a. Evaluasi Promo Buy X Get Y
            $appliedTriggerProducts = [];
            $buyXGetYPromos = $activePromos->where('promo_type', Promotion::TYPE_BUY_X_GET_Y);

            foreach ($calculatedItems as $calcItem) {
                $buyProductId = $calcItem['product_id'];
                // Satu produk pemicu hanya mendapatkan 1 promo Buy X Get Y prioritas tertinggi
                if (isset($appliedTriggerProducts[$buyProductId])) {
                    continue;
                }

                $matchingPromo = $buyXGetYPromos->first(function ($promo) use ($buyProductId, $calcItem) {
                    if ((int) $promo->buy_product_id !== (int) $buyProductId) {
                        return false;
                    }
                    if ($calcItem['qty'] < (int) $promo->buy_qty) {
                        return false;
                    }
                    if ($calcItem['price_source'] === 'qty_pricing' && !$promo->stackable_with_qty_pricing) {
                        return false;
                    }
                    return $promo->getProduct && $promo->getProduct->is_active;
                });

                if (!$matchingPromo) {
                    continue;
                }

                $appliedTriggerProducts[$buyProductId] = true;

                $multiplier = $matchingPromo->is_multiple
                    ? (int) floor($calcItem['qty'] / $matchingPromo->buy_qty)
                    : 1;
                $bonusQty = $multiplier * $matchingPromo->get_qty;

                if ($bonusQty <= 0) {
                    continue;
                }

                $bonusProduct = $matchingPromo->getProduct;
                $bonusCost = $bonusQty * (float) $bonusProduct->cost_price;
                $totalBonusCost += $bonusCost;

                $stockNeeds[$bonusProduct->id] = ($stockNeeds[$bonusProduct->id] ?? 0) + $bonusQty;

                $bonuses[] = [
                    'promotion_id' => $matchingPromo->id,
                    'promotion_name' => $matchingPromo->name,
                    'trigger_product_id' => $buyProductId,
                    'trigger_product_name' => $calcItem['name'],
                    'trigger_buy_qty' => $matchingPromo->buy_qty,
                    'trigger_get_qty' => $matchingPromo->get_qty,
                    'is_multiple' => (bool) $matchingPromo->is_multiple,
                    'bonus_product_id' => $bonusProduct->id,
                    'bonus_product_sku' => $bonusProduct->sku,
                    'bonus_product_name' => $bonusProduct->name,
                    'bonus_unit' => $bonusProduct->unit,
                    'bonus_qty' => $bonusQty,
                    'cost_price' => (float) $bonusProduct->cost_price,
                    'total_cost' => $bonusCost,
                ];
            }

            // 4b. Evaluasi Promo Diskon (per produk atau total belanja)
            $discountResult = $this->evaluateValuePromos(
                $activePromos->where('promo_type', Promotion::TYPE_DISCOUNT),
                $calculatedItems,
                $subtotalAfterLevelQty
            );
            $promoDiscountAmount = min($subtotalAfterLevelQty, $discountResult['total']);
            $totalAmount = max(0, $subtotalAfterLevelQty - $promoDiscountAmount);
            $appliedPromos = array_merge($appliedPromos, $discountResult['applied']);

            // 4c. Evaluasi Promo Cashback (per produk atau total belanja setelah diskon)
            $cashbackResult = $this->evaluateValuePromos(
                $activePromos->where('promo_type', Promotion::TYPE_CASHBACK),
                $calculatedItems,
                $totalAmount
            );
            $cashbackAmount = $cashbackResult['total'];
            $appliedPromos = array_merge($appliedPromos, $cashbackResult['applied']);
        }

        // 5. Validasi Stok Gabungan (Item Dibeli + Barang Bonus)
        $stockErrors = [];
        $allNeededProductIds = array_keys($stockNeeds);
        if (!empty($allNeededProductIds)) {
            $allProducts = Product::whereIn('id', $allNeededProductIds)->get()->keyBy('id');
            foreach ($stockNeeds as $pid => $neededQty) {
                $p = $allProducts->get($pid);
                if (!$p) {
                    continue;
                }
                if ($neededQty > $p->stock) {
                    $stockErrors[] = [
                        'product_id' => $p->id,
                        'product_name' => $p->name,
                        'needed' => $neededQty,
                        'available' => $p->stock,
                        'message' => "Stok {$p->name} tidak mencukupi (butuh {$neededQty} {$p->unit} termasuk bonus, tersedia {$p->stock} {$p->unit}).",
                    ];
                }
            }
        }

        $discountAmount = max(0, $subtotalRetail - $totalAmount);

        return [
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'level_id' => $customerLevel->id,
                'level_code' => $customerLevel->code,
                'level_name' => $customerLevel->name,
                'badge_color' => $customerLevel->badge_color,
            ],
            'items' => $calculatedItems,
            'bonuses' => $bonuses,
            'applied_promos' => $appliedPromos,
            'summary' => [
                'subtotal_retail' => $subtotalRetail,
                'level_qty_discount' => max(0, $subtotalRetail - $subtotalAfterLevelQty),
                'promo_discount_amount' => $promoDiscountAmount,
                'discount_amount' => $discountAmount,
                'cashback_amount' => $cashbackAmount,
                'total_amount' => $totalAmount,
                'total_paid_cost' => $totalPaidCost,
                'total_bonus_cost' => $totalBonusCost,
                'total_cost' => $totalPaidCost + $totalBonusCost,
                'total_paid_qty' => collect($calculatedItems)->sum('qty'),
                'total_bonus_qty' => collect($bonuses)->sum('bonus_qty'),
            ],
            'stock_needs' => $stockNeeds,
            'stock_valid' => empty($stockErrors),
            'stock_errors' => $stockErrors,
        ];
    }

    /**
     * Mengevaluasi promo bernilai uang (Diskon atau Cashback), baik per produk maupun total belanja.
     */
    protected function evaluateValuePromos($promos, array $calculatedItems, float $cartTotalBase): array
    {
        $total = 0;
        $applied = [];
        $appliedProductIds = [];
        $appliedCartWide = false;
        $hasQtyPricingItem = collect($calculatedItems)->contains('price_source', 'qty_pricing');
        $itemsByProduct = collect($calculatedItems)->keyBy('product_id');

        foreach ($promos as $promo) {
            if ($promo->buy_product_id) {
                $pid = (int) $promo->buy_product_id;
                if (isset($appliedProductIds[$pid])) {
                    continue;
                }
                $item = $itemsByProduct->get($pid);
                if (!$item) {
                    continue;
                }
                if ($item['qty'] < (int) ($promo->buy_qty ?? 1)) {
                    continue;
                }
                if ($item['price_source'] === 'qty_pricing' && !$promo->stackable_with_qty_pricing) {
                    continue;
                }
                $baseAmount = (float) $item['subtotal'];
                if ($promo->min_purchase && $baseAmount < (float) $promo->min_purchase) {
                    continue;
                }

                $amount = $this->calculatePromoValue($promo, $baseAmount);
                if ($amount <= 0) {
                    continue;
                }

                $appliedProductIds[$pid] = true;
                $total += $amount;
                $applied[] = [
                    'promotion_id' => $promo->id,
                    'promotion_name' => $promo->name,
                    'promo_type' => $promo->promo_type,
                    'discount_type' => $promo->discount_type,
                    'discount_value' => (float) $promo->discount_value,
                    'target_product_id' => $pid,
                    'target_product_name' => $item['name'],
                    'amount' => $amount,
                ];
            } else {
                if ($appliedCartWide) {
                    continue;
                }
                if ($hasQtyPricingItem && !$promo->stackable_with_qty_pricing) {
                    continue;
                }
                if ($promo->min_purchase && $cartTotalBase < (float) $promo->min_purchase) {
                    continue;
                }

                $amount = $this->calculatePromoValue($promo, $cartTotalBase);
                if ($amount <= 0) {
                    continue;
                }

                $appliedCartWide = true;
                $total += $amount;
                $applied[] = [
                    'promotion_id' => $promo->id,
                    'promotion_name' => $promo->name,
                    'promo_type' => $promo->promo_type,
                    'discount_type' => $promo->discount_type,
                    'discount_value' => (float) $promo->discount_value,
                    'target_product_id' => null,
                    'target_product_name' => null,
                    'amount' => $amount,
                ];
            }
        }

        return [
            'total' => round($total, 2),
            'applied' => $applied,
        ];
    }

    /**
     * Menghitung nominal potongan/cashback berdasarkan tipe (persentase atau nominal tetap) dan batas maksimal.
     */
    protected function calculatePromoValue(Promotion $promo, float $baseAmount): float
    {
        if ($baseAmount <= 0) {
            return 0;
        }

        if ($promo->discount_type === 'percentage') {
            $amount = $baseAmount * ((float) $promo->discount_value / 100);
            if ($promo->max_discount && (float) $promo->max_discount > 0) {
                $amount = min($amount, (float) $promo->max_discount);
            }
        } else {
            $amount = (float) $promo->discount_value;
        }

        return round(min($amount, $baseAmount), 2);
    }
}
