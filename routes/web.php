<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CabangController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DistribusiController;
use App\Http\Controllers\JenisProviderController;
use App\Http\Controllers\JenisVoucherController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PemasokController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\PeramalanController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;

// 1. Autentikasi Pengguna
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/captcha/refresh', [AuthController::class, 'refreshCaptcha'])->name('captcha.refresh');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Halaman Utama: Arahkan ke /login jika belum masuk sesi, atau ke /dashboard jika sudah login
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
})->name('home');

// Seluruh Rute Operasional & Portal Terlindungi Sesi (Wajib Login)
Route::middleware('auth')->group(function () {
    // 2. Portal Utama & Dashboard Terpadu (Adaptif Multi-Peran)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/Admin', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/karyawan', [DashboardController::class, 'index'])->name('karyawan.dashboard');
    Route::get('/owner', [DashboardController::class, 'index'])->name('owner.dashboard');

    // Notifikasi Topbar Real-Time
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // 3. Master Data
    // Voucher (Pusat CRUD, Cabang View-Only)
    Route::get('/voucher', [VoucherController::class, 'index'])->name('voucher.index');
    Route::get('/voucher/tambah', [VoucherController::class, 'create'])->name('voucher.create');
    Route::post('/voucher/tambah', [VoucherController::class, 'store'])->name('voucher.store');
    Route::get('/voucher/{id}/edit', [VoucherController::class, 'edit'])->name('voucher.edit');
    Route::put('/voucher/{id}', [VoucherController::class, 'update'])->name('voucher.update');
    Route::delete('/voucher/{id}', [VoucherController::class, 'destroy'])->name('voucher.destroy');
    Route::get('/karyawan/voucher', [VoucherController::class, 'index'])->name('karyawan.voucher');

    // Cabang
    Route::get('/cabang', [CabangController::class, 'index'])->name('cabang.index');
    Route::get('/cabang/tambah', [CabangController::class, 'create'])->name('cabang.create');
    Route::post('/cabang', [CabangController::class, 'store'])->name('cabang.store');
    Route::get('/cabang/{id}/edit', [CabangController::class, 'edit'])->name('cabang.edit');
    Route::put('/cabang/{id}', [CabangController::class, 'update'])->name('cabang.update');
    Route::delete('/cabang/{id}', [CabangController::class, 'destroy'])->name('cabang.destroy');

    // Provider & Jenis Voucher
    Route::get('/provider', [JenisProviderController::class, 'index'])->name('provider.index');
    Route::get('/provider/tambah', [JenisProviderController::class, 'create'])->name('provider.create');
    Route::post('/provider', [JenisProviderController::class, 'store'])->name('provider.store');
    Route::get('/provider/{id}/edit', [JenisProviderController::class, 'edit'])->name('provider.edit');
    Route::put('/provider/{id}', [JenisProviderController::class, 'update'])->name('provider.update');
    Route::delete('/provider/{id}', [JenisProviderController::class, 'destroy'])->name('provider.destroy');

    Route::get('/jenis-voucher', [JenisVoucherController::class, 'index'])->name('jenis-voucher.index');
    Route::get('/jenis-voucher/tambah', [JenisVoucherController::class, 'create'])->name('jenis-voucher.create');
    Route::post('/jenis-voucher', [JenisVoucherController::class, 'store'])->name('jenis-voucher.store');
    Route::get('/jenis-voucher/{id}/edit', [JenisVoucherController::class, 'edit'])->name('jenis-voucher.edit');
    Route::put('/jenis-voucher/{id}', [JenisVoucherController::class, 'update'])->name('jenis-voucher.update');
    Route::delete('/jenis-voucher/{id}', [JenisVoucherController::class, 'destroy'])->name('jenis-voucher.destroy');

    // Pemasok / Supplier
    Route::get('/pemasok', [PemasokController::class, 'index'])->name('pemasok.index');
    Route::get('/pemasok/tambah', [PemasokController::class, 'create'])->name('pemasok.create');
    Route::post('/pemasok', [PemasokController::class, 'store'])->name('pemasok.store');
    Route::get('/pemasok/{id}/edit', [PemasokController::class, 'edit'])->name('pemasok.edit');
    Route::put('/pemasok/{id}', [PemasokController::class, 'update'])->name('pemasok.update');
    Route::delete('/pemasok/{id}', [PemasokController::class, 'destroy'])->name('pemasok.destroy');

    // 4. Inventori & Persediaan Stok
    Route::get('/stok/pusat', [StokController::class, 'pusat'])->name('stok-pusat.index');
    Route::get('/stok/cabang', [StokController::class, 'cabang'])->name('stok-cabang.index');
    Route::get('/karyawan/stok', [StokController::class, 'cabang'])->name('karyawan.stok');

    // 5. Pengadaan & Pembelian (Restock Pusat)
    Route::get('/pembelian', [PembelianController::class, 'index'])->name('pembelian.index');
    Route::get('/pembelian/tambah', [PembelianController::class, 'create'])->name('pembelian.create');
    Route::post('/pembelian', [PembelianController::class, 'store'])->name('pembelian.store');
    Route::get('/pembelian/{id}', [PembelianController::class, 'show'])->name('pembelian.show');

    // 6. Permohonan & Distribusi Stok
    Route::get('/distribusi-stok', [DistribusiController::class, 'index'])->name('distribusi-stok');
    Route::get('/distribusi', [DistribusiController::class, 'index'])->name('distribusi.index');
    Route::get('/distribusi/tambah', [DistribusiController::class, 'create'])->name('distribusi.create');
    Route::post('/distribusi', [DistribusiController::class, 'store'])->name('distribusi.store');
    Route::get('/distribusi/{id}', [DistribusiController::class, 'show'])->name('distribusi.show');
    Route::post('/distribusi/{id}/konfirmasi', [DistribusiController::class, 'konfirmasi'])->name('distribusi.konfirmasi');
    Route::post('/distribusi/{id}/kirim', [DistribusiController::class, 'kirim'])->name('distribusi.kirim');
    Route::post('/distribusi/{id}/terima', [DistribusiController::class, 'terima'])->name('distribusi.terima');

    // Rute alias untuk backward compatibility
    Route::get('/karyawan/penerimaan', [DistribusiController::class, 'index'])->name('karyawan.penerimaan');
    Route::get('/karyawan/penerimaan/{id}', [DistribusiController::class, 'show'])->name('karyawan.penerimaan.show');
    Route::post('/karyawan/penerimaan/{id}/terima', [DistribusiController::class, 'terima'])->name('karyawan.penerimaan.terima');

    // 7. Kasir & Transaksi Penjualan (Pusat & Cabang)
    Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan.index');
    Route::get('/penjualan/tambah', [PenjualanController::class, 'create'])->name('penjualan.create');
    Route::post('/penjualan', [PenjualanController::class, 'store'])->name('penjualan.store');
    Route::get('/penjualan/{id}', [PenjualanController::class, 'show'])->name('penjualan.show');
    Route::get('/penjualan/{id}/struk', [PenjualanController::class, 'struk'])->name('penjualan.struk');

    // 8. Peramalan (Forecasting)
    Route::get('/peramalan', [PeramalanController::class, 'index'])->name('peramalan.index');

    // 9. Laporan Operasional Terpadu & Ekspor Dokumen
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/export/pdf', [LaporanController::class, 'exportPdf'])->name('laporan.export.pdf');
    Route::get('/laporan/export/excel', [LaporanController::class, 'exportExcel'])->name('laporan.export.excel');
    Route::get('/laporan/export/word', [LaporanController::class, 'exportWord'])->name('laporan.export.word');

    // 10. Modul Administrasi Inti & Pengaturan Sistem (Role: Owner Only sesuai matriks RBAC)
    Route::middleware('role:Owner')->group(function () {
        // Manajemen Pengguna
        Route::get('/pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::get('/pengguna/tambah', [PenggunaController::class, 'create'])->name('pengguna.create');
        Route::post('/pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
        Route::get('/pengguna/{id}/edit', [PenggunaController::class, 'edit'])->name('pengguna.edit');
        Route::put('/pengguna/{id}', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::delete('/pengguna/{id}', [PenggunaController::class, 'destroy'])->name('pengguna.destroy');

        // Manajemen Role & Hak Akses
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/tambah', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('/roles/{id}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{id}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->name('roles.destroy');

        // Manajemen Master Permission
        Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::get('/permissions/tambah', [PermissionController::class, 'create'])->name('permissions.create');
        Route::post('/permissions', [PermissionController::class, 'store'])->name('permissions.store');
        Route::get('/permissions/{id}/edit', [PermissionController::class, 'edit'])->name('permissions.edit');
        Route::put('/permissions/{id}', [PermissionController::class, 'update'])->name('permissions.update');
        Route::delete('/permissions/{id}', [PermissionController::class, 'destroy'])->name('permissions.destroy');

        // Manajemen Menu Dinamis
        Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
        Route::get('/menus/tambah', [MenuController::class, 'create'])->name('menus.create');
        Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
        Route::get('/menus/{id}/edit', [MenuController::class, 'edit'])->name('menus.edit');
        Route::put('/menus/{id}', [MenuController::class, 'update'])->name('menus.update');
        Route::delete('/menus/{id}', [MenuController::class, 'destroy'])->name('menus.destroy');

        // Monitoring Log Aktivitas
        Route::get('/logs', [ActivityLogController::class, 'index'])->name('logs.index');
        Route::get('/logs/{id}', [ActivityLogController::class, 'show'])->name('logs.show');
    });
});
