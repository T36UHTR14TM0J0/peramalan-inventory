<?php

use App\Models\ActivityLog;
use App\Models\Cabang;
use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;

test('admin pusat dan karyawan cabang dilarang mengakses modul pengaturan sistem dan logs (403 forbidden)', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    $this->actingAs($admin)->get('/pengguna')->assertForbidden();
    $this->actingAs($admin)->get('/roles')->assertForbidden();
    $this->actingAs($admin)->get('/permissions')->assertForbidden();
    $this->actingAs($admin)->get('/menus')->assertForbidden();
    $this->actingAs($admin)->get('/logs')->assertForbidden();

    $this->actingAs($karyawan)->get('/pengguna')->assertForbidden();
    $this->actingAs($karyawan)->get('/roles')->assertForbidden();
    $this->actingAs($karyawan)->get('/permissions')->assertForbidden();
    $this->actingAs($karyawan)->get('/menus')->assertForbidden();
    $this->actingAs($karyawan)->get('/logs')->assertForbidden();
});

test('owner dapat mengakses daftar pengguna dan menambah pengguna baru', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();
    $roleKaryawan = Role::where('nama_role', 'Karyawan Cabang')->first();
    $cabang = Cabang::first();

    $this->actingAs($owner)->get('/pengguna')->assertOk()->assertSee('Manajemen Pengguna');

    // Tambah pengguna karyawan cabang valid
    $response = $this->actingAs($owner)->post('/pengguna', [
        'no_karyawan' => 'KRY-TEST-99',
        'name' => 'Siti Aminah',
        'email' => 'siti@wijaya.test',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        'role_id' => $roleKaryawan->id,
        'cabang_id' => $cabang->id,
    ]);

    $response->assertRedirect(route('pengguna.index'));
    expect(User::where('email', 'siti@wijaya.test')->exists())->toBeTrue();
});

test('validasi penambahan pengguna menolak karyawan cabang tanpa cabang penugasan', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();
    $roleKaryawan = Role::where('nama_role', 'Karyawan Cabang')->first();

    $response = $this->actingAs($owner)->post('/pengguna', [
        'name' => 'Tanpa Cabang',
        'email' => 'tanpa@wijaya.test',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        'role_id' => $roleKaryawan->id,
        'cabang_id' => null, // sengaja dikosongkan
    ]);

    $response->assertSessionHasErrors(['cabang_id']);
    expect(User::where('email', 'tanpa@wijaya.test')->exists())->toBeFalse();
});

test('owner tidak dapat menghapus akunnya sendiri', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();

    $response = $this->actingAs($owner)->delete("/pengguna/{$owner->id}");
    $response->assertSessionHas('error');
    expect(User::where('id', $owner->id)->exists())->toBeTrue();
});

test('owner dapat mengelola role dan hak akses', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();

    $this->actingAs($owner)->get('/roles')->assertOk()->assertSee('Role  Hak Akses', false);

    // Form create dengan tree view
    $this->actingAs($owner)->get(route('roles.create'))->assertOk()->assertSee('Struktur Pohon Hak Akses');

    // Tambah role baru
    $perm = Permission::first();
    $response = $this->actingAs($owner)->post('/roles', [
        'nama_role' => 'Kasir Magang',
        'deskripsi' => 'Role sementara kasir',
        'permissions' => [$perm->id],
    ]);

    $response->assertRedirect(route('roles.index'));
    $newRole = Role::where('nama_role', 'Kasir Magang')->first();
    expect($newRole)->not->toBeNull()
        ->and($newRole->permissions->contains($perm->id))->toBeTrue();

    // Form edit dengan tree view
    $this->actingAs($owner)->get(route('roles.edit', $newRole->id))->assertOk()->assertSee('Struktur Pohon Hak Akses');

    // Sistem role tidak boleh dihapus
    $ownerRole = Role::where('nama_role', 'Owner')->first();
    $deleteOwner = $this->actingAs($owner)->delete("/roles/{$ownerRole->id}");
    $deleteOwner->assertSessionHas('error');
    expect(Role::where('nama_role', 'Owner')->exists())->toBeTrue();

    // Role kustom boleh dihapus
    $this->actingAs($owner)->delete("/roles/{$newRole->id}")->assertRedirect(route('roles.index'));
    expect(Role::where('nama_role', 'Kasir Magang')->exists())->toBeFalse();
});

test('owner dapat mengelola struktur menu dinamis', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();

    $this->actingAs($owner)->get('/menus')->assertOk()->assertSee('Manajemen Menu Dinamis');

    // Buat menu baru
    $response = $this->actingAs($owner)->post('/menus', [
        'nama_menu' => 'Menu Uji Coba',
        'route_name' => 'uji.index',
        'icon' => 'bi-star',
        'urutan' => 99,
        'roles' => [$owner->role_id],
    ]);

    $response->assertRedirect(route('menus.index'));
    $menu = Menu::where('nama_menu', 'Menu Uji Coba')->first();
    expect($menu)->not->toBeNull();

    // Hapus menu uji coba
    $this->actingAs($owner)->delete("/menus/{$menu->id}")->assertRedirect(route('menus.index'));
    expect(Menu::where('nama_menu', 'Menu Uji Coba')->exists())->toBeFalse();
});

test('owner dapat mengelola master permission dan auto permission menu', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();

    // Akses daftar permission
    $this->actingAs($owner)->get('/permissions')->assertOk()->assertSee('Manajemen Hak Akses (Permissions)');

    // Tambah permission baru
    $response = $this->actingAs($owner)->post('/permissions', [
        'nama_permission' => 'laporan.audit_khusus',
        'grup' => 'Audit & Kepatuhan',
        'deskripsi' => 'Akses audit khusus untuk eksekutif',
    ]);

    $response->assertRedirect(route('permissions.index'));
    $perm = Permission::where('nama_permission', 'laporan.audit_khusus')->first();
    expect($perm)->not->toBeNull()
        ->and($perm->grup)->toBe('Audit & Kepatuhan');

    // Hapus permission
    $this->actingAs($owner)->delete("/permissions/{$perm->id}")->assertRedirect(route('permissions.index'));
    expect(Permission::where('nama_permission', 'laporan.audit_khusus')->exists())->toBeFalse();

    // Test auto-generate permission saat tambah menu
    $this->actingAs($owner)->post('/menus', [
        'nama_menu' => 'Katalog Promo',
        'route_name' => 'promo.index',
        'icon' => 'bi-tag',
        'urutan' => 50,
        'auto_generate_permissions' => 1,
        'roles' => [$owner->role_id],
    ]);

    expect(Permission::where('nama_permission', 'promo.view')->exists())->toBeTrue()
        ->and(Permission::where('nama_permission', 'promo.create')->exists())->toBeTrue();
});

test('owner dapat melihat audit trail log aktivitas dan detail json', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();

    $this->actingAs($owner)->get('/logs')->assertOk()->assertSee('Log Aktivitas (Audit Trail)');

    $log = ActivityLog::latest('id')->first();
    if ($log) {
        $response = $this->actingAs($owner)->get("/logs/{$log->id}");
        $response->assertOk()
            ->assertJsonStructure(['id', 'aktor', 'role', 'modul', 'aksi', 'deskripsi', 'waktu']);
    }
});
