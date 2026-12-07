<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalesReturnController;
use Illuminate\Support\Facades\Route;

// Halaman utama diarahkan langsung ke halaman login
Route::get('/', fn () => redirect()->route('login'));

// Route untuk pengguna yang belum login (tamu)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Route khusus pengguna yang sudah login (Kepala Gudang & Kasir)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Akses bersama (Kepala Gudang & Kasir - read only untuk kasir pada produk/promo)
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');

    // Laporan Penjualan & Laba Kotor (dapat dilihat Kepala Gudang & Kasir)
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/pos/receipt/{sale}', [PosController::class, 'receipt'])->name('pos.receipt');

    // Khusus Kepala Gudang (Master Produk, Price Level, Qty Pricing, Promo, Stok)
    Route::middleware('role:kepala_gudang')->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/products/{product}/stock', [ProductController::class, 'adjustStock'])->name('products.adjust-stock');

        Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');
        Route::put('/promotions/{promotion}', [PromotionController::class, 'update'])->name('promotions.update');
        Route::delete('/promotions/{promotion}', [PromotionController::class, 'destroy'])->name('promotions.destroy');

        Route::get('/reports/stock-movements', [ReportController::class, 'stockMovements'])->name('reports.stock-movements');

        // Persetujuan Retur Penjualan khusus Kepala Gudang
        Route::post('/returns/{salesReturn}/approve', [SalesReturnController::class, 'approve'])->name('returns.approve');
        Route::post('/returns/{salesReturn}/reject', [SalesReturnController::class, 'reject'])->name('returns.reject');

        // Manajemen Akun Kasir khusus Kepala Gudang
        Route::get('/cashiers', [CashierController::class, 'index'])->name('cashiers.index');
        Route::post('/cashiers', [CashierController::class, 'store'])->name('cashiers.store');
        Route::put('/cashiers/{cashier}', [CashierController::class, 'update'])->name('cashiers.update');
        Route::delete('/cashiers/{cashier}', [CashierController::class, 'destroy'])->name('cashiers.destroy');
    });

    // Khusus Kasir (POS Checkout & Sales Return) - Kepala Gudang juga dapat mengakses untuk supervisi/testing jika perlu,
    // atau kita izinkan kasir & kepala_gudang pada POS? Mari kita batasi fitur kasir utama untuk kasir & kepala_gudang atau sesuai role:
    // Untuk fleksibilitas demo & testing user, kita buat POS & Retur dapat diakses Kasir (dan Kepala Gudang jika ingin cek).
    Route::middleware('role:kasir,kepala_gudang')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::post('/pos/calculate', [PosController::class, 'calculate'])->name('pos.calculate');
        Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');

        Route::get('/returns', [SalesReturnController::class, 'index'])->name('returns.index');
        Route::get('/returns/create/{sale}', [SalesReturnController::class, 'create'])->name('returns.create');
        Route::post('/returns/{sale}/preview', [SalesReturnController::class, 'preview'])->name('returns.preview');
        Route::post('/returns/{sale}', [SalesReturnController::class, 'store'])->name('returns.store');
    });
});
