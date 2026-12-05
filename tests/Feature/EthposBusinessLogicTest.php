<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Services\PricingEngineService;
use App\Services\SaleService;
use App\Services\SalesReturnService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EthposBusinessLogicTest extends TestCase
{
    use DatabaseTransactions;

    public function test_role_login_and_access_control(): void
    {
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $gudang = User::where('username', 'kepalagudang')->firstOrFail();

        $this->actingAs($kasir)->get('/pos')->assertStatus(200);
        $this->actingAs($kasir)->get('/products/create')->assertStatus(403);

        $this->actingAs($gudang)->get('/products/create')->assertStatus(200);
        $this->actingAs($gudang)->get('/promotions')->assertStatus(200);
    }

    public function test_member_price_levels_for_indomie(): void
    {
        $engine = app(PricingEngineService::class);
        $indomie = Product::where('sku', 'IND-001')->firstOrFail();

        $expected = [
            'CUST-0001' => 3500.0, // Retail
            'CUST-0002' => 3500.0, // Warrior
            'CUST-0003' => 3000.0, // Silver
            'CUST-0004' => 2800.0, // Gold
        ];

        foreach ($expected as $custCode => $expectedPrice) {
            $customer = Customer::where('code', $custCode)->firstOrFail();
            $calc = $engine->calculateCart([['product_id' => $indomie->id, 'qty' => 1]], $customer->id);
            $this->assertEquals($expectedPrice, $calc['items'][0]['unit_price'], "Harga Indomie untuk {$custCode} harus {$expectedPrice}");
        }
    }

    public function test_cross_product_buy_x_get_y_and_stock_deduction(): void
    {
        $saleService = app(SaleService::class);
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $silverCust = Customer::where('code', 'CUST-0003')->firstOrFail();
        $indomie = Product::where('sku', 'IND-001')->firstOrFail();
        $tehPucuk = Product::where('sku', 'TEH-001')->firstOrFail();

        $indomieBefore = $indomie->stock;
        $tehBefore = $tehPucuk->stock;

        // Beli 5 Indomie (Silver @3000 = 15000) -> Gratis 1 Teh Pucuk
        $sale = $saleService->processCheckout([
            'customer_id' => $silverCust->id,
            'payment_method' => 'cash',
            'paid_amount' => 20000,
            'items' => [
                ['product_id' => $indomie->id, 'qty' => 5],
            ],
        ], $kasir->id);

        $this->assertEquals(15000, (float) $sale->total_amount);
        $this->assertEquals(5000, (float) $sale->change_amount);
        $this->assertCount(1, $sale->bonuses);
        $this->assertEquals($tehPucuk->id, $sale->bonuses->first()->bonus_product_id);
        $this->assertEquals(1, $sale->bonuses->first()->bonus_qty);

        $this->assertEquals($indomieBefore - 5, $indomie->fresh()->stock);
        $this->assertEquals($tehBefore - 1, $tehPucuk->fresh()->stock);
    }

    public function test_checkout_rejected_when_bonus_stock_insufficient(): void
    {
        $saleService = app(SaleService::class);
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $retailCust = Customer::where('code', 'CUST-0001')->firstOrFail();
        $indomie = Product::where('sku', 'IND-001')->firstOrFail();
        $tehPucuk = Product::where('sku', 'TEH-001')->firstOrFail();

        $tehPucuk->update(['stock' => 0]);

        $this->expectException(ValidationException::class);

        $saleService->processCheckout([
            'customer_id' => $retailCust->id,
            'payment_method' => 'transfer',
            'payment_reference' => 'BCA-999',
            'items' => [
                ['product_id' => $indomie->id, 'qty' => 5],
            ],
        ], $kasir->id);
    }

    public function test_warrior_price_always_equals_retail_across_products(): void
    {
        $engine = app(PricingEngineService::class);
        $retailCust = Customer::where('code', 'CUST-0001')->firstOrFail();
        $warriorCust = Customer::where('code', 'CUST-0002')->firstOrFail();

        foreach (Product::all() as $product) {
            $retailCalc = $engine->calculateCart([['product_id' => $product->id, 'qty' => 1]], $retailCust->id);
            $warriorCalc = $engine->calculateCart([['product_id' => $product->id, 'qty' => 1]], $warriorCust->id);

            $this->assertEquals(
                $retailCalc['items'][0]['unit_price'],
                $warriorCalc['items'][0]['unit_price'],
                "Harga Warrior untuk {$product->name} harus sama dengan Retail"
            );
        }
    }

    public function test_sales_return_requires_kepala_gudang_approval_and_adjusts_bonus(): void
    {
        $saleService = app(SaleService::class);
        $returnService = app(SalesReturnService::class);
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $gudang = User::where('username', 'kepalagudang')->firstOrFail();
        $silverCust = Customer::where('code', 'CUST-0003')->firstOrFail();
        $indomie = Product::where('sku', 'IND-001')->firstOrFail();
        $tehPucuk = Product::where('sku', 'TEH-001')->firstOrFail();

        $indomieInitial = $indomie->stock;
        $tehInitial = $tehPucuk->stock;

        // Beli 5 Indomie @3000 -> dapat bonus 1 Teh Pucuk
        $sale = $saleService->processCheckout([
            'customer_id' => $silverCust->id,
            'payment_method' => 'cash',
            'paid_amount' => 15000,
            'items' => [['product_id' => $indomie->id, 'qty' => 5]],
        ], $kasir->id);

        $saleItem = $sale->items->first();

        // 1. Kasir mengajukan retur 2 Indomie -> status harus pending, stok BELUM berubah
        $salesReturn = $returnService->submitReturnRequest($sale, [
            'items' => [$saleItem->id => 2],
            'reason' => 'Salah beli jumlah',
            'refund_method' => 'cash',
            'return_bonus_physically' => true,
        ], $kasir->id);

        $this->assertEquals('pending', $salesReturn->status);
        $this->assertEquals(6000, (float) $salesReturn->refund_amount);
        $this->assertEquals($indomieInitial - 5, $indomie->fresh()->stock);
        $this->assertEquals($tehInitial - 1, $tehPucuk->fresh()->stock);
        $this->assertEquals('completed', $sale->fresh()->status);

        // 2. Kasir tidak boleh menyetujui retur secara mandiri (403 Forbidden)
        $this->actingAs($kasir)
            ->post(route('returns.approve', $salesReturn))
            ->assertStatus(403);

        // 3. Kepala Gudang menyetujui retur -> stok Indomie & bonus Teh Pucuk kembali
        $this->actingAs($gudang)
            ->post(route('returns.approve', $salesReturn))
            ->assertRedirect();

        $this->assertEquals('approved', $salesReturn->fresh()->status);
        $this->assertEquals($indomieInitial - 3, $indomie->fresh()->stock);
        $this->assertEquals($tehInitial, $tehPucuk->fresh()->stock);
        $this->assertEquals('partial_return', $sale->fresh()->status);
    }

    public function test_master_price_update_does_not_alter_past_sale_history(): void
    {
        $saleService = app(SaleService::class);
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $goldCust = Customer::where('code', 'CUST-0004')->firstOrFail();
        $indomie = Product::where('sku', 'IND-001')->firstOrFail();

        $sale = $saleService->processCheckout([
            'customer_id' => $goldCust->id,
            'payment_method' => 'cash',
            'paid_amount' => 10000,
            'items' => [['product_id' => $indomie->id, 'qty' => 1]],
        ], $kasir->id);

        $this->assertEquals(2800, (float) $sale->items->first()->unit_price);

        // Ubah harga master
        $indomie->update(['base_price' => 5000]);
        $indomie->priceLevels()->update(['price' => 4500]);

        $this->assertEquals(2800, (float) $sale->fresh()->items->first()->unit_price);
    }

    public function test_grosir_quantity_tiering_and_dus_pack_calculation(): void
    {
        $engine = app(PricingEngineService::class);
        $grosirCust = Customer::where('code', 'CUST-0005')->firstOrFail();
        $tehPucuk = Product::where('sku', 'TEH-001')->firstOrFail();

        $cases = [
            ['qty' => 2, 'unit_price' => 4000, 'subtotal' => 8000, 'savings' => 0],
            ['qty' => 8, 'unit_price' => 3700, 'subtotal' => 29600, 'savings' => 2400],
            ['qty' => 15, 'unit_price' => 3400, 'subtotal' => 51000, 'savings' => 9000],
            ['qty' => 24, 'unit_price' => 3000, 'subtotal' => 72000, 'savings' => 24000],
        ];

        foreach ($cases as $c) {
            $calc = $engine->calculateCart([['product_id' => $tehPucuk->id, 'qty' => $c['qty']]], $grosirCust->id);
            $item = $calc['items'][0];
            $this->assertEquals($c['unit_price'], $item['unit_price']);
            $this->assertEquals($c['subtotal'], $item['subtotal']);
            $this->assertEquals($c['savings'], $item['savings']);
        }
    }
}
