<?php

use App\Models\Cabang;
use App\Models\Distribusi;
use App\Models\Pemasok;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\StokCabang;
use App\Models\StokPusat;
use App\Models\User;
use App\Models\Voucher;

test('transaksi pembelian dari pemasok menambah persediaan stok pusat otomatis', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();

    // Verifikasi tombol tambah pembelian dan footer pagination tersedia di halaman index
    $indexResponse = $this->actingAs($admin)->get(route('pembelian.index'));
    $indexResponse->assertOk();
    $indexResponse->assertSee('Input Barang Masuk Baru');
    $indexResponse->assertSee(route('pembelian.create'));
    $indexResponse->assertSee('pagination-wrapper');
    $indexResponse->assertSee('catatan barang masuk');

    $pemasok = Pemasok::first();
    $voucher = Voucher::first();

    $stokAwal = StokPusat::firstOrCreate(['voucher_id' => $voucher->id], ['stok' => 0])->stok;

    $response = $this->actingAs($admin)->post(route('pembelian.store'), [
        'pemasok_id' => $pemasok->id,
        'tanggal_pembelian' => now()->toDateString(),
        'items' => [
            [
                'voucher_id' => $voucher->id,
                'jumlah' => 100,
                'harga_beli' => 45000,
            ],
        ],
    ]);

    $response->assertRedirect(route('pembelian.index'));

    $stokAkhir = StokPusat::where('voucher_id', $voucher->id)->first()->stok;
    expect($stokAkhir)->toBe($stokAwal + 100);

    expect(Pembelian::where('pemasok_id', $pemasok->id)->latest('id')->first()->total_pembelian)->toBe(4500000);
    expect($voucher->fresh()->harga_modal)->toBe(45000);
});

test('siklus lengkap distribusi: pengajuan cabang validasi stok otomatis -> langsung dikonfirmasi -> kirim -> terima fisik', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    $cabang = $karyawan->cabang;
    $voucher = Voucher::first();

    // 1. Pastikan pusat punya stok
    StokPusat::updateOrCreate(['voucher_id' => $voucher->id], ['stok' => 200]);
    $stokCabangAwal = StokCabang::firstOrCreate(['cabang_id' => $cabang->id, 'voucher_id' => $voucher->id], ['stok' => 0])->stok;

    // 2a. Pengajuan dengan jumlah 0 harus ditolak validasi
    $jumlahDistribusiSebelum = Distribusi::where('cabang_id', $cabang->id)->count();

    $pengajuanNol = $this->actingAs($karyawan)->post(route('distribusi.store'), [
        'cabang_id' => $cabang->id,
        'catatan' => 'Minta jumlah 0',
        'items' => [
            [
                'voucher_id' => $voucher->id,
                'jumlah_diminta' => 0,
            ],
        ],
    ]);
    $pengajuanNol->assertSessionHasErrors('items.0.jumlah_diminta');
    expect(Distribusi::where('cabang_id', $cabang->id)->count())->toBe($jumlahDistribusiSebelum);

    // 2b. Jika stok pusat kosong (0), atau stok 1, atau pengajuan melebihi 80% stok tersedia (sisa < 20%), pengajuan ditolak sistem

    StokPusat::updateOrCreate(['voucher_id' => $voucher->id], ['stok' => 0]);
    $pengajuanStokKosong = $this->actingAs($karyawan)->post(route('distribusi.store'), [
        'cabang_id' => $cabang->id,
        'catatan' => 'Minta saat stok kosong',
        'items' => [
            [
                'voucher_id' => $voucher->id,
                'jumlah_diminta' => 1,
            ],
        ],
    ]);
    $pengajuanStokKosong->assertSessionHas('error');

    StokPusat::updateOrCreate(['voucher_id' => $voucher->id], ['stok' => 1]);
    $pengajuanStokSatu = $this->actingAs($karyawan)->post(route('distribusi.store'), [
        'cabang_id' => $cabang->id,
        'catatan' => 'Minta habiskan stok 1',
        'items' => [
            [
                'voucher_id' => $voucher->id,
                'jumlah_diminta' => 1,
            ],
        ],
    ]);
    $pengajuanStokSatu->assertSessionHas('error');

    // Stok 50 -> sisa minimal 20% dari 50 = 10, maksimal pengajuan = 40; 41 harus ditolak
    StokPusat::updateOrCreate(['voucher_id' => $voucher->id], ['stok' => 50]);
    $pengajuanDitolakBatas20 = $this->actingAs($karyawan)->post(route('distribusi.store'), [
        'cabang_id' => $cabang->id,
        'catatan' => 'Minta 41 dari stok 50',
        'items' => [
            [
                'voucher_id' => $voucher->id,
                'jumlah_diminta' => 41,
            ],
        ],
    ]);
    $pengajuanDitolakBatas20->assertSessionHas('error');
    expect(Distribusi::where('cabang_id', $cabang->id)->count())->toBe($jumlahDistribusiSebelum);

    // Kembalikan stok pusat 200 untuk lanjut ke siklus pengiriman
    StokPusat::updateOrCreate(['voucher_id' => $voucher->id], ['stok' => 200]);

    // 2b. Jika stok pusat tersedia dan memenuhi minimal sisa 20%, pengajuan langsung berstatus Dikonfirmasi
    $pengajuan = $this->actingAs($karyawan)->post(route('distribusi.store'), [
        'cabang_id' => $cabang->id,
        'catatan' => 'Kebutuhan weekend',
        'items' => [
            [
                'voucher_id' => $voucher->id,
                'jumlah_diminta' => 50,
            ],
        ],
    ]);
    $pengajuan->assertRedirect(route('distribusi.index'));

    $distribusi = Distribusi::where('cabang_id', $cabang->id)->latest('id')->first();
    $detail = $distribusi->details->first();
    expect($distribusi->status_pengajuan)->toBe('Dikonfirmasi')
        ->and($detail->jumlah_dikirim)->toBe(50);

    // 3. Admin Pusat langsung dapat mengirim barang fisik (potong stok pusat)
    $this->actingAs($admin)->post(route('distribusi.kirim', $distribusi->id))
        ->assertRedirect(route('distribusi.show', $distribusi->id));

    expect(StokPusat::where('voucher_id', $voucher->id)->first()->stok)->toBe(150)
        ->and($distribusi->fresh()->tanggal_pengiriman)->not->toBeNull();

    // 4. Karyawan Cabang menerima fisik voucher (tambah stok cabang)
    $this->actingAs($karyawan)->post(route('distribusi.terima', $distribusi->id), [
        'items' => [
            $detail->id => ['jumlah_diterima' => 50],
        ],
    ])->assertRedirect(route('distribusi.show', $distribusi->id));

    expect($distribusi->fresh()->status_penerimaan)->toBe('Sudah Diterima')
        ->and(StokCabang::where('cabang_id', $cabang->id)->where('voucher_id', $voucher->id)->first()->stok)
        ->toBe($stokCabangAwal + 50);
});

test('penjualan langsung pusat memotong stok gudang pusat', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();

    // Verifikasi tombol tambah penjualan tersedia di halaman index
    $indexResponse = $this->actingAs($admin)->get(route('penjualan.index'));
    $indexResponse->assertOk();
    $indexResponse->assertSee('Catat Barang Keluar Baru');
    $indexResponse->assertSee(route('penjualan.create'));

    $voucher = Voucher::first();

    StokPusat::updateOrCreate(['voucher_id' => $voucher->id], ['stok' => 50]);

    $response = $this->actingAs($admin)->post(route('penjualan.store'), [
        'tanggal_penjualan' => now()->toDateTimeString(),
        'items' => [
            [
                'voucher_id' => $voucher->id,
                'jumlah' => 5,
                'harga_jual' => 50000,
            ],
        ],
    ]);

    $penjualan = Penjualan::latest('id')->first();
    $response->assertRedirect(route('penjualan.struk', $penjualan->id));

    expect(StokPusat::where('voucher_id', $voucher->id)->first()->stok)->toBe(45);
    expect($penjualan->tipe_penjualan)->toBe('Pusat')
        ->and($penjualan->cabang_id)->toBeNull();
});

test('penjualan di cabang memotong stok cabang yang bersangkutan', function () {
    $this->withoutVite();

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    $voucher = Voucher::first();
    $cabang = $karyawan->cabang;

    StokCabang::updateOrCreate(['cabang_id' => $cabang->id, 'voucher_id' => $voucher->id], ['stok' => 30]);

    $response = $this->actingAs($karyawan)->post(route('penjualan.store'), [
        'tanggal_penjualan' => now()->toDateTimeString(),
        'items' => [
            [
                'voucher_id' => $voucher->id,
                'jumlah' => 4,
                'harga_jual' => 50000,
            ],
        ],
    ]);

    $penjualan = Penjualan::latest('id')->first();
    $response->assertRedirect(route('penjualan.struk', $penjualan->id));

    expect(StokCabang::where('cabang_id', $cabang->id)->where('voucher_id', $voucher->id)->first()->stok)->toBe(26);
    expect($penjualan->tipe_penjualan)->toBe('Cabang')
        ->and($penjualan->cabang_id)->toBe($cabang->id);
});

test('halaman peramalan dan laporan dapat diakses dengan baik', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();

    $this->actingAs($admin)->get(route('peramalan.index'))->assertOk()
        ->assertSee('Peramalan Kebutuhan Stok');

    $this->actingAs($admin)->get(route('laporan.index'))->assertOk()
        ->assertSee('Laporan Operasional Terpadu');

    // Pengujian ekspor PDF, Excel, dan Word
    $this->actingAs($admin)->get(route('laporan.export.pdf', ['jenis' => 'penjualan']))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($admin)->get(route('laporan.export.excel', ['jenis' => 'penjualan']))
        ->assertOk();

    $this->actingAs($admin)->get(route('laporan.export.word', ['jenis' => 'penjualan']))
        ->assertOk();
});

test('admin pusat dapat mengakses dan memfilter stok gudang pusat', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();

    $response = $this->actingAs($admin)->get(route('stok-pusat.index'));
    $response->assertOk()
        ->assertSee('Stok Gudang Pusat')
        ->assertSee('Persediaan Fisik Gudang Pusat');

    // Filter status
    $this->actingAs($admin)->get(route('stok-pusat.index', ['status' => 'aman']))->assertOk();
    $this->actingAs($admin)->get(route('stok-pusat.index', ['status' => 'menipis']))->assertOk();
    $this->actingAs($admin)->get(route('stok-pusat.index', ['status' => 'habis']))->assertOk();
});

test('cetak struk penjualan menampilkan format standar POS dan membatasi akses cabang lain', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    $voucher = Voucher::first();

    StokPusat::updateOrCreate(['voucher_id' => $voucher->id], ['stok' => 20]);

    // Simpan barang keluar tanpa pembayaran (nilai barang Rp 60.000 otomatis dihitung)
    $storeResponse = $this->actingAs($admin)->post(route('penjualan.store'), [
        'tanggal_penjualan' => now()->toDateTimeString(),
        'catatan' => 'Pengambilan counter utama',
        'items' => [
            [
                'voucher_id' => $voucher->id,
                'jumlah' => 2,
                'harga_jual' => 30000,
            ],
        ],
    ]);

    $penjualanPusat = Penjualan::latest('id')->first();
    $storeResponse->assertRedirect(route('penjualan.struk', $penjualanPusat->id));

    expect($penjualanPusat->total_penjualan)->toBe(60000);

    $this->actingAs($admin)->get(route('penjualan.index'))
        ->assertOk()
        ->assertSee(route('penjualan.struk', $penjualanPusat->id));

    $this->actingAs($admin)->get(route('penjualan.show', $penjualanPusat->id))
        ->assertOk()
        ->assertSee(route('penjualan.struk', $penjualanPusat->id))
        ->assertSee('Rp 60.000')
        ->assertDontSee('Metode Pembayaran')
        ->assertDontSee('Kembalian:');

    $this->actingAs($admin)->get(route('penjualan.struk', $penjualanPusat->id))
        ->assertOk()
        ->assertSee('WIJAYA INVENTORY')
        ->assertSee('No. Struk')
        ->assertSee($penjualanPusat->kode_penjualan)
        ->assertSee($voucher->nama_voucher)
        ->assertSee('TOTAL NILAI')
        ->assertSee('Rp 60.000')
        ->assertSee('BUKTI BARANG KELUAR')
        ->assertDontSee('KEMBALIAN');

    // Karyawan cabang tidak boleh mencetak struk barang keluar Pusat / cabang lain
    $this->actingAs($karyawan)->get(route('penjualan.struk', $penjualanPusat->id))
        ->assertForbidden();
});

test('pencatatan barang keluar menolak item dengan jumlah nol pada validasi server dan menyediakan validasi form', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $voucher = Voucher::first();

    StokPusat::updateOrCreate(['voucher_id' => $voucher->id], ['stok' => 25]);
    $jumlahPenjualanSebelum = Penjualan::count();

    $this->actingAs($admin)->get(route('penjualan.create'))
        ->assertOk()
        ->assertSee('Jumlah barang keluar tidak boleh 0 atau kurang dari 1 unit.');

    $response = $this->actingAs($admin)->post(route('penjualan.store'), [
        'tanggal_penjualan' => now()->toDateTimeString(),
        'items' => [
            [
                'voucher_id' => $voucher->id,
                'jumlah' => 0,
                'harga_jual' => 50000,
            ],
        ],
    ]);

    $response->assertSessionHasErrors('items.0.jumlah');
    expect(Penjualan::count())->toBe($jumlahPenjualanSebelum);
    expect(StokPusat::where('voucher_id', $voucher->id)->first()->stok)->toBe(25);
});
