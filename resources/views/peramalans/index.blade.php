@extends('layouts.app')

@section('title', 'Peramalan Kebutuhan Stok (AI & SES) | Wijaya Inventory')
@section('topbar_title', 'Peramalan Stok & Rekomendasi Restock')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* ========================================================
       SUMMARY KPI METRIC CARDS (BERSIH, LEGA, TANPA TEKS TERPOTONG)
       ======================================================== */
    .report-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 18px;
        margin-bottom: 24px;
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
        border-radius: 12px;
        padding: 18px 20px;
        display: flex;
        align-items: flex-start;
        gap: 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        min-height: 100px;
    }
    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
    }
    .kpi-icon-box {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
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
    .kpi-body {
        flex: 1;
        min-width: 0;
    }
    .kpi-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748B;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        margin-bottom: 4px;
    }
    .kpi-value {
        font-size: 19px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.25;
        margin-bottom: 4px;
        word-break: break-word;
    }
    .kpi-subtext {
        font-size: 11.5px;
        color: #64748B;
        line-height: 1.4;
    }

    /* ========================================================
       FORM FILTER PARAMETER (PENATAAN LEGA & RAPI)
       ======================================================== */
    .filter-card-wrapper {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 20px 24px;
        margin-bottom: 24px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }
    .select2-container--default .select2-selection--single {
        height: 38px !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        background-color: #FFFFFF !important;
        display: flex;
        align-items: center;
        padding: 0 12px !important;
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
        right: 10px !important;
    }
    .btn-action-primary {
        height: 38px;
        padding: 0 18px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        background: #172B4D;
        color: #FFFFFF;
        border: 1px solid #172B4D;
        transition: all 0.15s ease;
    }
    .btn-action-primary:hover {
        background: #1E3A8A;
        border-color: #1E3A8A;
        color: #FFFFFF;
    }
    .btn-action-reset {
        height: 38px;
        padding: 0 14px;
        border-radius: 8px;
        font-size: 12.5px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #F8FAFC;
        color: #64748B;
        border: 1px solid #CBD5E1;
        transition: all 0.15s ease;
    }
    .btn-action-reset:hover {
        background: #F1F5F9;
        color: #0F172A;
    }

    /* ========================================================
       KOTAK REKOMENDASI CERDAS AI (FULL WIDTH, LEGA & ELEGAN)
       ======================================================== */
    .ai-executive-banner {
        background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
        border: 1px solid #334155;
        border-radius: 12px;
        color: #FFFFFF;
        padding: 24px 28px;
        margin-bottom: 24px;
        box-shadow: 0 8px 24px -4px rgba(15, 23, 42, 0.25);
        position: relative;
        overflow: hidden;
    }
    .ai-executive-banner::before {
        content: "";
        position: absolute;
        top: -40px;
        right: -40px;
        width: 160px;
        height: 160px;
        background: radial-gradient(circle, rgba(59, 130, 246, 0.25) 0%, rgba(59, 130, 246, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }
    .ai-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(59, 130, 246, 0.2);
        border: 1px solid rgba(147, 197, 253, 0.3);
        color: #93C5FD;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 4px 12px;
        border-radius: 20px;
    }
    .ai-stat-card {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 10px;
        padding: 14px 16px;
        text-align: center;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .ai-stat-label {
        font-size: 11px;
        color: #94A3B8;
        font-weight: 600;
        margin-bottom: 4px;
    }
    .ai-stat-val {
        font-size: 20px;
        font-weight: 700;
        color: #FFFFFF;
    }
    .ai-financial-strip {
        background: rgba(15, 23, 42, 0.7);
        border: 1px solid rgba(59, 130, 246, 0.25);
        border-radius: 10px;
        padding: 16px 20px;
        margin-top: 18px;
    }

    /* ========================================================
       SEBARAN STOK PER LOKASI (GRID BERSIH & RAPI)
       ======================================================== */
    .stock-location-badge {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    /* ========================================================
       HEADER TABEL: DEEP NAVY (#172B4D) SESUAI LAPORAN TERPADU
       ======================================================== */
    .modern-report-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .modern-report-table thead th {
        background: #172B4D !important;
        background-color: #172B4D !important;
        color: #FFFFFF !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 12px 16px;
        border: none !important;
        border-top: 1px solid #172B4D !important;
        border-bottom: 2px solid #0F1D33 !important;
        border-right: 1px solid rgba(255, 255, 255, 0.12) !important;
        vertical-align: middle;
        white-space: nowrap;
    }
    .modern-report-table thead th:first-child {
        border-top-left-radius: 8px;
    }
    .modern-report-table thead th:last-child {
        border-top-right-radius: 8px;
        border-right: none !important;
    }
    .modern-report-table tbody tr {
        background: #FFFFFF;
        transition: background-color 0.15s ease;
    }
    .modern-report-table tbody td {
        padding: 11px 16px;
        font-size: 12.5px;
        color: #1E293B;
        border-top: none;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .modern-report-table tbody td:first-child {
        border-left: 1px solid #EDF2F7;
    }
    .modern-report-table tbody td:last-child {
        border-right: 1px solid #EDF2F7;
    }
    .modern-report-table tbody tr:hover td {
        background-color: #F8FAFC !important;
    }
    .modern-report-table tfoot th {
        background: #F8FAFC !important;
        border-top: 2px solid #CBD5E1 !important;
        border-bottom: 1px solid #CBD5E1 !important;
        border-right: 1px solid #EDF2F7 !important;
        padding: 12px 16px;
        font-size: 12.5px;
        color: #0F172A;
        vertical-align: middle;
    }
    .modern-report-table tfoot th:first-child {
        border-left: 1px solid #EDF2F7 !important;
    }

    .order-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 26px;
        height: 22px;
        padding: 0 6px;
        font-size: 11px;
        font-weight: 700;
        border-radius: 6px;
        background: #F1F5F9;
        color: #172B4D;
        border: 1px solid #E2E8F0;
    }
    .code-chip {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 11.5px;
        font-weight: 700;
        color: #1E3A8A;
        background: #EFF6FF;
        border: 1px solid #BFDBFE;
        padding: 3px 8px;
        border-radius: 5px;
        display: inline-block;
    }

    /* ========================================================
       BADGE MAPE & STOK LOKASI (KONTRAS TINGGI & TEKS JELAS)
       ======================================================== */
    .badge-stock-unit {
        background-color: #059669 !important;
        color: #FFFFFF !important;
        font-size: 14px !important;
        font-weight: 700 !important;
        padding: 8px 14px !important;
        border-radius: 8px !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        flex-shrink: 0;
        white-space: nowrap;
    }
    .badge-stock-pusat {
        background-color: #2563EB !important;
        color: #FFFFFF !important;
        font-size: 14px !important;
        font-weight: 700 !important;
        padding: 8px 14px !important;
        border-radius: 8px !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        flex-shrink: 0;
        white-space: nowrap;
    }
    .badge-mape-excellent {
        background-color: #ECFDF5 !important;
        color: #065F46 !important;
        border: 1px solid #10B981 !important;
        font-size: 11.5px !important;
        font-weight: 700 !important;
        padding: 4px 10px !important;
        border-radius: 6px !important;
        display: inline-block;
    }
    .badge-mape-good {
        background-color: #EFF6FF !important;
        color: #1E40AF !important;
        border: 1px solid #3B82F6 !important;
        font-size: 11.5px !important;
        font-weight: 700 !important;
        padding: 4px 10px !important;
        border-radius: 6px !important;
        display: inline-block;
    }
    .badge-mape-warning {
        background-color: #FFFBEB !important;
        color: #92400E !important;
        border: 1px solid #F59E0B !important;
        font-size: 11.5px !important;
        font-weight: 700 !important;
        padding: 4px 10px !important;
        border-radius: 6px !important;
        display: inline-block;
    }

    /* Tabs rumus */
    .formula-nav-tabs .nav-link {
        color: #64748B;
        font-weight: 600;
        font-size: 12.5px;
        border: none;
        border-bottom: 2px solid transparent;
        padding: 12px 20px;
    }
    .formula-nav-tabs .nav-link.active {
        color: #1E3A8A;
        font-weight: 700;
        border-bottom: 2px solid #1E3A8A;
        background: transparent;
    }
    .math-formula-box {
        background: #F8FAFC;
        border: 1px dashed #CBD5E1;
        border-radius: 8px;
        padding: 14px 18px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12.5px;
        color: #0F172A;
    }
</style>
@endpush

@section('content')
<div class="peramalan-index-wrapper">

    <!-- 1. PAGE HEADER REUSABLE (SESUAI LAPORAN TERPADU) -->
    <x-page-header
        title="Peramalan Kebutuhan Stok (AI & SES)"
        subtitle="Analisis proyeksi kuantitas restock cerdas, estimasi anggaran modal pengadaan, dan evaluasi akurasi data historis penjualan."
        icon="bi-graph-up-arrow"
        category="Analitik  Peramalan"
    >
        <div class="d-flex align-items-center gap-2">
            @if($selectedVoucher && auth()->user()?->role?->nama_role === 'Admin Pusat')
                <a href="{{ route('pembelian.create', ['voucher_id' => $selectedVoucher->id, 'jumlah' => $suggestedOrderQty]) }}" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-2 shadow-sm px-3 py-2 fw-semibold" style="border-radius: 8px; background: linear-gradient(135deg, #172B4D 0%, #1E3A8A 100%); border: none;">
                    <i class="bi bi-cart-plus-fill fs-6"></i>
                    <span>Pesan Restock AI ({{ number_format($suggestedOrderQty) }} Unit)</span>
                </a>
            @endif
        </div>
    </x-page-header>

    <!-- 2. SUMMARY KPI METRIC CARDS (4 GRID EXECUTIVE & OPERATIONAL) -->
    <div class="report-kpi-grid">
        <!-- 1. Estimasi Biaya Modal Restock (Owner & Admin View) -->
        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-primary">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div class="kpi-body">
                <div class="kpi-label">Estimasi Biaya Restock</div>
                <div class="kpi-value text-primary">
                    Rp {{ number_format($estimasiBiayaModal, 0, ',', '.') }}
                </div>
                <div class="kpi-subtext">
                    Kebutuhan: <strong>{{ number_format($suggestedOrderQty) }} Unit</strong> &middot; Modal: Rp {{ number_format($hargaModal, 0, ',', '.') }}/unit
                </div>
            </div>
        </div>

        <!-- 2. Proyeksi Omset & Potensi Margin Keuntungan -->
        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-success">
                <i class="bi bi-graph-up"></i>
            </div>
            <div class="kpi-body">
                <div class="kpi-label">Proyeksi Omset Penjualan</div>
                <div class="kpi-value text-success">
                    Rp {{ number_format($estimasiOmset, 0, ',', '.') }}
                </div>
                <div class="kpi-subtext">
                    Margin: <span class="text-success fw-bold">+Rp {{ number_format($estimasiMargin, 0, ',', '.') }}</span> ({{ $marginPercent }}% profit)
                </div>
            </div>
        </div>

        <!-- 3. Total Stok Fisik & Posisi Lokasi -->
        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-warning">
                <i class="bi bi-boxes"></i>
            </div>
            <div class="kpi-body">
                <div class="kpi-label">Total Stok Tersedia</div>
                <div class="kpi-value text-dark">
                    {{ number_format($currentStock) }} Unit
                </div>
                <div class="kpi-subtext">
                    Pusat: <strong>{{ $stokPusatQty }}</strong> &middot; Cabang: <strong>{{ $totalStokCabang }}</strong> ({{ $statusStok }})
                </div>
            </div>
        </div>

        <!-- 4. Akurasi Model & Tingkat Keyakinan -->
        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-purple">
                <i class="bi bi-shield-check"></i>
            </div>
            <div class="kpi-body">
                <div class="kpi-label">Akurasi Model (100 - MAPE)</div>
                <div class="kpi-value" style="color: #7E22CE;">
                    {{ $tingkatAkurasi }}%
                </div>
                <div class="kpi-subtext">
                    MAPE: <strong>{{ $mapeAverage }}%</strong> &middot; {{ $kategoriAkurasi }}
                </div>
            </div>
        </div>
    </div>

    <!-- 3. PARAMETER FILTER (CARD TERPISAH, LEGA, RAPI & MUDAH DIGUNAKAN) -->
    <div class="filter-card-wrapper">
        <form method="GET" action="{{ route('peramalan.index') }}">
            <div class="row g-3 align-items-end">
                <div class="col-lg-5 col-md-4">
                    <label class="form-label small text-muted fw-bold mb-1">PILIH VOUCHER YANG DIANALISIS</label>
                    <select name="voucher_id" id="filterVoucherSelect" class="form-select">
                        @foreach($vouchers as $v)
                            <option value="{{ $v->id }}" {{ $selectedVoucherId == $v->id ? 'selected' : '' }}>
                                {{ $v->nama_voucher }} ({{ $v->nama_provider ?? $v->provider?->nama_provider }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-4 col-md-4">
                    <label class="form-label small text-muted fw-bold mb-1">CAKUPAN LOKASI TRANSAKSI</label>
                    <select name="cabang_id" id="filterCabangSelect" class="form-select">
                        <option value="">Semua Lokasi (Pusat  Seluruh Cabang)</option>
                        <option value="pusat" {{ $selectedCabangId === 'pusat' ? 'selected' : '' }}>Khusus Gudang Pusat</option>
                        @foreach($cabangs as $c)
                            <option value="{{ $c->id }}" {{ $selectedCabangId == $c->id ? 'selected' : '' }}>
                                Cabang {{ $c->nama_cabang }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-1 col-md-2">
                    <label class="form-label small text-muted fw-bold mb-1">ALPHA (&alpha;)</label>
                    <input type="number" step="0.05" min="0.05" max="0.95" name="alpha" value="{{ $alpha }}" class="form-control" style="height: 38px; font-weight: 700;">
                </div>

                <div class="col-lg-2 col-md-2">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn-action-primary flex-grow-1">
                            <i class="bi bi-funnel-fill"></i>
                            <span>Terapkan</span>
                        </button>
                        @if(request()->hasAny(['voucher_id', 'cabang_id', 'alpha']))
                            <a href="{{ route('peramalan.index') }}" class="btn-action-reset" title="Reset filter">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- 4. KOTAK REKOMENDASI CERDAS AI (FULL WIDTH, LEGA, STRATEGIS) -->
    <div class="ai-executive-banner">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <span class="ai-badge">
                    <i class="bi bi-stars"></i> {{ $aiResult['source'] ?? 'AI Intelligence' }}
                </span>
                <span class="badge bg-secondary bg-opacity-25 text-light fw-normal px-2 py-1" style="font-size: 11px;">
                    Keyakinan: <strong>{{ $aiResult['confidence'] ?? 'Tinggi' }}</strong>
                </span>
                <span class="badge {{ $currentStock <= $safetyStock ? 'bg-danger' : 'bg-success' }} px-2 py-1" style="font-size: 11px;">
                    Status: {{ $statusStok }} &middot; Ketahanan: &plusmn; {{ $daysUntilStockout >= 900 ? '∞' : $daysUntilStockout }} Hari
                </span>
            </div>
            <div class="text-white-50 small">
                Target: <strong class="text-white">{{ $selectedVoucher?->nama_voucher }}</strong> &middot; {{ $namaLokasiFilter }}
            </div>
        </div>

        <div class="row g-4 align-items-center mb-2">
            <!-- Sisi Kiri: Rekomendasi Manajerial & Narasi Tren -->
            <div class="col-lg-7">
                <h5 class="fw-bold text-white mb-2">Rekomendasi Restock AI  Manajerial</h5>
                <p class="text-light text-opacity-90 mb-2" style="font-size: 13.5px; line-height: 1.6;">
                    {{ $aiResult['recommendation_narrative'] }}
                </p>
                <div class="small text-white-50">
                    <i class="bi bi-info-circle me-1 text-info"></i> {{ $aiResult['trend_reason'] }}
                </div>
            </div>

            <!-- Sisi Kanan: 4 Kotak Metrik Angka -->
            <div class="col-lg-5">
                <div class="row g-2">
                    <div class="col-6">
                        <div class="ai-stat-card">
                            <div class="ai-stat-label">Prediksi Permintaan</div>
                            <div class="ai-stat-val text-info">{{ number_format($finalPredictedDemand) }} <small style="font-size: 11px;">Unit</small></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="ai-stat-card">
                            <div class="ai-stat-label">Safety Stock (Buffer)</div>
                            <div class="ai-stat-val text-warning">{{ number_format($safetyStock) }} <small style="font-size: 11px;">Unit</small></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="ai-stat-card">
                            <div class="ai-stat-label">Sisa Stok Sekarang</div>
                            <div class="ai-stat-val text-light">{{ number_format($currentStock) }} <small style="font-size: 11px;">Unit</small></div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="ai-stat-card" style="border-color: rgba(59, 130, 246, 0.4); background: rgba(59, 130, 246, 0.15);">
                            <div class="ai-stat-label text-blue-200">Saran Pembelian</div>
                            <div class="ai-stat-val text-white">{{ number_format($suggestedOrderQty) }} <small style="font-size: 11px;">Unit</small></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Strip Ringkasan Finansial Restock (Owner & Admin View) -->
        <div class="ai-financial-strip">
            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <div class="small text-white-50">Estimasi Kebutuhan Anggaran:</div>
                    <div class="fs-6 fw-bold text-warning">Rp {{ number_format($estimasiBiayaModal, 0, ',', '.') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-white-50">Potensi Omset Penjualan:</div>
                    <div class="fs-6 fw-bold text-info">Rp {{ number_format($estimasiOmset, 0, ',', '.') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-white-50">Potensi Keuntungan Bersih:</div>
                    <div class="fs-6 fw-bold text-success">+Rp {{ number_format($estimasiMargin, 0, ',', '.') }} ({{ $marginPercent }}%)</div>
                </div>
                <div class="col-md-3 text-md-end">
                    @if($suggestedOrderQty > 0 && auth()->user()?->role?->nama_role === 'Admin Pusat')
                        <a href="{{ route('pembelian.create', ['voucher_id' => $selectedVoucher?->id, 'jumlah' => $suggestedOrderQty]) }}" class="btn btn-sm btn-light fw-bold text-dark d-inline-flex align-items-center gap-2 px-3 py-2 shadow-sm">
                            <i class="bi bi-cart-plus-fill text-primary"></i>
                            <span>Buat Pembelian Sekarang &rarr;</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- 5. POSISI SEBARAN STOK RIIL PER LOKASI (PUSAT & CABANG) -->
    <x-card
        title="Posisi Sebaran Stok Fisik per Lokasi"
        subtitle="Rincian kuantitas fisik voucher yang saat ini tersedia di gudang kantor pusat dan cabang-cabang."
        icon="bi-geo-alt-fill"
        noPadding="false"
        class="mb-4"
    >
        <div class="row g-3">
            <div class="col-md-4">
                <div class="stock-location-badge border-primary border-opacity-25 bg-primary bg-opacity-10">
                    <div class="d-flex align-items-center gap-3">
                        <i class="bi bi-building fs-4 text-primary"></i>
                        <div>
                            <div class="small fw-bold text-dark">Gudang Kantor Pusat</div>
                            <div class="small text-muted">Persediaan induk logistik</div>
                        </div>
                    </div>
                    <span class="badge-stock-pusat">{{ number_format($stokPusatQty) }} Unit</span>
                </div>
            </div>
            @foreach($stokCabangList as $sc)
                <div class="col-md-4">
                    <div class="stock-location-badge">
                        <div class="d-flex align-items-center gap-3">
                            <i class="bi bi-shop fs-4 text-success"></i>
                            <div>
                                <div class="small fw-bold text-dark">{{ $sc['nama_cabang'] }}</div>
                                <div class="small text-muted">Etalase operasional cabang</div>
                            </div>
                        </div>
                        <span class="badge-stock-unit">
                            {{ number_format($sc['stok']) }} Unit
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    </x-card>

    <!-- 6. VISUALISASI GRAFIK TREN & EVALUASI PREDIKSI (FULL WIDTH CARD) -->
    <x-card
        title="Grafik Tren Penjualan Aktual vs Ramalan Model"
        subtitle="Visualisasi data deret waktu mingguan dengan titik proyeksi masa depan dan garis batas stok aman."
        icon="bi-bar-chart-line-fill"
        noPadding="false"
        class="mb-4"
    >
        <div style="position: relative; height: 320px; width: 100%;">
            <canvas id="peramalanChart"></canvas>
        </div>
    </x-card>

    <!-- 7. METODOLOGI & TRANSPARANSI FORMULA PERHITUNGAN (TABULASI RAPI & INFORMATIF) -->
    <x-card
        title="Metodologi  Formula Perhitungan"
        subtitle="Pembuktian matematis kalkulasi Single Exponential Smoothing (SES), evaluasi akurasi MAPE, dan penyesuaian model AI."
        icon="bi-calculator-fill"
        noPadding="false"
        class="mb-4"
    >
        <ul class="nav nav-tabs formula-nav-tabs mb-3" id="formulaTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="ses-tab" data-bs-toggle="tab" data-bs-target="#sesContent" type="button" role="tab">
                    <i class="bi bi-cpu me-1"></i> 1. Rumus SES (Exponential Smoothing)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="ai-tab" data-bs-toggle="tab" data-bs-target="#aiContent" type="button" role="tab">
                    <i class="bi bi-stars me-1"></i> 2. Penyesuaian AI  Safety Stock
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="mape-tab" data-bs-toggle="tab" data-bs-target="#mapeContent" type="button" role="tab">
                    <i class="bi bi-check2-circle me-1"></i> 3. Evaluasi Akurasi (MAPE)
                </button>
            </li>
        </ul>

        <div class="tab-content" id="formulaTabContent">
            <!-- TAB 1: RUMUS SES -->
            <div class="tab-pane fade show active" id="sesContent" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="math-formula-box mb-3">
                            <strong>Formula Baku Single Exponential Smoothing:</strong><br>
                            F<sub>(t+1)</sub> = (&alpha; &middot; A<sub>t</sub>) + ((1 - &alpha;) &middot; F<sub>t</sub>)
                        </div>
                        <ul class="small text-secondary mb-0">
                            <li class="mb-1"><strong>F<sub>(t+1)</sub></strong> : Nilai ramalan untuk periode berikutnya (Target Prediksi).</li>
                            <li class="mb-1"><strong>A<sub>t</sub></strong> : Penjualan riil aktual pada periode terakhir = <strong>{{ $formulaBreakdown['ses']['last_actual'] }} Unit</strong>.</li>
                            <li class="mb-1"><strong>F<sub>t</sub></strong> : Nilai ramalan pada periode terakhir = <strong>{{ $formulaBreakdown['ses']['last_forecast'] }} Unit</strong>.</li>
                            <li class="mb-1"><strong>&alpha; (Alpha)</strong> : Bobot pemulusan (Smoothing Factor) = <strong>{{ $alpha }}</strong>.</li>
                        </ul>
                    </div>
                    <div class="col-lg-6">
                        <div class="p-3 bg-light rounded border">
                            <div class="small fw-bold text-dark mb-2">Substitusi Data Riil Periode Ini:</div>
                            <div class="font-monospace small text-primary fw-bold mb-2">
                                &rArr; F<sub>target</sub> = ({{ $alpha }} &times; {{ $formulaBreakdown['ses']['last_actual'] }}) + ((1 - {{ $alpha }}) &times; {{ $formulaBreakdown['ses']['last_forecast'] }})<br>
                                &rArr; F<sub>target</sub> = {{ $formulaBreakdown['ses']['term1'] }} + {{ $formulaBreakdown['ses']['term2'] }}<br>
                                &rArr; F<sub>target</sub> = {{ $formulaBreakdown['ses']['result'] }} Unit (Baseline SES)
                            </div>
                            <p class="small text-muted mb-0">
                                Angka ini merupakan estimasi dasar statistik sebelum ditambahkan faktor tren musiman dan penyangga safety stock.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: AI & SAFETY STOCK -->
            <div class="tab-pane fade" id="aiContent" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="math-formula-box mb-3">
                            <strong>Formula Penyesuaian AI  Safety Stock:</strong><br>
                            Prediksi AI = Baseline SES &times; (1 + Adjustment %)<br>
                            Safety Stock = 20% &times; Prediksi Permintaan<br>
                            Kuantitas Order = (Prediksi + Safety Stock) - Sisa Stok
                        </div>
                        <ul class="small text-secondary mb-0">
                            <li class="mb-1">Baseline SES: <strong>{{ $formulaBreakdown['ai']['baseline_ses'] }} Unit</strong>.</li>
                            <li class="mb-1">Penyesuaian AI: <strong>{{ $formulaBreakdown['ai']['adjustment_pct'] > 0 ? '+' : '' }}{{ $formulaBreakdown['ai']['adjustment_pct'] }}%</strong> ({{ $formulaBreakdown['ai']['reason'] }}).</li>
                            <li class="mb-1">Safety Stock Buffer: <strong>{{ $safetyStock }} Unit</strong> (Perlindungan keterlambatan pasokan).</li>
                        </ul>
                    </div>
                    <div class="col-lg-6">
                        <div class="p-3 bg-light rounded border">
                            <div class="small fw-bold text-dark mb-2">Perhitungan Rekomendasi Restock Riil:</div>
                            <div class="font-monospace small text-success fw-bold mb-2">
                                &rArr; Prediksi AI = {{ $formulaBreakdown['ai']['substitution'] }}<br>
                                &rArr; Order Quantity = {{ $formulaBreakdown['restock']['substitution'] }}
                            </div>
                            <p class="small text-muted mb-0">
                                Sistem secara otomatis mencegah terjadinya kondisi <em>under-stock</em> (kehabisan barang) maupun <em>over-stock</em> (stok mati).
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: MAPE -->
            <div class="tab-pane fade" id="mapeContent" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="math-formula-box mb-3">
                            <strong>Formula Mean Absolute Percentage Error (MAPE):</strong><br>
                            MAPE = (1 / n) &middot; &sum; ( |A<sub>t</sub> - F<sub>t</sub>| / A<sub>t</sub> ) &times; 100%
                        </div>
                        <ul class="small text-secondary mb-0">
                            <li class="mb-1">Rata-rata Deviasi Error: <strong>{{ $mapeAverage }}%</strong>.</li>
                            <li class="mb-1">Tingkat Akurasi Model: <strong>{{ $tingkatAkurasi }}%</strong>.</li>
                            <li class="mb-1">Kategori Akurasi: <span class="badge bg-success">{{ $kategoriAkurasi }}</span>.</li>
                        </ul>
                    </div>
                    <div class="col-lg-6">
                        <div class="p-3 bg-light rounded border">
                            <div class="small fw-bold text-dark mb-2">Standar Kategori Akurasi Industri:</div>
                            <ul class="small text-muted mb-0 ps-3">
                                <li class="mb-1"><strong>&lt; 10%</strong> : Kemampuan peramalan <em>Sangat Baik (Akurasi Tinggi)</em>.</li>
                                <li class="mb-1"><strong>10% &ndash; 20%</strong> : Kemampuan peramalan <em>Baik</em>.</li>
                                <li class="mb-1"><strong>20% &ndash; 50%</strong> : Kemampuan peramalan <em>Layak</em>.</li>
                                <li class="mb-1"><strong>&gt; 50%</strong> : Perlu penambahan data transaksi historis.</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-card>

    <!-- 8. TABEL HASIL ITERASI PERAMALAN SESUAI FORMAT LAPORAN TERPADU (DEEP NAVY) -->
    <x-card
        title="Rincian Data Deret Waktu  Evaluasi Deviasi Error"
        subtitle="Daftar transaksi aktual mingguan beserta nilai ramalan model dan perhitungan persentase error MAPE."
        icon="bi-table"
        :badge="count($peramalanData) . ' PERIODE HISTORIS'"
        noPadding="true"
    >
        <div class="table-responsive">
            <table class="table modern-report-table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 55px;" class="text-center">NO</th>
                        <th class="text-start" style="min-width: 150px;">Periode Waktu</th>
                        <th class="text-center" style="min-width: 140px;">Tanggal Mulai</th>
                        <th class="text-end" style="min-width: 160px;">Penjualan Aktual (A<sub>t</sub>)</th>
                        <th class="text-end" style="min-width: 160px;">Ramalan Model (F<sub>t</sub>)</th>
                        <th class="text-end" style="min-width: 150px;">Deviasi Error (|A<sub>t</sub> - F<sub>t</sub>|)</th>
                        <th class="text-center" style="min-width: 140px;">Error MAPE (%)</th>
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
                                    <span class="badge-mape-excellent">
                                        {{ number_format($row['mape'], 2) }}% (Sangat Baik)
                                    </span>
                                @elseif($row['mape'] <= 20)
                                    <span class="badge-mape-good">
                                        {{ number_format($row['mape'], 2) }}% (Baik)
                                    </span>
                                @else
                                    <span class="badge-mape-warning">
                                        {{ number_format($row['mape'], 2) }}% (Wajar)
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
                            <th colspan="3" class="text-end fw-bold">Rata-Rata Evaluasi Model:</th>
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
                                <span class="badge-mape-excellent">
                                    Rata-rata MAPE: {{ number_format($mapeAverage, 2) }}%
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

        // Render Multi-Line Chart (Chart.js)
        const ctx = document.getElementById('peramalanChart');
        if (ctx) {
            const chartData = @json($chartData);

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'Penjualan Aktual (Unit)',
                            data: chartData.aktual,
                            borderColor: '#2563EB',
                            backgroundColor: 'rgba(37, 99, 235, 0.1)',
                            borderWidth: 2.5,
                            tension: 0.25,
                            pointBackgroundColor: '#2563EB',
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            fill: false
                        },
                        {
                            label: 'Prediksi Model / AI (Unit)',
                            data: chartData.forecast,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(5, 150, 105, 0.1)',
                            borderWidth: 2.5,
                            borderDash: [6, 6],
                            tension: 0.25,
                            pointBackgroundColor: '#059669',
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            fill: false
                        },
                        {
                            label: 'Batas Stok Aman (Safety Stock)',
                            data: chartData.safety_stock,
                            borderColor: '#DC2626',
                            borderWidth: 1.5,
                            borderDash: [3, 3],
                            pointRadius: 0,
                            fill: false
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                boxWidth: 14,
                                font: {
                                    size: 12,
                                    weight: '600'
                                },
                                color: '#1E293B',
                                padding: 14
                            }
                        },
                        tooltip: {
                            backgroundColor: '#0F172A',
                            titleFont: { size: 12, weight: '700' },
                            bodyFont: { size: 12 },
                            padding: 10,
                            cornerRadius: 6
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
