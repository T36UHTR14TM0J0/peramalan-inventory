@extends('layouts.app')

@section('title', 'Pencatatan Barang Keluar | Wijaya Inventory')
@section('topbar_title', 'Pencatatan Barang Keluar')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* KPI Cards */
    .sale-metrics-grid {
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
        width: 115px;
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

    .btn-action-print {
        width: 30px;
        height: 30px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        background: #ECFDF5;
        color: #059669;
        border: 1px solid #A7F3D0;
        transition: all 0.15s ease;
        text-decoration: none;
    }
    .btn-action-print:hover {
        background: #059669;
        color: #FFFFFF;
        border-color: #059669;
        transform: translateY(-1px);
    }

    .badge-loc-pusat {
        background: #F1F5F9;
        color: #334155;
        border: 1px solid #CBD5E1;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .badge-loc-cabang {
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
        font-size: 11px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
</style>
@endpush

@section('content')
<div class="penjualan-index-wrapper">

    <!-- PAGE HEADER -->
    <x-page-header
        title="Pencatatan Barang Keluar"
        subtitle="Log dan rekapitulasi data pengurangan stok voucher melalui pencatatan barang keluar (Pusat & Cabang)."
        icon="bi-box-arrow-up-right"
        category="Transaksi & Logistik"
    >
        @if(auth()->user()?->hasRole(['Admin Pusat', 'Karyawan Cabang']))
            <a href="{{ route('penjualan.create') }}" class="btn-primary-gradient">
                <i class="bi bi-plus-circle-fill fs-6"></i>
                <span>Catat Barang Keluar Baru</span>
            </a>
        @endif
    </x-page-header>

    <!-- METRICS KPI CARDS -->
    <div class="sale-metrics-grid">
        <div class="kpi-card">
            <div class="kpi-icon-box kpi-blue">
                <i class="bi bi-journal-check"></i>
            </div>
            <div>
                <div class="kpi-value">{{ number_format($totalTransaksi) }}</div>
                <div class="kpi-label">Total Transaksi</div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon-box kpi-sky">
                <i class="bi bi-box-seam"></i>
            </div>
            <div>
                <div class="kpi-value">{{ number_format($totalUnit) }} <small class="fs-6 text-muted">Unit</small></div>
                <div class="kpi-label">Total Voucher Keluar</div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon-box kpi-emerald">
                <i class="bi bi-cash-stack"></i>
            </div>
            <div>
                <div class="kpi-value">Rp {{ number_format($totalNilai, 0, ',', '.') }}</div>
                <div class="kpi-label">Akumulasi Nilai Barang Keluar</div>
            </div>
        </div>

        <div class="kpi-card">
            <div class="kpi-icon-box kpi-purple">
                <i class="bi bi-calendar-check"></i>
            </div>
            <div>
                <div class="kpi-value">{{ number_format($transaksiHariIni) }}</div>
                <div class="kpi-label">Pencatatan Hari Ini</div>
            </div>
        </div>
    </div>

    <!-- MAIN CARD TABLE -->
    <x-card
        title="Daftar Log Barang Keluar Voucher"
        subtitle="Riwayat lengkap seluruh pencatatan pengurangan stok voucher yang tercatat resmi di sistem."
        icon="bi-table"
        :badge="$penjualans->total() . ' Data'"
    >
        <!-- FILTER TOOLBAR -->
        <div class="p-3 bg-slate-50 border-bottom mb-3 rounded-2">
            <form method="GET" action="{{ route('penjualan.index') }}" class="row g-2 align-items-center">
                @if(!$user || !$user->hasRole('Karyawan Cabang'))
                    <div class="col-md-4 col-sm-6">
                        <select name="cabang_id" id="filterCabang" class="form-select select2-filter">
                            <option value="">-- Semua Lokasi Barang Keluar --</option>
                            <option value="pusat" {{ request('cabang_id') === 'pusat' ? 'selected' : '' }}>Kantor Pusat (Stok Pusat)</option>
                            @foreach($cabangs as $c)
                                <option value="{{ $c->id }}" {{ request('cabang_id') == $c->id ? 'selected' : '' }}>
                                    Cabang {{ $c->nama_cabang }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="{{ (!$user || !$user->hasRole('Karyawan Cabang')) ? 'col-md-6 col-sm-6' : 'col-md-10' }}">
                    <div class="input-group">
                        <span class="input-group-text bg-white text-muted" style="border-color: #CBD5E1;"><i class="bi bi-search"></i></span>
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Cari kode barang keluar..."
                            value="{{ request('search') }}"
                            style="border-color: #CBD5E1; font-size: 12.5px;"
                        >
                    </div>
                </div>
                <div class="col-md-2 col-sm-12 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold" style="font-size: 12.5px; border-radius: 8px;">
                        <i class="bi bi-filter"></i> Filter
                    </button>
                    @if(request()->hasAny(['cabang_id', 'search']))
                        <a href="{{ route('penjualan.index') }}" class="btn btn-outline-secondary" style="border-radius: 8px;" title="Reset Filter">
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
                        <th style="min-width: 140px;">KODE BARANG KELUAR</th>
                        <th style="min-width: 150px;">WAKTU PENCATATAN</th>
                        <th style="min-width: 150px;">LOKASI / STOK</th>
                        <th style="min-width: 140px;">PETUGAS</th>
                        <th class="text-center" style="min-width: 130px;">KUANTITAS</th>
                        <th class="text-end" style="min-width: 150px;">TOTAL NILAI</th>
                        <th class="col-aksi">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penjualans as $pj)
                        <tr>
                            <td class="text-center text-muted fw-semibold">
                                {{ $penjualans->firstItem() + $loop->index }}
                            </td>
                            <td>
                                <span class="fw-bold font-monospace text-primary fs-6">{{ $pj->kode_penjualan }}</span>
                            </td>
                            <td>
                                <div class="fw-semibold text-slate-800">{{ $pj->tanggal_penjualan->format('d M Y') }}</div>
                                <small class="text-muted"><i class="bi bi-clock me-1"></i>{{ $pj->tanggal_penjualan->format('H:i') }} WIB</small>
                            </td>
                            <td>
                                @if($pj->tipe_penjualan === 'Pusat')
                                    <span class="badge-loc-pusat">
                                        <i class="bi bi-building"></i> Kantor Pusat
                                    </span>
                                @else
                                    <span class="badge-loc-cabang">
                                        <i class="bi bi-shop"></i> {{ $pj->cabang?->nama_cabang ?? 'Cabang' }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-medium text-slate-800">{{ $pj->kasir->name }}</div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-slate-800 border px-2.5 py-1 fw-bold" style="font-size: 11.5px;">
                                    {{ number_format($pj->details->sum('jumlah')) }} Unit
                                </span>
                                <div class="text-muted" style="font-size: 11px;">{{ $pj->details->count() }} Jenis Produk</div>
                            </td>
                            <td class="text-end fw-bold text-success fs-6">
                                Rp {{ number_format($pj->total_penjualan, 0, ',', '.') }}
                            </td>
                            <td class="col-aksi">
                                <div class="d-inline-flex align-items-center justify-content-center gap-1">
                                    <a href="{{ route('penjualan.show', $pj->id) }}" class="btn-action-view" title="Lihat Rincian Barang Keluar">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('penjualan.struk', $pj->id) }}" target="_blank" class="btn-action-print" title="Cetak Struk Barang Keluar">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-cart-x fs-1 d-block mb-2 text-slate-400"></i>
                                <span class="fw-semibold">Belum ada riwayat barang keluar yang tercatat.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-slot:footer>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div class="small text-muted" style="font-size: 11.5px;">
                    Menampilkan <strong>{{ $penjualans->firstItem() ?? 0 }}</strong> - <strong>{{ $penjualans->lastItem() ?? 0 }}</strong> dari <strong>{{ $penjualans->total() }}</strong> catatan barang keluar
                </div>
                <div class="pagination-wrapper">
                    @if($penjualans->hasPages())
                        {{ $penjualans->links() }}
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
        if ($('#filterCabang').length) {
            $('#filterCabang').select2({
                placeholder: '-- Semua Lokasi Barang Keluar --',
                width: '100%'
            });
        }
    });
</script>
@endpush
