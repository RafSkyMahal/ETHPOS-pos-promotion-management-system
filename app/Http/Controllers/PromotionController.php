<?php

namespace App\Http\Controllers;

use App\Models\CustomerLevel;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    /**
     * Menampilkan daftar promo Buy X Get Y beserta form pembuatan/edit promo.
     */
    public function index()
    {
        $promotions = Promotion::with(['buyProduct', 'getProduct', 'customerLevel'])
            ->orderByDesc('is_active')
            ->orderByDesc('priority')
            ->paginate(15);

        $products = Product::where('is_active', true)->orderBy('name')->get();
        $levels = CustomerLevel::orderBy('priority_order')->get();

        return view('promotions.index', compact('promotions', 'products', 'levels'));
    }

    /**
     * Menyimpan aturan promo Buy X Get Y baru (lintas produk atau produk sama).
     */
    public function store(Request $request)
    {
        $data = $this->validatePromo($request);

        Promotion::create([
            'name' => $data['name'],
            'promo_type' => 'buy_x_get_y',
            'buy_product_id' => $data['buy_product_id'],
            'buy_qty' => $data['buy_qty'],
            'get_product_id' => $data['get_product_id'],
            'get_qty' => $data['get_qty'],
            'customer_level_id' => $data['customer_level_id'] ?: null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'is_multiple' => $request->boolean('is_multiple'),
            'stackable_with_qty_pricing' => $request->boolean('stackable_with_qty_pricing'),
            'priority' => $data['priority'],
            'is_active' => $request->boolean('is_active', true),
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Promo Buy X Get Y berhasil ditambahkan.');
    }

    /**
     * Memperbarui aturan promo Buy X Get Y yang sudah ada.
     */
    public function update(Request $request, Promotion $promotion)
    {
        $data = $this->validatePromo($request);

        $promotion->update([
            'name' => $data['name'],
            'buy_product_id' => $data['buy_product_id'],
            'buy_qty' => $data['buy_qty'],
            'get_product_id' => $data['get_product_id'],
            'get_qty' => $data['get_qty'],
            'customer_level_id' => $data['customer_level_id'] ?: null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'is_multiple' => $request->boolean('is_multiple'),
            'stackable_with_qty_pricing' => $request->boolean('stackable_with_qty_pricing'),
            'priority' => $data['priority'],
            'is_active' => $request->boolean('is_active'),
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Promo berhasil diperbarui.');
    }

    /**
     * Menghapus promo Buy X Get Y dari daftar aktif.
     */
    public function destroy(Promotion $promotion)
    {
        $promotion->delete();
        return back()->with('success', 'Promo berhasil dihapus.');
    }

    /**
     * Memvalidasi input data promo termasuk periode tanggal mulai dan berakhir.
     */
    protected function validatePromo(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'buy_product_id' => ['required', 'exists:products,id'],
            'buy_qty' => ['required', 'integer', 'min:1'],
            'get_product_id' => ['required', 'exists:products,id'],
            'get_qty' => ['required', 'integer', 'min:1'],
            'customer_level_id' => ['nullable', 'exists:customer_levels,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'priority' => ['required', 'integer', 'min:1', 'max:999'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
