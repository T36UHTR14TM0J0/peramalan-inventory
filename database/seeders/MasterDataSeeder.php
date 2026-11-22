<?php

namespace Database\Seeders;

use App\Models\Cabang;
use App\Models\Distribusi;
use App\Models\DistribusiDetail;
use App\Models\JenisProvider;
use App\Models\JenisVoucher;
use App\Models\Pemasok;
use App\Models\Pembelian;
use App\Models\PembelianDetail;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\StokCabang;
use App\Models\StokPusat;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Providers
        $providers = [
            'Telkomsel',
            'Indosat Ooredoo',
            'XL Axiata',
            'Tri (3)',
            'Smartfren',
            'Axis',
        ];

        $providerModels = [];
        foreach ($providers as $prov) {
            $providerModels[$prov] = JenisProvider::firstOrCreate(['nama_provider' => $prov]);
        }

        // 2. Jenis Voucher
        $jenisList = [
            [
                'nama_jenis' => 'Paket Data 5 GB',
                'jumlah' => '5 GB',
                'masa_aktif' => 30,
                'deskripsi' => 'Paket data internet kuota utama 5 GB',
            ],
            [
                'nama_jenis' => 'Paket Data 10 GB',
                'jumlah' => '10 GB',
                'masa_aktif' => 30,
                'deskripsi' => 'Paket data internet kuota utama 10 GB',
            ],
            [
                'nama_jenis' => 'Paket Data 20 GB',
                'jumlah' => '20 GB',
                'masa_aktif' => 30,
                'deskripsi' => 'Paket data internet kuota utama 20 GB',
            ],
            [
                'nama_jenis' => 'Pulsa Reguler 25.000',
                'jumlah' => '25.000',
                'masa_aktif' => 30,
                'deskripsi' => 'Voucher pulsa reguler nominal 25 ribu',
            ],
            [
                'nama_jenis' => 'Pulsa Reguler 50.000',
                'jumlah' => '50.000',
                'masa_aktif' => 60,
                'deskripsi' => 'Voucher pulsa reguler nominal 50 ribu',
            ],
            [
                'nama_jenis' => 'Pulsa Reguler 100.000',
                'jumlah' => '100.000',
                'masa_aktif' => 90,
                'deskripsi' => 'Voucher pulsa reguler nominal 100 ribu',
            ],
        ];

        $jenisModels = [];
        foreach ($jenisList as $j) {
            $jenisModels[$j['nama_jenis']] = JenisVoucher::firstOrCreate(
                ['nama_jenis' => $j['nama_jenis']],
                $j
            );
        }

        // 3. Pemasok
        $pemasok1 = Pemasok::firstOrCreate(
            ['nama' => 'PT Sinar Distribusi Selular'],
            [
                'no_hp' => '08119876543',
                'alamat' => 'Jl. Basuki Rahmat No. 12, Surabaya',
            ]
        );

        $pemasok2 = Pemasok::firstOrCreate(
            ['nama' => 'CV Wijaya Megah Telecom'],
            [
                'no_hp' => '08123344556',
                'alamat' => 'Jl. Panglima Sudirman No. 88, Malang',
            ]
        );

        // 4. Sample Vouchers
        $sampleVouchers = [
            [
                'nama_voucher' => 'Telkomsel Data Max 10 GB',
                'provider_id' => $providerModels['Telkomsel']->id,
                'jenis_voucher_id' => $jenisModels['Paket Data 10 GB']->id,
                'operator' => 'Telkomsel',
                'harga_modal' => 45000,
                'harga_jual' => 50000,
                'keterangan' => 'Masa aktif 30 hari semua jaringan',
            ],
            [
                'nama_voucher' => 'Indosat Freedom Internet 10 GB',
                'provider_id' => $providerModels['Indosat Ooredoo']->id,
                'jenis_voucher_id' => $jenisModels['Paket Data 10 GB']->id,
                'operator' => 'Indosat Ooredoo',
                'harga_modal' => 38000,
                'harga_jual' => 43000,
                'keterangan' => 'Kuota 24 jam tanpa pembagian',
            ],
            [
                'nama_voucher' => 'XL Xtra Combo 20 GB',
                'provider_id' => $providerModels['XL Axiata']->id,
                'jenis_voucher_id' => $jenisModels['Paket Data 20 GB']->id,
                'operator' => 'XL Axiata',
                'harga_modal' => 52000,
                'harga_jual' => 58000,
                'keterangan' => 'Kuota utama + bonus nelpon',
            ],
            [
                'nama_voucher' => 'Tri AlwaysOn 5 GB',
                'provider_id' => $providerModels['Tri (3)']->id,
                'jenis_voucher_id' => $jenisModels['Paket Data 5 GB']->id,
                'operator' => 'Tri (3)',
                'harga_modal' => 28000,
                'harga_jual' => 32000,
                'keterangan' => 'Masa aktif mengikuti masa aktif kartu',
            ],
        ];

        $voucherModels = [];
        foreach ($sampleVouchers as $v) {
            $voucherModels[$v['nama_voucher']] = Voucher::firstOrCreate(
                ['nama_voucher' => $v['nama_voucher']],
                $v
            );
        }

        $firstVoucher = $voucherModels['Telkomsel Data Max 10 GB'];
        $cabangs = Cabang::all();
        $cabangSby = $cabangs->first();
        $cabangMlg = $cabangs->skip(1)->first() ?? $cabangSby;

        $admin = User::where('email', 'admin@wijaya.test')->first() ?? User::first();
        $karyawan1 = User::where('email', 'karyawan1@wijaya.test')->first() ?? $admin;
        $karyawan2 = User::where('email', 'karyawan2@wijaya.test')->first() ?? $karyawan1;

        // 5. Bersihkan Riwayat Transaksi Lama Agar Tidak Rancu
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        PenjualanDetail::truncate();
        Penjualan::truncate();
        DistribusiDetail::truncate();
        Distribusi::truncate();
        PembelianDetail::truncate();
        Pembelian::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // 6. Inisialisasi Stok Fisik yang Klop dengan Siklus Neraca (Sisa Akhir 211 Unit)
        // Total Pembelian 11.800 Unit - Total Penjualan 11.589 Unit = 211 Unit Sisa Bersih
        foreach ($voucherModels as $v) {
            $isMain = ($v->id === $firstVoucher->id);
            StokPusat::updateOrCreate(['voucher_id' => $v->id], ['stok' => $isMain ? 150 : 80]);
            if ($cabangSby) {
                StokCabang::updateOrCreate(['cabang_id' => $cabangSby->id, 'voucher_id' => $v->id], ['stok' => $isMain ? 40 : 25]);
            }
            if ($cabangMlg && $cabangMlg->id !== $cabangSby?->id) {
                StokCabang::updateOrCreate(['cabang_id' => $cabangMlg->id, 'voucher_id' => $v->id], ['stok' => $isMain ? 21 : 15]);
            }
        }

        // 7. Buat Transaksi Pembelian Bulanan (12 Bulan / Total 11.800 Unit Telkomsel)
        // Kulakan berkala dari Supplier resmi sehingga Laporan Pembelian sinkron
        $monthlyPurchases = [
            1 => 950, 2 => 980, 3 => 920, 4 => 1050, 5 => 940, 6 => 990,
            7 => 960, 8 => 1020, 9 => 950, 10 => 1060, 11 => 1000, 12 => 980,
        ]; // Total = 11.800 Unit

        foreach ($monthlyPurchases as $monthIdx => $qtyBeli) {
            $tglBeli = now()->subMonths(12 - $monthIdx)->startOfMonth()->addDays(2);
            $kodeBeli = 'BL-'.$tglBeli->format('Ym').'-001';

            $totalNominal = $qtyBeli * $firstVoucher->harga_modal;

            $pembelian = Pembelian::create([
                'kode_pembelian' => $kodeBeli,
                'tanggal_pembelian' => $tglBeli,
                'pemasok_id' => ($monthIdx % 2 === 0) ? $pemasok2->id : $pemasok1->id,
                'user_id' => $admin->id,
                'total_pembelian' => $totalNominal,
                'catatan' => 'Pengadaan kulakan stok rutin periode '.$tglBeli->translatedFormat('F Y'),
            ]);

            PembelianDetail::create([
                'pembelian_id' => $pembelian->id,
                'voucher_id' => $firstVoucher->id,
                'jumlah' => $qtyBeli,
                'harga_beli' => $firstVoucher->harga_modal,
                'subtotal' => $totalNominal,
            ]);
        }

        // 8. Buat Transaksi Distribusi Resmi ke Cabang
        if ($cabangSby) {
            $distribusi1 = Distribusi::create([
                'kode_distribusi' => 'DST-202611-SBY',
                'cabang_id' => $cabangSby->id,
                'tanggal_pengajuan' => now()->subDays(10),
                'status_pengajuan' => 'Dikonfirmasi',
                'tanggal_pengiriman' => now()->subDays(8),
                'tanggal_diterima' => now()->subDays(6),
                'status_penerimaan' => 'Sudah Diterima',
                'diajukan_oleh' => $karyawan1->id,
                'disetujui_oleh' => $admin->id,
                'catatan' => 'Distribusi rutin logistik cabang Surabaya Pusat',
            ]);

            DistribusiDetail::create([
                'distribusi_id' => $distribusi1->id,
                'voucher_id' => $firstVoucher->id,
                'jumlah_diminta' => 500,
                'jumlah_dikirim' => 500,
                'jumlah_diterima' => 500,
            ]);
        }

        if ($cabangMlg && $cabangMlg->id !== $cabangSby?->id) {
            $distribusi2 = Distribusi::create([
                'kode_distribusi' => 'DST-202611-MLG',
                'cabang_id' => $cabangMlg->id,
                'tanggal_pengajuan' => now()->subDays(7),
                'status_pengajuan' => 'Dikonfirmasi',
                'tanggal_pengiriman' => now()->subDays(5),
                'tanggal_diterima' => now()->subDays(3),
                'status_penerimaan' => 'Sudah Diterima',
                'diajukan_oleh' => $karyawan2->id,
                'disetujui_oleh' => $admin->id,
                'catatan' => 'Distribusi logistik etalase cabang Malang Kota',
            ]);

            DistribusiDetail::create([
                'distribusi_id' => $distribusi2->id,
                'voucher_id' => $firstVoucher->id,
                'jumlah_diminta' => 300,
                'jumlah_dikirim' => 300,
                'jumlah_diterima' => 300,
            ]);
        }

        // 9. Input 52 Data Deret Waktu Penjualan Riil User (Total 11.589 Unit)
        $penjualan52 = [
            1 => 196, 2 => 241, 3 => 204, 4 => 239, 5 => 162, 6 => 165, 7 => 158, 8 => 247,
            9 => 163, 10 => 201, 11 => 180, 12 => 233, 13 => 183, 14 => 189, 15 => 169, 16 => 300,
            17 => 221, 18 => 209, 19 => 223, 20 => 314, 21 => 219, 22 => 227, 23 => 213, 24 => 296,
            25 => 228, 26 => 198, 27 => 225, 28 => 279, 29 => 173, 30 => 194, 31 => 205, 32 => 278,
            33 => 247, 34 => 205, 35 => 170, 36 => 289, 37 => 206, 38 => 234, 39 => 288, 40 => 320,
            41 => 223, 42 => 216, 43 => 216, 44 => 229, 45 => 218, 46 => 226, 47 => 228, 48 => 322,
            49 => 207, 50 => 201, 51 => 186, 52 => 226,
        ];

        foreach ($penjualan52 as $weekNum => $qtyTotal) {
            // Hitung tanggal mundur 52 minggu dari sekarang
            $tglJual = now()->subWeeks(52 - $weekNum)->startOfWeek()->addDays(2);
            $kodePj = 'PJ-W'.str_pad($weekNum, 2, '0', STR_PAD_LEFT);

            // Pembagian porsi penjualan: ~60% Cabang Surabaya, ~40% Cabang Malang
            // Total gabungan keduanya pas 100% sama dengan angka $qtyTotal
            $qtySby = (int) round($qtyTotal * 0.60);
            $qtyMlg = $qtyTotal - $qtySby;

            // Transaksi 1: Cabang Surabaya Pusat
            $pjSby = Penjualan::create([
                'kode_penjualan' => $kodePj.'-SBY',
                'tanggal_penjualan' => $tglJual,
                'tipe_penjualan' => 'Cabang',
                'cabang_id' => $cabangSby?->id,
                'user_id' => $karyawan1->id,
                'total_penjualan' => $qtySby * $firstVoucher->harga_jual,
                'metode_pembayaran' => ($weekNum % 2 === 0) ? 'QRIS' : 'Tunai',
            ]);

            PenjualanDetail::create([
                'penjualan_id' => $pjSby->id,
                'voucher_id' => $firstVoucher->id,
                'jumlah' => $qtySby,
                'harga_jual' => $firstVoucher->harga_jual,
                'subtotal' => $qtySby * $firstVoucher->harga_jual,
            ]);

            // Transaksi 2: Cabang Malang Kota (jika ada cabang kedua)
            if ($cabangMlg && $cabangMlg->id !== $cabangSby?->id) {
                $pjMlg = Penjualan::create([
                    'kode_penjualan' => $kodePj.'-MLG',
                    'tanggal_penjualan' => $tglJual->copy()->addHours(3),
                    'tipe_penjualan' => 'Cabang',
                    'cabang_id' => $cabangMlg->id,
                    'user_id' => $karyawan2->id,
                    'total_penjualan' => $qtyMlg * $firstVoucher->harga_jual,
                    'metode_pembayaran' => ($weekNum % 3 === 0) ? 'Transfer Bank' : 'Tunai',
                ]);

                PenjualanDetail::create([
                    'penjualan_id' => $pjMlg->id,
                    'voucher_id' => $firstVoucher->id,
                    'jumlah' => $qtyMlg,
                    'harga_jual' => $firstVoucher->harga_jual,
                    'subtotal' => $qtyMlg * $firstVoucher->harga_jual,
                ]);
            }
        }
    }
}
