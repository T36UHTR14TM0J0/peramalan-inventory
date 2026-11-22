<?php

use App\Models\Cabang;
use App\Models\Distribusi;
use App\Models\User;

test('timezone aplikasi menggunakan WIB', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta')
        ->and(date_default_timezone_get())->toBe('Asia/Jakarta');
});

test('waktu pengiriman ditampilkan sesuai WIB', function () {
    $this->withoutVite();

    $cabang = Cabang::first();
    $user = User::first();

    Distribusi::create([
        'kode_distribusi' => 'DST-TEST-TZ',
        'cabang_id' => $cabang->id,
        'tanggal_pengajuan' => '2026-11-20 09:15:00',
        'status_pengajuan' => 'Menunggu Konfirmasi',
        'status_penerimaan' => 'Belum Diterima',
        'diajukan_oleh' => $user->id,
    ]);

    $this->actingAs($user)->get(route('distribusi.index'))
        ->assertOk()
        ->assertSee('20 Nov 2026')
        ->assertSee('09:15 WIB');
});
