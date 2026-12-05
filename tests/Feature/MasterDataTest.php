<?php

use App\Models\Cabang;
use App\Models\JenisProvider;
use App\Models\JenisVoucher;
use App\Models\Pemasok;
use App\Models\User;
use App\Models\Voucher;

test('admin pusat dapat mengelola master jenis provider', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();

    $this->actingAs($admin)->get(route('provider.index'))->assertOk()->assertSee('Master Jenis Provider');

    // Tambah provider dengan warna grafik
    $this->actingAs($admin)->post(route('provider.store'), [
        'nama_provider' => 'By.U Digital',
        'warna' => '#06B6D4',
    ])->assertRedirect(route('provider.index'));

    $byu = JenisProvider::where('nama_provider', 'By.U Digital')->first();
    expect($byu)->not->toBeNull()
        ->and($byu->warna)->toBe('#06B6D4');

    // Akses halaman edit
    $this->actingAs($admin)->get(route('provider.edit', $byu->id))->assertOk()->assertSee('Edit Provider');

    // Edit provider & warna
    $this->actingAs($admin)->put(route('provider.update', $byu->id), [
        'nama_provider' => 'By.U Telkomsel',
        'warna' => '#14B8A6',
    ])->assertRedirect(route('provider.index'));
    expect($byu->fresh()->nama_provider)->toBe('By.U Telkomsel')
        ->and($byu->fresh()->warna)->toBe('#14B8A6');

    // Hapus provider
    $this->actingAs($admin)->delete(route('provider.destroy', $byu->id))->assertRedirect(route('provider.index'));
    expect(JenisProvider::where('id', $byu->id)->exists())->toBeFalse();
});

test('admin pusat dapat mengelola master jenis voucher', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();

    $this->actingAs($admin)->get(route('jenis-voucher.index'))->assertOk()->assertSee('Master Jenis Voucher');

    // Tambah jenis voucher
    $this->actingAs($admin)->post(route('jenis-voucher.store'), [
        'nama_jenis' => 'Paket Unlimited Harian',
        'jumlah' => '1 GB / Hari',
        'masa_aktif' => 7,
        'deskripsi' => 'Paket internet harian 7 hari',
    ])->assertRedirect(route('jenis-voucher.index'));

    $jenis = JenisVoucher::where('nama_jenis', 'Paket Unlimited Harian')->first();
    expect($jenis)->not->toBeNull()->and($jenis->masa_aktif)->toBe(7);

    // Akses formulir edit
    $this->actingAs($admin)->get(route('jenis-voucher.edit', $jenis->id))->assertOk()->assertSee('Edit Jenis Voucher');

    // Hapus jenis voucher
    $this->actingAs($admin)->delete(route('jenis-voucher.destroy', $jenis->id))->assertRedirect(route('jenis-voucher.index'));
    expect(JenisVoucher::where('id', $jenis->id)->exists())->toBeFalse();
});

test('admin pusat dapat mengelola data master voucher lengkap dengan relasi', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $prov = JenisProvider::first();
    $jenis = JenisVoucher::first();

    $this->actingAs($admin)->get(route('voucher.index'))->assertOk()->assertSee('Data Master Voucher');

    // Tambah voucher baru
    $response = $this->actingAs($admin)->post(route('voucher.store'), [
        'nama_voucher' => 'Voucher Uji Relasi 50k',
        'provider_id' => $prov->id,
        'jenis_voucher_id' => $jenis->id,
        'harga_modal' => 45000,
        'harga_jual' => 50000,
        'keterangan' => 'Voucher pengetesan relasi',
    ]);

    $response->assertRedirect(route('voucher.index'));

    $voucher = Voucher::where('nama_voucher', 'Voucher Uji Relasi 50k')->first();
    expect($voucher)->not->toBeNull()
        ->and($voucher->provider_id)->toBe($prov->id)
        ->and($voucher->jenis_voucher_id)->toBe($jenis->id)
        ->and($voucher->nama_provider)->toBe($prov->nama_provider);

    // Hapus voucher
    $this->actingAs($admin)->delete(route('voucher.destroy', $voucher->id))->assertRedirect(route('voucher.index'));
    expect(Voucher::where('id', $voucher->id)->exists())->toBeFalse();
});

test('karyawan cabang melihat katalog voucher dalam mode view-only', function () {
    $this->withoutVite();

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    $response = $this->actingAs($karyawan)->get(route('voucher.index'));
    $response->assertOk()
        ->assertSee('Daftar Voucher')
        ->assertSee('Daftar Harga & Tarif Resmi')
        ->assertDontSee('+ Tambah Voucher Baru');
});

test('admin pusat dapat mengelola master pemasok', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();

    $this->actingAs($admin)->get(route('pemasok.index'))->assertOk()->assertSee('Data Pemasok');

    // Tambah pemasok
    $this->actingAs($admin)->post(route('pemasok.store'), [
        'nama' => 'PT Mitra Grosir Voucher',
        'no_hp' => '085512345678',
        'alamat' => 'Jl. Embong Malang No. 99, Surabaya',
    ])->assertRedirect(route('pemasok.index'));

    $pemasok = Pemasok::where('nama', 'PT Mitra Grosir Voucher')->first();
    expect($pemasok)->not->toBeNull();

    // Edit pemasok
    $this->actingAs($admin)->put(route('pemasok.update', $pemasok->id), [
        'nama' => 'PT Mitra Grosir Voucher Prima',
        'no_hp' => '085512345678',
        'alamat' => 'Jl. Embong Malang No. 99, Surabaya',
    ])->assertRedirect(route('pemasok.index'));
    expect($pemasok->fresh()->nama)->toBe('PT Mitra Grosir Voucher Prima');

    // Hapus pemasok
    $this->actingAs($admin)->delete(route('pemasok.destroy', $pemasok->id))->assertRedirect(route('pemasok.index'));
    expect(Pemasok::where('id', $pemasok->id)->exists())->toBeFalse();
});

test('cabang yang memiliki karyawan aktif tidak dapat dihapus', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $cabangDenganKaryawan = Cabang::whereHas('users')->first();

    expect($cabangDenganKaryawan)->not->toBeNull();

    $response = $this->actingAs($admin)->delete(route('cabang.destroy', $cabangDenganKaryawan->id));
    $response->assertSessionHas('error');
    expect(Cabang::where('id', $cabangDenganKaryawan->id)->exists())->toBeTrue();
});
