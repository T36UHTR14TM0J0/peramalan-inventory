@extends('layouts.app')

@section('title', 'Edit Permission: ' . $permission->nama_permission . ' | Wijaya Inventory')
@section('topbar_title', 'Edit Hak Akses Granular')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    /* Custom Select2 Styling - Clean & Modern */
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
    .select2-search--dropdown .select2-search__field:focus {
        border-color: #3B82F6;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
        outline: none;
    }
    .select2-results__option {
        padding: 7px 12px;
        font-size: 12px;
    }
    .select2-results__group {
        background: #F1F5F9;
        color: #172B4D;
        font-weight: 700;
        font-size: 11.5px;
        padding: 6px 12px;
        border-bottom: 1px solid #E2E8F0;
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
<div class="permission-form-wrapper">

    <!-- PAGE HEADER REUSABLE (COMPACT CARD) -->
    <x-page-header
        title="Edit Hak Akses"
        :subtitle="'Ubah parameter dan tautan menu navigasi untuk izin: ' . $permission->nama_permission"
        icon="bi-pencil-square"
        category="Manajemen Hak Akses"
    >
        <span class="badge bg-slate-100 text-slate-700 border px-2.5 py-1.5 rounded-2 small" style="font-size: 11px;">
            ID Permission: #{{ $permission->id }}
        </span>
    </x-page-header>

    <!-- FORM CARD -->
    <form method="POST" action="{{ route('permissions.update', $permission->id) }}" id="editPermissionForm" novalidate>
        @csrf
        @method('PUT')

        <x-card
            :title="'Parameter: ' . $permission->nama_permission"
            subtitle="Perubahan nama dan tautan menu akan otomatis tersinkronisasi pada pohon hierarki hak akses role."
            icon="bi-sliders"
        >
            <div class="row g-3 g-md-4">
                <!-- Kode Permission -->
                <div class="col-md-6">
                    <x-input
                        name="nama_permission"
                        label="Kode Hak Akses (Permission Key)"
                        icon="bi-key"
                        :value="$permission->nama_permission"
                        required="true"
                    />
                </div>

                <!-- Pilihan Menu Terkait (Select2) -->
                <div class="col-md-6">
                    <div class="form-group mb-0">
                        <label for="menuIdSelect" class="form-label fw-semibold text-slate-800 small mb-1" style="font-size: 11.5px;">
                            Menu Navigasi Terkait (Select2)
                        </label>
                        <select
                            name="menu_id"
                            id="menuIdSelect"
                            class="form-select @error('menu_id') is-invalid @enderror"
                        >
                            <option value="">-- Tanpa Menu (Izin Global) --</option>
                            @php
                                $topMenus = $menus->whereNull('parent_id');
                            @endphp
                            @foreach($topMenus as $top)
                                @php
                                    $children = $menus->where('parent_id', $top->id);
                                @endphp
                                @if($children->isNotEmpty())
                                    <optgroup label="Modul: {{ $top->nama_menu }}">
                                        @foreach($children as $ch)
                                            <option value="{{ $ch->id }}" {{ old('menu_id', $permission->menu_id) == $ch->id ? 'selected' : '' }}>
                                                {{ $ch->nama_menu }} ({{ $ch->route_name ?: 'Sub-menu' }})
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @else
                                    <option value="{{ $top->id }}" {{ old('menu_id', $permission->menu_id) == $top->id ? 'selected' : '' }}>
                                        {{ $top->nama_menu }} (Menu Utama)
                                    </option>
                                @endif
                            @endforeach
                        </select>
                        <div class="form-text text-muted" style="font-size: 11px;">
                            Ketik nama menu untuk mencari dengan cepat menggunakan Select2.
                        </div>
                        @error('menu_id')
                            <div class="text-danger fw-semibold mt-1" style="font-size: 11px;">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Deskripsi Hak Akses -->
                <div class="col-12">
                    <x-input
                        name="deskripsi"
                        label="Deskripsi Otoritas"
                        icon="bi-card-text"
                        :value="$permission->deskripsi"
                        placeholder="Jelaskan fungsi atau aksi yang dapat dilakukan oleh pemegang izin ini..."
                    />
                </div>
            </div>

            <!-- CARD FOOTER (SEPARATED & SPACIOUS) -->
            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                    <a href="{{ route('permissions.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                    <button type="submit" form="editPermissionForm" class="btn-primary-gradient">
                        <i class="bi bi-check2-circle fs-6"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>

</div>

<style>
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
        padding: 7px 20px;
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
</style>

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#menuIdSelect').select2({
            placeholder: '-- Pilih Menu Terkait --',
            allowClear: true,
            width: '100%'
        });
    });
</script>
@endpush
@endsection
