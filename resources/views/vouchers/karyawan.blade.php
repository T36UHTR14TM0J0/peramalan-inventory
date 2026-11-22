@extends('layouts.app')

@section('title', 'Katalog Voucher Cabang | Wijaya Inventory')
@section('topbar_title', 'Katalog Daftar Voucher')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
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
    }
    .filter-provider-container .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #1E293B !important;
        font-size: 11.5px !important;
        font-weight: 600 !important;
        line-height: 32px !important;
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
    .modern-voucher-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .modern-voucher-table thead th {
        background: #172B4D !important;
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
    .modern-voucher-table thead th:first-child { border-top-left-radius: 8px; }
    .modern-voucher-table thead th:last-child { border-top-right-radius: 8px; border-right: none !important; }
    .modern-voucher-table tbody tr { background: #FFFFFF; transition: background-color 0.15s ease; }
    .modern-voucher-table tbody td {
        padding: 10px 14px;
        font-size: 12px;
        color: #1E293B;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .modern-voucher-table tbody td:first-child { border-left: 1px solid #EDF2F7; }
    .modern-voucher-table tbody tr:hover td { background-color: #F8FAFC !important; }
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
        background: #EFF6FF !important;
        color: #1D4ED8 !important;
        border: 1px solid #BFDBFE !important;
        font-size: 11px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 6px;
    }
</style>
@endpush

@section('content')
<div class="vouchers-karyawan-wrapper">

    <!-- PAGE HEADER -->
    <x-page-header
        title="Daftar Voucher"
        subtitle="Daftar tarif resmi voucher aktif untuk referensi transaksi kasir dan pengajuan stok cabang."
        icon="bi-ticket-perforated-fill"
        category="Katalog Operasional"
    >
        <span class="badge bg-white text-dark border px-3 py-2 fw-semibold shadow-xs" style="font-size: 12px;">
            <i class="bi bi-shop text-primary me-1.5"></i>{{ auth()->user()->cabang?->nama_cabang ?? 'Cabang' }}
        </span>
    </x-page-header>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Daftar Harga & Tarif Resmi"
        subtitle="Seluruh produk voucher aktif beserta referensi harga jual resmi untuk pelanggan."
        icon="bi-collection-fill"
        :badge="$totalCount . ' Voucher'"
        noPadding="true"
    >
        <x-slot:headerAction>
            <form method="GET" action="{{ route('voucher.index') }}" class="voucher-toolbar-form">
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

                <div class="input-group input-group-sm search-input-box {{ (request('search') || request('provider_id')) ? 'has-reset-btn' : '' }}">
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
                    @if(request('search') || request('provider_id'))
                        <a href="{{ route('voucher.index') }}" class="btn btn-outline-secondary" title="Reset filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </x-slot:headerAction>

        <div class="table-responsive">
            <table class="table modern-voucher-table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 60px;" class="text-center">NO</th>
                        <th class="text-start" style="min-width: 220px;">Nama Voucher</th>
                        <th class="text-center" style="width: 140px;">Provider</th>
                        <th class="text-center" style="min-width: 170px;">Kategori / Masa Aktif</th>
                        <th class="text-end" style="width: 160px;">Harga Jual Resmi</th>
                        <th class="text-start">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vouchers as $voucher)
                        <tr>
                            <td class="text-center">
                                <span class="order-pill">{{ $vouchers->firstItem() + $loop->index }}</span>
                            </td>
                            <td>
                                <div class="fw-bold text-slate-900" style="font-size: 12.5px;">{{ $voucher->nama_voucher }}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge-provider">
                                    <i class="bi bi-broadcast"></i>
                                    <span>{{ $voucher->nama_provider }}</span>
                                </span>
                            </td>
                            <td class="text-center">
                                @if($voucher->jenisVoucher)
                                    <div><span class="badge bg-light text-dark border">{{ $voucher->jenisVoucher->nama_jenis }}</span></div>
                                    @if($voucher->jenisVoucher->masa_aktif)
                                        <small class="text-muted" style="font-size: 10.5px;">{{ $voucher->jenisVoucher->masa_aktif }} Hari</small>
                                    @endif
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="text-end fw-bold text-primary fs-6">
                                Rp {{ number_format($voucher->harga_jual, 0, ',', '.') }}
                            </td>
                            <td class="text-secondary small">{{ $voucher->keterangan ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted small">
                                <i class="bi bi-ticket fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                Tidak ada data voucher yang ditemukan.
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
