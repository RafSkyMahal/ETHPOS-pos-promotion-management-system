<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SalesReturn;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * Menampilkan laporan penjualan dan laba kotor sederhana (filter tanggal, metode bayar, kasir).
     */
    public function sales(Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));
        $paymentMethod = $request->get('payment_method');
        $cashierId = $request->get('user_id');

        $query = Sale::with(['customer.level', 'user', 'items', 'bonuses'])
            ->whereDate('sold_at', '>=', $startDate)
            ->whereDate('sold_at', '<=', $endDate);

        if ($paymentMethod) {
            $query->where('payment_method', $paymentMethod);
        }
        if ($cashierId) {
            $query->where('user_id', $cashierId);
        }

        $sales = (clone $query)->latest('sold_at')->paginate(20)->withQueryString();
        $allFilteredSales = (clone $query)->get();

        $isKepalaGudang = $request->user()->isKepalaGudang();

        $totalGrossSales = (float) $allFilteredSales->sum('total_amount');
        $totalDiscount = (float) $allFilteredSales->sum('discount_amount');

        $returnsAmount = (float) SalesReturn::where('status', 'approved')
            ->whereDate('return_date', '>=', $startDate)
            ->whereDate('return_date', '<=', $endDate)
            ->sum('refund_amount');

        $netSales = $totalGrossSales - $returnsAmount;

        $summary = [
            'transaction_count' => $allFilteredSales->count(),
            'gross_sales' => $totalGrossSales,
            'returns_amount' => $returnsAmount,
            'net_sales' => $netSales,
            'total_discount' => $totalDiscount,
        ];

        if ($isKepalaGudang) {
            $totalCost = (float) $allFilteredSales->sum('total_cost');
            $grossProfit = $netSales - $totalCost;
            $summary['total_cost'] = $totalCost;
            $summary['gross_profit'] = $grossProfit;
            $summary['margin_percent'] = $netSales > 0 ? round(($grossProfit / $netSales) * 100, 1) : 0;
        }

        $cashiers = User::orderBy('name')->get();

        return view('reports.sales', compact('sales', 'summary', 'startDate', 'endDate', 'paymentMethod', 'cashierId', 'cashiers'));
    }

    /**
     * Menampilkan log riwayat mutasi stok gudang (penjualan, bonus promo, retur, dan penyesuaian).
     */
    public function stockMovements()
    {
        $movements = StockMovement::with(['product', 'user'])
            ->latest()
            ->paginate(25);

        return view('reports.stock-movements', compact('movements'));
    }
}
