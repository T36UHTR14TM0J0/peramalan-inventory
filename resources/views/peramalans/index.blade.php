@extends('layouts.app')

@section('title', 'Peramalan Kebutuhan Stok (AI & SES) | Wijaya Inventory')
@section('topbar_title', 'Peramalan Stok & Rekomendasi Restock')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* ========================================================
       SUMMARY KPI METRIC CARDS (PRECISE & BALANCED)
       ======================================================== */
    .report-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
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
        padding: 14px 16px;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        height: 100%;
        min-height: 94px;
        transition: border-color 0.15s ease;
    }
    .kpi-card:hover {
        border-color: #CBD5E1;
    }
    .kpi-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }
    .kpi-icon-primary { background: #EFF6FF; color: #1D4ED8; border: 1px solid #DBEAFE; }
    .kpi-icon-success { background: #ECFDF5; color: #047857; border: 1px solid #D1FAE5; }
    .kpi-icon-warning { background: #FFFBEB; color: #B45309; border: 1px solid #FEF3C7; }
    .kpi-icon-danger  { background: #FEF2F2; color: #B91C1C; border: 1px solid #FEE2E2; }
    .kpi-icon-purple  { background: #F8FAFC; color: #475569; border: 1px solid #E2E8F0; }

    .kpi-body { flex: 1; min-width: 0; }
    .kpi-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748B;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 3px;
    }
    .kpi-value {
        font-size: 17px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.25;
        margin-bottom: 3px;
        word-break: break-word;
    }
    .kpi-subtext {
        font-size: 11px;
        color: #64748B;
        line-height: 1.35;
    }

    /* ========================================================
       FORM FILTER PARAMETER
       ======================================================== */
    .filter-card-wrapper {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 16px 20px;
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
    .btn-action-primary {
        height: 38px;
        padding: 0 14px;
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
    .btn-action-primary:hover {
        background: #1E3A8A;
        border-color: #1E3A8A;
        color: #FFFFFF;
    }
    .btn-action-reset {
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
    .btn-action-reset:hover {
        background: #F1F5F9;
        color: #0F172A;
    }

    /* ========================================================
       KOTAK REKOMENDASI RESTOCK & ACTION BUTTONS
       ======================================================== */
    .ai-executive-banner {
        background: #0F172A;
        border: 1px solid #1E293B;
        border-radius: 10px;
        color: #FFFFFF;
        padding: 20px 22px;
        margin-bottom: 20px;
    }
    .ai-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.15);
        color: #E2E8F0;
        font-size: 10.5px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 3px 10px;
        border-radius: 6px;
    }
    .badge-auto-tuned {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #1E3A8A !important;
        color: #93C5FD !important;
        border: 1px solid #3B82F6 !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        padding: 3px 10px !important;
        border-radius: 6px !important;
    }
    .ai-stat-card {
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 8px;
        padding: 10px 12px;
        text-align: center;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .ai-stat-label {
        font-size: 10px;
        color: #94A3B8;
        font-weight: 600;
        margin-bottom: 3px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .ai-stat-val {
        font-size: 16px;
        font-weight: 700;
        color: #FFFFFF;
    }
    .ai-financial-strip {
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        padding-top: 14px;
        margin-top: 14px;
    }

    /* Action Buttons in Proposal */
    .btn-action-pembelian {
        background: #2563EB;
        color: #FFFFFF !important;
        font-weight: 600;
        font-size: 12px;
        border: 1px solid #1D4ED8;
        border-radius: 6px;
        padding: 7px 14px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .btn-action-pembelian:hover {
        background: #1D4ED8;
        color: #FFFFFF;
    }
    .btn-action-distribusi {
        background: #059669;
        color: #FFFFFF !important;
        font-weight: 600;
        font-size: 12px;
        border: 1px solid #047857;
        border-radius: 6px;
        padding: 7px 14px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .btn-action-distribusi:hover {
        background: #047857;
        color: #FFFFFF;
    }

    /* ========================================================
       MULTI-MODEL EVALUATION CARD & COMPARISON
       ======================================================== */
    .model-eval-card {
        border-radius: 8px;
        border: 1px solid #E2E8F0;
        background: #FFFFFF;
        padding: 14px 16px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: all 0.15s ease;
    }
    .model-eval-card.best-model-highlight {
        border: 1.5px solid #2563EB;
        background: #F8FAFC;
    }

    /* Table Styling */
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
        padding: 10px 12px;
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
        padding: 10px 14px;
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
        font-size: 12.5px !important;
        font-weight: 700 !important;
        padding: 4px 10px !important;
        border-radius: 6px !important;
    }
    .badge-stock-pusat {
        background-color: #F8FAFC !important;
        color: #1D4ED8 !important;
        border: 1px solid #BFDBFE !important;
        font-size: 12.5px !important;
        font-weight: 700 !important;
        padding: 4px 10px !important;
        border-radius: 6px !important;
    }
    .badge-mape-excellent {
        background-color: #ECFDF5 !important;
        color: #065F46 !important;
        border: 1px solid #10B981 !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        padding: 3px 8px !important;
        border-radius: 5px !important;
    }
    .badge-mape-good {
        background-color: #EFF6FF !important;
        color: #1E40AF !important;
        border: 1px solid #3B82F6 !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        padding: 3px 8px !important;
        border-radius: 5px !important;
    }
    .badge-mape-warning {
        background-color: #FFFBEB !important;
        color: #92400E !important;
        border: 1px solid #F59E0B !important;
        font-size: 11px !important;
        font-weight: 600 !important;
        padding: 3px 8px !important;
        border-radius: 5px !important;
    }

    /* Tabs rumus */
    .formula-nav-tabs .nav-link {
        color: #64748B;
        font-weight: 600;
        font-size: 12px;
        border: none;
        border-bottom: 2px solid transparent;
        padding: 10px 14px;
    }
    .formula-nav-tabs .nav-link.active {
        color: #172B4D;
        font-weight: 700;
        border-bottom: 2px solid #172B4D;
        background: transparent;
    }
    .math-formula-box {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 6px;
        padding: 12px 14px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
        color: #0F172A;
    }
</style>
@endpush

@section('content')
<div class="peramalan-index-wrapper">

    <!-- 1. PAGE HEADER REUSABLE -->
    <x-page-header
        title="Peramalan Kebutuhan Stok (AI & Multi-Model)"
        subtitle="Analisis proyeksi kuantitas restock cerdas, auto-tuning alpha, kalkulasi Lead Time & ROP, serta rekomendasi actionable."
        icon="bi-graph-up"
        category="Analitik & Peramalan"
    >
        <div class="d-flex align-items-center gap-2">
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

    <!-- 2. SUMMARY KPI METRIC CARDS (4 GRID EXECUTIVE & OPERATIONAL) -->
    <div class="report-kpi-grid">
        <!-- 1. Estimasi Biaya Modal Restock -->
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

        <!-- 2. Reorder Point (ROP) & Status Peringatan -->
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

        <!-- 3. Total Stok Fisik & Ketahanan -->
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

        <!-- 4. Model Akurasi Tertinggi & Auto-Tuned Alpha -->
        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-purple">
                <i class="bi bi-check2-circle"></i>
            </div>
            <div class="kpi-body">
                <div class="kpi-label">Auto-Tuned &alpha; (Grid Search)</div>
                <div class="kpi-value" style="color: #1E293B; font-size: 16px;">
                    &alpha; = {{ $optimalAlpha }} <span class="badge bg-primary text-white" style="font-size: 9.5px; font-weight: 700; vertical-align: middle;">Min MAPE {{ $optimalMape }}%</span>
                </div>
                <div class="kpi-subtext text-truncate" title="{{ $modelsComparison['best_model']['name'] }}">
                    Model: <strong>{{ $modelsComparison['best_model']['name'] }}</strong> (Akurasi {{ $modelsComparison['best_model']['accuracy'] }}%)
                </div>
            </div>
        </div>
    </div>

    <!-- 3. PARAMETER FILTER (DENGAN TOGGLE AUTO-TUNING ALPHA & LEAD TIME) -->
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

                <!-- Mode & Input Parameter Alpha -->
                <div class="col-lg-3 col-md-6">
                    <label class="form-label small text-muted fw-bold mb-1">PARAMETER &alpha; (ALPHA)</label>
                    <div class="d-flex gap-2">
                        <select name="alpha_mode" id="alphaModeSelect" class="form-select" onchange="toggleAlphaInput(this.value)">
                            <option value="auto" {{ $alphaMode === 'auto' ? 'selected' : '' }}>
                                Auto-Tuning (&alpha; = {{ $optimalAlpha }} &middot; Min MAPE: {{ $optimalMape }}%)
                            </option>
                            <option value="manual" {{ $alphaMode === 'manual' ? 'selected' : '' }}>
                                Manual (&alpha;)
                            </option>
                        </select>
                        <div id="alphaInputCol" style="{{ $alphaMode === 'manual' ? 'width: 85px; flex-shrink: 0;' : 'display: none;' }}">
                            <input type="number" step="0.05" min="0.05" max="0.95" name="alpha" value="{{ $alpha }}" class="form-control text-center fw-bold" style="height: 38px;" title="Nilai Alpha">
                        </div>
                    </div>
                </div>

                <!-- Input Lead Time Supplier -->
                <div class="col-lg-2 col-md-4">
                    <label class="form-label small text-muted fw-bold mb-1" title="Estimasi hari tunggu kirim supplier">
                        LEAD TIME
                    </label>
                    <div class="input-group">
                        <input type="number" min="1" max="30" name="lead_time" value="{{ $leadTimeDays }}" class="form-control text-center fw-bold" style="height: 38px;">
                        <span class="input-group-text bg-light text-muted" style="font-size: 11px; padding: 0 8px;">Hari</span>
                    </div>
                </div>

                <!-- Tombol Action -->
                <div class="col-lg-1 col-md-2">
                    <div class="d-flex gap-1.5">
                        <button type="submit" class="btn-action-primary w-100" title="Terapkan Parameter">
                            <i class="bi bi-funnel"></i>
                        </button>
                        @if(request()->hasAny(['voucher_id', 'cabang_id', 'alpha', 'lead_time', 'alpha_mode']))
                            <a href="{{ route('peramalan.index') }}" class="btn-action-reset" title="Reset filter">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- 4. KOTAK REKOMENDASI CERDAS AI & 1-CLICK ACTIONABLE RESTOCK -->
    <div class="ai-executive-banner">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="ai-badge">
                    <i class="bi bi-cpu"></i> Rekomendasi Restock
                </span>
                <span class="badge-auto-tuned">
                    <i class="bi bi-sliders"></i> Auto-Tuned &alpha; = {{ $optimalAlpha }} (Min MAPE: {{ $optimalMape }}%)
                </span>
                <span class="badge {{ $isReorderNow ? 'bg-danger' : 'bg-success' }} px-2 py-1" style="font-size: 11px;">
                    ROP: {{ $ropStatus }}
                </span>
            </div>
            <div class="text-white-50 small">
                Target: <strong class="text-white">{{ $selectedVoucher?->nama_voucher }}</strong> &middot; {{ $namaLokasiFilter }}
            </div>
        </div>

        <div class="row g-4 align-items-center mb-2">
            <!-- Sisi Kiri: Rekomendasi Manajerial & Narasi Tren -->
            <div class="col-lg-6">
                <h6 class="fw-bold text-white mb-2" style="font-size: 14px;">Rekomendasi Restock AI & Pengadaan</h6>
                <p class="text-light text-opacity-90 mb-2" style="font-size: 12.5px; line-height: 1.55;">
                    {{ $aiResult['recommendation_narrative'] }}
                </p>
                <div class="small text-white-50 mb-3" style="font-size: 11.5px;">
                    <i class="bi bi-info-circle me-1 text-info"></i> {{ $aiResult['trend_reason'] }}
                </div>

                <!-- ACTIONABLE 1-CLICK RESTOCK PROPOSAL BUTTONS -->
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
                </div>
            </div>

            <!-- Sisi Kanan: 4 Kotak Metrik Angka Lengkap dengan ROP -->
            <div class="col-lg-6">
                <div class="row g-2">
                    <div class="col-6">
                        <div class="ai-stat-card">
                            <div class="ai-stat-label">Prediksi Permintaan</div>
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
                            <div class="ai-stat-label">Reorder Point (ROP)</div>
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

        <!-- Strip Ringkasan Finansial Restock -->
        <div class="ai-financial-strip">
            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <div class="small text-white-50">Estimasi Kebutuhan Anggaran:</div>
                    <div class="fw-bold text-warning" style="font-size: 13.5px;">Rp {{ number_format($estimasiBiayaModal, 0, ',', '.') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-white-50">Potensi Omset Penjualan:</div>
                    <div class="fw-bold text-info" style="font-size: 13.5px;">Rp {{ number_format($estimasiOmset, 0, ',', '.') }}</div>
                </div>
                <div class="col-md-3">
                    <div class="small text-white-50">Potensi Keuntungan Bersih:</div>
                    <div class="fw-bold text-success" style="font-size: 13.5px;">+Rp {{ number_format($estimasiMargin, 0, ',', '.') }} ({{ $marginPercent }}%)</div>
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

    <!-- 5. EVALUASI & PERBANDINGAN MULTI-MODEL PERAMALAN (SES vs HOLT'S TREND vs MOVING AVERAGE) -->
    <x-card
        title="Evaluasi & Perbandingan Multi-Model Peramalan"
        subtitle="Analisis perbandingan akurasi Single Exponential Smoothing (SES), Double Exponential Smoothing (Holt's Linear Trend), dan Simple Moving Average (SMA)."
        icon="bi-diagram-3"
        noPadding="false"
        class="mb-4"
    >
        <div class="alert alert-info border-info border-opacity-25 bg-info bg-opacity-10 mb-3 py-2 px-3 small d-flex align-items-center gap-2">
            <i class="bi bi-info-circle text-primary fs-5"></i>
            <div>
                <strong>Insight Evaluasi Model:</strong> {{ $modelsComparison['ai_reason'] }}
            </div>
        </div>

        <div class="row g-3">
            @foreach($modelsComparison['models'] as $mKey => $m)
                <div class="col-md-4">
                    <div class="model-eval-card {{ $m['is_best'] ? 'best-model-highlight' : '' }}">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge bg-light text-dark border fw-bold" style="font-size: 10.5px;">
                                    {{ $m['badge'] }}
                                </span>
                                @if($m['is_best'])
                                    <span class="badge bg-primary text-white fw-semibold" style="font-size: 10px;">
                                        <i class="bi bi-check-circle-fill me-1"></i> Akurasi Tertinggi
                                    </span>
                                @else
                                    <span class="fw-semibold text-muted" style="font-size: 11.5px;">
                                        MAPE: {{ $m['mape'] }}%
                                    </span>
                                @endif
                            </div>

                            <h6 class="fw-bold text-dark mb-1" style="font-size: 13px;">{{ $m['name'] }}</h6>
                            <p class="small text-muted mb-3" style="font-size: 11.5px; line-height: 1.45;">
                                {{ $m['description'] }}
                            </p>
                        </div>

                        <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border mt-auto">
                            <span class="small text-secondary" style="font-size: 11.5px;">Prediksi Minggu Depan:</span>
                            <span class="fw-bold text-primary" style="font-size: 13.5px;">{{ number_format($m['next_forecast']) }} Unit</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-card>

    <!-- 6. POSISI SEBARAN STOK RIIL PER LOKASI -->
    <x-card
        title="Posisi Sebaran Stok Fisik per Lokasi"
        subtitle="Rincian kuantitas fisik voucher yang saat ini tersedia di gudang kantor pusat dan cabang-cabang."
        icon="bi-geo-alt"
        noPadding="false"
        class="mb-4"
    >
        <div class="row g-3">
            <div class="col-md-4">
                <div class="d-flex align-items-center justify-content-between p-2.5 px-3 rounded border bg-white h-100" style="border-left: 3px solid #2563EB !important;">
                    <div class="d-flex align-items-center gap-2.5">
                        <i class="bi bi-building text-primary fs-5"></i>
                        <div>
                            <div class="small fw-bold text-dark" style="font-size: 12.5px;">Gudang Kantor Pusat</div>
                            <div class="text-muted" style="font-size: 11px;">Persediaan induk logistik</div>
                        </div>
                    </div>
                    <span class="badge-stock-pusat">{{ number_format($stokPusatQty) }} Unit</span>
                </div>
            </div>
            @foreach($stokCabangList as $sc)
                <div class="col-md-4">
                    <div class="d-flex align-items-center justify-content-between p-2.5 px-3 rounded border bg-white h-100" style="border-left: 3px solid #059669 !important;">
                        <div class="d-flex align-items-center gap-2.5">
                            <i class="bi bi-shop text-success fs-5"></i>
                            <div>
                                <div class="small fw-bold text-dark" style="font-size: 12.5px;">{{ $sc['nama_cabang'] }}</div>
                                <div class="text-muted" style="font-size: 11px;">Etalase operasional cabang</div>
                            </div>
                        </div>
                        <span class="badge-stock-unit">{{ number_format($sc['stok']) }} Unit</span>
                    </div>
                </div>
            @endforeach
        </div>
    </x-card>

    <!-- 7. VISUALISASI GRAFIK TREN & EVALUASI PREDIKSI (MULTI-GARIS) -->
    <x-card
        title="Grafik Tren Penjualan Aktual vs Ramalan Model & Reorder Point"
        subtitle="Visualisasi data deret waktu mingguan membandingkan penjualan aktual, estimasi model SES, model Holt's Trend, batas ROP, dan safety stock."
        icon="bi-graph-up"
        noPadding="false"
        class="mb-4"
    >
        <div style="position: relative; height: 320px; width: 100%;">
            <canvas id="peramalanChart"></canvas>
        </div>
    </x-card>

    <!-- 8. METODOLOGI & TRANSPARANSI FORMULA PERHITUNGAN -->
    <x-card
        title="Metodologi & Formula Perhitungan"
        subtitle="Pembuktian matematis kalkulasi Single Exponential Smoothing (SES), Reorder Point (ROP), Lead Time, dan evaluasi akurasi MAPE."
        icon="bi-calculator"
        noPadding="false"
        class="mb-4"
    >
        <ul class="nav nav-tabs formula-nav-tabs mb-3" id="formulaTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="ses-tab" data-bs-toggle="tab" data-bs-target="#sesContent" type="button" role="tab">
                    <i class="bi bi-sliders me-1"></i> 1. Rumus SES & Auto-Tuning &alpha;
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="rop-tab" data-bs-toggle="tab" data-bs-target="#ropContent" type="button" role="tab">
                    <i class="bi bi-clock-history me-1"></i> 2. Reorder Point (ROP) & Lead Time
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="ai-tab" data-bs-toggle="tab" data-bs-target="#aiContent" type="button" role="tab">
                    <i class="bi bi-shield-check me-1"></i> 3. Penyesuaian AI & Safety Stock
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="mape-tab" data-bs-toggle="tab" data-bs-target="#mapeContent" type="button" role="tab">
                    <i class="bi bi-check2-circle me-1"></i> 4. Evaluasi Akurasi (MAPE)
                </button>
            </li>
        </ul>

        <div class="tab-content" id="formulaTabContent">
            <!-- TAB 1: RUMUS SES & GRID SEARCH ALPHA -->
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
                            <li class="mb-1"><strong>&alpha; (Alpha) Terpilih</strong> : <strong>{{ $alpha }}</strong> (Mode: {{ strtoupper($alphaMode) }}).</li>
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
                            @if($alphaMode === 'auto')
                                <div class="small text-success fw-semibold">
                                    <i class="bi bi-check-circle-fill me-1"></i> Nilai &alpha; = {{ $optimalAlpha }} dipilih otomatis melalui evaluasi Grid Search karena menghasilkan MAPE terkecil ({{ $optimalMape }}%).
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: REORDER POINT (ROP) & LEAD TIME -->
            <div class="tab-pane fade" id="ropContent" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="math-formula-box mb-3">
                            <strong>Formula Baku Reorder Point (ROP):</strong><br>
                            ROP = (Daily Demand &times; Lead Time) + Safety Stock
                        </div>
                        <ul class="small text-secondary mb-0">
                            <li class="mb-1"><strong>Daily Demand (d)</strong> : Laju penjualan per hari = <strong>{{ $formulaBreakdown['rop']['daily_demand'] }} Unit/Hari</strong>.</li>
                            <li class="mb-1"><strong>Lead Time (L)</strong> : Waktu tunggu kirim supplier = <strong>{{ $formulaBreakdown['rop']['lead_time'] }} Hari</strong>.</li>
                            <li class="mb-1"><strong>Safety Stock (SS)</strong> : Cadangan penyangga = <strong>{{ $formulaBreakdown['rop']['safety_stock'] }} Unit</strong>.</li>
                        </ul>
                    </div>
                    <div class="col-lg-6">
                        <div class="p-3 bg-light rounded border">
                            <div class="small fw-bold text-dark mb-2">Perhitungan Titik Pesan Ulang (ROP):</div>
                            <div class="font-monospace small text-danger fw-bold mb-2">
                                &rArr; ROP = {{ $formulaBreakdown['rop']['substitution'] }}
                            </div>
                            <p class="small text-muted mb-0">
                                <strong>Ketentuan Aksi:</strong> Apabila sisa stok fisik di gudang menyentuh atau berada di bawah <strong>{{ $reorderPoint }} Unit</strong>, sistem menandai waktu restock wajib dimulai agar stok baru tiba sebelum persediaan habis total.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: AI & SAFETY STOCK -->
            <div class="tab-pane fade" id="aiContent" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="math-formula-box mb-3">
                            <strong>Formula Penyesuaian AI & Safety Stock:</strong><br>
                            Prediksi AI = Baseline SES &times; (1 + Adjustment %)<br>
                            Safety Stock = Max(Buffer Minimum, Z &middot; &sigma;<sub>d</sub> &middot; &radic;L)<br>
                            Kuantitas Order = (Prediksi + Safety Stock) - Sisa Stok
                        </div>
                        <ul class="small text-secondary mb-0">
                            <li class="mb-1">Baseline SES: <strong>{{ $formulaBreakdown['ai']['baseline_ses'] }} Unit</strong>.</li>
                            <li class="mb-1">Penyesuaian AI: <strong>{{ $formulaBreakdown['ai']['adjustment_pct'] > 0 ? '+' : '' }}{{ $formulaBreakdown['ai']['adjustment_pct'] }}%</strong> ({{ $formulaBreakdown['ai']['reason'] }}).</li>
                            <li class="mb-1">Safety Stock Buffer: <strong>{{ $safetyStock }} Unit</strong>.</li>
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

            <!-- TAB 4: MAPE -->
            <div class="tab-pane fade" id="mapeContent" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="math-formula-box mb-3">
                            <strong>Formula Mean Absolute Percentage Error (MAPE):</strong><br>
                            MAPE = (1 / n) &middot; &sum; ( |A<sub>t</sub> - F<sub>t</sub>| / A<sub>t</sub> ) &times; 100%
                        </div>
                        <ul class="small text-secondary mb-0">
                            <li class="mb-1">Rata-rata Deviasi Error (MAPE): <strong>{{ number_format($mapeAverage, 2) }}%</strong>.</li>
                            <li class="mb-1">Tingkat Akurasi Model: <strong>{{ $tingkatAkurasi }}%</strong>.</li>
                            <li class="mb-1">Kategori Akurasi: <span class="badge {{ $mapeAverage <= 10 ? 'bg-success' : ($mapeAverage <= 20 ? 'bg-primary' : 'bg-warning text-dark') }}">{{ $kategoriAkurasi }}</span>.</li>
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

    <!-- 9. TABEL HASIL ITERASI PERAMALAN SESUAI FORMAT LAPORAN TERPADU (DEEP NAVY) -->
    <x-card
        title="Rincian Data Deret Waktu & Evaluasi Deviasi Error"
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
                                @if($mapeAverage <= 10)
                                    <span class="badge-mape-excellent">
                                        {{ number_format($mapeAverage, 2) }}% (Sangat Baik)
                                    </span>
                                @elseif($mapeAverage <= 20)
                                    <span class="badge-mape-good">
                                        {{ number_format($mapeAverage, 2) }}% (Baik)
                                    </span>
                                @else
                                    <span class="badge-mape-warning">
                                        {{ number_format($mapeAverage, 2) }}% (Wajar)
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
    function toggleAlphaInput(mode) {
        const col = document.getElementById('alphaInputCol');
        if (col) {
            col.style.display = (mode === 'manual') ? '' : 'none';
        }
    }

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
                            label: 'Model SES (Exponential Smoothing)',
                            data: chartData.ses,
                            borderColor: '#059669',
                            backgroundColor: 'rgba(5, 150, 105, 0.08)',
                            borderWidth: 2,
                            borderDash: [5, 5],
                            tension: 0.25,
                            pointBackgroundColor: '#059669',
                            pointRadius: 4,
                            fill: false
                        },
                        {
                            label: "Model Holt's Linear Trend",
                            data: chartData.holt,
                            borderColor: '#7E22CE',
                            backgroundColor: 'rgba(126, 34, 206, 0.08)',
                            borderWidth: 2,
                            borderDash: [3, 3],
                            tension: 0.25,
                            pointBackgroundColor: '#7E22CE',
                            pointRadius: 4,
                            fill: false
                        },
                        {
                            label: 'Titik Pesan Ulang (ROP)',
                            data: chartData.reorder_point,
                            borderColor: '#F59E0B',
                            borderWidth: 1.8,
                            borderDash: [6, 4],
                            pointRadius: 0,
                            fill: false
                        },
                        {
                            label: 'Safety Stock (Buffer)',
                            data: chartData.safety_stock,
                            borderColor: '#DC2626',
                            borderWidth: 1.5,
                            borderDash: [2, 2],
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
                                    size: 11.5,
                                    weight: '600'
                                },
                                color: '#1E293B',
                                padding: 12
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
