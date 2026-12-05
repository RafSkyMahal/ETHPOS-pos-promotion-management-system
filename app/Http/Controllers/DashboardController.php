<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Sale;
use App\Models\SalesReturn;

class DashboardController extends Controller
{
    /**
     * Menampilkan ringkasan dashboard harian: omzet bersih, laba kotor (setelah HPP bonus
     * dan retur disetujui), promo berjalan, stok menipis, serta transaksi terbaru.
     */
    public function index()
    {
        $today = now()->format('Y-m-d');

        $todaySalesQuery = Sale::whereDate('sold_at', $today);
        $todayRevenue = (float) (clone $todaySalesQuery)->sum('total_amount');
        $todayCost = (float) (clone $todaySalesQuery)->sum('total_cost');
        $todayReturns = (float) SalesReturn::where('status', 'approved')
            ->whereDate('return_date', $today)
            ->sum('refund_amount');

        $stats = [
            'today_transactions' => (clone $todaySalesQuery)->count(),
            'today_revenue' => $todayRevenue - $todayReturns,
            'today_gross_profit' => ($todayRevenue - $todayReturns) - $todayCost,
            'total_products' => Product::where('is_active', true)->count(),
            'low_stock_count' => Product::whereColumn('stock', '<=', 'min_stock')->count(),
            'active_promos' => Promotion::where('is_active', true)
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today)
                ->count(),
            'total_customers' => Customer::where('is_active', true)->count(),
        ];

        $lowStockProducts = Product::whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->limit(6)
            ->get();

        $activePromotions = Promotion::with(['buyProduct', 'getProduct', 'customerLevel'])
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderByDesc('priority')
            ->get();

        $recentSales = Sale::with(['customer.level', 'user'])
            ->latest('sold_at')
            ->limit(6)
            ->get();

        return view('dashboard', compact('stats', 'lowStockProducts', 'activePromotions', 'recentSales'));
    }
}
