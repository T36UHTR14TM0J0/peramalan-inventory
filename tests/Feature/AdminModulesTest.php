<?php

use App\Models\ActivityLog;
use App\Models\Cabang;
use App\Models\User;

test('admin pusat dan karyawan cabang dilarang mengakses modul pengaturan sistem dan logs (403 forbidden)', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    $this->actingAs($admin)->get('/pengguna')->assertForbidden();
    $this->actingAs($admin)->get('/logs')->assertForbidden();

    $this->actingAs($karyawan)->get('/pengguna')->assertForbidden();
    $this->actingAs($karyawan)->get('/logs')->assertForbidden();
});

test('owner dapat mengakses daftar pengguna dan menambah pengguna baru', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();
    $cabang = Cabang::first();

    $this->actingAs($owner)->get('/pengguna')->assertOk()->assertSee('Manajemen Pengguna');

    // Tambah pengguna karyawan cabang valid
    $response = $this->actingAs($owner)->post('/pengguna', [
        'no_karyawan' => 'KRY-TEST-99',
        'name' => 'Siti Aminah',
        'email' => 'siti@wijaya.test',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        'role' => 'Karyawan Cabang',
        'cabang_id' => $cabang->id,
    ]);

    $response->assertRedirect(route('pengguna.index'));
    expect(User::where('email', 'siti@wijaya.test')->exists())->toBeTrue();
});

test('validasi penambahan pengguna menolak karyawan cabang tanpa cabang penugasan', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();

    $response = $this->actingAs($owner)->post('/pengguna', [
        'name' => 'Tanpa Cabang',
        'email' => 'tanpa@wijaya.test',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        'role' => 'Karyawan Cabang',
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

test('rute modul rbac dinamis sudah dihapus', function () {
    $owner = User::where('email', 'owner@wijaya.test')->first();

    $this->actingAs($owner)->get('/roles')->assertNotFound();
    $this->actingAs($owner)->get('/permissions')->assertNotFound();
    $this->actingAs($owner)->get('/menus')->assertNotFound();
});

test('owner dapat melihat audit trail log aktivitas dan detail json', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();

    $log = ActivityLog::create([
        'user_id' => $owner->id,
        'modul' => 'Auth',
        'aksi' => 'LOGIN',
        'deskripsi' => 'Uji audit trail pemilik sistem',
        'ip_address' => '127.0.0.1',
    ]);

    $this->actingAs($owner)->get('/logs')->assertOk()->assertSee('Uji audit trail pemilik sistem');

    $this->actingAs($owner)->get("/logs/{$log->id}")
        ->assertOk()
        ->assertJsonStructure(['id', 'aktor', 'role', 'modul', 'aksi', 'deskripsi', 'waktu']);
});
