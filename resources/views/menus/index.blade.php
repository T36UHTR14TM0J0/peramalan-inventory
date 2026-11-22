@extends('layouts.app')

@section('title', 'Manajemen Menu Dinamis | Wijaya Inventory')
@section('topbar_title', 'Struktur Navigasi & Menu')

@section('content')
<div class="menus-index-wrapper">

    <!-- PAGE HEADER REUSABLE (LEGA & PRESISI) -->
    <x-page-header
        title="Manajemen Menu Dinamis"
        subtitle="Kelola hierarki navigasi sidebar, icon Bootstrap, target rute URL, dan matriks hak akses per role."
        icon="bi-menu-button-wide-fill"
        category="Pengaturan Sistem"
    >
        @can('menu.manage')
            <a href="{{ route('menus.create') }}" class="btn-primary-gradient">
                <i class="bi bi-plus-lg fs-6"></i>
                <span>Tambah Menu Baru</span>
            </a>
        @endcan
    </x-page-header>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Struktur Pohon Navigasi Sidebar"
        subtitle="Hierarki menu disusun bertingkat dengan pembedaan visual antara menu utama dan sub-menu."
        icon="bi-list-nested"
        :badge="$totalItemsCount . ' Item'"
        noPadding="true"
    >
        <x-slot:headerAction>
            <div class="d-flex align-items-center gap-2">
                <div class="input-group input-group-sm search-input-box">
                    <span class="input-group-text search-icon-prepend">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="menuSearchInput" class="form-control search-field" placeholder="Cari menu...">
                </div>
            </div>
        </x-slot:headerAction>

        <div class="table-responsive">
            <table class="table modern-tree-table align-middle mb-0" id="menuHierarchyTable">
                <thead>
                    <tr>
                        <th style="width: 65px; min-width: 65px;" class="text-center">NO</th>
                        <th class="text-center" style="min-width: 280px;">Menu  Icon</th>
                        <th class="text-center" style="min-width: 180px;">Target Rute</th>
                        <th class="text-center" style="min-width: 240px;">Hak Akses</th>
                        <th style="width: 110px; min-width: 110px;" class="text-center">Status</th>
                        <th style="width: 130px; min-width: 130px;" class="text-center col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($menus as $menu)
                        <!-- PARENT ROW -->
                        <tr class="tree-parent-row" data-name="{{ strtolower($menu->nama_menu) }}">
                            <td class="text-center">
                                <span class="order-pill order-parent">{{ $menu->urutan }}</span>
                            </td>
                            <td>
                                <div class="menu-title-wrapper d-flex align-items-center">
                                    <div class="menu-icon-box parent-icon me-3">
                                        <i class="bi {{ $menu->icon }}"></i>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="parent-menu-title">{{ $menu->nama_menu }}</span>
                                        @if($menu->children->isNotEmpty())
                                            <span class="badge sub-count-pill ms-1">
                                                {{ $menu->children->count() }} Sub
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                @if($menu->route_name)
                                    <code class="route-code-chip">{{ $menu->route_name }}</code>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="role-badge-list justify-content-center">
                                    @forelse($menu->roles as $role)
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
                                        <span class="text-muted small fst-italic">Semua Role</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="text-center">
                                @if($menu->is_active)
                                    <x-badge type="success" icon="bi-check-circle-fill">Aktif</x-badge>
                                @else
                                    <x-badge type="danger" icon="bi-dash-circle-fill">Nonaktif</x-badge>
                                @endif
                            </td>
                            <td class="text-center col-aksi">
                                @can('menu.manage')
                                <div class="action-btn-group">
                                    <a href="{{ route('menus.create', ['parent_id' => $menu->id]) }}"
                                       class="action-btn-pill action-add"
                                       title="Tambah Sub-menu">
                                        <i class="bi bi-plus-lg"></i>
                                    </a>
                                    <a href="{{ route('menus.edit', $menu->id) }}"
                                       class="action-btn-pill action-edit"
                                       title="Edit Menu">
                                        <i class="bi bi-pencil-fill"></i>
                                    </a>
                                    <button type="button"
                                            class="action-btn-pill action-delete"
                                            title="Hapus Menu"
                                            onclick="confirmDelete('{{ route('menus.destroy', $menu->id) }}', '{{ $menu->nama_menu }}')">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </div>
                                @else
                                <span class="text-muted small fst-italic">—</span>
                                @endcan
                            </td>
                        </tr>

                        <!-- CHILD ROWS (SUB-MENU) -->
                        @foreach($menu->children as $child)
                            <tr class="tree-child-row" data-name="{{ strtolower($child->nama_menu) }}">
                                <td class="text-center">
                                    <span class="order-pill order-child">• {{ $child->urutan }}</span>
                                </td>
                                <td>
                                    <div class="tree-child-indent d-flex align-items-center">
                                        <span class="tree-branch-line me-2">└─</span>
                                        <div class="menu-icon-box child-icon me-3">
                                            <i class="bi {{ $child->icon }}"></i>
                                        </div>
                                        <span class="child-menu-title">{{ $child->nama_menu }}</span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    @if($child->route_name)
                                        <code class="route-code-chip child-route">{{ $child->route_name }}</code>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="role-badge-list justify-content-center">
                                        @forelse($child->roles as $role)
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
                                            <span class="text-muted small fst-italic">Ikut Induk</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="text-center">
                                    @if($child->is_active)
                                        <x-badge type="success" icon="bi-check-circle-fill">Aktif</x-badge>
                                    @else
                                        <x-badge type="danger" icon="bi-dash-circle-fill">Nonaktif</x-badge>
                                    @endif
                                </td>
                                <td class="text-center col-aksi">
                                    @can('menu.manage')
                                    <div class="action-btn-group">
                                        <a href="{{ route('menus.edit', $child->id) }}"
                                           class="action-btn-pill action-edit"
                                           title="Edit Sub-menu">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        <button type="button"
                                                class="action-btn-pill action-delete"
                                                title="Hapus Sub-menu"
                                                onclick="confirmDelete('{{ route('menus.destroy', $child->id) }}', 'Sub-menu: {{ $child->nama_menu }}')">
                                            <i class="bi bi-trash3-fill"></i>
                                        </button>
                                    </div>
                                    @else
                                    <span class="text-muted small fst-italic">—</span>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted small">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                Belum ada struktur menu yang terkonfigurasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-slot:footer>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted" style="font-size: 11.5px;">
                    Menampilkan <strong>{{ $menus->firstItem() ?? 0 }}</strong> - <strong>{{ $menus->lastItem() ?? 0 }}</strong> dari <strong>{{ $menus->total() }}</strong> menu induk (Total <strong>{{ $totalItemsCount }}</strong> item keseluruhan)
                </div>
                <div class="menu-pagination-wrapper pagination-wrapper">
                    @if($menus->hasPages())
                        {{ $menus->links() }}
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

<!-- REUSABLE DELETE CONFIRMATION MODAL -->
<x-delete-modal
    id="deleteMenuModal"
    title="Hapus Menu Navigasi"
    message="Apakah Anda yakin ingin menghapus item menu ini? Jika menu utama memiliki sub-menu, seluruh sub-menunya juga akan ikut terhapus dari sidebar."
/>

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
       SEARCH BOX DI HEADER KARTU
       ======================================================== */
    .search-input-box {
        max-width: 220px;
    }
    .search-icon-prepend {
        background: #FFFFFF;
        border-color: #E2E8F0;
        color: #94A3B8;
        font-size: 12px;
        padding-left: 10px;
        padding-right: 6px;
    }
    .search-field {
        border-color: #E2E8F0;
        font-size: 12px;
        height: 33px;
        padding-left: 2px;
    }
    .search-field:focus {
        border-color: #2563EB;
        box-shadow: none;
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
    }
    .tree-parent-row td.col-aksi {
        background-color: #FFFFFF !important;
    }
    .tree-parent-row:hover td.col-aksi {
        background-color: #F8FAFC !important;
    }
    .tree-child-row td.col-aksi {
        background-color: #F8FAFC !important;
    }
    .tree-child-row:hover td.col-aksi {
        background-color: #EFF6FF !important;
    }

    /* Parent Row: Distinct Left Border & Clean Background */
    .tree-parent-row {
        background-color: #FFFFFF;
        border-left: 3.5px solid #2563EB;
        transition: background-color 0.15s ease;
    }
    .tree-parent-row:hover {
        background-color: #F8FAFC;
    }

    /* Child Row: Indented & Soft Background Tint */
    .tree-child-row {
        background-color: #F8FAFC;
        border-left: 3.5px solid #CBD5E1;
        transition: background-color 0.15s ease;
    }
    .tree-child-row:hover {
        background-color: #EFF6FF;
    }

    /* Menu Titles (Bersih & Elegan, Tanpa Clutter) */
    .parent-menu-title {
        font-size: 13px;
        font-weight: 700;
        color: #0F172A;
        letter-spacing: 0.1px;
    }
    .child-menu-title {
        font-size: 12.5px;
        font-weight: 600;
        color: #1E293B;
    }
    .sub-count-pill {
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
        font-size: 10px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 999px;
    }

    /* Icon Boxes */
    .menu-icon-box {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        flex-shrink: 0;
        margin-right: 14px;
    }
    .parent-icon {
        background: linear-gradient(135deg, #172B4D 0%, #203A63 100%);
        color: #FFFFFF;
        box-shadow: 0 3px 8px rgba(23, 43, 77, 0.22);
    }
    .child-icon {
        background: #FFFFFF;
        color: #2563EB;
        border: 1.5px solid #DBEAFE;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }

    /* Tree indentation connector */
    .tree-child-indent {
        display: flex;
        align-items: center;
        padding-left: 20px;
    }
    .tree-branch-line {
        color: #94A3B8;
        font-family: monospace;
        font-size: 13px;
        user-select: none;
        margin-right: 10px;
        display: inline-block;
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
    .order-child {
        background: #E2E8F0;
        color: #475569;
    }

    /* Route Code Chip */
    .route-code-chip {
        display: inline-block;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 11px;
        font-weight: 500;
        color: #0F172A;
        background: #F1F5F9;
        border: 1px solid #E2E8F0;
        padding: 2px 8px;
        border-radius: 6px;
        word-break: break-all;
    }
    .route-code-chip.child-route {
        background: #FFFFFF;
        border-color: #DBEAFE;
        color: #1D4ED8;
    }
    .header-folder-chip {
        display: inline-flex;
        align-items: center;
        font-size: 11px;
        color: #94A3B8;
        font-style: italic;
    }

    /* Role Badges Gap */
    .role-badge-list {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        align-items: center;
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
    .action-add {
        background: #ECFDF5;
        color: #047857;
        border-color: #A7F3D0;
    }
    .action-add:hover {
        background: #059669;
        color: #FFFFFF;
        border-color: #059669;
        box-shadow: 0 4px 10px rgba(5, 150, 105, 0.3);
        transform: translateY(-1.5px);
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
       MODERN PAGINATION STYLES (COMPACT PILLS)
       ======================================================== */
    .menu-pagination-wrapper .pagination {
        margin-bottom: 0;
        gap: 3px;
        align-items: center;
    }
    .menu-pagination-wrapper .page-item .page-link {
        font-size: 11.5px;
        padding: 4px 10px;
        border-radius: 6px;
        color: #334155;
        border: 1px solid #CBD5E1;
        background: #FFFFFF;
        transition: all 0.15s ease;
        line-height: 1.4;
    }
    .menu-pagination-wrapper .page-item .page-link:hover {
        background: #EFF6FF;
        color: #2563EB;
        border-color: #93C5FD;
    }
    .menu-pagination-wrapper .page-item.active .page-link {
        background: #172B4D !important;
        border-color: #172B4D !important;
        color: #FFFFFF !important;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(23, 43, 77, 0.25);
    }
    .menu-pagination-wrapper .page-item.disabled .page-link {
        color: #94A3B8;
        background: #F8FAFC;
        border-color: #E2E8F0;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('menuSearchInput');
        const rows = document.querySelectorAll('#menuHierarchyTable tbody tr');

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                const keyword = this.value.toLowerCase().trim();

                rows.forEach(row => {
                    const name = row.getAttribute('data-name') || '';
                    if (name.includes(keyword)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }
    });
</script>
@endsection
