@extends('layouts.app')

@section('title', 'Master Customer & Level - ETHPOS')
@section('page-title', 'Master Customer & Level Member')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Tambah Customer -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="font-bold text-slate-800 mb-3">Tambah Customer Baru</h2>
        <form action="{{ route('customers.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Customer *</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" placeholder="Contoh: Andi Wijaya">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Level Customer *</label>
                <select name="customer_level_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
                    @foreach($levels as $lvl)
                        <option value="{{ $lvl->id }}" {{ old('customer_level_id') == $lvl->id ? 'selected' : '' }}>{{ $lvl->name }} — {{ $lvl->description }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">No. HP</label>
                <input type="text" name="phone" value="{{ old('phone') }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" placeholder="0812...">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Alamat</label>
                <textarea name="address" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">{{ old('address') }}</textarea>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                Simpan Customer
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-200">
            <div class="text-xs font-bold text-slate-600 mb-2">Daftar Level Tersedia:</div>
            <div class="flex flex-wrap gap-1.5">
                @foreach($levels as $lvl)
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold text-white" style="background-color: {{ $lvl->badge_color }}">
                        {{ $lvl->name }}
                    </span>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Tabel Customer -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <form method="GET" class="flex flex-wrap gap-2 mb-4">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, kode, no HP..."
                   class="flex-1 min-w-[200px] px-3 py-2 rounded-lg border border-slate-300 text-sm">
            <select name="level_id" class="px-3 py-2 rounded-lg border border-slate-300 text-sm">
                <option value="">Semua Level</option>
                @foreach($levels as $lvl)
                    <option value="{{ $lvl->id }}" {{ request('level_id') == $lvl->id ? 'selected' : '' }}>{{ $lvl->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-500 border-b border-slate-200">
                        <th class="pb-2.5">Kode</th>
                        <th class="pb-2.5">Nama</th>
                        <th class="pb-2.5">Level</th>
                        <th class="pb-2.5">Kontak</th>
                        <th class="pb-2.5 text-right">Ubah Level & Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($customers as $cust)
                        <tr>
                            <td class="py-2.5 font-mono text-xs">{{ $cust->code }}</td>
                            <td class="py-2.5 font-semibold">{{ $cust->name }}</td>
                            <td class="py-2.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold text-white" style="background-color: {{ $cust->level->badge_color }}">
                                    {{ $cust->level->name }}
                                </span>
                            </td>
                            <td class="py-2.5 text-xs text-slate-500">{{ $cust->phone }}</td>
                            <td class="py-2.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <form action="{{ route('customers.update', $cust) }}" method="POST" class="inline-flex items-center gap-1">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="name" value="{{ $cust->name }}">
                                        <input type="hidden" name="phone" value="{{ $cust->phone }}">
                                        <input type="hidden" name="address" value="{{ $cust->address }}">
                                        <input type="hidden" name="is_active" value="1">
                                        <select name="customer_level_id" onchange="this.form.submit()" class="px-2 py-1 rounded border border-slate-300 text-xs">
                                            @foreach($levels as $lvl)
                                                <option value="{{ $lvl->id }}" {{ $cust->customer_level_id == $lvl->id ? 'selected' : '' }}>{{ $lvl->name }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                    <form action="{{ route('customers.destroy', $cust) }}" method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus customer {{ addslashes($cust->name) }}?')"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-medium">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $customers->links() }}</div>
    </div>
</div>
@endsection
