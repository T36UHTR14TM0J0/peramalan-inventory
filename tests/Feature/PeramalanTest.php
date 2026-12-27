<?php

use App\Models\Cabang;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\User;
use App\Models\Voucher;
use App\Services\ForecastingService;

test('admin dan owner dapat mengakses halaman peramalan metode ses murni tanpa ai', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $voucher = Voucher::first();
    $cabang = Cabang::first();

    $response = $this->actingAs($admin)->get(route('peramalan.index', [
        'voucher_id' => $voucher->id,
        'cabang_id' => $cabang->id,
        'alpha_mode' => 'manual',
        'alpha' => 0.25,
    ]));

    $response->assertOk()
        ->assertSee('Peramalan Kebutuhan Stok (Metode SES)')
        ->assertSee('Single Exponential Smoothing (SES)')
        ->assertSee('Manual Pilihan Pengguna (α = 0.25)')
        ->assertSee('Kualitas:')
        ->assertSee('Metodologi & Transparansi Perhitungan Single Exponential Smoothing (SES)')
        ->assertSee('peramalanChart')
        ->assertDontSee('Gemini AI')
        ->assertDontSee('AI Demand Forecasting');
});

test('peramalan mendukung mode ganda alpha (auto mape terkecil & manual), rop, dan rbac tombol aksi', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $owner = User::where('email', 'owner@wijaya.test')->first();
    $voucher = Voucher::first();

    $responseAdmin = $this->actingAs($admin)->get(route('peramalan.index', [
        'voucher_id' => $voucher->id,
        'alpha_mode' => 'auto',
        'lead_time' => 4,
    ]));

    $responseAdmin->assertOk()
        ->assertDontSee('Titik Pesan Ulang (ROP)')
        ->assertDontSee('Safety Stock (Buffer)')
        ->assertSee('Otomatis / Optimal MAPE')
        ->assertSee('Buat Draft Barang Masuk Supplier');

    // Owner hanya memiliki akses monitoring (tidak memiliki pembelian.create)
    $responseOwner = $this->actingAs($owner)->get(route('peramalan.index', [
        'voucher_id' => $voucher->id,
        'alpha_mode' => 'auto',
    ]));

    $responseOwner->assertOk()
        ->assertDontSee('Buat Draft Barang Masuk Supplier');
});

test('rumus matematis single exponential smoothing dan mape dihitung secara akurat tanpa faktor ai', function () {
    $admin = User::where('email', 'admin@wijaya.test')->first();
    $voucher = Voucher::create([
        'nama_voucher' => 'Voucher Uji SES Presisi',
        'operator' => 'Telkomsel',
        'harga_modal' => 10000,
        'harga_jual' => 12000,
    ]);

    // Buat 3 minggu histori penjualan: W1 = 100, W2 = 120, W3 = 110
    $weeklyActuals = [
        now()->subWeeks(3)->startOfWeek()->addDay()->toDateTimeString() => 100,
        now()->subWeeks(2)->startOfWeek()->addDay()->toDateTimeString() => 120,
        now()->subWeeks(1)->startOfWeek()->addDay()->toDateTimeString() => 110,
    ];

    $idx = 1;
    foreach ($weeklyActuals as $tgl => $qty) {
        $pj = Penjualan::create([
            'kode_penjualan' => 'PJ-SES-TEST-'.$idx++,
            'tanggal_penjualan' => $tgl,
            'tipe_penjualan' => 'Pusat',
            'cabang_id' => null,
            'user_id' => $admin->id,
            'total_penjualan' => $qty * 12000,
        ]);

        PenjualanDetail::create([
            'penjualan_id' => $pj->id,
            'voucher_id' => $voucher->id,
            'jumlah' => $qty,
            'harga_jual' => 12000,
            'subtotal' => $qty * 12000,
        ]);
    }

    // Dengan α = 0.20:
    // F1 = 100
    // F2 = (0.2 * 100) + (0.8 * 100) = 100.00 | Error = |120 - 100| = 20 | APE = 20/120 * 100 = 16.6667%
    // F3 = (0.2 * 120) + (0.8 * 100) = 104.00 | Error = |110 - 104| = 6  | APE = 6/110 * 100  = 5.4545%
    // F4 (next) = (0.2 * 110) + (0.8 * 104) = 22 + 83.2 = 105.20 -> dibulatkan 105 unit
    // MAPE = (16.6667 + 5.4545) / 2 = 11.06%
    $service = app(ForecastingService::class);
    $result = $service->analyze($voucher->id, 'pusat', 0.20, 'manual', 3);

    expect($result['alpha'])->toBe(0.2)
        ->and($result['alpha_mode'])->toBe('manual')
        ->and($result['ses_summary']['mode_label'])->toBe('Manual Pilihan Pengguna (α = 0.2)')
        ->and($result['ses_next_forecast'])->toBe(105.20)
        ->and($result['final_predicted_demand'])->toBe(105)
        ->and($result['mape_average'])->toBe(11.06)
        ->and(array_column($result['grid_search']['evaluated_alphas'], 'alpha'))
        ->toBe([0.1, 0.2, 0.3, 0.4, 0.5, 0.6, 0.7, 0.8, 0.9]);
});

test('peramalan menangani kalkulasi dengan fallback aman saat data histori kosong', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();

    $response = $this->actingAs($owner)->get(route('peramalan.index', [
        'voucher_id' => 999999, // ID tidak ada
        'alpha' => 0.2,
    ]));

    $response->assertOk()
        ->assertSee('Peramalan Kebutuhan Stok (Metode SES)')
        ->assertSee('Belum tersedia data historis barang keluar');
});
