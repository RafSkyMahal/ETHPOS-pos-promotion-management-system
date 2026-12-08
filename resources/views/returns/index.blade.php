@extends('layouts.app')

@section('title', 'Retur Penjualan - ETHPOS')
@section('page-title', 'Retur Penjualan (Persetujuan Kepala Gudang)')

@section('content')
<div class="mb-4 p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-800 text-xs flex items-center gap-2">
    <i class="bi bi-shield-check text-base"></i>
    <span>
        <strong>Alur Retur:</strong> Kasir mengajukan retur mengacu transaksi asal (status <em>Pending</em>), kemudian <strong>Kepala Gudang</strong> memeriksa &amp; menyetujui agar stok kembali ke gudang.
    </span>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Pilih Transaksi Asal -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-800 mb-3">1. Ajukan Retur dari Transaksi Asal</h2>
        <form method="GET" class="flex gap-2 mb-4">
            <input type="text" name="invoice" value="{{ request('invoice') }}" placeholder="Cari No. Invoice (INV-...)"
                   class="flex-1 px-3 py-2 rounded-lg border border-slate-300 text-sm">
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium">Cari</button>
        </form>

        <div class="space-y-2.5 max-h-[450px] overflow-y-auto">
            @forelse($returnableSales as $sale)
                <div class="p-3 rounded-lg border border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-mono font-bold text-xs text-slate-800">{{ $sale->invoice_number }}</div>
                        <div class="text-xs text-slate-600">{{ $sale->customer->name }} ({{ $sale->customer_level_name }})</div>
                        <div class="text-[11px] text-slate-400">
                            {{ $sale->sold_at->format('d M Y H:i') }} &bull; Total: Rp {{ number_format($sale->total_amount, 0, ',', '.') }}
                            @if($sale->bonuses->isNotEmpty())
                                &bull; <span class="text-amber-600 font-semibold">Ada Bonus Promo</span>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('returns.create', $sale) }}" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold">
                        Ajukan Retur
                    </a>
                </div>
            @empty
                <p class="text-sm text-slate-400">Tidak ada transaksi yang tersedia untuk diretur.</p>
            @endforelse
        </div>
    </div>

    <!-- Riwayat & Persetujuan Retur -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-800 mb-3">2. Daftar Pengajuan &amp; Riwayat Retur</h2>
        <div class="space-y-3">
            @forelse($returns as $ret)
                <div class="p-3.5 rounded-xl border {{ $ret->status === 'pending' ? 'border-amber-300 bg-amber-50/40' : 'border-slate-200 bg-slate-50' }} text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="font-bold text-slate-800">
                            {{ $ret->return_number }} <span class="font-normal text-slate-500">(Ref: {{ $ret->sale->invoice_number }})</span>
                        </div>
                        <div>
                            @if($ret->status === 'pending')
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800">Menunggu Kepala Gudang</span>
                            @elseif($ret->status === 'approved')
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">Disetujui</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 text-rose-700">Ditolak</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex justify-between mt-1.5 text-slate-600">
                        <span>Diajukan oleh: <strong>{{ $ret->user->name }}</strong></span>
                        @if($ret->customer_due_amount > 0)
                            <span class="font-bold text-amber-700">Pembeli Bayar Selisih: Rp {{ number_format($ret->customer_due_amount, 0, ',', '.') }}</span>
                        @else
                            <span class="font-bold text-rose-600">Refund: Rp {{ number_format($ret->refund_amount, 0, ',', '.') }}</span>
                        @endif
                    </div>

                    <div class="text-slate-600 mt-1">Alasan: {{ $ret->reason }} &bull; Metode: {{ strtoupper($ret->refund_method) }}</div>
                    @if($ret->bonus_penalty_amount > 0)
                        <div class="text-amber-700 mt-0.5">Potongan bonus tidak dikembalikan: Rp {{ number_format($ret->bonus_penalty_amount, 0, ',', '.') }}</div>
                    @endif

                    <div class="mt-1.5 text-[11px] text-slate-500">
                        Item:
                        @foreach($ret->items as $ri)
                            <span class="inline-block mr-2 px-1.5 py-0.5 rounded bg-white border border-slate-200">{{ $ri->product->name }} ({{ $ri->qty }} {{ $ri->item_type === 'bonus' ? 'Bonus' : 'Paid' }})</span>
                        @endforeach
                    </div>

                    @if($ret->status === 'approved' && $ret->approver)
                        <div class="mt-2 text-[11px] text-emerald-700">
                            Disetujui oleh {{ $ret->approver->name }} pada {{ $ret->approved_at?->format('d M Y H:i') }}
                        </div>
                    @elseif($ret->status === 'rejected')
                        <div class="mt-2 text-[11px] text-rose-700">
                            Ditolak oleh {{ $ret->approver?->name ?? 'Kepala Gudang' }}: {{ $ret->rejection_reason }}
                        </div>
                    @endif

                    @if($ret->status === 'pending' && auth()->user()->isKepalaGudang())
                        <div class="mt-3 pt-2.5 border-t border-amber-200 flex items-center gap-2">
                            <form action="{{ route('returns.approve', $ret) }}" method="POST" onsubmit="return confirm('Setujui retur ini? Stok akan langsung dikembalikan ke gudang.')">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs">
                                    <i class="bi bi-check-lg"></i> Setujui Retur
                                </button>
                            </form>
                            <form action="{{ route('returns.reject', $ret) }}" method="POST" onsubmit="return confirm('Tolak pengajuan retur ini?')">
                                @csrf
                                <input type="hidden" name="rejection_reason" value="Tidak memenuhi syarat retur gudang">
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs">
                                    <i class="bi bi-x-lg"></i> Tolak
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-400">Belum ada pengajuan atau riwayat retur penjualan.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $returns->links() }}</div>
    </div>
</div>
@endsection
