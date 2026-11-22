<?php

use App\Http\View\Composers\SidebarComposer;
use App\Models\ActivityLog;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;

test('rbac seeder menyediakan tiga role utama', function () {
    expect(Role::where('nama_role', 'Owner')->exists())->toBeTrue()
        ->and(Role::where('nama_role', 'Admin Pusat')->exists())->toBeTrue()
        ->and(Role::where('nama_role', 'Karyawan Cabang')->exists())->toBeTrue();
});

test('user memiliki relasi role dan permission yang dapat dicek', function () {
    $admin = User::where('email', 'admin@wijaya.test')->first();
    expect($admin)->not->toBeNull()
        ->and($admin->hasRole('Admin Pusat'))->toBeTrue()
        ->and($admin->hasRole('Owner'))->toBeFalse()
        ->and($admin->hasPermission('voucher.create'))->toBeTrue();

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    expect($karyawan)->not->toBeNull()
        ->and($karyawan->hasRole('Karyawan Cabang'))->toBeTrue()
        ->and($karyawan->cabang)->not->toBeNull()
        ->and($karyawan->hasPermission('distribusi.ajukan'))->toBeTrue()
        ->and($karyawan->hasPermission('voucher.create'))->toBeFalse();
});

test('laravel gate terintegrasi dengan permission rbac', function () {
    $admin = User::where('email', 'admin@wijaya.test')->first();
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    $owner = User::where('email', 'owner@wijaya.test')->first();

    // Admin Pusat memiliki akses operasional pusat (CRUD Master Data, Distribusi konfirmasi/kirim, Pembelian, Penjualan)
    expect($admin->can('voucher.create'))->toBeTrue()
        ->and($admin->can('cabang.create'))->toBeTrue()
        ->and($admin->can('pemasok.create'))->toBeTrue()
        ->and($admin->can('provider.manage'))->toBeTrue()
        ->and($admin->can('role.manage'))->toBeFalse()
        ->and($admin->can('permission.manage'))->toBeFalse()
        ->and($admin->can('distribusi.konfirmasi'))->toBeTrue()
        ->and($admin->can('distribusi.kirim'))->toBeTrue()
        ->and($admin->can('distribusi.terima'))->toBeFalse()
        ->and($admin->can('distribusi.ajukan'))->toBeFalse();

    // Karyawan Cabang memiliki hak akses operasional cabang
    expect($karyawan->can('voucher.view'))->toBeTrue()
        ->and($karyawan->can('provider.view'))->toBeTrue()
        ->and($karyawan->can('voucher.create'))->toBeFalse()
        ->and($karyawan->can('voucher.edit'))->toBeFalse()
        ->and($karyawan->can('voucher.delete'))->toBeFalse()
        ->and($karyawan->can('distribusi.ajukan'))->toBeTrue()
        ->and($karyawan->can('distribusi.terima'))->toBeTrue()
        ->and($karyawan->can('distribusi.konfirmasi'))->toBeFalse()
        ->and($karyawan->can('distribusi.kirim'))->toBeFalse()
        ->and($karyawan->can('cabang.view'))->toBeFalse()
        ->and($karyawan->can('peramalan.view'))->toBeTrue()
        ->and($karyawan->can('laporan.view'))->toBeTrue();

    // Owner memiliki hak akses Pengaturan Sistem, Monitoring Read Only, dan Laporan
    expect($owner->can('laporan.view'))->toBeTrue()
        ->and($owner->can('voucher.view'))->toBeTrue()
        ->and($owner->can('voucher.create'))->toBeFalse()
        ->and($owner->can('cabang.create'))->toBeFalse()
        ->and($owner->can('pemasok.create'))->toBeFalse()
        ->and($owner->can('pengguna.view'))->toBeTrue()
        ->and($owner->can('pengguna.create'))->toBeTrue()
        ->and($owner->can('role.manage'))->toBeTrue()
        ->and($owner->can('permission.manage'))->toBeTrue()
        ->and($owner->can('menu.manage'))->toBeTrue()
        ->and($owner->can('log.view'))->toBeTrue();
});

test('sidebar composer menyertakan menu data voucher untuk karyawan cabang', function () {
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    $composer = new SidebarComposer;
    $menus = $composer->getMenusForRole($karyawan->role_id);

    $masterData = $menus->firstWhere('nama_menu', 'Master Data');
    expect($masterData)->not->toBeNull();

    $voucherMenu = $masterData->children->firstWhere('nama_menu', 'Data Voucher');
    expect($voucherMenu)->not->toBeNull()
        ->and($voucherMenu->route_name)->toBe('voucher.index');

    // Karyawan Cabang tidak boleh melihat menu Cabang atau Pengguna
    $cabangMenu = $masterData->children->firstWhere('nama_menu', 'Data Cabang');
    expect($cabangMenu)->toBeNull();
});

test('karyawan cabang dapat mengakses halaman daftar voucher tanpa tombol tambah', function () {
    $this->withoutVite();

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    $response = $this->actingAs($karyawan)->get(route('voucher.index'));
    $response->assertStatus(200);

    // Karyawan melihat katalog/daftar voucher cabang
    $response->assertSee('Data Voucher');
    $response->assertDontSee('Tambah Voucher Baru');
});

test('karyawan cabang dilarang mengakses pembuatan voucher', function () {
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    $response = $this->actingAs($karyawan)->get(route('voucher.create'));
    $response->assertStatus(403);
});

test('pembatasan rbac menyeluruh pada rute operasional dan manajerial', function () {
    $this->withoutVite();

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    // Rute yang dilarang bagi Karyawan Cabang
    $this->actingAs($karyawan)->get(route('cabang.index'))->assertStatus(403);
    $this->actingAs($karyawan)->get(route('pemasok.index'))->assertStatus(403);
    $this->actingAs($karyawan)->get(route('provider.create'))->assertStatus(403);
    $this->actingAs($karyawan)->get(route('stok-pusat.index'))->assertStatus(403);
    $this->actingAs($karyawan)->get(route('pembelian.index'))->assertStatus(403);
    $this->actingAs($karyawan)->get('/pengguna')->assertStatus(403);
    $this->actingAs($karyawan)->get('/roles')->assertStatus(403);

    // Rute yang diizinkan bagi Karyawan Cabang
    $this->actingAs($karyawan)->get(route('voucher.index'))->assertStatus(200);
    $this->actingAs($karyawan)->get(route('provider.index'))->assertStatus(200);
    $this->actingAs($karyawan)->get(route('stok-cabang.index'))->assertStatus(200);
    $this->actingAs($karyawan)->get(route('distribusi.index'))->assertStatus(200);
    $this->actingAs($karyawan)->get(route('penjualan.index'))->assertStatus(200);
    $this->actingAs($karyawan)->get(route('peramalan.index'))->assertStatus(200);
    $this->actingAs($karyawan)->get(route('laporan.index'))->assertStatus(200);
});

test('tombol aksi pada antarmuka blade tersembunyi sesuai hak akses permission', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();
    $admin = User::where('email', 'admin@wijaya.test')->first();
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    // Owner melihat halaman pengguna dan memiliki tombol Tambah Pengguna Baru (Owner ALL AKSES Pengaturan Sistem)
    $responsePenggunaOwner = $this->actingAs($owner)->get(route('pengguna.index'));
    $responsePenggunaOwner->assertOk();
    $responsePenggunaOwner->assertSee('Tambah Pengguna Baru');

    // Admin Pusat tidak memiliki akses ke pengaturan sistem (403)
    $this->actingAs($admin)->get(route('pengguna.index'))->assertForbidden();

    // Owner melihat voucher tetapi tidak melihat tombol Tambah Voucher Baru (Owner Read Only Master Data)
    $responseVoucherOwner = $this->actingAs($owner)->get(route('voucher.index'));
    $responseVoucherOwner->assertOk();
    $responseVoucherOwner->assertDontSee('Tambah Voucher Baru');

    // Admin Pusat melihat voucher dan melihat tombol Tambah Voucher Baru (Admin Pusat CRUD Master Data)
    $responseVoucherAdmin = $this->actingAs($admin)->get(route('voucher.index'));
    $responseVoucherAdmin->assertOk();
    $responseVoucherAdmin->assertSee('Tambah Voucher Baru');

    // Owner melihat stok pusat tetapi tidak melihat tombol Restock Pembelian
    $responseStokOwner = $this->actingAs($owner)->get(route('stok-pusat.index'));
    $responseStokOwner->assertOk();
    $responseStokOwner->assertDontSee('+ Restock Pembelian');

    // Admin Pusat melihat stok pusat dan melihat tombol Restock Pembelian
    $responseStokAdmin = $this->actingAs($admin)->get(route('stok-pusat.index'));
    $responseStokAdmin->assertOk();
    $responseStokAdmin->assertSee('+ Restock Pembelian');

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

test('menu tree dapat diambil berdasarkan hierarki dan role', function () {
    $topMenus = Menu::topLevel()->with('children', 'roles')->get();
    expect($topMenus)->not->toBeEmpty();

    $masterData = $topMenus->firstWhere('nama_menu', 'Master Data');
    expect($masterData)->not->toBeNull()
        ->and($masterData->children->count())->toBeGreaterThan(0);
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
