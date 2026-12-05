<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerLevel;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * Menampilkan daftar master customer beserta filter pencarian dan level member.
     */
    public function index(Request $request)
    {
        $query = Customer::with('level');

        if ($search = $request->get('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($levelId = $request->get('level_id')) {
            $query->where('customer_level_id', $levelId);
        }

        $customers = $query->orderBy('name')->paginate(15)->withQueryString();
        $levels = CustomerLevel::orderBy('priority_order')->get();

        return view('customers.index', compact('customers', 'levels'));
    }

    /**
     * Menyimpan data customer baru dengan kode otomatis dan level yang dipilih.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'customer_level_id' => ['required', 'exists:customer_levels,id'],
        ]);

        $last = Customer::orderByDesc('id')->first();
        $nextNum = $last ? $last->id + 1 : 1;
        $code = 'CUST-' . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);

        Customer::create([
            'code' => $code,
            'name' => $data['name'],
            'phone' => $data['phone'] ?? '-',
            'address' => $data['address'] ?? '-',
            'customer_level_id' => $data['customer_level_id'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Customer baru berhasil ditambahkan.');
    }

    /**
     * Memperbarui profil atau level customer (Retail, Warrior, Silver, Gold, Grosir).
     */
    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'customer_level_id' => ['required', 'exists:customer_levels,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $customer->update([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? '-',
            'address' => $data['address'] ?? '-',
            'customer_level_id' => $data['customer_level_id'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Data customer berhasil diperbarui.');
    }
}
