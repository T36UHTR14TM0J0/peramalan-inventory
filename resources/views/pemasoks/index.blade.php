@extends('layouts.app')

@section('title', 'Data Pemasok | Wijaya Inventory')
@section('topbar_title', 'Master Data Pemasok & Supplier')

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
    .modern-pemasok-table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .modern-pemasok-table thead th {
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
    .modern-pemasok-table thead th:first-child { border-top-left-radius: 8px; }
    .modern-pemasok-table thead th:last-child { border-top-right-radius: 8px; border-right: none !important; }
    .modern-pemasok-table tbody tr { background: #FFFFFF; transition: background-color 0.15s ease; }
    .modern-pemasok-table tbody td {
        padding: 10px 14px;
        font-size: 12px;
        color: #1E293B;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .modern-pemasok-table tbody td:first-child { border-left: 1px solid #EDF2F7; }
    .modern-pemasok-table tbody tr:hover td { background-color: #F8FAFC !important; }

    /* Sticky Frozen Action Column */
    .modern-pemasok-table th.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 10;
        background: #172B4D !important;
        border-right: none !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.12);
    }
    .modern-pemasok-table td.col-aksi {
        position: sticky !important;
        right: 0 !important;
        z-index: 5;
        background: #FFFFFF;
        border-right: 1px solid #EDF2F7 !important;
        box-shadow: -4px 0 8px rgba(0, 0, 0, 0.04);
    }
    .modern-pemasok-table tr:hover td.col-aksi {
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
<div class="pemasoks-index-wrapper">

    <!-- PAGE HEADER -->
    <x-page-header
        title="Data Pemasok (Supplier)"
        subtitle="Kelola informasi mitra pemasok voucher untuk transaksi pengadaan restock pusat."
        icon="bi-truck-flatbed"
        category="Master Data Pemasok"
    >
        @if(auth()->user()?->hasRole('Admin Pusat'))
            <a href="{{ route('pemasok.create') }}" class="btn-primary-gradient">
                <i class="bi bi-plus-circle-fill fs-6"></i>
                <span>Tambah Pemasok Baru</span>
            </a>
        @endif
    </x-page-header>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Daftar Mitra Pemasok"
        subtitle="Seluruh data kontak dan alamat supplier resmi distributor voucher."
        icon="bi-person-lines-fill"
        :badge="$totalCount . ' Pemasok'"
        noPadding="true"
    >
        <x-slot:headerAction>
            <div class="input-group input-group-sm search-input-box">
                <span class="input-group-text search-icon-prepend">
                    <i class="bi bi-search"></i>
                </span>
                <input
                    type="text"
                    id="pemasokSearchInput"
                    class="form-control search-field"
                    placeholder="Cari pemasok, telepon..."
                    autocomplete="off"
                >
            </div>
        </x-slot:headerAction>

        <div class="table-responsive">
            <table class="table modern-pemasok-table align-middle mb-0" id="pemasokTable">
                <thead>
                    <tr>
                        <th style="width: 60px; min-width: 60px;" class="text-center">NO</th>
                        <th class="text-start" style="min-width: 220px;">Nama Pemasok / Distributor</th>
                        <th class="text-start" style="min-width: 180px;">Nomor Telepon / WhatsApp</th>
                        <th class="text-start" style="min-width: 280px;">Alamat Operasional</th>
                        @if(auth()->user()?->hasRole('Admin Pusat'))
                            <th style="width: 100px; min-width: 100px;" class="text-center col-aksi">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($pemasoks as $pemasok)
                        <tr class="pemasok-row">
                            <td class="text-center">
                                <span class="order-pill">{{ $loop->iteration }}</span>
                            </td>
                            <td>
                                <div class="fw-bold text-slate-900" style="font-size: 12.5px;">{{ $pemasok->nama }}</div>
                            </td>
                            <td>
                                @if($pemasok->no_hp)
                                    <div class="d-flex align-items-center gap-1.5 text-slate-800 fw-semibold">
                                        <i class="bi bi-telephone text-muted"></i>
                                        <span>{{ $pemasok->no_hp }}</span>
                                    </div>
                                @else
                                    <span class="text-muted small">â€”</span>
                                @endif
                            </td>
                            <td>
                                <div class="text-slate-800 fw-medium" style="line-height: 1.4;">
                                    {{ $pemasok->alamat ?: 'â€”' }}
                                </div>
                            </td>
                            @if(auth()->user()?->hasRole('Admin Pusat'))
                                <td class="text-center col-aksi">
                                    <div class="action-btn-group">
                                        @if(auth()->user()?->hasRole('Admin Pusat'))
                                            <a href="{{ route('pemasok.edit', $pemasok->id) }}"
                                               class="action-btn-pill action-edit"
                                               title="Edit Pemasok">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>
                                        @endif
                                        @if(auth()->user()?->hasRole('Admin Pusat'))
                                            <button type="button"
                                                    class="action-btn-pill action-delete"
                                                    title="Hapus Pemasok"
                                                    onclick="confirmDelete('{{ route('pemasok.destroy', $pemasok->id) }}', 'Pemasok: {{ $pemasok->nama }}')">
                                                <i class="bi bi-trash3-fill"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted small">
                                <i class="bi bi-truck fs-2 d-block mb-2 text-secondary opacity-50"></i>
                                Belum ada data pemasok yang terdaftar.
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
        const searchInput = document.getElementById('pemasokSearchInput');
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                const query = this.value.toLowerCase().trim();
                const rows = document.querySelectorAll('.pemasok-row');
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(query) ? '' : 'none';
                });
            });
        }
    });
</script>
@endpush
