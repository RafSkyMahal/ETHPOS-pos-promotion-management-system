<?php

namespace App\Http\Controllers;

use App\Models\CustomerLevel;
use App\Models\Product;
use App\Models\ProductPriceLevel;
use App\Models\ProductQuantityPricing;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /**
     * Menampilkan daftar master produk beserta price level, quantity pricing, dan stok.
     */
    public function index(Request $request)
    {
        $query = Product::with(['priceLevels.customerLevel', 'quantityPricings']);

        if ($search = $request->get('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $products = $query->orderBy('name')->paginate(15)->withQueryString();
        $levels = CustomerLevel::orderBy('priority_order')->get();

        return view('products.index', compact('products', 'levels'));
    }

    /**
     * Menampilkan form tambah produk baru beserta pengaturan harga level & quantity tier.
     */
    public function create()
    {
        $levels = CustomerLevel::orderBy('priority_order')->get();
        return view('products.form', [
            'product' => new Product(['unit' => 'pcs', 'min_stock' => 5, 'is_active' => true]),
            'levels' => $levels,
            'isEdit' => false,
        ]);
    }

    /**
     * Menyimpan produk baru, mencatat stok awal ke StockMovement, dan menyinkronkan harga.
     */
    public function store(Request $request)
    {
        $validated = $this->validateProduct($request);

        DB::transaction(function () use ($validated, $request) {
            $imagePath = $this->handleImageUpload($request);

            $product = Product::create([
                'sku' => $validated['sku'],
                'barcode' => $validated['barcode'] ?? null,
                'name' => $validated['name'],
                'image' => $imagePath,
                'category' => $validated['category'],
                'unit' => $validated['unit'],
                'pack_qty' => $validated['pack_qty'] ?? 1,
                'pack_unit' => $validated['pack_unit'] ?? 'dus',
                'cost_price' => $validated['cost_price'],
                'base_price' => $validated['base_price'],
                'stock' => $validated['stock'],
                'min_stock' => $validated['min_stock'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($product->stock > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'type' => 'in',
                    'qty' => $product->stock,
                    'stock_before' => 0,
                    'stock_after' => $product->stock,
                    'notes' => 'Stok awal produk baru',
                ]);
            }

            $this->syncPricing($product, $request);
        });

        return redirect()->route('products.index')->with('success', 'Produk beserta Price Level & Quantity Pricing berhasil disimpan.');
    }

    /**
     * Menampilkan form edit produk beserta riwayat mutasi stoknya.
     */
    public function edit(Product $product)
    {
        $product->load(['priceLevels', 'quantityPricings', 'stockMovements.user']);
        $levels = CustomerLevel::orderBy('priority_order')->get();

        return view('products.form', [
            'product' => $product,
            'levels' => $levels,
            'isEdit' => true,
        ]);
    }

    /**
     * Memperbarui data produk & aturan harga; mencatat adjustment jika stok berubah.
     * Perubahan harga master tidak mengubah histori penjualan sebelumnya.
     */
    public function update(Request $request, Product $product)
    {
        $validated = $this->validateProduct($request, $product->id);

        DB::transaction(function () use ($validated, $request, $product) {
            $oldStock = $product->stock;
            $newStock = (int) $validated['stock'];
            $imagePath = $this->handleImageUpload($request, $product->image);

            $product->update([
                'sku' => $validated['sku'],
                'barcode' => $validated['barcode'] ?? null,
                'name' => $validated['name'],
                'image' => $imagePath,
                'category' => $validated['category'],
                'unit' => $validated['unit'],
                'pack_qty' => $validated['pack_qty'] ?? 1,
                'pack_unit' => $validated['pack_unit'] ?? 'dus',
                'cost_price' => $validated['cost_price'],
                'base_price' => $validated['base_price'],
                'stock' => $newStock,
                'min_stock' => $validated['min_stock'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($oldStock !== $newStock) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'type' => 'adjustment',
                    'qty' => $newStock - $oldStock,
                    'stock_before' => $oldStock,
                    'stock_after' => $newStock,
                    'notes' => $request->input('stock_note', 'Penyesuaian stok oleh Kepala Gudang'),
                ]);
            }

            $this->syncPricing($product, $request);
        });

        return redirect()->route('products.index')->with('success', 'Data produk berhasil diperbarui. Histori penjualan sebelumnya tetap aman (tidak berubah).');
    }

    /**
     * Menyesuaikan stok gudang (stok masuk/keluar) secara langsung dan mencatat StockMovement.
     */
    public function adjustStock(Request $request, Product $product)
    {
        $data = $request->validate([
            'type' => ['required', 'in:in,out'],
            'qty' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $product, $request) {
            $product = Product::lockForUpdate()->findOrFail($product->id);
            $before = $product->stock;
            $delta = $data['type'] === 'in' ? $data['qty'] : -$data['qty'];
            $after = max(0, $before + $delta);

            $product->update(['stock' => $after]);

            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $request->user()->id,
                'type' => $data['type'],
                'qty' => $after - $before,
                'stock_before' => $before,
                'stock_after' => $after,
                'notes' => $data['notes'] ?: ($data['type'] === 'in' ? 'Stok Masuk Gudang' : 'Stok Keluar Gudang'),
            ]);
        });

        return back()->with('success', "Stok {$product->name} berhasil diperbarui.");
    }

    /**
     * Memvalidasi input form master produk.
     */
    protected function validateProduct(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku,' . ($ignoreId ?? 'NULL')],
            'barcode' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:150'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'category' => ['required', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:30'],
            'pack_qty' => ['nullable', 'integer', 'min:1'],
            'pack_unit' => ['nullable', 'string', 'max:30'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
        ]);
    }

    /**
     * Menyimpan file foto produk ke folder public/uploads/products dan mengembalikan path relatifnya.
     */
    protected function handleImageUpload(Request $request, ?string $existingPath = null): ?string
    {
        if (!$request->hasFile('image')) {
            return $existingPath;
        }

        $file = $request->file('image');
        $uploadDir = public_path('uploads/products');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filename = uniqid('prod_', true) . '.' . $file->getClientOriginalExtension();
        $file->move($uploadDir, $filename);

        return 'uploads/products/' . $filename;
    }

    /**
     * Menyinkronkan harga per level customer (Price Level) dan tiering qty (Quantity Pricing).
     */
    protected function syncPricing(Product $product, Request $request): void
    {
        $levelPrices = $request->input('level_prices', []);
        foreach ($levelPrices as $levelId => $price) {
            if ($price === null || $price === '') {
                ProductPriceLevel::where('product_id', $product->id)
                    ->where('customer_level_id', $levelId)
                    ->delete();
                continue;
            }
            ProductPriceLevel::updateOrCreate(
                [
                    'product_id' => $product->id,
                    'customer_level_id' => $levelId,
                ],
                ['price' => (float) $price]
            );
        }

        $product->quantityPricings()->delete();
        $qtyMin = $request->input('qty_min', []);
        $qtyPrice = $request->input('qty_price', []);
        $qtyLevel = $request->input('qty_level', []);

        foreach ($qtyMin as $idx => $minQty) {
            $min = (int) $minQty;
            $prc = $qtyPrice[$idx] ?? null;
            if ($min >= 2 && $prc !== null && $prc !== '') {
                ProductQuantityPricing::create([
                    'product_id' => $product->id,
                    'customer_level_id' => !empty($qtyLevel[$idx]) ? (int) $qtyLevel[$idx] : null,
                    'min_qty' => $min,
                    'price' => (float) $prc,
                    'is_active' => true,
                ]);
            }
        }
    }
}
