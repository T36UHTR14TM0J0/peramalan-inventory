@extends('layouts.app')

@section('title', 'Tambah Voucher Baru | Wijaya Inventory')
@section('topbar_title', 'Form Tambah Master Voucher')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single {
        height: 38px !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        padding: 4px 8px !important;
        display: flex;
        align-items: center;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #1E293B !important;
        font-size: 13px !important;
        font-weight: 500 !important;
        line-height: 28px !important;
        padding-left: 2px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
        right: 8px !important;
    }
    .select2-container--default.select2-container--focus .select2-selection--single,
    .select2-container--default.select2-container--open .select2-selection--single {
        border-color: #3B82F6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15) !important;
        outline: none;
    }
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
<div class="voucher-form-wrapper">

    <!-- PAGE HEADER REUSABLE -->
    <x-page-header
        title="Tambah Voucher Baru"
        subtitle="Daftarkan entri produk voucher baru lengkap dengan provider dan tarif harga jual."
        icon="bi-plus-circle-fill"
        category="Master Data Voucher"
    />

    <!-- FORM CARD -->
    <form method="POST" action="{{ route('voucher.store') }}" id="voucherForm" novalidate>
        @csrf

        <x-card
            title="Formulir Master Voucher"
            subtitle="Lengkapi spesifikasi produk voucher di bawah ini. Kolom bertanda bintang (*) wajib diisi."
            icon="bi-sliders"
        >
            <div class="row g-3 g-md-4">
                <!-- Nama Voucher -->
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Nama Voucher <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-ticket-perforated"></i></span>
                        <input
                            type="text"
                            name="nama_voucher"
                            class="form-control @error('nama_voucher') is-invalid @enderror"
                            placeholder="Contoh: Telkomsel Data Max 10 GB"
                            value="{{ old('nama_voucher') }}"
                            required
                        >
                    </div>
                    @error('nama_voucher')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Provider (Select2) -->
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Jenis Provider <span class="text-danger">*</span>
                    </label>
                    <select name="provider_id" id="providerSelect" class="form-select @error('provider_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Provider --</option>
                        @foreach($providers as $prov)
                            <option value="{{ $prov->id }}" {{ old('provider_id') == $prov->id ? 'selected' : '' }}>
                                {{ $prov->nama_provider }}
                            </option>
                        @endforeach
                    </select>
                    @error('provider_id')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Jenis Voucher (Select2) -->
                <div class="col-md-3">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Jenis / Kategori Voucher
                    </label>
                    <select name="jenis_voucher_id" id="jenisVoucherSelect" class="form-select">
                        <option value="">-- Pilih Jenis --</option>
                        @foreach($jenisVouchers as $jenis)
                            <option value="{{ $jenis->id }}" {{ old('jenis_voucher_id') == $jenis->id ? 'selected' : '' }}>
                                {{ $jenis->nama_jenis }} ({{ $jenis->masa_aktif ?? '-' }} hr)
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Harga Modal -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Harga Modal (Rp) <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted">Rp</span>
                        <input
                            type="number"
                            name="harga_modal"
                            class="form-control @error('harga_modal') is-invalid @enderror"
                            placeholder="Contoh: 45000"
                            value="{{ old('harga_modal') }}"
                            required
                            min="0"
                        >
                    </div>
                    @error('harga_modal')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Harga Jual -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Harga Jual (Rp) <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted">Rp</span>
                        <input
                            type="number"
                            name="harga_jual"
                            class="form-control @error('harga_jual') is-invalid @enderror"
                            placeholder="Contoh: 50000"
                            value="{{ old('harga_jual') }}"
                            required
                            min="0"
                        >
                    </div>
                    @error('harga_jual')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Keterangan / Catatan -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Keterangan / Catatan
                    </label>
                    <input
                        type="text"
                        name="keterangan"
                        class="form-control"
                        placeholder="Masa aktif, syarat kuota, dll"
                        value="{{ old('keterangan') }}"
                    >
                </div>
            </div>

            <!-- CARD FOOTER (SEPARATED & SPACIOUS) -->
            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                    <a href="{{ route('voucher.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                    <button type="submit" form="voucherForm" class="btn-primary-gradient">
                        <i class="bi bi-check2-circle fs-6"></i>
                        <span>Simpan Voucher Baru</span>
                    </button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>

</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#providerSelect').select2({
            placeholder: '-- Pilih Provider --',
            allowClear: true,
            width: '100%'
        });

        $('#jenisVoucherSelect').select2({
            placeholder: '-- Pilih Jenis --',
            allowClear: true,
            width: '100%'
        });
    });
</script>
@endpush
