@extends('layouts.app')

@section('title', 'Tambah Menu Baru | Wijaya Inventory')
@section('topbar_title', 'Konfigurasi Menu Navigasi')

@section('content')
<div class="menu-form-wrapper">

    <!-- PAGE HEADER REUSABLE (COMPACT CARD) -->
    <x-page-header
        title="Tambah Menu Baru"
        subtitle="Daftarkan entri menu navigasi sidebar, tentukan posisi hierarki, dan hak akses peran."
        icon="bi-plus-circle-fill"
        category="Manajemen Menu"
    />

    <!-- FORM CARD -->
    <form method="POST" action="{{ route('menus.store') }}" id="menuForm" novalidate>
        @csrf

        <x-card
            title="Parameter Menu Navigasi"
            subtitle="Lengkapi informasi menu di bawah ini. Kolom bertanda bintang (*) wajib diisi."
            icon="bi-sliders"
        >
            <div class="row g-3 g-md-4">
                <!-- Nama Menu -->
                <div class="col-md-6">
                    <x-input
                        name="nama_menu"
                        label="Nama Menu"
                        icon="bi-type"
                        placeholder="Contoh: Master Voucher, Stok Cabang..."
                        required="true"
                    />
                </div>

                <!-- Menu Induk (Parent) -->
                <div class="col-md-6">
                    <x-select
                        name="parent_id"
                        label="Menu Induk (Parent)"
                        icon="bi-diagram-2"
                    >
                        <option value="">-- Menu Utama (Top-Level Header) --</option>
                        @foreach($parentMenus as $parent)
                            <option value="{{ $parent->id }}" {{ (old('parent_id', request('parent_id')) == $parent->id) ? 'selected' : '' }}>
                                📁 {{ $parent->nama_menu }}
                            </option>
                        @endforeach
                    </x-select>
                </div>

                <!-- Nama Rute (Route Name) -->
                <div class="col-md-6">
                    <x-input
                        name="route_name"
                        label="Nama Rute (Route Name)"
                        icon="bi-link-45deg"
                        placeholder="Contoh: voucher.index (kosongkan jika dropdown)"
                    />
                </div>

                <!-- Icon Bootstrap dengan Live Preview -->
                <div class="col-md-6">
                    <div class="form-group mb-0">
                        <label for="iconInput" class="form-label fw-semibold text-slate-800 small mb-1 d-flex justify-content-between align-items-center" style="font-size: 11.5px;">
                            <span>Icon Bootstrap Icons</span>
                            <span class="text-muted" style="font-size: 10.5px;">Preview</span>
                        </label>
                        <div class="d-flex align-items-center gap-2">
                            <div class="input-wrapper position-relative flex-grow-1 d-flex align-items-center">
                                <i class="bi bi-palette custom-input-icon"></i>
                                <input
                                    type="text"
                                    name="icon"
                                    id="iconInput"
                                    class="form-control custom-input has-icon @error('icon') is-invalid @enderror"
                                    placeholder="Contoh: bi-ticket-perforated"
                                    value="{{ old('icon', 'bi-dot') }}"
                                >
                            </div>
                            <div class="icon-live-preview-box" id="liveIconPreviewBox" title="Pratinjau Icon">
                                <i class="bi bi-dot" id="liveIconElement"></i>
                            </div>
                        </div>
                        @error('icon')
                            <div class="text-danger fw-semibold mt-1" style="font-size: 11px;">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Urutan Tampilan -->
                <div class="col-md-6">
                    <x-input
                        type="number"
                        name="urutan"
                        label="Nomor Urutan Tampil"
                        icon="bi-sort-numeric-down"
                        value="1"
                        required="true"
                    />
                </div>

                <!-- Status Aktif Switch Card -->
                <div class="col-md-6">
                    <div class="form-group mb-0">
                        <label class="form-label fw-semibold text-slate-800 small mb-1" style="font-size: 11.5px;">Status Tampilan</label>
                        <div class="d-flex align-items-center justify-content-between p-2.5 border rounded-3 bg-white" style="height: 37px; border-color: #E2E8F0 !important;">
                            <span class="text-slate-800 fw-semibold" style="font-size: 12px;">Tampilkan di Sidebar</span>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActiveSwitch" {{ old('is_active', true) ? 'checked' : '' }}>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PENUGASAN ROLE CHECKBOX CARDS -->
                <div class="col-12 mt-2">
                    <div class="border-top pt-3">
                        <!-- AUTO PERMISSION GENERATION OPTION -->
                        <div class="p-2.5 bg-light border border-primary-subtle rounded-3 mb-3 d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-magic text-primary fs-5"></i>
                                <div>
                                    <div class="fw-semibold text-slate-900" style="font-size: 12px;">Auto-generate Hak Akses (Permission CRUD)</div>
                                    <div class="text-muted" style="font-size: 11px;">Otomatis buat permission view, create, edit, delete dan hubungkan ke role terpilih.</div>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" name="auto_permissions" value="1" id="autoPermissionsSwitch" checked>
                            </div>
                        </div>

                        <label class="form-label fw-bold text-slate-900 mb-1 d-block" style="font-size: 12px;">
                            <i class="bi bi-shield-check text-primary me-1"></i> Hak Akses Peran (Roles)
                        </label>
                        <p class="text-muted small mb-2.5" style="font-size: 11.5px;">Pilih peran yang berhak melihat dan mengakses menu ini di sidebar:</p>

                        <div class="row g-2.5">
                            @foreach($roles as $role)
                                @php
                                    $roleMeta = match($role->nama_role) {
                                        'Owner' => ['icon' => 'bi-pie-chart-fill', 'color' => '#8B5CF6'],
                                        'Admin Pusat' => ['icon' => 'bi-building-fill-gear', 'color' => '#2563EB'],
                                        'Karyawan Cabang' => ['icon' => 'bi-shop', 'color' => '#06B6D4'],
                                        default => ['icon' => 'bi-person-badge', 'color' => '#64748B'],
                                    };
                                    $isChecked = in_array($role->id, old('roles', []));
                                @endphp

                                <div class="col-md-4">
                                    <label class="role-select-card {{ $isChecked ? 'active' : '' }}" for="role_{{ $role->id }}">
                                        <input
                                            type="checkbox"
                                            name="roles[]"
                                            value="{{ $role->id }}"
                                            id="role_{{ $role->id }}"
                                            class="form-check-input role-checkbox"
                                            {{ $isChecked ? 'checked' : '' }}
                                        >
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="role-icon-box" style="background-color: {{ $roleMeta['color'] }}15; color: {{ $roleMeta['color'] }};">
                                                <i class="bi {{ $roleMeta['icon'] }}"></i>
                                            </div>
                                            <span class="fw-semibold text-slate-800" style="font-size: 12px;">{{ $role->nama_role }}</span>
                                        </div>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- CARD FOOTER (SEPARATED & SPACIOUS) -->
            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                    <a href="{{ route('menus.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                    <button type="submit" form="menuForm" class="btn-primary-gradient">
                        <i class="bi bi-check2-circle fs-6"></i>
                        <span>Simpan Menu Baru</span>
                    </button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>

</div>

<style>
    .icon-live-preview-box {
        width: 37px;
        height: 37px;
        border-radius: 8px;
        background: linear-gradient(135deg, #172B4D 0%, #203A63 100%);
        color: #FFFFFF;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        line-height: 1;
        flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(23, 43, 77, 0.2);
    }
    .icon-live-preview-box i {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
        vertical-align: 0 !important;
    }
    .icon-live-preview-box i::before {
        vertical-align: 0 !important;
        line-height: 1 !important;
    }

    /* Role Select Cards */
    .role-select-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        border: 1.5px solid #E2E8F0;
        background: #FFFFFF;
        border-radius: 9px;
        padding: 10px 14px;
        cursor: pointer;
        position: relative;
        transition: all 0.15s ease;
        user-select: none;
        width: 100%;
    }
    .role-select-card:hover {
        border-color: #93C5FD;
        background-color: #F8FAFC;
        transform: translateY(-1px);
    }
    .role-select-card.active {
        border-color: #2563EB;
        background-color: #EFF6FF;
        box-shadow: 0 0 0 2.5px rgba(37, 99, 235, 0.12);
    }
    .role-checkbox {
        margin: 0;
        width: 15px;
        height: 15px;
        cursor: pointer;
    }
    .role-icon-box {
        width: 28px;
        height: 28px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13.5px;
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
        background: linear-gradient(135deg, #1E40AF 0%, #2563EB 55%, #06B6D4 100%);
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
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.32);
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .btn-primary-gradient:hover {
        color: #FFFFFF;
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(37, 99, 235, 0.42);
        filter: brightness(1.05);
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const iconInput = document.getElementById('iconInput');
        const liveIconElement = document.getElementById('liveIconElement');

        function updateIconPreview() {
            const val = iconInput.value.trim() || 'bi-dot';
            liveIconElement.className = 'bi ' + val;
        }

        if (iconInput && liveIconElement) {
            iconInput.addEventListener('input', updateIconPreview);
            updateIconPreview();
        }

        const roleCards = document.querySelectorAll('.role-select-card');
        roleCards.forEach(card => {
            const checkbox = card.querySelector('.role-checkbox');
            if (checkbox) {
                checkbox.addEventListener('change', function () {
                    if (this.checked) {
                        card.classList.add('active');
                    } else {
                        card.classList.remove('active');
                    }
                });
            }
        });
    });
</script>
@endsection
