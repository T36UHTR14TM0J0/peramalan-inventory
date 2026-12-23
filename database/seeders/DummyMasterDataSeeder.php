<?php

namespace Database\Seeders;

use App\Models\Cabang;
use App\Models\JenisProvider;
use App\Models\JenisVoucher;
use App\Models\Pemasok;
use App\Models\StokCabang;
use App\Models\StokPusat;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DummyMasterDataSeeder extends Seeder
{
    /**
     * Seeder master data dummy untuk kebutuhan pengujian fitur aplikasi.
     * Bersifat idempotent (firstOrCreate) dan tidak menghapus data transaksi yang sudah ada.
     */
    public function run(): void
    {
        // 1. Master Provider (beserta warna grafik)
        $providersData = [
            ['nama_provider' => 'Telkomsel', 'warna' => '#EF4444'],
            ['nama_provider' => 'Indosat Ooredoo', 'warna' => '#F59E0B'],
            ['nama_provider' => 'XL Axiata', 'warna' => '#2563EB'],
            ['nama_provider' => 'Tri (3)', 'warna' => '#10B981'],
            ['nama_provider' => 'Smartfren', 'warna' => '#EC4899'],
            ['nama_provider' => 'Axis', 'warna' => '#8B5CF6'],
            ['nama_provider' => 'by.U', 'warna' => '#06B6D4'],
        ];

        $providers = [];
        foreach ($providersData as $item) {
            $prov = JenisProvider::firstOrCreate(
                ['nama_provider' => $item['nama_provider']],
                ['warna' => $item['warna']]
            );
            if (empty($prov->warna)) {
                $prov->update(['warna' => $item['warna']]);
            }
            $providers[$item['nama_provider']] = $prov;
        }

        // 2. Master Jenis Voucher
        $jenisData = [
            ['nama_jenis' => 'Paket Data 3 GB', 'jumlah' => '3 GB', 'masa_aktif' => 30, 'deskripsi' => 'Paket internet kuota utama 3 GB'],
            ['nama_jenis' => 'Paket Data 5 GB', 'jumlah' => '5 GB', 'masa_aktif' => 30, 'deskripsi' => 'Paket internet kuota utama 5 GB'],
            ['nama_jenis' => 'Paket Data 10 GB', 'jumlah' => '10 GB', 'masa_aktif' => 30, 'deskripsi' => 'Paket internet kuota utama 10 GB'],
            ['nama_jenis' => 'Paket Data 20 GB', 'jumlah' => '20 GB', 'masa_aktif' => 30, 'deskripsi' => 'Paket internet kuota utama 20 GB'],
            ['nama_jenis' => 'Paket Data 50 GB', 'jumlah' => '50 GB', 'masa_aktif' => 30, 'deskripsi' => 'Paket internet kuota besar 50 GB'],
            ['nama_jenis' => 'Pulsa Reguler 25.000', 'jumlah' => '25.000', 'masa_aktif' => 30, 'deskripsi' => 'Voucher pulsa reguler nominal Rp 25.000'],
            ['nama_jenis' => 'Pulsa Reguler 50.000', 'jumlah' => '50.000', 'masa_aktif' => 60, 'deskripsi' => 'Voucher pulsa reguler nominal Rp 50.000'],
            ['nama_jenis' => 'Pulsa Reguler 100.000', 'jumlah' => '100.000', 'masa_aktif' => 90, 'deskripsi' => 'Voucher pulsa reguler nominal Rp 100.000'],
        ];

        $jenisVouchers = [];
        foreach ($jenisData as $item) {
            $jenisVouchers[$item['nama_jenis']] = JenisVoucher::firstOrCreate(
                ['nama_jenis' => $item['nama_jenis']],
                $item
            );
        }

        // 3. Master Cabang Dummy Pengujian
        $cabangsData = [
            [
                'nama_cabang' => 'Cabang Surabaya Pusat',
                'no_telepon' => '081234567890',
                'alamat_jalan' => 'Jl. Pemuda No. 45',
                'rt' => '01',
                'rw' => '02',
                'kelurahan' => 'Embong Kaliasin',
                'kecamatan' => 'Genteng',
                'kabupaten_kota' => 'Surabaya',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '60271',
            ],
            [
                'nama_cabang' => 'Cabang Malang Kota',
                'no_telepon' => '081234567891',
                'alamat_jalan' => 'Jl. Ijen No. 12',
                'rt' => '03',
                'rw' => '04',
                'kelurahan' => 'Oro-oro Dowo',
                'kecamatan' => 'Klojen',
                'kabupaten_kota' => 'Malang',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '65119',
            ],
            [
                'nama_cabang' => 'Cabang Sidoarjo Alun-Alun',
                'no_telepon' => '081234567892',
                'alamat_jalan' => 'Jl. Ahmad Yani No. 27',
                'rt' => '02',
                'rw' => '01',
                'kelurahan' => 'Sidokumpul',
                'kecamatan' => 'Sidoarjo',
                'kabupaten_kota' => 'Sidoarjo',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '61212',
            ],
            [
                'nama_cabang' => 'Cabang Gresik Kota Baru',
                'no_telepon' => '081234567893',
                'alamat_jalan' => 'Jl. Kalimantan No. 105',
                'rt' => '04',
                'rw' => '03',
                'kelurahan' => 'Yosowilangun',
                'kecamatan' => 'Manyar',
                'kabupaten_kota' => 'Gresik',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '61151',
            ],
            [
                'nama_cabang' => 'Cabang Kediri Pare',
                'no_telepon' => '081234567894',
                'alamat_jalan' => 'Jl. Brawijaya No. 64',
                'rt' => '05',
                'rw' => '02',
                'kelurahan' => 'Tulungrejo',
                'kecamatan' => 'Pare',
                'kabupaten_kota' => 'Kediri',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '64212',
            ],
        ];

        $cabangs = [];
        foreach ($cabangsData as $item) {
            $cabangs[$item['nama_cabang']] = Cabang::firstOrCreate(
                ['nama_cabang' => $item['nama_cabang']],
                $item
            );
        }

        // 4. Master Pengguna Karyawan Cabang Tambahan (password default: karyawan123)
        $karyawanData = [
            [
                'email' => 'karyawan2@wijaya.test',
                'name' => 'Siti Aminah (Karyawan MLG)',
                'no_karyawan' => 'KRY-002',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Malang',
                'tanggal_lahir' => '1999-03-14',
                'alamat' => 'Jl. Soekarno Hatta No. 19, Malang',
                'no_hp' => '081345678902',
                'cabang_id' => $cabangs['Cabang Malang Kota']->id,
            ],
            [
                'email' => 'karyawan3@wijaya.test',
                'name' => 'Andi Pratama (Karyawan SDA)',
                'no_karyawan' => 'KRY-003',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Sidoarjo',
                'tanggal_lahir' => '1997-07-22',
                'alamat' => 'Jl. Diponegoro No. 31, Sidoarjo',
                'no_hp' => '081345678903',
                'cabang_id' => $cabangs['Cabang Sidoarjo Alun-Alun']->id,
            ],
            [
                'email' => 'karyawan4@wijaya.test',
                'name' => 'Dewi Lestari (Karyawan GRS)',
                'no_karyawan' => 'KRY-004',
                'jenis_kelamin' => 'P',
                'tempat_lahir' => 'Gresik',
                'tanggal_lahir' => '2000-01-09',
                'alamat' => 'Jl. Dr. Wahidin Sudirohusodo No. 72, Gresik',
                'no_hp' => '081345678904',
                'cabang_id' => $cabangs['Cabang Gresik Kota Baru']->id,
            ],
            [
                'email' => 'karyawan5@wijaya.test',
                'name' => 'Rizky Hidayat (Karyawan KDR)',
                'no_karyawan' => 'KRY-005',
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Kediri',
                'tanggal_lahir' => '1996-09-28',
                'alamat' => 'Jl. PB Sudirman No. 40, Pare, Kediri',
                'no_hp' => '081345678905',
                'cabang_id' => $cabangs['Cabang Kediri Pare']->id,
            ],
        ];

        foreach ($karyawanData as $item) {
            User::firstOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'no_karyawan' => $item['no_karyawan'],
                    'password' => Hash::make('karyawan123'),
                    'jenis_kelamin' => $item['jenis_kelamin'],
                    'tempat_lahir' => $item['tempat_lahir'],
                    'tanggal_lahir' => $item['tanggal_lahir'],
                    'alamat' => $item['alamat'],
                    'no_hp' => $item['no_hp'],
                    'role' => 'Karyawan Cabang',
                    'cabang_id' => $item['cabang_id'],
                ]
            );
        }

        // 5. Master Pemasok Dummy Pengujian
        $pemasokData = [
            [
                'nama' => 'PT Nusantara Telekomunikasi Mandiri',
                'no_hp' => '081155667788',
                'alamat' => 'Jl. HR Muhammad No. 90, Surabaya',
            ],
            [
                'nama' => 'CV Mitra Pulsa Nusantara',
                'no_hp' => '081277889900',
                'alamat' => 'Jl. Raya Darmo No. 54, Surabaya',
            ],
            [
                'nama' => 'PT Jawa Timur Selular Abadi',
                'no_hp' => '081399001122',
                'alamat' => 'Jl. Veteran No. 18, Gresik',
            ],
        ];

        foreach ($pemasokData as $item) {
            Pemasok::firstOrCreate(['nama' => $item['nama']], $item);
        }

        // 6. Master Voucher Dummy Pengujian (lintas provider & jenis)
        $vouchersData = [
            [
                'nama_voucher' => 'Telkomsel Simpati 5 GB',
                'provider' => 'Telkomsel',
                'jenis' => 'Paket Data 5 GB',
                'harga_modal' => 29000,
                'harga_jual' => 34000,
                'keterangan' => 'Kuota nasional 24 jam masa aktif 30 hari',
                'stok_pusat' => 0,
                'stok_cabang' => 30,
            ],
            [
                'nama_voucher' => 'Telkomsel Data Max 20 GB',
                'provider' => 'Telkomsel',
                'jenis' => 'Paket Data 20 GB',
                'harga_modal' => 68000,
                'harga_jual' => 75000,
                'keterangan' => 'Kuota utama 20 GB semua jaringan 4G/5G',
                'stok_pusat' => 0,
                'stok_cabang' => 20,
            ],
            [
                'nama_voucher' => 'Telkomsel Pulsa 50.000',
                'provider' => 'Telkomsel',
                'jenis' => 'Pulsa Reguler 50.000',
                'harga_modal' => 48500,
                'harga_jual' => 52000,
                'keterangan' => 'Voucher fisik pulsa reguler Telkomsel 50 ribu',
                'stok_pusat' => 0,
                'stok_cabang' => 35,
            ],
            [
                'nama_voucher' => 'Indosat Freedom Internet 5 GB',
                'provider' => 'Indosat Ooredoo',
                'jenis' => 'Paket Data 5 GB',
                'harga_modal' => 24000,
                'harga_jual' => 28000,
                'keterangan' => 'Kuota full 24 jam tanpa batas aplikasi',
                'stok_pusat' => 0,
                'stok_cabang' => 25,
            ],
            [
                'nama_voucher' => 'Indosat Freedom Internet 20 GB',
                'provider' => 'Indosat Ooredoo',
                'jenis' => 'Paket Data 20 GB',
                'harga_modal' => 54000,
                'harga_jual' => 60000,
                'keterangan' => 'Kuota utama 20 GB + bonus nelpon sesama',
                'stok_pusat' => 0,
                'stok_cabang' => 18,
            ],
            [
                'nama_voucher' => 'XL Xtra Combo 10 GB',
                'provider' => 'XL Axiata',
                'jenis' => 'Paket Data 10 GB',
                'harga_modal' => 39000,
                'harga_jual' => 44000,
                'keterangan' => 'Kuota 10 GB + akses YouTube tanpa kuota',
                'stok_pusat' => 0,
                'stok_cabang' => 25,
            ],
            [
                'nama_voucher' => 'XL Pulsa Reguler 100.000',
                'provider' => 'XL Axiata',
                'jenis' => 'Pulsa Reguler 100.000',
                'harga_modal' => 96500,
                'harga_jual' => 102000,
                'keterangan' => 'Voucher pulsa reguler XL nominal 100 ribu',
                'stok_pusat' => 0,
                'stok_cabang' => 15,
            ],
            [
                'nama_voucher' => 'Tri Happy 10 GB',
                'provider' => 'Tri (3)',
                'jenis' => 'Paket Data 10 GB',
                'harga_modal' => 34000,
                'harga_jual' => 39000,
                'keterangan' => 'Kuota reguler 10 GB aktif 30 hari',
                'stok_pusat' => 0,
                'stok_cabang' => 30,
            ],
            [
                'nama_voucher' => 'Tri AlwaysOn 20 GB',
                'provider' => 'Tri (3)',
                'jenis' => 'Paket Data 20 GB',
                'harga_modal' => 56000,
                'harga_jual' => 62000,
                'keterangan' => 'Kuota panjang mengikuti masa aktif kartu',
                'stok_pusat' => 0,
                'stok_cabang' => 20,
            ],
            [
                'nama_voucher' => 'Smartfren Nonstop 10 GB',
                'provider' => 'Smartfren',
                'jenis' => 'Paket Data 10 GB',
                'harga_modal' => 32000,
                'harga_jual' => 37000,
                'keterangan' => 'Kuota utama 10 GB + akses nonstop setelah habis',
                'stok_pusat' => 0,
                'stok_cabang' => 20,
            ],
            [
                'nama_voucher' => 'Axis Bronet 5 GB',
                'provider' => 'Axis',
                'jenis' => 'Paket Data 5 GB',
                'harga_modal' => 22000,
                'harga_jual' => 26000,
                'keterangan' => 'Kuota 24 jam ekonomis untuk pelajar & mahasiswa',
                'stok_pusat' => 0,
                'stok_cabang' => 30,
            ],
            [
                'nama_voucher' => 'by.U Kaget 20 GB',
                'provider' => 'by.U',
                'jenis' => 'Paket Data 20 GB',
                'harga_modal' => 49000,
                'harga_jual' => 55000,
                'keterangan' => 'Kuota internet digital by.U jaringan Telkomsel',
                'stok_pusat' => 0,
                'stok_cabang' => 20,
            ],
        ];

        $allCabangs = Cabang::all();

        foreach ($vouchersData as $item) {
            $voucher = Voucher::firstOrCreate(
                ['nama_voucher' => $item['nama_voucher']],
                [
                    'provider_id' => $providers[$item['provider']]->id,
                    'jenis_voucher_id' => $jenisVouchers[$item['jenis']]->id,
                    'operator' => $item['provider'],
                    'harga_modal' => $item['harga_modal'],
                    'harga_jual' => $item['harga_jual'],
                    'keterangan' => $item['keterangan'],
                ]
            );

            // Set stok pusat sesuai konfigurasi dummy (0 = kosong) agar konsisten saat seeder dijalankan ulang
            StokPusat::updateOrCreate(
                ['voucher_id' => $voucher->id],
                ['stok' => $item['stok_pusat']]
            );

            foreach ($allCabangs as $cabang) {
                StokCabang::firstOrCreate(
                    ['cabang_id' => $cabang->id, 'voucher_id' => $voucher->id],
                    ['stok' => $item['stok_cabang']]
                );
            }
        }
    }
}
