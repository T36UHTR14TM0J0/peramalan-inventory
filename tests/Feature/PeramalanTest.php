<?php

use App\Models\Cabang;
use App\Models\User;
use App\Models\Voucher;

test('admin dan owner dapat mengakses halaman peramalan berbasis ai', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $voucher = Voucher::first();
    $cabang = Cabang::first();

    $response = $this->actingAs($admin)->get(route('peramalan.index', [
        'voucher_id' => $voucher->id,
        'cabang_id' => $cabang->id,
        'alpha' => 0.25,
    ]));

    $response->assertOk()
        ->assertSee('Peramalan Kebutuhan Stok')
        ->assertSee('Rekomendasi Restock AI')
        ->assertSee('Metodologi')
        ->assertSee('peramalanChart');
});

test('peramalan mendukung auto-tuning alpha grid search, kalkulasi rop, dan multi-model', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $voucher = Voucher::first();

    $response = $this->actingAs($admin)->get(route('peramalan.index', [
        'voucher_id' => $voucher->id,
        'alpha_mode' => 'auto',
        'lead_time' => 4,
    ]));

    $response->assertOk()
        ->assertSee('Titik Pesan Ulang (ROP)')
        ->assertSee('Evaluasi & Perbandingan Multi-Model')
        ->assertSee("Double Exponential Smoothing (Holt's Trend)")
        ->assertSee('Simple Moving Average (SMA-3 Minggu)')
        ->assertSee('Buat Draft Pembelian Supplier');
});

test('peramalan menangani kalkulasi dengan fallback aman saat data kosong', function () {
    $this->withoutVite();

    $owner = User::where('email', 'owner@wijaya.test')->first();

    $response = $this->actingAs($owner)->get(route('peramalan.index', [
        'voucher_id' => 999999, // ID tidak ada
        'alpha' => 0.2,
    ]));

    $response->assertOk()
        ->assertSee('Peramalan Kebutuhan Stok');
});
