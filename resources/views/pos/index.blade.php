@extends('layouts.app')

@section('title', 'POS Kasir - ETHPOS')
@section('page-title', 'POS Kasir & Kalkulasi Promo Otomatis')

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
    <!-- Kiri: Katalog Produk & Info Promo -->
    <div class="xl:col-span-7 space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="flex flex-col sm:flex-row gap-3 mb-4">
                <div class="flex-1 relative">
                    <i class="bi bi-search absolute left-3 top-2.5 text-slate-400"></i>
                    <input type="text" id="product-search" placeholder="Cari produk, SKU, atau scan barcode..."
                           class="w-full pl-9 pr-3 py-2 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                </div>
            </div>

            <div id="product-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-3 max-h-[520px] overflow-y-auto pr-1">
                @foreach($products as $product)
                    <div data-search="{{ strtolower($product->name . ' ' . $product->sku . ' ' . $product->barcode) }}"
                         class="product-card p-3 rounded-xl border border-slate-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition flex flex-col justify-between">
                        <button type="button" onclick="addToCart({{ $product->id }}, 1)" class="text-left w-full flex-1 flex flex-col justify-between">
                            <div>
                                <div class="mb-2 h-24 w-full rounded-lg overflow-hidden bg-slate-100 border border-slate-100 flex items-center justify-center">
                                    @if($product->image_url)
                                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                    @else
                                        <i class="bi bi-box-seam text-2xl text-slate-300"></i>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[11px] font-mono text-slate-400">{{ $product->sku }}</span>
                                    <span class="text-[11px] px-1.5 py-0.5 rounded font-semibold {{ $product->stock <= $product->min_stock ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600' }}">
                                        Stok: {{ $product->stock }}
                                    </span>
                                </div>
                                <div class="font-bold text-slate-800 text-sm mt-1 leading-snug">{{ $product->name }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ $product->category }}</div>
                            </div>
                            <div class="mt-3 pt-2 border-t border-slate-100">
                                <div class="text-sm font-bold text-emerald-700">Rp {{ number_format($product->base_price, 0, ',', '.') }} / {{ $product->unit }}</div>
                                @if($product->quantityPricings->isNotEmpty())
                                    @php $firstTier = $product->quantityPricings->first(); @endphp
                                    <div class="text-[10px] text-amber-600 font-medium">
                                        {{ $firstTier->customerLevel ? $firstTier->customerLevel->name : 'Semua' }} &ge;{{ $firstTier->min_qty }}: Rp {{ number_format($firstTier->price, 0, ',', '.') }}
                                    </div>
                                @endif
                            </div>
                        </button>
                        @if(($product->pack_qty ?? 1) > 1)
                            <button type="button"
                                    onclick="addToCart({{ $product->id }}, {{ $product->pack_qty }})"
                                    class="grosir-pack-btn hidden mt-2 w-full py-1.5 px-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-[11px] font-bold transition">
                                +1 {{ ucfirst($product->pack_unit ?? 'dus') }} ({{ $product->pack_qty }} {{ $product->unit }})
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Promo Aktif Info -->
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs font-bold text-slate-600 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                <i class="bi bi-gift-fill text-amber-500"></i> Promo Buy X Get Y Aktif Hari Ini
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                @forelse($activePromos as $promo)
                    <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-xs">
                        <div class="font-bold text-amber-900">{{ $promo->name }}</div>
                        <div class="text-amber-700">
                            Beli {{ $promo->buy_qty }} {{ $promo->buyProduct->name }} &rarr; Gratis {{ $promo->get_qty }} {{ $promo->getProduct->name }}
                            @if($promo->customerLevel)
                                <span class="font-semibold">({{ $promo->customerLevel->name }})</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-xs text-slate-400">Tidak ada promo aktif.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Kanan: Keranjang & Checkout -->
    <div class="xl:col-span-5 space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 space-y-4">
            <!-- Pilih Customer -->
            <div>
                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Customer & Level Harga</label>
                <select id="customer-select" onchange="onCustomerChange()" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-medium focus:ring-2 focus:ring-emerald-500 outline-none">
                    @foreach($customers as $cust)
                        <option value="{{ $cust->id }}" data-level-code="{{ $cust->level->code }}">
                            {{ $cust->name }} — [Level: {{ $cust->level->name }}]
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Keranjang Items -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Keranjang Belanja</span>
                    <button type="button" onclick="clearCart()" class="text-xs text-rose-600 hover:underline">Kosongkan</button>
                </div>

                <div id="cart-items-container" class="space-y-2 max-h-[260px] overflow-y-auto pr-1">
                    <div class="text-center py-8 text-slate-400 text-sm border border-dashed border-slate-200 rounded-lg">
                        Klik produk di sebelah kiri untuk menambahkan ke keranjang.
                    </div>
                </div>
            </div>

            <!-- Barang Bonus Otomatis -->
            <div id="bonus-section" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200">
                <div class="text-xs font-bold text-amber-900 mb-1.5 flex items-center gap-1.5">
                    <i class="bi bi-stars"></i> Bonus Promo Buy X Get Y (Otomatis Mengurangi Stok)
                </div>
                <div id="bonus-items-container" class="space-y-1.5 text-xs"></div>
            </div>

            <!-- Promo Diskon & Cashback Otomatis -->
            <div id="promo-value-section" class="hidden p-3 rounded-xl bg-indigo-50 border border-indigo-200">
                <div class="text-xs font-bold text-indigo-900 mb-1.5 flex items-center gap-1.5">
                    <i class="bi bi-tag-fill"></i> Promo Diskon & Cashback Diterapkan
                </div>
                <div id="promo-value-container" class="space-y-1 text-xs"></div>
            </div>

            <!-- Error Stok -->
            <div id="stock-error-box" class="hidden p-3 rounded-lg bg-rose-50 border border-rose-300 text-rose-800 text-xs space-y-1"></div>

            <!-- Ringkasan Total -->
            <div class="pt-3 border-t border-slate-200 space-y-1.5 text-sm">
                <div class="flex justify-between text-slate-500">
                    <span>Subtotal (Harga Retail)</span>
                    <span id="summary-retail">Rp 0</span>
                </div>
                <div class="flex justify-between text-emerald-600 font-medium">
                    <span>Hemat (Level / Qty Pricing)</span>
                    <span id="summary-discount">- Rp 0</span>
                </div>
                <div id="summary-promo-discount-row" class="hidden flex justify-between text-indigo-600 font-medium">
                    <span>Diskon Promo</span>
                    <span id="summary-promo-discount">- Rp 0</span>
                </div>
                <div id="summary-cashback-row" class="hidden flex justify-between text-amber-700 font-medium">
                    <span>Cashback Didapat</span>
                    <span id="summary-cashback">Rp 0</span>
                </div>
                <div class="flex justify-between text-lg font-bold text-slate-900 pt-1 border-t border-slate-100">
                    <span>TOTAL BAYAR</span>
                    <span id="summary-total">Rp 0</span>
                </div>
            </div>

            <!-- Pembayaran -->
            <div class="pt-3 border-t border-slate-200 space-y-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1.5">Metode Pembayaran</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="cash" checked onchange="togglePaymentMethod()" class="peer hidden">
                            <div class="p-2.5 rounded-lg border border-slate-300 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 text-center text-sm font-semibold">
                                <i class="bi bi-cash-coin mr-1"></i> Tunai
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="payment_method" value="transfer" onchange="togglePaymentMethod()" class="peer hidden">
                            <div class="p-2.5 rounded-lg border border-slate-300 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 text-center text-sm font-semibold">
                                <i class="bi bi-bank mr-1"></i> Transfer
                            </div>
                        </label>
                    </div>
                </div>

                <div id="cash-payment-fields" class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-xs font-semibold text-slate-600">Uang Diterima</label>
                        <button type="button" onclick="setExactCash()" class="text-xs text-emerald-600 font-semibold hover:underline">Uang Pas</button>
                    </div>
                    <input type="number" id="paid-amount" oninput="updateChange()" placeholder="Masukkan nominal tunai"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm font-bold">
                    <div class="flex justify-between text-sm font-semibold">
                        <span class="text-slate-600">Kembalian</span>
                        <span id="change-amount" class="text-emerald-700">Rp 0</span>
                    </div>
                </div>

                <div id="transfer-payment-fields" class="hidden space-y-2">
                    <label class="block text-xs font-semibold text-slate-600">Referensi / Bank Transfer</label>
                    <input type="text" id="payment-reference" placeholder="Contoh: BCA - Ref #123456"
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                </div>

                <button type="button" id="checkout-btn" onclick="submitCheckout()" disabled
                        class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-bold text-sm transition">
                    <i class="bi bi-check2-circle mr-1"></i> Proses Checkout & Simpan Transaksi
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Sukses Transaksi -->
<div id="success-modal" class="fixed inset-0 bg-slate-900/60 hidden items-center justify-center p-4 z-50">
    <div class="bg-white rounded-2xl max-w-sm w-full p-6 text-center space-y-4 shadow-2xl">
        <div class="w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto text-3xl">
            <i class="bi bi-check-lg"></i>
        </div>
        <div>
            <h3 class="text-lg font-bold text-slate-800">Transaksi Berhasil!</h3>
            <p class="text-sm text-slate-500 mt-1" id="modal-invoice-text"></p>
        </div>
        <div class="flex flex-col gap-2">
            <a id="modal-receipt-link" href="#" target="_blank" class="w-full py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm">
                <i class="bi bi-printer mr-1"></i> Cetak Struk
            </a>
            <button type="button" onclick="resetAfterSuccess()" class="w-full py-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm">
                Transaksi Baru
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
let cart = []; // [{ product_id, qty }]
let latestCalc = null;

function formatRp(num) {
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
}

document.getElementById('product-search').addEventListener('input', function () {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('.product-card').forEach(card => {
        const match = card.dataset.search.includes(q);
        card.style.display = match ? '' : 'none';
    });
});

function isGrosirSelected() {
    const sel = document.getElementById('customer-select');
    const opt = sel.options[sel.selectedIndex];
    return opt && opt.dataset.levelCode === 'grosir';
}

function toggleGrosirButtons() {
    const show = isGrosirSelected();
    document.querySelectorAll('.grosir-pack-btn').forEach(btn => {
        btn.classList.toggle('hidden', !show);
    });
}

function onCustomerChange() {
    toggleGrosirButtons();
    recalculateCart();
}

function addToCart(productId, qtyToAdd = 1) {
    const existing = cart.find(i => i.product_id === productId);
    if (existing) {
        existing.qty += qtyToAdd;
    } else {
        cart.push({ product_id: productId, qty: qtyToAdd });
    }
    recalculateCart();
}

function updateQty(productId, delta) {
    const item = cart.find(i => i.product_id === productId);
    if (!item) return;
    item.qty += delta;
    if (item.qty <= 0) {
        cart = cart.filter(i => i.product_id !== productId);
    }
    recalculateCart();
}

function setQty(productId, val) {
    const qty = parseInt(val, 10);
    if (isNaN(qty) || qty <= 0) {
        cart = cart.filter(i => i.product_id !== productId);
    } else {
        const item = cart.find(i => i.product_id === productId);
        if (item) item.qty = qty;
    }
    recalculateCart();
}

function clearCart() {
    cart = [];
    recalculateCart();
}

async function recalculateCart() {
    const customerId = document.getElementById('customer-select').value;
    const response = await fetch('{{ route("pos.calculate") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            customer_id: customerId,
            items: cart
        })
    });

    const data = await response.json();
    latestCalc = data;
    renderCart(data);
}

function renderCart(data) {
    const container = document.getElementById('cart-items-container');
    const bonusSection = document.getElementById('bonus-section');
    const bonusContainer = document.getElementById('bonus-items-container');
    const promoValueSection = document.getElementById('promo-value-section');
    const promoValueContainer = document.getElementById('promo-value-container');
    const stockErrorBox = document.getElementById('stock-error-box');
    const checkoutBtn = document.getElementById('checkout-btn');

    if (!data.items || data.items.length === 0) {
        container.innerHTML = `<div class="text-center py-8 text-slate-400 text-sm border border-dashed border-slate-200 rounded-lg">Klik produk di sebelah kiri untuk menambahkan ke keranjang.</div>`;
        bonusSection.classList.add('hidden');
        promoValueSection.classList.add('hidden');
        stockErrorBox.classList.add('hidden');
        document.getElementById('summary-retail').textContent = 'Rp 0';
        document.getElementById('summary-discount').textContent = '- Rp 0';
        document.getElementById('summary-promo-discount-row').classList.add('hidden');
        document.getElementById('summary-cashback-row').classList.add('hidden');
        document.getElementById('summary-total').textContent = 'Rp 0';
        checkoutBtn.disabled = true;
        updateChange();
        return;
    }

    const isGrosir = isGrosirSelected();
    container.innerHTML = data.items.map(item => `
        <div class="p-2.5 rounded-lg border border-slate-200 bg-slate-50/70">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="font-bold text-slate-800 text-sm">${item.name}</div>
                    <div class="text-[11px] text-emerald-700 font-medium">
                        ${item.price_note}
                        ${item.savings > 0 ? `<span class="ml-1 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">Hemat ${formatRp(item.savings)}</span>` : ''}
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        ${item.unit_price < item.base_price ? `<span class="line-through text-slate-400 mr-1">${formatRp(item.base_price)}</span>` : ''}
                        <strong>${formatRp(item.unit_price)}</strong> / ${item.unit}
                    </div>
                </div>
                <div class="text-right">
                    <div class="font-bold text-slate-900 text-sm">${formatRp(item.subtotal)}</div>
                    <div class="flex items-center gap-1 mt-1.5 justify-end">
                        <button type="button" onclick="updateQty(${item.product_id}, -1)" class="w-6 h-6 rounded bg-white border border-slate-300 font-bold text-xs hover:bg-slate-100">-</button>
                        <input type="number" min="1" value="${item.qty}" onchange="setQty(${item.product_id}, this.value)"
                               class="w-12 text-center py-0.5 rounded border border-slate-300 text-xs font-bold">
                        <button type="button" onclick="updateQty(${item.product_id}, 1)" class="w-6 h-6 rounded bg-white border border-slate-300 font-bold text-xs hover:bg-slate-100">+</button>
                        ${isGrosir && item.pack_qty > 1 ? `<button type="button" onclick="updateQty(${item.product_id}, ${item.pack_qty})" class="px-2 h-6 rounded bg-sky-600 hover:bg-sky-700 text-white font-bold text-[11px]">+1 ${item.pack_unit}</button>` : ''}
                    </div>
                </div>
            </div>
        </div>
    `).join('');

    if (data.bonuses && data.bonuses.length > 0) {
        bonusSection.classList.remove('hidden');
        bonusContainer.innerHTML = data.bonuses.map(b => `
            <div class="flex items-center justify-between bg-white px-2.5 py-1.5 rounded border border-amber-200">
                <div>
                    <span class="font-bold text-amber-900">${b.bonus_product_name}</span>
                    <span class="text-amber-700 text-[11px] block">${b.promotion_name}</span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 font-bold">+${b.bonus_qty} ${b.bonus_unit} GRATIS</span>
            </div>
        `).join('');
    } else {
        bonusSection.classList.add('hidden');
    }

    if (data.applied_promos && data.applied_promos.length > 0) {
        promoValueSection.classList.remove('hidden');
        promoValueContainer.innerHTML = data.applied_promos.map(p => {
            const isCashback = p.promo_type === 'cashback';
            const badgeClass = isCashback ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-800';
            const label = isCashback ? 'Cashback' : 'Diskon';
            return `
                <div class="flex items-center justify-between bg-white px-2.5 py-1.5 rounded border border-indigo-200">
                    <div>
                        <span class="font-bold text-slate-800">${p.promotion_name}</span>
                        ${p.target_product_name ? `<span class="text-[11px] text-slate-500 block">Produk: ${p.target_product_name}</span>` : ''}
                    </div>
                    <span class="px-2 py-0.5 rounded-full ${badgeClass} font-bold">${label} ${formatRp(p.amount)}</span>
                </div>
            `;
        }).join('');
    } else {
        promoValueSection.classList.add('hidden');
    }

    if (!data.stock_valid && data.stock_errors.length > 0) {
        stockErrorBox.classList.remove('hidden');
        stockErrorBox.innerHTML = data.stock_errors.map(e => `<div><i class="bi bi-exclamation-octagon-fill mr-1"></i> ${e.message}</div>`).join('');
    } else {
        stockErrorBox.classList.add('hidden');
    }

    document.getElementById('summary-retail').textContent = formatRp(data.summary.subtotal_retail);
    document.getElementById('summary-discount').textContent = '- ' + formatRp(data.summary.level_qty_discount ?? data.summary.discount_amount);

    const promoDisc = data.summary.promo_discount_amount || 0;
    const promoDiscRow = document.getElementById('summary-promo-discount-row');
    promoDiscRow.classList.toggle('hidden', promoDisc <= 0);
    document.getElementById('summary-promo-discount').textContent = '- ' + formatRp(promoDisc);

    const cashback = data.summary.cashback_amount || 0;
    const cashbackRow = document.getElementById('summary-cashback-row');
    cashbackRow.classList.toggle('hidden', cashback <= 0);
    document.getElementById('summary-cashback').textContent = formatRp(cashback);

    document.getElementById('summary-total').textContent = formatRp(data.summary.total_amount);

    checkoutBtn.disabled = !data.stock_valid;
    updateChange();
}

function togglePaymentMethod() {
    const method = document.querySelector('input[name="payment_method"]:checked').value;
    document.getElementById('cash-payment-fields').classList.toggle('hidden', method !== 'cash');
    document.getElementById('transfer-payment-fields').classList.toggle('hidden', method !== 'transfer');
}

function setExactCash() {
    if (!latestCalc) return;
    document.getElementById('paid-amount').value = Math.round(latestCalc.summary.total_amount);
    updateChange();
}

function updateChange() {
    const total = latestCalc ? latestCalc.summary.total_amount : 0;
    const paid = parseFloat(document.getElementById('paid-amount').value || 0);
    const change = Math.max(0, paid - total);
    document.getElementById('change-amount').textContent = formatRp(change);
}

async function submitCheckout() {
    if (!latestCalc || cart.length === 0) return;

    const method = document.querySelector('input[name="payment_method"]:checked').value;
    const paidAmount = parseFloat(document.getElementById('paid-amount').value || 0);
    const paymentRef = document.getElementById('payment-reference').value;

    if (method === 'cash' && paidAmount < latestCalc.summary.total_amount) {
        alert('Uang tunai yang diterima kurang dari total pembayaran!');
        return;
    }

    const btn = document.getElementById('checkout-btn');
    btn.disabled = true;
    btn.innerHTML = 'Memproses...';

    try {
        const res = await fetch('{{ route("pos.checkout") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                customer_id: document.getElementById('customer-select').value,
                payment_method: method,
                paid_amount: paidAmount,
                payment_reference: paymentRef,
                items: cart
            })
        });

        const data = await res.json();
        if (!res.ok) {
            const msg = data.message || 'Gagal memproses transaksi.';
            alert(msg);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check2-circle mr-1"></i> Proses Checkout & Simpan Transaksi';
            return;
        }

        document.getElementById('modal-invoice-text').textContent = 'No. Invoice: ' + data.invoice_number;
        document.getElementById('modal-receipt-link').href = data.receipt_url;
        document.getElementById('success-modal').classList.remove('hidden');
        document.getElementById('success-modal').classList.add('flex');
    } catch (err) {
        alert('Terjadi kesalahan jaringan.');
    } finally {
        btn.innerHTML = '<i class="bi bi-check2-circle mr-1"></i> Proses Checkout & Simpan Transaksi';
    }
}

function resetAfterSuccess() {
    window.location.reload();
}

toggleGrosirButtons();
</script>
@endpush
