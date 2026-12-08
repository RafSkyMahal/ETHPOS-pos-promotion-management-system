@extends('layouts.app')

@section('title', ($isEdit ? 'Edit Produk' : 'Tambah Produk') . ' - ETHPOS')
@section('page-title', $isEdit ? 'Edit Produk & Aturan Harga' : 'Tambah Produk Baru')

@section('content')
<form action="{{ $isEdit ? route('products.update', $product) : route('products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="font-bold text-slate-800 mb-4">Informasi Dasar Produk</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">SKU *</label>
                <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Barcode</label>
                <input type="text" name="barcode" value="{{ old('barcode', $product->barcode) }}"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Produk *</label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Kategori *</label>
                <input type="text" name="category" value="{{ old('category', $product->category ?? 'Umum') }}" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Satuan (pcs/botol/dus) *</label>
                <input type="text" name="unit" value="{{ old('unit', $product->unit ?? 'pcs') }}" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Isi per Dus / Kemasan Grosir</label>
                <input type="number" min="1" name="pack_qty" value="{{ old('pack_qty', $product->pack_qty ?? 1) }}"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" placeholder="Contoh: 24">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Kemasan Grosir</label>
                <input type="text" name="pack_unit" value="{{ old('pack_unit', $product->pack_unit ?? 'dus') }}"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" placeholder="Contoh: dus">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">HPP / Harga Modal *</label>
                <input type="number" step="0.01" name="cost_price" value="{{ old('cost_price', $product->cost_price ?? 0) }}" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Harga Retail Default *</label>
                <input type="number" step="0.01" id="base-price-input" name="base_price" value="{{ old('base_price', $product->base_price ?? 0) }}" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
            </div>
            @if(!$isEdit)
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Stok Awal *</label>
                    <input type="number" name="stock" value="{{ old('stock', 0) }}" min="0" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
            @endif
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Minimum Stok *</label>
                <input type="number" name="min_stock" value="{{ old('min_stock', $product->min_stock ?? 5) }}" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
        </div>
        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Foto Produk (JPG, PNG, WEBP maks 2MB)</label>
                <input type="file" name="image" accept="image/*"
                       class="w-full px-3 py-1.5 rounded-lg border border-slate-300 text-sm bg-slate-50">
                @if($isEdit && $product->image_url)
                    <div class="mt-2 flex items-center gap-2">
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-12 h-12 rounded-lg object-cover border border-slate-200">
                        <span class="text-xs text-slate-500">Foto saat ini</span>
                    </div>
                @endif
            </div>
            <div>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }} class="rounded">
                    Produk Aktif Dijual
                </label>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Price Level -->
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <div class="flex items-center justify-between mb-1">
                <h2 class="font-bold text-slate-800">Price Level (Harga per Level Customer)</h2>
                <button type="button" onclick="resetAutoPriceLevels()" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                    <i class="bi bi-arrow-repeat"></i> Sinkronkan Otomatis
                </button>
            </div>
            <p class="text-xs text-slate-500 mb-4">Otomatis menyesuaikan saat <strong>Harga Retail Default</strong> diubah, namun tetap bisa diedit manual per level. Kosongkan atau isi 0 untuk mengikuti Harga Retail Default.</p>
            <div class="space-y-3">
                @foreach($levels as $lvl)
                    @php
                        $existing = $isEdit ? $product->priceLevels->firstWhere('customer_level_id', $lvl->id) : null;
                        $existingPrice = ($existing && $existing->price > 0) ? $existing->price : null;
                    @endphp
                    <div class="flex items-center justify-between gap-4">
                        <label class="text-sm font-medium text-slate-700 w-36">{{ $lvl->name }}</label>
                        <input type="number" step="0.01" min="0" name="level_prices[{{ $lvl->id }}]"
                               data-level-code="{{ $lvl->code }}"
                               value="{{ old('level_prices.' . $lvl->id, $existingPrice) }}"
                               placeholder="Otomatis / Edit manual"
                               class="price-level-input flex-1 px-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Quantity Pricing -->
        <div class="bg-white rounded-xl border border-slate-200 p-6">
            <div class="flex items-center justify-between mb-1">
                <h2 class="font-bold text-slate-800">Quantity Pricing (Harga Grosir per Jumlah)</h2>
                <button type="button" onclick="addQtyRow()" class="px-2.5 py-1 rounded bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100">
                    + Tambah Tier
                </button>
            </div>
            <p class="text-xs text-slate-500 mb-4">Contoh: Beli minimal 10 pcs mendapatkan harga khusus lebih murah.</p>

            <div id="qty-rows" class="space-y-2.5">
                @php
                    $tiers = $isEdit ? $product->quantityPricings : collect([]);
                @endphp
                @forelse($tiers as $tier)
                    <div class="flex items-center gap-2 qty-row">
                        <input type="number" name="qty_min[]" value="{{ $tier->min_qty }}" placeholder="Min Qty" min="2"
                               class="w-24 px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                        <input type="number" step="0.01" name="qty_price[]" value="{{ $tier->price }}" placeholder="Harga Satuan"
                               class="flex-1 px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                        <select name="qty_level[]" class="w-32 px-2 py-2 rounded-lg border border-slate-300 text-xs">
                            <option value="">Semua Level</option>
                            @foreach($levels as $lvl)
                                <option value="{{ $lvl->id }}" {{ $tier->customer_level_id == $lvl->id ? 'selected' : '' }}>{{ $lvl->name }}</option>
                            @endforeach
                        </select>
                        <button type="button" onclick="this.closest('.qty-row').remove()" class="text-rose-600 px-2"><i class="bi bi-trash"></i></button>
                    </div>
                @empty
                    <div class="flex items-center gap-2 qty-row">
                        <input type="number" name="qty_min[]" placeholder="Min Qty" min="2"
                               class="w-24 px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                        <input type="number" step="0.01" name="qty_price[]" placeholder="Harga Satuan"
                               class="flex-1 px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                        <select name="qty_level[]" class="w-32 px-2 py-2 rounded-lg border border-slate-300 text-xs">
                            <option value="">Semua Level</option>
                            @foreach($levels as $lvl)
                                <option value="{{ $lvl->id }}">{{ $lvl->name }}</option>
                            @endforeach
                        </select>
                        <button type="button" onclick="this.closest('.qty-row').remove()" class="text-rose-600 px-2"><i class="bi bi-trash"></i></button>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium">Batal</a>
        <button type="submit" class="px-6 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
            Simpan Produk & Harga
        </button>
    </div>
</form>

<script>
const basePriceInput = document.getElementById('base-price-input');
const levelInputs = document.querySelectorAll('.price-level-input');
const defaultRatios = {
    retail: 1.0,
    warrior: 1.0,
    silver: 0.90,
    gold: 0.85,
    grosir: 0.80
};

// Simpan rasio awal masing-masing level terhadap Harga Retail Default
(function initPriceLevelRatios() {
    const initialBase = parseFloat(basePriceInput.value) || 0;
    levelInputs.forEach(input => {
        const code = input.dataset.levelCode;
        const currentVal = parseFloat(input.value);
        if (code === 'retail' || code === 'warrior') {
            input.dataset.ratio = '1';
        } else if (initialBase > 0 && !isNaN(currentVal) && currentVal > 0) {
            input.dataset.ratio = (currentVal / initialBase).toString();
        } else {
            input.dataset.ratio = (defaultRatios[code] ?? 1).toString();
        }
        input.dataset.manualEdited = 'false';

        input.addEventListener('input', function () {
            this.dataset.manualEdited = 'true';
            // Jika Retail diedit manual, samakan Warrior jika Warrior belum diedit manual
            if (code === 'retail') {
                const warriorInput = document.querySelector('.price-level-input[data-level-code="warrior"]');
                if (warriorInput && warriorInput.dataset.manualEdited !== 'true') {
                    warriorInput.value = this.value;
                }
            }
        });
    });
})();

function syncPriceLevelsFromBase(forceAll = false) {
    const newBase = parseFloat(basePriceInput.value);
    if (isNaN(newBase) || newBase < 0) return;

    levelInputs.forEach(input => {
        if (!forceAll && input.dataset.manualEdited === 'true') {
            return;
        }
        const code = input.dataset.levelCode;
        const ratio = parseFloat(input.dataset.ratio || '1');
        if (code === 'retail' || code === 'warrior') {
            input.value = Math.round(newBase);
        } else {
            input.value = Math.round(newBase * ratio);
        }
    });
}

function resetAutoPriceLevels() {
    levelInputs.forEach(input => {
        input.dataset.manualEdited = 'false';
    });
    syncPriceLevelsFromBase(true);
}

basePriceInput.addEventListener('input', function () {
    syncPriceLevelsFromBase(false);
});

function addQtyRow() {
    const container = document.getElementById('qty-rows');
    const html = `
        <div class="flex items-center gap-2 qty-row">
            <input type="number" name="qty_min[]" placeholder="Min Qty" min="2" class="w-24 px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
            <input type="number" step="0.01" name="qty_price[]" placeholder="Harga Satuan" class="flex-1 px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
            <select name="qty_level[]" class="w-32 px-2 py-2 rounded-lg border border-slate-300 text-xs">
                <option value="">Semua Level</option>
                @foreach($levels as $lvl)
                    <option value="{{ $lvl->id }}">{{ $lvl->name }}</option>
                @endforeach
            </select>
            <button type="button" onclick="this.closest('.qty-row').remove()" class="text-rose-600 px-2"><i class="bi bi-trash"></i></button>
        </div>`;
    container.insertAdjacentHTML('beforeend', html);
}
</script>
@endsection
