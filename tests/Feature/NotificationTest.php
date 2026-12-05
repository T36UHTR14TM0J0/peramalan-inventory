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

test('notifikasi yang sudah dibaca tidak muncul lagi untuk pengguna tersebut', function () {
    $admin = User::where('email', 'admin@wijaya.test')->first();
    $owner = User::where('email', 'owner@wijaya.test')->first();

    Distribusi::create([
        'kode_distribusi' => 'DST-READ-TEST',
        'cabang_id' => 1,
        'tanggal_pengajuan' => now(),
        'status_pengajuan' => 'Menunggu Konfirmasi',
        'status_penerimaan' => 'Belum Diterima',
        'diajukan_oleh' => 1,
    ]);

    $initial = $this->actingAs($admin)->getJson(route('notifications.index'))->assertOk();
    $items = $initial->json('data.items');
    expect(count($items))->toBeGreaterThan(0);

    $firstId = $items[0]['id'];

    // Tandai notifikasi pertama sebagai sudah dibaca oleh admin
    $afterRead = $this->actingAs($admin)->postJson(route('notifications.read'), [
        'notification_id' => $firstId,
    ])->assertOk();

    $remainingIds = collect($afterRead->json('data.items'))->pluck('id')->all();
    expect($remainingIds)->not->toContain($firstId);

    // Cek ulang endpoint index untuk admin: tetap tidak muncul
    $recheck = $this->actingAs($admin)->getJson(route('notifications.index'))->assertOk();
    expect(collect($recheck->json('data.items'))->pluck('id')->all())->not->toContain($firstId);

    // Pengguna lain (owner) masih melihat notifikasi tersebut sebelum dia membacanya
    $ownerCheck = $this->actingAs($owner)->getJson(route('notifications.index'))->assertOk();
    expect(collect($ownerCheck->json('data.items'))->pluck('id')->all())->toContain($firstId);

    // Tandai semua notifikasi dibaca oleh admin
    $allIds = collect($recheck->json('data.items'))->pluck('id')->all();
    if ($allIds !== []) {
        $clearAll = $this->actingAs($admin)->postJson(route('notifications.read'), [
            'notification_ids' => $allIds,
        ])->assertOk();
        expect($clearAll->json('data.count'))->toBe(0);
    }
});
