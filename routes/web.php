<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasbonController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductUnitController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SalePaymentController;
use App\Http\Controllers\SupplierBillController;
use App\Http\Controllers\SupplierBillPaymentController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::post('/admin/logout', [AdminController::class, 'AdminLogout'])->name('admin.logout');

// Gunakan prefix /admin/profile agar tidak bentrok
Route::middleware('auth')->group(function () {

    Route::get('/admin/profile', [AdminController::class, 'AdminProfile'])
        ->middleware(['auth'])
        ->name('admin.profile');

    Route::post('/admin/profile/store', [AdminController::class, 'ProfileStore'])
        ->name('profile.store');

    Route::post('/admin/password/update', [AdminController::class, 'PasswordUpdate'])
        ->name('admin.password.update');
});

// Hanya pemilik yang boleh mengelola pengguna.
Route::middleware(['auth', 'can:kelola-pengguna'])->group(function () {
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::get('/admin/users/create', [UserController::class, 'create'])->name('admin.users.create');
    Route::post('/admin/users', [UserController::class, 'store'])->name('admin.users.store');
});

// Pelanggan dikelola pemilik dan kasir.
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::resource('customers', CustomerController::class)->except(['show', 'destroy']);
});

// Barang: semua pegawai boleh melihat daftar, hanya pemilik yang boleh mengubah.
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::resource('products', ProductController::class)->only(['index']);

    Route::middleware('can:kelola-barang')->group(function () {
        Route::resource('products', ProductController::class)->only(['create', 'store', 'edit', 'update']);
        Route::resource('products.units', ProductUnitController::class)
            ->only(['create', 'store', 'edit', 'update'])
            ->scoped();
    });
});

// Nota penjualan: pemilik dan kasir sama-sama boleh membuat dan melihat nota.
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::resource('sales', SaleController::class)->only(['index', 'create', 'store', 'show']);
});

// Pembayaran susulan dan rekap kasbon untuk semua pegawai; pembatalan nota hanya untuk pemilik.
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::post('sales/{sale}/payments', [SalePaymentController::class, 'store'])->name('sales.payments.store');
    Route::get('kasbon', [KasbonController::class, 'index'])->name('kasbon.index');

    Route::post('sales/{sale}/cancel', [SaleController::class, 'cancel'])
        ->middleware('can:batalkan-nota')
        ->name('sales.cancel');
});

// Hutang supplier per bon: kasir dan pemilik mencatat dan melihat bon;
// pembayaran ke supplier, pembatalan bon, dan ubah data supplier hanya pemilik.
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::resource('supplier-bills', SupplierBillController::class)
        ->only(['index', 'create', 'store', 'show'])
        ->parameters(['supplier-bills' => 'supplierBill']);

    Route::middleware('can:kelola-hutang-supplier')->group(function () {
        Route::post('supplier-bills/{supplierBill}/payments', [SupplierBillPaymentController::class, 'store'])
            ->name('supplier-bills.payments.store');
        Route::post('supplier-bills/{supplierBill}/cancel', [SupplierBillController::class, 'cancel'])
            ->name('supplier-bills.cancel');
        Route::resource('suppliers', SupplierController::class)->only(['edit', 'update']);
    });
});

// Laporan: stok untuk semua pegawai; omzet dan uang masuk hanya pemilik.
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('laporan/stok', [ReportController::class, 'stock'])->name('reports.stock');
    Route::get('laporan/omzet', [ReportController::class, 'sales'])
        ->middleware('can:lihat-omzet')
        ->name('reports.sales');
});
