@extends('layouts.app')

@section('title', 'Detail Penjualan | Wijaya Inventory')
@section('topbar_title', 'Rincian Penjualan Internal')

@push('styles')
<style>
    .info-stat-card {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 14px 18px;
    }
    .info-label {
        font-size: 11px;
        color: #64748B;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-bottom: 2px;
    }
    .info-value {
        font-size: 14px;
        font-weight: 700;
        color: #0F172A;
    }

    .table-modern-detail {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .table-modern-detail thead th {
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
    .table-modern-detail thead th:last-child {
        border-right: none !important;
    }
    .table-modern-detail tbody td {
        padding: 11px 14px;
        font-size: 12px;
        color: #1E293B;
        border-top: none;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .table-modern-detail tbody td:first-child { border-left: 1px solid #EDF2F7; }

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
    .badge-provider {
        background: #F0F9FF;
        color: #0369A1;
        border: 1px solid #BAE6FD;
        font-size: 11px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
</style>
@endpush

@section('content')
<div class="penjualan-show-wrapper">

    <!-- PAGE HEADER -->
    <x-page-header
        title="Rincian Transaksi: {{ $penjualan->kode_penjualan }}"
        subtitle="Data detail transaksi pencatatan penjualan internal dan pengurangan persediaan stok."
        icon="bi-file-text-fill"
        category="Transaksi & Logistik"
    >
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('penjualan.struk', $penjualan->id) }}" target="_blank" class="btn-primary-gradient">
                <i class="bi bi-printer-fill"></i>
                <span>Cetak Struk POS</span>
            </a>
            <a href="{{ route('penjualan.index') }}" class="btn-danger-gradient">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke Riwayat</span>
            </a>
        </div>
    </x-page-header>

    <!-- METADATA INFORMATION CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="info-stat-card">
                <div class="info-label">Kode Penjualan</div>
                <div class="info-value font-monospace text-primary fs-6">{{ $penjualan->kode_penjualan }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="info-stat-card">
                <div class="info-label">Waktu Transaksi</div>
                <div class="info-value">{{ $penjualan->tanggal_penjualan->format('d M Y, H:i') }} WIB</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="info-stat-card">
                <div class="info-label">Lokasi Pengeluaran Stok</div>
                <div class="info-value">
                    @if($penjualan->tipe_penjualan === 'Pusat')
                        <span class="badge-loc-pusat">
                            <i class="bi bi-building"></i> Kantor Pusat
                        </span>
                    @else
                        <span class="badge-loc-cabang">
                            <i class="bi bi-shop"></i> {{ $penjualan->cabang?->nama_cabang ?? 'Cabang' }}
                        </span>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="info-stat-card">
                <div class="info-label">Petugas Pencatat</div>
                <div class="info-value">{{ $penjualan->kasir->name }}</div>
            </div>
        </div>
    </div>

    @if($penjualan->catatan)
        <div class="alert alert-light border d-flex align-items-center gap-2 mb-4 py-2 px-3" style="font-size: 12.5px;">
            <i class="bi bi-info-circle text-primary fs-5"></i>
            <div>
                <span class="text-muted">Catatan Transaksi:</span>
                <strong class="text-slate-800 ms-1">{{ $penjualan->catatan }}</strong>
            </div>
        </div>
    @endif

    <!-- MAIN CARD ITEM TABLE -->
    <x-card
        title="Daftar Item Voucher Dikeluarkan"
        subtitle="Rincian kuantitas produk voucher dan kalkulasi nilai transaksi penjualan."
        icon="bi-box-seam-fill"
        :badge="$penjualan->details->count() . ' Item'"
    >
        <div class="table-responsive">
            <table class="table table-modern-detail align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;" class="text-center">NO</th>
                        <th style="min-width: 250px;">PRODUK VOUCHER</th>
                        <th style="min-width: 140px;">PROVIDER</th>
                        <th class="text-center" style="width: 140px;">KUANTITAS</th>
                        <th class="text-end" style="width: 170px;">HARGA SATUAN</th>
                        <th class="text-end" style="width: 190px;">SUBTOTAL</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($penjualan->details as $item)
                        <tr>
                            <td class="text-center text-muted fw-semibold">
                                {{ $loop->iteration }}
                            </td>
                            <td>
                                <div class="fw-bold text-slate-900">{{ $item->voucher->nama_voucher }}</div>
                                @if($item->voucher->keterangan)
                                    <small class="text-muted">{{ $item->voucher->keterangan }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge-provider">
                                    <i class="bi bi-broadcast"></i>
                                    <span>{{ $item->voucher->nama_provider }}</span>
                                </span>
                            </td>
                            <td class="text-center fw-bold text-slate-800 fs-6">
                                {{ number_format($item->jumlah) }} Unit
                            </td>
                            <td class="text-end fw-semibold text-slate-700">
                                Rp {{ number_format($item->harga_jual, 0, ',', '.') }}
                            </td>
                            <td class="text-end fw-bold text-slate-900 fs-6">
                                Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    @php
                        $bayarNominal = $penjualan->jumlah_bayar > 0 ? $penjualan->jumlah_bayar : $penjualan->total_penjualan;
                        $kembalianNominal = $penjualan->jumlah_bayar > 0 ? $penjualan->kembalian : 0;
                    @endphp
                    <tr style="background: #F8FAFC;">
                        <th colspan="3" class="text-end fw-bold text-slate-700 py-3">Total Kuantitas:</th>
                        <th class="text-center fw-extrabold text-primary py-3 fs-6">
                            {{ number_format($penjualan->details->sum('jumlah')) }} Unit
                        </th>
                        <th class="text-end fw-bold text-slate-700 py-3">Grand Total Penjualan:</th>
                        <th class="text-end fw-extrabold text-success py-3 fs-5">
                            Rp {{ number_format($penjualan->total_penjualan, 0, ',', '.') }}
                        </th>
                    </tr>
                    <tr style="background: #FFFFFF;">
                        <th colspan="4" class="text-end text-muted py-2">Metode Pembayaran:</th>
                        <th class="text-end fw-semibold text-slate-700 py-2">{{ $penjualan->metode_pembayaran ?? 'Tunai' }}:</th>
                        <th class="text-end fw-bold text-slate-900 py-2">
                            Rp {{ number_format($bayarNominal, 0, ',', '.') }}
                        </th>
                    </tr>
                    <tr style="background: #ECFDF5;">
                        <th colspan="4"></th>
                        <th class="text-end fw-bold text-success py-2">Kembalian:</th>
                        <th class="text-end fw-extrabold text-success py-2 fs-6">
                            Rp {{ number_format($kembalianNominal, 0, ',', '.') }}
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <x-slot:footer>
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 py-1">
                <a href="{{ route('penjualan.index') }}" class="btn-danger-gradient">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali ke Riwayat Penjualan</span>
                </a>
                <a href="{{ route('penjualan.struk', $penjualan->id) }}" target="_blank" class="btn-primary-gradient">
                    <i class="bi bi-printer-fill"></i>
                    <span>Cetak Struk POS</span>
                </a>
            </div>
        </x-slot:footer>
    </x-card>

</div>
@endsection
