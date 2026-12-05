<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\CustomerLevel;
use App\Models\Product;
use App\Models\ProductPriceLevel;
use App\Models\ProductQuantityPricing;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users (Kepala Gudang & Kasir)
        User::updateOrCreate(
            ['username' => 'kepalagudang'],
            [
                'name' => 'Ahmad Fauzi (Kepala Gudang)',
                'email' => 'kepalagudang@ethpos.test',
                'role' => 'kepala_gudang',
                'password' => Hash::make('password123'),
            ]
        );

        User::updateOrCreate(
            ['username' => 'kasir'],
            [
                'name' => 'Rina Kartika (Kasir)',
                'email' => 'kasir@ethpos.test',
                'role' => 'kasir',
                'password' => Hash::make('password123'),
            ]
        );

        // 2. Customer Levels (Retail, Warrior, Silver, Gold, Grosir)
        $levels = [
            [
                'code' => 'retail',
                'name' => 'Retail',
                'badge_color' => '#64748b',
                'description' => 'Pelanggan umum / non-member dengan harga retail standar.',
                'priority_order' => 1,
                'is_default' => true,
            ],
            [
                'code' => 'warrior',
                'name' => 'Warrior',
                'badge_color' => '#d97706',
                'description' => 'Member level Warrior (tier dasar).',
                'priority_order' => 2,
                'is_default' => false,
            ],
            [
                'code' => 'silver',
                'name' => 'Silver',
                'badge_color' => '#475569',
                'description' => 'Member level Silver dengan harga khusus lebih hemat.',
                'priority_order' => 3,
                'is_default' => false,
            ],
            [
                'code' => 'gold',
                'name' => 'Gold',
                'badge_color' => '#eab308',
                'description' => 'Member level Gold dengan harga spesial & promo eksklusif.',
                'priority_order' => 4,
                'is_default' => false,
            ],
            [
                'code' => 'grosir',
                'name' => 'Grosir',
                'badge_color' => '#0284c7',
                'description' => 'Pelanggan grosir / agen pembelian partai.',
                'priority_order' => 5,
                'is_default' => false,
            ],
        ];

        $levelMap = [];
        foreach ($levels as $lvl) {
            $record = CustomerLevel::updateOrCreate(['code' => $lvl['code']], $lvl);
            $levelMap[$lvl['code']] = $record;
        }

        // 3. Customers
        $customers = [
            ['code' => 'CUST-0001', 'name' => 'Pelanggan Umum (Retail)', 'phone' => '-', 'address' => 'Walk-in Customer', 'level' => 'retail'],
            ['code' => 'CUST-0002', 'name' => 'Budi Santoso', 'phone' => '081234567801', 'address' => 'Jl. Merdeka No. 10', 'level' => 'warrior'],
            ['code' => 'CUST-0003', 'name' => 'Siti Aminah', 'phone' => '081234567802', 'address' => 'Jl. Sudirman No. 25', 'level' => 'silver'],
            ['code' => 'CUST-0004', 'name' => 'Toko Berkah (Gold)', 'phone' => '081234567803', 'address' => 'Jl. Ahmad Yani No. 88', 'level' => 'gold'],
            ['code' => 'CUST-0005', 'name' => 'Agen Jaya Makmur', 'phone' => '081234567804', 'address' => 'Pasar Induk Blok B-12', 'level' => 'grosir'],
        ];

        foreach ($customers as $c) {
            Customer::updateOrCreate(
                ['code' => $c['code']],
                [
                    'name' => $c['name'],
                    'phone' => $c['phone'],
                    'address' => $c['address'],
                    'customer_level_id' => $levelMap[$c['level']]->id,
                    'is_active' => true,
                ]
            );
        }

        // 4. Products + Price Levels + Quantity Pricing
        $productsData = [
            [
                'sku' => 'IND-001',
                'barcode' => '8998866200011',
                'name' => 'Indomie Goreng',
                'image' => 'images/products/indomie.svg',
                'category' => 'Mie Instan',
                'unit' => 'pcs',
                'pack_qty' => 40,
                'pack_unit' => 'dus',
                'cost_price' => 2500,
                'base_price' => 3500,
                'stock' => 120,
                'min_stock' => 20,
                'levels' => [
                    'retail' => 3500,
                    'warrior' => 3500,
                    'silver' => 3000,
                    'gold' => 2800,
                    'grosir' => 3500,
                ],
                'qty_tiers' => [
                    ['min_qty' => 10, 'price' => 2750, 'level' => 'grosir'],
                    ['min_qty' => 40, 'price' => 2600, 'level' => 'grosir'],
                ],
            ],
            [
                'sku' => 'TEH-001',
                'barcode' => '8996001300012',
                'name' => 'Teh Pucuk Harum 350ml',
                'image' => 'images/products/teh-pucuk.svg',
                'category' => 'Minuman',
                'unit' => 'botol',
                'pack_qty' => 24,
                'pack_unit' => 'dus',
                'cost_price' => 2500,
                'base_price' => 4000,
                'stock' => 120,
                'min_stock' => 15,
                'levels' => [
                    'retail' => 4000,
                    'warrior' => 4000,
                    'silver' => 3700,
                    'gold' => 3500,
                    'grosir' => 4000,
                ],
                'qty_tiers' => [
                    ['min_qty' => 8, 'price' => 3700, 'level' => 'grosir'],
                    ['min_qty' => 15, 'price' => 3400, 'level' => 'grosir'],
                    ['min_qty' => 24, 'price' => 3000, 'level' => 'grosir'],
                ],
            ],
            [
                'sku' => 'SAU-001',
                'barcode' => '8991002100013',
                'name' => 'Saus Sambal ABC 135ml',
                'image' => 'images/products/saus-abc.svg',
                'category' => 'Bumbu Dapur',
                'unit' => 'botol',
                'cost_price' => 5000,
                'base_price' => 7500,
                'stock' => 50,
                'min_stock' => 10,
                'levels' => [
                    'retail' => 7500,
                    'warrior' => 7500,
                    'silver' => 6800,
                    'gold' => 6500,
                    'grosir' => 6200,
                ],
                'qty_tiers' => [],
            ],
            [
                'sku' => 'AOK-001',
                'barcode' => '8997700100014',
                'name' => 'Roti Aoka',
                'image' => 'images/products/roti-aoka.svg',
                'category' => 'Makanan Ringan',
                'unit' => 'pcs',
                'pack_qty' => 24,
                'pack_unit' => 'dus',
                'cost_price' => 1600,
                'base_price' => 2500,
                'stock' => 100,
                'min_stock' => 15,
                'levels' => [
                    'retail' => 2500,
                    'warrior' => 2500,
                    'silver' => 2200,
                    'gold' => 2100,
                    'grosir' => 2500,
                ],
                'qty_tiers' => [
                    ['min_qty' => 10, 'price' => 2000],
                ],
            ],
            [
                'sku' => 'AQU-001',
                'barcode' => '8998899100015',
                'name' => 'Aqua Botol 600ml',
                'image' => 'images/products/aqua.svg',
                'category' => 'Minuman',
                'unit' => 'botol',
                'pack_qty' => 24,
                'pack_unit' => 'dus',
                'cost_price' => 2000,
                'base_price' => 3500,
                'stock' => 150,
                'min_stock' => 24,
                'levels' => [
                    'retail' => 3500,
                    'warrior' => 3500,
                    'silver' => 3100,
                    'gold' => 2900,
                    'grosir' => 3500,
                ],
                'qty_tiers' => [
                    ['min_qty' => 8, 'price' => 3200, 'level' => 'grosir'],
                    ['min_qty' => 15, 'price' => 2900, 'level' => 'grosir'],
                    ['min_qty' => 24, 'price' => 2600, 'level' => 'grosir'],
                ],
            ],
            [
                'sku' => 'KOP-001',
                'barcode' => '8991002300016',
                'name' => 'Kopi Kapal Api Special',
                'image' => 'images/products/kopi-kapal-api.svg',
                'category' => 'Minuman',
                'unit' => 'pcs',
                'cost_price' => 1200,
                'base_price' => 2000,
                'stock' => 90,
                'min_stock' => 15,
                'levels' => [
                    'retail' => 2000,
                    'warrior' => 2000,
                    'silver' => 1800,
                    'gold' => 1700,
                    'grosir' => 1600,
                ],
                'qty_tiers' => [],
            ],
        ];

        $productMap = [];
        foreach ($productsData as $pData) {
            $product = Product::updateOrCreate(
                ['sku' => $pData['sku']],
                [
                    'barcode' => $pData['barcode'],
                    'name' => $pData['name'],
                    'image' => $pData['image'] ?? null,
                    'category' => $pData['category'],
                    'unit' => $pData['unit'],
                    'pack_qty' => $pData['pack_qty'] ?? 1,
                    'pack_unit' => $pData['pack_unit'] ?? 'dus',
                    'cost_price' => $pData['cost_price'],
                    'base_price' => $pData['base_price'],
                    'stock' => $pData['stock'],
                    'min_stock' => $pData['min_stock'],
                    'is_active' => true,
                ]
            );
            $productMap[$pData['sku']] = $product;

            foreach ($pData['levels'] as $code => $price) {
                ProductPriceLevel::updateOrCreate(
                    [
                        'product_id' => $product->id,
                        'customer_level_id' => $levelMap[$code]->id,
                    ],
                    ['price' => $price]
                );
            }

            // Reset & create qty tiers cleanly
            ProductQuantityPricing::where('product_id', $product->id)->delete();
            foreach ($pData['qty_tiers'] as $tier) {
                $tierLevelId = isset($tier['level']) && isset($levelMap[$tier['level']])
                    ? $levelMap[$tier['level']]->id
                    : null;

                ProductQuantityPricing::create([
                    'product_id' => $product->id,
                    'customer_level_id' => $tierLevelId,
                    'min_qty' => $tier['min_qty'],
                    'price' => $tier['price'],
                    'is_active' => true,
                ]);
            }
        }

        // 5. Promotions (Buy X Get Y - Lintas Produk & Produk Sama)
        $today = now()->format('Y-m-d');
        $nextMonth = now()->addDays(30)->format('Y-m-d');

        Promotion::updateOrCreate(
            ['name' => 'Beli 5 Indomie Goreng Gratis 1 Teh Pucuk'],
            [
                'promo_type' => 'buy_x_get_y',
                'buy_product_id' => $productMap['IND-001']->id,
                'buy_qty' => 5,
                'get_product_id' => $productMap['TEH-001']->id,
                'get_qty' => 1,
                'customer_level_id' => null,
                'start_date' => $today,
                'end_date' => $nextMonth,
                'is_multiple' => true,
                'stackable_with_qty_pricing' => true,
                'priority' => 10,
                'is_active' => true,
                'description' => 'Setiap pembelian 5 pcs Indomie Goreng gratis 1 botol Teh Pucuk Harum (berlaku kelipatan).',
            ]
        );

        Promotion::updateOrCreate(
            ['name' => 'Beli 5 Roti Aoka Gratis 1 Roti Aoka'],
            [
                'promo_type' => 'buy_x_get_y',
                'buy_product_id' => $productMap['AOK-001']->id,
                'buy_qty' => 5,
                'get_product_id' => $productMap['AOK-001']->id,
                'get_qty' => 1,
                'customer_level_id' => null,
                'start_date' => $today,
                'end_date' => $nextMonth,
                'is_multiple' => true,
                'stackable_with_qty_pricing' => true,
                'priority' => 10,
                'is_active' => true,
                'description' => 'Setiap pembelian 5 pcs Roti Aoka gratis 1 pcs Roti Aoka (berlaku kelipatan, dapat digabung dengan harga quantity).',
            ]
        );

        Promotion::updateOrCreate(
            ['name' => 'Khusus Gold: Beli 3 Aqua Gratis 1 Kopi Kapal Api'],
            [
                'promo_type' => 'buy_x_get_y',
                'buy_product_id' => $productMap['AQU-001']->id,
                'buy_qty' => 3,
                'get_product_id' => $productMap['KOP-001']->id,
                'get_qty' => 1,
                'customer_level_id' => $levelMap['gold']->id,
                'start_date' => $today,
                'end_date' => $nextMonth,
                'is_multiple' => true,
                'stackable_with_qty_pricing' => true,
                'priority' => 20,
                'is_active' => true,
                'description' => 'Promo khusus member Gold: beli 3 botol Aqua 600ml gratis 1 pcs Kopi Kapal Api.',
            ]
        );
    }
}
