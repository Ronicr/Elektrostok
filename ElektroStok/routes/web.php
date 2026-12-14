<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute Web ElektroStok
|--------------------------------------------------------------------------
| Middleware yang dipakai:
|   guest        -> hanya untuk yang BELUM login
|   auth         -> wajib login
|   active       -> akun harus berstatus aktif (lihat EnsureUserIsActive)
|   role:a,b     -> wajib memiliki salah satu role (lihat CheckRole)
|   (anti brute-force login ditangani RateLimiter di LoginController)
*/

// ---------------------------- Tamu ----------------------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

// ------------------------- Sudah login -------------------------
Route::middleware(['auth', 'active'])->group(function () {
    Route::redirect('/', '/dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Profil sendiri (semua role)
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'password'])->name('profile.password');

    // Khusus Administrator
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except('show');
    });

    // Administrator & Petugas Gudang: master data kategori, supplier, dan kelola produk
    Route::middleware('role:admin,gudang')->group(function () {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('suppliers', SupplierController::class)->except('show');
        Route::resource('products', ProductController::class)->except(['index', 'show']);
    });

    // Administrator & Kasir: data pelanggan + penjualan (kasir hanya melihat transaksinya sendiri, dijaga di SaleController)
    Route::middleware('role:admin,kasir')->group(function () {
        Route::resource('customers', CustomerController::class)->except('show');
        Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show']);
    });

    // Pembatalan penjualan: HANYA Administrator
    Route::post('sales/{sale}/cancel', [SaleController::class, 'cancel'])->middleware('role:admin')->name('sales.cancel');

    // Administrator & Petugas Gudang: pembelian (barang masuk) + manajemen stok
    Route::middleware('role:admin,gudang')->group(function () {
        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);

        Route::get('stock', [StockController::class, 'index'])->name('stock.index');
        Route::get('stock/adjust', [StockController::class, 'adjust'])->name('stock.adjust');
        Route::post('stock/adjust', [StockController::class, 'storeAdjustment'])->name('stock.adjust.store');
        Route::get('stock/movements', [StockController::class, 'movements'])->name('stock.movements');

        // Laporan pembelian & stok
        Route::get('reports/purchases', [ReportController::class, 'purchases'])->name('reports.purchases');
        Route::get('reports/purchases/export', [ReportController::class, 'exportPurchases'])->name('reports.purchases.export');
        Route::get('reports/stock', [ReportController::class, 'stock'])->name('reports.stock');
        Route::get('reports/stock/export', [ReportController::class, 'exportStock'])->name('reports.stock.export');
    });

    // Laporan penjualan & laba kotor: HANYA Administrator
    Route::middleware('role:admin')->group(function () {
        Route::get('reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('reports/sales/export', [ReportController::class, 'exportSales'])->name('reports.sales.export');
    });

    // Semua role boleh MELIHAT daftar & detail produk.
    // PENTING: didaftarkan setelah products/create supaya kata "create" tidak dianggap sebagai {product}.
    Route::resource('products', ProductController::class)->only(['index', 'show']);
});
