<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MultiTypePromotionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_kepala_gudang_can_create_and_update_discount_and_cashback_promos(): void
    {
        $gudang = User::where('username', 'kepalagudang')->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        // Create Discount Promo (Percentage with max_discount, cart-wide)
        $resDiscount = $this->actingAs($gudang)->post(route('promotions.store'), [
            'promo_type' => Promotion::TYPE_DISCOUNT,
            'name' => 'Diskon Akhir Pekan 10%',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'max_discount' => 25000,
            'min_purchase' => 50000,
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addDays(7)->format('Y-m-d'),
            'priority' => 20,
            'is_active' => 1,
            'stackable_with_qty_pricing' => 1,
        ]);

        $resDiscount->assertRedirect();
        $resDiscount->assertSessionHas('success');

        $discountPromo = Promotion::where('name', 'Diskon Akhir Pekan 10%')->firstOrFail();
        $this->assertEquals(Promotion::TYPE_DISCOUNT, $discountPromo->promo_type);
        $this->assertEquals('percentage', $discountPromo->discount_type);
        $this->assertNull($discountPromo->buy_product_id);
        $this->assertNull($discountPromo->get_product_id);

        // Create Cashback Promo (Fixed, product-specific)
        $resCashback = $this->actingAs($gudang)->post(route('promotions.store'), [
            'promo_type' => Promotion::TYPE_CASHBACK,
            'name' => 'Cashback Produk Spesial',
            'discount_type' => 'fixed',
            'discount_value' => 5000,
            'buy_product_id' => $product->id,
            'buy_qty' => 2,
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addDays(7)->format('Y-m-d'),
            'priority' => 15,
            'is_active' => 1,
            'stackable_with_qty_pricing' => 1,
        ]);

        $resCashback->assertRedirect();
        $resCashback->assertSessionHas('success');

        $cashbackPromo = Promotion::where('name', 'Cashback Produk Spesial')->firstOrFail();
        $this->assertEquals(Promotion::TYPE_CASHBACK, $cashbackPromo->promo_type);
        $this->assertEquals('fixed', $cashbackPromo->discount_type);
        $this->assertEquals($product->id, $cashbackPromo->buy_product_id);
        $this->assertEquals(2, $cashbackPromo->buy_qty);

        // Update Cashback Promo to Inactive
        $resUpdate = $this->actingAs($gudang)->put(route('promotions.update', $cashbackPromo), [
            'promo_type' => Promotion::TYPE_CASHBACK,
            'name' => 'Cashback Produk Updated',
            'discount_type' => 'percentage',
            'discount_value' => 5,
            'max_discount' => 10000,
            'buy_product_id' => $product->id,
            'buy_qty' => 3,
            'start_date' => now()->format('Y-m-d'),
            'end_date' => now()->addDays(10)->format('Y-m-d'),
            'priority' => 25,
            'stackable_with_qty_pricing' => 1,
        ]);

        $resUpdate->assertRedirect();
        $cashbackPromo->refresh();
        $this->assertEquals('Cashback Produk Updated', $cashbackPromo->name);
        $this->assertFalse($cashbackPromo->is_active);
        $this->assertEquals(3, $cashbackPromo->buy_qty);

        // Index page renders all promo types
        $this->actingAs($gudang)->get(route('promotions.index'))->assertStatus(200);
    }

    public function test_pos_calculate_and_checkout_apply_discount_and_cashback_promos(): void
    {
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $customer = Customer::whereHas('level', fn ($q) => $q->where('code', 'retail'))->firstOrFail();
        $product = Product::where('is_active', true)->where('stock', '>=', 10)->firstOrFail();

        // Deactivate existing promos to isolate test assertions
        Promotion::query()->update(['is_active' => false]);

        $qty = 2;
        $baseTotal = (float) $product->base_price * $qty;

        Promotion::create([
            'name' => 'Diskon 10% Belanja',
            'promo_type' => Promotion::TYPE_DISCOUNT,
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'max_discount' => 50000,
            'min_purchase' => 1000,
            'start_date' => now()->subDay()->format('Y-m-d'),
            'end_date' => now()->addDay()->format('Y-m-d'),
            'stackable_with_qty_pricing' => true,
            'priority' => 100,
            'is_active' => true,
        ]);

        Promotion::create([
            'name' => 'Cashback Tetap 3000',
            'promo_type' => Promotion::TYPE_CASHBACK,
            'discount_type' => 'fixed',
            'discount_value' => 3000,
            'min_purchase' => 1000,
            'start_date' => now()->subDay()->format('Y-m-d'),
            'end_date' => now()->addDay()->format('Y-m-d'),
            'stackable_with_qty_pricing' => true,
            'priority' => 90,
            'is_active' => true,
        ]);

        $expectedDiscount = round($baseTotal * 0.10, 2);
        $expectedTotal = $baseTotal - $expectedDiscount;

        $calcResponse = $this->actingAs($kasir)->postJson(route('pos.calculate'), [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'qty' => $qty],
            ],
        ]);

        $calcResponse->assertOk();
        $this->assertEquals($expectedDiscount, (float) $calcResponse->json('summary.promo_discount_amount'));
        $this->assertEquals(3000.0, (float) $calcResponse->json('summary.cashback_amount'));
        $this->assertEquals($expectedTotal, (float) $calcResponse->json('summary.total_amount'));

        $checkoutResponse = $this->actingAs($kasir)->postJson(route('pos.checkout'), [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'qty' => $qty],
            ],
            'payment_method' => 'cash',
            'paid_amount' => $expectedTotal,
        ]);

        $checkoutResponse->assertOk();
        $saleId = $checkoutResponse->json('sale_id');
        $sale = Sale::findOrFail($saleId);

        $this->assertEquals($expectedDiscount, (float) $sale->promo_discount_amount);
        $this->assertEquals(3000.0, (float) $sale->cashback_amount);
        $this->assertEquals($expectedTotal, (float) $sale->total_amount);
        $this->assertCount(2, $sale->applied_promos);

        $receiptRes = $this->actingAs($kasir)->get(route('pos.receipt', $sale));
        $receiptRes->assertOk();
        $receiptRes->assertSee('Diskon 10% Belanja');
        $receiptRes->assertSee('Cashback Tetap 3000');
        $receiptRes->assertSee('Diskon Promo');
        $receiptRes->assertSee('Cashback Didapat');
    }
}
