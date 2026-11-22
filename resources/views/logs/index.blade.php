@extends('layouts.app')

@section('title', 'Log Aktivitas (Audit Trail) | Wijaya Inventory')
@section('topbar_title', 'Monitoring Audit Trail & Log Sistem')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* ========================================================
       TOOLBAR FILTER (SELECT2 & SEARCH SEJAJAR)
       ======================================================== */
    .logs-toolbar-form {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .filter-select-container {
        width: 150px;
        flex-shrink: 0;
    }
    .filter-select-container.wide {
        width: 170px;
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
    .search-input-box {
        width: 180px;
        flex-grow: 1;
        min-width: 140px;
    }
    .search-input-box .search-icon-prepend {
        border-radius: 8px 0 0 8px !important;
        background: #F8FAFC;
        border: 1px solid #CBD5E1;
        border-right: none;
        color: #64748B;
        font-size: 11.5px;
        padding: 0 10px;
        height: 34px;
        display: flex;
        align-items: center;
    }
    .search-input-box .search-field {
        border-radius: 0 8px 8px 0 !important;
        border: 1px solid #CBD5E1;
        font-size: 11.5px;
        height: 34px;
        color: #1E293B;
        padding-left: 6px;
    }
    .search-input-box .search-field:focus {
        border-color: #3B82F6;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
    }
    .btn-reset-filter {
        border: 1px solid #CBD5E1;
        border-left: none;
        border-radius: 0 8px 8px 0 !important;
        height: 34px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #F8FAFC;
        color: #64748B;
        padding: 0 10px;
        font-size: 11px;
    }
    .btn-reset-filter:hover {
        background: #F1F5F9;
        color: #0F172A;
    }
    .has-reset-btn .search-field {
        border-radius: 0 !important;
    }

    /* ========================================================
       HEADER TABEL: DEEP NAVY (SENADA DENGAN SIDEBAR #172B4D)
       ======================================================== */
    .modern-log-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .modern-log-table thead th {
        background: #172B4D !important;
        background-color: #172B4D !important;
        color: #FFFFFF !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 10px 12px;
        border: none !important;
        border-top: 1px solid #172B4D !important;
        border-bottom: 2px solid #0F1D33 !important;
        border-right: 1px solid rgba(255, 255, 255, 0.12) !important;
        vertical-align: middle;
        white-space: nowrap;
    }
    .modern-log-table thead th:first-child {
        border-top-left-radius: 8px;
    }
    .modern-log-table thead th:last-child {
        border-top-right-radius: 8px;
        border-right: none !important;
    }

    /* Body Rows & Cells */
    .modern-log-table tbody tr {
        background: #FFFFFF;
        transition: background-color 0.15s ease;
    }
    .modern-log-table tbody td {
        padding: 10px 12px;
        font-size: 12px;
        color: #1E293B;
        border-top: none;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .modern-log-table tbody td:first-child {
        border-left: 1px solid #EDF2F7;
    }
    .modern-log-table tbody td:last-child {
        border-right: 1px solid #EDF2F7;
    }
    .modern-log-table tbody tr:hover td {
        background-color: #F8FAFC !important;
    }

    /* Sticky Frozen Action Column */
    .modern-log-table th.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 10;
        background: #172B4D !important;
        border-right: none !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.12);
    }
    .modern-log-table td.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 5;
        background: #FFFFFF;
        border-right: 1px solid #EDF2F7 !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.04);
    }
    .modern-log-table tr:hover td.col-aksi {
        background: #F8FAFC !important;
    }

    /* NO Pill */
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

    /* Badges */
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
    .badge-modul {
        display: inline-flex;
        align-items: center;
        background: #F8FAFC;
        color: #334155;
        border: 1px solid #CBD5E1;
        font-size: 11px;
        font-weight: 600;
        padding: 2px 7px;
        border-radius: 5px;
        white-space: nowrap;
    }
    .badge-aksi {
        display: inline-flex;
        align-items: center;
        font-size: 10.5px;
        font-weight: 700;
        padding: 2.5px 7px;
        border-radius: 5px;
        letter-spacing: 0.3px;
        white-space: nowrap;
    }
    .badge-aksi-create {
        background: #ECFDF5;
        color: #047857;
        border: 1px solid #A7F3D0;
    }
    .badge-aksi-update {
        background: #FFFBEB;
        color: #B45309;
        border: 1px solid #FDE68A;
    }
    .badge-aksi-delete {
        background: #FFF1F2;
        color: #BE123C;
        border: 1px solid #FECDD3;
    }
    .badge-aksi-login {
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
    }
    .badge-aksi-logout {
        background: #F1F5F9;
        color: #475569;
        border: 1px solid #CBD5E1;
    }
    .badge-aksi-default {
        background: #F8FAFC;
        color: #334155;
        border: 1px solid #CBD5E1;
    }
    .ip-address-chip {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 10.5px;
        color: #64748B;
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        padding: 1px 6px;
        border-radius: 4px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 3px;
    }

    /* Action Buttons */
    .action-btn-pill {
        width: 30px;
        height: 30px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        border: 1px solid transparent;
        text-decoration: none;
        transition: all 0.15s ease;
        background: none;
        cursor: pointer;
    }
    .action-view {
        background: #EFF6FF;
        color: #2563EB;
        border-color: #BFDBFE;
    }
    .action-view:hover {
        background: #2563EB;
        color: #FFFFFF;
        border-color: #2563EB;
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
        transform: translateY(-1.5px);
    }

    /* Modal Modern Styling */
    .modal-log-header {
        background: linear-gradient(135deg, #172B4D 0%, #1E3A8A 100%);
        color: #FFFFFF;
        border-bottom: none;
        padding: 14px 20px;
        border-top-left-radius: 12px;
        border-top-right-radius: 12px;
    }
    .modal-log-header .btn-close {
        filter: brightness(0) invert(1);
        opacity: 0.8;
    }
    .modal-log-header .btn-close:hover {
        opacity: 1;
    }
    .detail-card-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    @media (max-width: 576px) {
        detail-card-grid {
            grid-template-columns: 1fr;
        }
    }
    .detail-item-box {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 8px;
        padding: 8px 12px;
    }
    .detail-item-label {
        font-size: 10.5px;
        font-weight: 700;
        color: #64748B;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 3px;
    }
    .detail-item-value {
        font-size: 12.5px;
        font-weight: 600;
        color: #0F172A;
    }
    .json-viewer-box {
        background: #0F172A;
        border-radius: 8px;
        border: 1px solid #1E293B;
        padding: 12px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 11.5px;
        color: #38BDF8;
        max-height: 260px;
        overflow-y: auto;
        white-space: pre-wrap;
        word-break: break-word;
        margin-bottom: 0;
    }
    .json-empty-box {
        background: #F8FAFC;
        border: 1px dashed #CBD5E1;
        border-radius: 8px;
        padding: 16px;
        text-align: center;
        color: #64748B;
        font-size: 12px;
    }

    /* Pagination */
    .log-pagination-wrapper .pagination {
        margin-bottom: 0;
        gap: 3px;
        align-items: center;
    }
    .log-pagination-wrapper .page-item .page-link {
        font-size: 11.5px;
        padding: 4px 10px;
        border-radius: 6px;
        color: #334155;
        border: 1px solid #CBD5E1;
        background: #FFFFFF;
        transition: all 0.15s ease;
        line-height: 1.4;
    }
    .log-pagination-wrapper .page-item .page-link:hover {
        background: #EFF6FF;
        color: #2563EB;
        border-color: #93C5FD;
    }
    .log-pagination-wrapper .page-item.active .page-link {
        background: #172B4D !important;
        border-color: #172B4D !important;
        color: #FFFFFF !important;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(23, 43, 77, 0.25);
    }
    .log-pagination-wrapper .page-item.disabled .page-link {
        color: #94A3B8;
        background: #F8FAFC;
        border-color: #E2E8F0;
    }
</style>
@endpush

@section('content')
<div class="logs-index-wrapper">

    <!-- PAGE HEADER REUSABLE (CARD STYLE) -->
    <x-page-header
        title="Log Aktivitas (Audit Trail)"
        subtitle="Pemantauan rekam jejak aktivitas operasional, keamanan, dan mutasi data sistem."
        icon="bi-shield-check"
        category="Pengaturan Sistem"
    >
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-white text-slate-700 border px-3 py-2 fw-semibold shadow-xs" style="font-size: 12px;">
                <i class="bi bi-clock-history text-primary me-1.5"></i>Waktu Server: {{ now()->format('d M Y, H:i') }} WIB
            </span>
        </div>
    </x-page-header>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Rekam Jejak Aktivitas Sistem"
        subtitle="Seluruh mutasi data, autentikasi, dan aksi pengguna yang tercatat dalam audit trail."
        icon="bi-journal-text"
        :badge="$totalCount . ' Aktivitas'"
        noPadding="true"
    >
        <x-slot:headerAction>
            <form method="GET" action="{{ route('logs.index') }}" class="logs-toolbar-form">
                <!-- Dropdown Filter Modul (Select2) -->
                <div class="filter-select-container">
                    <select name="modul" id="filterModulSelect" class="form-select form-select-sm">
                        <option value="">-- Semua Modul --</option>
                        @foreach($modules as $mod)
                            <option value="{{ $mod }}" {{ request('modul') === $mod ? 'selected' : '' }}>
                                {{ $mod }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Dropdown Filter Aksi (Select2) -->
                <div class="filter-select-container">
                    <select name="aksi" id="filterAksiSelect" class="form-select form-select-sm">
                        <option value="">-- Semua Aksi --</option>
                        @foreach($actions as $act)
                            <option value="{{ $act }}" {{ request('aksi') === $act ? 'selected' : '' }}>
                                {{ $act }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Dropdown Filter Aktor (Select2) -->
                <div class="filter-select-container wide">
                    <select name="user_id" id="filterUserSelect" class="form-select form-select-sm">
                        <option value="">-- Semua Aktor --</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                                {{ $u->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Dropdown Filter Cabang (Select2) -->
                <div class="filter-select-container">
                    <select name="cabang_id" id="filterCabangSelect" class="form-select form-select-sm">
                        <option value="">-- Semua Cabang --</option>
                        @foreach($cabangs as $c)
                            <option value="{{ $c->id }}" {{ request('cabang_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->nama_cabang }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Tanggal Range -->
                <div class="filter-daterange-container" title="Rentang Tanggal Log">
                    <input type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}" title="Tanggal Mulai">
                    <span class="filter-daterange-sep">s/d</span>
                    <input type="date" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}" title="Tanggal Selesai">
                </div>

                <!-- Search Input Box -->
                <div class="input-group input-group-sm search-input-box {{ (request('search') || request('q') || request('modul') || request('aksi') || request('user_id') || request('cabang_id') || request('tanggal_mulai') || request('tanggal_selesai')) ? 'has-reset-btn' : '' }}">
                    <span class="input-group-text search-icon-prepend">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="search"
                        class="form-control search-field"
                        placeholder="Cari deskripsi, IP..."
                        value="{{ request('search') ?: request('q') }}"
                        autocomplete="off"
                    >
                    @if(request('search') || request('q') || request('modul') || request('aksi') || request('user_id') || request('cabang_id') || request('tanggal_mulai') || request('tanggal_selesai'))
                        <a href="{{ route('logs.index') }}" class="btn btn-outline-secondary btn-reset-filter" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </x-slot:headerAction>

        <div class="table-responsive">
            <table class="table modern-log-table align-middle mb-0" id="logsTable">
                <thead>
                    <tr>
                        <th style="width: 55px; min-width: 55px;" class="text-center">NO</th>
                        <th class="text-center" style="width: 155px; min-width: 155px;">Waktu (WIB)</th>
                        <th class="text-center" style="min-width: 180px;">Aktor  Peran</th>
                        <th class="text-center" style="min-width: 150px;">Penempatan Cabang</th>
                        <th class="text-center" style="width: 110px; min-width: 110px;">Modul</th>
                        <th class="text-center" style="width: 95px; min-width: 95px;">Aksi</th>
                        <th class="text-center" style="min-width: 250px;">Deskripsi Aktivitas</th>
                        <th style="width: 75px; min-width: 75px;" class="text-center col-aksi">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        @php
                            $aksiBadgeClass = match($log->aksi) {
                                'CREATE' => 'badge-aksi-create',
                                'UPDATE' => 'badge-aksi-update',
                                'DELETE' => 'badge-aksi-delete',
                                'LOGIN'  => 'badge-aksi-login',
                                'LOGOUT' => 'badge-aksi-logout',
                                default  => 'badge-aksi-default',
                            };
                            $roleBadgeType = match($log->user?->role?->nama_role) {
                                'Owner' => 'purple',
                                'Admin Pusat' => 'primary',
                                'Karyawan Cabang' => 'info',
                                default => 'neutral',
                            };
                        @endphp
                        <tr class="log-row">
                            <td class="text-center">
                                <span class="order-pill">{{ $logs->firstItem() + $loop->index }}</span>
                            </td>
                            <td>
                                <div class="fw-bold text-slate-800" style="font-size: 12px;">
                                    {{ $log->created_at ? $log->created_at->format('d M Y') : '—' }}
                                </div>
                                <div class="text-muted d-flex align-items-center gap-1" style="font-size: 10.5px;">
                                    <i class="bi bi-clock text-primary"></i>
                                    <span>{{ $log->created_at ? $log->created_at->format('H:i:s') : '—' }} WIB</span>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold text-slate-900 mb-1" style="font-size: 12.5px;">
                                    {{ $log->user?->name ?? 'Sistem / Tamu' }}
                                </div>
                                <div>
                                    <x-badge :type="$roleBadgeType">
                                        {{ $log->user?->role?->nama_role ?? 'Sistem' }}
                                    </x-badge>
                                </div>
                            </td>
                            <td class="text-center">
                                @if($log->cabang)
                                    <span class="badge-cabang-daerah">
                                        <i class="bi bi-shop"></i>
                                        <span>{{ $log->cabang->nama_cabang }}</span>
                                    </span>
                                @else
                                    <span class="badge-cabang-pusat">
                                        <i class="bi bi-building"></i>
                                        <span>Kantor Pusat</span>
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge-modul">
                                    {{ $log->modul ?? '-' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge-aksi {{ $aksiBadgeClass }}">
                                    {{ $log->aksi }}
                                </span>
                            </td>
                            <td>
                                <div class="text-slate-800 fw-semibold" style="line-height: 1.35;">
                                    {{ $log->deskripsi }}
                                </div>
                                @if($log->ip_address)
                                    <div class="ip-address-chip" title="IP Address Client">
                                        <i class="bi bi-hdd-network text-muted"></i>
                                        <span>{{ $log->ip_address }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="text-center col-aksi">
                                <button type="button"
                                        class="action-btn-pill action-view"
                                        title="Lihat Detail Log Aktivitas"
                                        onclick="viewLogDetail({{ $log->id }})">
                                    <i class="bi bi-eye-fill"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted small">
                                <i class="bi bi-journal-x fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                Tidak ditemukan catatan log aktivitas yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-slot:footer>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted" style="font-size: 11.5px;">
                    Menampilkan <strong>{{ $logs->firstItem() ?? 0 }}</strong> - <strong>{{ $logs->lastItem() ?? 0 }}</strong> dari <strong>{{ $logs->total() }}</strong> log aktivitas
                </div>
                <div class="log-pagination-wrapper pagination-wrapper">
                    @if($logs->hasPages())
                        {{ $logs->links() }}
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

<!-- MODAL DETAIL AUDIT TRAIL -->
<div class="modal fade" id="logDetailModal" tabindex="-1" aria-labelledby="logDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content shadow-lg border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header modal-log-header">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-shield-check fs-5"></i>
                    <h6 class="modal-title fw-bold mb-0" id="logDetailModalLabel">Detail Rekam Jejak Aktivitas #<span id="modalLogId">-</span></h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-white">
                <!-- GRID INFORMASI UTAMA -->
                <div class="detail-card-grid">
                    <div class="detail-item-box">
                        <div class="detail-item-label"><i class="bi bi-person me-1"></i>Aktor  Peran</div>
                        <div class="detail-item-value" id="modalAktor">-</div>
                    </div>
                    <div class="detail-item-box">
                        <div class="detail-item-label"><i class="bi bi-clock me-1"></i>Waktu Kejadian (WIB)</div>
                        <div class="detail-item-value text-primary" id="modalWaktu">-</div>
                    </div>
                    <div class="detail-item-box">
                        <div class="detail-item-label"><i class="bi bi-geo-alt me-1"></i>Penempatan Cabang</div>
                        <div class="detail-item-value" id="modalCabang">-</div>
                    </div>
                    <div class="detail-item-box">
                        <div class="detail-item-label"><i class="bi bi-app-indicator me-1"></i>Modul  Aksi</div>
                        <div class="detail-item-value" id="modalModulAksi">-</div>
                    </div>
                </div>

                <!-- DESKRIPSI -->
                <div class="detail-item-box mb-3">
                    <div class="detail-item-label"><i class="bi bi-card-text me-1"></i>Deskripsi Aktivitas</div>
                    <div class="detail-item-value fw-semibold text-slate-800" id="modalDeskripsi">-</div>
                </div>

                <!-- JARINGAN & BROWSER -->
                <div class="detail-item-box mb-3">
                    <div class="detail-item-label"><i class="bi bi-hdd-network me-1"></i>Informasi Jaringan  User Agent</div>
                    <div class="small text-muted font-monospace" id="modalNetwork">-</div>
                </div>

                <!-- SNAPSHOT PERUBAHAN PAYLOAD -->
                <div class="mb-0">
                    <div class="d-flex justify-content-between align-items-center mb-1.5">
                        <label class="detail-item-label mb-0"><i class="bi bi-code-square me-1"></i>Snapshot Data / Payload Perubahan (JSON)</label>
                        <span class="badge bg-slate-100 text-slate-600 border" id="modalJsonBadge" style="font-size: 10px;">Format JSON</span>
                    </div>
                    <div id="modalJsonContainer">
                        <pre id="modalJson" class="json-viewer-box"><code>{}</code></pre>
                    </div>
                    <div id="modalJsonEmpty" class="json-empty-box d-none">
                        <i class="bi bi-info-circle me-1 text-primary"></i>Tidak ada snapshot payload data spesifik yang dicatat untuk aktivitas ini.
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light px-4 py-2.5 border-top d-flex justify-content-end">
                <button type="button" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        // Inisialisasi Select2 Modul
        $('#filterModulSelect').select2({
            placeholder: '-- Semua Modul --',
            allowClear: true,
            width: '100%'
        }).on('select2:select select2:unselect', function() {
            $(this).closest('form').submit();
        });

        // Inisialisasi Select2 Aksi
        $('#filterAksiSelect').select2({
            placeholder: '-- Semua Aksi --',
            allowClear: true,
            width: '100%'
        }).on('select2:select select2:unselect', function() {
            $(this).closest('form').submit();
        });

        // Inisialisasi Select2 User / Aktor
        $('#filterUserSelect').select2({
            placeholder: '-- Semua Aktor --',
            allowClear: true,
            width: '100%'
        }).on('select2:select select2:unselect', function() {
            $(this).closest('form').submit();
        });

        // Inisialisasi Select2 Cabang
        $('#filterCabangSelect').select2({
            placeholder: '-- Semua Cabang --',
            allowClear: true,
            width: '100%'
        }).on('select2:select select2:unselect', function() {
            $(this).closest('form').submit();
        });

        // Auto submit saat rentang tanggal berubah
        $('.filter-daterange-container input[type="date"]').on('change', function() {
            const mulai = $('input[name="tanggal_mulai"]').val();
            const selesai = $('input[name="tanggal_selesai"]').val();
            if (mulai && selesai) {
                $(this).closest('form').submit();
            }
        });
    });

    // Function menampilkan Modal Detail Log
    function viewLogDetail(id) {
        // Tampilkan modal loading / reset isi
        document.getElementById('modalLogId').textContent = id;
        document.getElementById('modalAktor').textContent = 'Memuat data...';
        document.getElementById('modalWaktu').textContent = '—';
        document.getElementById('modalCabang').textContent = '—';
        document.getElementById('modalModulAksi').textContent = '—';
        document.getElementById('modalDeskripsi').textContent = 'Memuat detail aktivitas...';
        document.getElementById('modalNetwork').textContent = '—';

        // Buka modal secara aman (mendukung window.bootstrap, bootstrap global, atau jQuery fallback)
        const modalElement = document.getElementById('logDetailModal');
        let bsModal = null;
        if (window.bootstrap && window.bootstrap.Modal) {
            bsModal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
            bsModal.show();
        } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            bsModal = bootstrap.Modal.getOrCreateInstance(modalElement);
            bsModal.show();
        } else if (typeof $ !== 'undefined' && $.fn.modal) {
            $('#logDetailModal').modal('show');
        }

        // Ambil data detail via AJAX
        fetch(`{{ url('/logs') }}/${id}`)
            .then(res => {
                if (!res.ok) {
                    throw new Error('Gagal memuat log dengan status HTTP ' + res.status);
                }
                return res.json();
            })
            .then(data => {
                document.getElementById('modalLogId').textContent = data.id;
                document.getElementById('modalAktor').textContent = `${data.aktor} (${data.role})`;
                document.getElementById('modalWaktu').textContent = data.waktu;
                document.getElementById('modalCabang').textContent = data.cabang;
                document.getElementById('modalModulAksi').innerHTML = `
                    <span class="badge-modul me-1">${data.modul}</span>
                    <span class="badge-aksi badge-aksi-default">${data.aksi}</span>
                `;
                document.getElementById('modalDeskripsi').textContent = data.deskripsi;
                document.getElementById('modalNetwork').textContent = `IP: ${data.ip_address} | User-Agent: ${data.user_agent}`;

                const jsonContainer = document.getElementById('modalJsonContainer');
                const jsonEmpty = document.getElementById('modalJsonEmpty');
                const jsonViewer = document.getElementById('modalJson');

                if (data.perubahan && Object.keys(data.perubahan).length > 0) {
                    jsonViewer.textContent = JSON.stringify(data.perubahan, null, 2);
                    jsonContainer.classList.remove('d-none');
                    jsonEmpty.classList.add('d-none');
                } else {
                    jsonContainer.classList.add('d-none');
                    jsonEmpty.classList.remove('d-none');
                }
            })
            .catch(err => {
                console.error(err);
                document.getElementById('modalDeskripsi').textContent = 'Terjadi kesalahan saat memuat detail log aktivitas.';
            });
    }
</script>
@endpush
