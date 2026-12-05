@extends('layouts.app')

@section('title', 'Mutasi Stok Gudang - ETHPOS')
@section('page-title', 'Riwayat Mutasi Stok Gudang')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-500 border-b border-slate-200">
                    <th class="pb-2.5">Waktu</th>
                    <th class="pb-2.5">Produk</th>
                    <th class="pb-2.5">Tipe</th>
                    <th class="pb-2.5">Qty</th>
                    <th class="pb-2.5">Stok Awal &rarr; Akhir</th>
                    <th class="pb-2.5">Keterangan</th>
                    <th class="pb-2.5">User</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($movements as $mv)
                    <tr>
                        <td class="py-2.5 text-xs text-slate-500">{{ $mv->created_at->format('d/m/Y H:i') }}</td>
                        <td class="py-2.5 font-semibold">{{ $mv->product->name }}</td>
                        <td class="py-2.5">
                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase
                                {{ $mv->qty > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $mv->type }}
                            </span>
                        </td>
                        <td class="py-2.5 font-bold {{ $mv->qty > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $mv->qty > 0 ? '+' . $mv->qty : $mv->qty }}
                        </td>
                        <td class="py-2.5 text-xs">{{ $mv->stock_before }} &rarr; <strong>{{ $mv->stock_after }}</strong></td>
                        <td class="py-2.5 text-xs text-slate-600">{{ $mv->notes }}</td>
                        <td class="py-2.5 text-xs text-slate-500">{{ $mv->user?->name ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $movements->links() }}</div>
</div>
@endsection
