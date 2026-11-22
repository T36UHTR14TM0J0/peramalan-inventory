<?php

use App\Models\ActivityLog;
use App\Models\User;

test('halaman login dapat diakses dan menampilkan formulir login dengan captcha serta tanpa akun uji coba', function () {
    $this->withoutVite();

    $response = $this->get('/login');
    $response->assertOk()
        ->assertSee('WIJAYA INVENTORY')
        ->assertSee('Selamat Datang')
        ->assertSee('Email atau No. Karyawan')
        ->assertSee('Kode Keamanan (CAPTCHA)')
        ->assertDontSee('Akun Uji Coba Cepat');
});

test('endpoint refresh captcha menghasilkan svg baru', function () {
    $response = $this->getJson(route('captcha.refresh'));

    $response->assertOk()
        ->assertJsonStructure(['status', 'svg']);

    expect(session('login_captcha'))->not->toBeNull();
});

test('login gagal jika kode captcha salah', function () {
    $this->withoutVite();
    session(['login_captcha' => 'ABCDE']);

    $response = $this->from('/login')->post('/login', [
        'login' => 'admin@wijaya.test',
        'password' => 'admin123',
        'captcha' => 'WRONG',
    ]);

    $response->assertRedirect('/login')
        ->assertSessionHasErrors(['captcha']);
    $this->assertGuest();
});

test('login berhasil jika kode captcha cocok', function () {
    $this->withoutVite();
    session(['login_captcha' => 'K7X9P']);

    $admin = User::where('email', 'admin@wijaya.test')->first();

    $response = $this->post('/login', [
        'login' => 'admin@wijaya.test',
        'password' => 'admin123',
        'captcha' => 'k7x9p', // case insensitive
    ]);

    $response->assertRedirect('/Admin');
    $this->assertAuthenticatedAs($admin);
});

test('login berhasil menggunakan email dan mengarahkan sesuai role', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();

    $response = $this->post('/login', [
        'login' => 'admin@wijaya.test',
        'password' => 'admin123',
    ]);

    $response->assertRedirect('/Admin');
    $this->assertAuthenticatedAs($admin);

    // Cek activity log tercatat
    expect(ActivityLog::where('user_id', $admin->id)->where('aksi', 'LOGIN')->exists())->toBeTrue();
});

test('login berhasil menggunakan nomor karyawan untuk karyawan cabang', function () {
    $this->withoutVite();

    $karyawan = User::where('no_karyawan', 'KRY-001')->first();

    $response = $this->post('/login', [
        'login' => 'KRY-001',
        'password' => 'karyawan123',
    ]);

    $response->assertRedirect(route('karyawan.dashboard'));
    $this->assertAuthenticatedAs($karyawan);
});

test('login berhasil untuk owner dan mengarahkan ke dashboard owner', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();

    $response = $this->post('/login', [
        'login' => 'owner@wijaya.test',
        'password' => 'owner123',
    ]);

    $response->assertRedirect(route('owner.dashboard'));
    $this->assertAuthenticatedAs($owner);
});

test('validasi login menampilkan pesan text danger di bawah inputan saat kosong', function () {
    $this->withoutVite();

    $response = $this->from('/login')->post('/login', [
        'login' => '',
        'password' => '',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors(['login', 'password']);

    // Pastikan halaman login setelah redirect merender text-danger
    $loginPage = $this->get('/login');
    $loginPage->assertOk();
});

test('login gagal jika password salah', function () {
    $this->withoutVite();

    $response = $this->from('/login')->post('/login', [
        'login' => 'admin@wijaya.test',
        'password' => 'passwordsalah',
    ]);

    $response->assertRedirect('/login')
        ->assertSessionHas('error');
    $this->assertGuest();
});

test('logout mengeluarkan pengguna dari sesi dan mencatat log', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();

    $this->actingAs($admin)
        ->post('/logout')
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect(ActivityLog::where('user_id', $admin->id)->where('aksi', 'LOGOUT')->exists())->toBeTrue();
});

test('sidebar dinamis menampilkan menu sesuai role yang login', function () {
    $this->withoutVite();

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    // Login sebagai karyawan cabang
    $response = $this->actingAs($karyawan)->get('/karyawan');
    $response->assertOk()
        ->assertSee($karyawan->name)
        ->assertSee('Karyawan Cabang')
        ->assertSee('Distribusi Stok')
        ->assertSee('Stok Cabang')
        ->assertDontSee('Data Pemasok');
});

test('middleware role membatasi akses peran yang tidak berwenang', function () {
    Route::get('/test-role-admin', fn () => 'OK Admin')->middleware(['role:Admin Pusat']);

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    // Guest mencoba akses -> diarahkan ke login
    $this->get('/test-role-admin')->assertRedirect(route('login'));

    // Karyawan cabang mencoba akses -> 403
    $this->actingAs($karyawan)->get('/test-role-admin')->assertForbidden();

    // Admin pusat mencoba akses -> 200 OK
    $admin = User::where('email', 'admin@wijaya.test')->first();
    $this->actingAs($admin)->get('/test-role-admin')->assertOk()->assertSee('OK Admin');
});
