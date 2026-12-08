<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SalesReturn;
use App\Services\SalesReturnService;
use Illuminate\Http\Request;

class SalesReturnController extends Controller
{
    /**
     * Menampilkan daftar transaksi asal yang dapat diretur beserta riwayat pengajuan retur.
     */
    public function index(Request $request)
    {
        $returns = SalesReturn::with(['sale.customer', 'user', 'approver', 'items.product'])
            ->latest('return_date')
            ->paginate(12);

        $salesQuery = Sale::with(['customer.level', 'items', 'bonuses'])
            ->where('status', '!=', 'returned')
            ->latest('sold_at');

        if ($inv = $request->get('invoice')) {
            $salesQuery->where('invoice_number', 'like', "%{$inv}%");
        }

        $returnableSales = $salesQuery->limit(15)->get();

        return view('returns.index', compact('returns', 'returnableSales'));
    }

    /**
     * Menampilkan form pengajuan retur berdasarkan transaksi asal yang dipilih.
     */
    public function create(Sale $sale)
    {
        $sale->load(['items.product', 'bonuses.bonusProduct', 'customer.level', 'user']);
        return view('returns.create', compact('sale'));
    }

    public function preview(Request $request, Sale $sale, SalesReturnService $returnService)
    {
        $data = $request->validate([
            'items' => ['nullable', 'array'],
            'return_bonus_physically' => ['nullable', 'boolean'],
        ]);

        $preview = $returnService->previewReturn(
            $sale,
            $data['items'] ?? [],
            (bool) ($data['return_bonus_physically'] ?? true)
        );

        return response()->json($preview);
    }

    public function store(Request $request, Sale $sale, SalesReturnService $returnService)
    {
        $data = $request->validate([
            'items' => ['required', 'array'],
            'reason' => ['required', 'string', 'max:255'],
            'refund_method' => ['required', 'in:cash,transfer'],
            'return_bonus_physically' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $salesReturn = $returnService->submitReturnRequest($sale, $data, $request->user()->id);

        $extraNote = $salesReturn->customer_due_amount > 0
            ? ' (Pembeli bayar selisih: Rp ' . number_format($salesReturn->customer_due_amount, 0, ',', '.') . ')'
            : '';

        return redirect()
            ->route('returns.index')
            ->with('success', "Pengajuan retur {$salesReturn->return_number} berhasil dikirim{$extraNote} dan menunggu persetujuan Kepala Gudang.");
    }

    public function approve(Request $request, SalesReturn $salesReturn, SalesReturnService $returnService)
    {
        $approved = $returnService->approveReturn($salesReturn, $request->user()->id);

        $amountInfo = $approved->customer_due_amount > 0
            ? 'Pembeli bayar selisih: Rp ' . number_format($approved->customer_due_amount, 0, ',', '.')
            : 'Refund: Rp ' . number_format($approved->refund_amount, 0, ',', '.');

        return back()->with('success', "Retur {$approved->return_number} telah DISETUJUI. Stok barang telah dikembalikan ke gudang ({$amountInfo}).");
    }

    public function reject(Request $request, SalesReturn $salesReturn, SalesReturnService $returnService)
    {
        $data = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $rejected = $returnService->rejectReturn($salesReturn, $request->user()->id, $data['rejection_reason'] ?? null);

        return back()->with('success', "Pengajuan retur {$rejected->return_number} telah DITOLAK.");
    }
}
