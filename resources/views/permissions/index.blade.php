@extends('layouts.app')

@section('title', 'Manajemen Hak Akses (Permissions) | Wijaya Inventory')
@section('topbar_title', 'Master Hak Akses & Permissions')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* Select2 Compact Toolbar Styling */
    .permissions-toolbar-form {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: nowrap;
    }
    .filter-select2-container {
        width: 210px;
        flex-shrink: 0;
    }
    .filter-select2-container .select2-container--default .select2-selection--single {
        height: 34px !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        background-color: #FFFFFF !important;
        display: flex;
        align-items: center;
        padding: 0 10px !important;
        transition: all 0.15s ease-in-out;
    }
    .filter-select2-container .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #1E293B !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
        line-height: 32px !important;
        padding-left: 0 !important;
    }
    .filter-select2-container .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #64748B !important;
        font-size: 11.5px !important;
    }
    .filter-select2-container .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 32px !important;
        right: 8px !important;
    }
    .filter-select2-container .select2-container--default.select2-container--open .select2-selection--single,
    .filter-select2-container .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #3B82F6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15) !important;
        outline: none;
    }
    .select2-dropdown {
        border: 1px solid #CBD5E1;
        border-radius: 8px;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.12);
        overflow: hidden;
        z-index: 1060;
    }
    .select2-search--dropdown {
        padding: 6px;
        background-color: #F8FAFC;
        border-bottom: 1px solid #E2E8F0;
    }
    .select2-search--dropdown .select2-search__field {
        border: 1px solid #CBD5E1;
        border-radius: 5px;
        padding: 5px 8px;
        font-size: 11.5px;
    }
    .select2-results__option {
        padding: 6px 10px;
        font-size: 11.5px;
    }
    .select2-results__group {
        background: #F1F5F9;
        color: #172B4D;
        font-weight: 700;
        font-size: 11px;
        padding: 5px 10px;
        border-bottom: 1px solid #E2E8F0;
    }
    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background: #2563EB;
        color: #FFFFFF;
    }
    .select2-container--default .select2-results__option[aria-selected=true] {
        background: #EFF6FF;
        color: #1D4ED8;
        font-weight: 600;
    }

    /* Search input box styling */
    .search-input-box {
        width: 220px;
        flex-shrink: 0;
    }
    .search-icon-prepend {
        background: #FFFFFF;
        border: 1px solid #CBD5E1;
        border-right: none;
        border-radius: 8px 0 0 8px !important;
        color: #94A3B8;
        font-size: 12px;
        height: 34px;
        padding-left: 10px;
        padding-right: 4px;
    }
    .search-field {
        border: 1px solid #CBD5E1;
        border-left: none;
        border-radius: 0 8px 8px 0 !important;
        font-size: 12px;
        height: 34px;
        padding-left: 4px;
    }
    .search-field:focus {
        border-color: #3B82F6;
        box-shadow: none;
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
</style>
@endpush

@section('content')
<div class="permissions-index-wrapper">

    <!-- PAGE HEADER REUSABLE (CARD STYLE) -->
    <x-page-header
        title="Manajemen Hak Akses (Permissions)"
        subtitle="Kelola master hak akses granular modul, grup otorisasi, dan penugasan izin ke setiap peran."
        icon="bi-key-fill"
        category="Pengaturan Sistem"
    >
        @can('permission.manage')
        <a href="{{ route('permissions.create') }}" class="btn-primary-gradient">
            <i class="bi bi-plus-lg fs-6"></i>
            <span>Tambah Permission Baru</span>
        </a>
        @endcan
    </x-page-header>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Daftar Hak Akses Sistem"
        subtitle="Daftar seluruh hak akses yang terdaftar di dalam sistem beserta kelompok modulnya."
        icon="bi-shield-check"
        :badge="$totalCount . ' Izin'"
        noPadding="true"
    >
        <x-slot:headerAction>
            <form method="GET" action="{{ route('permissions.index') }}" class="permissions-toolbar-form">
                <!-- Dropdown Filter Menu / Modul (Select2) -->
                <div class="filter-select2-container">
                    <select name="menu_id" id="filterMenuSelect" class="form-select form-select-sm">
                        <option value="">-- Semua Menu / Modul --</option>
                        @foreach($menus->whereNull('parent_id') as $top)
                            @php
                                $subMenus = $menus->where('parent_id', $top->id);
                            @endphp
                            @if($subMenus->isNotEmpty())
                                <optgroup label="Modul: {{ $top->nama_menu }}">
                                    @foreach($subMenus as $sub)
                                        <option value="{{ $sub->id }}" {{ request('menu_id') == $sub->id ? 'selected' : '' }}>
                                            {{ $sub->nama_menu }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @else
                                <option value="{{ $top->id }}" {{ request('menu_id') == $top->id ? 'selected' : '' }}>
                                    {{ $top->nama_menu }} (Utama)
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <!-- Search Input Box (Sejajar ke Samping) -->
                <div class="input-group input-group-sm search-input-box {{ (request('q') || request('menu_id') || request('grup')) ? 'has-reset-btn' : '' }}">
                    <span class="input-group-text search-icon-prepend">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="q"
                        class="form-control search-field"
                        placeholder="Cari permission..."
                        value="{{ request('q') }}"
                        autocomplete="off"
                    >
                    @if(request('q') || request('menu_id') || request('grup'))
                        <a href="{{ route('permissions.index') }}" class="btn btn-outline-secondary btn-reset-filter" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </x-slot:headerAction>

        <div class="table-responsive">
            <table class="table modern-tree-table align-middle mb-0" id="permissionTable">
                <thead>
                    <tr>
                        <th style="width: 65px; min-width: 65px;" class="text-center">NO</th>
                        <th class="text-center" style="min-width: 220px;">Kode Permission</th>
                        <th class="text-center" style="min-width: 200px;">Menu Navigasi Terkait</th>
                        <th class="text-center" style="min-width: 260px;">Deskripsi Hak Akses</th>
                        <th class="text-center" style="min-width: 220px;">Role Terhubung</th>
                        <th style="width: 120px; min-width: 120px;" class="text-center col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($permissions as $perm)
                        <tr class="permission-row">
                            <td class="text-center">
                                <span class="order-pill order-parent">{{ $loop->iteration + ($permissions->firstItem() - 1) }}</span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="perm-icon-box me-3">
                                        <i class="bi bi-key"></i>
                                    </div>
                                    <code class="perm-code-chip">{{ $perm->nama_permission }}</code>
                                </div>
                            </td>
                            <td class="text-center">
                                <div class="d-inline-flex flex-column align-items-center">
                                    <span class="badge bg-slate-100 text-slate-800 border px-2.5 py-1.5 fw-semibold group-pill">
                                        <i class="bi {{ $perm->menu?->icon ?? 'bi-link-45deg' }} me-1 text-primary"></i>
                                        {{ $perm->menu?->nama_menu ?? $perm->grup }}
                                    </span>
                                    @if($perm->menu && $perm->menu->parent)
                                        <span class="text-muted mt-0.5" style="font-size: 10px;">{{ $perm->menu->parent->nama_menu }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="text-slate-700 small">{{ $perm->deskripsi ?: '—' }}</span>
                            </td>
                            <td class="text-center">
                                <div class="role-badge-list justify-content-center">
                                    @forelse($perm->roles as $role)
                                        @php
                                            $roleBadgeType = match($role->nama_role) {
                                                'Owner' => 'purple',
                                                'Admin Pusat' => 'primary',
                                                'Karyawan Cabang' => 'info',
                                                default => 'neutral',
                                            };
                                        @endphp
                                        <x-badge :type="$roleBadgeType">
                                            {{ $role->nama_role }}
                                        </x-badge>
                                    @empty
                                        <span class="text-muted small fst-italic">Belum Ditugaskan</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="text-center col-aksi">
                                @can('permission.manage')
                                <div class="action-btn-group">
                                    <a href="{{ route('permissions.edit', $perm->id) }}"
                                       class="action-btn-pill action-edit"
                                       title="Edit Hak Akses">
                                        <i class="bi bi-pencil-fill"></i>
                                    </a>
                                    <button type="button"
                                            class="action-btn-pill action-delete"
                                            title="Hapus Hak Akses"
                                            onclick="confirmDelete('{{ route('permissions.destroy', $perm->id) }}', 'Permission: {{ $perm->nama_permission }}')">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </div>
                                @else
                                <span class="text-muted small fst-italic">—</span>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted small">
                                <i class="bi bi-key fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                Tidak ditemukan data permission yang sesuai kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-slot:footer>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted" style="font-size: 11.5px;">
                    Menampilkan <strong>{{ $permissions->firstItem() ?? 0 }}</strong> - <strong>{{ $permissions->lastItem() ?? 0 }}</strong> dari <strong>{{ $permissions->total() }}</strong> hak akses (Total keseluruhan: <strong>{{ $totalCount }}</strong>)
                </div>
                <div class="permission-pagination-wrapper pagination-wrapper">
                    @if($permissions->hasPages())
                        {{ $permissions->links() }}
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

<style>
    /* ========================================================
       TOMBOL UTAMA: ULTRA-MODERN GRADIENT BUTTON
       ======================================================== */
    .btn-primary-gradient {
        background: linear-gradient(135deg, #1E40AF 0%, #2563EB 55%, #06B6D4 100%);
        color: #FFFFFF;
        border: none;
        border-radius: 9px;
        padding: 7px 16px;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.32);
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        cursor: pointer;
    }
    .btn-primary-gradient:hover {
        color: #FFFFFF;
        transform: translateY(-1.5px);
        box-shadow: 0 6px 20px rgba(37, 99, 235, 0.42);
        filter: brightness(1.06);
    }
    .btn-primary-gradient:active {
        transform: translateY(0);
    }



    /* ========================================================
       HEADER TABEL: DEEP NAVY (SENADA DENGAN SIDEBAR #172B4D)
       ======================================================== */
    .modern-tree-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .modern-tree-table thead th {
        background: #172B4D !important;
        background-color: #172B4D !important;
        color: #FFFFFF !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.8px !important;
        padding: 12px 14px !important;
        border: none !important;
        border-bottom: 2.5px solid #2563EB !important;
        border-right: 1px solid rgba(255, 255, 255, 0.12) !important;
        box-shadow: none !important;
        text-align: center !important;
        vertical-align: middle !important;
    }
    .modern-tree-table thead th:first-child {
        padding-left: 18px !important;
    }
    .modern-tree-table thead th:last-child {
        padding-right: 18px !important;
        border-right: none !important;
    }

    /* ========================================================
       BARIS TABEL: GRID BORDER & KONTRASTING HIERARCHY
       ======================================================== */
    .modern-tree-table tbody td {
        padding: 12px 14px;
        border-bottom: 1px solid #E2E8F0;
        border-right: 1px solid #EDF2F7;
        font-size: 12.5px;
        vertical-align: middle;
    }
    .modern-tree-table tbody td:first-child {
        padding-left: 18px;
    }
    .modern-tree-table tbody td:last-child {
        padding-right: 18px;
        border-right: none;
    }
    .modern-tree-table tbody tr:last-child td {
        border-bottom: none;
    }

    .permission-row {
        background-color: #FFFFFF;
        border-left: 3.5px solid #2563EB;
        transition: background-color 0.15s ease;
    }
    .permission-row:hover {
        background-color: #F8FAFC;
    }

    /* Permission Chips & Icons */
    .perm-code-chip {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 11.5px;
        font-weight: 700;
        color: #1D4ED8;
        background: #EFF6FF;
        border: 1px solid #DBEAFE;
        padding: 2.5px 8.5px;
        border-radius: 6px;
        word-break: break-all;
    }
    .perm-icon-box {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: linear-gradient(135deg, #1E293B 0%, #334155 100%);
        color: #FFFFFF;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
        margin-right: 14px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
    }
    .group-pill {
        font-size: 11px !important;
        border-color: #E2E8F0 !important;
    }
    .role-badge-list {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        align-items: center;
    }

    /* Order Pills */
    .order-pill {
        display: inline-block;
        padding: 2.5px 8px;
        border-radius: 6px;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.2px;
    }
    .order-parent {
        background: #0F172A;
        color: #FFFFFF;
    }

    /* ========================================================
       FREEZE (STICKY) KOLOM AKSI DENGAN SHADOW
       ======================================================== */
    .modern-tree-table th.col-aksi {
        position: sticky;
        right: 0;
        z-index: 5;
        background: #172B4D !important;
        background-color: #172B4D !important;
        box-shadow: -5px 0 12px rgba(0, 0, 0, 0.22);
        border-left: 1px solid rgba(255, 255, 255, 0.15) !important;
    }
    .modern-tree-table td.col-aksi {
        position: sticky;
        right: 0;
        z-index: 4;
        box-shadow: -5px 0 10px rgba(0, 0, 0, 0.05);
        border-left: 1px solid #E2E8F0;
        background-color: #FFFFFF !important;
    }
    .permission-row:hover td.col-aksi {
        background-color: #F8FAFC !important;
    }

    /* ========================================================
       ACTION BUTTONS: MODERN PILLS WITH HOVER GLOW
       ======================================================== */
    .action-btn-group {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .action-btn-pill {
        width: 29px;
        height: 29px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        text-decoration: none;
        cursor: pointer;
        border: 1px solid transparent;
    }
    .action-edit {
        background: #EFF6FF;
        color: #1D4ED8;
        border-color: #BFDBFE;
    }
    .action-edit:hover {
        background: #2563EB;
        color: #FFFFFF;
        border-color: #2563EB;
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
        transform: translateY(-1.5px);
    }
    .action-delete {
        background: #FFF1F2;
        color: #BE123C;
        border-color: #FECDD3;
    }
    .action-delete:hover {
        background: #E11D48;
        color: #FFFFFF;
        border-color: #E11D48;
        box-shadow: 0 4px 10px rgba(225, 29, 72, 0.3);
        transform: translateY(-1.5px);
    }

    /* ========================================================
       MODERN PAGINATION STYLES
       ======================================================== */
    .permission-pagination-wrapper .pagination {
        margin-bottom: 0;
        gap: 3px;
        align-items: center;
    }
    .permission-pagination-wrapper .page-item .page-link {
        font-size: 11.5px;
        padding: 4px 10px;
        border-radius: 6px;
        color: #334155;
        border: 1px solid #CBD5E1;
        background: #FFFFFF;
        transition: all 0.15s ease;
        line-height: 1.4;
    }
    .permission-pagination-wrapper .page-item .page-link:hover {
        background: #EFF6FF;
        color: #2563EB;
        border-color: #93C5FD;
    }
    .permission-pagination-wrapper .page-item.active .page-link {
        background: #172B4D !important;
        border-color: #172B4D !important;
        color: #FFFFFF !important;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(23, 43, 77, 0.25);
    }
    .permission-pagination-wrapper .page-item.disabled .page-link {
        color: #94A3B8;
        background: #F8FAFC;
        border-color: #E2E8F0;
    }
</style>

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#filterMenuSelect').select2({
            placeholder: '-- Semua Menu / Modul --',
            allowClear: true,
            width: '100%'
        }).on('select2:select select2:unselect', function() {
            $(this).closest('form').submit();
        });
    });
</script>
@endpush
@endsection
