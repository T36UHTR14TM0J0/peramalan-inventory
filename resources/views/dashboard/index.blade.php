@extends('layouts.app')

@section('title', 'Dashboard KPI Terpadu | Wijaya Inventory')
@section('topbar_title', 'Dashboard ' . ($activeView === 'owner' ? 'Owner / Eksekutif' : ($activeView === 'cabang' ? 'Operasional Cabang' : 'Operasional & Gudang Pusat')))

@push('styles')
<style>
    /* ========================================================
       SUMMARY KPI METRIC CARDS (RESPONSIVE & ANTI-OVERFLOW)
       ======================================================== */
    .kpi-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 16px;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        height: 100%;
        min-width: 0;
        width: 100%;
        overflow: hidden;
        box-sizing: border-box;
    }
    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
    }
    .kpi-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }
    .kpi-icon-primary {
        background: #EFF6FF;
        color: #2563EB;
        border: 1px solid #BFDBFE;
    }
    .kpi-icon-success {
        background: #ECFDF5;
        color: #047857;
        border: 1px solid #A7F3D0;
    }
    .kpi-icon-warning {
        background: #FFFBEB;
        color: #B45309;
        border: 1px solid #FDE68A;
    }
    .kpi-icon-purple {
        background: #FAF5FF;
        color: #7E22CE;
        border: 1px solid #E9D5FF;
    }
    .kpi-icon-sky {
        background: #F0F9FF;
        color: #0284C7;
        border: 1px solid #BAE6FD;
    }

    .kpi-content {
        min-width: 0;
        flex: 1;
        overflow: hidden;
    }
    .kpi-title {
        font-size: 11.5px;
        font-weight: 600;
        color: #64748B;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-bottom: 2px;
    }
    .kpi-value {
        font-size: 19px;
        font-weight: 700;
        line-height: 1.25;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-bottom: 2px;
    }
    .kpi-subtitle {
        font-size: 11.5px;
        color: #64748B;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* CHART WRAPPER */
    .chart-container-box {
        position: relative;
        width: 100%;
        overflow: hidden;
    }
</style>
@endpush

@section('content')
<!-- HEADER UTAMA HALAMAN -->
<x-page-header
    title="{{ $activeView === 'owner' ? 'Dashboard Owner ' : ($activeView === 'cabang' ? 'Dashboard Cabang: ' . ($selectedCabang?->nama_cabang ?? 'Cabang') : 'Dashboard Pusat (Gudang & Logistik)') }}"
    subtitle="{{ $activeView === 'owner' ? 'Ringkasan eksekutif performa barang keluar, barang masuk, estimasi margin laba, dan sebaran jaringan cabang' : ($activeView === 'cabang' ? 'Monitoring operasional barang keluar harian, persediaan stok fisik lokal, dan status restock ke pusat' : 'Pusat kendali operasional logistik, persediaan gudang pusat, barang masuk pemasok, dan distribusi multi-cabang') }}"
    icon="{{ $activeView === 'owner' ? 'bi-briefcase' : ($activeView === 'cabang' ? 'bi-shop' : 'bi-building') }}"
>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-light text-dark border px-3 py-2">
            <i class="bi bi-clock me-1 text-primary"></i> {{ now()->translatedFormat('l, d F Y') }} WIB
        </span>
    </div>
</x-page-header>

<!-- HERO BANNER GREETING PENGGUNA (SESUAI PENGGUNA YANG LOGIN) -->
<div class="p-4 rounded-3 text-white mb-4 shadow-sm" style="background: linear-gradient(135deg, #102137 0%, #172b45 50%, #1e3a8a 100%);">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                <h2 class="h4 fw-bold mb-0">Selamat Datang, {{ $user?->name ?? 'Pengguna Sistem' }}!</h2>
                <span class="badge bg-primary bg-opacity-75 border border-primary border-opacity-50 px-2 py-1" style="font-size: 11px;">
                    <i class="bi bi-shield-check me-1"></i>{{ $user?->role ?? 'Pengguna Sistem' }}
                </span>
                @if($user?->cabang)
                    <span class="badge bg-info bg-opacity-75 text-dark border border-info border-opacity-50 px-2 py-1" style="font-size: 11px;">
                        <i class="bi bi-geo-alt me-1"></i>{{ $user->cabang->nama_cabang }}
                    </span>
                @endif
            </div>
            {{-- <p class="mb-0 text-light opacity-75 small">
                @if($user?->cabang)
                    &middot; Lokasi Penugasan: <strong>{{ $user->cabang->nama_cabang }}</strong>
                @else
                    &middot; Lokasi Penugasan: <strong>Kantor Pusat</strong>
                @endif
                &middot; Akses Dashboard: <strong>{{ $activeView === 'owner' ? 'Owner / Eksekutif' : ($activeView === 'pusat' ? 'Gudang Pusat & Logistik' : 'Operasional Cabang') }}</strong>
            </p> --}}
        </div>
        <div>
            <span class="badge bg-white bg-opacity-15 text-white border border-white border-opacity-25 px-3 py-2">
                <i class="bi bi-person-check me-1"></i> Sesi Aktif: {{ $user?->email ?? $user?->no_karyawan }}
            </span>
        </div>
    </div>
</div>

<!-- FILTER GLOBAL DASHBOARD (OWNER, PUSAT, CABANG) -->
<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border: 1px solid #E2E8F0 !important;">
    <div class="card-body py-3 px-4">
        <form method="GET" action="{{ url()->current() }}" id="dashboardFilterForm" class="row g-2 align-items-end">
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label small text-muted fw-bold mb-1">BULAN</label>
                <select name="bulan" class="form-select form-select-sm" style="height: 36px; border-color: #CBD5E1; font-size: 12.5px;">
                    <option value="" {{ $filterBulan === null ? 'selected' : '' }}>-- Semua Bulan --</option>
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}" {{ $filterBulan === $m ? 'selected' : '' }}>
                            {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2 col-lg-2">
                <label class="form-label small text-muted fw-bold mb-1">TAHUN</label>
                <select name="tahun" class="form-select form-select-sm" style="height: 36px; border-color: #CBD5E1; font-size: 12.5px;">
                    <option value="" {{ $filterTahun === null ? 'selected' : '' }}>-- Semua Tahun --</option>
                    @for($y = now()->year - 2; $y <= now()->year; $y++)
                        <option value="{{ $y }}" {{ $filterTahun === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            @if($activeView !== 'cabang')
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label small text-muted fw-bold mb-1">LOKASI / CABANG</label>
                    <select name="cabang_id" class="form-select form-select-sm" style="height: 36px; border-color: #CBD5E1; font-size: 12.5px;">
                        <option value="">-- Semua Lokasi (Pusat &amp; Cabang) --</option>
                        <option value="pusat" {{ $filterCabangId === 'pusat' ? 'selected' : '' }}>Kantor Pusat</option>
                        @foreach($semuaCabang as $c)
                            <option value="{{ $c->id }}" {{ (string) $filterCabangId === (string) $c->id ? 'selected' : '' }}>
                                Cabang {{ $c->nama_cabang }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="{{ $activeView === 'cabang' ? 'col-12 col-md-5 col-lg-4' : 'col-12 col-md-3 col-lg-3' }}">
                <label class="form-label small text-muted fw-bold mb-1">OPERATOR / PROVIDER</label>
                <select name="provider_id" class="form-select form-select-sm" style="height: 36px; border-color: #CBD5E1; font-size: 12.5px;">
                    <option value="">-- Semua Provider --</option>
                    @foreach($semuaProvider as $prov)
                        <option value="{{ $prov->id }}" {{ $filterProviderId === $prov->id ? 'selected' : '' }}>
                            {{ $prov->nama_provider }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="{{ $activeView === 'cabang' ? 'col-12 col-md-2 col-lg-4' : 'col-12 col-lg-2' }} d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm fw-semibold flex-grow-1" style="height: 36px; border-radius: 8px; font-size: 12.5px;">
                    <i class="bi bi-funnel-fill me-1"></i> Terapkan
                </button>
                @if(request()->hasAny(['bulan', 'tahun', 'cabang_id', 'provider_id']))
                    <a href="{{ url()->current() }}" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center" style="height: 36px; width: 38px; border-radius: 8px;" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- 1. DASHBOARD OWNER (PENGGUNA LOGIN = OWNER)                               --}}
{{-- ========================================================================= --}}
@if($activeView === 'owner')
    <!-- OWNER KPI CARDS -->
    <div class="row g-3 mb-4">
        <!-- KPI 1: Omset Penjualan Bulan Ini -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon-box kpi-icon-success">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-title" title="Total Barang Keluar Bulan Ini">Total Barang Keluar Bulan Ini</div>
                    <div class="kpi-value text-success">
                        Rp {{ number_format($penjualanBulanIni, 0, ',', '.') }}
                    </div>
                    <div class="kpi-subtitle" title="Pusat Â· Seluruh Cabang">
                        <i class="bi bi-arrow-up-right text-success me-1"></i>Pusat &middot; Seluruh Cabang
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI 2: Total Pengadaan Restock -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon-box kpi-icon-sky">
                    <i class="bi bi-cart-check"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-title" title="Total Barang Masuk Restock">Total Barang Masuk Restock</div>
                    <div class="kpi-value text-dark">
                        Rp {{ number_format($pembelianBulanIni, 0, ',', '.') }}
                    </div>
                    <div class="kpi-subtitle" title="Belanja modal pasokan voucher">
                        Belanja modal pasokan voucher
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI 3: Estimasi Laba Kotor Operasional -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon-box kpi-icon-purple">
                    <i class="bi bi-cash-coin"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-title" title="Estimasi Laba Kotor">Estimasi Laba Kotor</div>
                    <div class="kpi-value text-primary">
                        Rp {{ number_format($labaKotorBulanIni, 0, ',', '.') }}
                    </div>
                    <div class="kpi-subtitle" title="Margin: {{ $marginPersen }}% Â· {{ number_format($unitTerjualBulanIni) }} Unit">
                        Margin: <span class="badge bg-purple-subtle text-purple fw-semibold">{{ $marginPersen }}%</span> &middot; {{ number_format($unitTerjualBulanIni) }} Unit
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI 4: Jaringan Cabang & Katalog Voucher -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon-box kpi-icon-warning">
                    <i class="bi bi-diagram-3"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-title" title="Jaringan Cabang  Katalog">Jaringan Cabang  Katalog</div>
                    <div class="kpi-value text-dark">
                        {{ $totalCabang }} Cabang
                    </div>
                    <div class="kpi-subtitle" title="{{ $totalVoucher }} Jenis Voucher Aktif">
                        {{ $totalVoucher }} Jenis Voucher Aktif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- OWNER DEDICATED SALES CHART ROW -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <x-card
                title="Diagram Data Barang Keluar (Pusat vs Seluruh Cabang)"
                subtitle="Perbandingan nilai barang keluar hari ini dan bulan ini antara kantor pusat dan seluruh cabang"
                icon="bi-cash-coin"
            >
                <div class="chart-container-box" style="height: 250px;">
                    <canvas id="ownerPenjualanSummaryBarChart"></canvas>
                </div>
            </x-card>
        </div>
    </div>

    <!-- OWNER CHARTS ROW 1: TREN FINANSIAL & PANGSA OPERATOR -->
    <div class="row g-4 mb-4">
        <!-- Grafik Batang: Tren Penjualan vs Pembelian (6 Bulan) -->
        <div class="col-lg-8">
            <x-card
                title="Tren Finansial 6 Bulan Terakhir"
                subtitle="Perbandingan nilai barang keluar vs pengeluaran modal barang masuk dari pemasok"
                icon="bi-bar-chart-fill"
            >
                <div class="chart-container-box" style="height: 320px;">
                    <canvas id="ownerFinancialBarChart"></canvas>
                </div>
            </x-card>
        </div>

        <!-- Grafik Pie / Doughnut: Komposisi Penjualan per Operator -->
        <div class="col-lg-4">
            <x-card
                title="Komposisi Barang Keluar per Operator"
                subtitle="Pangsa nilai barang keluar berdasarkan provider voucher"
                icon="bi-pie-chart-fill"
            >
                <div class="chart-container-box" style="height: 320px;">
                    <canvas id="ownerProviderPieChart"></canvas>
                </div>
            </x-card>
        </div>
    </div>

    <!-- OWNER CHARTS ROW 2: PERINGKAT CABANG & TREN HARIAN -->
    <div class="row g-4 mb-4">
        <!-- Grafik Batang Horizontal: Peringkat Penjualan per Cabang vs Pusat -->
        <div class="col-lg-6">
            <x-card
                title="Peringkat Kontribusi Barang Keluar per Cabang"
                subtitle="Perolehan nilai barang keluar dari masing-masing titik cabang & pusat"
                icon="bi-trophy"
            >
                <div class="chart-container-box" style="height: 290px;">
                    <canvas id="ownerCabangRankBarChart"></canvas>
                </div>
            </x-card>
        </div>

        <!-- Grafik Garis Area: Tren Omset Harian 14 Hari Terakhir -->
        <div class="col-lg-6">
            <x-card
                title="Tren Barang Keluar Harian (14 Hari Terakhir)"
                subtitle="Fluktuasi pergerakan nilai barang keluar harian seluruh cabang & pusat"
                icon="bi-activity"
            >
                <div class="chart-container-box" style="height: 290px;">
                    <canvas id="ownerDailyLineChart"></canvas>
                </div>
            </x-card>
        </div>
    </div>

{{-- ========================================================================= --}}
{{-- 2. DASHBOARD PUSAT (PENGGUNA LOGIN = ADMIN PUSAT)                         --}}
{{-- ========================================================================= --}}
@elseif($activeView === 'pusat')
    <!-- PUSAT KPI CARDS -->
    <div class="row g-3 mb-4">
        <!-- KPI 1: Total Penjualan Bulan Ini -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon-box kpi-icon-primary">
                    <i class="bi bi-currency-dollar"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-title" title="Total Barang Keluar Bulan Ini">Total Barang Keluar Bulan Ini</div>
                    <div class="kpi-value text-primary">
                        Rp {{ number_format($penjualanBulanIni, 0, ',', '.') }}
                    </div>
                    <div class="kpi-subtitle" title="Pusat Â· Seluruh Cabang">
                        <i class="bi bi-arrow-up-right text-success me-1"></i>Pusat &middot; Seluruh Cabang
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI 2: Total Pengadaan Restock -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon-box kpi-icon-sky">
                    <i class="bi bi-box-seam"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-title" title="Total Barang Masuk Restock">Total Barang Masuk Restock</div>
                    <div class="kpi-value text-dark">
                        Rp {{ number_format($pembelianBulanIni, 0, ',', '.') }}
                    </div>
                    <div class="kpi-subtitle" title="Barang Masuk dari Pemasok">
                        Barang Masuk dari Pemasok
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI 3: Distribusi Menunggu Approval & Kirim -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon-box kpi-icon-warning">
                    <i class="bi bi-send"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-title" title="Distribusi Menunggu Approval">Distribusi Menunggu Approval</div>
                    <div class="kpi-value text-warning">
                        {{ $distribusiMenunggu }} Pengajuan
                    </div>
                    <div class="kpi-subtitle" title="{{ $distribusiDalamKirim }} Paket dalam perjalanan">
                        {{ $distribusiDalamKirim }} Paket dalam perjalanan
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI 4: Persediaan Gudang Pusat & Jaringan -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon-box kpi-icon-purple">
                    <i class="bi bi-building"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-title" title="Jaringan Cabang  Katalog">Jaringan Cabang  Katalog</div>
                    <div class="kpi-value text-dark">
                        {{ number_format($totalUnitStokPusat) }} Unit
                    </div>
                    <div class="kpi-subtitle" title="Di Gudang Pusat Â· {{ $totalCabang }} Cabang">
                        Di Gudang Pusat &middot; {{ $totalCabang }} Cabang
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ALERT STOK MENIPIS DI PUSAT -->
    @if($stokPusatMenipis->isNotEmpty())
        <div class="alert alert-warning alert-dismissible fade show mb-4 border-0 shadow-sm" role="alert" style="border-left: 4px solid #f59e0b !important;">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-warning me-3"></i>
                <div class="flex-grow-1">
                    <strong class="d-block text-dark">Peringatan Buffer Stok Gudang Pusat Menipis!</strong>
                    <span class="text-muted small">
                        Terdapat <strong>{{ $stokPusatMenipis->count() }}</strong> jenis voucher di gudang pusat dengan persediaan di bawah batas aman (&le; 20 unit). Segera lakukan restock pengadaan dari pemasok.
                    </span>
                </div>
                @if(auth()->user()?->hasRole(['Owner', 'Admin Pusat']))
                <a href="{{ route('stok-pusat.index') }}" class="btn btn-sm btn-warning text-dark fw-bold ms-3 text-nowrap">
                    <i class="bi bi-eye me-1"></i> Cek Stok Gudang
                </a>
                @endif
            </div>
        </div>
    @endif

    <!-- PUSAT DEDICATED SALES CHART ROW -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <x-card
                title="Diagram Data Barang Keluar (Pusat vs Seluruh Cabang)"
                subtitle="Perbandingan nilai barang keluar hari ini dan bulan ini antara kantor pusat dan seluruh cabang"
                icon="bi-cash-coin"
            >
                <div class="chart-container-box" style="height: 250px;">
                    <canvas id="pusatPenjualanSummaryBarChart"></canvas>
                </div>
            </x-card>
        </div>
    </div>

    <!-- PUSAT CHARTS ROW 1: ALUR LOGISTIK & STATUS DISTRIBUSI -->
    <div class="row g-4 mb-4">
        <!-- Grafik Batang: Alur Logistik Masuk vs Keluar -->
        <div class="col-lg-8">
            <x-card
                title="Alur Logistik Gudang Pusat (6 Bulan Terakhir)"
                subtitle="Perbandingan volume unit restock masuk dari pemasok vs unit distribusi keluar ke cabang"
                icon="bi-arrow-left-right"
            >
                <div class="chart-container-box" style="height: 320px;">
                    <canvas id="pusatLogistikBarChart"></canvas>
                </div>
            </x-card>
        </div>

        <!-- Grafik Doughnut: Status Siklus Distribusi -->
        <div class="col-lg-4">
            <x-card
                title="Status Siklus Distribusi Stok"
                subtitle="Proporsi status tahapan permohonan restock cabang"
                icon="bi-pie-chart"
            >
                <div class="chart-container-box" style="height: 320px;">
                    <canvas id="pusatDistribusiDonutChart"></canvas>
                </div>
            </x-card>
        </div>
    </div>

    <!-- PUSAT CHARTS ROW 2: DISTRIBUSI CABANG & STOK GUDANG PER PROVIDER -->
    <div class="row g-4 mb-4">
        <!-- Grafik Batang: Alokasi Distribusi per Cabang -->
        <div class="col-lg-6">
            <x-card
                title="Total Alokasi Distribusi ke Setiap Cabang"
                subtitle="Volume unit voucher yang telah disetujui dan dialokasikan ke masing-masing cabang"
                icon="bi-truck"
            >
                <div class="chart-container-box" style="height: 290px;">
                    <canvas id="pusatCabangDistBarChart"></canvas>
                </div>
            </x-card>
        </div>

        <!-- Grafik Pie: Komposisi Stok Gudang Pusat per Operator -->
        <div class="col-lg-6">
            <x-card
                title="Komposisi Stok Gudang Pusat per Operator"
                subtitle="Proporsi ketersediaan unit voucher fisik siap salur di gudang pusat"
                icon="bi-pie-chart-fill"
            >
                <div class="chart-container-box" style="height: 290px;">
                    <canvas id="pusatStokProviderPieChart"></canvas>
                </div>
            </x-card>
        </div>
    </div>

{{-- ========================================================================= --}}
{{-- 3. DASHBOARD CABANG (PENGGUNA LOGIN = KARYAWAN CABANG)                    --}}
{{-- ========================================================================= --}}
@else
    <!-- BANNER OPERASIONAL CABANG -->
    <div class="card shadow-sm mb-4 border-0" style="border-left: 4px solid #2563EB !important; background: #F8FAFC;">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold mb-1 text-primary">
                        <i class="bi bi-shop me-2"></i>Ringkasan Operasional Cabang Anda: {{ $selectedCabang?->nama_cabang ?? 'Cabang' }}
                    </h5>
                    <p class="mb-0 text-muted small">
                        Monitoring barang keluar cabang harian, persediaan stok voucher lokal, dan status restock ke pusat.
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @if(auth()->user()?->hasRole(['Admin Pusat', 'Karyawan Cabang']))
                    <a href="{{ route('penjualan.create') }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-cart-plus me-1"></i> + Catat Barang Keluar
                    </a>
                    @endif
                    @if(auth()->user()?->hasRole('Karyawan Cabang'))
                    <a href="{{ route('distribusi.create') }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-send me-1"></i> Minta Stok ke Pusat
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- CABANG KPI CARDS -->
    <div class="row g-3 mb-4">
        <!-- KPI 1: Penjualan Cabang Hari Ini -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon-box kpi-icon-success">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-title" title="Barang Keluar Hari Ini">Barang Keluar Hari Ini</div>
                    <div class="kpi-value text-success">
                        Rp {{ number_format($penjualanCabangHariIni, 0, ',', '.') }}
                    </div>
                    <div class="kpi-subtitle" title="Total Barang Keluar Bulan Ini: Rp {{ number_format($penjualanCabangBulanIni, 0, ',', '.') }}">
                        Total Barang Keluar Bulan Ini: Rp {{ number_format($penjualanCabangBulanIni, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI 2: Total Persediaan Stok Cabang -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon-box kpi-icon-sky">
                    <i class="bi bi-boxes"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-title" title="Total Stok Fisik Cabang">Total Stok Fisik Cabang</div>
                    <div class="kpi-value text-dark">
                        {{ number_format($totalUnitStokCabang) }} Unit
                    </div>
                    <div class="kpi-subtitle" title="{{ $stokCabangUser->count() }} Jenis Voucher Tersedia">
                        {{ $stokCabangUser->count() }} Jenis Voucher Tersedia
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI 3: Permohonan Stok ke Pusat -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon-box kpi-icon-warning">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-title" title="Permohonan Restock">Permohonan Restock</div>
                    <div class="kpi-value text-warning">
                        {{ $distribusiCabangPending }} Menunggu
                    </div>
                    <div class="kpi-subtitle" title="{{ $distribusiCabangKirim }} Paket dalam perjalanan">
                        {{ $distribusiCabangKirim }} Paket dalam perjalanan
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI 4: Penerimaan Distribusi Selesai -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div class="kpi-icon-box kpi-icon-purple">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div class="kpi-content">
                    <div class="kpi-title" title="Jaringan Cabang  Katalog">Jaringan Cabang  Katalog</div>
                    <div class="kpi-value text-dark">
                        {{ $distribusiCabangSelesai }} Selesai
                    </div>
                    <div class="kpi-subtitle" title="Total Pengiriman Diterima">
                        Total Pengiriman Diterima
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CABANG DEDICATED SALES CHART ROW -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <x-card
                title="Diagram Data Barang Keluar Cabang (Hari Ini vs Bulan Ini)"
                subtitle="Perbandingan nilai barang keluar hari ini dengan akumulasi barang keluar bulan berjalan"
                icon="bi-cash-coin"
            >
                <div class="chart-container-box" style="height: 240px;">
                    <canvas id="cabangPenjualanSummaryBarChart"></canvas>
                </div>
            </x-card>
        </div>
        <div class="col-lg-5">
            <x-card
                title="Nilai Barang Keluar per Operator"
                subtitle="Sebaran nilai barang keluar cabang berdasarkan operator voucher"
                icon="bi-pie-chart-fill"
            >
                <div class="chart-container-box" style="height: 240px;">
                    <canvas id="cabangMetodeBayarChart"></canvas>
                </div>
            </x-card>
        </div>
    </div>

    <!-- CABANG CHARTS ROW 1: TREN PENJUALAN 7 HARI & KOMPOSISI STOK CABANG -->
    <div class="row g-4 mb-4">
        <!-- Grafik Batang: Tren Penjualan 7 Hari Terakhir -->
        <div class="col-lg-7">
            <x-card
                title="Tren Barang Keluar Cabang (7 Hari Terakhir)"
                subtitle="Pergerakan nilai barang keluar harian cabang {{ $selectedCabang?->nama_cabang }}"
                icon="bi-bar-chart-line-fill"
            >
                <div class="chart-container-box" style="height: 300px;">
                    <canvas id="cabangHarianBarChart"></canvas>
                </div>
            </x-card>
        </div>

        <!-- Grafik Pie / Doughnut: Komposisi Stok Cabang per Operator -->
        <div class="col-lg-5">
            <x-card
                title="Komposisi Stok Cabang per Operator"
                subtitle="Sebaran persediaan voucher fisik yang siap dijual di cabang ini"
                icon="bi-pie-chart-fill"
            >
                <div class="chart-container-box" style="height: 300px;">
                    <canvas id="cabangProviderPieChart"></canvas>
                </div>
            </x-card>
        </div>
    </div>

    <!-- CABANG CHARTS ROW 2: TOP 5 VOUCHER TERLARIS -->
    <div class="row g-4 mb-4">
        <!-- Grafik Batang Horizontal: Top 5 Voucher Terlaris di Cabang -->
        <div class="col-lg-6">
            <x-card
                title="Top 5 Voucher Terlaris di Cabang Ini"
                subtitle="Voucher dengan volume barang keluar tertinggi di cabang {{ $selectedCabang?->nama_cabang }}"
                icon="bi-trophy-fill"
            >
                <div class="chart-container-box" style="height: 280px;">
                    <canvas id="cabangTopVoucherBarChart"></canvas>
                </div>
            </x-card>
        </div>

        <!-- Tabel Status Permohonan Distribusi Cabang Terkini -->
        <div class="col-lg-6">
            <x-card
                title="Permohonan Distribusi Stok ke Pusat Terkini"
                subtitle="Riwayat pengajuan restock cabang ke gudang pusat"
                icon="bi-send"
                :noPadding="true"
            >
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Kode & Tanggal</th>
                                <th class="text-center">Status Approval</th>
                                <th class="text-center">Status Fisik</th>
                                <th class="text-end pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($distribusiCabangTerbaru as $dst)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark">{{ $dst->kode_distribusi }}</div>
                                        <small class="text-muted">{{ $dst->tanggal_pengajuan?->format('d/m/Y H:i') }}</small>
                                    </td>
                                    <td class="text-center">
                                        @if($dst->status_pengajuan === 'Menunggu Konfirmasi')
                                            <span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Menunggu</span>
                                        @elseif($dst->status_pengajuan === 'Dikonfirmasi')
                                            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Disetujui</span>
                                        @else
                                            <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Ditolak</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($dst->status_penerimaan === 'Sudah Diterima')
                                            <span class="badge bg-success"><i class="bi bi-check-all me-1"></i>Diterima</span>
                                        @elseif($dst->tanggal_pengiriman)
                                            <span class="badge bg-info text-dark"><i class="bi bi-truck me-1"></i>Dikirim</span>
                                        @else
                                            <span class="badge bg-secondary">Belum Kirim</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="{{ route('distribusi.show', $dst->id) }}" class="btn btn-sm btn-outline-primary" style="font-size: 11px;">
                                            Detail &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        Belum ada permohonan distribusi dari cabang ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    </div>
@endif

<!-- TABEL TRANSAKSI TERBARU (RINGKASAN GLOBAL) -->
<div class="row g-4 mt-1">
    <!-- Transaksi Penjualan Terbaru -->
    <div class="col-lg-6">
        <x-card
            title="Transaksi Barang Keluar Terbaru"
            subtitle="Daftar 5 transaksi barang keluar terkini di seluruh cabang"
            icon="bi-receipt"
            :noPadding="true"
        >
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Kode Transaksi</th>
                            <th>Lokasi</th>
                            <th class="text-end pe-3">Total Transaksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($penjualanTerbaru as $pj)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $pj->kode_penjualan }}</div>
                                    <small class="text-muted">{{ $pj->tanggal_penjualan?->format('d/m/Y H:i') }} &middot; Kasir: {{ $pj->kasir?->name ?? 'Kasir' }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-slate-100 text-dark border">
                                        <i class="bi bi-geo-alt me-1 text-primary"></i>
                                        {{ $pj->tipe_penjualan === 'Pusat' ? 'Kantor Pusat' : ($pj->cabang?->nama_cabang ?? 'Cabang') }}
                                    </span>
                                </td>
                                <td class="text-end pe-3 fw-bold text-success">
                                    Rp {{ number_format($pj->total_penjualan, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">Belum ada transaksi barang keluar yang tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 text-end bg-light border-top">
                <a href="{{ route('penjualan.index') }}" class="btn btn-sm btn-outline-primary">
                    Lihat Seluruh Barang Keluar &rarr;
                </a>
            </div>
        </x-card>
    </div>

    <!-- Permohonan Distribusi Masuk Terbaru -->
    <div class="col-lg-6">
        <x-card
            title="Permohonan Distribusi Masuk"
            subtitle="Daftar 5 pengajuan distribusi terkini dari cabang"
            icon="bi-send-check"
            :noPadding="true"
        >
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Kode & Tanggal</th>
                            <th>Cabang Pemohon</th>
                            <th class="text-center">Status</th>
                            <th class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($distribusiTerbaru as $dst)
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $dst->kode_distribusi }}</div>
                                    <small class="text-muted">{{ $dst->tanggal_pengajuan?->format('d/m/Y H:i') }}</small>
                                </td>
                                <td>
                                    <span class="fw-semibold text-dark">{{ $dst->cabang?->nama_cabang ?? 'Cabang' }}</span>
                                    <br><small class="text-muted">Oleh: {{ $dst->pemohon?->name ?? '-' }}</small>
                                </td>
                                <td class="text-center">
                                    @if($dst->status_pengajuan === 'Menunggu Konfirmasi')
                                        <span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Menunggu</span>
                                    @elseif($dst->status_pengajuan === 'Dikonfirmasi')
                                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Disetujui</span>
                                    @else
                                        <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Ditolak</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    <a href="{{ route('distribusi.show', $dst->id) }}" class="btn btn-sm btn-outline-primary" style="font-size: 11px;">
                                        Lihat &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">Belum ada permohonan distribusi yang diajukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 text-end bg-light border-top">
                <a href="{{ route('distribusi.index') }}" class="btn btn-sm btn-outline-primary">
                    Kelola Seluruh Distribusi &rarr;
                </a>
            </div>
        </x-card>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof ChartDataLabels !== 'undefined') {
            Chart.register(ChartDataLabels);
        }

        // Formatter Mata Uang Rupiah
        const formatRupiah = (val) => {
            return 'Rp ' + (val || 0).toLocaleString('id-ID');
        };

        // Formatter Unit
        const formatUnit = (val) => {
            return (val || 0).toLocaleString('id-ID') + ' unit';
        };

        // Konfigurasi default datalabels untuk diagram lingkaran/polar
        const circularDataLabels = (hasData, formatter) => ({
            display: hasData ? (ctx) => (ctx.dataset.data[ctx.dataIndex] > 0 ? 'auto' : false) : false,
            color: '#ffffff',
            backgroundColor: 'rgba(15, 23, 42, 0.75)',
            borderRadius: 4,
            padding: { top: 2, bottom: 2, left: 5, right: 5 },
            font: { size: 10, weight: '600' },
            formatter: formatter
        });

        // Konfigurasi default datalabels untuk diagram garis
        const lineDataLabels = (formatter) => ({
            display: 'auto',
            anchor: 'end',
            align: 'top',
            offset: 4,
            color: '#1e293b',
            backgroundColor: 'rgba(255, 255, 255, 0.85)',
            borderRadius: 4,
            padding: { top: 1, bottom: 1, left: 4, right: 4 },
            font: { size: 10, weight: '600' },
            formatter: formatter
        });

        const activeView = @json($activeView);

        // Helper bersama untuk Diagram Data Penjualan (Owner, Pusat, Cabang)
        const initSalesSummaryChart = (canvasId, labels, datasets) => {
            const ctx = document.getElementById(canvasId);
            if (!ctx) return;

            new Chart(ctx, {
                type: 'bar',
                data: { labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: { top: 24 } },
                    plugins: {
                        legend: { position: 'top', labels: { boxWidth: 12, font: { size: 12 } } },
                        datalabels: {
                            display: 'auto',
                            anchor: 'end',
                            align: 'top',
                            offset: 2,
                            color: '#1e293b',
                            font: { size: 11, weight: '600' },
                            formatter: (val) => formatRupiah(val)
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return (context.dataset.label ? context.dataset.label + ': ' : '') + formatRupiah(context.raw);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grace: '12%',
                            ticks: {
                                callback: function(value) {
                                    if (value >= 1000000) return (value / 1000000).toFixed(1) + ' Jt';
                                    if (value >= 1000) return (value / 1000).toFixed(0) + ' Rb';
                                    return value;
                                }
                            },
                            grid: { color: 'rgba(0, 0, 0, 0.05)' }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });
        };

        // =====================================================================
        // CHARTS: DASHBOARD OWNER
        // =====================================================================
        if (activeView === 'owner') {
            initSalesSummaryChart(
                'ownerPenjualanSummaryBarChart',
                ['Barang Keluar Hari Ini', 'Barang Keluar Bulan Ini'],
                [
                    {
                        label: 'Kantor Pusat (Rp)',
                        data: [{{ (int) $penjualanHariIniPusat }}, {{ (int) $penjualanBulanIniPusat }}],
                        backgroundColor: 'rgba(37, 99, 235, 0.85)',
                        borderColor: '#1d4ed8',
                        borderWidth: 1,
                        borderRadius: 6
                    },
                    {
                        label: 'Seluruh Cabang (Rp)',
                        data: [{{ (int) $penjualanHariIniCabang }}, {{ (int) $penjualanBulanIniCabang }}],
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderColor: '#059669',
                        borderWidth: 1,
                        borderRadius: 6
                    }
                ]
            );

            // 1. Dual Area Line Chart: Finansial 6 Bulan (Penjualan vs Pembelian)
            const ctxFin = document.getElementById('ownerFinancialBarChart');
            if (ctxFin) {
                new Chart(ctxFin, {
                    type: 'line',
                    data: {
                        labels: @json($bulanLabels),
                        datasets: [
                            {
                                label: 'Nilai Barang Keluar (Rp)',
                                data: @json($ownerPenjualanData),
                                borderColor: '#2563EB',
                                backgroundColor: 'rgba(37, 99, 235, 0.12)',
                                borderWidth: 2.5,
                                fill: true,
                                tension: 0.35,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                pointBackgroundColor: '#2563EB',
                            },
                            {
                                label: 'Barang Masuk Restock (Rp)',
                                data: @json($ownerPembelianData),
                                borderColor: '#F59E0B',
                                backgroundColor: 'rgba(245, 158, 11, 0.12)',
                                borderWidth: 2.5,
                                fill: true,
                                tension: 0.35,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                pointBackgroundColor: '#F59E0B',
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 24, right: 16 } },
                        plugins: {
                            legend: { position: 'top', labels: { boxWidth: 12, font: { size: 12 } } },
                            datalabels: lineDataLabels((val) => formatRupiah(val)),
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.dataset.label + ': ' + formatRupiah(context.raw);
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grace: '15%',
                                ticks: {
                                    callback: function(value) {
                                        if (value >= 1000000) return (value / 1000000).toFixed(0) + ' Jt';
                                        if (value >= 1000) return (value / 1000).toFixed(0) + ' Rb';
                                        return value;
                                    }
                                },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            x: { grid: { display: false } }
                        }
                    }
                });
            }

            // 2. Pie/Doughnut Chart: Penjualan per Operator
            const ctxProv = document.getElementById('ownerProviderPieChart');
            if (ctxProv) {
                const provLabels = @json($ownerProviderLabels);
                const provData = @json($ownerProviderOmsetData);
                const provColors = @json($ownerProviderColors);

                new Chart(ctxProv, {
                    type: 'doughnut',
                    data: {
                        labels: provLabels.length > 0 ? provLabels : ['Belum Ada Data'],
                        datasets: [{
                            data: provData.length > 0 ? provData : [1],
                            backgroundColor: provColors.length > 0 ? provColors : ['#E2E8F0'],
                            borderWidth: 2,
                            borderColor: '#FFFFFF',
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } },
                            datalabels: circularDataLabels(provData.length > 0, (val) => formatRupiah(val)),
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        if (provData.length === 0) return 'Belum ada data barang keluar';
                                        return context.label + ': ' + formatRupiah(context.raw);
                                    }
                                }
                            }
                        },
                        cutout: '62%'
                    }
                });
            }

            // 3. Horizontal Bar Chart: Peringkat Penjualan per Cabang vs Pusat
            const ctxCabang = document.getElementById('ownerCabangRankBarChart');
            if (ctxCabang) {
                new Chart(ctxCabang, {
                    type: 'bar',
                    data: {
                        labels: @json($ownerCabangLabels),
                        datasets: [{
                            label: 'Total Omset (Rp)',
                            data: @json($ownerCabangOmsetData),
                            backgroundColor: 'rgba(16, 185, 129, 0.85)',
                            borderColor: '#059669',
                            borderWidth: 1,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { right: 16 } },
                        plugins: {
                            legend: { display: false },
                            datalabels: {
                                display: 'auto',
                                anchor: 'end',
                                align: 'right',
                                offset: 4,
                                clamp: true,
                                color: '#1e293b',
                                font: { size: 11, weight: '600' },
                                formatter: (val) => formatRupiah(val)
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'Omset: ' + formatRupiah(context.raw);
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                grace: '22%',
                                ticks: {
                                    callback: function(value) {
                                        if (value >= 1000000) return (value / 1000000).toFixed(0) + ' Jt';
                                        if (value >= 1000) return (value / 1000).toFixed(0) + ' Rb';
                                        return value;
                                    }
                                },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            y: { grid: { display: false } }
                        }
                    }
                });
            }

            // 4. Smooth Area Line Chart: Tren Omset Harian 14 Hari Terakhir
            const ctxDaily = document.getElementById('ownerDailyLineChart');
            if (ctxDaily) {
                new Chart(ctxDaily, {
                    type: 'line',
                    data: {
                        labels: @json($dailyLabels),
                        datasets: [{
                            label: 'Omset Harian (Rp)',
                            data: @json($dailyOmsetData),
                            borderColor: '#2563EB',
                            backgroundColor: 'rgba(37, 99, 235, 0.1)',
                            borderWidth: 2.5,
                            fill: true,
                            tension: 0.35,
                            pointRadius: 3,
                            pointHoverRadius: 6,
                            pointBackgroundColor: '#2563EB'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 24, right: 16 } },
                        plugins: {
                            legend: { display: false },
                            datalabels: lineDataLabels((val) => formatRupiah(val)),
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'Omset: ' + formatRupiah(context.raw);
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grace: '15%',
                                ticks: {
                                    callback: function(value) {
                                        if (value >= 1000000) return (value / 1000000).toFixed(0) + ' Jt';
                                        if (value >= 1000) return (value / 1000).toFixed(0) + ' Rb';
                                        return value;
                                    }
                                },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            x: { grid: { display: false } }
                        }
                    }
                });
            }
        }

        // =====================================================================
        // CHARTS: DASHBOARD PUSAT
        // =====================================================================
        if (activeView === 'pusat') {
            initSalesSummaryChart(
                'pusatPenjualanSummaryBarChart',
                ['Barang Keluar Hari Ini', 'Barang Keluar Bulan Ini'],
                [
                    {
                        label: 'Kantor Pusat (Rp)',
                        data: [{{ (int) $penjualanHariIniPusat }}, {{ (int) $penjualanBulanIniPusat }}],
                        backgroundColor: 'rgba(37, 99, 235, 0.85)',
                        borderColor: '#1d4ed8',
                        borderWidth: 1,
                        borderRadius: 6
                    },
                    {
                        label: 'Seluruh Cabang (Rp)',
                        data: [{{ (int) $penjualanHariIniCabang }}, {{ (int) $penjualanBulanIniCabang }}],
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderColor: '#059669',
                        borderWidth: 1,
                        borderRadius: 6
                    }
                ]
            );

            // 1. Dual Area Line Chart: Alur Logistik Masuk vs Keluar (6 Bulan)
            const ctxLog = document.getElementById('pusatLogistikBarChart');
            if (ctxLog) {
                new Chart(ctxLog, {
                    type: 'line',
                    data: {
                        labels: @json($bulanLabels),
                        datasets: [
                            {
                                label: 'Unit Restock Masuk (Barang Masuk)',
                                data: @json($pusatMasukUnitData),
                                borderColor: '#0284c7',
                                backgroundColor: 'rgba(2, 132, 199, 0.12)',
                                borderWidth: 2.5,
                                fill: true,
                                tension: 0.35,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                pointBackgroundColor: '#0284c7'
                            },
                            {
                                label: 'Unit Distribusi Keluar (ke Cabang)',
                                data: @json($pusatKeluarUnitData),
                                borderColor: '#10B981',
                                backgroundColor: 'rgba(16, 185, 129, 0.12)',
                                borderWidth: 2.5,
                                fill: true,
                                tension: 0.35,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                pointBackgroundColor: '#10B981'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 24, right: 16 } },
                        plugins: {
                            legend: { position: 'top', labels: { boxWidth: 12, font: { size: 12 } } },
                            datalabels: lineDataLabels((val) => formatUnit(val)),
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.dataset.label + ': ' + formatUnit(context.raw);
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grace: '15%',
                                ticks: {
                                    callback: function(value) {
                                        return value.toLocaleString('id-ID') + ' pcs';
                                    }
                                },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            x: { grid: { display: false } }
                        }
                    }
                });
            }

            // 2. Doughnut Chart: Status Siklus Distribusi
            const ctxDonut = document.getElementById('pusatDistribusiDonutChart');
            if (ctxDonut) {
                const distCounts = [
                    {{ $distribusiMenunggu }},
                    {{ $distribusiDalamKirim }},
                    {{ $distribusiSelesai }},
                    {{ $distribusiDitolak }}
                ];
                const totalDist = distCounts.reduce((a, b) => a + b, 0);

                new Chart(ctxDonut, {
                    type: 'doughnut',
                    data: {
                        labels: ['Menunggu Approval', 'Dalam Pengiriman', 'Selesai Diterima', 'Ditolak'],
                        datasets: [{
                            data: totalDist > 0 ? distCounts : [1],
                            backgroundColor: totalDist > 0 ? ['#F59E0B', '#3B82F6', '#10B981', '#EF4444'] : ['#E2E8F0'],
                            borderWidth: 2,
                            borderColor: '#FFFFFF',
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } },
                            datalabels: circularDataLabels(totalDist > 0, (val) => val + ' pengajuan'),
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        if (totalDist === 0) return 'Belum ada siklus distribusi';
                                        return context.label + ': ' + context.raw + ' pengajuan';
                                    }
                                }
                            }
                        },
                        cutout: '62%'
                    }
                });
            }

            // 3. Polar Area Chart: Alokasi Distribusi per Cabang
            const ctxDistCab = document.getElementById('pusatCabangDistBarChart');
            if (ctxDistCab) {
                const cDistLabels = @json($pusatCabangDistLabels);
                const cDistData = @json($pusatCabangDistData);
                const cDistPalette = [
                    'rgba(99, 102, 241, 0.78)',
                    'rgba(16, 185, 129, 0.78)',
                    'rgba(59, 130, 246, 0.78)',
                    'rgba(245, 158, 11, 0.78)',
                    'rgba(236, 72, 153, 0.78)',
                    'rgba(20, 184, 166, 0.78)'
                ];

                new Chart(ctxDistCab, {
                    type: 'polarArea',
                    data: {
                        labels: cDistLabels.length > 0 ? cDistLabels : ['Belum Ada Distribusi'],
                        datasets: [{
                            label: 'Total Unit Disalurkan',
                            data: cDistData.length > 0 ? cDistData : [1],
                            backgroundColor: cDistData.length > 0
                                ? cDistLabels.map((_, idx) => cDistPalette[idx % cDistPalette.length])
                                : ['rgba(226, 232, 240, 0.8)'],
                            borderColor: '#FFFFFF',
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } },
                            datalabels: circularDataLabels(cDistData.length > 0, (val) => formatUnit(val)),
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        if (cDistData.length === 0) return 'Belum ada data distribusi';
                                        return context.label + ': ' + formatUnit(context.raw);
                                    }
                                }
                            }
                        },
                        scales: {
                            r: {
                                beginAtZero: true,
                                ticks: { display: false },
                                grid: { color: 'rgba(0, 0, 0, 0.06)' }
                            }
                        }
                    }
                });
            }

            // 4. Pie Chart: Komposisi Stok Gudang Pusat per Operator
            const ctxStokProv = document.getElementById('pusatStokProviderPieChart');
            if (ctxStokProv) {
                const spLabels = @json($pusatStokProviderLabels);
                const spData = @json($pusatStokProviderData);
                const spColors = @json($pusatStokProviderColors);

                new Chart(ctxStokProv, {
                    type: 'pie',
                    data: {
                        labels: spLabels.length > 0 ? spLabels : ['Belum Ada Stok'],
                        datasets: [{
                            data: spData.length > 0 ? spData : [1],
                            backgroundColor: spColors.length > 0 ? spColors : ['#E2E8F0'],
                            borderWidth: 2,
                            borderColor: '#FFFFFF',
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } },
                            datalabels: circularDataLabels(spData.length > 0, (val) => formatUnit(val)),
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        if (spData.length === 0) return 'Stok gudang pusat kosong';
                                        return context.label + ': ' + formatUnit(context.raw);
                                    }
                                }
                            }
                        }
                    }
                });
            }
        }

        // =====================================================================
        // CHARTS: DASHBOARD CABANG
        // =====================================================================
        if (activeView === 'cabang') {
            initSalesSummaryChart(
                'cabangPenjualanSummaryBarChart',
                ['Barang Keluar Hari Ini', 'Barang Keluar Bulan Ini'],
                [
                    {
                        label: 'Omset Cabang (Rp)',
                        data: [{{ (int) $penjualanCabangHariIni }}, {{ (int) $penjualanCabangBulanIni }}],
                        backgroundColor: ['rgba(16, 185, 129, 0.85)', 'rgba(37, 99, 235, 0.85)'],
                        borderColor: ['#059669', '#1d4ed8'],
                        borderWidth: 1,
                        borderRadius: 6
                    }
                ]
            );

            const ctxCabMetode = document.getElementById('cabangMetodeBayarChart');
            if (ctxCabMetode) {
                const mLabels = @json($cabangMetodeLabels);
                const mData = @json($cabangMetodeData);
                new Chart(ctxCabMetode, {
                    type: 'doughnut',
                    data: {
                        labels: mLabels.length > 0 ? mLabels : ['Belum Ada Barang Keluar'],
                        datasets: [{
                            data: mData.length > 0 ? mData : [1],
                            backgroundColor: mData.length > 0 ? ['#10B981', '#2563EB', '#F59E0B', '#8B5CF6', '#EC4899'] : ['#E2E8F0'],
                            borderWidth: 2,
                            borderColor: '#FFFFFF',
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } },
                            datalabels: circularDataLabels(mData.length > 0, (val) => formatRupiah(val)),
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        if (mData.length === 0) return 'Belum ada transaksi bulan ini';
                                        return context.label + ': ' + formatRupiah(context.raw);
                                    }
                                }
                            }
                        },
                        cutout: '60%'
                    }
                });
            }

            // 1. Area Line Chart: Tren Penjualan 7 Hari Terakhir
            const ctxCabHarian = document.getElementById('cabangHarianBarChart');
            if (ctxCabHarian) {
                new Chart(ctxCabHarian, {
                    type: 'line',
                    data: {
                        labels: @json($cabangHarianLabels),
                        datasets: [{
                            label: 'Omset Kasir (Rp)',
                            data: @json($cabangHarianOmsetData),
                            borderColor: '#2563EB',
                            backgroundColor: 'rgba(37, 99, 235, 0.12)',
                            borderWidth: 2.5,
                            fill: true,
                            tension: 0.35,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            pointBackgroundColor: '#2563EB'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: 24, right: 16 } },
                        plugins: {
                            legend: { display: false },
                            datalabels: lineDataLabels((val) => formatRupiah(val)),
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'Omset: ' + formatRupiah(context.raw);
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grace: '15%',
                                ticks: {
                                    callback: function(value) {
                                        if (value >= 1000000) return (value / 1000000).toFixed(1) + ' Jt';
                                        if (value >= 1000) return (value / 1000).toFixed(0) + ' Rb';
                                        return value;
                                    }
                                },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            x: { grid: { display: false } }
                        }
                    }
                });
            }

            // 2. Pie Chart: Komposisi Stok Cabang per Operator
            const ctxCabProv = document.getElementById('cabangProviderPieChart');
            if (ctxCabProv) {
                const cProvLabels = @json($cabangProviderLabels);
                const cProvData = @json($cabangProviderData);
                const cProvColors = @json($cabangProviderColors);

                new Chart(ctxCabProv, {
                    type: 'pie',
                    data: {
                        labels: cProvLabels.length > 0 ? cProvLabels : ['Belum Ada Stok'],
                        datasets: [{
                            data: cProvData.length > 0 ? cProvData : [1],
                            backgroundColor: cProvColors.length > 0 ? cProvColors : ['#E2E8F0'],
                            borderWidth: 2,
                            borderColor: '#FFFFFF',
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { size: 11 } } },
                            datalabels: circularDataLabels(cProvData.length > 0, (val) => formatUnit(val)),
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        if (cProvData.length === 0) return 'Stok cabang kosong';
                                        return context.label + ': ' + formatUnit(context.raw);
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // 3. Horizontal Bar Chart: Top 5 Voucher Terlaris di Cabang
            const ctxTopV = document.getElementById('cabangTopVoucherBarChart');
            if (ctxTopV) {
                const topLabels = @json($topVoucherLabels);
                const topData = @json($topVoucherUnitData);

                new Chart(ctxTopV, {
                    type: 'bar',
                    data: {
                        labels: topLabels.length > 0 ? topLabels : ['Belum Ada Barang Keluar'],
                        datasets: [{
                            label: 'Unit Terjual',
                            data: topData.length > 0 ? topData : [0],
                            backgroundColor: 'rgba(16, 185, 129, 0.85)',
                            borderColor: '#059669',
                            borderWidth: 1,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { right: 16 } },
                        plugins: {
                            legend: { display: false },
                            datalabels: {
                                display: topData.length > 0 ? 'auto' : false,
                                anchor: 'end',
                                align: 'right',
                                offset: 4,
                                clamp: true,
                                color: '#1e293b',
                                font: { size: 11, weight: '600' },
                                formatter: (val) => formatUnit(val)
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'Terjual: ' + formatUnit(context.raw);
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                grace: '18%',
                                ticks: {
                                    callback: function(value) {
                                        return value.toLocaleString('id-ID') + ' pcs';
                                    }
                                },
                                grid: { color: 'rgba(0, 0, 0, 0.05)' }
                            },
                            y: { grid: { display: false } }
                        }
                    }
                });
            }
        }
    });
</script>
@endpush
