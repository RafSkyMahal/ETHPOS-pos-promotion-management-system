@extends('layouts.app')

@section('title', 'Struk ' . $sale->invoice_number . ' - ETHPOS')
@section('page-title', 'Cetak Struk Transaksi')

@section('content')
<div class="no-print mb-4 flex items-center justify-between max-w-md mx-auto">
    <a href="{{ route('pos.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-sm font-medium">&larr; Kembali ke POS</a>
    <button type="button" onclick="window.print()" class="px-4 py-1.5 rounded-lg bg-emerald-600 text-white text-sm font-semibold">
        <i class="bi bi-printer mr-1"></i> Print Struk
    </button>
</div>

<div class="max-w-md mx-auto bg-white border border-slate-200 rounded-xl p-6 font-mono text-xs text-slate-800 shadow-sm">
    <div class="text-center border-b border-dashed border-slate-300 pb-3 mb-3">
        <div class="text-base font-bold tracking-wider">ETHPOS STORE</div>
        <div class="text-[11px] text-slate-500">POS Sales & Promotion Management</div>
        <div class="mt-2 font-semibold">{{ $sale->invoice_number }}</div>
        <div class="text-[11px] text-slate-500">{{ $sale->sold_at->format('d/m/Y H:i:s') }}</div>
    </div>

    <div class="space-y-1 border-b border-dashed border-slate-300 pb-3 mb-3 text-[11px]">
        <div class="flex justify-between"><span>Kasir:</span><span>{{ $sale->user->name }}</span></div>
        <div class="flex justify-between"><span>Customer:</span><span>{{ $sale->customer->name }}</span></div>
        <div class="flex justify-between"><span>Level Harga:</span><span class="font-bold">{{ $sale->customer_level_name }}</span></div>
    </div>

    <div class="space-y-2 border-b border-dashed border-slate-300 pb-3 mb-3">
        @foreach($sale->items as $item)
            <div>
                <div class="font-bold">{{ $item->product_name }}</div>
                <div class="flex justify-between text-[11px]">
                    <span>{{ $item->qty }} {{ $item->unit }} x Rp {{ number_format($item->unit_price, 0, ',', '.') }}</span>
                    <span class="font-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="text-[10px] text-slate-500">{{ $item->price_note }}</div>
            </div>
        @endforeach
    </div>

    @if($sale->bonuses->isNotEmpty())
        <div class="space-y-1.5 border-b border-dashed border-slate-300 pb-3 mb-3">
            <div class="font-bold text-[11px] uppercase">-- Bonus Promo Buy X Get Y --</div>
            @foreach($sale->bonuses as $bonus)
                <div class="flex justify-between text-[11px]">
                    <span>{{ $bonus->bonus_product_name }} ({{ $bonus->bonus_qty }} {{ $bonus->bonus_unit }})</span>
                    <span class="font-bold">GRATIS</span>
                </div>
                <div class="text-[10px] text-slate-500">{{ $bonus->promotion_name }}</div>
            @endforeach
        </div>
    @endif

    @if(!empty($sale->applied_promos))
        <div class="space-y-1.5 border-b border-dashed border-slate-300 pb-3 mb-3">
            <div class="font-bold text-[11px] uppercase">-- Promo Diskon & Cashback --</div>
            @foreach($sale->applied_promos as $ap)
                <div class="flex justify-between text-[11px]">
                    <span>{{ $ap['promotion_name'] }} ({{ $ap['promo_type'] === 'cashback' ? 'Cashback' : 'Diskon' }})</span>
                    <span class="font-bold">Rp {{ number_format($ap['amount'], 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <div class="space-y-1 border-b border-dashed border-slate-300 pb-3 mb-3">
        <div class="flex justify-between">
            <span>Subtotal Retail</span>
            <span>Rp {{ number_format($sale->subtotal, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between text-emerald-700">
            <span>Hemat Level/Qty</span>
            <span>- Rp {{ number_format(max(0, (float)$sale->discount_amount - (float)$sale->promo_discount_amount), 0, ',', '.') }}</span>
        </div>
        @if((float)$sale->promo_discount_amount > 0)
            <div class="flex justify-between text-indigo-700">
                <span>Diskon Promo</span>
                <span>- Rp {{ number_format($sale->promo_discount_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        @if((float)$sale->cashback_amount > 0)
            <div class="flex justify-between text-amber-700 font-semibold">
                <span>Cashback Didapat</span>
                <span>Rp {{ number_format($sale->cashback_amount, 0, ',', '.') }}</span>
            </div>
        @endif
        <div class="flex justify-between text-sm font-bold pt-1">
            <span>TOTAL BAYAR</span>
            <span>Rp {{ number_format($sale->total_amount, 0, ',', '.') }}</span>
        </div>
    </div>

    <div class="space-y-1 text-[11px]">
        <div class="flex justify-between">
            <span>Metode Bayar</span>
            <span class="uppercase font-bold">{{ $sale->payment_method }}</span>
        </div>
        @if($sale->payment_reference)
            <div class="flex justify-between">
                <span>Ref Transfer</span>
                <span>{{ $sale->payment_reference }}</span>
            </div>
        @endif
        <div class="flex justify-between">
            <span>Dibayar</span>
            <span>Rp {{ number_format($sale->paid_amount, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between font-bold">
            <span>Kembalian</span>
            <span>Rp {{ number_format($sale->change_amount, 0, ',', '.') }}</span>
        </div>
    </div>

    <div class="text-center mt-5 pt-3 border-t border-dashed border-slate-300 text-[11px] text-slate-500">
        Terima kasih atas kunjungan Anda!<br>
        Barang yang sudah dibeli dapat diretur sesuai syarat transaksi asal.
    </div>
</div>
@endsection
