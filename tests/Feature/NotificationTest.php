<?php

use App\Models\Distribusi;
use App\Models\User;

test('endpoint notifikasi membutuhkan autentikasi pengguna', function () {
    $response = $this->getJson(route('notifications.index'));
    $response->assertUnauthorized();
});

test('endpoint notifikasi mengembalikan struktur json yang valid untuk admin pusat', function () {
    $admin = User::where('email', 'admin@wijaya.test')->first();

    $response = $this->actingAs($admin)->getJson(route('notifications.index'));

    $response->assertOk()
        ->assertJsonStructure([
            'status',
            'data' => [
                'count',
                'has_critical',
                'items',
                'timestamp',
            ],
        ]);
});

test('topbar merender lonceng notifikasi dan badge status untuk pengguna yang login', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();

    $response = $this->actingAs($admin)->get('/dashboard');

    $response->assertOk()
        ->assertSee('topbarNotificationBtn')
        ->assertSee('Notifikasi Operasional');
});

test('notifikasi permohonan baru muncul saat cabang mengajukan permohonan stok', function () {
    $admin = User::where('email', 'admin@wijaya.test')->first();

    // Buat permohonan dummy berstatus Menunggu Konfirmasi jika belum ada
    $distribusi = Distribusi::where('status_pengajuan', 'Menunggu Konfirmasi')->first();
    if (! $distribusi) {
        $distribusi = Distribusi::create([
            'kode_distribusi' => 'DST-TEST-NOTIF',
            'cabang_id' => 1,
            'tanggal_pengajuan' => now(),
            'status_pengajuan' => 'Menunggu Konfirmasi',
            'status_penerimaan' => 'Belum Diterima',
            'diajukan_oleh' => 1,
        ]);
    }

    $response = $this->actingAs($admin)->getJson(route('notifications.index'));
    $response->assertOk();

    $items = $response->json('data.items');
    expect(count($items))->toBeGreaterThan(0);
});
