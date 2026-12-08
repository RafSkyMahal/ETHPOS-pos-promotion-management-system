@extends('layouts.app')

@section('title', 'Master Produk & Harga - ETHPOS')
@section('page-title', 'Master Produk, Price Level & Quantity Pricing')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 p-5">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-5">
        <form method="GET" class="flex items-center gap-2 flex-1 max-w-md">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, SKU, barcode..."
                   class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium hover:bg-slate-700">Cari</button>
        </form>
        @if(auth()->user()->isKepalaGudang())
            <a href="{{ route('products.create') }}" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                <i class="bi bi-plus-lg"></i> Tambah Produk
            </a>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs text-slate-500 border-b border-slate-200">
                    <th class="pb-3">Produk</th>
                    <th class="pb-3">HPP</th>
                    <th class="pb-3">Price Level (Retail / Member / Grosir)</th>
                    <th class="pb-3">Quantity Pricing</th>
                    <th class="pb-3">Stok</th>
                    @if(auth()->user()->isKepalaGudang())
                        <th class="pb-3 text-right">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($products as $product)
                    <tr class="align-top">
                        <td class="py-3 pr-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-10 h-10 rounded-lg overflow-hidden bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0">
                                    @if($product->image_url)
                                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                    @else
                                        <i class="bi bi-box-seam text-slate-400"></i>
                                    @endif
                                </div>
                                <div>
                                    <div class="font-bold text-slate-800">{{ $product->name }}</div>
                                    <div class="text-xs text-slate-500">SKU: <code>{{ $product->sku }}</code> &bull; {{ $product->category }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3 pr-3 text-xs text-slate-600 whitespace-nowrap">
                            Rp {{ number_format($product->cost_price, 0, ',', '.') }}
                        </td>
                        <td class="py-3 pr-3">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($levels as $lvl)
                                    @php
                                        $pl = $product->priceLevels->firstWhere('customer_level_id', $lvl->id);
                                        $priceVal = ($pl && $pl->price > 0) ? $pl->price : $product->base_price;
                                    @endphp
                                    <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[11px]">
                                        <strong>{{ $lvl->name }}:</strong> Rp {{ number_format($priceVal, 0, ',', '.') }}
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="py-3 pr-3">
                            @forelse($product->quantityPricings as $qp)
                                <div class="text-xs text-emerald-700 font-medium whitespace-nowrap">
                                    &ge; {{ $qp->min_qty }} {{ $product->unit }} &rarr; Rp {{ number_format($qp->price, 0, ',', '.') }}
                                </div>
                            @empty
                                <span class="text-xs text-slate-400">-</span>
                            @endforelse
                        </td>
                        <td class="py-3 pr-3 whitespace-nowrap">
                            <span class="inline-flex items-center whitespace-nowrap px-2.5 py-1 rounded-full text-xs font-bold {{ $product->stock <= $product->min_stock ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                {{ $product->stock }} {{ $product->unit }}
                            </span>
                        </td>
                        @if(auth()->user()->isKepalaGudang())
                            <td class="py-3 text-right space-x-1 whitespace-nowrap">
                                <button type="button"
                                        onclick="openStockModal({{ $product->id }}, @js($product->name), {{ $product->stock }}, @js($product->unit))"
                                        class="inline-block whitespace-nowrap px-2.5 py-1 rounded bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold">
                                    + Stok
                                </button>
                                <a href="{{ route('products.edit', $product) }}" class="inline-block whitespace-nowrap px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                                    Edit / Harga
                                </a>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $products->links() }}
    </div>
</div>

@if(auth()->user()->isKepalaGudang())
<div id="stock-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 w-full max-w-md p-5 shadow-xl">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-bold text-slate-800">Tambah / Sesuaikan Stok</h3>
            <button type="button" onclick="closeStockModal()" class="text-slate-400 hover:text-slate-600"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="stock-modal-form" method="POST" class="space-y-3">
            @csrf
            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs">
                <div class="font-bold text-slate-800 text-sm" id="stock-modal-name">-</div>
                <div class="text-slate-500 mt-0.5">Stok saat ini: <strong id="stock-modal-current">0</strong></div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Mutasi *</label>
                <select name="type" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                    <option value="in">Stok Masuk (+ Tambah Stok)</option>
                    <option value="out">Stok Keluar (- Kurangi Stok)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jumlah *</label>
                <input type="number" name="qty" min="1" value="1" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Catatan</label>
                <input type="text" name="notes" placeholder="Contoh: Restock gudang / penyesuaian stok" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeStockModal()" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">Simpan Stok</button>
            </div>
        </form>
    </div>
</div>
<script>
function openStockModal(productId, name, currentStock, unit) {
    const form = document.getElementById('stock-modal-form');
    form.action = `{{ url('/products') }}/${productId}/stock`;
    document.getElementById('stock-modal-name').textContent = name;
    document.getElementById('stock-modal-current').textContent = `${currentStock} ${unit}`;
    document.getElementById('stock-modal').classList.remove('hidden');
}
function closeStockModal() {
    document.getElementById('stock-modal').classList.add('hidden');
}
</script>
@endif
@endsection
