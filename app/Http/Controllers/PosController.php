<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Sale;
use App\Services\PricingEngineService;
use App\Services\SaleService;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function index()
    {
        $today = now()->format('Y-m-d');

        $products = Product::with(['priceLevels.customerLevel', 'quantityPricings.customerLevel'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $customers = Customer::with('level')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $activePromos = Promotion::with(['buyProduct', 'getProduct', 'customerLevel'])
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderByDesc('priority')
            ->get();

        return view('pos.index', compact('products', 'customers', 'activePromos'));
    }

    public function calculate(Request $request, PricingEngineService $pricingEngine)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ]);

        $result = $pricingEngine->calculateCart(
            $data['items'] ?? [],
            (int) $data['customer_id']
        );

        return response()->json($result);
    }

    public function checkout(Request $request, SaleService $saleService)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'payment_method' => ['required', 'in:cash,transfer'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ]);

        $sale = $saleService->processCheckout($data, $request->user()->id);

        return response()->json([
            'success' => true,
            'message' => "Transaksi {$sale->invoice_number} berhasil disimpan.",
            'sale_id' => $sale->id,
            'invoice_number' => $sale->invoice_number,
            'receipt_url' => route('pos.receipt', $sale),
        ]);
    }

    public function receipt(Sale $sale)
    {
        $sale->load(['items', 'bonuses', 'customer.level', 'user']);
        return view('pos.receipt', compact('sale'));
    }
}
