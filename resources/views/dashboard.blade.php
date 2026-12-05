@extends('layouts.app')

@section('title', 'Dashboard - ETHPOS')
@section('page-title', 'Dashboard Ringkasan')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500 font-medium">Omzet Bersih Hari Ini</div>
        <div class="text-2xl font-bold text-slate-800 mt-1">Rp {{ number_format($stats['today_revenue'], 0, ',', '.') }}</div>
        <div class="text-xs text-emerald-600 mt-1">{{ $stats['today_transactions'] }} transaksi selesai</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500 font-medium">Laba Kotor Hari Ini</div>
        <div class="text-2xl font-bold text-emerald-600 mt-1">Rp {{ number_format($stats['today_gross_profit'], 0, ',', '.') }}</div>
        <div class="text-xs text-slate-400 mt-1">Sudah memperhitungkan HPP bonus</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500 font-medium">Promo Aktif Hari Ini</div>
        <div class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['active_promos'] }} Promo</div>
        <div class="text-xs text-slate-400 mt-1">Buy X Get Y & Tier Harga</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500 font-medium">Produk & Stok Menipis</div>
        <div class="text-2xl font-bold text-slate-800 mt-1">{{ $stats['total_products'] }} Produk</div>
        <div class="text-xs {{ $stats['low_stock_count'] > 0 ? 'text-rose-600 font-semibold' : 'text-slate-400' }} mt-1">
            {{ $stats['low_stock_count'] }} produk perlu restock
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Promo Aktif -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-bold text-slate-800 flex items-center gap-2"><i class="bi bi-gift text-amber-500"></i> Promo Berjalan</h2>
            <a href="{{ route('promotions.index') }}" class="text-xs text-emerald-600 hover:underline">Lihat semua</a>
        </div>
        <div class="space-y-3">
            @forelse($activePromotions as $promo)
                <div class="p-3 rounded-lg bg-amber-50/70 border border-amber-200 text-xs">
                    <div class="font-bold text-amber-900">{{ $promo->name }}</div>
                    <div class="text-amber-700 mt-1">
                        Beli <strong>{{ $promo->buy_qty }} {{ $promo->buyProduct->name }}</strong>
                        &rarr; Gratis <strong>{{ $promo->get_qty }} {{ $promo->getProduct->name }}</strong>
                    </div>
                    <div class="flex items-center gap-2 mt-1.5 text-[11px] text-amber-600">
                        <span>Level: {{ $promo->customerLevel ? $promo->customerLevel->name : 'Semua' }}</span>
                        <span>&bull;</span>
                        <span>s/d {{ $promo->end_date->format('d M Y') }}</span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-400">Belum ada promo aktif.</p>
            @endforelse
        </div>
    </div>

    <!-- Transaksi Terbaru -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-bold text-slate-800 flex items-center gap-2"><i class="bi bi-receipt text-emerald-600"></i> Transaksi Terbaru</h2>
            <a href="{{ route('pos.index') }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                + Buka POS Kasir
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-500 border-b border-slate-200">
                        <th class="pb-2">Invoice</th>
                        <th class="pb-2">Customer</th>
                        <th class="pb-2">Total</th>
                        <th class="pb-2">Metode</th>
                        <th class="pb-2">Status</th>
                        <th class="pb-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentSales as $sale)
                        <tr>
                            <td class="py-2.5 font-mono text-xs font-semibold">{{ $sale->invoice_number }}</td>
                            <td class="py-2.5">
                                <div class="font-medium">{{ $sale->customer->name }}</div>
                                <div class="text-[11px] text-slate-400">Level: {{ $sale->customer_level_name }}</div>
                            </td>
                            <td class="py-2.5 font-semibold">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                            <td class="py-2.5 uppercase text-xs">{{ $sale->payment_method }}</td>
                            <td class="py-2.5">
                                @if($sale->status === 'completed')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] bg-emerald-100 text-emerald-700">Selesai</span>
                                @elseif($sale->status === 'partial_return')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] bg-amber-100 text-amber-700">Retur Sebagian</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] bg-rose-100 text-rose-700">Diretur</span>
                                @endif
                            </td>
                            <td class="py-2.5 text-right space-x-1">
                                <a href="{{ route('pos.receipt', $sale) }}" target="_blank" class="text-xs text-indigo-600 hover:underline">Struk</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-slate-400 text-sm">Belum ada transaksi penjualan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
