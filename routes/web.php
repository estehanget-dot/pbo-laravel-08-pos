<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => view('welcome'))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Profil akun pribadi (Admin & Kasir)
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Kasir & Transaksi (Admin & User/Kasir)
    Route::get('/kasir', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/kasir', [SaleController::class, 'store'])->name('sales.store');
    Route::get('/transaksi', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/transaksi/{sale}', [SaleController::class, 'show'])->name('sales.show');

    // Katalog Produk (lihat & cari untuk semua role terautentikasi)
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');

    // Member (kasir dapat melihat, mencari, menambah & mengubah member)
    Route::resource('members', MemberController::class)->except(['destroy']);

    // Laporan Penjualan (Admin melihat semua, Kasir melihat transaksi miliknya)
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/export', [ReportController::class, 'export'])->name('reports.export');

    // Fitur khusus Admin
    Route::middleware('role:admin')->group(function () {
        Route::get('/stok', [ProductController::class, 'stockMovements'])->name('products.movements');
        Route::post('/products/{product}/stock', [ProductController::class, 'adjustStock'])->name('products.stock');
        Route::resource('products', ProductController::class)->except(['index', 'show']);
        Route::resource('categories', CategoryController::class)->except(['show']);
        Route::delete('/members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
        Route::post('/transaksi/{sale}/void', [SaleController::class, 'void'])->name('sales.void');
        Route::resource('promos', PromoController::class)->except(['show']);
        Route::resource('users', UserController::class)->except(['show']);
        Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
    });

    // Detail produk & riwayat mutasi stok (ditempatkan setelah /products/create)
    Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
});
