@extends('layouts.app')

@section('title', 'Proses Retur ' . $sale->invoice_number . ' - ETHPOS')
@section('page-title', 'Proses Retur: ' . $sale->invoice_number)

@section('content')
<form action="{{ route('returns.store', $sale) }}" method="POST" class="space-y-6">
    @csrf

    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex flex-wrap justify-between gap-4 pb-4 border-b border-slate-200 text-sm">
            <div>
                <div class="text-xs text-slate-500">Invoice Asal</div>
                <div class="font-mono font-bold">{{ $sale->invoice_number }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Customer & Level</div>
                <div class="font-semibold">{{ $sale->customer->name }} ({{ $sale->customer_level_name }})</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Tanggal Transaksi</div>
                <div>{{ $sale->sold_at->format('d M Y H:i') }}</div>
            </div>
        </div>

        <h3 class="font-bold text-slate-800 mt-4 mb-2">Barang Dibeli pada Transaksi Asal</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-500 border-b border-slate-200">
                        <th class="pb-2">Produk</th>
                        <th class="pb-2">Harga Satuan</th>
                        <th class="pb-2">Qty Beli</th>
                        <th class="pb-2">Sudah Diretur</th>
                        <th class="pb-2">Sisa Bisa Retur</th>
                        <th class="pb-2 w-32">Qty Retur Sekarang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($sale->items as $item)
                        <tr>
                            <td class="py-2.5 font-semibold">{{ $item->product_name }}</td>
                            <td class="py-2.5">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                            <td class="py-2.5">{{ $item->qty }} {{ $item->unit }}</td>
                            <td class="py-2.5">{{ $item->returned_qty }} {{ $item->unit }}</td>
                            <td class="py-2.5 font-bold text-emerald-700">{{ $item->returnable_qty }} {{ $item->unit }}</td>
                            <td class="py-2.5">
                                <input type="number" name="items[{{ $item->id }}]" value="0" min="0" max="{{ $item->returnable_qty }}"
                                       onchange="previewReturn()" oninput="previewReturn()"
                                       data-item-id="{{ $item->id }}"
                                       class="return-qty-input w-24 px-2.5 py-1.5 rounded-lg border border-slate-300 text-sm font-bold">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($sale->bonuses->isNotEmpty())
            <div class="mt-5 p-4 rounded-xl bg-amber-50 border border-amber-200">
                <div class="font-bold text-amber-900 text-sm mb-2">Barang Bonus Promo pada Transaksi Ini:</div>
                <ul class="list-disc list-inside text-xs text-amber-800 space-y-1">
                    @foreach($sale->bonuses as $b)
                        <li>
                            <strong>{{ $b->bonus_product_name }}</strong>: {{ $b->bonus_qty }} {{ $b->bonus_unit }}
                            (Promo: {{ $b->promotion_name }} &mdash; Sudah diretur: {{ $b->returned_bonus_qty }})
                        </li>
                    @endforeach
                </ul>
                <div class="mt-3 pt-3 border-t border-amber-200">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-amber-900 cursor-pointer">
                        <input type="hidden" name="return_bonus_physically" value="0">
                        <input type="checkbox" name="return_bonus_physically" id="return-bonus-check" value="1" checked onchange="previewReturn()" class="rounded">
                        Pembeli mengembalikan fisik barang bonus yang tidak lagi memenuhi syarat promo (jika tidak dicentang, nilai bonus memotong refund)
                    </label>
                </div>
            </div>
        @endif
    </div>

    <!-- Preview Kalkulasi Retur & Bonus -->
    <div id="return-preview-box" class="bg-white rounded-xl border border-slate-200 p-5 hidden">
        <h3 class="font-bold text-slate-800 mb-3">Ringkasan Kalkulasi Retur & Penyesuaian Bonus</h3>
        <div id="bonus-adjustment-list" class="mb-3 space-y-1.5 text-xs"></div>
        <div class="space-y-1 text-sm max-w-sm">
            <div class="flex justify-between"><span>Nilai Barang Diretur:</span><span id="prev-gross">Rp 0</span></div>
            <div class="flex justify-between text-rose-600"><span>Potongan Bonus Tidak Kembali:</span><span id="prev-penalty">Rp 0</span></div>
            <div id="prev-refund-row" class="flex justify-between font-bold text-base pt-1 border-t border-slate-200"><span>Total Refund ke Pembeli:</span><span id="prev-refund" class="text-emerald-700">Rp 0</span></div>
            <div id="prev-due-row" class="hidden flex justify-between font-bold text-base pt-1 border-t border-slate-200 text-amber-700"><span>Selisih Dibayar Pembeli:</span><span id="prev-customer-due">Rp 0</span></div>
        </div>
        <div id="prev-due-note" class="hidden mt-2 p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800">
            Nilai potongan bonus lebih besar dari nilai barang yang diretur, sehingga pembeli tidak menerima refund dan wajib membayar selisihnya ke kasir.
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Alasan Retur *</label>
            <input type="text" name="reason" required placeholder="Contoh: Barang rusak / salah beli / batal sebagian"
                   class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Metode Pengembalian Dana (Refund) *</label>
            <select name="refund_method" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="cash" {{ $sale->payment_method === 'cash' ? 'selected' : '' }}>Tunai (Cash)</option>
                <option value="transfer" {{ $sale->payment_method === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
            </select>
        </div>
    </div>

    <div class="flex justify-end gap-3">
        <a href="{{ route('returns.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-medium">Batal</a>
        <button type="submit" class="px-6 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold">
            Ajukan Retur (Menunggu Persetujuan Kepala Gudang)
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function formatRp(n) {
    return 'Rp ' + Math.round(n).toLocaleString('id-ID');
}

async function previewReturn() {
    const items = {};
    document.querySelectorAll('.return-qty-input').forEach(el => {
        items[el.dataset.itemId] = parseInt(el.value || 0, 10);
    });

    const bonusCheck = document.getElementById('return-bonus-check');
    const returnPhysically = bonusCheck ? bonusCheck.checked : true;

    const res = await fetch('{{ route("returns.preview", $sale) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            items: items,
            return_bonus_physically: returnPhysically
        })
    });

    const data = await res.json();
    const box = document.getElementById('return-preview-box');
    const adjList = document.getElementById('bonus-adjustment-list');

    if (data.paid_lines && data.paid_lines.length > 0) {
        box.classList.remove('hidden');
    } else {
        box.classList.add('hidden');
        return;
    }

    if (data.bonus_adjustments && data.bonus_adjustments.length > 0) {
        adjList.innerHTML = data.bonus_adjustments.map(a => `
            <div class="p-2.5 rounded bg-amber-50 border border-amber-200 text-amber-900">
                <strong>Penyesuaian Bonus (${a.promotion_name}):</strong>
                Karena jumlah pembelian berkurang, <strong>${a.qty_to_return} ${a.bonus_unit} ${a.bonus_product_name}</strong>
                ${a.returned_physically ? 'akan dikembalikan ke stok gudang.' : 'tidak dikembalikan fisik (memotong refund sebesar ' + formatRp(a.penalty_if_not_returned) + ').'}
            </div>
        `).join('');
    } else {
        adjList.innerHTML = '';
    }

    document.getElementById('prev-gross').textContent = formatRp(data.gross_return_amount);
    document.getElementById('prev-penalty').textContent = formatRp(data.bonus_penalty_amount);
    document.getElementById('prev-refund').textContent = formatRp(data.refund_amount);

    const customerDue = Number(data.customer_due_amount || 0);
    const refundRow = document.getElementById('prev-refund-row');
    const dueRow = document.getElementById('prev-due-row');
    const dueNote = document.getElementById('prev-due-note');

    if (customerDue > 0) {
        document.getElementById('prev-customer-due').textContent = formatRp(customerDue);
        dueRow.classList.remove('hidden');
        dueNote.classList.remove('hidden');
        refundRow.classList.add('hidden');
    } else {
        dueRow.classList.add('hidden');
        dueNote.classList.add('hidden');
        refundRow.classList.remove('hidden');
    }
}
</script>
@endpush
