@extends('layouts.app')

@php $isKepalaGudang = auth()->user()->isKepalaGudang(); @endphp

@section('title', $isKepalaGudang ? 'Laporan Penjualan & Laba Kotor - ETHPOS' : 'Laporan Penjualan - ETHPOS')
@section('page-title', $isKepalaGudang ? 'Laporan Penjualan & Laba Kotor Sederhana' : 'Laporan Penjualan')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5 mb-6">
    <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Metode Bayar</label>
            <select name="payment_method" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="">Semua</option>
                <option value="cash" {{ $paymentMethod === 'cash' ? 'selected' : '' }}>Tunai</option>
                <option value="transfer" {{ $paymentMethod === 'transfer' ? 'selected' : '' }}>Transfer</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Kasir</label>
            <select name="user_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="">Semua Kasir</option>
                @foreach($cashiers as $c)
                    <option value="{{ $c->id }}" {{ $cashierId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="py-2 px-4 rounded-lg bg-slate-800 hover:bg-slate-700 text-white text-sm font-semibold">
            Tampilkan Laporan
        </button>
    </form>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 {{ $isKepalaGudang ? 'lg:grid-cols-4' : 'lg:grid-cols-2' }} gap-4 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Penjualan Kotor ({{ $summary['transaction_count'] }} Transaksi)</div>
        <div class="text-xl font-bold text-slate-800 mt-1">Rp {{ number_format($summary['gross_sales'], 0, ',', '.') }}</div>
        <div class="text-xs text-slate-400 mt-1">Retur: - Rp {{ number_format($summary['returns_amount'], 0, ',', '.') }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Penjualan Bersih (Net Sales)</div>
        <div class="text-xl font-bold text-indigo-600 mt-1">Rp {{ number_format($summary['net_sales'], 0, ',', '.') }}</div>
        <div class="text-xs text-slate-400 mt-1">Diskon Level/Qty: Rp {{ number_format($summary['total_discount'], 0, ',', '.') }}</div>
    </div>
    @if($isKepalaGudang)
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Total HPP (Termasuk HPP Bonus)</div>
        <div class="text-xl font-bold text-amber-600 mt-1">Rp {{ number_format($summary['total_cost'], 0, ',', '.') }}</div>
        <div class="text-xs text-slate-400 mt-1">Snapshot modal saat transaksi</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Laba Kotor (Gross Profit)</div>
        <div class="text-xl font-bold text-emerald-600 mt-1">Rp {{ number_format($summary['gross_profit'], 0, ',', '.') }}</div>
        <div class="text-xs text-emerald-700 font-semibold mt-1">Margin: {{ $summary['margin_percent'] }}%</div>
    </div>
    @endif
</div>

<div class="bg-white rounded-xl border border-slate-200 p-5">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-500 border-b border-slate-200">
                    <th class="pb-2.5">Invoice</th>
                    <th class="pb-2.5">Tanggal</th>
                    <th class="pb-2.5">Customer / Level</th>
                    <th class="pb-2.5">Total Bayar</th>
                    @if($isKepalaGudang)
                    <th class="pb-2.5">HPP (+Bonus)</th>
                    <th class="pb-2.5">Laba Kotor</th>
                    @endif
                    <th class="pb-2.5">Status</th>
                    <th class="pb-2.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($sales as $sale)
                    @php $profit = $sale->total_amount - $sale->total_cost; @endphp
                    <tr>
                        <td class="py-2.5 font-mono text-xs font-bold">{{ $sale->invoice_number }}</td>
                        <td class="py-2.5 text-xs text-slate-500">{{ $sale->sold_at->format('d/m/Y H:i') }}</td>
                        <td class="py-2.5">
                            <div class="font-medium">{{ $sale->customer->name }}</div>
                            <div class="text-[11px] text-slate-400">{{ $sale->customer_level_name }} &bull; {{ strtoupper($sale->payment_method) }}</div>
                        </td>
                        <td class="py-2.5 font-semibold">Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</td>
                        @if($isKepalaGudang)
                        <td class="py-2.5 text-slate-600">Rp {{ number_format($sale->total_cost, 0, ',', '.') }}</td>
                        <td class="py-2.5 font-bold text-emerald-600">Rp {{ number_format($profit, 0, ',', '.') }}</td>
                        @endif
                        <td class="py-2.5 text-xs">{{ ucfirst(str_replace('_', ' ', $sale->status)) }}</td>
                        <td class="py-2.5 text-right space-x-2">
                            <a href="{{ route('pos.receipt', $sale) }}" target="_blank" class="text-xs text-indigo-600 hover:underline">Struk</a>
                            @if($sale->status !== 'returned')
                                <a href="{{ route('returns.create', $sale) }}" class="text-xs text-amber-600 hover:underline">Retur</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $isKepalaGudang ? 8 : 6 }}" class="py-8 text-center text-slate-400">Tidak ada data penjualan pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $sales->links() }}</div>
</div>
@endsection
