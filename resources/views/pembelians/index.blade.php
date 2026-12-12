@extends('layouts.app')

@section('title', 'Barang Masuk Pusat | Wijaya Inventory')
@section('topbar_title', 'Pencatatan Barang Masuk Pusat')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* KPI Cards */
    .pembelian-metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 14px;
        margin-bottom: 20px;
    }
    .kpi-card {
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
    .kpi-card:hover {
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
    .kpi-blue { background: #EFF6FF; color: #2563EB; border: 1px solid #DBEAFE; }
    .kpi-emerald { background: #ECFDF5; color: #059669; border: 1px solid #A7F3D0; }
    .kpi-sky { background: #F0F9FF; color: #0284C7; border: 1px solid #BAE6FD; }
    .kpi-purple { background: #FAF5FF; color: #7E22CE; border: 1px solid #E9D5FF; }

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

    /* Table Deep Navy */
    .table-modern {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .table-modern thead th {
        background: #172B4D !important;
        color: #FFFFFF !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 11px 14px;
        border: none !important;
        border-right: 1px solid rgba(255, 255, 255, 0.12) !important;
        vertical-align: middle;
    }
    .table-modern thead th:last-child {
        border-right: none !important;
    }
    .table-modern tbody td {
        padding: 11px 14px;
        font-size: 12px;
        color: #1E293B;
        border-top: none;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .table-modern tbody td:first-child { border-left: 1px solid #EDF2F7; }
    .table-modern tbody tr:hover { background-color: #F8FAFC; }

    .col-aksi {
        position: sticky;
        right: 0;
        background: #FFFFFF;
        box-shadow: -3px 0 6px rgba(0, 0, 0, 0.03);
        z-index: 2;
        width: 90px;
        text-align: center;
    }
    .table-modern tbody tr:hover .col-aksi { background-color: #F8FAFC; }

    .btn-action-view {
        width: 30px;
        height: 30px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        background: #EFF6FF;
        color: #2563EB;
        border: 1px solid #BFDBFE;
        transition: all 0.15s ease;
        text-decoration: none;
    }
    .btn-action-view:hover {
        background: #2563EB;
        color: #FFFFFF;
        border-color: #2563EB;
        transform: translateY(-1px);
    }

    .badge-pemasok {
        background: #F8FAFC;
        color: #0F172A;
        border: 1px solid #CBD5E1;
        font-size: 11.5px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
</style>
@endpush

@section('content')
<div class="pembelian-index-wrapper">

    <!-- PAGE HEADER -->
    <x-page-header
        title="Barang Masuk Gudang Pusat"
        subtitle="Pencatatan barang masuk voucher dari pemasok beserta bukti faktur untuk menambah persediaan gudang pusat."
        icon="bi-box-arrow-in-down"
        category="Pengadaan & Inventori"
    >
        @if(auth()->user()?->hasRole('Admin Pusat'))
            <a href="{{ route('pembelian.create') }}" class="btn-primary-gradient">
                <i class="bi bi-plus-circle-fill fs-6"></i>
                <span>Input Barang Masuk Baru</span>
            </a>
        @endif
    </x-page-header>

    <!-- METRICS KPI CARDS -->
    <div class="pembelian-metrics-grid">
        <div class="kpi-card">
            <div class="kpi-icon-box kpi-blue">
                <i class="bi bi-receipt"></i>
            </div>
            <div>
                <div class="kpi-value">{{ number_format($totalFaktur) }}</div>
                <div class="kpi-label">Total Faktur Restock</div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon-box kpi-sky">
                <i class="bi bi-box-arrow-in-down"></i>
            </div>
            <div>
                <div class="kpi-value">{{ number_format($totalUnit) }} <small class="fs-6 text-muted">Unit</small></div>
                <div class="kpi-label">Total Stok Masuk</div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon-box kpi-emerald">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div>
                <div class="kpi-value">Rp {{ number_format($totalNilai, 0, ',', '.') }}</div>
                <div class="kpi-label">Akumulasi Nilai Pengadaan</div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon-box kpi-purple">
                <i class="bi bi-truck"></i>
            </div>
            <div>
                <div class="kpi-value">{{ number_format($totalPemasok) }}</div>
                <div class="kpi-label">Mitra Pemasok Terdaftar</div>
            </div>
        </div>
    </div>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Daftar Riwayat Barang Masuk"
        subtitle="Daftar lengkap catatan barang masuk produk voucher yang telah diterima di gudang pusat."
        icon="bi-table"
        :badge="$pembelians->total() . ' Data'"
    >
        <!-- FILTER TOOLBAR -->
        <div class="p-3 bg-slate-50 border-bottom mb-3 rounded-2">
            <form method="GET" action="{{ route('pembelian.index') }}" class="row g-2 align-items-center">
                <div class="col-md-4 col-sm-6">
                    <select name="pemasok_id" id="filterPemasok" class="form-select select2-filter">
                        <option value="">-- Semua Pemasok / Supplier --</option>
                        @foreach($pemasoks as $p)
                            <option value="{{ $p->id }}" {{ request('pemasok_id') == $p->id ? 'selected' : '' }}>
                                {{ $p->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 col-sm-6">
                    <div class="input-group">
                        <span class="input-group-text bg-white text-muted" style="border-color: #CBD5E1;"><i class="bi bi-search"></i></span>
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Cari kode barang masuk..."
                            value="{{ request('search') }}"
                            style="border-color: #CBD5E1; font-size: 12.5px;"
                        >
                    </div>
                </div>
                <div class="col-md-2 col-sm-12 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold" style="font-size: 12.5px; border-radius: 8px;">
                        <i class="bi bi-filter"></i> Filter
                    </button>
                    @if(request()->hasAny(['pemasok_id', 'search']))
                        <a href="{{ route('pembelian.index') }}" class="btn btn-outline-secondary" style="border-radius: 8px;" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- TABLE -->
        <div class="table-responsive">
            <table class="table table-modern align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;" class="text-center">NO</th>
                        <th style="min-width: 140px;">KODE BARANG MASUK</th>
                        <th style="min-width: 150px;">WAKTU TRANSAKSI</th>
                        <th style="min-width: 170px;">PEMASOK / SUPPLIER</th>
                        <th class="text-center" style="min-width: 130px;">KUANTITAS</th>
                        <th class="text-end" style="min-width: 150px;">TOTAL TAGIHAN</th>
                        <th style="min-width: 140px;">PETUGAS INPUT</th>
                        <th class="text-center" style="width: 110px;">BUKTI STRUK</th>
                        <th class="col-aksi">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pembelians as $pembelian)
                        <tr>
                            <td class="text-center text-muted fw-semibold">
                                {{ $pembelians->firstItem() + $loop->index }}
                            </td>
                            <td>
                                <span class="fw-bold font-monospace text-primary fs-6">{{ $pembelian->kode_pembelian }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-slate-800">{{ $pembelian->tanggal_pembelian->format('d M Y') }}</div>
                                <small class="text-muted"><i class="bi bi-clock me-1"></i>{{ $pembelian->tanggal_pembelian->format('H:i') }} WIB</small>
                            </td>
                            <td>
                                <div class="badge-pemasok">
                                    <i class="bi bi-truck text-muted"></i>
                                    <span>{{ $pembelian->pemasok->nama }}</span>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-slate-800 border px-2.5 py-1 fw-bold" style="font-size: 11.5px;">
                                    + {{ number_format($pembelian->details->sum('jumlah')) }} Unit
                                </span>
                                <div class="text-muted" style="font-size: 11px;">{{ $pembelian->details->count() }} Jenis Produk</div>
                            </td>
                            <td class="text-end fw-bold text-slate-900 fs-6">
                                Rp {{ number_format($pembelian->total_pembelian, 0, ',', '.') }}
                            </td>
                            <td>
                                <div class="fw-medium text-slate-800">{{ $pembelian->user->name }}</div>
                            </td>
                            <td class="text-center">
                                @if($pembelian->bukti_struk)
                                    <a href="{{ asset('storage/' . $pembelian->bukti_struk) }}" target="_blank" class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 text-decoration-none px-2 py-1">
                                        <i class="bi bi-image me-1"></i> Lihat File
                                    </a>
                                @else
                                    <span class="text-muted" style="font-size: 11px;">â€”</span>
                                @endif
                            </td>
                            <td class="col-aksi">
                                <a href="{{ route('pembelian.show', $pembelian->id) }}" class="btn-action-view" title="Lihat Detail Barang Masuk">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-bag-x fs-1 d-block mb-2 text-slate-400"></i>
                                <span class="fw-semibold">Belum ada riwayat barang masuk yang tercatat.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-slot:footer>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted" style="font-size: 11.5px;">
                    Menampilkan <strong>{{ $pembelians->firstItem() ?? 0 }}</strong> - <strong>{{ $pembelians->lastItem() ?? 0 }}</strong> dari <strong>{{ $pembelians->total() }}</strong> catatan barang masuk
                </div>
                <div class="pagination-wrapper">
                    @if($pembelians->hasPages())
                        {{ $pembelians->links() }}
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
        if ($('#filterPemasok').length) {
            $('#filterPemasok').select2({
                placeholder: '-- Semua Pemasok / Supplier --',
                width: '100%'
            });
        }
    });
</script>
@endpush
