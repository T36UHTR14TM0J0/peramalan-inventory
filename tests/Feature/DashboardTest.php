<?php

use App\Models\JenisProvider;
use App\Models\StokCabang;
use App\Models\User;
use App\Models\Voucher;

test('pengguna belum login diarahkan ke halaman login saat mengakses portal', function () {
    $this->get('/')->assertRedirect(route('login'));
    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->get('/Admin')->assertRedirect(route('login'));
});

test('halaman dashboard portal terpadu dapat diakses setelah login dari berbagai rute', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();

    $this->actingAs($admin)->get('/')->assertRedirect(route('dashboard'));
    $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Dashboard KPI Terpadu | Wijaya Inventory', false);
    $this->actingAs($admin)->get('/Admin')->assertOk()->assertSee('Dashboard KPI Terpadu | Wijaya Inventory', false);
    $this->actingAs($admin)->get('/karyawan')->assertOk()->assertSee('Dashboard KPI Terpadu | Wijaya Inventory', false);
    $this->actingAs($admin)->get('/owner')->assertOk()->assertSee('Dashboard KPI Terpadu | Wijaya Inventory', false);
});

test('dashboard menampilkan metrik operasional dan info user yang login', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $this->actingAs($admin)->get('/Admin')
        ->assertOk()
        ->assertSee('Admin Operasional Pusat')
        ->assertSee('Total Barang Keluar Bulan Ini')
        ->assertSee('Total Barang Masuk Restock')
        ->assertSee('Jaringan Cabang  Katalog', false);

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    $this->actingAs($karyawan)->get('/karyawan')
        ->assertOk()
        ->assertSee($karyawan->name)
        ->assertSee('Ringkasan Operasional Cabang Anda');
});

test('dashboard menampilkan grafik lengkap untuk perspektif pusat, cabang, dan owner', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();
    $admin = User::where('email', 'admin@wijaya.test')->first();
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();

    // 1. Dashboard Owner
    $this->actingAs($owner)->get('/owner')
        ->assertOk()
        ->assertSee('ownerFinancialBarChart')
        ->assertSee('ownerPenjualanSummaryBarChart')
        ->assertSee('ownerProviderPieChart')
        ->assertSee('ownerCabangRankBarChart')
        ->assertSee('ownerDailyLineChart')
        ->assertSee('Tren Finansial 6 Bulan Terakhir')
        ->assertSee('Komposisi Barang Keluar per Operator')
        ->assertSee('Peringkat Kontribusi Barang Keluar per Cabang')
        ->assertSee('Estimasi Laba Kotor');

    // 2. Dashboard Pusat
    $this->actingAs($admin)->get('/Admin')
        ->assertOk()
        ->assertSee('pusatLogistikBarChart')
        ->assertSee('pusatPenjualanSummaryBarChart')
        ->assertSee('pusatDistribusiDonutChart')
        ->assertSee('pusatCabangDistBarChart')
        ->assertSee('pusatStokProviderPieChart')
        ->assertSee('Alur Logistik Gudang Pusat')
        ->assertSee('Status Siklus Distribusi Stok');

    // 3. Dashboard Cabang
    $this->actingAs($karyawan)->get('/karyawan')
        ->assertOk()
        ->assertSee('cabangHarianBarChart')
        ->assertSee('cabangPenjualanSummaryBarChart')
        ->assertSee('cabangMetodeBayarChart')
        ->assertSee('cabangProviderPieChart')
        ->assertSee('cabangTopVoucherBarChart')
        ->assertSee('Tren Barang Keluar Cabang (7 Hari Terakhir)')
        ->assertSee('Komposisi Stok Cabang per Operator')
        ->assertSee('Top 5 Voucher Terlaris di Cabang Ini');
});

test('warna grafik komposisi stok cabang per operator mengikuti warna master provider', function () {
    $this->withoutVite();

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    $provider = JenisProvider::first();
    $provider->update(['warna' => '#A855F7']);

    $voucher = Voucher::where('provider_id', $provider->id)->first();
    if ($voucher) {
        StokCabang::updateOrCreate(
            ['cabang_id' => $karyawan->cabang_id, 'voucher_id' => $voucher->id],
            ['stok' => 25]
        );
    }

    $this->actingAs($karyawan)->get('/karyawan')
        ->assertOk()
        ->assertSee('#A855F7', false);
});

test('filter global dashboard berfungsi di perspektif owner, pusat, dan cabang', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();
    $admin = User::where('email', 'admin@wijaya.test')->first();
    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    $provider = JenisProvider::first();

    // Owner: filter bulan, tahun, cabang_id=pusat, provider_id
    $this->actingAs($owner)->get('/owner?bulan=11&tahun=2026&cabang_id=pusat&provider_id='.$provider->id)
        ->assertOk()
        ->assertSee('dashboardFilterForm')
        ->assertSee('LOKASI / CABANG');

    // Pusat: filter bulan, tahun, cabang_id, provider_id
    $this->actingAs($admin)->get('/Admin?bulan=12&tahun=2026&cabang_id='.$karyawan->cabang_id.'&provider_id='.$provider->id)
        ->assertOk()
        ->assertSee('dashboardFilterForm')
        ->assertSee('OPERATOR / PROVIDER');

    // Cabang: filter bulan, tahun, provider_id (tanpa dropdown pilih cabang lain)
    $this->actingAs($karyawan)->get('/karyawan?bulan=12&tahun=2026&provider_id='.$provider->id)
        ->assertOk()
        ->assertSee('dashboardFilterForm')
        ->assertDontSee('LOKASI / CABANG');

    // Semua Bulan & Semua Tahun
    $this->actingAs($owner)->get('/owner?bulan=&tahun=')
        ->assertOk()
        ->assertSee('-- Semua Bulan --')
        ->assertSee('-- Semua Tahun --');
});
