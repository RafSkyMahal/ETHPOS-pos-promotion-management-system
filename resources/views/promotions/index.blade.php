@extends('layouts.app')

@section('title', 'Manajemen Promo - ETHPOS')
@section('page-title', 'Manajemen Promo (Buy X Get Y, Diskon & Cashback)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    @if(auth()->user()->isKepalaGudang())
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="font-bold text-slate-800 mb-1">Buat Promo Baru</h2>
        <p class="text-xs text-slate-500 mb-4">Pilih jenis promo: Buy X Get Y (bonus barang), Diskon potongan harga, atau Cashback.</p>

        <form action="{{ route('promotions.store') }}" method="POST" class="space-y-3" id="create-promo-form">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Promo *</label>
                <select name="promo_type" id="create-promo-type" required
                        onchange="togglePromoFormSections('create', this.value)"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-medium bg-white">
                    <option value="buy_x_get_y">Buy X Get Y (Bonus Produk)</option>
                    <option value="discount">Diskon (Potongan Harga)</option>
                    <option value="cashback">Cashback</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Promo *</label>
                <input type="text" name="name" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" placeholder="Contoh: Diskon Akhir Pekan 10% / Beli 5 Gratis 1">
            </div>

            <!-- Section: Buy X Get Y -->
            <div id="create-bxg-section" class="space-y-3">
                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Beli Produk (X) *</label>
                        <select name="buy_product_id" required class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Min Qty *</label>
                        <input type="number" name="buy_qty" value="5" min="1" required class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Gratis Produk (Y) *</label>
                        <select name="get_product_id" required class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Qty Bonus *</label>
                        <input type="number" name="get_qty" value="1" min="1" required class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                    </div>
                </div>
            </div>

            <!-- Section: Diskon / Cashback -->
            <div id="create-value-section" class="space-y-3 hidden">
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tipe Nilai *</label>
                        <select name="discount_type" id="create-discount-type" required
                                onchange="toggleMaxDiscountField('create')"
                                class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                            <option value="percentage">Persentase (%)</option>
                            <option value="fixed">Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nilai Promo *</label>
                        <input type="number" name="discount_value" id="create-discount-value" step="0.01" min="0.01" required
                               class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm" placeholder="10 atau 5000">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div id="create-max-discount-wrap">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Maks Potongan (Rp)</label>
                        <input type="number" name="max_discount" step="100" min="0"
                               class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm" placeholder="Opsional">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Min Belanja (Rp)</label>
                        <input type="number" name="min_purchase" step="100" min="0"
                               class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm" placeholder="Opsional">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Target Produk</label>
                        <select name="buy_product_id" id="create-value-product"
                                onchange="toggleTargetQtyField('create')"
                                class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                            <option value="">Semua Produk / Total Belanja</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Min Qty</label>
                        <input type="number" name="buy_qty" id="create-value-qty" value="1" min="1"
                               class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Khusus Level Customer</label>
                <select name="customer_level_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                    <option value="">Semua Level Customer</option>
                    @foreach($levels as $lvl)
                        <option value="{{ $lvl->id }}">{{ $lvl->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Mulai *</label>
                    <input type="date" name="start_date" value="{{ now()->format('Y-m-d') }}" required class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Berakhir *</label>
                    <input type="date" name="end_date" value="{{ now()->addDays(30)->format('Y-m-d') }}" required class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Prioritas (Angka lebih besar = lebih prioritas)</label>
                <input type="number" name="priority" value="10" min="1" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>

            <div class="space-y-1.5 pt-1 text-xs">
                <label id="create-multiple-wrap" class="flex items-center gap-2">
                    <input type="checkbox" name="is_multiple" value="1" checked class="rounded"> Berlaku Kelipatan (Beli 10 dapat 2)
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="stackable_with_qty_pricing" value="1" checked class="rounded"> Boleh Digabung dengan Quantity Pricing
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded"> Promo Aktif
                </label>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                Simpan Promo
            </button>
        </form>
    </div>
    @endif

    <div class="{{ auth()->user()->isKepalaGudang() ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-800 mb-4">Daftar Promo Aktif & Terjadwal</h2>
        <div class="space-y-3">
            @forelse($promotions as $promo)
                @php
                    $isCurrentlyValid = $promo->isValidOn(now()->format('Y-m-d'));
                    $typeBadgeClass = match($promo->promo_type) {
                        'discount' => 'bg-indigo-100 text-indigo-700',
                        'cashback' => 'bg-amber-100 text-amber-800',
                        default => 'bg-teal-100 text-teal-700',
                    };
                @endphp
                <div class="p-4 rounded-xl border {{ $isCurrentlyValid ? 'border-emerald-200 bg-emerald-50/40' : 'border-slate-200 bg-slate-50' }}">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $typeBadgeClass }}">
                                    {{ $promo->promoTypeLabel() }}
                                </span>
                                <span class="font-bold text-slate-800">{{ $promo->name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $isCurrentlyValid ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $isCurrentlyValid ? 'Aktif' : 'Nonaktif / Kadaluarsa' }}
                                </span>
                            </div>

                            <div class="text-sm text-slate-700 mt-1">
                                @if($promo->promo_type === 'buy_x_get_y')
                                    Beli <strong>{{ $promo->buy_qty }} {{ $promo->buyProduct?->unit }} {{ $promo->buyProduct?->name }}</strong>
                                    &rarr; Gratis <strong class="text-emerald-700">{{ $promo->get_qty }} {{ $promo->getProduct?->unit }} {{ $promo->getProduct?->name }}</strong>
                                @else
                                    @php
                                        $valueLabel = $promo->discount_type === 'percentage'
                                            ? rtrim(rtrim(number_format((float)$promo->discount_value, 2, '.', ''), '0'), '.') . '%'
                                            : 'Rp ' . number_format((float)$promo->discount_value, 0, ',', '.');
                                    @endphp
                                    {{ $promo->promoTypeLabel() }}
                                    <strong class="{{ $promo->promo_type === 'cashback' ? 'text-amber-700' : 'text-indigo-700' }}">{{ $valueLabel }}</strong>
                                    @if($promo->discount_type === 'percentage' && $promo->max_discount)
                                        <span class="text-xs text-slate-500">(Maks Rp {{ number_format((float)$promo->max_discount, 0, ',', '.') }})</span>
                                    @endif
                                    &bull;
                                    @if($promo->buyProduct)
                                        Produk: <strong>{{ $promo->buyProduct->name }}</strong> (Min {{ $promo->buy_qty ?? 1 }} {{ $promo->buyProduct->unit }})
                                    @else
                                        Berlaku untuk <strong>Total Belanja</strong>
                                    @endif
                                    @if($promo->min_purchase)
                                        &bull; Min. Belanja <strong>Rp {{ number_format((float)$promo->min_purchase, 0, ',', '.') }}</strong>
                                    @endif
                                @endif
                            </div>

                            <div class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-500 mt-1.5">
                                <span>Periode: {{ $promo->start_date->format('d M Y') }} - {{ $promo->end_date->format('d M Y') }}</span>
                                <span>Level: {{ $promo->customerLevel ? $promo->customerLevel->name : 'Semua Level' }}</span>
                                @if($promo->promo_type === 'buy_x_get_y')
                                    <span>Kelipatan: {{ $promo->is_multiple ? 'Ya' : 'Tidak' }}</span>
                                @endif
                                <span>Gabung Qty Price: {{ $promo->stackable_with_qty_pricing ? 'Ya' : 'Tidak' }}</span>
                                <span>Prioritas: {{ $promo->priority }}</span>
                            </div>
                        </div>
                        @if(auth()->user()->isKepalaGudang())
                            <div class="flex items-center gap-2 shrink-0">
                                @php
                                    $promoPayload = [
                                        'id' => $promo->id,
                                        'name' => $promo->name,
                                        'promo_type' => $promo->promo_type,
                                        'buy_product_id' => $promo->buy_product_id,
                                        'buy_qty' => $promo->buy_qty,
                                        'get_product_id' => $promo->get_product_id,
                                        'get_qty' => $promo->get_qty,
                                        'discount_type' => $promo->discount_type ?? 'percentage',
                                        'discount_value' => $promo->discount_value,
                                        'max_discount' => $promo->max_discount,
                                        'min_purchase' => $promo->min_purchase,
                                        'customer_level_id' => $promo->customer_level_id,
                                        'start_date' => $promo->start_date->format('Y-m-d'),
                                        'end_date' => $promo->end_date->format('Y-m-d'),
                                        'is_multiple' => (bool) $promo->is_multiple,
                                        'stackable_with_qty_pricing' => (bool) $promo->stackable_with_qty_pricing,
                                        'priority' => $promo->priority,
                                        'is_active' => (bool) $promo->is_active,
                                        'action_url' => route('promotions.update', $promo),
                                    ];
                                @endphp
                                <button type="button"
                                        data-promo="{{ json_encode($promoPayload) }}"
                                        onclick="openEditPromoModal(this)"
                                        class="px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                                <form action="{{ route('promotions.destroy', $promo) }}" method="POST" onsubmit="return confirm('Hapus promo ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-8 text-slate-400 text-sm">Belum ada promo yang dibuat.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $promotions->links() }}</div>
    </div>
</div>

@if(auth()->user()->isKepalaGudang())
<!-- Modal Edit Promo -->
<div id="edit-promo-modal" class="fixed inset-0 bg-slate-900/60 hidden items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-slate-800">Edit Promo</h3>
            <button type="button" onclick="closeEditPromoModal()" class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
        </div>

        <form id="edit-promo-form" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Jenis Promo *</label>
                <select name="promo_type" id="edit-promo-type" required
                        onchange="togglePromoFormSections('edit', this.value)"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-medium bg-white">
                    <option value="buy_x_get_y">Buy X Get Y (Bonus Produk)</option>
                    <option value="discount">Diskon (Potongan Harga)</option>
                    <option value="cashback">Cashback</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Promo *</label>
                <input type="text" name="name" id="edit-name" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>

            <!-- Section: Buy X Get Y -->
            <div id="edit-bxg-section" class="space-y-3">
                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Beli Produk (X) *</label>
                        <select name="buy_product_id" id="edit-buy-product" required class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Min Qty *</label>
                        <input type="number" name="buy_qty" id="edit-buy-qty" min="1" required class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Gratis Produk (Y) *</label>
                        <select name="get_product_id" id="edit-get-product" required class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Qty Bonus *</label>
                        <input type="number" name="get_qty" id="edit-get-qty" min="1" required class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                    </div>
                </div>
            </div>

            <!-- Section: Diskon / Cashback -->
            <div id="edit-value-section" class="space-y-3 hidden">
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tipe Nilai *</label>
                        <select name="discount_type" id="edit-discount-type" required
                                onchange="toggleMaxDiscountField('edit')"
                                class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                            <option value="percentage">Persentase (%)</option>
                            <option value="fixed">Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nilai Promo *</label>
                        <input type="number" name="discount_value" id="edit-discount-value" step="0.01" min="0.01" required
                               class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div id="edit-max-discount-wrap">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Maks Potongan (Rp)</label>
                        <input type="number" name="max_discount" id="edit-max-discount" step="100" min="0"
                               class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm" placeholder="Opsional">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Min Belanja (Rp)</label>
                        <input type="number" name="min_purchase" id="edit-min-purchase" step="100" min="0"
                               class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm" placeholder="Opsional">
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Target Produk</label>
                        <select name="buy_product_id" id="edit-value-product"
                                onchange="toggleTargetQtyField('edit')"
                                class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                            <option value="">Semua Produk / Total Belanja</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Min Qty</label>
                        <input type="number" name="buy_qty" id="edit-value-qty" value="1" min="1"
                               class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Khusus Level Customer</label>
                <select name="customer_level_id" id="edit-customer-level" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                    <option value="">Semua Level Customer</option>
                    @foreach($levels as $lvl)
                        <option value="{{ $lvl->id }}">{{ $lvl->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Mulai *</label>
                    <input type="date" name="start_date" id="edit-start-date" required class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tanggal Berakhir *</label>
                    <input type="date" name="end_date" id="edit-end-date" required class="w-full px-2.5 py-2 rounded-lg border border-slate-300 text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Prioritas</label>
                <input type="number" name="priority" id="edit-priority" min="1" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>

            <div class="space-y-1.5 pt-1 text-xs">
                <label id="edit-multiple-wrap" class="flex items-center gap-2">
                    <input type="checkbox" name="is_multiple" id="edit-is-multiple" value="1" class="rounded"> Berlaku Kelipatan (Beli 10 dapat 2)
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="stackable_with_qty_pricing" id="edit-stackable" value="1" class="rounded"> Boleh Digabung dengan Quantity Pricing
                </label>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" id="edit-is-active" value="1" class="rounded"> Promo Aktif
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-3">
                <button type="button" onclick="closeEditPromoModal()" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
function setSectionDisabled(sectionEl, disabled) {
    sectionEl.querySelectorAll('input, select, textarea').forEach(el => {
        el.disabled = disabled;
    });
}

function togglePromoFormSections(prefix, promoType) {
    const bxgSection = document.getElementById(prefix + '-bxg-section');
    const valueSection = document.getElementById(prefix + '-value-section');
    const multipleWrap = document.getElementById(prefix + '-multiple-wrap');
    const isBxg = promoType === 'buy_x_get_y';

    bxgSection.classList.toggle('hidden', !isBxg);
    valueSection.classList.toggle('hidden', isBxg);
    multipleWrap.classList.toggle('hidden', !isBxg);

    setSectionDisabled(bxgSection, !isBxg);
    setSectionDisabled(valueSection, isBxg);

    if (!isBxg) {
        toggleMaxDiscountField(prefix);
        toggleTargetQtyField(prefix);
    }
}

function toggleMaxDiscountField(prefix) {
    const discountType = document.getElementById(prefix + '-discount-type').value;
    const maxWrap = document.getElementById(prefix + '-max-discount-wrap');
    const isPercentage = discountType === 'percentage';
    maxWrap.classList.toggle('opacity-50', !isPercentage);
    maxWrap.querySelector('input').disabled = !isPercentage;
    if (!isPercentage) {
        maxWrap.querySelector('input').value = '';
    }
}

function toggleTargetQtyField(prefix) {
    const productVal = document.getElementById(prefix + '-value-product').value;
    const qtyInput = document.getElementById(prefix + '-value-qty');
    qtyInput.disabled = !productVal;
    if (!productVal) {
        qtyInput.value = 1;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const createType = document.getElementById('create-promo-type');
    if (createType) {
        togglePromoFormSections('create', createType.value);
    }
});

function openEditPromoModal(btn) {
    const promo = JSON.parse(btn.dataset.promo);
    const promoType = promo.promo_type || 'buy_x_get_y';

    document.getElementById('edit-promo-form').action = promo.action_url;
    document.getElementById('edit-promo-type').value = promoType;
    document.getElementById('edit-name').value = promo.name;

    if (promo.buy_product_id) {
        document.getElementById('edit-buy-product').value = promo.buy_product_id;
    }
    document.getElementById('edit-buy-qty').value = promo.buy_qty ?? 1;
    if (promo.get_product_id) {
        document.getElementById('edit-get-product').value = promo.get_product_id;
    }
    document.getElementById('edit-get-qty').value = promo.get_qty ?? 1;

    document.getElementById('edit-discount-type').value = promo.discount_type || 'percentage';
    document.getElementById('edit-discount-value').value = promo.discount_value ?? '';
    document.getElementById('edit-max-discount').value = promo.max_discount ?? '';
    document.getElementById('edit-min-purchase').value = promo.min_purchase ?? '';
    document.getElementById('edit-value-product').value = promo.buy_product_id ?? '';
    document.getElementById('edit-value-qty').value = promo.buy_qty ?? 1;

    document.getElementById('edit-customer-level').value = promo.customer_level_id ?? '';
    document.getElementById('edit-start-date').value = promo.start_date;
    document.getElementById('edit-end-date').value = promo.end_date;
    document.getElementById('edit-priority').value = promo.priority;
    document.getElementById('edit-is-multiple').checked = Boolean(promo.is_multiple);
    document.getElementById('edit-stackable').checked = Boolean(promo.stackable_with_qty_pricing);
    document.getElementById('edit-is-active').checked = Boolean(promo.is_active);

    togglePromoFormSections('edit', promoType);

    const modal = document.getElementById('edit-promo-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeEditPromoModal() {
    const modal = document.getElementById('edit-promo-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
@endpush
@endif
@endsection
