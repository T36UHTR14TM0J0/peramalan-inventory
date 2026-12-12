@extends('layouts.app')

@section('title', 'Data Master Voucher | Wijaya Inventory')
@section('topbar_title', 'Master Data Voucher & Tarif')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* Toolbar Filter Select2 & Search */
    .voucher-toolbar-form {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: nowrap;
    }
    .filter-provider-container {
        width: 190px;
        flex-shrink: 0;
    }
    .filter-provider-container .select2-container--default .select2-selection--single {
        height: 34px !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        background-color: #FFFFFF !important;
        display: flex;
        align-items: center;
        padding: 0 10px !important;
        transition: all 0.15s ease-in-out;
    }
    .filter-provider-container .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #1E293B !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
        line-height: 32px !important;
        padding-left: 0 !important;
    }
    .filter-provider-container .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #64748B !important;
        font-size: 11.5px !important;
    }
    .filter-provider-container .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 32px !important;
        right: 8px !important;
    }
    .filter-provider-container .select2-container--default.select2-container--open .select2-selection--single,
    .filter-provider-container .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #3B82F6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15) !important;
        outline: none;
    }
    .search-input-box {
        width: 220px;
        flex-shrink: 0;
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

    /* Header Tabel Deep Navy (#172B4D) */
    .modern-voucher-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .modern-voucher-table thead th {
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
    .modern-voucher-table thead th:first-child {
        border-top-left-radius: 8px;
    }
    .modern-voucher-table thead th:last-child {
        border-top-right-radius: 8px;
        border-right: none !important;
    }
    .modern-voucher-table tbody tr {
        background: #FFFFFF;
        transition: background-color 0.15s ease;
    }
    .modern-voucher-table tbody td {
        padding: 10px 14px;
        font-size: 12px;
        color: #1E293B;
        border-top: none;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .modern-voucher-table tbody td:first-child {
        border-left: 1px solid #EDF2F7;
    }
    .modern-voucher-table tbody td:last-child {
        border-right: 1px solid #EDF2F7;
    }
    .modern-voucher-table tbody tr:hover td {
        background-color: #F8FAFC !important;
    }

    /* Sticky Frozen Action Column */
    .modern-voucher-table th.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 10;
        background: #172B4D !important;
        border-right: none !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.12);
    }
    .modern-voucher-table td.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 5;
        background: #FFFFFF;
        border-right: 1px solid #EDF2F7 !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.04);
    }
    .modern-voucher-table tr:hover td.col-aksi {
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
    .badge-provider {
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
    .badge-jenis {
        display: inline-flex;
        align-items: center;
        background: #FAF5FF;
        color: #7E22CE;
        border: 1px solid #E9D5FF;
        font-size: 11px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 6px;
        white-space: nowrap;
    }
    .margin-badge {
        font-size: 11px;
        font-weight: 700;
        color: #047857;
        background: #ECFDF5;
        border: 1px solid #A7F3D0;
        padding: 2px 6px;
        border-radius: 5px;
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

    /* Pagination */
    .voucher-pagination-wrapper .pagination {
        margin-bottom: 0;
        gap: 3px;
        align-items: center;
    }
    .voucher-pagination-wrapper .page-item .page-link {
        font-size: 11.5px;
        padding: 4px 10px;
        border-radius: 6px;
        color: #334155;
        border: 1px solid #CBD5E1;
        background: #FFFFFF;
        transition: all 0.15s ease;
        line-height: 1.4;
    }
    .voucher-pagination-wrapper .page-item .page-link:hover {
        background: #EFF6FF;
        color: #2563EB;
        border-color: #93C5FD;
    }
    .voucher-pagination-wrapper .page-item.active .page-link {
        background: #172B4D !important;
        border-color: #172B4D !important;
        color: #FFFFFF !important;
        font-weight: 700;
        box-shadow: 0 2px 6px rgba(23, 43, 77, 0.25);
    }
    .voucher-pagination-wrapper .page-item.disabled .page-link {
        color: #94A3B8;
        background: #F8FAFC;
        border-color: #E2E8F0;
    }
</style>
@endpush

@section('content')
<div class="vouchers-index-wrapper">

    <!-- PAGE HEADER REUSABLE (CARD STYLE) -->
    <x-page-header
        title="Data Master Voucher"
        subtitle="Kelola katalog master voucher, jenis provider, harga modal, dan harga jual produk."
        icon="bi-ticket-perforated-fill"
        category="Master Data"
    >
        <div class="d-flex align-items-center gap-2">
            @if(auth()->user()?->hasRole('Admin Pusat'))
                <a href="{{ route('provider.index') }}" class="btn-kelola-provider">
                    <i class="bi bi-broadcast"></i>
                    <span>Kelola Provider</span>
                </a>
                <a href="{{ route('jenis-voucher.index') }}" class="btn-kelola-jenis">
                    <i class="bi bi-tags-fill"></i>
                    <span>Kelola Jenis Voucher</span>
                </a>
            @endif
            @if(auth()->user()?->hasRole('Admin Pusat'))
                <a href="{{ route('voucher.create') }}" class="btn-primary-gradient">
                    <i class="bi bi-plus-circle-fill fs-6"></i>
                    <span>Tambah Voucher Baru</span>
                </a>
            @endif
        </div>
    </x-page-header>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Daftar Katalog Voucher"
        subtitle="Seluruh produk voucher telekomunikasi aktif beserta referensi tarif harga modal dan harga jual."
        icon="bi-collection-fill"
        :badge="$totalCount . ' Voucher'"
        noPadding="true"
    >
        <x-slot:headerAction>
            <form method="GET" action="{{ route('voucher.index') }}" class="voucher-toolbar-form">
                <!-- Dropdown Filter Provider (Select2) -->
                <div class="filter-provider-container">
                    <select name="provider_id" id="filterProviderSelect" class="form-select form-select-sm">
                        <option value="">-- Semua Provider --</option>
                        @foreach($providers as $prov)
                            <option value="{{ $prov->id }}" {{ request('provider_id') == $prov->id ? 'selected' : '' }}>
                                {{ $prov->nama_provider }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Search Input Box -->
                <div class="input-group input-group-sm search-input-box {{ (request('search') || request('provider_id')) ? 'has-reset-btn' : '' }}">
                    <span class="input-group-text search-icon-prepend">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="search"
                        class="form-control search-field"
                        placeholder="Cari voucher, operator..."
                        value="{{ request('search') }}"
                        autocomplete="off"
                    >
                    @if(request('search') || request('provider_id'))
                        <a href="{{ route('voucher.index') }}" class="btn btn-outline-secondary btn-reset-filter" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </x-slot:headerAction>

        <div class="table-responsive">
            <table class="table modern-voucher-table align-middle mb-0" id="voucherTable">
                <thead>
                    <tr>
                        <th style="width: 60px; min-width: 60px;" class="text-center">NO</th>
                        <th class="text-start" style="min-width: 220px;">Nama Voucher</th>
                        <th class="text-center" style="width: 140px; min-width: 140px;">Provider</th>
                        <th class="text-center" style="min-width: 170px;">Kategori  Masa Aktif</th>
                        <th class="text-end" style="width: 130px; min-width: 130px;">Harga Modal</th>
                        <th class="text-end" style="width: 130px; min-width: 130px;">Harga Jual</th>
                        <th class="text-end" style="width: 130px; min-width: 130px;">Margin Laba</th>
                        @if(auth()->user()?->hasRole('Admin Pusat'))
                            <th style="width: 100px; min-width: 100px;" class="text-center col-aksi">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($vouchers as $voucher)
                        <tr class="voucher-row">
                            <td class="text-center">
                                <span class="order-pill">{{ $vouchers->firstItem() + $loop->index }}</span>
                            </td>
                            <td>
                                <div class="fw-bold text-slate-900 mb-0.5" style="font-size: 12.5px;">{{ $voucher->nama_voucher }}</div>
                                @if($voucher->keterangan)
                                    <div class="text-muted small" style="font-size: 11px;">{{ $voucher->keterangan }}</div>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge-provider">
                                    <i class="bi bi-broadcast"></i>
                                    <span>{{ $voucher->nama_provider }}</span>
                                </span>
                            </td>
                            <td class="text-center">
                                @if($voucher->jenisVoucher)
                                    <div>
                                        <span class="badge-jenis">{{ $voucher->jenisVoucher->nama_jenis }}</span>
                                    </div>
                                    @if($voucher->jenisVoucher->masa_aktif)
                                        <small class="text-muted d-block mt-0.5" style="font-size: 10.5px;">
                                            <i class="bi bi-clock-history me-1"></i>{{ $voucher->jenisVoucher->masa_aktif }} Hari
                                        </small>
                                    @endif
                                @else
                                    <span class="text-muted small">â€”</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold text-secondary">
                                Rp {{ number_format($voucher->harga_modal, 0, ',', '.') }}
                            </td>
                            <td class="text-end fw-bold text-slate-900">
                                Rp {{ number_format($voucher->harga_jual, 0, ',', '.') }}
                            </td>
                            <td class="text-end">
                                <span class="margin-badge">
                                    + Rp {{ number_format($voucher->harga_jual - $voucher->harga_modal, 0, ',', '.') }}
                                </span>
                            </td>
                            @if(auth()->user()?->hasRole('Admin Pusat'))
                                <td class="text-center col-aksi">
                                    <div class="action-btn-group">
                                        @if(auth()->user()?->hasRole('Admin Pusat'))
                                            <a href="{{ route('voucher.edit', $voucher->id) }}"
                                               class="action-btn-pill action-edit"
                                               title="Edit Voucher">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>
                                        @endif
                                        @if(auth()->user()?->hasRole('Admin Pusat'))
                                            <button type="button"
                                                    class="action-btn-pill action-delete"
                                                    title="Hapus Voucher"
                                                    onclick="confirmDelete('{{ route('voucher.destroy', $voucher->id) }}', 'Voucher: {{ $voucher->nama_voucher }}')">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted small">
                                <i class="bi bi-ticket fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                Tidak ditemukan data voucher yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-slot:footer>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted" style="font-size: 11.5px;">
                    Menampilkan <strong>{{ $vouchers->firstItem() ?? 0 }}</strong> - <strong>{{ $vouchers->lastItem() ?? 0 }}</strong> dari <strong>{{ $vouchers->total() }}</strong> voucher
                </div>
                <div class="voucher-pagination-wrapper pagination-wrapper">
                    @if($vouchers->hasPages())
                        {{ $vouchers->links() }}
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
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#filterProviderSelect').select2({
            placeholder: '-- Semua Provider --',
            allowClear: true,
            width: '100%'
        }).on('select2:select select2:unselect', function() {
            $(this).closest('form').submit();
        });
    });
</script>
@endpush
