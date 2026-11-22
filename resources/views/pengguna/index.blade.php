@extends('layouts.app')

@section('title', 'Manajemen Pengguna | Wijaya Inventory')
@section('topbar_title', 'Manajemen Pengguna & Karyawan')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* Wrapper & General */
    .pengguna-index-wrapper {
        width: 100%;
    }

    /* Buttons */
    .btn-primary-gradient {
        background: linear-gradient(135deg, #172B4D 0%, #2563EB 100%);
        color: #FFFFFF;
        border: none;
        border-radius: 8px;
        padding: 7px 18px;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        box-shadow: 0 3px 10px rgba(37, 99, 235, 0.28);
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .btn-primary-gradient:hover {
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow: 0 5px 14px rgba(37, 99, 235, 0.38);
        filter: brightness(1.08);
    }

    /* Header Action Toolbar - Side-by-Side */
    .pengguna-toolbar-form {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: nowrap;
    }
    .filter-role-container {
        width: 175px;
        flex-shrink: 0;
    }
    .filter-cabang-container {
        width: 185px;
        flex-shrink: 0;
    }

    /* Select2 Compact Toolbar Styling */
    .filter-role-container .select2-container--default .select2-selection--single,
    .filter-cabang-container .select2-container--default .select2-selection--single {
        height: 34px !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        background-color: #FFFFFF !important;
        display: flex;
        align-items: center;
        padding: 0 10px !important;
        transition: all 0.15s ease-in-out;
    }
    .filter-role-container .select2-container--default .select2-selection--single .select2-selection__rendered,
    .filter-cabang-container .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #1E293B !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
        line-height: 32px !important;
        padding-left: 0 !important;
    }
    .filter-role-container .select2-container--default .select2-selection--single .select2-selection__placeholder,
    .filter-cabang-container .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #64748B !important;
        font-size: 11.5px !important;
    }
    .filter-role-container .select2-container--default .select2-selection--single .select2-selection__arrow,
    .filter-cabang-container .select2-container--default .select2-selection--single .select2-selection__arrow {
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

    /* ========================================================
       HEADER TABEL: DEEP NAVY (SENADA DENGAN SIDEBAR #172B4D)
       ======================================================== */
    .modern-user-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .modern-user-table thead th {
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
    .modern-user-table thead th:first-child {
        border-top-left-radius: 8px;
    }
    .modern-user-table thead th:last-child {
        border-top-right-radius: 8px;
        border-right: none !important;
    }

    /* Body Rows & Cells */
    .modern-user-table tbody tr {
        background: #FFFFFF;
        transition: background-color 0.15s ease;
    }
    .modern-user-table tbody td {
        padding: 10px 14px;
        font-size: 12px;
        color: #1E293B;
        border-top: none;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .modern-user-table tbody td:first-child {
        border-left: 1px solid #EDF2F7;
    }
    .modern-user-table tbody td:last-child {
        border-right: 1px solid #EDF2F7;
    }
    .modern-user-table tbody tr:hover td {
        background-color: #F8FAFC !important;
    }

    /* Sticky Frozen Action Column */
    .modern-user-table th.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 10;
        background: #172B4D !important;
        border-right: none !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.12);
    }
    .modern-user-table td.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 5;
        background: #FFFFFF;
        border-right: 1px solid #EDF2F7 !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.04);
    }
    .modern-user-table tr:hover td.col-aksi {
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

    /* Penempatan Cabang Badge */
    .badge-cabang-pusat {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #EFF6FF !important;
        color: #1D4ED8 !important;
        border: 1px solid #BFDBFE !important;
        font-size: 11px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 6px;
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
        padding: 4px 10px;
        border-radius: 6px;
    }
    .badge-gender {
        background: #F1F5F9 !important;
        color: #475569 !important;
        border: 1px solid #CBD5E1 !important;
        font-size: 10px;
        font-weight: 600;
        padding: 2px 6px;
        border-radius: 4px;
        display: inline-block;
    }
    .user-name-title {
        font-size: 12.5px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.2;
    }
    .employee-chip {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 10.5px;
        font-weight: 600;
        background: #F1F5F9;
        color: #475569;
        border: 1px solid #E2E8F0;
        padding: 1px 6px;
        border-radius: 4px;
        display: inline-block;
    }

    /* Action Buttons */
    .action-btn-group {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .action-btn-pill {
        width: 28px;
        height: 28px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11.5px;
        border: 1px solid transparent;
        text-decoration: none;
        transition: all 0.15s ease;
        background: none;
        cursor: pointer;
    }
    .action-edit {
        background: #EFF6FF;
        color: #2563EB;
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
        background: #F8FAFC;
        color: #94A3B8;
        border-color: #E2E8F0;
        cursor: not-allowed;
    }

    /* Pagination */
    .pengguna-pagination-wrapper .pagination {
        margin-bottom: 0;
        gap: 3px;
        align-items: center;
    }
    .pengguna-pagination-wrapper .page-item .page-link {
        font-size: 11.5px;
        padding: 4px 10px;
        border-radius: 6px;
        color: #334155;
        border: 1px solid #CBD5E1;
        background: #FFFFFF;
        transition: all 0.15s ease;
        line-height: 1.4;
    }
    .pengguna-pagination-wrapper .page-item .page-link:hover {
        background: #EFF6FF;
        color: #2563EB;
        border-color: #93C5FD;
    }
    .pengguna-pagination-wrapper .page-item.active .page-link {
        background: #172B4D !important;
        border-color: #172B4D !important;
        color: #FFFFFF !important;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(23, 43, 77, 0.25);
    }
    .pengguna-pagination-wrapper .page-item.disabled .page-link {
        color: #94A3B8;
        background: #F8FAFC;
        border-color: #E2E8F0;
    }
</style>
@endpush

@section('content')
<div class="pengguna-index-wrapper">

    <!-- PAGE HEADER REUSABLE (CARD STYLE) -->
    <x-page-header
        title="Manajemen Pengguna"
        subtitle="Kelola akun pengguna, wewenang peran hak akses, dan penugasan cabang operasional karyawan."
        icon="bi-people-fill"
        category="Pengaturan Sistem"
    >
        @can('pengguna.create')
            <a href="{{ route('pengguna.create') }}" class="btn-primary-gradient">
                <i class="bi bi-person-plus-fill fs-6"></i>
                <span>Tambah Pengguna Baru</span>
            </a>
        @endcan
    </x-page-header>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Daftar Akun Pengguna"
        subtitle="Seluruh akun pengguna terdaftar beserta informasi wewenang peran dan cabang operasional."
        icon="bi-person-badge-fill"
        :badge="$totalCount . ' Pengguna'"
        noPadding="true"
    >
        <x-slot:headerAction>
            <form method="GET" action="{{ route('pengguna.index') }}" class="pengguna-toolbar-form">
                <!-- Dropdown Filter Role (Select2) -->
                <div class="filter-role-container">
                    <select name="role_id" id="filterRoleSelect" class="form-select form-select-sm">
                        <option value="">-- Semua Peran --</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" {{ request('role_id') == $role->id ? 'selected' : '' }}>
                                {{ $role->nama_role }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Dropdown Filter Cabang (Select2) -->
                <div class="filter-cabang-container">
                    <select name="cabang_id" id="filterCabangSelect" class="form-select form-select-sm">
                        <option value="">-- Semua Cabang --</option>
                        @foreach($cabangs as $cabang)
                            <option value="{{ $cabang->id }}" {{ request('cabang_id') == $cabang->id ? 'selected' : '' }}>
                                {{ $cabang->nama_cabang }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Search Input Box (Sejajar ke Samping) -->
                <div class="input-group input-group-sm search-input-box {{ (request('search') || request('q') || request('role_id') || request('cabang_id')) ? 'has-reset-btn' : '' }}">
                    <span class="input-group-text search-icon-prepend">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="search"
                        class="form-control search-field"
                        placeholder="Cari nama, email, no..."
                        value="{{ request('search') ?: request('q') }}"
                        autocomplete="off"
                    >
                    @if(request('search') || request('q') || request('role_id') || request('cabang_id'))
                        <a href="{{ route('pengguna.index') }}" class="btn btn-outline-secondary btn-reset-filter" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </x-slot:headerAction>

        <div class="table-responsive">
            <table class="table modern-user-table align-middle mb-0" id="penggunaTable">
                <thead>
                    <tr>
                        <th style="width: 65px; min-width: 65px;" class="text-center">NO</th>
                        <th class="text-center" style="min-width: 240px;">Pengguna / Karyawan</th>
                        <th class="text-center" style="min-width: 220px;">Kontak  Email</th>
                        <th class="text-center" style="min-width: 170px;">Peran (Role)</th>
                        <th class="text-center" style="min-width: 190px;">Penempatan Cabang</th>
                        @canany(['pengguna.edit', 'pengguna.delete'])
                        <th style="width: 120px; min-width: 120px;" class="text-center col-aksi">Aksi</th>
                        @endcanany
                    </tr>
                </thead>
                <tbody>
                    @forelse($penggunas as $user)
                        @php
                            $roleBadgeType = match($user->role?->nama_role) {
                                'Owner' => 'purple',
                                'Admin Pusat' => 'primary',
                                'Karyawan Cabang' => 'info',
                                default => 'neutral',
                            };
                        @endphp
                        <tr class="user-row">
                            <td class="text-center">
                                <span class="order-pill">{{ $penggunas->firstItem() + $loop->index }}</span>
                            </td>
                            <td>
                                <div>
                                    <div class="user-name-title mb-1">{{ $user->name }}</div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        @if($user->no_karyawan)
                                            <span class="employee-chip">{{ $user->no_karyawan }}</span>
                                        @endif
                                        <span class="badge-gender">
                                            {{ $user->jenis_kelamin === 'L' ? 'Laki-laki' : ($user->jenis_kelamin === 'P' ? 'Perempuan' : '—') }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex flex-column gap-1.5">
                                    <div class="small text-slate-800 fw-semibold d-flex align-items-center">
                                        <i class="bi bi-envelope-at text-muted me-2"></i>
                                        <span>{{ $user->email }}</span>
                                    </div>
                                    @if($user->no_hp)
                                        <div class="text-muted small d-flex align-items-center" style="font-size: 11px;">
                                            <i class="bi bi-telephone text-muted me-2"></i>
                                            <span>{{ $user->no_hp }}</span>
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td class="text-center">
                                <x-badge :type="$roleBadgeType">
                                    {{ $user->role?->nama_role ?? 'Tanpa Role' }}
                                </x-badge>
                            </td>
                            <td class="text-center">
                                @if($user->cabang)
                                    <span class="badge-cabang-daerah">
                                        <i class="bi bi-shop"></i>
                                        <span>{{ $user->cabang->nama_cabang }}</span>
                                    </span>
                                @else
                                    <span class="badge-cabang-pusat">
                                        <i class="bi bi-building"></i>
                                        <span>Kantor Pusat</span>
                                    </span>
                                @endif
                            </td>
                            @canany(['pengguna.edit', 'pengguna.delete'])
                            <td class="text-center col-aksi">
                                <div class="action-btn-group">
                                    @can('pengguna.edit')
                                    <a href="{{ route('pengguna.edit', $user->id) }}"
                                       class="action-btn-pill action-edit"
                                       title="Edit Data Pengguna">
                                        <i class="bi bi-pencil-fill"></i>
                                    </a>
                                    @endcan

                                    @can('pengguna.delete')
                                    @if(auth()->id() !== $user->id)
                                        <button type="button"
                                                class="action-btn-pill action-delete"
                                                title="Hapus Pengguna"
                                                onclick="confirmDelete('{{ route('pengguna.destroy', $user->id) }}', 'Pengguna: {{ $user->name }}')">
                                            <i class="bi bi-trash3-fill"></i>
                                        </button>
                                    @else
                                        <span class="action-btn-pill action-locked" title="Akun Anda Sendiri (Terkunci)">
                                            <i class="bi bi-lock-fill"></i>
                                        </span>
                                    @endif
                                    @endcan
                                </div>
                            </td>
                            @endcanany
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted small">
                                <i class="bi bi-people fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                Tidak ditemukan data pengguna yang cocok dengan kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-slot:footer>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted" style="font-size: 11.5px;">
                    Menampilkan <strong>{{ $penggunas->firstItem() ?? 0 }}</strong> - <strong>{{ $penggunas->lastItem() ?? 0 }}</strong> dari <strong>{{ $penggunas->total() }}</strong> akun pengguna
                </div>
                <div class="pengguna-pagination-wrapper pagination-wrapper">
                    @if($penggunas->hasPages())
                        {{ $penggunas->links() }}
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

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#filterRoleSelect').select2({
            placeholder: '-- Semua Peran --',
            allowClear: true,
            width: '100%'
        }).on('select2:select select2:unselect', function() {
            $(this).closest('form').submit();
        });

        $('#filterCabangSelect').select2({
            placeholder: '-- Semua Cabang --',
            allowClear: true,
            width: '100%'
        }).on('select2:select select2:unselect', function() {
            $(this).closest('form').submit();
        });
    });
</script>
@endpush
@endsection
