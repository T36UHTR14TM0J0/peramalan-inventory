@extends('layouts.app')

@section('title', 'Peramalan Kebutuhan Stok (Single Exponential Smoothing) | Wijaya Inventory')
@section('topbar_title', 'Peramalan Stok (Metode SES)')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* ========================================================
       SES EXECUTIVE SUMMARY BANNER
       ======================================================== */
    .ses-hero-banner {
        background: linear-gradient(135deg, #0F172A 0%, #1E293B 60%, #1E3A8A 100%);
        border: 1px solid #334155;
        border-radius: 12px;
        padding: 22px 24px;
        color: #FFFFFF;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.12);
        margin-bottom: 20px;
        position: relative;
        overflow: hidden;
    }
    .ses-hero-banner::after {
        content: '';
        position: absolute;
        top: -50%;
        right: -10%;
        width: 320px;
        height: 320px;
        background: radial-gradient(circle, rgba(37, 99, 235, 0.18) 0%, transparent 70%);
        pointer-events: none;
    }
    .ses-chip-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(37, 99, 235, 0.25);
        border: 1px solid rgba(96, 165, 250, 0.4);
        color: #93C5FD;
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }
    .ses-accuracy-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: rgba(16, 185, 129, 0.18);
        border: 1px solid rgba(52, 211, 153, 0.4);
        color: #6EE7B7;
        font-size: 11px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
    }
    .ses-stat-card {
        background: #FFFFFF;
        border: 1px solid rgba(255, 255, 255, 0.95);
        border-left: 4px solid #2563EB;
        border-radius: 10px;
        padding: 14px 16px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.22);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        height: 100%;
    }
    .ses-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 26px rgba(0, 0, 0, 0.28);
    }
    .ses-stat-card.accent-info { border-left-color: #0284C7; }
    .ses-stat-card.accent-warning { border-left-color: #D97706; }
    .ses-stat-card.accent-primary { border-left-color: #2563EB; }
    .ses-stat-card.accent-success { border-left-color: #059669; }
    .ses-stat-card.accent-danger { border-left-color: #DC2626; }
    .ses-stat-label {
        font-size: 11px;
        color: #475569;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 5px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .ses-stat-val {
        font-size: 24px;
        font-weight: 800;
        color: #0F172A;
        line-height: 1.15;
        letter-spacing: -0.4px;
    }
    .ses-stat-unit {
        font-size: 12.5px;
        font-weight: 700;
        color: #64748B;
        margin-left: 2px;
    }
    .ses-financial-bar {
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        padding-top: 14px;
        margin-top: 16px;
    }

    /* ACTION BUTTONS */
    .btn-action-pembelian {
        background: #2563EB;
        color: #FFFFFF !important;
        font-weight: 600;
        font-size: 12px;
        border: 1px solid #1D4ED8;
        border-radius: 7px;
        padding: 7px 15px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        box-shadow: 0 2px 4px rgba(37, 99, 235, 0.3);
        transition: all 0.15s ease;
    }
    .btn-action-pembelian:hover {
        background: #1D4ED8;
        transform: translateY(-1px);
    }
    .btn-action-distribusi {
        background: #059669;
        color: #FFFFFF !important;
        font-weight: 600;
        font-size: 12px;
        border: 1px solid #047857;
        border-radius: 7px;
        padding: 7px 15px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .btn-action-distribusi:hover {
        background: #047857;
        transform: translateY(-1px);
    }
    .btn-explain-ses {
        background: rgba(255, 255, 255, 0.12);
        color: #FFFFFF !important;
        font-weight: 600;
        font-size: 12px;
        border: 1px solid rgba(255, 255, 255, 0.25);
        border-radius: 7px;
        padding: 7px 13px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .btn-explain-ses:hover {
        background: rgba(255, 255, 255, 0.2);
    }

    /* ========================================================
       SUMMARY KPI METRIC CARDS
       ======================================================== */
    .report-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
        margin-bottom: 20px;
    }
    @media (max-width: 992px) {
        .report-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .report-kpi-grid {
            grid-template-columns: 1fr;
        }
    }
    .kpi-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 13px 15px;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        height: 100%;
        min-height: 90px;
        transition: border-color 0.15s ease;
    }
    .kpi-card:hover {
        border-color: #CBD5E1;
    }
    .kpi-icon-box {
        width: 36px;
        height: 36px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .kpi-icon-primary { background: #EFF6FF; color: #1D4ED8; border: 1px solid #DBEAFE; }
    .kpi-icon-success { background: #ECFDF5; color: #047857; border: 1px solid #D1FAE5; }
    .kpi-icon-warning { background: #FFFBEB; color: #B45309; border: 1px solid #FEF3C7; }
    .kpi-icon-danger  { background: #FEF2F2; color: #B91C1C; border: 1px solid #FEE2E2; }
    .kpi-icon-slate   { background: #F8FAFC; color: #334155; border: 1px solid #E2E8F0; }

    .kpi-body { flex: 1; min-width: 0; }
    .kpi-label {
        font-size: 10.5px;
        font-weight: 700;
        color: #64748B;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 2px;
    }
    .kpi-value {
        font-size: 16.5px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.25;
        margin-bottom: 2px;
        word-break: break-word;
    }
    .kpi-subtext {
        font-size: 11px;
        color: #64748B;
        line-height: 1.35;
    }

    /* FILTER FORM */
    .filter-card-wrapper {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 14px 18px;
        margin-bottom: 20px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .select2-container--default .select2-selection--single {
        height: 38px !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 6px !important;
        background-color: #FFFFFF !important;
        display: flex;
        align-items: center;
        padding: 0 10px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #1E293B !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        line-height: 36px !important;
        padding-left: 0 !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
        right: 8px !important;
    }
    .btn-filter-apply {
        height: 38px;
        padding: 0 16px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        background: #172B4D;
        color: #FFFFFF;
        border: 1px solid #172B4D;
        transition: all 0.15s ease;
    }
    .btn-filter-apply:hover {
        background: #1E3A8A;
        border-color: #1E3A8A;
        color: #FFFFFF;
    }
    .btn-filter-reset {
        height: 38px;
        padding: 0 12px;
        border-radius: 6px;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #F8FAFC;
        color: #64748B;
        border: 1px solid #CBD5E1;
        transition: all 0.15s ease;
    }
    .btn-filter-reset:hover {
        background: #F1F5F9;
        color: #0F172A;
    }

    /* METHODOLOGY 4 STEPS CARDS */
    .ses-step-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 9px;
        padding: 14px 15px;
        height: 100%;
        position: relative;
        transition: all 0.2s ease;
    }
    .ses-step-card:hover {
        border-color: #93C5FD;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.06);
    }
    .ses-step-badge {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #EFF6FF;
        color: #1D4ED8;
        font-weight: 800;
        font-size: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 8px;
        border: 1px solid #BFDBFE;
    }
    .ses-step-title {
        font-size: 12.5px;
        font-weight: 700;
        color: #0F172A;
        margin-bottom: 4px;
    }
    .ses-step-desc {
        font-size: 11px;
        color: #64748B;
        line-height: 1.45;
        margin-bottom: 0;
    }

    .card-inner-padded {
        padding: 16px 18px;
    }

    .transparansi-formula-box {
        margin-top: 14px;
        padding: 14px 16px;
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 9px;
    }

    /* GRID SEARCH ALPHA PILLS */
    .alpha-grid-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 10px;
    }
    .alpha-candidate-pill {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        padding: 5px 9px;
        border-radius: 7px;
        background: #FFFFFF;
        border: 1px solid #CBD5E1;
        text-decoration: none;
        color: #334155;
        font-size: 11px;
        line-height: 1.25;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .alpha-candidate-pill:hover {
        border-color: #2563EB;
        background: #EFF6FF;
        color: #1D4ED8;
    }
    .alpha-candidate-pill.is-selected {
        border-color: #2563EB;
        background: #EFF6FF;
        color: #1E3A8A;
        box-shadow: 0 0 0 1px #2563EB;
    }
    .alpha-candidate-pill.is-optimal {
        border-color: #059669;
        background: #ECFDF5;
        color: #065F46;
    }

    /* POSISI SEBARAN STOK CARD */
    .stok-lokasi-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 11px 15px;
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 9px;
        height: 100%;
        transition: all 0.15s ease;
    }
    .stok-lokasi-card:hover {
        background: #FFFFFF;
        border-color: #CBD5E1;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .stok-pusat-border {
        border-left: 3.5px solid #2563EB !important;
    }
    .stok-cabang-border {
        border-left: 3.5px solid #059669 !important;
    }
    .stok-lokasi-icon {
        width: 32px;
        height: 32px;
        border-radius: 7px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14.5px;
        flex-shrink: 0;
    }
    .stok-lokasi-icon.icon-pusat {
        background: #EFF6FF;
        color: #2563EB;
        border: 1px solid #DBEAFE;
    }
    .stok-lokasi-icon.icon-cabang {
        background: #ECFDF5;
        color: #059669;
        border: 1px solid #D1FAE5;
    }
    .stok-lokasi-title {
        font-size: 12.5px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.25;
    }
    .stok-lokasi-sub {
        font-size: 11px;
        color: #64748B;
        margin-top: 1px;
    }

    /* TABLE */
    .modern-report-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .modern-report-table thead th {
        background: #172B4D !important;
        color: #FFFFFF !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 10px 12px;
        border: none !important;
        border-right: 1px solid rgba(255, 255, 255, 0.1) !important;
        vertical-align: middle;
    }
    .modern-report-table thead th:last-child {
        border-right: none !important;
    }
    .modern-report-table tbody td {
        padding: 9px 12px;
        font-size: 12px;
        color: #1E293B;
        border-top: none;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .modern-report-table tbody tr:hover td {
        background-color: #F8FAFC !important;
    }
    .modern-report-table tfoot th {
        background: #F8FAFC !important;
        border-top: 2px solid #CBD5E1 !important;
        border-bottom: 1px solid #CBD5E1 !important;
        border-right: 1px solid #EDF2F7 !important;
        padding: 9px 14px;
        font-size: 12px;
        color: #0F172A;
    }
    .order-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 24px;
        height: 20px;
        padding: 0 5px;
        font-size: 10.5px;
        font-weight: 700;
        border-radius: 4px;
        background: #F1F5F9;
        color: #172B4D;
        border: 1px solid #E2E8F0;
    }
    .code-chip {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 11px;
        font-weight: 600;
        color: #1E3A8A;
        background: #EFF6FF;
        border: 1px solid #BFDBFE;
        padding: 2px 7px;
        border-radius: 4px;
        display: inline-block;
    }
    .badge-stock-unit {
        background-color: #F8FAFC !important;
        color: #047857 !important;
        border: 1px solid #A7F3D0 !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        padding: 3px 9px !important;
        border-radius: 6px !important;
    }
    .badge-stock-pusat {
        background-color: #F8FAFC !important;
        color: #1D4ED8 !important;
        border: 1px solid #BFDBFE !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        padding: 3px 9px !important;
        border-radius: 6px !important;
    }
</style>
@endpush

@section('content')
@php
    $fmtAlpha = fn ($val) => rtrim(rtrim(number_format((float) $val, 2, '.', ''), '0'), '.');
    $hasValidMape = count($peramalanData) >= 2;
    if (! $hasValidMape) {
        $kategoriLabel = 'Belum Cukup Data Uji';
        $kategoriBadgeClass = 'bg-secondary';
    } elseif ($mapeAverage < 10) {
        $kategoriLabel = 'Sangat Akurat';
        $kategoriBadgeClass = 'bg-success';
    } elseif ($mapeAverage <= 20) {
        $kategoriLabel = 'Baik';
        $kategoriBadgeClass = 'bg-success';
    } elseif ($mapeAverage <= 50) {
        $kategoriLabel = 'Layak / Wajar';
        $kategoriBadgeClass = 'bg-warning text-dark';
    } else {
        $kategoriLabel = 'Tidak Akurat';
        $kategoriBadgeClass = 'bg-danger';
    }
@endphp
<div class="peramalan-index-wrapper">

    <!-- 1. PAGE HEADER -->
    <x-page-header
        title="Peramalan Kebutuhan Stok (Metode SES)"
        subtitle="Analisis deret waktu menggunakan metode Single Exponential Smoothing (SES), evaluasi galat MAPE, Safety Stock, dan Reorder Point (ROP)."
        icon="bi-graph-up-arrow"
        category="Metode Statistik & Rantai Pasok"
    >
        <div class="d-flex align-items-center gap-2">
            <a href="#metodologiSesSection" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1.5" style="font-size: 12px; font-weight: 600;">
                <i class="bi bi-calculator"></i>
                <span>Metodologi & Rumus SES</span>
            </a>
            @if(auth()->user()?->hasRole('Admin Pusat'))
                @if($selectedVoucher && $suggestedOrderQty > 0)
                    <a href="{{ $actionUrls['pembelian'] }}" class="btn-action-pembelian">
                        <i class="bi bi-cart-plus"></i>
                        <span>Buat Draft Restock ({{ number_format($suggestedOrderQty) }} Unit)</span>
                    </a>
                @endif
            @endif
        </div>
    </x-page-header>

    <!-- 2. EXECUTIVE SUMMARY BANNER (RINGKASAN HASIL SES & RESTOCK) -->
    <div class="ses-hero-banner">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2.5">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="ses-chip-badge">
                    <i class="bi bi-calculator-fill"></i> Single Exponential Smoothing (SES)
                </span>
                <span class="ses-accuracy-pill">
                    <i class="bi bi-sliders"></i> {{ $sesSummary['mode_label'] }}
                </span>
                @if($hasValidMape)
                    <span class="ses-accuracy-pill">
                        <i class="bi bi-check-circle-fill"></i> Akurasi: {{ $tingkatAkurasi }}% (MAPE {{ number_format($mapeAverage, 2) }}%)
                    </span>
                @endif
                <span class="badge {{ $kategoriBadgeClass }} px-2.5 py-1" style="font-size: 11px;" title="{{ $kategoriAkurasi }}">
                    Kualitas: {{ $kategoriLabel }}
                </span>
                <span class="badge {{ $isReorderNow ? 'bg-danger' : 'bg-success' }} px-2.5 py-1" style="font-size: 11px;">
                    ROP: {{ $ropStatus }}
                </span>
            </div>
            <div class="text-white-50 small">
                Target: <strong class="text-white">{{ $selectedVoucher?->nama_voucher ?? 'Tidak Ditemukan' }}</strong> &middot; {{ $namaLokasiFilter }}
            </div>
        </div>

        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-3 py-2 mb-3 rounded-2" style="background: rgba(56, 189, 248, 0.14); border: 1px solid rgba(56, 189, 248, 0.35);">
            <div class="small text-white">
                <i class="bi bi-calendar-event text-info me-1"></i>
                <strong>Peramalan Minggu Berikutnya ({{ $nextPeriodDateRange }}):</strong>
            </div>
            <div class="fw-bold text-info" style="font-size: 14px;">
                {{ number_format($finalPredictedDemand) }} Unit
                <span class="text-white-50 fw-normal" style="font-size: 12px;">({{ number_format($nextPeriodForecast, 2, ',', '.') }} unit)</span>
            </div>
        </div>

        <div class="row g-3.5 align-items-center mb-1">
            <!-- Sisi Kiri: Ringkasan Analitis Statistik SES -->
            <div class="col-lg-6">
                <h5 class="fw-bold text-white mb-2" style="font-size: 15px;">
                    <i class="bi bi-bar-chart-line-fill text-info me-1"></i> Kesimpulan Peramalan SES & Rekomendasi Pengadaan
                </h5>
                <p class="text-light text-opacity-95 mb-2" style="font-size: 13px; line-height: 1.6;">
                    {{ $sesSummary['narrative'] }}
                </p>
                <div class="small text-white-50 mb-3" style="font-size: 11.5px;">
                    <i class="bi bi-info-circle-fill text-warning me-1"></i>
                    <strong>Evaluasi Parameter:</strong> {{ $sesSummary['parameter_note'] }}
                </div>

                <!-- Actionable Buttons -->
                <div class="d-flex align-items-center gap-2 flex-wrap pt-1">
                    @if(auth()->user()?->hasRole('Admin Pusat'))
                        <a href="{{ $actionUrls['pembelian'] }}" class="btn-action-pembelian">
                            <i class="bi bi-cart-plus"></i>
                            <span>Buat Draft Barang Masuk Supplier ({{ number_format(max(10, $suggestedOrderQty)) }} Unit)</span>
                        </a>
                    @endif
                    @if(auth()->user()?->hasRole('Karyawan Cabang'))
                        @if($selectedCabangId && $selectedCabangId !== 'pusat')
                            <a href="{{ $actionUrls['distribusi'] }}" class="btn-action-distribusi">
                                <i class="bi bi-truck"></i>
                                <span>Ajukan Distribusi Cabang</span>
                            </a>
                        @endif
                    @endif
                    <a href="#metodologiSesSection" class="btn-explain-ses">
                        <i class="bi bi-journal-code"></i>
                        <span>Rincian Rumus SES</span>
                    </a>
                </div>
            </div>

            <!-- Sisi Kanan: 4 Kotak Metrik Utama SES & ROP -->
            <div class="col-lg-6">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="ses-stat-card accent-info">
                            <div class="ses-stat-label">
                                <i class="bi bi-graph-up-arrow text-info"></i>
                                <span>Hasil Peramalan SES (F<sub>t+1</sub>)</span>
                            </div>
                            <div class="ses-stat-val" style="color: #0369A1;">
                                {{ number_format($finalPredictedDemand) }}
                                <span class="ses-stat-unit">Unit ({{ number_format($nextPeriodForecast, 2, ',', '.') }})</span>
                            </div>
                            <div class="text-muted mt-1" style="font-size: 11px;">
                                <i class="bi bi-calendar3 me-1"></i>Periode: {{ $nextPeriodDateRange }}
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="ses-stat-card accent-warning">
                            <div class="ses-stat-label">
                                <i class="bi bi-shield-check text-warning"></i>
                                <span>Safety Stock (Buffer)</span>
                            </div>
                            <div class="ses-stat-val" style="color: #B45309;">
                                {{ number_format($safetyStock) }} <span class="ses-stat-unit">Unit</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="ses-stat-card accent-primary">
                            <div class="ses-stat-label">
                                <i class="bi bi-bell-fill text-primary"></i>
                                <span>Titik Pesan Ulang (ROP)</span>
                            </div>
                            <div class="ses-stat-val" style="color: #1D4ED8;">
                                {{ number_format($reorderPoint) }} <span class="ses-stat-unit">Unit</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="ses-stat-card {{ $suggestedOrderQty > 0 ? 'accent-danger' : 'accent-success' }}">
                            <div class="ses-stat-label">
                                <i class="bi bi-cart-plus-fill {{ $suggestedOrderQty > 0 ? 'text-danger' : 'text-success' }}"></i>
                                <span>Saran Order Restock</span>
                            </div>
                            <div class="ses-stat-val {{ $suggestedOrderQty > 0 ? 'text-danger' : 'text-success' }}">
                                {{ number_format($suggestedOrderQty) }} <span class="ses-stat-unit">Unit</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Strip Finansial & Estimasi Modal -->
        <div class="ses-financial-bar">
            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <div class="small text-white-50">Estimasi Kebutuhan Modal:</div>
                    <div class="fw-bold text-warning" style="font-size: 14px;">Rp {{ number_format($estimasiBiayaModal, 0, ',', '.') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-white-50">Potensi Nilai Barang Keluar:</div>
                    <div class="fw-bold text-info" style="font-size: 14px;">Rp {{ number_format($estimasiOmset, 0, ',', '.') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-white-50">Potensi Keuntungan Bersih:</div>
                    <div class="fw-bold text-success" style="font-size: 14px;">+Rp {{ number_format($estimasiMargin, 0, ',', '.') }} ({{ $marginPercent }}%)</div>
                </div>
                <div class="col-md-3 text-md-end">
                    <span class="badge {{ $isReorderNow ? 'bg-danger text-white' : 'bg-success text-white' }} px-3 py-1.5 fw-semibold" style="font-size: 11px;">
                        <i class="bi {{ $isReorderNow ? 'bi-shield-exclamation' : 'bi-shield-check' }} me-1"></i>
                        {{ $isReorderNow ? 'Status: Waktu Reorder' : 'Status: Stok Aman' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. SUMMARY KPI METRIC CARDS (3 GRID) -->
    <div class="report-kpi-grid">
        <!-- 1. Reorder Point (ROP) -->
        <div class="kpi-card">
            <div class="kpi-icon-box {{ $isReorderNow ? 'kpi-icon-danger' : 'kpi-icon-success' }}">
                <i class="bi {{ $isReorderNow ? 'bi-shield-exclamation' : 'bi-shield-check' }}"></i>
            </div>
            <div class="kpi-body">
                <div class="kpi-label">Titik Pesan Ulang (ROP)</div>
                <div class="kpi-value {{ $isReorderNow ? 'text-danger' : 'text-dark' }}">
                    {{ number_format($reorderPoint) }} Unit
                </div>
                <div class="kpi-subtext">
                    <span class="badge {{ $ropStatusBadge['class'] }} px-2 py-0.5" style="font-size: 10px;">
                        {{ $ropStatus }}
                    </span>
                    &middot; Lead Time: <strong>{{ $leadTimeDays }} Hari</strong>
                </div>
            </div>
        </div>

        <!-- 3. Stok Tersedia Saat Ini -->
        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-warning">
                <i class="bi bi-box-seam"></i>
            </div>
            <div class="kpi-body">
                <div class="kpi-label">Total Stok Tersedia</div>
                <div class="kpi-value text-dark">
                    {{ number_format($currentStock) }} Unit
                </div>
                <div class="kpi-subtext">
                    Laju Keluar: <strong>{{ $dailyBurnRate }} Unit/Hari</strong> &middot; Tahan: &plusmn; <strong>{{ $daysUntilStockout >= 900 ? 'âˆž' : $daysUntilStockout }} Hari</strong>
                </div>
            </div>
        </div>

        <!-- 4. Evaluasi Galat MAPE & Konstanta Alpha -->
        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-slate">
                <i class="bi bi-percent"></i>
            </div>
            <div class="kpi-body">
                <div class="kpi-label">Tingkat Kesalahan (MAPE)</div>
                <div class="kpi-value d-flex align-items-center gap-1.5 flex-wrap" style="color: #1E293B; font-size: 16px;">
                    @if($hasValidMape)
                        <span>{{ number_format($mapeAverage, 2) }}%</span>
                        <small class="text-success fw-semibold" style="font-size: 11.5px;">({{ $tingkatAkurasi }}% Akurat)</small>
                    @else
                        <span>&mdash;</span>
                    @endif
                    <span class="badge {{ $kategoriBadgeClass }}" style="font-size: 10.5px;" title="{{ $kategoriAkurasi }}">{{ $kategoriLabel }}</span>
                </div>
                <div class="kpi-subtext text-truncate" title="{{ $kategoriAkurasi }}">
                    Î± = <strong>{{ $fmtAlpha($alpha) }}</strong> ({{ $alphaMode === 'auto' ? 'Otomatis' : 'Manual' }}) &middot; {{ $kategoriAkurasi }}
                </div>
            </div>
        </div>
    </div>

    <!-- 4. PARAMETER FILTER INTERAKTIF (VOUCHER, LOKASI, MODE GANDA ALPHA, LEAD TIME) -->
    <div class="filter-card-wrapper">
        <form method="GET" action="{{ route('peramalan.index') }}" id="filterPeramalanForm">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small text-muted fw-bold mb-1">PRODUK VOUCHER</label>
                    <select name="voucher_id" id="filterVoucherSelect" class="form-select">
                        @foreach($vouchers as $v)
                            <option value="{{ $v->id }}" {{ $selectedVoucherId == $v->id ? 'selected' : '' }}>
                                {{ $v->nama_voucher }} ({{ $v->nama_provider ?? $v->provider?->nama_provider }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small text-muted fw-bold mb-1">CAKUPAN LOKASI</label>
                    @if(auth()->user()->hasRole('Karyawan Cabang'))
                        <input type="text" class="form-control" value="Cabang {{ auth()->user()->cabang?->nama_cabang ?? 'Cabang Anda' }}" readonly style="height: 38px; background-color: #F8FAFC; font-weight: 600; font-size: 12.5px;">
                        <input type="hidden" name="cabang_id" value="{{ auth()->user()->cabang_id }}">
                    @else
                        <select name="cabang_id" id="filterCabangSelect" class="form-select">
                            <option value="">Semua Lokasi (Pusat & Seluruh Cabang)</option>
                            <option value="pusat" {{ $selectedCabangId === 'pusat' ? 'selected' : '' }}>Khusus Gudang Pusat</option>
                            @foreach($cabangs as $c)
                                <option value="{{ $c->id }}" {{ $selectedCabangId == $c->id ? 'selected' : '' }}>
                                    Cabang {{ $c->nama_cabang }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="form-label small text-muted fw-bold mb-1" title="Pilih pencarian otomatis berdasarkan MAPE terkecil atau masukkan nilai Alpha (0.1 - 0.9) secara manual">
                        KONSTANTA PEMULUSAN ALPHA (&alpha;)
                    </label>
                    <div class="input-group">
                        <select name="alpha_mode" id="alphaModeSelect" class="form-select fw-semibold" style="height: 38px; font-size: 12px; max-width: 62%;">
                            <option value="auto" {{ $alphaMode === 'auto' ? 'selected' : '' }}>Otomatis (MAPE Terkecil)</option>
                            <option value="manual" {{ $alphaMode === 'manual' ? 'selected' : '' }}>Input Manual (&alpha;)</option>
                        </select>
                        <input
                            type="number"
                            step="0.01"
                            min="0.1"
                            max="0.9"
                            name="alpha"
                            id="alphaValueInput"
                            value="{{ $fmtAlpha($alpha) }}"
                            data-optimal="{{ $fmtAlpha($optimalAlpha) }}"
                            class="form-control text-center fw-bold"
                            style="height: 38px; font-size: 12.5px; {{ $alphaMode === 'auto' ? 'background-color: #F1F5F9; color: #475569;' : '' }}"
                            {{ $alphaMode === 'auto' ? 'readonly' : '' }}
                            title="Nilai Alpha antara 0.1 s/d 0.9"
                        >
                    </div>
                </div>

                <div class="col-lg-2 col-md-4">
                    <label class="form-label small text-muted fw-bold mb-1" title="Estimasi hari tunggu kirim dari pemasok">
                        LEAD TIME SUPPLIER
                    </label>
                    <div class="input-group">
                        <input type="number" min="1" max="30" name="lead_time" value="{{ $leadTimeDays }}" class="form-control text-center fw-bold" style="height: 38px; font-size: 12.5px;">
                        <span class="input-group-text bg-light text-muted" style="font-size: 12px; padding: 0 10px;">Hari</span>
                    </div>
                </div>

                <div class="col-lg-1 col-md-2">
                    <div class="d-flex gap-1.5">
                        <button type="submit" class="btn-filter-apply w-100" title="Hitung Peramalan SES">
                            <i class="bi bi-calculator"></i>
                        </button>
                        @if(request()->hasAny(['voucher_id', 'cabang_id', 'alpha', 'alpha_mode', 'lead_time']))
                            <a href="{{ route('peramalan.index') }}" class="btn-filter-reset" title="Reset parameter">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- 5. VISUALISASI GRAFIK DERET WAKTU SES (CHART.JS) -->
    <x-card
        title="Grafik Perbandingan Barang Keluar Aktual vs Peramalan SES & Batas ROP"
        subtitle="Visualisasi deret waktu mingguan antara barang keluar riil (A_t), kurva pemulusan Single Exponential Smoothing (F_t), ambang Reorder Point (ROP), dan Safety Stock."
        icon="bi-graph-up-arrow"
        noPadding="true"
        class="mb-3.5"
    >
        <div class="card-inner-padded">
            <div style="position: relative; height: 310px; width: 100%;">
                <canvas id="peramalanChart"></canvas>
            </div>
        </div>
    </x-card>

    <!-- 6. METODOLOGI & TRANSPARANSI KALKULASI RUMUS SES -->
    <div id="metodologiSesSection">
        <x-card
            title="Metodologi & Transparansi Perhitungan Single Exponential Smoothing (SES)"
            subtitle="Tahapan matematis pemulusan eksponensial tunggal, pengukuran kesalahan MAPE, penentuan konstanta Alpha optimal, dan perhitungan titik pesan ulang."
            icon="bi-journal-richtext"
            noPadding="true"
            class="mb-3.5"
        >
            <div class="card-inner-padded">
                <div class="row g-2.5">
                    <!-- TAHAP 1 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="ses-step-card">
                            <div class="ses-step-badge">1</div>
                            <div class="ses-step-title">Agregasi Data Aktual (A<sub>t</sub>)</div>
                            <p class="ses-step-desc">
                                Mengelompokkan riwayat transaksi barang keluar voucher mingguan secara kronologis. Nilai periode pertama menjadi inisialisasi awal <strong>F<sub>1</sub> = A<sub>1</sub></strong>.
                            </p>
                            <div class="mt-2.5 pt-2 border-top small text-muted">
                                Aktual Terakhir (A<sub>t</sub>): <strong class="text-dark">{{ number_format($formulaBreakdown['ses']['last_actual'] ?? 0) }} Unit</strong>
                            </div>
                        </div>
                    </div>

                    <!-- TAHAP 2 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="ses-step-card">
                            <div class="ses-step-badge">2</div>
                            <div class="ses-step-title">Pemulusan Eksponensial (&alpha;)</div>
                            <p class="ses-step-desc">
                                Menghitung proyeksi periode berikutnya dengan bobot konstanta pemulusan <strong>&alpha; ({{ $fmtAlpha($alpha) }})</strong> terhadap barang keluar aktual dan ramalan sebelumnya.
                            </p>
                            <div class="mt-2.5 pt-2 border-top small text-muted">
                                Proyeksi F<sub>t+1</sub>: <strong class="text-primary">{{ number_format($nextPeriodForecast, 2, ',', '.') }} &approx; {{ number_format($finalPredictedDemand) }} Unit</strong>
                            </div>
                        </div>
                    </div>

                    <!-- TAHAP 3 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="ses-step-card">
                            <div class="ses-step-badge">3</div>
                            <div class="ses-step-title">Evaluasi Galat MAPE</div>
                            <p class="ses-step-desc">
                                Mengukur rata-rata persentase kesalahan absolut antara nilai aktual dan ramalan SES pada seluruh periode uji untuk memvalidasi kelayakan model (standar Lewis, 1982).
                            </p>
                            <div class="mt-2.5 pt-2 border-top small text-muted">
                                Nilai MAPE: <strong class="text-success">{{ number_format($mapeAverage, 2) }}% ({{ $kategoriAkurasi }})</strong>
                            </div>
                        </div>
                    </div>

                    <!-- TAHAP 4 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="ses-step-card">
                            <div class="ses-step-badge">4</div>
                            <div class="ses-step-title">Safety Stock &amp; ROP</div>
                            <p class="ses-step-desc">
                                Menghitung cadangan pengaman (Service Level 95%, Z = 1,65) selama waktu tunggu pengiriman ({{ $leadTimeDays }} hari) untuk menentukan titik pemesanan kembali.
                            </p>
                            <div class="mt-2.5 pt-2 border-top small text-muted">
                                Ambang ROP: <strong class="text-danger">{{ number_format($reorderPoint) }} Unit</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DETAIL SUBSTITUSI FORMULA MATEMATIKA TERBUKA -->
                <div class="transparansi-formula-box">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2.5">
                        <span class="fw-bold text-dark small">
                            <i class="bi bi-calculator me-1 text-primary"></i> Substitusi Rumus Matematika Periode Ini
                        </span>
                        <span class="badge bg-white text-secondary border" style="font-size: 10.5px;">Formula Statistik Terbuka</span>
                    </div>
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <div class="text-muted mb-1">1. Rumus Single Exponential Smoothing: <code>{{ $formulaBreakdown['ses']['formula'] }}</code></div>
                            <div class="font-monospace text-primary fw-bold">
                                {{ $formulaBreakdown['ses']['substitution'] }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted mb-1">2. Evaluasi Mean Absolute Percentage Error: <code>{{ $formulaBreakdown['mape']['formula'] }}</code></div>
                            <div class="font-monospace text-dark fw-bold">
                                {{ $formulaBreakdown['mape']['substitution'] }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted mb-1">3. Titik Pesan Ulang (ROP): <code>{{ $formulaBreakdown['rop']['formula'] }}</code></div>
                            <div class="font-monospace text-danger fw-bold">
                                {{ $formulaBreakdown['rop']['substitution'] }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted mb-1">4. Kuantitas Saran Restock: <code>{{ $formulaBreakdown['restock']['formula'] }}</code></div>
                            <div class="font-monospace text-success fw-bold">
                                {{ $formulaBreakdown['restock']['substitution'] }}
                            </div>
                        </div>
                    </div>

                    @if(!empty($gridSearch['evaluated_alphas']))
                        <div class="mt-3 pt-2.5 border-top">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <span class="small fw-bold text-secondary">
                                    <i class="bi bi-grid-3x3-gap me-1"></i> Perbandingan Uji Konstanta Alpha (&alpha;) terhadap MAPE (Klik untuk uji manual):
                                </span>
                                <span class="small text-muted">
                                    Optimal: <strong class="text-success">&alpha; = {{ $fmtAlpha($optimalAlpha) }} (MAPE {{ number_format($optimalMape, 2) }}%)</strong>
                                </span>
                            </div>
                            <div class="alpha-grid-strip">
                                @foreach($gridSearch['evaluated_alphas'] as $cand)
                                    @php
                                        $isOptimal = abs($cand['alpha'] - $optimalAlpha) < 0.001;
                                        $isSelected = abs($cand['alpha'] - $alpha) < 0.001;
                                        $candLabel = $fmtAlpha($cand['alpha']);
                                    @endphp
                                    <button
                                        type="button"
                                        class="alpha-candidate-pill {{ $isOptimal ? 'is-optimal' : '' }} {{ $isSelected ? 'is-selected' : '' }} js-pick-alpha"
                                        data-alpha="{{ $candLabel }}"
                                        title="Gunakan Î± = {{ $candLabel }} (Prediksi: {{ number_format($cand['next_forecast'], 2) }} Unit)"
                                    >
                                        <span class="fw-bold">&alpha; = {{ $candLabel }}{{ $isOptimal ? ' â˜…' : '' }}</span>
                                        <span class="text-muted" style="font-size: 10px;">MAPE {{ number_format($cand['mape'], 1) }}%</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </x-card>
    </div>

    <!-- 7. POSISI SEBARAN STOK RIIL PER LOKASI -->
    <x-card
        title="Posisi Sebaran Stok Fisik per Lokasi"
        subtitle="Rincian kuantitas fisik voucher yang saat ini tersedia di gudang kantor pusat dan etalase cabang."
        icon="bi-geo-alt"
        noPadding="true"
        class="mb-3.5"
    >
        <div class="card-inner-padded">
            <div class="row g-2.5">
                <div class="col-lg-4 col-md-6">
                    <div class="stok-lokasi-card stok-pusat-border">
                        <div class="d-flex align-items-center gap-2.5">
                            <div class="stok-lokasi-icon icon-pusat">
                                <i class="bi bi-building"></i>
                            </div>
                            <div>
                                <div class="stok-lokasi-title">Gudang Kantor Pusat</div>
                                <div class="stok-lokasi-sub">Persediaan induk logistik</div>
                            </div>
                        </div>
                        <span class="badge-stock-pusat">{{ number_format($stokPusatQty) }} Unit</span>
                    </div>
                </div>
                @foreach($stokCabangList as $sc)
                    <div class="col-lg-4 col-md-6">
                        <div class="stok-lokasi-card stok-cabang-border">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="stok-lokasi-icon icon-cabang">
                                    <i class="bi bi-shop"></i>
                                </div>
                                <div>
                                    <div class="stok-lokasi-title">{{ $sc['nama_cabang'] }}</div>
                                    <div class="stok-lokasi-sub">Etalase operasional cabang</div>
                                </div>
                            </div>
                            <span class="badge-stock-unit">{{ number_format($sc['stok']) }} Unit</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </x-card>

    <!-- 8. TABEL RINCIAN DERET WAKTU PERHITUNGAN SES MINGGUAN -->
    <x-card
        title="Tabel Perhitungan Deret Waktu Single Exponential Smoothing (SES)"
        subtitle="Rincian data aktual mingguan (A_t), nilai hasil pemulusan SES (F_t), selisih galat absolut, dan persentase kesalahan (APE/MAPE)."
        icon="bi-table"
        :badge="count($peramalanData) . ' PERIODE HISTORIS'"
        noPadding="true"
        class="mb-0"
    >
        <div class="table-responsive">
            <table class="table modern-report-table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 55px; white-space: nowrap;" class="text-center">NO</th>
                        <th class="text-start" style="min-width: 140px; white-space: nowrap;">Periode Waktu</th>
                        <th class="text-center" style="min-width: 130px; white-space: nowrap;">Tanggal Mulai</th>
                        <th class="text-end" style="min-width: 170px; white-space: nowrap;">Barang Keluar Aktual (A<sub>t</sub>)</th>
                        <th class="text-end" style="min-width: 165px; white-space: nowrap;">Peramalan SES (F<sub>t</sub>)</th>
                        <th class="text-end" style="min-width: 175px; white-space: nowrap;">Galat Absolut |A<sub>t</sub> - F<sub>t</sub>|</th>
                        <th class="text-center" style="min-width: 175px; white-space: nowrap;">Galat Persentase (APE)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($peramalanData as $index => $row)
                        <tr>
                            <td class="text-center">
                                <span class="order-pill">{{ $index + 1 }}</span>
                            </td>
                            <td>
                                <span class="code-chip">Minggu {{ $row['periode'] }}</span>
                            </td>
                            <td class="text-center text-secondary" style="font-size: 12px;">
                                {{ $row['tanggal'] }}
                            </td>
                            <td class="text-end fw-bold text-dark">
                                {{ number_format($row['aktual'], 0) }} Unit
                            </td>
                            <td class="text-end fw-bold text-primary">
                                {{ number_format(round($row['forecast']), 0, ',', '.') }} Unit
                            </td>
                            <td class="text-end text-muted">
                                {{ !empty($row['is_initial']) ? 'â€”' : number_format(round($row['error']), 0, ',', '.') }}
                            </td>
                            <td class="text-center">
                                @if(!empty($row['is_initial']))
                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-0.5 rounded" style="font-size: 11px; font-weight: 600;">
                                        Inisialisasi (Fâ‚ = Aâ‚)
                                    </span>
                                @elseif($row['mape'] < 10)
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-0.5 rounded" style="font-size: 11px; font-weight: 600;">
                                        Sangat Akurat ({{ number_format($row['mape'], 2) }}%)
                                    </span>
                                @elseif($row['mape'] <= 20)
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-0.5 rounded" style="font-size: 11px; font-weight: 600;">
                                        Baik ({{ number_format($row['mape'], 2) }}%)
                                    </span>
                                @elseif($row['mape'] <= 50)
                                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 px-2 py-0.5 rounded" style="font-size: 11px; font-weight: 600;">
                                        Layak / Wajar ({{ number_format($row['mape'], 2) }}%)
                                    </span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-0.5 rounded" style="font-size: 11px; font-weight: 600;">
                                        Tidak Akurat ({{ number_format($row['mape'], 2) }}%)
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                Belum ada riwayat transaksi barang keluar untuk voucher ini pada lokasi terpilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($peramalanData) > 0)
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end fw-bold">Rata-Rata Deret Waktu &amp; MAPE (&alpha; = {{ $fmtAlpha($alpha) }}):</th>
                            <th class="text-end fw-bold text-dark">
                                {{ number_format(collect($peramalanData)->avg('aktual'), 0) }} Unit/Mgg
                            </th>
                            <th class="text-end fw-bold text-primary">
                                {{ number_format(round(collect($peramalanData)->avg('forecast')), 0, ',', '.') }} Unit
                            </th>
                            <th class="text-end text-muted">
                                {{ count($peramalanData) > 1 ? number_format(round(collect($peramalanData)->slice(1)->avg('error')), 0, ',', '.') : '0' }}
                            </th>
                            <th class="text-center">
                                @if(count($peramalanData) >= 2)
                                    <span class="badge bg-success text-white px-2.5 py-1" style="font-size: 11px;">
                                        MAPE: {{ number_format($mapeAverage, 2) }}% (Akurasi {{ $tingkatAkurasi }}%)
                                    </span>
                                @else
                                    <span class="badge bg-secondary text-white px-2.5 py-1" style="font-size: 11px;">
                                        Minimal 2 Periode Uji
                                    </span>
                                @endif
                            </th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </x-card>

</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Inisialisasi Select2 untuk filter voucher & cabang
        if (typeof $ !== 'undefined' && $.fn.select2) {
            $('#filterVoucherSelect').select2({
                placeholder: 'Pilih Voucher',
                width: '100%'
            });
            $('#filterCabangSelect').select2({
                placeholder: 'Pilih Lokasi',
                width: '100%'
            });
        }

        // 2. Interaksi Mode Ganda Alpha (Otomatis vs Manual)
        const alphaModeSelect = document.getElementById('alphaModeSelect');
        const alphaValueInput = document.getElementById('alphaValueInput');
        const filterForm = document.getElementById('filterPeramalanForm');

        if (alphaModeSelect && alphaValueInput) {
            alphaModeSelect.addEventListener('change', function () {
                if (this.value === 'auto') {
                    alphaValueInput.readOnly = true;
                    alphaValueInput.value = alphaValueInput.dataset.optimal || '0.2';
                    alphaValueInput.style.backgroundColor = '#F1F5F9';
                    alphaValueInput.style.color = '#475569';
                } else {
                    alphaValueInput.readOnly = false;
                    alphaValueInput.style.backgroundColor = '#FFFFFF';
                    alphaValueInput.style.color = '#0F172A';
                    alphaValueInput.focus();
                    alphaValueInput.select();
                }
            });
        }

        // Klik kandidat Alpha pada tabel Grid Search untuk langsung menghitung dengan Alpha manual tersebut
        document.querySelectorAll('.js-pick-alpha').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (alphaModeSelect && alphaValueInput && filterForm) {
                    alphaModeSelect.value = 'manual';
                    alphaValueInput.readOnly = false;
                    alphaValueInput.value = this.dataset.alpha;
                    filterForm.submit();
                }
            });
        });

        // 3. Render Grafik Deret Waktu SES (Chart.js)
        const ctx = document.getElementById('peramalanChart');
        if (ctx) {
            const chartData = @json($chartData);

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'Barang Keluar Aktual (A_t)',
                            data: chartData.aktual,
                            borderColor: '#2563EB',
                            backgroundColor: 'rgba(37, 99, 235, 0.1)',
                            borderWidth: 2.8,
                            tension: 0.25,
                            pointBackgroundColor: '#2563EB',
                            pointRadius: 4.5,
                            pointHoverRadius: 6.5,
                            fill: false
                        },
                        {
                            label: 'Peramalan SES (F_t, Î± = {{ rtrim(rtrim(number_format((float) $alpha, 2, '.', ''), '0'), '.') }})',
                            data: chartData.ses,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(5, 150, 105, 0.08)',
                            borderWidth: 2.2,
                            borderDash: [5, 5],
                            tension: 0.25,
                            pointBackgroundColor: '#059669',
                            pointRadius: 4.5,
                            fill: false
                        },
                        {
                            label: 'Titik Pesan Ulang (ROP)',
                            data: chartData.reorder_point,
                            borderColor: '#DC2626',
                            borderWidth: 1.8,
                            borderDash: [6, 4],
                            pointRadius: 0,
                            fill: false
                        },
                        {
                            label: 'Cadangan Aman (Safety Stock)',
                            data: chartData.safety_stock,
                            borderColor: '#D97706',
                            borderWidth: 1.6,
                            borderDash: [3, 3],
                            pointRadius: 0,
                            fill: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                boxWidth: 14,
                                font: {
                                    size: 11.5,
                                    weight: '600'
                                },
                                color: '#1E293B',
                                padding: 14
                            }
                        },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            titleFont: { size: 12.5, weight: '700' },
                            bodyFont: { size: 12 },
                            padding: 11,
                            cornerRadius: 8
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: '#F1F5F9'
                            },
                            ticks: {
                                font: { size: 11 },
                                color: '#64748B'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                font: { size: 11, weight: '600' },
                                color: '#64748B'
                            }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush
