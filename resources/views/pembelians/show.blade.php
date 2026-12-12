@extends('layouts.app')

@section('title', 'Detail Barang Masuk | Wijaya Inventory')
@section('topbar_title', 'Detail Barang Masuk Pusat')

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
    .badge-pemasok {
        background: #F8FAFC;
        color: #0F172A;
        border: 1px solid #CBD5E1;
        font-size: 12px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .receipt-preview-card {
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        overflow: hidden;
        background: #F8FAFC;
    }
</style>
@endpush

@section('content')
<div class="pembelian-show-wrapper">

    <!-- PAGE HEADER -->
    <x-page-header
        title="Detail Barang Masuk: {{ $pembelian->kode_pembelian }}"
        subtitle="Rincian faktur pengadaan restock voucher pusat dan penambahan persediaan stok gudang."
        icon="bi-bag-check-fill"
        category="Pengadaan & Inventori"
    >
        <a href="{{ route('pembelian.index') }}" class="btn-danger-gradient">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Riwayat</span>
        </a>
    </x-page-header>

    <!-- METADATA INFORMATION CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="info-stat-card">
                <div class="info-label">Kode Barang Masuk</div>
                <div class="info-value font-monospace text-primary fs-6">{{ $pembelian->kode_pembelian }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="info-stat-card">
                <div class="info-label">Tanggal Transaksi</div>
                <div class="info-value">{{ $pembelian->tanggal_pembelian->format('d M Y') }}</div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="info-stat-card">
                <div class="info-label">Mitra Pemasok / Supplier</div>
                <div class="info-value">
                    <span class="badge-pemasok">
                        <i class="bi bi-truck text-muted"></i>
                        <span>{{ $pembelian->pemasok->nama }}</span>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="info-stat-card">
                <div class="info-label">Petugas Penginput</div>
                <div class="info-value">{{ $pembelian->user->name }}</div>
            </div>
        </div>
    </div>

    @if($pembelian->catatan)
        <div class="alert alert-light border d-flex align-items-center gap-2 mb-4 py-2 px-3" style="font-size: 12.5px;">
            <i class="bi bi-info-circle text-primary fs-5"></i>
            <div>
                <span class="text-muted">Catatan Transaksi:</span>
                <strong class="text-slate-800 ms-1">{{ $pembelian->catatan }}</strong>
            </div>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <!-- ITEM VOUCHER CARD -->
        <div class="{{ $pembelian->bukti_struk ? 'col-lg-8' : 'col-12' }}">
            <x-card
                title="Daftar Voucher Diterima (Restock)"
                subtitle="Rincian kuantitas produk voucher dan harga beli modal per unit."
                icon="bi-box-seam-fill"
                :badge="$pembelian->details->count() . ' Item'"
            >
                <div class="table-responsive">
                    <table class="table table-modern-detail align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;" class="text-center">NO</th>
                                <th style="min-width: 230px;">PRODUK VOUCHER</th>
                                <th style="min-width: 130px;">PROVIDER</th>
                                <th class="text-center" style="width: 140px;">KUANTITAS MASUK</th>
                                <th class="text-end" style="width: 160px;">HARGA BELI</th>
                                <th class="text-end" style="width: 180px;">SUBTOTAL</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pembelian->details as $item)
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
                                    <td class="text-center fw-bold text-primary fs-6">
                                        + {{ number_format($item->jumlah) }} Unit
                                    </td>
                                    <td class="text-end fw-semibold text-slate-700">
                                        Rp {{ number_format($item->harga_beli, 0, ',', '.') }}
                                    </td>
                                    <td class="text-end fw-bold text-slate-900 fs-6">
                                        Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr style="background: #F8FAFC;">
                                <th colspan="3" class="text-end fw-bold text-slate-700 py-3">Total Kuantitas Masuk:</th>
                                <th class="text-center fw-extrabold text-primary py-3 fs-6">
                                    + {{ number_format($pembelian->details->sum('jumlah')) }} Unit
                                </th>
                                <th class="text-end fw-bold text-slate-700 py-3">Grand Total Nilai Barang:</th>
                                <th class="text-end fw-extrabold text-success py-3 fs-5">
                                    Rp {{ number_format($pembelian->total_pembelian, 0, ',', '.') }}
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <x-slot:footer>
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 py-1">
                        <a href="{{ route('pembelian.index') }}" class="btn-danger-gradient">
                            <i class="bi bi-arrow-left"></i>
                            <span>Kembali ke Riwayat Barang Masuk</span>
                        </a>
                    </div>
                </x-slot:footer>
            </x-card>
        </div>

        <!-- BUKTI FAKTUR / STRUK PEMBELIAN -->
        @if($pembelian->bukti_struk)
            <div class="col-lg-4">
                <x-card
                    title="Bukti Faktur Barang Masuk"
                    subtitle="Dokumen lampiran fisik atau struk resmi dari supplier."
                    icon="bi-paperclip"
                >
                    <div class="receipt-preview-card p-3 text-center mb-3">
                        <img
                            src="{{ asset('storage/' . $pembelian->bukti_struk) }}"
                            alt="Bukti Faktur Barang Masuk"
                            class="img-fluid rounded border"
                            style="max-height: 280px; width: auto; object-fit: contain;"
                        >
                    </div>
                    <div class="text-center">
                        <a href="{{ asset('storage/' . $pembelian->bukti_struk) }}" target="_blank" class="btn btn-outline-primary fw-semibold btn-sm px-3" style="border-radius: 8px;">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Buka Gambar Resolusi Penuh
                        </a>
                    </div>
                </x-card>
            </div>
        @endif
    </div>

</div>
@endsection
