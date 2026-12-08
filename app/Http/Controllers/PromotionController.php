<?php

namespace App\Http\Controllers;

use App\Models\CustomerLevel;
use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    /**
     * Menampilkan daftar seluruh promo beserta form pembuatan/edit promo.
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
     * Menyimpan aturan promo baru (Buy X Get Y, Diskon, atau Cashback).
     */
    public function store(Request $request)
    {
        $data = $this->validatePromo($request);
        Promotion::create($this->buildPromoPayload($request, $data));

        return back()->with('success', 'Promo berhasil ditambahkan.');
    }

    /**
     * Memperbarui aturan promo yang sudah ada.
     */
    public function update(Request $request, Promotion $promotion)
    {
        $data = $this->validatePromo($request);
        $promotion->update($this->buildPromoPayload($request, $data));

        return back()->with('success', 'Promo berhasil diperbarui.');
    }

    /**
     * Menghapus promo dari daftar aktif.
     */
    public function destroy(Promotion $promotion)
    {
        $promotion->delete();
        return back()->with('success', 'Promo berhasil dihapus.');
    }

    /**
     * Memvalidasi input data promo berdasarkan jenis promo yang dipilih.
     */
    protected function validatePromo(Request $request): array
    {
        $promoType = $request->input('promo_type', Promotion::TYPE_BUY_X_GET_Y);

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'promo_type' => ['required', 'in:buy_x_get_y,discount,cashback'],
            'customer_level_id' => ['nullable', 'exists:customer_levels,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'priority' => ['required', 'integer', 'min:1', 'max:999'],
            'description' => ['nullable', 'string', 'max:500'],
        ];

        if ($promoType === Promotion::TYPE_BUY_X_GET_Y) {
            $rules['buy_product_id'] = ['required', 'exists:products,id'];
            $rules['buy_qty'] = ['required', 'integer', 'min:1'];
            $rules['get_product_id'] = ['required', 'exists:products,id'];
            $rules['get_qty'] = ['required', 'integer', 'min:1'];
        } else {
            $rules['buy_product_id'] = ['nullable', 'exists:products,id'];
            $rules['buy_qty'] = ['nullable', 'integer', 'min:1'];
            $rules['discount_type'] = ['required', 'in:percentage,fixed'];
            $rules['discount_value'] = array_filter([
                'required',
                'numeric',
                'min:0.01',
                $request->input('discount_type') === 'percentage' ? 'max:100' : null,
            ]);
            $rules['max_discount'] = ['nullable', 'numeric', 'min:0'];
            $rules['min_purchase'] = ['nullable', 'numeric', 'min:0'];
        }

        return $request->validate($rules);
    }

    /**
     * Menyusun payload atribut promo yang seragam untuk operasi create & update.
     */
    protected function buildPromoPayload(Request $request, array $data): array
    {
        $isBuyXGetY = $data['promo_type'] === Promotion::TYPE_BUY_X_GET_Y;
        $targetProductId = !empty($data['buy_product_id']) ? (int) $data['buy_product_id'] : null;

        return [
            'name' => $data['name'],
            'promo_type' => $data['promo_type'],
            'buy_product_id' => $targetProductId,
            'buy_qty' => $isBuyXGetY
                ? (int) $data['buy_qty']
                : ($targetProductId ? (int) ($data['buy_qty'] ?? 1) : null),
            'get_product_id' => $isBuyXGetY ? (int) $data['get_product_id'] : null,
            'get_qty' => $isBuyXGetY ? (int) $data['get_qty'] : null,
            'discount_type' => $isBuyXGetY ? null : $data['discount_type'],
            'discount_value' => $isBuyXGetY ? null : (float) $data['discount_value'],
            'max_discount' => $isBuyXGetY ? null : (!empty($data['max_discount']) ? (float) $data['max_discount'] : null),
            'min_purchase' => $isBuyXGetY ? null : (!empty($data['min_purchase']) ? (float) $data['min_purchase'] : null),
            'customer_level_id' => !empty($data['customer_level_id']) ? (int) $data['customer_level_id'] : null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'is_multiple' => $isBuyXGetY ? $request->boolean('is_multiple') : false,
            'stackable_with_qty_pricing' => $request->boolean('stackable_with_qty_pricing'),
            'priority' => (int) $data['priority'],
            'is_active' => $request->boolean('is_active'),
            'description' => $data['description'] ?? null,
        ];
    }
}
