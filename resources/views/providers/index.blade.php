@extends('layouts.app')

@section('title', 'Master Jenis Provider | Wijaya Inventory')
@section('topbar_title', 'Master Provider & Operator Seluler')

@push('styles')
<style>
    .search-input-box {
        width: 240px;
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
    .modern-provider-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .modern-provider-table thead th {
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
    .modern-provider-table thead th:first-child { border-top-left-radius: 8px; }
    .modern-provider-table thead th:last-child { border-top-right-radius: 8px; border-right: none !important; }
    .modern-provider-table tbody tr { background: #FFFFFF; transition: background-color 0.15s ease; }
    .modern-provider-table tbody td {
        padding: 10px 14px;
        font-size: 12px;
        color: #1E293B;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .modern-provider-table tbody td:first-child { border-left: 1px solid #EDF2F7; }
    .modern-provider-table tbody tr:hover td { background-color: #F8FAFC !important; }

    /* Sticky Frozen Action Column */
    .modern-provider-table th.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 10;
        background: #172B4D !important;
        border-right: none !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.12);
    }
    .modern-provider-table td.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 5;
        background: #FFFFFF;
        border-right: 1px solid #EDF2F7 !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.04);
    }
    .modern-provider-table tr:hover td.col-aksi {
        background: #F8FAFC !important;
    }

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
</style>
@endpush

@section('content')
<div class="providers-index-wrapper">

    <!-- PAGE HEADER -->
    <x-page-header
        title="Master Jenis Provider"
        subtitle="Kelola daftar operator telekomunikasi seluler resmi (Telkomsel, Indosat Ooredoo, XL Axiata, Axis, Smartfren, Tri)."
        icon="bi-broadcast-pin"
        category="Master Data Provider"
    >
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('voucher.index') }}" class="btn-kelola-voucher">
                <i class="bi bi-ticket-perforated-fill"></i>
                <span>Data Voucher</span>
            </a>
            <a href="{{ route('jenis-voucher.index') }}" class="btn-kelola-jenis">
                <i class="bi bi-tags-fill"></i>
                <span>Kelola Jenis Voucher</span>
            </a>
            @if(auth()->user()?->hasRole('Admin Pusat'))
            <a href="{{ route('provider.create') }}" class="btn-primary-gradient">
                <i class="bi bi-plus-circle-fill fs-6"></i>
                <span>Tambah Provider Baru</span>
            </a>
            @endif
        </div>
    </x-page-header>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Daftar Operator Provider"
        subtitle="Daftar provider aktif yang digunakan sebagai klasifikasi utama voucher telekomunikasi."
        icon="bi-reception-4"
        :badge="$totalCount . ' Provider'"
        noPadding="true"
    >
        <x-slot:headerAction>
            <div class="input-group input-group-sm search-input-box">
                <span class="input-group-text search-icon-prepend">
                    <i class="bi bi-search"></i>
                </span>
                <input
                    type="text"
                    id="providerSearchInput"
                    class="form-control search-field"
                    placeholder="Cari provider..."
                    autocomplete="off"
                >
            </div>
        </x-slot:headerAction>

        <div class="table-responsive">
            <table class="table modern-provider-table align-middle mb-0" id="providerTable">
                <thead>
                    <tr>
                        <th style="width: 60px; min-width: 60px;" class="text-center">NO</th>
                        <th class="text-start" style="min-width: 250px;">Nama Provider / Operator</th>
                        <th class="text-center" style="width: 140px; min-width: 140px;">Warna Grafik</th>
                        <th class="text-center" style="width: 200px; min-width: 200px;">Jumlah Voucher Terhubung</th>
                        @if(auth()->user()?->hasRole('Admin Pusat'))
                        <th style="width: 100px; min-width: 100px;" class="text-center col-aksi">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($providers as $prov)
                        <tr class="provider-row">
                            <td class="text-center">
                                <span class="order-pill">{{ $loop->iteration }}</span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1.5 fw-semibold" style="font-size: 12px;">
                                        <i class="bi bi-broadcast me-1.5"></i>{{ $prov->nama_provider }}
                                    </span>
                                </div>
                            </td>
                            <td class="text-center">
                                @if($prov->warna)
                                    <span class="d-inline-flex align-items-center gap-1.5 px-2 py-1 rounded-pill border bg-light font-monospace" style="font-size: 11px;">
                                        <span style="width: 12px; height: 12px; border-radius: 50%; background: {{ $prov->warna }}; display: inline-block; border: 1px solid rgba(0,0,0,0.15);"></span>
                                        {{ strtoupper($prov->warna) }}
                                    </span>
                                @else
                                    <span class="text-muted small">Default</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge-count-voucher">
                                    <i class="bi bi-ticket-perforated-fill me-1.5 text-primary"></i>{{ $prov->vouchers_count }} Produk Voucher
                                </span>
                            </td>
                            @if(auth()->user()?->hasRole('Admin Pusat'))
                            <td class="text-center col-aksi">
                                <div class="action-btn-group">
                                    <a href="{{ route('provider.edit', $prov->id) }}"
                                       class="action-btn-pill action-edit"
                                       title="Edit Provider">
                                        <i class="bi bi-pencil-fill"></i>
                                    </a>
                                    <button type="button"
                                            class="action-btn-pill action-delete"
                                            title="Hapus Provider"
                                            onclick="confirmDelete('{{ route('provider.destroy', $prov->id) }}', 'Provider: {{ $prov->nama_provider }}')">
                                        <i class="bi bi-trash3-fill"></i>
                                    </button>
                                </div>
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted small">
                                <i class="bi bi-broadcast fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                Belum ada data provider yang terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('providerSearchInput');
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                const query = this.value.toLowerCase().trim();
                const rows = document.querySelectorAll('.provider-row');
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(query) ? '' : 'none';
                });
            });
        }
    });
</script>
@endpush
