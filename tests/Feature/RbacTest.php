<?php

use App\Http\View\Composers\SidebarComposer;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;

test('seeder menyediakan tiga akun dengan role utama', function () {
    expect(User::where('role', 'Owner')->exists())->toBeTrue()
        ->and(User::where('role', 'Admin Pusat')->exists())->toBeTrue()
        ->and(User::where('role', 'Karyawan Cabang')->exists())->toBeTrue();
});

test('user memiliki kolom role yang dapat dicek dengan hasRole', function () {
    $admin = User::where('email', 'admin@wijaya.test')->first();
    expect($admin)->not->toBeNull()
        ->and($admin->hasRole('Admin Pusat'))->toBeTrue()
        ->and($admin->hasRole('Owner'))->toBeFalse()
        ->and($admin->hasRole(['Owner', 'Admin Pusat']))->toBeTrue();

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    expect($karyawan)->not->toBeNull()
        ->and($karyawan->hasRole('Karyawan Cabang'))->toBeTrue()
        ->and($karyawan->cabang)->not->toBeNull();
});

test('sidebar composer menyertakan menu sesuai role karyawan cabang', function () {
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    $composer = new SidebarComposer;
    $menus = $composer->getMenusForRole($karyawan->role);

    $masterData = $menus->firstWhere('nama_menu', 'Master Data');
    expect($masterData)->not->toBeNull();

    $voucherMenu = $masterData->children->firstWhere('nama_menu', 'Data Voucher');
    expect($voucherMenu)->not->toBeNull()
        ->and($voucherMenu->route_name)->toBe('voucher.index');

    // Karyawan Cabang tidak boleh melihat menu Cabang, Peramalan, atau Pengaturan Sistem
    $cabangMenu = $masterData->children->firstWhere('nama_menu', 'Data Cabang');
    expect($cabangMenu)->toBeNull()
        ->and($menus->firstWhere('nama_menu', 'Peramalan'))->toBeNull()
        ->and($menus->firstWhere('nama_menu', 'Pengaturan Sistem'))->toBeNull();
});

test('karyawan cabang dapat mengakses halaman daftar voucher tanpa tombol tambah', function () {
    $this->withoutVite();

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    $response = $this->actingAs($karyawan)->get(route('voucher.index'));
    $response->assertStatus(200);

    $response->assertSee('Data Voucher');
    $response->assertDontSee('Tambah Voucher Baru');
});

test('karyawan cabang dilarang mengakses pembuatan voucher', function () {
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    $response = $this->actingAs($karyawan)->get(route('voucher.create'));
    $response->assertStatus(403);
});

test('pembatasan akses if else pada rute operasional dan manajerial', function () {
    $this->withoutVite();

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    // Rute yang dilarang bagi Karyawan Cabang
    $this->actingAs($karyawan)->get(route('cabang.index'))->assertStatus(403);
    $this->actingAs($karyawan)->get(route('pemasok.index'))->assertStatus(403);
    $this->actingAs($karyawan)->get(route('provider.create'))->assertStatus(403);
    $this->actingAs($karyawan)->get(route('stok-pusat.index'))->assertStatus(403);
    $this->actingAs($karyawan)->get(route('pembelian.index'))->assertStatus(403);
    $this->actingAs($karyawan)->get(route('peramalan.index'))->assertStatus(403);
    $this->actingAs($karyawan)->get('/pengguna')->assertStatus(403);

    // Rute yang diizinkan bagi Karyawan Cabang
    $this->actingAs($karyawan)->get(route('voucher.index'))->assertStatus(200);
    $this->actingAs($karyawan)->get(route('provider.index'))->assertStatus(200);
    $this->actingAs($karyawan)->get(route('stok-cabang.index'))->assertStatus(200);
    $this->actingAs($karyawan)->get(route('distribusi.index'))->assertStatus(200);
    $this->actingAs($karyawan)->get(route('penjualan.index'))->assertStatus(200);
    $this->actingAs($karyawan)->get(route('laporan.index'))->assertStatus(200);
});

test('tombol aksi pada antarmuka blade tersembunyi sesuai role user', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();
    $admin = User::where('email', 'admin@wijaya.test')->first();
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    // Owner melihat halaman pengguna dan memiliki tombol Tambah Pengguna Baru
    $responsePenggunaOwner = $this->actingAs($owner)->get(route('pengguna.index'));
    $responsePenggunaOwner->assertOk();
    $responsePenggunaOwner->assertSee('Tambah Pengguna Baru');

    // Admin Pusat tidak memiliki akses ke pengaturan sistem (403)
    $this->actingAs($admin)->get(route('pengguna.index'))->assertForbidden();

    // Owner melihat voucher tetapi tidak melihat tombol Tambah Voucher Baru
    $responseVoucherOwner = $this->actingAs($owner)->get(route('voucher.index'));
    $responseVoucherOwner->assertOk();
    $responseVoucherOwner->assertDontSee('Tambah Voucher Baru');

    // Admin Pusat melihat voucher dan melihat tombol Tambah Voucher Baru
    $responseVoucherAdmin = $this->actingAs($admin)->get(route('voucher.index'));
    $responseVoucherAdmin->assertOk();
    $responseVoucherAdmin->assertSee('Tambah Voucher Baru');

    // Owner melihat stok pusat tetapi tidak melihat tombol Restock Barang Masuk
    $responseStokOwner = $this->actingAs($owner)->get(route('stok-pusat.index'));
    $responseStokOwner->assertOk();
    $responseStokOwner->assertDontSee('+ Restock Barang Masuk');

    // Admin Pusat melihat stok pusat dan melihat tombol Restock Barang Masuk
    $responseStokAdmin = $this->actingAs($admin)->get(route('stok-pusat.index'));
    $responseStokAdmin->assertOk();
    $responseStokAdmin->assertSee('+ Restock Barang Masuk');

    // Owner melihat distribusi tetapi tidak melihat tombol pengajuan / distribusi
    $responseDistribusiOwner = $this->actingAs($owner)->get(route('distribusi.index'));
    $responseDistribusiOwner->assertOk();
    $responseDistribusiOwner->assertDontSee('+ Buat Distribusi Cabang');
    $responseDistribusiOwner->assertDontSee('+ Buat Pengajuan Baru');

    // Karyawan Cabang melihat distribusi dan melihat tombol Buat Pengajuan Baru
    $responseDistribusiKaryawan = $this->actingAs($karyawan)->get(route('distribusi.index'));
    $responseDistribusiKaryawan->assertOk();
    $responseDistribusiKaryawan->assertSee('+ Buat Pengajuan Baru');
});

test('activity logger mencatat log ke database dengan benar', function () {
    $admin = User::where('email', 'admin@wijaya.test')->first();

    $log = ActivityLogger::log(
        modul: 'Auth',
        aksi: 'LOGIN',
        deskripsi: 'User berhasil login ke sistem',
        perubahan: ['ip' => '127.0.0.1'],
        userId: $admin->id
    );

    expect($log)->toBeInstanceOf(ActivityLog::class)
        ->and(ActivityLog::where('id', $log->id)->exists())->toBeTrue()
        ->and($log->modul)->toBe('Auth')
        ->and($log->aksi)->toBe('LOGIN')
        ->and($log->user_id)->toBe($admin->id);
});
