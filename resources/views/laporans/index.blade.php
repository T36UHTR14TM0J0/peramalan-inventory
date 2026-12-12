@extends('layouts.app')

@section('title', 'Laporan Operasional Terpadu | Wijaya Inventory')
@section('topbar_title', 'Pusat Laporan & Rekapitulasi Terpadu')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* ========================================================
       SUMMARY KPI METRIC CARDS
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
        align-items: center;
        gap: 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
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
    .kpi-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748B;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 2px;
    }
    .kpi-value {
        font-size: 17px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.2;
    }

    /* ========================================================
       TOOLBAR FILTER (SELECT2 SEJAJAR)
       ======================================================== */
    .laporan-toolbar-form {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .filter-select-container {
        width: 170px;
        flex-shrink: 0;
    }
    .filter-select-container.wide {
        width: 190px;
    }
    .filter-select-container .select2-container--default .select2-selection--single {
        height: 34px !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        background-color: #FFFFFF !important;
        display: flex;
        align-items: center;
        padding: 0 10px !important;
        transition: all 0.15s ease-in-out;
    }
    .filter-select-container .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #1E293B !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
        line-height: 32px !important;
        padding-left: 0 !important;
    }
    .filter-select-container .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #64748B !important;
        font-size: 11.5px !important;
    }
    .filter-select-container .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 32px !important;
        right: 8px !important;
    }
    .filter-select-container .select2-container--default.select2-container--open .select2-selection--single,
    .filter-select-container .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #3B82F6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15) !important;
        outline: none;
    }
    .filter-daterange-container {
        display: flex;
        align-items: center;
        background: #FFFFFF;
        border: 1px solid #CBD5E1;
        border-radius: 8px;
        padding: 0 6px;
        height: 34px;
        flex-shrink: 0;
    }
    .filter-daterange-container input[type="date"] {
        border: none;
        background: transparent;
        font-size: 11px;
        color: #1E293B;
        font-weight: 600;
        padding: 2px 4px;
        outline: none;
        max-width: 115px;
    }
    .filter-daterange-sep {
        font-size: 10.5px;
        color: #94A3B8;
        padding: 0 4px;
    }
    .btn-submit-filter {
        height: 34px;
        padding: 0 12px;
        border-radius: 8px;
        font-size: 11.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #172B4D;
        color: #FFFFFF;
        border: 1px solid #172B4D;
        transition: all 0.15s ease;
    }
    .btn-submit-filter:hover {
        background: #1E3A8A;
        border-color: #1E3A8A;
        color: #FFFFFF;
    }
    .btn-reset-filter {
        height: 34px;
        padding: 0 10px;
        border-radius: 8px;
        font-size: 11.5px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #F8FAFC;
        color: #64748B;
        border: 1px solid #CBD5E1;
        transition: all 0.15s ease;
    }
    .btn-reset-filter:hover {
        background: #F1F5F9;
        color: #0F172A;
    }

    /* ========================================================
       DROPDOWN EKSPOR DOKUMEN (PDF, EXCEL, WORD, PRINT)
       ======================================================== */
    .btn-export-dropdown {
        height: 36px;
        padding: 0 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: linear-gradient(135deg, #172B4D 0%, #1E3A8A 100%);
        color: #FFFFFF;
        border: none;
        box-shadow: 0 2px 6px rgba(23, 43, 77, 0.25);
        transition: all 0.15s ease;
    }
    .btn-export-dropdown:hover {
        color: #FFFFFF;
        opacity: 0.92;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(23, 43, 77, 0.35);
    }
    .export-menu {
        border-radius: 10px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
        padding: 6px;
        min-width: 210px;
    }
    .export-menu-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        color: #334155;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .export-menu-item:hover {
        background: #F1F5F9;
        color: #0F172A;
    }
    .export-menu-item.pdf:hover { background: #FFF1F2; color: #BE123C; }
    .export-menu-item.excel:hover { background: #ECFDF5; color: #047857; }
    .export-menu-item.word:hover { background: #EFF6FF; color: #1D4ED8; }

    /* ========================================================
       HEADER TABEL: DEEP NAVY (#172B4D)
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
        padding: 10px 14px;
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
        padding: 10px 14px;
        font-size: 12px;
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
        padding: 11px 14px;
        font-size: 12.5px;
        color: #0F172A;
        vertical-align: middle;
    }
    .modern-report-table tfoot th:first-child {
        border-left: 1px solid #EDF2F7 !important;
    }

    /* Badges & Chips */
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
        padding: 2px 7px;
        border-radius: 5px;
        display: inline-block;
    }
    .badge-cabang-pusat {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #EFF6FF !important;
        color: #1D4ED8 !important;
        border: 1px solid #BFDBFE !important;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 6px;
        white-space: nowrap;
    }
    .badge-cabang-daerah {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #ECFDF5 !important;
        color: #047857 !important;
        border: 1px solid #A7F3D0 !important;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 6px;
        white-space: nowrap;
    }

    /* Print Styles */
    @media print {
        .d-print-none,
        .sidebar,
        .topbar,
        .main-header,
        .btn-export-dropdown {
            display: none !important;
        }
        body {
            background: #FFFFFF !important;
            color: #000000 !important;
        }
        .main-content {
            margin-left: 0 !important;
            padding: 0 !important;
        }
    }
</style>
@endpush

@section('content')
<div class="laporan-index-wrapper">

    <!-- PAGE HEADER REUSABLE (CARD STYLE) -->
    <x-page-header
        title="Laporan Operasional Terpadu"
        subtitle="Rekapitulasi transaksi penjualan, pembelian restock, distribusi voucher, dan mutasi stok."
        icon="bi-file-earmark-bar-graph-fill"
        category="Laporan  Rekapitulasi"
    >
        <div class="d-flex align-items-center gap-2">
            @if(auth()->user()?->hasRole(['Owner', 'Admin Pusat', 'Karyawan Cabang']))
            <!-- EXPORT DROPDOWN (PDF, EXCEL, WORD, CETAK) -->
            <div class="dropdown">
                <button class="btn-export-dropdown dropdown-toggle" type="button" id="exportMenuDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-cloud-arrow-down-fill fs-6"></i>
                    <span>Ekspor Dokumen</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end export-menu" aria-labelledby="exportMenuDropdown">
                    <li>
                        <a class="export-menu-item pdf" href="{{ route('laporan.export.pdf', request()->query()) }}">
                            <i class="bi bi-file-earmark-pdf-fill text-danger fs-5"></i>
                            <div>
                                <div>Ekspor PDF (.pdf)</div>
                                <small class="text-muted fw-normal" style="font-size: 10px;">Format cetak resmi  arsip</small>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a class="export-menu-item excel" href="{{ route('laporan.export.excel', request()->query()) }}">
                            <i class="bi bi-file-earmark-excel-fill text-success fs-5"></i>
                            <div>
                                <div>Ekspor Excel (.xlsx)</div>
                                <small class="text-muted fw-normal" style="font-size: 10px;">Format spreadsheet  analisa</small>
                            </div>
                        </a>
                    </li>
                    <li>
                        <a class="export-menu-item word" href="{{ route('laporan.export.word', request()->query()) }}">
                            <i class="bi bi-file-earmark-word-fill text-primary fs-5"></i>
                            <div>
                                <div>Ekspor Word (.docx)</div>
                                <small class="text-muted fw-normal" style="font-size: 10px;">Format dokumen  laporan tertulis</small>
                            </div>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <a class="export-menu-item" href="javascript:void(0)" onclick="window.print()">
                            <i class="bi bi-printer-fill text-dark fs-5"></i>
                            <div>
                                <div>Cetak Langsung (Print)</div>
                                <small class="text-muted fw-normal" style="font-size: 10px;">Pratinjau cetak browser</small>
                            </div>
                        </a>
                    </li>
                </ul>
            </div>
            @endif
        </div>
    </x-page-header>

    <!-- SUMMARY KPI METRIC CARDS -->
    <div class="report-kpi-grid d-print-none">
        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-primary">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div>
                <div class="kpi-label">{{ in_array($jenisLaporan, ['penjualan', 'pembelian']) ? 'Total Nilai (Rp)' : 'Total Kuantitas' }}</div>
                <div class="kpi-value text-primary">
                    @if(in_array($jenisLaporan, ['penjualan', 'pembelian']))
                        Rp {{ number_format($totalNominal, 0, ',', '.') }}
                    @else
                        {{ number_format($totalKuantitas) }} Unit
                    @endif
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-success">
                <i class="bi bi-box-seam-fill"></i>
            </div>
            <div>
                <div class="kpi-label">Volume Unit / Kuantitas</div>
                <div class="kpi-value text-success">
                    {{ number_format($totalKuantitas) }} Unit
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-purple">
                <i class="bi bi-receipt-cutoff"></i>
            </div>
            <div>
                <div class="kpi-label">Baris Transaksi / Item</div>
                <div class="kpi-value">
                    @if($jenisLaporan === 'stok')
                        {{ count($dataLaporan['pusat']) + count($dataLaporan['cabangs']) }} Baris Stok
                    @else
                        {{ count($dataLaporan) }} Transaksi
                    @endif
                </div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon-box kpi-icon-warning">
                <i class="bi bi-geo-alt-fill"></i>
            </div>
            <div>
                <div class="kpi-label">Lokasi / Cabang Aktif</div>
                <div class="kpi-value text-truncate" style="max-width: 170px;" title="{{ $namaCabangFilter }}">
                    {{ $namaCabangFilter }}
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN CARD REPORT -->
    <x-card
        title="Rekapitulasi {{ ucfirst($jenisLaporan) }}"
        subtitle="Periode {{ date('d M Y', strtotime($tanggalMulai)) }} s/d {{ date('d M Y', strtotime($tanggalSelesai)) }} | Lokasi: {{ $namaCabangFilter }}"
        icon="bi-table"
        :badge="strtoupper($jenisLaporan)"
        noPadding="true"
    >
        <x-slot:headerAction>
            <form method="GET" action="{{ route('laporan.index') }}" class="laporan-toolbar-form d-print-none">
                <!-- Dropdown Jenis Laporan (Select2) -->
                <div class="filter-select-container">
                    <select name="jenis" id="filterJenisSelect" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="penjualan" {{ $jenisLaporan === 'penjualan' ? 'selected' : '' }}>Laporan Penjualan</option>
                        @if(!auth()->user()->hasRole('Karyawan Cabang'))
                            <option value="pembelian" {{ $jenisLaporan === 'pembelian' ? 'selected' : '' }}>Laporan Pembelian</option>
                        @endif
                        <option value="distribusi" {{ $jenisLaporan === 'distribusi' ? 'selected' : '' }}>Laporan Distribusi</option>
                        <option value="stok" {{ $jenisLaporan === 'stok' ? 'selected' : '' }}>Laporan Sisa Stok</option>
                    </select>
                </div>

                <!-- Dropdown Cabang (Select2 / Readonly per Role) -->
                @if($jenisLaporan !== 'stok')
                    <div class="filter-select-container">
                        @if(auth()->user()->hasRole('Karyawan Cabang'))
                            <input type="text" class="form-control form-control-sm" value="Cabang {{ auth()->user()->cabang?->nama_cabang ?? 'Cabang Anda' }}" readonly style="background-color: #F8FAFC; font-weight: 600;">
                            <input type="hidden" name="cabang_id" value="{{ auth()->user()->cabang_id }}">
                        @elseif(auth()->user()->hasRole('Admin Pusat') && $jenisLaporan !== 'distribusi')
                            <input type="text" class="form-control form-control-sm" value="Kantor Pusat" readonly style="background-color: #F8FAFC; font-weight: 600;">
                            <input type="hidden" name="cabang_id" value="pusat">
                        @else
                            <select name="cabang_id" id="filterCabangSelect" class="form-select form-select-sm">
                                <option value="">Semua Lokasi</option>
                                <option value="pusat" {{ $cabangId === 'pusat' ? 'selected' : '' }}>Kantor Pusat</option>
                                @foreach($cabangs as $c)
                                    <option value="{{ $c->id }}" {{ $cabangId == $c->id ? 'selected' : '' }}>
                                        {{ $c->nama_cabang }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                @endif

                <!-- Dropdown Pemasok (Khusus Pembelian) -->
                @if($jenisLaporan === 'pembelian')
                    <div class="filter-select-container wide">
                        <select name="pemasok_id" id="filterPemasokSelect" class="form-select form-select-sm">
                            <option value="">Semua Pemasok</option>
                            @foreach($pemasoks as $p)
                                <option value="{{ $p->id }}" {{ $pemasokId == $p->id ? 'selected' : '' }}>
                                    {{ $p->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <!-- Filter Rentang Tanggal -->
                @if($jenisLaporan !== 'stok')
                    <div class="filter-daterange-container" title="Rentang Tanggal Laporan">
                        <input type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}" title="Tanggal Mulai">
                        <span class="filter-daterange-sep">s/d</span>
                        <input type="date" name="tanggal_selesai" value="{{ $tanggalSelesai }}" title="Tanggal Selesai">
                    </div>
                @endif

                <button type="submit" class="btn-submit-filter">
                    <i class="bi bi-funnel-fill"></i>
                    <span>Terapkan</span>
                </button>

                @if(request()->hasAny(['cabang_id', 'pemasok_id', 'tanggal_mulai', 'tanggal_selesai']))
                    <a href="{{ route('laporan.index', ['jenis' => $jenisLaporan]) }}" class="btn-reset-filter" title="Reset filter">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </form>
        </x-slot:headerAction>

        <!-- KONTEN TABEL BERDASARKAN JENIS LAPORAN -->
        <div class="table-responsive">
            @if($jenisLaporan === 'penjualan')
                <table class="table modern-report-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 55px;" class="text-center">NO</th>
                            <th class="text-start" style="min-width: 170px;">Kode Transaksi</th>
                            <th class="text-start" style="min-width: 150px;">Tanggal  Waktu</th>
                            <th class="text-start" style="min-width: 160px;">Lokasi / Cabang</th>
                            <th class="text-start" style="min-width: 160px;">Kasir / Petugas</th>
                            <th class="text-center" style="width: 120px;">Kuantitas</th>
                            <th class="text-end" style="width: 160px;">Total Nilai (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dataLaporan as $item)
                            <tr>
                                <td class="text-center">
                                    <span class="order-pill">{{ $loop->iteration }}</span>
                                </td>
                                <td>
                                    <span class="code-chip">{{ $item->kode_penjualan }}</span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-slate-800">{{ $item->tanggal_penjualan ? $item->tanggal_penjualan->format('d M Y') : 'â€”' }}</div>
                                    <small class="text-muted"><i class="bi bi-clock me-1"></i>{{ $item->tanggal_penjualan ? $item->tanggal_penjualan->format('H:i') : 'â€”' }} WIB</small>
                                </td>
                                <td>
                                    @if($item->tipe_penjualan === 'Pusat')
                                        <span class="badge-cabang-pusat">
                                            <i class="bi bi-building"></i>
                                            <span>Kantor Pusat</span>
                                        </span>
                                    @else
                                        <span class="badge-cabang-daerah">
                                            <i class="bi bi-shop"></i>
                                            <span>{{ $item->cabang?->nama_cabang ?? 'Cabang' }}</span>
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-slate-800">{{ $item->kasir?->name ?? 'Kasir' }}</div>
                                </td>
                                <td class="text-center fw-bold">
                                    {{ $item->details->sum('jumlah') }} Unit
                                </td>
                                <td class="text-end fw-bold text-slate-900">
                                    Rp {{ number_format($item->total_penjualan, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted small">
                                    <i class="bi bi-receipt fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                    Tidak ada data transaksi penjualan pada periode dan kriteria filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="5" class="text-end fw-bold">GRAND TOTAL PENJUALAN:</th>
                            <th class="text-center fw-bold text-dark">{{ number_format($totalKuantitas) }} Unit</th>
                            <th class="text-end fw-bold text-primary fs-6">Rp {{ number_format($totalNominal, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>

            @elseif($jenisLaporan === 'pembelian')
                <table class="table modern-report-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 55px;" class="text-center">NO</th>
                            <th class="text-start" style="min-width: 170px;">Kode Pembelian</th>
                            <th class="text-start" style="min-width: 150px;">Tanggal Pengadaan</th>
                            <th class="text-start" style="min-width: 180px;">Pemasok / Supplier</th>
                            <th class="text-start" style="min-width: 160px;">Petugas Input</th>
                            <th class="text-center" style="width: 120px;">Kuantitas</th>
                            <th class="text-end" style="width: 160px;">Total Tagihan (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dataLaporan as $item)
                            <tr>
                                <td class="text-center">
                                    <span class="order-pill">{{ $loop->iteration }}</span>
                                </td>
                                <td>
                                    <span class="code-chip">{{ $item->kode_pembelian }}</span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-slate-800">{{ $item->tanggal_pembelian ? $item->tanggal_pembelian->format('d M Y') : 'â€”' }}</div>
                                    <small class="text-muted"><i class="bi bi-clock me-1"></i>{{ $item->tanggal_pembelian ? $item->tanggal_pembelian->format('H:i') : 'â€”' }} WIB</small>
                                </td>
                                <td>
                                    <div class="fw-bold text-slate-900">{{ $item->pemasok?->nama ?? '-' }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-slate-800">{{ $item->user?->name ?? 'Petugas' }}</div>
                                </td>
                                <td class="text-center fw-bold">
                                    {{ $item->details->sum('jumlah') }} Unit
                                </td>
                                <td class="text-end fw-bold text-slate-900">
                                    Rp {{ number_format($item->total_pembelian, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted small">
                                    <i class="bi bi-cart-x fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                    Tidak ada data transaksi pembelian pada periode dan kriteria filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="5" class="text-end fw-bold">GRAND TOTAL PENGADAAN:</th>
                            <th class="text-center fw-bold text-dark">{{ number_format($totalKuantitas) }} Unit</th>
                            <th class="text-end fw-bold text-primary fs-6">Rp {{ number_format($totalNominal, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>

            @elseif($jenisLaporan === 'distribusi')
                <table class="table modern-report-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 55px;" class="text-center">NO</th>
                            <th class="text-start" style="min-width: 160px;">Kode Distribusi</th>
                            <th class="text-start" style="min-width: 140px;">Tgl Pengajuan</th>
                            <th class="text-start" style="min-width: 160px;">Cabang Tujuan</th>
                            <th class="text-center" style="width: 130px;">Status Pengajuan</th>
                            <th class="text-start" style="min-width: 140px;">Tgl Kirim</th>
                            <th class="text-center" style="width: 130px;">Status Penerimaan</th>
                            <th class="text-center" style="width: 100px;">Qty Minta</th>
                            <th class="text-center" style="width: 100px;">Qty Terima</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dataLaporan as $item)
                            <tr>
                                <td class="text-center">
                                    <span class="order-pill">{{ $loop->iteration }}</span>
                                </td>
                                <td>
                                    <span class="code-chip">{{ $item->kode_distribusi }}</span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-slate-800">{{ $item->tanggal_pengajuan ? $item->tanggal_pengajuan->format('d M Y') : 'â€”' }}</div>
                                </td>
                                <td>
                                    <span class="badge-cabang-daerah">
                                        <i class="bi bi-shop"></i>
                                        <span>{{ $item->cabang?->nama_cabang ?? '-' }}</span>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">{{ $item->status_pengajuan }}</span>
                                </td>
                                <td>
                                    <div class="small text-slate-700">{{ $item->tanggal_pengiriman ? $item->tanggal_pengiriman->format('d M Y') : 'â€”' }}</div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">{{ $item->status_penerimaan }}</span>
                                </td>
                                <td class="text-center fw-bold">
                                    {{ $item->details->sum('jumlah_diminta') }}
                                </td>
                                <td class="text-center fw-bold text-success">
                                    {{ $item->details->sum('jumlah_diterima') ?: 'â€”' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted small">
                                    <i class="bi bi-truck fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                    Tidak ada data transaksi distribusi stok pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="7" class="text-end fw-bold">TOTAL KUANTITAS DISTRIBUSI:</th>
                            <th class="text-center fw-bold text-primary">{{ number_format($totalKuantitas) }}</th>
                            <th class="text-center fw-bold text-success">{{ number_format($dataLaporan->reduce(fn($c, $i) => $c + $i->details->sum('jumlah_diterima'), 0)) }}</th>
                        </tr>
                    </tfoot>
                </table>

            @elseif($jenisLaporan === 'stok')
                @if($dataLaporan['pusat']->isNotEmpty())
                <div class="p-3 bg-light border-bottom">
                    <h6 class="fw-bold mb-0 text-slate-800"><i class="bi bi-building me-1.5 text-primary"></i>1. Persediaan Gudang Pusat</h6>
                </div>
                <table class="table modern-report-table align-middle mb-4">
                    <thead>
                        <tr>
                            <th style="width: 55px;" class="text-center">NO</th>
                            <th class="text-start">Nama Voucher</th>
                            <th class="text-start">Provider</th>
                            <th class="text-start">Kategori Voucher</th>
                            <th class="text-center" style="width: 170px;">Sisa Stok Pusat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dataLaporan['pusat'] as $idx => $sp)
                            <tr>
                                <td class="text-center">
                                    <span class="order-pill">{{ $idx + 1 }}</span>
                                </td>
                                <td class="fw-bold text-slate-900">{{ $sp->voucher?->nama_voucher ?? 'â€”' }}</td>
                                <td>{{ $sp->voucher?->nama_provider ?? 'â€”' }}</td>
                                <td><span class="badge bg-light text-secondary border">{{ $sp->voucher?->jenisVoucher?->nama_jenis ?? 'â€”' }}</span></td>
                                <td class="text-center fw-bold text-primary fs-6">{{ number_format($sp->stok) }} Unit</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-3 text-muted small">Tidak ada data stok gudang pusat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" class="text-end fw-bold">TOTAL STOK GUDANG PUSAT:</th>
                            <th class="text-center fw-bold text-primary fs-6">{{ number_format($dataLaporan['pusat']->sum('stok')) }} Unit</th>
                        </tr>
                    </tfoot>
                </table>
                @endif

                @if($dataLaporan['cabangs']->isNotEmpty())
                <div class="p-3 bg-light border-bottom border-top">
                    <h6 class="fw-bold mb-0 text-slate-800"><i class="bi bi-shop me-1.5 text-success"></i>{{ $dataLaporan['pusat']->isNotEmpty() ? '2.' : '1.' }} Persediaan Masing-Masing Cabang</h6>
                </div>
                <table class="table modern-report-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 55px;" class="text-center">NO</th>
                            <th class="text-start" style="min-width: 160px;">Lokasi Cabang</th>
                            <th class="text-start">Nama Voucher</th>
                            <th class="text-start">Provider</th>
                            <th class="text-start">Kategori Voucher</th>
                            <th class="text-center" style="width: 170px;">Sisa Stok Cabang</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dataLaporan['cabangs'] as $idx => $sc)
                            <tr>
                                <td class="text-center">
                                    <span class="order-pill">{{ $idx + 1 }}</span>
                                </td>
                                <td>
                                    <span class="badge-cabang-daerah">
                                        <i class="bi bi-shop"></i>
                                        <span>{{ $sc->cabang?->nama_cabang ?? 'â€”' }}</span>
                                    </span>
                                </td>
                                <td class="fw-bold text-slate-900">{{ $sc->voucher?->nama_voucher ?? 'â€”' }}</td>
                                <td>{{ $sc->voucher?->nama_provider ?? 'â€”' }}</td>
                                <td><span class="badge bg-light text-secondary border">{{ $sc->voucher?->jenisVoucher?->nama_jenis ?? 'â€”' }}</span></td>
                                <td class="text-center fw-bold text-success fs-6">{{ number_format($sc->stok) }} Unit</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-3 text-muted small">Tidak ada data stok cabang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="5" class="text-end fw-bold">TOTAL STOK CABANG:</th>
                            <th class="text-center fw-bold text-success fs-6">{{ number_format($dataLaporan['cabangs']->sum('stok')) }} Unit</th>
                        </tr>
                    </tfoot>
                </table>
                @endif
            @endif
        </div>
    </x-card>

</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        // Select2 Jenis Laporan
        $('#filterJenisSelect').select2({
            minimumResultsForSearch: Infinity,
            width: '100%'
        }).on('select2:select', function() {
            $(this).closest('form').submit();
        });

        // Select2 Cabang
        if ($('#filterCabangSelect').length) {
            $('#filterCabangSelect').select2({
                placeholder: 'Semua Lokasi',
                allowClear: true,
                width: '100%'
            }).on('select2:select select2:unselect', function() {
                $(this).closest('form').submit();
            });
        }

        // Select2 Pemasok
        if ($('#filterPemasokSelect').length) {
            $('#filterPemasokSelect').select2({
                placeholder: 'Semua Pemasok',
                allowClear: true,
                width: '100%'
            }).on('select2:select select2:unselect', function() {
                $(this).closest('form').submit();
            });
        }
    });
</script>
@endpush
