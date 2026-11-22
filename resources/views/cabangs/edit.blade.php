@extends('layouts.app')

@section('title', 'Edit Cabang | Wijaya Inventory')
@section('topbar_title', 'Form Edit Cabang')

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
<div class="cabang-form-wrapper">

    <!-- PAGE HEADER REUSABLE -->
    <x-page-header
        title="Edit Cabang: {{ $cabang->nama_cabang }}"
        subtitle="Perbarui data identitas cabang, domisili alamat operasional, atau nomor telepon."
        icon="bi-pencil-square"
        category="Master Data Cabang"
    />

    <!-- FORM CARD -->
    <form method="POST" action="{{ route('cabang.update', $cabang->id) }}" id="cabangEditForm" novalidate>
        @csrf
        @method('PUT')

        <x-card
            title="Formulir Pembaruan Cabang"
            subtitle="Pastikan perubahan data kantor cabang telah sesuai sebelum menyimpan."
            icon="bi-building-gear"
        >
            <div class="row g-3 g-md-4">
                <!-- Nama Cabang -->
                <div class="col-md-8">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Nama Cabang <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-shop"></i></span>
                        <input
                            type="text"
                            name="nama_cabang"
                            class="form-control @error('nama_cabang') is-invalid @enderror"
                            value="{{ old('nama_cabang', $cabang->nama_cabang) }}"
                            required
                        >
                    </div>
                    @error('nama_cabang')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Nomor Telepon -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Nomor Telepon
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-telephone"></i></span>
                        <input
                            type="text"
                            name="no_telepon"
                            class="form-control"
                            value="{{ old('no_telepon', $cabang->no_telepon) }}"
                        >
                    </div>
                </div>

                <!-- Alamat Jalan -->
                <div class="col-md-12">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Alamat Jalan / Gedung
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-geo-alt"></i></span>
                        <input
                            type="text"
                            name="alamat_jalan"
                            class="form-control"
                            value="{{ old('alamat_jalan', $cabang->alamat_jalan) }}"
                        >
                    </div>
                </div>

                <!-- RT & RW -->
                <div class="col-md-2">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">RT</label>
                    <input type="text" name="rt" class="form-control" value="{{ old('rt', $cabang->rt) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">RW</label>
                    <input type="text" name="rw" class="form-control" value="{{ old('rw', $cabang->rw) }}">
                </div>

                <!-- Kelurahan & Kecamatan -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">Kelurahan</label>
                    <input type="text" name="kelurahan" class="form-control" value="{{ old('kelurahan', $cabang->kelurahan) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">Kecamatan</label>
                    <input type="text" name="kecamatan" class="form-control" value="{{ old('kecamatan', $cabang->kecamatan) }}">
                </div>

                <!-- Kabupaten/Kota, Provinsi, Kode Pos -->
                <div class="col-md-5">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">Kabupaten / Kota</label>
                    <input type="text" name="kabupaten_kota" class="form-control" value="{{ old('kabupaten_kota', $cabang->kabupaten_kota) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">Provinsi</label>
                    <input type="text" name="provinsi" class="form-control" value="{{ old('provinsi', $cabang->provinsi) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">Kode Pos</label>
                    <input type="text" name="kode_pos" class="form-control" value="{{ old('kode_pos', $cabang->kode_pos) }}">
                </div>
            </div>

            <!-- CARD FOOTER (SEPARATED & SPACIOUS) -->
            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                    <a href="{{ route('cabang.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                    <button type="submit" form="cabangEditForm" class="btn-primary-gradient">
                        <i class="bi bi-check2-circle fs-6"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>

</div>
@endsection
