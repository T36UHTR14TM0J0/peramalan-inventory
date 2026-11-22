@extends('layouts.app')

@section('title', 'Role & Hak Akses | Wijaya Inventory')
@section('topbar_title', 'Role & Otoritas Sistem')

@section('content')
<div class="roles-index-wrapper">

    <!-- PAGE HEADER REUSABLE (CARD STYLE) -->
    <x-page-header
        title="Role  Hak Akses"
        subtitle="Kelola kelompok peran pengguna, matriks hak akses modul, dan batasan wewenang sistem."
        icon="bi-shield-lock-fill"
        category="Pengaturan Sistem"
    >
        @can('role.manage')
            <a href="{{ route('roles.create') }}" class="btn-primary-gradient">
                <i class="bi bi-plus-lg fs-6"></i>
                <span>Tambah Role Baru</span>
            </a>
        @endcan
    </x-page-header>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Daftar Peran  Matriks Hak Akses"
        subtitle="Daftar peran pengguna sistem dengan pemisahan antara peran bawaan sistem dan peran kustom."
        icon="bi-shield-shaded"
        :badge="$roles->count() . ' Role'"
        noPadding="true"
    >
        <x-slot:headerAction>
            <div class="d-flex align-items-center gap-2">
                <div class="input-group input-group-sm search-input-box">
                    <span class="input-group-text search-icon-prepend">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="roleSearchInput" class="form-control search-field" placeholder="Cari role...">
                </div>
            </div>
        </x-slot:headerAction>

        <div class="table-responsive">
            <table class="table modern-tree-table align-middle mb-0" id="roleTable">
                <thead>
                    <tr>
                        <th style="width: 65px; min-width: 65px;" class="text-center">NO</th>
                        <th class="text-center" style="min-width: 240px;">Nama Peran (Role)</th>
                        <th class="text-center" style="min-width: 280px;">Deskripsi Otoritas</th>
                        <th class="text-center" style="min-width: 160px;">Jumlah Pengguna</th>
                        <th class="text-center" style="min-width: 160px;">Izin Aktif</th>
                        <th style="width: 120px; min-width: 120px;" class="text-center col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $role)
                        @php
                            $isSystemRole = in_array($role->nama_role, ['Owner', 'Admin Pusat', 'Karyawan Cabang']);
                            $roleMeta = match($role->nama_role) {
                                'Owner' => ['icon' => 'bi-pie-chart-fill', 'gradient' => 'linear-gradient(135deg, #7C3AED 0%, #A855F7 100%)', 'badge' => 'purple'],
                                'Admin Pusat' => ['icon' => 'bi-building-fill-gear', 'gradient' => 'linear-gradient(135deg, #172B4D 0%, #2563EB 100%)', 'badge' => 'primary'],
                                'Karyawan Cabang' => ['icon' => 'bi-shop', 'gradient' => 'linear-gradient(135deg, #0284C7 0%, #06B6D4 100%)', 'badge' => 'info'],
                                default => ['icon' => 'bi-person-badge', 'gradient' => 'linear-gradient(135deg, #475569 0%, #64748B 100%)', 'badge' => 'neutral'],
                            };
                        @endphp
                        <tr class="role-row" data-name="{{ strtolower($role->nama_role) }} {{ strtolower($role->deskripsi ?? '') }}">
                            <td class="text-center">
                                <span class="order-pill order-parent">{{ $loop->iteration }}</span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="role-icon-box me-3" style="background: {{ $roleMeta['gradient'] }};">
                                        <i class="bi {{ $roleMeta['icon'] }}"></i>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="role-title">{{ $role->nama_role }}</span>
                                        @if($isSystemRole)
                                            <x-badge type="purple">Sistem</x-badge>
                                        @else
                                            <x-badge type="neutral">Kustom</x-badge>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="text-slate-600 small">{{ $role->deskripsi ?: 'Tidak ada deskripsi khusus.' }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-slate-800 border px-2.5 py-1.5 fw-semibold role-metric-pill">
                                    <i class="bi bi-people me-1.5 text-primary"></i>{{ $role->users_count }} Pengguna
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1.5 fw-semibold role-metric-pill">
                                    <i class="bi bi-shield-check me-1.5"></i>{{ $role->permissions_count }} Izin
                                </span>
                            </td>
                            <td class="text-center col-aksi">
                                @can('role.manage')
                                <div class="action-btn-group">
                                    <a href="{{ route('roles.edit', $role->id) }}"
                                       class="action-btn-pill action-edit"
                                       title="Konfigurasi Hak Akses Role">
                                        <i class="bi bi-pencil-fill"></i>
                                    </a>

                                    @if(!$isSystemRole)
                                        <button type="button"
                                                class="action-btn-pill action-delete"
                                                title="Hapus Role Kustom"
                                                onclick="confirmDelete('{{ route('roles.destroy', $role->id) }}', 'Role: {{ $role->nama_role }}')">
                                            <i class="bi bi-trash3-fill"></i>
                                        </button>
                                    @else
                                        <span class="action-btn-pill action-locked" title="Role bawaan sistem terkunci dan tidak dapat dihapus">
                                            <i class="bi bi-lock-fill"></i>
                                        </span>
                                    @endif
                                </div>
                                @else
                                <span class="text-muted small fst-italic">—</span>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted small">
                                <i class="bi bi-shield-x fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                Belum ada peran yang terkonfigurasi pada sistem.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-slot:footer>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted" style="font-size: 11.5px;">
                    Total <strong>{{ $roles->count() }}</strong> peran (role) terdaftar pada matriks RBAC sistem.
                </div>
                <div class="text-muted small" style="font-size: 11px;">
                    <i class="bi bi-info-circle text-primary me-1"></i> Role sistem dilindungi untuk menjaga keandalan hak akses inti.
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

    .role-row {
        background-color: #FFFFFF;
        border-left: 3.5px solid #2563EB;
        transition: background-color 0.15s ease;
    }
    .role-row:hover {
        background-color: #F8FAFC;
    }

    /* Role Title & Icon */
    .role-title {
        font-size: 13px;
        font-weight: 700;
        color: #0F172A;
        letter-spacing: 0.1px;
    }
    .role-icon-box {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        color: #FFFFFF;
        flex-shrink: 0;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
    }
    .role-metric-pill {
        font-size: 11px !important;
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
    .role-row:hover td.col-aksi {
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
    .action-locked {
        background: #F1F5F9;
        color: #94A3B8;
        border-color: #E2E8F0;
        cursor: not-allowed;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('roleSearchInput');
        const rows = document.querySelectorAll('#roleTable tbody tr.role-row');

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
