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

    public function test_zero_price_level_falls_back_to_retail_and_allows_quantity_pricing(): void
    {
        $gudang = User::where('username', 'kepalagudang')->firstOrFail();
        $goldLevel = \App\Models\CustomerLevel::where('code', 'gold')->firstOrFail();
        $grosirLevel = \App\Models\CustomerLevel::where('code', 'grosir')->firstOrFail();
        $goldCust = Customer::where('code', 'CUST-0004')->firstOrFail();
        $grosirCust = Customer::where('code', 'CUST-0005')->firstOrFail();

        // Tambah produk Pulpen: HPP 1000, Retail 2500, Gold = 0, Grosir = 0, Qty >= 20 => 2000
        $this->actingAs($gudang)->post(route('products.store'), [
            'sku' => 'PULPEN-001',
            'name' => 'Pulpen',
            'category' => 'ATK',
            'unit' => 'pcs',
            'cost_price' => 1000,
            'base_price' => 2500,
            'stock' => 100,
            'min_stock' => 5,
            'is_active' => 1,
            'level_prices' => [
                $goldLevel->id => 0,
                $grosirLevel->id => 0,
            ],
            'qty_min' => [20],
            'qty_price' => [2000],
            'qty_level' => [''],
        ])->assertRedirect(route('products.index'));

        $pulpen = Product::where('sku', 'PULPEN-001')->firstOrFail();
        $engine = app(PricingEngineService::class);

        // Beli 1 pcs untuk Gold & Grosir harus pakai harga retail (2500), bukan 0
        $calcGold1 = $engine->calculateCart([['product_id' => $pulpen->id, 'qty' => 1]], $goldCust->id);
        $this->assertEquals(2500, $calcGold1['items'][0]['unit_price']);

        $calcGrosir1 = $engine->calculateCart([['product_id' => $pulpen->id, 'qty' => 1]], $grosirCust->id);
        $this->assertEquals(2500, $calcGrosir1['items'][0]['unit_price']);

        // Beli 20 pcs untuk Gold & Grosir harus pakai Quantity Pricing (2000)
        $calcGold20 = $engine->calculateCart([['product_id' => $pulpen->id, 'qty' => 20]], $goldCust->id);
        $this->assertEquals(2000, $calcGold20['items'][0]['unit_price']);
        $this->assertEquals(40000, $calcGold20['summary']['total_amount']);

        $calcGrosir20 = $engine->calculateCart([['product_id' => $pulpen->id, 'qty' => 20]], $grosirCust->id);
        $this->assertEquals(2000, $calcGrosir20['items'][0]['unit_price']);
        $this->assertEquals(40000, $calcGrosir20['summary']['total_amount']);
    }

    public function test_edit_product_does_not_require_or_change_stock_while_adjust_stock_is_separate(): void
    {
        $gudang = User::where('username', 'kepalagudang')->firstOrFail();
        $product = Product::where('sku', 'IND-001')->firstOrFail();
        $initialStock = $product->stock;

        // Edit produk tanpa mengirim field stock
        $this->actingAs($gudang)->put(route('products.update', $product), [
            'sku' => $product->sku,
            'name' => $product->name . ' Updated',
            'category' => $product->category,
            'unit' => $product->unit,
            'cost_price' => $product->cost_price,
            'base_price' => $product->base_price,
            'min_stock' => $product->min_stock,
            'is_active' => 1,
        ])->assertRedirect(route('products.index'));

        $this->assertEquals($initialStock, $product->fresh()->stock);

        // Tambah stok lewat endpoint terpisah
        $this->actingAs($gudang)->post(route('products.adjust-stock', $product), [
            'type' => 'in',
            'qty' => 15,
            'notes' => 'Tambah stok terpisah',
        ])->assertRedirect();

        $this->assertEquals($initialStock + 15, $product->fresh()->stock);
    }

    public function test_sales_return_calculates_customer_due_amount_when_bonus_penalty_exceeds_gross_return(): void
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

        // Beli 5 Indomie @3000 -> dapat bonus 1 Teh Pucuk (base_price 4000)
        $sale = $saleService->processCheckout([
            'customer_id' => $silverCust->id,
            'payment_method' => 'cash',
            'paid_amount' => 15000,
            'items' => [['product_id' => $indomie->id, 'qty' => 5]],
        ], $kasir->id);

        $saleItem = $sale->items->first();

        // Preview endpoint saat retur 1 Indomie tanpa mengembalikan fisik bonus Teh Pucuk
        $this->actingAs($kasir)
            ->postJson(route('returns.preview', $sale), [
                'items' => [$saleItem->id => 1],
                'return_bonus_physically' => false,
            ])
            ->assertOk()
            ->assertJson([
                'gross_return_amount' => 3000,
                'bonus_penalty_amount' => 4000,
                'refund_amount' => 0,
                'customer_due_amount' => 1000,
            ]);

        // Submit retur lewat HTTP form dengan return_bonus_physically = '0' -> refund 0, pembeli bayar selisih 1000
        $this->actingAs($kasir)
            ->post(route('returns.store', $sale), [
                'items' => [$saleItem->id => 1],
                'reason' => 'Retur 1 pcs, bonus sudah diminum',
                'refund_method' => 'cash',
                'return_bonus_physically' => '0',
            ])
            ->assertRedirect(route('returns.index'));

        $salesReturn = \App\Models\SalesReturn::latest('id')->firstOrFail();

        $this->assertEquals(3000, (float) $salesReturn->gross_return_amount);
        $this->assertEquals(4000, (float) $salesReturn->bonus_penalty_amount);
        $this->assertEquals(0, (float) $salesReturn->refund_amount);
        $this->assertEquals(1000, (float) $salesReturn->customer_due_amount);

        // Kepala Gudang approve -> Indomie kembali 1, Teh Pucuk tidak kembali
        $this->actingAs($gudang)
            ->post(route('returns.approve', $salesReturn))
            ->assertRedirect();

        $this->assertEquals($indomieInitial - 4, $indomie->fresh()->stock);
        $this->assertEquals($tehInitial - 1, $tehPucuk->fresh()->stock);
    }
}
