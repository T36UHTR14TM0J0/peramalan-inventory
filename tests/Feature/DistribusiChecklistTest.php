<?php

use App\Models\Distribusi;
use App\Models\StokCabang;
use App\Models\StokPusat;
use App\Models\User;
use App\Models\Voucher;

test('checklist penerimaan kurang menambah stok fisik cabang yang sesuai, menunggu susulan pusat, lalu selesai saat susulan tiba', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    $cabang = $karyawan->cabang;
    $voucher = Voucher::first();

    StokPusat::updateOrCreate(['voucher_id' => $voucher->id], ['stok' => 200]);
    $stokCabangAwal = StokCabang::firstOrCreate(
        ['cabang_id' => $cabang->id, 'voucher_id' => $voucher->id],
        ['stok' => 0]
    )->stok;

    // 1. Ajukan, setujui, dan kirim 100 unit
    $this->actingAs($karyawan)->post(route('distribusi.store'), [
        'cabang_id' => $cabang->id,
        'items' => [['voucher_id' => $voucher->id, 'jumlah_diminta' => 100]],
    ])->assertRedirect(route('distribusi.index'));

    $distribusi = Distribusi::where('cabang_id', $cabang->id)->latest('id')->first();
    $detail = $distribusi->details->first();

    $this->actingAs($admin)->post(route('distribusi.konfirmasi', $distribusi->id), [
        'aksi' => 'setuju',
        'items' => [$detail->id => ['jumlah_dikirim' => 100]],
    ])->assertRedirect(route('distribusi.show', $distribusi->id));

    $this->actingAs($admin)->post(route('distribusi.kirim', $distribusi->id))
        ->assertRedirect(route('distribusi.show', $distribusi->id));

    expect(StokPusat::where('voucher_id', $voucher->id)->first()->stok)->toBe(100);

    // 2. Cabang checklist Kurang: terima 90, minta kekurangan 10
    $this->actingAs($karyawan)->post(route('distribusi.terima', $distribusi->id), [
        'items' => [
            $detail->id => [
                'status_checklist' => 'Kurang',
                'jumlah_diterima' => 90,
                'catatan_checklist' => 'Fisik hanya datang 90, kurang 10 pcs mohon disusulkan',
            ],
        ],
    ])->assertRedirect(route('distribusi.show', $distribusi->id));

    $distribusi->refresh();
    $detail->refresh();

    expect($distribusi->status_penerimaan)->toBe('Menunggu Kekurangan')
        ->and($detail->status_checklist)->toBe('Kurang')
        ->and($detail->jumlah_diterima)->toBe(90)
        ->and(StokCabang::where('cabang_id', $cabang->id)->where('voucher_id', $voucher->id)->first()->stok)
        ->toBe($stokCabangAwal + 90);

    // 3. Pusat tindak lanjut kirim susulan tanpa potong stok lagi (barang tertinggal di gudang)
    $this->actingAs($admin)->post(route('distribusi.tindak-lanjut', $distribusi->id), [
        'aksi_tindak_lanjut' => 'kirim_susulan_tanpa_potong',
    ])->assertRedirect(route('distribusi.show', $distribusi->id));

    expect($distribusi->fresh()->status_penerimaan)->toBe('Pengiriman Susulan')
        ->and(StokPusat::where('voucher_id', $voucher->id)->first()->stok)->toBe(100);

    // 4. Cabang menerima susulan 10 unit (Sesuai) -> total 100 dan status Sudah Diterima
    $this->actingAs($karyawan)->post(route('distribusi.terima', $distribusi->id), [
        'items' => [
            $detail->id => [
                'status_checklist' => 'Sesuai',
                'jumlah_diterima' => 10,
                'catatan_checklist' => 'Susulan 10 unit sudah lengkap',
            ],
        ],
    ])->assertRedirect(route('distribusi.show', $distribusi->id));

    expect($distribusi->fresh()->status_penerimaan)->toBe('Sudah Diterima')
        ->and($detail->fresh()->jumlah_diterima)->toBe(100)
        ->and(StokCabang::where('cabang_id', $cabang->id)->where('voucher_id', $voucher->id)->first()->stok)
        ->toBe($stokCabangAwal + 100);
});

test('checklist barang tidak sesuai mengembalikan barang tanpa menambah stok cabang dan pusat dapat mengembalikan ke stok pusat', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    $cabang = $karyawan->cabang;
    $voucher = Voucher::first();

    StokPusat::updateOrCreate(['voucher_id' => $voucher->id], ['stok' => 100]);
    $stokCabangAwal = StokCabang::firstOrCreate(
        ['cabang_id' => $cabang->id, 'voucher_id' => $voucher->id],
        ['stok' => 0]
    )->stok;

    $this->actingAs($karyawan)->post(route('distribusi.store'), [
        'cabang_id' => $cabang->id,
        'items' => [['voucher_id' => $voucher->id, 'jumlah_diminta' => 40]],
    ]);

    $distribusi = Distribusi::where('cabang_id', $cabang->id)->latest('id')->first();
    $detail = $distribusi->details->first();

    $this->actingAs($admin)->post(route('distribusi.konfirmasi', $distribusi->id), [
        'aksi' => 'setuju',
        'items' => [$detail->id => ['jumlah_dikirim' => 40]],
    ]);
    $this->actingAs($admin)->post(route('distribusi.kirim', $distribusi->id));

    expect(StokPusat::where('voucher_id', $voucher->id)->first()->stok)->toBe(60);

    // Wajib catatan jika Tidak Sesuai
    $this->actingAs($karyawan)->post(route('distribusi.terima', $distribusi->id), [
        'items' => [
            $detail->id => [
                'status_checklist' => 'Tidak Sesuai',
                'jumlah_diterima' => 0,
            ],
        ],
    ])->assertSessionHas('error');

    // Checklist Tidak Sesuai dengan catatan -> stok cabang tidak bertambah, status Menunggu Kekurangan
    $this->actingAs($karyawan)->post(route('distribusi.terima', $distribusi->id), [
        'items' => [
            $detail->id => [
                'status_checklist' => 'Tidak Sesuai',
                'jumlah_diterima' => 0,
                'catatan_checklist' => 'Salah kirim Indosat, barang dikembalikan ke kurir',
            ],
        ],
    ])->assertRedirect(route('distribusi.show', $distribusi->id));

    expect($distribusi->fresh()->status_penerimaan)->toBe('Menunggu Kekurangan')
        ->and(StokCabang::where('cabang_id', $cabang->id)->where('voucher_id', $voucher->id)->first()->stok)
        ->toBe($stokCabangAwal);

    // Pusat menutup dengan mengembalikan sisa ke stok pusat
    $this->actingAs($admin)->post(route('distribusi.tindak-lanjut', $distribusi->id), [
        'aksi_tindak_lanjut' => 'kembalikan_ke_pusat',
    ])->assertRedirect(route('distribusi.show', $distribusi->id));

    expect($distribusi->fresh()->status_penerimaan)->toBe('Sudah Diterima')
        ->and(StokPusat::where('voucher_id', $voucher->id)->first()->stok)->toBe(100);
});

test('validasi penerimaan menolak jumlah diterima melebihi jumlah dikirim', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    $cabang = $karyawan->cabang;
    $voucher = Voucher::first();

    StokPusat::updateOrCreate(['voucher_id' => $voucher->id], ['stok' => 100]);

    $this->actingAs($karyawan)->post(route('distribusi.store'), [
        'cabang_id' => $cabang->id,
        'items' => [['voucher_id' => $voucher->id, 'jumlah_diminta' => 25]],
    ]);

    $distribusi = Distribusi::where('cabang_id', $cabang->id)->latest('id')->first();
    $detail = $distribusi->details->first();

    $this->actingAs($admin)->post(route('distribusi.konfirmasi', $distribusi->id), [
        'aksi' => 'setuju',
        'items' => [$detail->id => ['jumlah_dikirim' => 25]],
    ]);
    $this->actingAs($admin)->post(route('distribusi.kirim', $distribusi->id));

    $this->actingAs($karyawan)->post(route('distribusi.terima', $distribusi->id), [
        'items' => [
            $detail->id => [
                'status_checklist' => 'Sesuai',
                'jumlah_diterima' => 30,
            ],
        ],
    ])->assertSessionHas('error');

    expect($distribusi->fresh()->status_penerimaan)->toBe('Belum Diterima');
});
