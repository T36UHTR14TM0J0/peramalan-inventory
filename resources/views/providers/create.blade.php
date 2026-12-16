@extends('layouts.app')

@section('title', 'Tambah Provider Baru | Wijaya Inventory')
@section('topbar_title', 'Form Tambah Provider')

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
<div class="provider-form-wrapper">

    <!-- PAGE HEADER REUSABLE -->
    <x-page-header
        title="Tambah Provider Baru"
        subtitle="Daftarkan entri operator telekomunikasi seluler baru untuk katalog voucher."
        icon="bi-plus-circle-fill"
        category="Master Data Provider"
    />

    <!-- FORM CARD -->
    <form method="POST" action="{{ route('provider.store') }}" id="providerForm" novalidate>
        @csrf

        <x-card
            title="Formulir Operator Provider"
            subtitle="Masukkan nama operator seluler resmi. Kolom bertanda bintang (*) wajib diisi."
            icon="bi-broadcast"
        >
            <div class="row g-3 g-md-4">
                <div class="col-md-8">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Nama Provider / Operator <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-broadcast"></i></span>
                        <input
                            type="text"
                            name="nama_provider"
                            class="form-control @error('nama_provider') is-invalid @enderror"
                            placeholder="Contoh: Telkomsel, Indosat Ooredoo, XL Axiata"
                            value="{{ old('nama_provider') }}"
                            required
                        >
                    </div>
                    @error('nama_provider')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Warna Grafik / Badge
                    </label>
                    <div class="input-group">
                        <input
                            type="color"
                            id="warnaPicker"
                            class="form-control form-control-color"
                            value="{{ old('warna', '#2563EB') }}"
                            title="Pilih warna grafik untuk provider ini"
                            oninput="document.getElementById('warnaHex').value = this.value.toUpperCase()"
                            style="max-width: 56px; height: 38px;"
                        >
                        <input
                            type="text"
                            name="warna"
                            id="warnaHex"
                            class="form-control font-monospace @error('warna') is-invalid @enderror"
                            value="{{ old('warna', '#2563EB') }}"
                            placeholder="#2563EB"
                            maxlength="7"
                            oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value)){document.getElementById('warnaPicker').value=this.value}"
                        >
                    </div>
                    <small class="text-muted" style="font-size: 11px;">Digunakan pada grafik komposisi stok &amp; barang keluar per operator.</small>
                    @error('warna')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- CARD FOOTER (SEPARATED & SPACIOUS) -->
            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                    <a href="{{ route('provider.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                    <button type="submit" form="providerForm" class="btn-primary-gradient">
                        <i class="bi bi-check2-circle fs-6"></i>
                        <span>Simpan Provider Baru</span>
                    </button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>

</div>
@endsection
