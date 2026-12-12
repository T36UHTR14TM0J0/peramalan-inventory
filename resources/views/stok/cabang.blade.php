@extends('layouts.app')

@section('title', 'Stok Cabang | Wijaya Inventory')
@section('topbar_title', 'Persediaan Stok Cabang')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* ========================================================
       METRIC KPI CARDS
       ======================================================== */
    .stok-metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    .kpi-stat-card {
        background: #FFFFFF;
        border-radius: 12px;
        border: 1px solid #E2E8F0;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .kpi-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
    }
    .kpi-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }
    .kpi-blue {
        background: #EFF6FF;
        color: #2563EB;
        border: 1px solid #DBEAFE;
    }
    .kpi-indigo {
        background: #EEF2FF;
        color: #4F46E5;
        border: 1px solid #E0E7FF;
    }
    .kpi-emerald {
        background: #ECFDF5;
        color: #059669;
        border: 1px solid #A7F3D0;
    }
    .kpi-rose {
        background: #FFF1F2;
        color: #E11D48;
        border: 1px solid #FECDD3;
    }
    .kpi-value {
        font-size: 19px;
        font-weight: 800;
        color: #0F172A;
        line-height: 1.2;
    }
    .kpi-label {
        font-size: 11px;
        color: #64748B;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-top: 2px;
    }

    /* ========================================================
       TOOLBAR FILTER (SELECT2 & SEARCH)
       ======================================================== */
    .stok-toolbar-form {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .filter-cabang-container {
        width: 190px;
        flex-shrink: 0;
    }
    .filter-select-container {
        width: 165px;
        flex-shrink: 0;
    }
    .filter-status-container {
        width: 150px;
        flex-shrink: 0;
    }
    .select2-container--default .select2-selection--single {
        height: 34px !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        background-color: #FFFFFF !important;
        display: flex;
        align-items: center;
        padding: 0 10px !important;
        transition: all 0.15s ease-in-out;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #1E293B !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
        line-height: 32px !important;
        padding-left: 0 !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #64748B !important;
        font-size: 11.5px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 32px !important;
        right: 8px !important;
    }
    .select2-container--default.select2-container--open .select2-selection--single,
    .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #3B82F6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15) !important;
        outline: none;
    }
    .select2-dropdown {
        border-color: #CBD5E1 !important;
        border-radius: 8px !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1) !important;
        font-size: 12px !important;
        z-index: 9999;
    }
    .select2-results__option--highlighted[aria-selected] {
        background-color: #2563EB !important;
    }

    .search-input-box {
        width: 210px;
        flex-shrink: 0;
    }
    .search-icon-prepend {
        background: #FFFFFF;
        border-color: #CBD5E1;
        color: #94A3B8;
        font-size: 12px;
        padding-left: 10px;
        padding-right: 6px;
        border-top-left-radius: 8px !important;
        border-bottom-left-radius: 8px !important;
    }
    .search-field {
        border-color: #CBD5E1;
        font-size: 12px;
        height: 34px;
        padding-left: 4px;
    }
    .search-field:focus {
        border-color: #3B82F6;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
    }
    .search-input-box:not(.has-reset-btn) .search-field {
        border-top-right-radius: 8px !important;
        border-bottom-right-radius: 8px !important;
    }
    .btn-reset-filter {
        border-color: #CBD5E1;
        color: #64748B;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 9px;
        font-size: 11px;
        background: #F8FAFC;
        border-top-right-radius: 8px !important;
        border-bottom-right-radius: 8px !important;
    }
    .btn-reset-filter:hover {
        background: #F1F5F9;
        color: #0F172A;
        border-color: #94A3B8;
    }

    /* ========================================================
       TABEL DEEP NAVY (#172B4D) SESUAI STOK GUDANG PUSAT
       ======================================================== */
    .modern-stok-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .modern-stok-table thead th {
        background: #172B4D !important;
        background-color: #172B4D !important;
        color: #FFFFFF !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 10px 14px;
        border: none !important;
        border-top: 1px solid #172B4D !important;
        border-bottom: 2px solid #0F1D33 !important;
        border-right: 1px solid rgba(255, 255, 255, 0.12) !important;
        vertical-align: middle;
        white-space: nowrap;
    }
    .modern-stok-table thead th:first-child {
        border-top-left-radius: 8px;
    }
    .modern-stok-table thead th:last-child {
        border-top-right-radius: 8px;
        border-right: none !important;
    }
    .modern-stok-table tbody tr {
        background: #FFFFFF;
        transition: background-color 0.15s ease;
    }
    .modern-stok-table tbody td {
        padding: 10px 14px;
        font-size: 12px;
        color: #1E293B;
        border-top: none;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .modern-stok-table tbody td:first-child {
        border-left: 1px solid #EDF2F7;
    }
    .modern-stok-table tbody td:last-child {
        border-right: 1px solid #EDF2F7;
    }
    .modern-stok-table tbody tr:hover td {
        background-color: #F8FAFC !important;
    }

    /* Freeze Kolom Aksi */
    .modern-stok-table th.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 10;
        background: #172B4D !important;
        border-right: none !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.12);
    }
    .modern-stok-table td.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 9;
        background: #FFFFFF;
        border-right: none !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.05);
    }
    .modern-stok-table tbody tr:hover td.col-aksi {
        background-color: #F8FAFC !important;
    }

    /* Elements & Chips */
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
    .badge-provider {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 6px;
        white-space: nowrap;
    }
    .badge-kuota-info {
        background: #ECFDF5;
        color: #065F46;
        border: 1px solid #A7F3D0;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
    }

    /* Badges Status Stok Cabang */
    .badge-stock-safe {
        background: #ECFDF5;
        color: #047857;
        border: 1px solid #6EE7B7;
        font-size: 12px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
    }
    .badge-stock-warning {
        background: #FFFBEB;
        color: #B45309;
        border: 1px solid #FCD34D;
        font-size: 12px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
    }
    .badge-stock-danger {
        background: #FEF2F2;
        color: #B91C1C;
        border: 1px solid #FCA5A5;
        font-size: 12px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
    }

    .badge-status-safe {
        background: #ECFDF5;
        color: #065F46;
        border: 1px solid #A7F3D0;
        font-size: 11px;
        font-weight: 700;
        padding: 2.5px 8px;
        border-radius: 999px;
    }
    .badge-status-warning {
        background: #FFFBEB;
        color: #92400E;
        border: 1px solid #FDE68A;
        font-size: 11px;
        font-weight: 700;
        padding: 2.5px 8px;
        border-radius: 999px;
    }
    .badge-status-danger {
        background: #FFF1F2;
        color: #BE123C;
        border: 1px solid #FECDD3;
        font-size: 11px;
        font-weight: 700;
        padding: 2.5px 8px;
        border-radius: 999px;
    }

    /* Action Buttons */
    .action-btn-pill {
        height: 28px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 600;
        padding: 0 9px;
        border: 1px solid transparent;
        text-decoration: none;
        transition: all 0.15s ease;
        cursor: pointer;
        white-space: nowrap;
    }
    .action-ajukan {
        background: #EFF6FF;
        color: #2563EB;
        border-color: #BFDBFE;
    }
    .action-ajukan:hover {
        background: #2563EB;
        color: #FFFFFF;
        border-color: #2563EB;
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
        transform: translateY(-1.5px);
    }

    /* Pagination */
    .stok-pagination-wrapper .pagination {
        margin-bottom: 0;
        gap: 3px;
        align-items: center;
    }
    .stok-pagination-wrapper .page-item .page-link {
        font-size: 11.5px;
        padding: 4px 10px;
        border-radius: 6px;
        color: #334155;
        border: 1px solid #CBD5E1;
        background: #FFFFFF;
        transition: all 0.15s ease;
        line-height: 1.4;
    }
    .stok-pagination-wrapper .page-item .page-link:hover {
        background: #EFF6FF;
        color: #2563EB;
        border-color: #93C5FD;
    }
    .stok-pagination-wrapper .page-item.active .page-link {
        background: #172B4D !important;
        border-color: #172B4D !important;
        color: #FFFFFF !important;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(23, 43, 77, 0.25);
    }
    .stok-pagination-wrapper .page-item.disabled .page-link {
        color: #94A3B8;
        background: #F8FAFC;
        border-color: #E2E8F0;
    }
</style>
@endpush

@section('content')
<div class="stok-cabang-index-wrapper">

    <!-- PAGE HEADER REUSABLE -->
    <x-page-header
        title="Persediaan Stok Cabang"
        subtitle="Monitoring ketersediaan stok fisik voucher yang siap dijual di outlet cabang, status ketersediaan, dan pengajuan restock."
        icon="bi-shop"
        category="Inventori & Cabang"
    >
        @if(auth()->user()?->hasRole('Karyawan Cabang'))
        <a href="{{ route('distribusi.create') }}" class="btn-primary-gradient" title="Buat permohonan pengajuan restock stok ke kantor pusat">
            <i class="bi bi-send-plus-fill fs-6"></i>
            <span>+ Ajukan Permohonan Stok</span>
        </a>
        @endif
    </x-page-header>

    <!-- KPI STAT CARDS (RINGKASAN OPERASIONAL CABANG) -->
    <div class="stok-metrics-grid">
        <div class="kpi-stat-card">
            <div class="kpi-icon-box kpi-blue">
                <i class="bi bi-boxes"></i>
            </div>
            <div>
                <div class="kpi-value">{{ number_format($totalStokFisik) }}</div>
                <div class="kpi-label">Total Unit Cabang</div>
            </div>
        </div>

        <div class="kpi-stat-card">
            <div class="kpi-icon-box kpi-indigo">
                <i class="bi bi-ticket-perforated-fill"></i>
            </div>
            <div>
                <div class="kpi-value">{{ $totalVoucherJenis }}</div>
                <div class="kpi-label">Varian Voucher</div>
            </div>
        </div>

        <div class="kpi-stat-card">
            <div class="kpi-icon-box kpi-emerald">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <div>
                <div class="kpi-value text-success">{{ $stokAmanCount }}</div>
                <div class="kpi-label">Kondisi Aman (> 10)</div>
            </div>
        </div>

        <div class="kpi-stat-card">
            <div class="kpi-icon-box kpi-rose">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <div>
                <div class="kpi-value text-danger">{{ $stokMenipisCount + $stokHabisCount }}</div>
                <div class="kpi-label">Perlu Restock ({{ $stokHabisCount }} Habis)</div>
            </div>
        </div>
    </div>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Daftar Persediaan Fisik: {{ $selectedCabang?->nama_cabang ?? 'Cabang' }}"
        subtitle="Rincian seluruh persediaan unit voucher fisik yang siap dijual di outlet cabang ini"
        icon="bi-shop-window"
        :badge="$totalCount . ' Voucher'"
        noPadding="true"
    >
        <x-slot:headerAction>
            <form method="GET" action="{{ route('stok-cabang.index') }}" class="stok-toolbar-form">
                <!-- Dropdown Pilih Cabang (Untuk Owner / Non-Karyawan) -->
                @if(!$user || !$user->hasRole('Karyawan Cabang'))
                    <div class="filter-cabang-container">
                        <select name="cabang_id" id="filterCabangSelect" class="form-select form-select-sm">
                            @foreach($cabangs as $c)
                                <option value="{{ $c->id }}" {{ $selectedCabang?->id == $c->id ? 'selected' : '' }}>
                                    Cabang {{ $c->nama_cabang }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="cabang_id" value="{{ $selectedCabang?->id }}">
                @endif

                <!-- Dropdown Filter Provider (Select2) -->
                <div class="filter-select-container">
                    <select name="provider_id" id="filterProviderSelect" class="form-select form-select-sm">
                        <option value="">-- Semua Provider --</option>
                        @foreach($providers as $prov)
                            <option value="{{ $prov->id }}" {{ request('provider_id') == $prov->id ? 'selected' : '' }}>
                                {{ $prov->nama_provider }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Dropdown Filter Status Ketersediaan (Select2) -->
                <div class="filter-status-container">
                    <select name="status" id="filterStatusSelect" class="form-select form-select-sm">
                        <option value="">-- Semua Status --</option>
                        <option value="aman" {{ request('status') == 'aman' ? 'selected' : '' }}>Stok Aman (> 10)</option>
                        <option value="menipis" {{ request('status') == 'menipis' ? 'selected' : '' }}>Stok Menipis (1-10)</option>
                        <option value="habis" {{ request('status') == 'habis' ? 'selected' : '' }}>Stok Habis (0)</option>
                    </select>
                </div>

                <!-- Search Input Box -->
                <div class="input-group input-group-sm search-input-box {{ (request('search') || request('provider_id') || request('status') || (request('cabang_id') && request('cabang_id') != $cabangs->first()?->id)) ? 'has-reset-btn' : '' }}">
                    <span class="input-group-text search-icon-prepend">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="search"
                        class="form-control search-field"
                        placeholder="Cari voucher..."
                        value="{{ request('search') }}"
                        autocomplete="off"
                    >
                    @if(request('search') || request('provider_id') || request('status') || request('cabang_id'))
                        <a href="{{ route('stok-cabang.index', ['cabang_id' => $selectedCabang?->id]) }}" class="btn btn-outline-secondary btn-reset-filter" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </x-slot:headerAction>

        <div class="table-responsive">
            <table class="table modern-stok-table align-middle mb-0" id="stokCabangTable">
                <thead>
                    <tr>
                        <th style="width: 55px; min-width: 55px;" class="text-center">NO</th>
                        <th class="text-start" style="min-width: 220px;">Nama Voucher</th>
                        <th class="text-center" style="width: 140px; min-width: 140px;">Provider</th>
                        <th class="text-start" style="min-width: 170px;">Kategori / Kuota</th>
                        <th class="text-end" style="width: 140px; min-width: 140px;">Harga Jual Resmi</th>
                        <th class="text-center" style="width: 150px; min-width: 150px;">Sisa Stok Cabang</th>
                        <th class="text-center" style="width: 140px; min-width: 140px;">Status Stok</th>
                        @if(auth()->user()?->hasRole('Karyawan Cabang'))
                        <th style="width: 110px; min-width: 110px;" class="text-center col-aksi">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($stokCabangs as $stok)
                        <tr class="stok-row">
                            <td class="text-center">
                                <span class="order-pill">{{ $stokCabangs->firstItem() + $loop->index }}</span>
                            </td>
                            <td>
                                <div class="fw-bold text-slate-900 mb-0.5" style="font-size: 12.5px;">
                                    {{ $stok->voucher->nama_voucher }}
                                </div>
                                @if($stok->voucher->keterangan)
                                    <div class="text-muted small" style="font-size: 11px; line-height: 1.3;">
                                        {{ $stok->voucher->keterangan }}
                                    </div>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge-provider">
                                    <i class="bi bi-broadcast"></i>
                                    <span>{{ $stok->voucher->nama_provider }}</span>
                                </span>
                            </td>
                            <td>
                                @if($stok->voucher->jenisVoucher)
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <span class="badge-kuota-info">
                                            <i class="bi bi-hdd-network-fill me-1 text-emerald-700"></i>
                                            {{ $stok->voucher->jenisVoucher->nama_jenis }}
                                        </span>
                                        @if($stok->voucher->jenisVoucher->jumlah)
                                            <span class="badge bg-light text-dark border px-2 py-0.5 fw-semibold" style="font-size: 10.5px;">
                                                {{ $stok->voucher->jenisVoucher->jumlah }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted small">â€”</span>
                                @endif
                            </td>
                            <td class="text-end fw-bold text-slate-900">
                                Rp {{ number_format($stok->voucher->harga_jual, 0, ',', '.') }}
                            </td>
                            <td class="text-center">
                                @if($stok->stok > 10)
                                    <span class="badge-stock-safe">
                                        <i class="bi bi-box-seam me-1.5"></i>{{ number_format($stok->stok) }} Unit
                                    </span>
                                @elseif($stok->stok > 0)
                                    <span class="badge-stock-warning">
                                        <i class="bi bi-exclamation-triangle me-1.5"></i>{{ number_format($stok->stok) }} Unit
                                    </span>
                                @else
                                    <span class="badge-stock-danger">
                                        <i class="bi bi-x-circle me-1.5"></i>0 Unit
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($stok->stok > 10)
                                    <span class="badge-status-safe">
                                        <i class="bi bi-check-circle-fill me-1"></i>Aman
                                    </span>
                                @elseif($stok->stok > 0)
                                    <span class="badge-status-warning">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Menipis
                                    </span>
                                @else
                                    <span class="badge-status-danger">
                                        <i class="bi bi-slash-circle-fill me-1"></i>Habis
                                    </span>
                                @endif
                            </td>
                            @if(auth()->user()?->hasRole('Karyawan Cabang'))
                            <td class="text-center col-aksi">
                                <a href="{{ route('distribusi.create', ['voucher_id' => $stok->voucher_id]) }}"
                                   class="action-btn-pill action-ajukan"
                                   title="Ajukan permohonan restock voucher ini ke gudang pusat">
                                    <i class="bi bi-send me-1"></i>Ajukan
                                </a>
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()?->hasRole('Karyawan Cabang') ? 8 : 7 }}" class="text-center py-5 text-muted small">
                                <i class="bi bi-shop fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                Tidak ditemukan data persediaan stok voucher di cabang ini sesuai kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-slot:footer>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted" style="font-size: 11.5px;">
                    Menampilkan <strong>{{ $stokCabangs->firstItem() ?? 0 }}</strong> - <strong>{{ $stokCabangs->lastItem() ?? 0 }}</strong> dari <strong>{{ $stokCabangs->total() }}</strong> voucher
                </div>
                <div class="stok-pagination-wrapper pagination-wrapper">
                    @if($stokCabangs->hasPages())
                        {{ $stokCabangs->links() }}
                    @else
                        <ul class="pagination">
                            <li class="page-item disabled"><span class="page-link">&laquo;</span></li>
                            <li class="page-item active"><span class="page-link">1</span></li>
                            <li class="page-item disabled"><span class="page-link">&raquo;</span></li>
                        </ul>
                    @endif
                </div>
            </div>
        </x-slot:footer>
    </x-card>

</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function () {
        if ($('#filterCabangSelect').length) {
            $('#filterCabangSelect').select2({
                placeholder: '-- Pilih Cabang --',
                allowClear: false,
                width: '100%'
            }).on('select2:select', function () {
                $(this).closest('form').submit();
            });
        }

        if ($('#filterProviderSelect').length) {
            $('#filterProviderSelect').select2({
                placeholder: '-- Semua Provider --',
                allowClear: true,
                width: '100%'
            }).on('select2:select select2:unselect', function () {
                $(this).closest('form').submit();
            });
        }

        if ($('#filterStatusSelect').length) {
            $('#filterStatusSelect').select2({
                placeholder: '-- Semua Status --',
                allowClear: true,
                width: '100%'
            }).on('select2:select select2:unselect', function () {
                $(this).closest('form').submit();
            });
        }
    });
</script>
@endpush
