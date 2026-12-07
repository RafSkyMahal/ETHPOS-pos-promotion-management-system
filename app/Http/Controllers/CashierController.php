<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SalesReturn;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CashierController extends Controller
{
    /**
     * Menampilkan daftar akun kasir dan form tambah kasir baru (khusus Kepala Gudang).
     */
    public function index(Request $request)
    {
        $query = User::where('role', 'kasir');

        if ($search = $request->get('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $cashiers = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        return view('cashiers.index', compact('cashiers'));
    }

    /**
     * Menyimpan akun kasir baru yang dibuat oleh Kepala Gudang.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'role' => 'kasir',
            'password' => Hash::make($data['password']),
        ]);

        return back()->with('success', 'Kasir baru berhasil ditambahkan.');
    }

    /**
     * Memperbarui data akun kasir (nama, username, email, dan opsional password baru).
     */
    public function update(Request $request, User $cashier)
    {
        abort_unless($cashier->isKasir(), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($cashier->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($cashier->id)],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $payload = [
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
        ];

        if (!empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $cashier->update($payload);

        return back()->with('success', 'Data kasir berhasil diperbarui.');
    }

    /**
     * Menghapus akun kasir jika belum memiliki riwayat transaksi penjualan atau retur.
     */
    public function destroy(User $cashier)
    {
        abort_unless($cashier->isKasir(), 404);

        $hasTransactions = Sale::where('user_id', $cashier->id)->exists()
            || SalesReturn::where('user_id', $cashier->id)->exists();

        if ($hasTransactions) {
            return back()->withErrors([
                'delete' => 'Akun kasir tidak dapat dihapus karena sudah memiliki riwayat transaksi penjualan atau retur.',
            ]);
        }

        $cashier->delete();

        return back()->with('success', 'Akun kasir berhasil dihapus.');
    }
}
