@extends('layouts.app')

@section('title', 'Peramalan Kebutuhan Stok (Full AI Demand Forecasting) | Wijaya Inventory')
@section('topbar_title', 'Peramalan Stok Berbasis AI')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* ========================================================
       AI HERO BANNER & EXECUTIVE RECOMMENDATION
       ======================================================== */
    .ai-hero-banner {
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
    .ai-hero-banner::after {
        content: '';
        position: absolute;
        top: -50%;
        right: -10%;
        width: 320px;
        height: 320px;
        background: radial-gradient(circle, rgba(37, 99, 235, 0.18) 0%, transparent 70%);
        pointer-events: none;
    }
    .ai-chip-badge {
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
    .ai-confidence-pill {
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
    .ai-stat-card {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 9px;
        padding: 11px 14px;
        backdrop-filter: blur(4px);
        transition: all 0.2s ease;
    }
    .ai-stat-card:hover {
        background: rgba(255, 255, 255, 0.08);
        border-color: rgba(255, 255, 255, 0.2);
    }
    .ai-stat-label {
        font-size: 10px;
        color: #94A3B8;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 2px;
    }
    .ai-stat-val {
        font-size: 16.5px;
        font-weight: 800;
        color: #FFFFFF;
        line-height: 1.2;
    }
    .ai-financial-bar {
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
    .btn-explain-ai {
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
    .btn-explain-ai:hover {
        background: rgba(255, 255, 255, 0.2);
    }

    /* ========================================================
       SUMMARY KPI METRIC CARDS
       ======================================================== */
    .report-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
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
    .kpi-icon-purple  { background: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; }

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

    /* HOW AI WORKS (4 STEPS CARDS) */
    .ai-step-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 9px;
        padding: 14px 15px;
        height: 100%;
        position: relative;
        transition: all 0.2s ease;
    }
    .ai-step-card:hover {
        border-color: #93C5FD;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.06);
    }
    .ai-step-badge {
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
    .ai-step-title {
        font-size: 12.5px;
        font-weight: 700;
        color: #0F172A;
        margin-bottom: 4px;
    }
    .ai-step-desc {
        font-size: 11px;
        color: #64748B;
        line-height: 1.45;
        margin-bottom: 0;
    }

    /* CARD INNER PADDED (Presisi 18px Sejajar Header) */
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
<div class="peramalan-index-wrapper">

    <!-- 1. PAGE HEADER -->
    <x-page-header
        title="Peramalan Kebutuhan Stok (AI Demand Forecasting)"
        subtitle="Analisis peramalan cerdas berbasis AI membaca momentum kalender riil, batas aman stok (Safety Stock), dan rekomendasi pengadaan."
        icon="bi-cpu-fill"
        category="Kecerdasan Buatan & Rantai Pasok"
    >
        <div class="d-flex align-items-center gap-2">
            <a href="#howAiWorksSection" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1.5" style="font-size: 12px; font-weight: 600;">
                <i class="bi bi-question-circle"></i>
                <span>Cara Kerja AI</span>
            </a>
            @can('pembelian.create')
                @if($selectedVoucher && $suggestedOrderQty > 0)
                    <a href="{{ $actionUrls['pembelian'] }}" class="btn-action-pembelian">
                        <i class="bi bi-cart-plus"></i>
                        <span>Buat Draft Restock ({{ number_format($suggestedOrderQty) }} Unit)</span>
                    </a>
                @endif
            @endcan
        </div>
    </x-page-header>

    <!-- 2. AI EXECUTIVE COMMAND HERO (REKOMENDASI CERDAS & RESTOCK) -->
    <div class="ai-hero-banner">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2.5">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="ai-chip-badge">
                    <i class="bi bi-stars"></i> Rekomendasi Restock AI
                </span>
                <span class="ai-confidence-pill">
                    <i class="bi bi-check-circle-fill"></i> Confidence: {{ $aiResult['confidence'] ?? 'Tinggi' }}
                </span>
                <span class="badge {{ $isReorderNow ? 'bg-danger' : 'bg-success' }} px-2.5 py-1" style="font-size: 11px;">
                    ROP: {{ $ropStatus }}
                </span>
            </div>
            <div class="text-white-50 small">
                Target: <strong class="text-white">{{ $selectedVoucher?->nama_voucher }}</strong> &middot; {{ $namaLokasiFilter }}
            </div>
        </div>

        <div class="row g-3.5 align-items-center mb-1">
            <!-- Sisi Kiri: Narasi Keputusan Bisnis AI -->
            <div class="col-lg-6">
                <h5 class="fw-bold text-white mb-2" style="font-size: 15px;">
                    <i class="bi bi-robot text-info me-1"></i> Keputusan & Rekomendasi Manajerial AI
                </h5>
                <p class="text-light text-opacity-95 mb-2" style="font-size: 13px; line-height: 1.6;">
                    {{ $aiResult['recommendation_narrative'] }}
                </p>
                <div class="small text-white-50 mb-3" style="font-size: 11.5px;">
                    <i class="bi bi-lightning-charge-fill text-warning me-1"></i>
                    <strong>Pola Momentum:</strong> {{ $aiResult['trend_reason'] }}
                </div>

                <!-- Actionable Buttons -->
                <div class="d-flex align-items-center gap-2 flex-wrap pt-1">
                    @can('pembelian.create')
                        <a href="{{ $actionUrls['pembelian'] }}" class="btn-action-pembelian">
                            <i class="bi bi-cart-plus"></i>
                            <span>Buat Draft Pembelian Supplier ({{ number_format(max(10, $suggestedOrderQty)) }} Unit)</span>
                        </a>
                    @endcan
                    @can('distribusi.ajukan')
                        @if($selectedCabangId && $selectedCabangId !== 'pusat')
                            <a href="{{ $actionUrls['distribusi'] }}" class="btn-action-distribusi">
                                <i class="bi bi-truck"></i>
                                <span>Ajukan Distribusi Cabang</span>
                            </a>
                        @endif
                    @endcan
                    <a href="#howAiWorksSection" class="btn-explain-ai">
                        <i class="bi bi-info-circle"></i>
                        <span>Pelajari Logika Hitung AI</span>
                    </a>
                </div>
            </div>

            <!-- Sisi Kanan: 4 Kotak Metrik Cerdas -->
            <div class="col-lg-6">
                <div class="row g-2">
                    <div class="col-6">
                        <div class="ai-stat-card">
                            <div class="ai-stat-label">Prediksi Permintaan AI</div>
                            <div class="ai-stat-val text-info">{{ number_format($finalPredictedDemand) }} <small class="text-white-50" style="font-size: 11px;">Unit</small></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="ai-stat-card">
                            <div class="ai-stat-label">Safety Stock (Buffer)</div>
                            <div class="ai-stat-val text-warning">{{ number_format($safetyStock) }} <small class="text-white-50" style="font-size: 11px;">Unit</small></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="ai-stat-card">
                            <div class="ai-stat-label">Titik Pesan Ulang (ROP)</div>
                            <div class="ai-stat-val text-white">{{ number_format($reorderPoint) }} <small class="text-white-50" style="font-size: 11px;">Unit</small></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="ai-stat-card">
                            <div class="ai-stat-label">Saran Order Restock</div>
                            <div class="ai-stat-val text-white">{{ number_format($suggestedOrderQty) }} <small class="text-white-50" style="font-size: 11px;">Unit</small></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Strip Finansial & Estimasi Modal -->
        <div class="ai-financial-bar">
            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <div class="small text-white-50">Estimasi Kebutuhan Modal:</div>
                    <div class="fw-bold text-warning" style="font-size: 14px;">Rp {{ number_format($estimasiBiayaModal, 0, ',', '.') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-white-50">Potensi Omset Penjualan:</div>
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

    <!-- 3. SUMMARY KPI METRIC CARDS (4 GRID) -->
    <div class="report-kpi-grid">
        <!-- 1. Estimasi Modal Restock -->
        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-primary">
                <i class="bi bi-wallet2"></i>
            </div>
            <div class="kpi-body">
                <div class="kpi-label">Estimasi Biaya Restock</div>
                <div class="kpi-value text-primary">
                    Rp {{ number_format($estimasiBiayaModal, 0, ',', '.') }}
                </div>
                <div class="kpi-subtext">
                    Saran Order: <strong>{{ number_format($suggestedOrderQty) }} Unit</strong> &middot; Modal: Rp {{ number_format($hargaModal, 0, ',', '.') }}/unit
                </div>
            </div>
        </div>

        <!-- 2. Reorder Point (ROP) -->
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
                    Laju Keluar: <strong>{{ $dailyBurnRate }} Unit/Hari</strong> &middot; Tahan: &plusmn; <strong>{{ $daysUntilStockout >= 900 ? '∞' : $daysUntilStockout }} Hari</strong>
                </div>
            </div>
        </div>

        <!-- 4. Keandalan AI & Model -->
        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-purple">
                <i class="bi bi-cpu"></i>
            </div>
            <div class="kpi-body">
                <div class="kpi-label">Mesin Prediksi AI</div>
                <div class="kpi-value" style="color: #1E293B; font-size: 16px;">
                    {{ $aiResult['source'] ?? 'AI Demand Engine' }}
                </div>
                <div class="kpi-subtext text-truncate" title="Analisis Momentum Kalender & Pola Permintaan Konsumen">
                    Penyesuaian: <strong>{{ $aiResult['ai_adjustment_pct'] > 0 ? '+' : '' }}{{ $aiResult['ai_adjustment_pct'] }}%</strong> (Momentum Bisnis)
                </div>
            </div>
        </div>
    </div>

    <!-- 4. PARAMETER FILTER INTERAKTIF -->
    <div class="filter-card-wrapper">
        <form method="GET" action="{{ route('peramalan.index') }}" id="filterPeramalanForm">
            <div class="row g-3 align-items-end">
                <div class="col-lg-4 col-md-6">
                    <label class="form-label small text-muted fw-bold mb-1">PRODUK VOUCHER</label>
                    <select name="voucher_id" id="filterVoucherSelect" class="form-select">
                        @foreach($vouchers as $v)
                            <option value="{{ $v->id }}" {{ $selectedVoucherId == $v->id ? 'selected' : '' }}>
                                {{ $v->nama_voucher }} ({{ $v->nama_provider ?? $v->provider?->nama_provider }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-4 col-md-6">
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
                    <label class="form-label small text-muted fw-bold mb-1" title="Estimasi hari tunggu kirim supplier">
                        WAKTU PENGIRIMAN SUPPLIER (LEAD TIME)
                    </label>
                    <div class="input-group">
                        <input type="number" min="1" max="30" name="lead_time" value="{{ $leadTimeDays }}" class="form-control text-center fw-bold" style="height: 38px;">
                        <span class="input-group-text bg-light text-muted" style="font-size: 12px; padding: 0 10px;">Hari</span>
                    </div>
                </div>

                <!-- Hidden Alpha Input for Compatibility -->
                <input type="hidden" name="alpha_mode" value="auto">
                <input type="hidden" name="alpha" value="{{ $alpha }}">

                <div class="col-lg-1 col-md-6">
                    <div class="d-flex gap-1.5">
                        <button type="submit" class="btn-filter-apply w-100" title="Kalkulasi Ulang AI">
                            <i class="bi bi-arrow-repeat"></i>
                        </button>
                        @if(request()->hasAny(['voucher_id', 'cabang_id', 'lead_time']))
                            <a href="{{ route('peramalan.index') }}" class="btn-filter-reset" title="Reset filter">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- 5. VISUALISASI GRAFIK TREN & PROYEKSI AI (CHART.JS) -->
    <x-card
        title="Grafik Tren Penjualan Aktual vs Proyeksi AI & Ambang Batas Stok"
        subtitle="Visualisasi data deret waktu mingguan: membandingkan penjualan riil di kasir, titik proyeksi AI ke depan, ambang Reorder Point (ROP), dan batas aman Safety Stock."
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

    <!-- 6. EDUKASI & TRANSPARANSI LOGIKA CARA KERJA AI -->
    <div id="howAiWorksSection">
        <x-card
            title="Cara Kerja & Transparansi Logika Peramalan AI"
            subtitle="Panduan komprehensif bagaimana kecerdasan buatan membaca data historis, momentum kalender, menghitung batas aman, dan menyusun rekomendasi modal."
            icon="bi-lightbulb-fill"
            noPadding="true"
            class="mb-3.5"
        >
            <div class="card-inner-padded">
                <div class="row g-2.5">
                    <!-- PILAR 1 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="ai-step-card">
                            <div class="ai-step-badge">1</div>
                            <div class="ai-step-title">Ekstraksi Riwayat Kasir</div>
                            <p class="ai-step-desc">
                                Sistem secara otomatis mengagregat data transaksi riil dari kasir cabang dan pusat untuk mendapatkan <strong>rata-rata baseline penjualan mingguan</strong> tanpa bias manual.
                            </p>
                            <div class="mt-2.5 pt-2 border-top small text-muted">
                                Baseline Penjualan: <strong class="text-dark">{{ number_format($formulaBreakdown['ses']['result'] ?? 0) }} Unit/Mgg</strong>
                            </div>
                        </div>
                    </div>

                    <!-- PILAR 2 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="ai-step-card">
                            <div class="ai-step-badge">2</div>
                            <div class="ai-step-title">Analisis Momentum Kalender</div>
                            <p class="ai-step-desc">
                                AI mendeteksi pola non-linear seperti <strong>tanggal gajian (tgl 25–1)</strong>, lonjakan akhir pekan, atau promo. AI memberikan penyesuaian bobot elastisitas permintaan.
                            </p>
                            <div class="mt-2.5 pt-2 border-top small text-muted">
                                Penyesuaian: <strong class="text-primary">{{ $aiResult['ai_adjustment_pct'] > 0 ? '+' : '' }}{{ $aiResult['ai_adjustment_pct'] }}%</strong>
                            </div>
                        </div>
                    </div>

                    <!-- PILAR 3 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="ai-step-card">
                            <div class="ai-step-badge">3</div>
                            <div class="ai-step-title">Batas Aman & Lead Time</div>
                            <p class="ai-step-desc">
                                Menghitung <strong>Safety Stock</strong> berbasis variansi deviasi penjualan dan waktu tunggu kirim supplier ({{ $leadTimeDays }} hari) dengan Service Level 95% untuk mencegah kehabisan stok.
                            </p>
                            <div class="mt-2.5 pt-2 border-top small text-muted">
                                Safety Stock: <strong class="text-warning">{{ number_format($safetyStock) }} Unit</strong>
                            </div>
                        </div>
                    </div>

                    <!-- PILAR 4 -->
                    <div class="col-lg-3 col-md-6">
                        <div class="ai-step-card">
                            <div class="ai-step-badge">4</div>
                            <div class="ai-step-title">Titik Reorder & Modal</div>
                            <p class="ai-step-desc">
                                Menentukan <strong>Reorder Point (ROP)</strong>. Jika sisa stok &le; ROP, AI langsung membuat saran order lengkap dengan kalkulasi modal agar pesanan datang tepat waktu.
                            </p>
                            <div class="mt-2.5 pt-2 border-top small text-muted">
                                Ambang ROP: <strong class="text-danger">{{ number_format($reorderPoint) }} Unit</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DETAIL FORMULA TRANSPARANSI -->
                <div class="transparansi-formula-box">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-bold text-dark small">
                            <i class="bi bi-calculator me-1 text-primary"></i> Metodologi & Transparansi Kalkulasi Restock Periode Ini
                        </span>
                        <span class="badge bg-white text-secondary border" style="font-size: 10.5px;">Formula Terbuka</span>
                    </div>
                    <div class="row g-2.5 small">
                        <div class="col-md-4">
                            <div class="text-muted mb-1">1. Proyeksi Permintaan AI:</div>
                            <div class="font-monospace text-primary fw-bold">
                                {{ $formulaBreakdown['ai']['substitution'] ?? '-' }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted mb-1">2. Ambang Titik Pesan Ulang (ROP):</div>
                            <div class="font-monospace text-danger fw-bold">
                                {{ $formulaBreakdown['rop']['substitution'] ?? '-' }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted mb-1">3. Kuantitas Saran Restock:</div>
                            <div class="font-monospace text-success fw-bold">
                                {{ $formulaBreakdown['restock']['substitution'] ?? '-' }}
                            </div>
                        </div>
                    </div>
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

    <!-- 8. TABEL RIWAYAT TRANSAKSI PENJUALAN MINGGUAN -->
    <x-card
        title="Rincian Data Deret Waktu Transaksi Kasir"
        subtitle="Daftar riwayat transaksi aktual mingguan yang menjadi basis data analisis peramalan AI."
        icon="bi-table"
        :badge="count($peramalanData) . ' PERIODE HISTORIS'"
        noPadding="true"
        class="mb-0"
    >
        <div class="table-responsive">
            <table class="table modern-report-table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 55px;" class="text-center">NO</th>
                        <th class="text-start" style="min-width: 150px;">Periode Waktu</th>
                        <th class="text-center" style="min-width: 140px;">Tanggal Mulai</th>
                        <th class="text-end" style="min-width: 160px;">Penjualan Aktual</th>
                        <th class="text-end" style="min-width: 160px;">Estimasi Proyeksi</th>
                        <th class="text-end" style="min-width: 150px;">Selisih Deviasi</th>
                        <th class="text-center" style="min-width: 140px;">Status Akurasi</th>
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
                                {{ number_format($row['forecast'], 2) }} Unit
                            </td>
                            <td class="text-end text-muted">
                                {{ number_format($row['error'], 2) }}
                            </td>
                            <td class="text-center">
                                @if($row['mape'] <= 10)
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-0.5 rounded" style="font-size: 11px; font-weight: 600;">
                                        Sangat Baik ({{ number_format($row['mape'], 1) }}%)
                                    </span>
                                @elseif($row['mape'] <= 20)
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-0.5 rounded" style="font-size: 11px; font-weight: 600;">
                                        Baik ({{ number_format($row['mape'], 1) }}%)
                                    </span>
                                @else
                                    <span class="badge bg-warning bg-opacity-10 text-warning text-dark border border-warning border-opacity-25 px-2 py-0.5 rounded" style="font-size: 11px; font-weight: 600;">
                                        Wajar ({{ number_format($row['mape'], 1) }}%)
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                Belum ada riwayat transaksi penjualan untuk voucher ini pada lokasi terpilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($peramalanData) > 0)
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end fw-bold">Rata-Rata Penjualan Riil:</th>
                            <th class="text-end fw-bold text-dark">
                                {{ number_format(collect($peramalanData)->avg('aktual'), 0) }} Unit/Mgg
                            </th>
                            <th class="text-end fw-bold text-primary">
                                {{ number_format(collect($peramalanData)->avg('forecast'), 2) }} Unit
                            </th>
                            <th class="text-end text-muted">
                                {{ number_format(collect($peramalanData)->avg('error'), 2) }}
                            </th>
                            <th class="text-center">
                                <span class="badge bg-success text-white px-2.5 py-1" style="font-size: 11px;">
                                    Akurasi: {{ $tingkatAkurasi }}%
                                </span>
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
        // Inisialisasi Select2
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

        // Render Grafik Tren & Proyeksi AI (Chart.js)
        const ctx = document.getElementById('peramalanChart');
        if (ctx) {
            const chartData = @json($chartData);

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'Penjualan Riil Aktual (Kasir)',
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
                            label: 'Proyeksi Permintaan AI (Demand Forecast)',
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
                            label: 'Batas Cadangan Aman (Safety Stock)',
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
