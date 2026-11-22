@extends('layouts.app')

@section('title', 'Edit Pengguna: ' . $pengguna->name . ' | Wijaya Inventory')
@section('topbar_title', 'Form Edit Pengguna')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* Wrapper & General */
    .pengguna-form-wrapper {
        width: 100%;
    }

    /* Buttons */
    .btn-danger-gradient {
        background: linear-gradient(135deg, #DC2626 0%, #EF4444 100%);
        color: #FFFFFF;
        border: none;
        border-radius: 8px;
        padding: 7px 18px;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        box-shadow: 0 3px 10px rgba(239, 68, 68, 0.28);
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .btn-danger-gradient:hover {
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow: 0 5px 14px rgba(239, 68, 68, 0.38);
        filter: brightness(1.05);
    }

    .btn-primary-gradient {
        background: linear-gradient(135deg, #172B4D 0%, #2563EB 100%);
        color: #FFFFFF;
        border: none;
        border-radius: 8px;
        padding: 7px 22px;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        box-shadow: 0 3px 10px rgba(37, 99, 235, 0.28);
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .btn-primary-gradient:hover {
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow: 0 5px 14px rgba(37, 99, 235, 0.38);
        filter: brightness(1.08);
    }

    /* Custom Select2 Styling - Clean, Consistent & Modern */
    .select2-container {
        width: 100% !important;
    }
    .select2-container--default .select2-selection--single {
        height: 38px;
        border: 1px solid #CBD5E1;
        border-radius: 8px;
        background-color: #FFFFFF;
        display: flex;
        align-items: center;
        padding: 4px 12px;
        transition: all 0.15s ease-in-out;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #1E293B;
        font-size: 12px;
        font-weight: 500;
        line-height: normal;
        padding-left: 0;
    }
    .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #94A3B8;
        font-size: 12px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
        right: 10px;
    }
    .select2-container--default.select2-container--open .select2-selection--single,
    .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #3B82F6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        outline: none;
    }
    .select2-dropdown {
        border: 1px solid #CBD5E1;
        border-radius: 8px;
        box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.1), 0 8px 10px -6px rgba(15, 23, 42, 0.05);
        overflow: hidden;
        z-index: 1060;
    }
    .select2-search--dropdown {
        padding: 8px;
        background-color: #F8FAFC;
        border-bottom: 1px solid #E2E8F0;
    }
    .select2-search--dropdown .select2-search__field {
        border: 1px solid #CBD5E1;
        border-radius: 6px;
        padding: 6px 10px;
        font-size: 12px;
    }
    .select2-results__option {
        padding: 7px 12px;
        font-size: 12px;
    }
    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background: #2563EB;
        color: #FFFFFF;
    }
    .select2-container--default .select2-results__option[aria-selected=true] {
        background: #EFF6FF;
        color: #1D4ED8;
        font-weight: 600;
    }
</style>
@endpush

@section('content')
<div class="pengguna-form-wrapper">

    <!-- PAGE HEADER REUSABLE (COMPACT CARD) -->
    <x-page-header
        title="Edit Data Pengguna"
        :subtitle="'Ubah parameter identitas, kredensial peran hak akses, dan cabang penempatan untuk: ' . $pengguna->name"
        icon="bi-pencil-square"
        category="Manajemen Pengguna"
    >
        <span class="badge bg-slate-100 text-slate-700 border px-2.5 py-1.5 rounded-2 small" style="font-size: 11px;">
            ID Pengguna: #{{ $pengguna->id }}
        </span>
    </x-page-header>

    <!-- FORM CARD -->
    <form method="POST" action="{{ route('pengguna.update', $pengguna->id) }}" id="penggunaEditForm" novalidate>
        @csrf
        @method('PUT')

        <x-card
            :title="'Parameter: ' . $pengguna->name"
            subtitle="Perubahan wewenang peran dan cabang akan langsung mempengaruhi akses login pengguna."
            icon="bi-sliders"
        >
            <div class="row g-3 g-md-4">
                <!-- Nomor Karyawan -->
                <div class="col-md-4">
                    <x-input
                        name="no_karyawan"
                        label="Nomor Induk Karyawan (NIK)"
                        icon="bi-upc-scan"
                        placeholder="Contoh: KRY-005"
                        :value="old('no_karyawan', $pengguna->no_karyawan)"
                    />
                </div>

                <!-- Nama Lengkap -->
                <div class="col-md-4">
                    <x-input
                        name="name"
                        label="Nama Lengkap Karyawan"
                        icon="bi-person"
                        :value="old('name', $pengguna->name)"
                        required="true"
                    />
                </div>

                <!-- Email -->
                <div class="col-md-4">
                    <x-input
                        name="email"
                        type="email"
                        label="Alamat Email (Login)"
                        icon="bi-envelope"
                        :value="old('email', $pengguna->email)"
                        required="true"
                    />
                </div>

                <!-- Password Baru (Opsional) -->
                <div class="col-md-4">
                    <x-input
                        name="password"
                        type="password"
                        label="Password Baru (Opsional)"
                        icon="bi-lock"
                        placeholder="Kosongkan jika tidak ingin mengubah password"
                    />
                </div>

                <!-- Peran (Role) - Select2 -->
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label for="roleSelect" class="form-label fw-semibold text-slate-800 small mb-1" style="font-size: 11.5px;">
                            Peran / Hak Akses (Role) <span class="text-danger">*</span>
                        </label>
                        <select name="role_id" id="roleSelect" class="form-select @error('role_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Peran Pengguna --</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" data-role="{{ $role->nama_role }}" {{ old('role_id', $pengguna->role_id) == $role->id ? 'selected' : '' }}>
                                    {{ $role->nama_role }}
                                </option>
                            @endforeach
                        </select>
                        @error('role_id')
                            <div class="text-danger fw-semibold mt-1" style="font-size: 11px;">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Cabang Penempatan - Select2 -->
                <div class="col-md-4" id="cabangWrapper">
                    <div class="form-group mb-0">
                        <label for="cabangSelect" class="form-label fw-semibold text-slate-800 small mb-1" style="font-size: 11.5px;">
                            Cabang Penempatan <span id="cabangRequiredAsterisk" class="text-danger d-none">*</span>
                        </label>
                        <select name="cabang_id" id="cabangSelect" class="form-select @error('cabang_id') is-invalid @enderror">
                            <option value="">-- Pilih Cabang (Opsional) --</option>
                            @foreach($cabangs as $cabang)
                                <option value="{{ $cabang->id }}" {{ old('cabang_id', $pengguna->cabang_id) == $cabang->id ? 'selected' : '' }}>
                                    {{ $cabang->nama_cabang }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text text-muted" id="cabangHelpText" style="font-size: 11px;">
                            Wajib dipilih jika peran adalah Karyawan Cabang.
                        </div>
                        @error('cabang_id')
                            <div class="text-danger fw-semibold mt-1" style="font-size: 11px;">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- SECTION DIVIDER: DATA PRIBADI & KONTAK -->
                <div class="col-12 mt-2">
                    <div class="border-top pt-3">
                        <label class="form-label fw-bold text-slate-900 mb-1 d-block" style="font-size: 12px;">
                            <i class="bi bi-person-lines-fill text-primary me-1"></i> Data Diri  Kontak Karyawan
                        </label>
                        <p class="text-muted small mb-3" style="font-size: 11.5px;">Informasi profil pelengkap dan nomor kontak karyawan:</p>
                    </div>
                </div>

                <!-- Jenis Kelamin - Select2 -->
                <div class="col-md-3">
                    <div class="form-group mb-0">
                        <label for="jenisKelaminSelect" class="form-label fw-semibold text-slate-800 small mb-1" style="font-size: 11.5px;">
                            Jenis Kelamin
                        </label>
                        <select name="jenis_kelamin" id="jenisKelaminSelect" class="form-select">
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="L" {{ old('jenis_kelamin', $pengguna->jenis_kelamin) === 'L' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="P" {{ old('jenis_kelamin', $pengguna->jenis_kelamin) === 'P' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>
                </div>

                <!-- Tempat Lahir -->
                <div class="col-md-3">
                    <x-input
                        name="tempat_lahir"
                        label="Kota / Tempat Lahir"
                        icon="bi-geo-alt"
                        placeholder="Contoh: Surabaya"
                        :value="old('tempat_lahir', $pengguna->tempat_lahir)"
                    />
                </div>

                <!-- Tanggal Lahir -->
                <div class="col-md-3">
                    <x-input
                        name="tanggal_lahir"
                        type="date"
                        label="Tanggal Lahir"
                        icon="bi-calendar-event"
                        :value="old('tanggal_lahir', $pengguna->tanggal_lahir?->format('Y-m-d'))"
                    />
                </div>

                <!-- No HP / WhatsApp -->
                <div class="col-md-3">
                    <x-input
                        name="no_hp"
                        label="Nomor HP / WhatsApp"
                        icon="bi-telephone"
                        placeholder="Contoh: 081234567890"
                        :value="old('no_hp', $pengguna->no_hp)"
                    />
                </div>

                <!-- Alamat Domisili -->
                <div class="col-12">
                    <x-input
                        name="alamat"
                        label="Alamat Lengkap Domisili"
                        icon="bi-house-door"
                        placeholder="Masukkan alamat tempat tinggal lengkap karyawan..."
                        :value="old('alamat', $pengguna->alamat)"
                    />
                </div>
            </div>

            <!-- CARD FOOTER (SEPARATED & SPACIOUS) -->
            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                    <a href="{{ route('pengguna.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali ke Daftar Pengguna</span>
                    </a>
                    <button type="submit" form="penggunaEditForm" class="btn-primary-gradient">
                        <i class="bi bi-check2-circle fs-6"></i>
                        <span>Simpan Perubahan Pengguna</span>
                    </button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>

</div>

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#roleSelect').select2({
            placeholder: '-- Pilih Peran Pengguna --',
            allowClear: true,
            width: '100%'
        }).on('change', function() {
            handleRoleChanged();
        });

        $('#cabangSelect').select2({
            placeholder: '-- Pilih Cabang Penempatan --',
            allowClear: true,
            width: '100%'
        });

        $('#jenisKelaminSelect').select2({
            placeholder: '-- Pilih Jenis Kelamin --',
            allowClear: true,
            width: '100%'
        });

        function handleRoleChanged() {
            const selectedOption = $('#roleSelect').find(':selected');
            const roleName = selectedOption.data('role') || '';
            const asterisk = $('#cabangRequiredAsterisk');
            const helpText = $('#cabangHelpText');

            if (roleName === 'Karyawan Cabang') {
                asterisk.removeClass('d-none');
                helpText.addClass('text-danger fw-semibold').removeClass('text-muted');
            } else {
                asterisk.addClass('d-none');
                helpText.removeClass('text-danger fw-semibold').addClass('text-muted');
            }
        }

        handleRoleChanged();
    });
</script>
@endpush
@endsection
