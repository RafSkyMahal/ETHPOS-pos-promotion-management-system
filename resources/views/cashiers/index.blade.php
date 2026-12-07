@extends('layouts.app')

@section('title', 'Kelola Kasir - ETHPOS')
@section('page-title', 'Manajemen Akun Kasir')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Tambah Kasir -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h2 class="font-bold text-slate-800 mb-3">Tambah Kasir Baru</h2>
        <form action="{{ route('cashiers.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
                       placeholder="Contoh: Budi Santoso">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Username *</label>
                <input type="text" name="username" value="{{ old('username') }}" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
                       placeholder="Contoh: kasir_budi">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Email *</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
                       placeholder="kasir@ethpos.local">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Password *</label>
                <input type="password" name="password" required minlength="6"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
                       placeholder="Minimal 6 karakter">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Konfirmasi Password *</label>
                <input type="password" name="password_confirmation" required minlength="6"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
                       placeholder="Ulangi password">
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                Simpan Kasir
            </button>
        </form>
    </div>

    <!-- Tabel Daftar Kasir -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <form method="GET" class="flex flex-wrap gap-2 mb-4">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, username, atau email..."
                   class="flex-1 min-w-[200px] px-3 py-2 rounded-lg border border-slate-300 text-sm">
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 text-white text-sm font-medium">Cari</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs text-slate-500 border-b border-slate-200">
                        <th class="pb-2.5">Nama</th>
                        <th class="pb-2.5">Username</th>
                        <th class="pb-2.5">Email</th>
                        <th class="pb-2.5">Role</th>
                        <th class="pb-2.5">Dibuat</th>
                        <th class="pb-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($cashiers as $cashier)
                        @php
                            $cashierPayload = [
                                'id' => $cashier->id,
                                'name' => $cashier->name,
                                'username' => $cashier->username,
                                'email' => $cashier->email,
                            ];
                        @endphp
                        <tr>
                            <td class="py-2.5 font-semibold text-slate-800">{{ $cashier->name }}</td>
                            <td class="py-2.5 font-mono text-xs text-slate-600">{{ $cashier->username }}</td>
                            <td class="py-2.5 text-xs text-slate-500">{{ $cashier->email }}</td>
                            <td class="py-2.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                    {{ $cashier->roleLabel() }}
                                </span>
                            </td>
                            <td class="py-2.5 text-xs text-slate-500">
                                {{ $cashier->created_at?->format('d M Y') }}
                            </td>
                            <td class="py-2.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            onclick='openEditCashierModal(@json($cashierPayload))'
                                            class="px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-medium">
                                        Edit
                                    </button>
                                    <form action="{{ route('cashiers.destroy', $cashier) }}" method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus akun kasir {{ addslashes($cashier->name) }}?')"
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
                    @empty
                        <tr>
                            <td colspan="6" class="py-6 text-center text-sm text-slate-400">
                                Belum ada data kasir yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $cashiers->links() }}</div>
    </div>
</div>

<!-- Modal Edit Kasir -->
<div id="editCashierModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl border border-slate-200 w-full max-w-md p-5 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-800">Edit Akun Kasir</h3>
            <button type="button" onclick="closeEditCashierModal()" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form id="editCashierForm" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Lengkap *</label>
                <input type="text" id="edit_name" name="name" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Username *</label>
                <input type="text" id="edit_username" name="username" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Email *</label>
                <input type="email" id="edit_email" name="email" required
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Password Baru <span class="font-normal text-slate-400">(kosongkan jika tidak diubah)</span></label>
                <input type="password" id="edit_password" name="password" minlength="6"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
                       placeholder="Minimal 6 karakter">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Konfirmasi Password Baru</label>
                <input type="password" id="edit_password_confirmation" name="password_confirmation" minlength="6"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm"
                       placeholder="Ulangi password baru">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditCashierModal()"
                        class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-medium">
                    Batal
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openEditCashierModal(cashier) {
    const form = document.getElementById('editCashierForm');
    form.action = '{{ url('/cashiers') }}/' + cashier.id;
    document.getElementById('edit_name').value = cashier.name;
    document.getElementById('edit_username').value = cashier.username;
    document.getElementById('edit_email').value = cashier.email;
    document.getElementById('edit_password').value = '';
    document.getElementById('edit_password_confirmation').value = '';
    document.getElementById('editCashierModal').classList.remove('hidden');
}

function closeEditCashierModal() {
    document.getElementById('editCashierModal').classList.add('hidden');
}
</script>
@endpush
