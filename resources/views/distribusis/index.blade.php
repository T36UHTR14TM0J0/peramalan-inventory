@extends('layouts.app')

@section('title', 'Distribusi Stok Voucher | Wijaya Inventory')
@section('topbar_title', 'Permohonan & Distribusi Stok')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* ========================================================
       METRIC KPI CARDS
       ======================================================== */
    .dist-metrics-grid {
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
    .kpi-amber {
        background: #FFFBEB;
        color: #D97706;
        border: 1px solid #FDE68A;
    }
    .kpi-sky {
        background: #F0F9FF;
        color: #0284C7;
        border: 1px solid #BAE6FD;
    }
    .kpi-emerald {
        background: #ECFDF5;
        color: #059669;
        border: 1px solid #A7F3D0;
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
    .dist-toolbar-form {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: nowrap;
    }
    .filter-cabang-container {
        width: 175px;
        flex-shrink: 0;
    }
    .filter-status-container {
        width: 175px;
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
        width: 220px;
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
       TABEL DEEP NAVY (#172B4D) SESUAI MANAJEMEN MENU
       ======================================================== */
    .modern-dist-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .modern-dist-table thead th {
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
    .modern-dist-table thead th:first-child {
        border-top-left-radius: 8px;
    }
    .modern-dist-table thead th:last-child {
        border-top-right-radius: 8px;
        border-right: none !important;
    }
    .modern-dist-table tbody tr {
        background: #FFFFFF;
        transition: background-color 0.15s ease;
    }
    .modern-dist-table tbody td {
        padding: 10px 14px;
        font-size: 12px;
        color: #1E293B;
        border-top: none;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .modern-dist-table tbody td:first-child {
        border-left: 1px solid #EDF2F7;
    }
    .modern-dist-table tbody td:last-child {
        border-right: 1px solid #EDF2F7;
    }
    .modern-dist-table tbody tr:hover td {
        background-color: #F8FAFC !important;
    }

    /* Freeze Kolom Aksi */
    .modern-dist-table th.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 10;
        background: #172B4D !important;
        border-right: none !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.12);
    }
    .modern-dist-table td.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 9;
        background-color: #FFFFFF !important;
        box-shadow: -4px 0 6px rgba(0, 0, 0, 0.04);
        border-right: 1px solid #EDF2F7;
    }
    .modern-dist-table tbody tr:hover td.col-aksi {
        background-color: #F8FAFC !important;
    }

    /* Order Pill */
    .order-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        border-radius: 50%;
        font-size: 11px;
        font-weight: 700;
        background: #F1F5F9;
        color: #475569;
        border: 1px solid #E2E8F0;
    }

    .code-chip {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 11.5px;
        font-weight: 700;
        color: #1D4ED8;
        background: #EFF6FF;
        border: 1px solid #BFDBFE;
        padding: 2.5px 8px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
    }

    /* Status Badges */
    .badge-menunggu {
        background: #FFFBEB;
        color: #B45309;
        border: 1px solid #FDE68A;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
    }
    .badge-dikonfirmasi {
        background: #ECFDF5;
        color: #047857;
        border: 1px solid #A7F3D0;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
    }
    .badge-ditolak {
        background: #FFF1F2;
        color: #BE123C;
        border: 1px solid #FECDD3;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
    }
    .badge-dikirim {
        background: #F0F9FF;
        color: #0284C7;
        border: 1px solid #BAE6FD;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
    }
    .badge-belum-kirim {
        background: #F8FAFC;
        color: #64748B;
        border: 1px solid #E2E8F0;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
    }

    .badge-item-count {
        background: #F8FAFC;
        color: #1E293B;
        border: 1px solid #CBD5E1;
        font-size: 11.5px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
    }

    /* Action Buttons */
    .btn-proses-dist {
        background: #EFF6FF;
        color: #2563EB;
        border: 1px solid #BFDBFE;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .btn-proses-dist:hover {
        background: #2563EB;
        color: #FFFFFF;
        border-color: #2563EB;
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
        transform: translateY(-1.5px);
    }

    /* Pagination */
    .dist-pagination-wrapper .pagination {
        margin-bottom: 0;
        gap: 3px;
        align-items: center;
    }
    .dist-pagination-wrapper .page-item .page-link {
        font-size: 11.5px;
        padding: 4px 10px;
        border-radius: 6px;
        color: #334155;
        border: 1px solid #CBD5E1;
        background: #FFFFFF;
        transition: all 0.15s ease;
        line-height: 1.4;
    }
    .dist-pagination-wrapper .page-item .page-link:hover {
        background: #EFF6FF;
        color: #2563EB;
        border-color: #93C5FD;
    }
    .dist-pagination-wrapper .page-item.active .page-link {
        background: #172B4D !important;
        border-color: #172B4D !important;
        color: #FFFFFF !important;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(23, 43, 77, 0.25);
    }
    .dist-pagination-wrapper .page-item.disabled .page-link {
        color: #94A3B8;
        background: #F8FAFC;
        border-color: #E2E8F0;
    }
</style>
@endpush

@section('content')
<div class="distribusis-index-wrapper">

    <!-- PAGE HEADER REUSABLE -->
    <x-page-header
        title="Permohonan & Distribusi Stok"
        subtitle="Siklus pengajuan permohonan stok cabang, verifikasi persetujuan pusat, dan monitoring pengiriman fisik."
        icon="bi-truck"
        category="Logistik & Distribusi"
    >
        <div class="d-flex align-items-center gap-2">
            @can('stok_pusat.view')
                <a href="{{ route('stok-pusat.index') }}" class="btn-kelola-voucher" title="Lihat stok fisik pusat">
                    <i class="bi bi-boxes"></i>
                    <span>Stok Gudang Pusat</span>
                </a>
            @endcan

            @can('distribusi.ajukan')
                @if(!$user || !$user->hasRole('Karyawan Cabang'))
                    <a href="{{ route('distribusi.create') }}" class="btn-primary-gradient" title="Buat pengiriman stok cabang langsung">
                        <i class="bi bi-send-plus-fill fs-6"></i>
                        <span>+ Buat Distribusi Cabang</span>
                    </a>
                @else
                    <a href="{{ route('distribusi.create') }}" class="btn-primary-gradient" title="Ajukan permintaan restock voucher ke kantor pusat">
                        <i class="bi bi-send-plus-fill fs-6"></i>
                        <span>+ Buat Pengajuan Baru</span>
                    </a>
                @endif
            @endcan
        </div>
    </x-page-header>

    <!-- KPI STAT CARDS (RINGKASAN SIKLUS DISTRIBUSI) -->
    <div class="dist-metrics-grid">
        <div class="kpi-stat-card">
            <div class="kpi-icon-box kpi-blue">
                <i class="bi bi-receipt"></i>
            </div>
            <div>
                <div class="kpi-value">{{ $totalSemua }}</div>
                <div class="kpi-label">Total Permohonan</div>
            </div>
        </div>

        <div class="kpi-stat-card">
            <div class="kpi-icon-box kpi-amber">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <div>
                <div class="kpi-value text-amber-700" style="color: #D97706;">{{ $menungguCount }}</div>
                <div class="kpi-label">Menunggu Konfirmasi</div>
            </div>
        </div>

        <div class="kpi-stat-card">
            <div class="kpi-icon-box kpi-sky">
                <i class="bi bi-truck"></i>
            </div>
            <div>
                <div class="kpi-value" style="color: #0284C7;">{{ $dalamPengirimanCount }}</div>
                <div class="kpi-label">Dalam Pengiriman</div>
            </div>
        </div>

        <div class="kpi-stat-card">
            <div class="kpi-icon-box kpi-emerald">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <div>
                <div class="kpi-value text-success">{{ $selesaiCount }}</div>
                <div class="kpi-label">Selesai Diterima</div>
            </div>
        </div>
    </div>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Daftar Pengajuan & Pengiriman Stok"
        subtitle="Tracking status persetujuan, pengiriman fisik, dan verifikasi kuantitas penerimaan cabang."
        icon="bi-box-seam-fill"
        :badge="$totalCount . ' Transaksi'"
        noPadding="true"
    >
        <x-slot:headerAction>
            <form method="GET" action="{{ route('distribusi.index') }}" class="dist-toolbar-form">
                @if(!$user || !$user->hasRole('Karyawan Cabang'))
                    <!-- Filter Cabang (Select2) -->
                    <div class="filter-cabang-container">
                        <select name="cabang_id" id="filterCabangSelect" class="form-select form-select-sm">
                            <option value="">-- Semua Cabang --</option>
                            @foreach($cabangs as $c)
                                <option value="{{ $c->id }}" {{ request('cabang_id') == $c->id ? 'selected' : '' }}>
                                    {{ $c->nama_cabang }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <!-- Filter Status Pengajuan (Select2) -->
                <div class="filter-status-container">
                    <select name="status_pengajuan" id="filterStatusSelect" class="form-select form-select-sm">
                        <option value="">-- Semua Status --</option>
                        <option value="Menunggu Konfirmasi" {{ request('status_pengajuan') === 'Menunggu Konfirmasi' ? 'selected' : '' }}>Menunggu Konfirmasi</option>
                        <option value="Dikonfirmasi" {{ request('status_pengajuan') === 'Dikonfirmasi' ? 'selected' : '' }}>Dikonfirmasi / Diproses</option>
                        <option value="Ditolak" {{ request('status_pengajuan') === 'Ditolak' ? 'selected' : '' }}>Ditolak Pusat</option>
                    </select>
                </div>

                <!-- Search Input Box -->
                <div class="input-group input-group-sm search-input-box {{ (request('search') || request('cabang_id') || request('status_pengajuan')) ? 'has-reset-btn' : '' }}">
                    <span class="input-group-text search-icon-prepend">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="search"
                        class="form-control search-field"
                        placeholder="Cari kode, cabang..."
                        value="{{ request('search') }}"
                        autocomplete="off"
                    >
                    @if(request('search') || request('cabang_id') || request('status_pengajuan'))
                        <a href="{{ route('distribusi.index') }}" class="btn btn-outline-secondary btn-reset-filter" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </x-slot:headerAction>

        <div class="table-responsive">
            <table class="table modern-dist-table align-middle mb-0" id="distribusiTable">
                <thead>
                    <tr>
                        <th style="width: 55px; min-width: 55px;" class="text-center">NO</th>
                        <th class="text-start" style="min-width: 150px;">Kode Pengajuan</th>
                        <th class="text-start" style="min-width: 200px;">Cabang Pemohon</th>
                        <th class="text-center" style="width: 140px; min-width: 140px;">Waktu Pengajuan</th>
                        <th class="text-center" style="width: 155px; min-width: 155px;">Status Persetujuan</th>
                        <th class="text-center" style="width: 160px; min-width: 160px;">Status Fisik</th>
                        <th class="text-center" style="width: 130px; min-width: 130px;">Total Item</th>
                        <th style="width: 120px; min-width: 120px;" class="text-center col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($distribusis as $dst)
                        <tr class="dist-row">
                            <td class="text-center">
                                <span class="order-pill">{{ $distribusis->firstItem() + $loop->index }}</span>
                            </td>
                            <td>
                                <span class="code-chip">
                                    <i class="bi bi-hash me-0.5"></i>{{ $dst->kode_distribusi }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-slate-900 mb-0.5" style="font-size: 12.5px;">
                                    {{ $dst->cabang->nama_cabang }}
                                </div>
                                <div class="text-muted small" style="font-size: 11px;">
                                    <i class="bi bi-person me-1"></i>{{ $dst->pemohon->name }}
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="fw-semibold text-slate-800" style="font-size: 11.5px;">
                                    {{ $dst->tanggal_pengajuan->format('d M Y') }}
                                </div>
                                <small class="text-muted" style="font-size: 10.5px;">
                                    {{ $dst->tanggal_pengajuan->format('H:i') }} WIB
                                </small>
                            </td>
                            <td class="text-center">
                                @if($dst->status_pengajuan === 'Menunggu Konfirmasi')
                                    <span class="badge-menunggu">
                                        <i class="bi bi-hourglass-split me-1"></i>Menunggu
                                    </span>
                                @elseif($dst->status_pengajuan === 'Dikonfirmasi')
                                    <span class="badge-dikonfirmasi">
                                        <i class="bi bi-check-circle-fill me-1"></i>Dikonfirmasi
                                    </span>
                                @else
                                    <span class="badge-ditolak">
                                        <i class="bi bi-x-circle-fill me-1"></i>Ditolak
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($dst->status_penerimaan === 'Sudah Diterima')
                                    <span class="badge-dikonfirmasi">
                                        <i class="bi bi-check-all me-1"></i>Sudah Diterima
                                    </span>
                                @elseif($dst->status_penerimaan === 'Menunggu Kekurangan')
                                    <span class="badge-ditolak" title="Ada selisih/barang tidak sesuai, menunggu tindak lanjut pusat">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Menunggu Kekurangan
                                    </span>
                                @elseif($dst->status_penerimaan === 'Pengiriman Susulan')
                                    <span class="badge-menunggu">
                                        <i class="bi bi-truck me-1"></i>Pengiriman Susulan
                                    </span>
                                @elseif($dst->tanggal_pengiriman)
                                    <span class="badge-dikirim">
                                        <i class="bi bi-truck me-1"></i>Dikirim
                                    </span>
                                @else
                                    <span class="badge-belum-kirim">
                                        <i class="bi bi-dash me-1"></i>Belum Dikirim
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge-item-count">
                                    <i class="bi bi-box me-1.5 text-primary"></i>{{ number_format($dst->details->sum('jumlah_diminta')) }} Unit
                                </span>
                            </td>
                            <td class="text-center col-aksi">
                                <a href="{{ route('distribusi.show', $dst->id) }}" class="btn-proses-dist" title="Buka Detail & Proses">
                                    <i class="bi bi-arrow-right-circle"></i>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted small">
                                <i class="bi bi-truck fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                Tidak ditemukan data permohonan atau distribusi stok yang cocok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-slot:footer>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted" style="font-size: 11.5px;">
                    Menampilkan <strong>{{ $distribusis->firstItem() ?? 0 }}</strong> - <strong>{{ $distribusis->lastItem() ?? 0 }}</strong> dari <strong>{{ $distribusis->total() }}</strong> transaksi distribusi
                </div>
                <div class="dist-pagination-wrapper pagination-wrapper">
                    @if($distribusis->hasPages())
                        {{ $distribusis->links() }}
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
                placeholder: '-- Semua Cabang --',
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
