@extends('layouts.app')

@section('title', 'Edit Jenis Voucher | Wijaya Inventory')
@section('topbar_title', 'Form Edit Jenis Voucher')

@push('styles')
<style>
    .btn-danger-gradient {
        background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
        color: #FFFFFF;
        border: none;
        border-radius: 8px;
        padding: 9px 18px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        box-shadow: 0 2px 6px rgba(239, 68, 68, 0.25);
        transition: all 0.2s ease;
    }
    .btn-danger-gradient:hover {
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.35);
        filter: brightness(1.05);
    }
    .btn-primary-gradient {
        background: linear-gradient(135deg, #172B4D 0%, #1E3A8A 100%);
        color: #FFFFFF;
        border: none;
        border-radius: 8px;
        padding: 9px 20px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(23, 43, 77, 0.28);
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .btn-primary-gradient:hover {
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(23, 43, 77, 0.38);
        filter: brightness(1.08);
    }
</style>
@endpush

@section('content')
<div class="jenis-voucher-form-wrapper">

    <!-- PAGE HEADER REUSABLE -->
    <x-page-header
        title="Edit Jenis Voucher: {{ $jenisVoucher->nama_jenis }}"
        subtitle="Perbarui data spesifikasi nama paket, kuota, atau masa aktif produk."
        icon="bi-pencil-square"
        category="Master Data Voucher"
    />

    <!-- FORM CARD -->
    <form method="POST" action="{{ route('jenis-voucher.update', $jenisVoucher->id) }}" id="jenisVoucherEditForm" novalidate>
        @csrf
        @method('PUT')

        <x-card
            title="Formulir Pembaruan Jenis Voucher"
            subtitle="Pastikan perubahan data jenis voucher telah sesuai sebelum menyimpan."
            icon="bi-tag"
        >
            <div class="row g-3 g-md-4">
                <!-- Nama Jenis -->
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Nama Jenis / Kategori <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-tag"></i></span>
                        <input
                            type="text"
                            name="nama_jenis"
                            class="form-control @error('nama_jenis') is-invalid @enderror"
                            value="{{ old('nama_jenis', $jenisVoucher->nama_jenis) }}"
                            required
                        >
                    </div>
                    @error('nama_jenis')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Jumlah / Kuota -->
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Kapasitas Kuota / Nominal
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-hdd"></i></span>
                        <input
                            type="text"
                            name="jumlah"
                            class="form-control @error('jumlah') is-invalid @enderror"
                            value="{{ old('jumlah', $jenisVoucher->jumlah) }}"
                        >
                    </div>
                    @error('jumlah')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Masa Aktif -->
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Masa Aktif (Hari)
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-calendar-event"></i></span>
                        <input
                            type="number"
                            name="masa_aktif"
                            class="form-control @error('masa_aktif') is-invalid @enderror"
                            value="{{ old('masa_aktif', $jenisVoucher->masa_aktif) }}"
                            min="0"
                        >
                    </div>
                    @error('masa_aktif')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Deskripsi -->
                <div class="col-12">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Deskripsi / Keterangan Paket
                    </label>
                    <textarea
                        name="deskripsi"
                        class="form-control"
                        rows="3"
                    >{{ old('deskripsi', $jenisVoucher->deskripsi) }}</textarea>
                </div>
            </div>

            <!-- CARD FOOTER (SEPARATED & SPACIOUS) -->
            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                    <a href="{{ route('jenis-voucher.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                    <button type="submit" form="jenisVoucherEditForm" class="btn-primary-gradient">
                        <i class="bi bi-check2-circle fs-6"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>

</div>
@endsection
