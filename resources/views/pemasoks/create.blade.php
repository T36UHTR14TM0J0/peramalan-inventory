@extends('layouts.app')

@section('title', 'Tambah Pemasok Baru | Wijaya Inventory')
@section('topbar_title', 'Form Tambah Pemasok')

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
<div class="pemasok-form-wrapper">

    <!-- PAGE HEADER REUSABLE -->
    <x-page-header
        title="Tambah Pemasok Baru"
        subtitle="Daftarkan entri mitra pemasok (supplier) voucher baru untuk pengadaan stok."
        icon="bi-plus-circle-fill"
        category="Master Data Pemasok"
    />

    <!-- FORM CARD -->
    <form method="POST" action="{{ route('pemasok.store') }}" id="pemasokForm" novalidate>
        @csrf

        <x-card
            title="Formulir Mitra Pemasok"
            subtitle="Lengkapi data nama dan kontak pemasok. Kolom bertanda bintang (*) wajib diisi."
            icon="bi-person-vcard"
        >
            <div class="row g-3 g-md-4">
                <!-- Nama Pemasok -->
                <div class="col-md-7">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Nama Pemasok / Distributor <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-building"></i></span>
                        <input
                            type="text"
                            name="nama"
                            class="form-control @error('nama') is-invalid @enderror"
                            placeholder="Contoh: PT Telesindo Media Perkasa"
                            value="{{ old('nama') }}"
                            required
                        >
                    </div>
                    @error('nama')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Nomor Telepon / WA -->
                <div class="col-md-5">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Nomor Telepon / WhatsApp
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-whatsapp"></i></span>
                        <input
                            type="text"
                            name="no_hp"
                            class="form-control @error('no_hp') is-invalid @enderror"
                            placeholder="Contoh: 081234567890"
                            value="{{ old('no_hp') }}"
                        >
                    </div>
                    @error('no_hp')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Alamat -->
                <div class="col-12">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Alamat Kantor / Gudang Supplier
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-geo-alt"></i></span>
                        <textarea
                            name="alamat"
                            class="form-control"
                            rows="3"
                            placeholder="Alamat lengkap, kota, provinsi..."
                        >{{ old('alamat') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- CARD FOOTER (SEPARATED & SPACIOUS) -->
            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                    <a href="{{ route('pemasok.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                    <button type="submit" form="pemasokForm" class="btn-primary-gradient">
                        <i class="bi bi-check2-circle fs-6"></i>
                        <span>Simpan Pemasok Baru</span>
                    </button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>

</div>
@endsection
