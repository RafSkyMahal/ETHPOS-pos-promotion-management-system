<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ETHPOS - POS & Promotion Management')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
<div class="min-h-screen flex">
    <!-- Sidebar -->
    <aside class="no-print w-64 bg-slate-900 text-slate-200 flex-shrink-0 hidden md:flex flex-col">
        <div class="px-6 py-5 border-b border-slate-800 flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-emerald-500 text-white flex items-center justify-center font-bold text-lg">E</div>
            <div>
                <div class="font-bold text-white tracking-wide leading-tight">ETHPOS</div>
                <div class="text-xs text-slate-400">POS & Promo Engine</div>
            </div>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 text-sm overflow-y-auto">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-emerald-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Transaksi</div>
            <a href="{{ route('pos.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('pos.*') ? 'bg-emerald-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <i class="bi bi-cart-check"></i> POS Kasir
            </a>
            <a href="{{ route('returns.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('returns.*') ? 'bg-emerald-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <i class="bi bi-arrow-return-left"></i> Retur Penjualan
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Master & Promo</div>
            <a href="{{ route('products.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('products.*') ? 'bg-emerald-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <i class="bi bi-box-seam"></i> Produk & Harga
            </a>
            <a href="{{ route('customers.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('customers.*') ? 'bg-emerald-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <i class="bi bi-people"></i> Customer & Level
            </a>
            <a href="{{ route('promotions.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('promotions.*') ? 'bg-emerald-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <i class="bi bi-gift"></i> Promo Buy X Get Y
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Laporan</div>
            <a href="{{ route('reports.sales') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('reports.sales') ? 'bg-emerald-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <i class="bi bi-bar-chart-line"></i> {{ auth()->user()->isKepalaGudang() ? 'Penjualan & Laba Kotor' : 'Laporan Penjualan' }}
            </a>
            @if(auth()->user()->isKepalaGudang())
            <a href="{{ route('reports.stock-movements') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('reports.stock-movements') ? 'bg-emerald-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <i class="bi bi-arrow-left-right"></i> Mutasi Stok Gudang
            </a>

            <div class="pt-3 pb-1 px-3 text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Manajemen</div>
            <a href="{{ route('cashiers.index') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('cashiers.*') ? 'bg-emerald-600 text-white font-medium' : 'hover:bg-slate-800 text-slate-300' }}">
                <i class="bi bi-person-plus"></i> Kelola Kasir
            </a>
            @endif
        </nav>

        <div class="p-4 border-t border-slate-800">
            <div class="text-xs text-slate-400">Login sebagai</div>
            <div class="font-semibold text-white text-sm truncate">{{ auth()->user()->name }}</div>
            <div class="inline-block mt-1 px-2 py-0.5 text-[11px] rounded bg-slate-800 text-emerald-400 font-medium">
                {{ auth()->user()->roleLabel() }}
            </div>
            <form action="{{ route('logout') }}" method="POST" class="mt-3">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-lg bg-slate-800 hover:bg-rose-600 text-slate-200 text-xs font-medium transition">
                    <i class="bi bi-box-arrow-right"></i> Keluar
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Topbar Mobile + Page Header -->
        <header class="no-print bg-white border-b border-slate-200 px-6 py-3.5 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <h1 class="text-lg font-bold text-slate-800">@yield('page-title', 'Dashboard')</h1>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <span class="hidden sm:inline text-slate-500">{{ now()->translatedFormat('d M Y') }}</span>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ auth()->user()->isKepalaGudang() ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' }}">
                    {{ auth()->user()->roleLabel() }}
                </span>
            </div>
        </header>

        <main class="flex-1 p-5 md:p-6 overflow-x-hidden">
            @if(session('success'))
                <div class="no-print mb-4 p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
                    <i class="bi bi-check-circle-fill text-emerald-600"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="no-print mb-4 p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                    <div class="font-semibold mb-1"><i class="bi bi-exclamation-triangle-fill"></i> Terjadi kesalahan:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>
