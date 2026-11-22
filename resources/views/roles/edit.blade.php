@extends('layouts.app')

@section('title', 'Atur Hak Akses: ' . $role->nama_role . ' | Wijaya Inventory')
@section('topbar_title', 'Form Otoritas Role')

@section('content')
<div class="role-form-wrapper">

    <!-- PAGE HEADER REUSABLE (COMPACT CARD) -->
    <x-page-header
        title="Atur Hak Akses: {{ $role->nama_role }}"
        subtitle="Konfigurasi izin wewenang sistem secara hierarkis terstruktur sesuai Menu Navigasi aplikasi."
        icon="bi-shield-lock-fill"
        category="Role  Hak Akses"
    />

    <!-- FORM UTAMA -->
    <form method="POST" action="{{ route('roles.update', $role->id) }}" id="roleForm" novalidate>
        @csrf
        @method('PUT')

        @php
            $isSystemRole = in_array($role->nama_role, ['Owner', 'Admin Pusat', 'Karyawan Cabang']);
            $allPermissionsCount = \App\Models\Permission::count();
        @endphp

        <!-- CARD 1: PARAMETER PERAN -->
        <x-card
            title="Parameter Peran (Role)"
            subtitle="Informasi identitas peran pengguna. Nama peran bawaan sistem dikunci demi integritas otorisasi."
            icon="bi-sliders"
        >
            <div class="row g-3 g-md-4">
                <div class="col-md-5">
                    @if($isSystemRole)
                        <div class="form-group mb-0">
                            <label class="form-label fw-semibold text-slate-800 small mb-1" style="font-size: 11.5px;">
                                Nama Peran (Role) <span class="badge bg-secondary-subtle text-secondary ms-1" style="font-size: 10px;">Bawaan Sistem</span>
                            </label>
                            <div class="input-wrapper position-relative d-flex align-items-center">
                                <i class="bi bi-lock-fill custom-input-icon text-muted"></i>
                                <input
                                    type="text"
                                    name="nama_role"
                                    class="form-control custom-input has-icon bg-light text-muted fw-bold"
                                    value="{{ $role->nama_role }}"
                                    readonly
                                >
                            </div>
                            <div class="form-text text-muted" style="font-size: 11px;">
                                Peran inti sistem tidak dapat diubah namanya demi keamanan alur kerja otorisasi.
                            </div>
                        </div>
                    @else
                        <x-input
                            name="nama_role"
                            label="Nama Peran (Role)"
                            icon="bi-shield"
                            value="{{ old('nama_role', $role->nama_role) }}"
                            placeholder="Contoh: Supervisor Gudang, Kasir..."
                            required="true"
                        />
                    @endif
                </div>

                <div class="col-md-7">
                    <x-input
                        name="deskripsi"
                        label="Deskripsi Otoritas & Tanggung Jawab"
                        icon="bi-card-text"
                        value="{{ old('deskripsi', $role->deskripsi) }}"
                        placeholder="Jelaskan ruang lingkup wewenang dan batasan operasional pemegang peran ini..."
                    />
                </div>
            </div>
        </x-card>

        <!-- CARD 2: POHON HAK AKSES BERDASARKAN MENU (MENU-ALIGNED PERMISSION TREE) -->
        <x-card
            title="Struktur Pohon Hak Akses Berdasarkan Menu (Menu Tree)"
            subtitle="Izin hak akses dikelompokkan langsung mengikuti struktur Menu Navigasi aplikasi: Menu Utama &rarr; Sub-Menu &rarr; Aksi CRUD."
            icon="bi-diagram-3-fill"
            noPadding="true"
        >
            <!-- TREE TOOLBAR -->
            <div class="tree-toolbar p-3 bg-slate-50 border-bottom">
                <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
                    
                    <!-- Search Input Filter -->
                    <div class="tree-search-wrapper position-relative flex-grow-1" style="max-width: 480px;">
                        <i class="bi bi-search tree-search-icon"></i>
                        <input
                            type="text"
                            id="treeSearchInput"
                            class="form-control form-control-sm tree-search-input"
                            placeholder="Cari menu atau nama izin (cth: voucher.create, stok, hapus)..."
                            autocomplete="off"
                        >
                        <button type="button" id="treeSearchClear" class="btn-clear-search d-none" title="Hapus pencarian">
                            <i class="bi bi-x-circle-fill"></i>
                        </button>
                    </div>

                    <!-- Counter & Tree Control Buttons -->
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <!-- Counter Badge -->
                        <div class="tree-counter-pill d-flex align-items-center gap-1.5 px-3 py-1.5 rounded-pill bg-white border shadow-2xs">
                            <i class="bi bi-shield-check text-primary fs-6"></i>
                            <span class="small fw-semibold text-slate-700">Terpilih:</span>
                            <span id="selectedCountText" class="badge bg-primary text-white rounded-pill px-2 py-0.5" style="font-size: 11px;">0</span>
                            <span class="text-muted small">/ {{ $allPermissionsCount }} Izin</span>
                        </div>

                        <!-- Tree Action Buttons -->
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary tree-tool-btn" id="btnSelectAll" title="Pilih semua permission">
                                <i class="bi bi-check-all text-primary me-1"></i>Pilih Semua
                            </button>
                            <button type="button" class="btn btn-outline-secondary tree-tool-btn" id="btnDeselectAll" title="Batalkan semua pilihan">
                                <i class="bi bi-x-lg text-danger me-1"></i>Batal Semua
                            </button>
                        </div>

                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary tree-tool-btn" id="btnExpandAll" title="Buka semua cabang modul">
                                <i class="bi bi-arrows-expand me-1"></i>Buka Semua
                            </button>
                            <button type="button" class="btn btn-outline-secondary tree-tool-btn" id="btnCollapseAll" title="Ciutkan semua cabang modul">
                                <i class="bi bi-arrows-collapse me-1"></i>Ciutkan
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Progress bar indikator pilihan -->
                <div class="tree-progress-container mt-2.5">
                    <div class="progress" style="height: 4px; background-color: #E2E8F0;">
                        <div id="treeProgressBar" class="progress-bar bg-primary" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>

            <!-- TREE VIEWPORT CONTAINER -->
            <div class="tree-viewport p-3 p-md-4">
                <div id="noMatchMessage" class="alert alert-warning d-none text-center py-4 mb-0">
                    <i class="bi bi-search fs-2 text-warning d-block mb-2"></i>
                    <h6 class="fw-bold mb-1">Tidak Ada Menu atau Hak Akses yang Cocok</h6>
                    <p class="text-secondary small mb-0">Silakan sesuaikan kata kunci pencarian Anda.</p>
                </div>

                <div class="tree-root-container">
                    @foreach($menus as $topMenu)
                        @php
                            $parentSlug = Str::slug($topMenu->nama_menu . '-' . $topMenu->id);
                            $hasChildren = $topMenu->children->isNotEmpty();
                            
                            // Hitung total izin di seluruh cabang menu utama ini
                            $topPermissionsCount = $topMenu->permissions->count() + $topMenu->children->sum(fn($c) => $c->permissions->count());
                        @endphp

                        <!-- LEVEL 1: MENU UTAMA (PARENT NODE) -->
                        <div class="tree-parent-card mb-3.5" data-parent-slug="{{ $parentSlug }}" data-parent-name="{{ strtolower($topMenu->nama_menu) }}">
                            
                            <!-- PARENT HEADER -->
                            <div class="tree-parent-header d-flex align-items-center justify-content-between p-2.5 px-3 rounded-3">
                                <div class="d-flex align-items-center gap-2 flex-grow-1 tree-toggle-trigger" data-toggle-target="parentContainer_{{ $parentSlug }}">
                                    <button type="button" class="btn-tree-chevron" id="chevronParent_{{ $parentSlug }}" aria-label="Toggle {{ $topMenu->nama_menu }}">
                                        <i class="bi bi-chevron-down"></i>
                                    </button>

                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="tree-parent-title">{{ $topMenu->nama_menu }}</span>
                                        <span class="badge tree-counter-badge badge-neutral" id="badgeParent_{{ $parentSlug }}">
                                            0/{{ $topPermissionsCount }} Izin
                                        </span>
                                    </div>
                                </div>

                                <!-- Master Checkbox Parent Menu -->
                                <div class="tree-parent-actions ps-2">
                                    <div class="form-check m-0 d-flex align-items-center gap-2">
                                        <input
                                            type="checkbox"
                                            class="form-check-input parent-master-check"
                                            id="masterParent_{{ $parentSlug }}"
                                            data-parent-slug="{{ $parentSlug }}"
                                        >
                                        <label class="form-check-label small fw-bold text-slate-800 user-select-none d-none d-sm-inline" for="masterParent_{{ $parentSlug }}">
                                            Pilih Seluruh Modul
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- PARENT CONTENT CONTAINER -->
                            <div class="tree-parent-content show mt-2" id="parentContainer_{{ $parentSlug }}">
                                
                                @if($hasChildren)
                                    <!-- SUB-MENUS (LEVEL 2) -->
                                    <div class="tree-submenu-container ps-3 ps-md-4">
                                        @foreach($topMenu->children as $childMenu)
                                            @php
                                                $subSlug = Str::slug($childMenu->nama_menu . '-' . $childMenu->id);
                                                $childPermissionsCount = $childMenu->permissions->count();
                                            @endphp

                                            <div class="tree-submenu-card mb-2.5" data-parent-slug="{{ $parentSlug }}" data-sub-slug="{{ $subSlug }}" data-sub-name="{{ strtolower($childMenu->nama_menu) }}">
                                                
                                                <!-- SUB-MENU HEADER -->
                                                <div class="tree-submenu-header d-flex align-items-center justify-content-between p-2 px-3 rounded-2">
                                                    <div class="d-flex align-items-center gap-2 flex-grow-1 tree-toggle-trigger" data-toggle-target="subContainer_{{ $subSlug }}">
                                                        <button type="button" class="btn-tree-chevron" id="chevronSub_{{ $subSlug }}" aria-label="Toggle {{ $childMenu->nama_menu }}">
                                                            <i class="bi bi-chevron-down"></i>
                                                        </button>

                                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                                            <span class="tree-submenu-title">{{ $childMenu->nama_menu }}</span>
                                                            <span class="badge tree-counter-badge badge-neutral" id="badgeSub_{{ $subSlug }}">
                                                                0/{{ $childPermissionsCount }} Izin
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <!-- Master Checkbox Sub-Menu -->
                                                    <div class="tree-sub-actions ps-2">
                                                        <div class="form-check m-0 d-flex align-items-center gap-1.5">
                                                            <input
                                                                type="checkbox"
                                                                class="form-check-input sub-master-check"
                                                                id="masterSub_{{ $subSlug }}"
                                                                data-parent-slug="{{ $parentSlug }}"
                                                                data-sub-slug="{{ $subSlug }}"
                                                            >
                                                            <label class="form-check-label small fw-semibold text-slate-700 user-select-none d-none d-md-inline" for="masterSub_{{ $subSlug }}">
                                                                Pilih Menu
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- PERMISSIONS LEAVES (LEVEL 3) -->
                                                <div class="tree-leaves-container show mt-1" id="subContainer_{{ $subSlug }}">
                                                    <div class="tree-branch-trunk">
                                                        @forelse($childMenu->permissions as $perm)
                                                            @php
                                                                $isChecked = in_array($perm->id, old('permissions', $rolePermissionIds));
                                                                $actionKey = str_contains($perm->nama_permission, '.') ? substr(strrchr($perm->nama_permission, '.'), 1) : $perm->nama_permission;
                                                                
                                                                $actionBadgeClass = match(strtolower($actionKey)) {
                                                                    'view' => 'badge-action-view',
                                                                    'create', 'ajukan' => 'badge-action-create',
                                                                    'edit', 'konfirmasi', 'kirim' => 'badge-action-edit',
                                                                    'delete' => 'badge-action-delete',
                                                                    'manage' => 'badge-action-manage',
                                                                    'export' => 'badge-action-export',
                                                                    default => 'badge-action-default',
                                                                };
                                                            @endphp

                                                            <div class="tree-leaf-item {{ $isChecked ? 'is-selected' : '' }}"
                                                                 data-parent-slug="{{ $parentSlug }}"
                                                                 data-sub-slug="{{ $subSlug }}"
                                                                 data-perm-id="{{ $perm->id }}"
                                                                 data-search="{{ strtolower($perm->nama_permission . ' ' . $perm->deskripsi . ' ' . $childMenu->nama_menu . ' ' . $topMenu->nama_menu) }}">
                                                                
                                                                <div class="tree-connector-elbow"></div>

                                                                <div class="tree-leaf-content d-flex align-items-center justify-content-between flex-wrap gap-2">
                                                                    <div class="d-flex align-items-center gap-2.5">
                                                                        <input
                                                                            class="form-check-input perm-check"
                                                                            type="checkbox"
                                                                            name="permissions[]"
                                                                            value="{{ $perm->id }}"
                                                                            id="perm_{{ $perm->id }}"
                                                                            data-parent-slug="{{ $parentSlug }}"
                                                                            data-sub-slug="{{ $subSlug }}"
                                                                            {{ $isChecked ? 'checked' : '' }}
                                                                        >
                                                                        <span class="badge-action {{ $actionBadgeClass }}">
                                                                            {{ strtoupper($actionKey) }}
                                                                        </span>
                                                                        <label class="tree-perm-code mb-0 user-select-none" for="perm_{{ $perm->id }}">
                                                                            {{ $perm->nama_permission }}
                                                                        </label>
                                                                    </div>
                                                                    <div class="tree-perm-desc text-muted small">
                                                                        {{ $perm->deskripsi ?: 'Hak akses wewenang menu' }}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @empty
                                                            <div class="text-muted small fst-italic py-1 px-3">
                                                                Belum ada permission granular yang terdaftar di menu ini.
                                                            </div>
                                                        @endforelse
                                                    </div>
                                                </div>

                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <!-- DIRECT PERMISSIONS PADA MENU TINGKAT ATAS (TANPA SUB-MENU) -->
                                    <div class="tree-leaves-container show ps-3 ps-md-4" id="directLeaves_{{ $parentSlug }}">
                                        <div class="tree-branch-trunk">
                                            @forelse($topMenu->permissions as $perm)
                                                @php
                                                    $isChecked = in_array($perm->id, old('permissions', $rolePermissionIds));
                                                    $actionKey = str_contains($perm->nama_permission, '.') ? substr(strrchr($perm->nama_permission, '.'), 1) : $perm->nama_permission;
                                                    
                                                    $actionBadgeClass = match(strtolower($actionKey)) {
                                                        'view' => 'badge-action-view',
                                                        'create', 'ajukan' => 'badge-action-create',
                                                        'edit', 'konfirmasi', 'kirim' => 'badge-action-edit',
                                                        'delete' => 'badge-action-delete',
                                                        'manage' => 'badge-action-manage',
                                                        'export' => 'badge-action-export',
                                                        default => 'badge-action-default',
                                                    };
                                                @endphp

                                                <div class="tree-leaf-item {{ $isChecked ? 'is-selected' : '' }}"
                                                     data-parent-slug="{{ $parentSlug }}"
                                                     data-sub-slug="{{ $parentSlug }}"
                                                     data-perm-id="{{ $perm->id }}"
                                                     data-search="{{ strtolower($perm->nama_permission . ' ' . $perm->deskripsi . ' ' . $topMenu->nama_menu) }}">
                                                    
                                                    <div class="tree-connector-elbow"></div>

                                                    <div class="tree-leaf-content d-flex align-items-center justify-content-between flex-wrap gap-2">
                                                        <div class="d-flex align-items-center gap-2.5">
                                                            <input
                                                                class="form-check-input perm-check"
                                                                type="checkbox"
                                                                name="permissions[]"
                                                                value="{{ $perm->id }}"
                                                                id="perm_{{ $perm->id }}"
                                                                data-parent-slug="{{ $parentSlug }}"
                                                                data-sub-slug="{{ $parentSlug }}"
                                                                {{ $isChecked ? 'checked' : '' }}
                                                            >
                                                            <span class="badge-action {{ $actionBadgeClass }}">
                                                                {{ strtoupper($actionKey) }}
                                                            </span>
                                                            <label class="tree-perm-code mb-0 user-select-none" for="perm_{{ $perm->id }}">
                                                                {{ $perm->nama_permission }}
                                                            </label>
                                                        </div>
                                                        <div class="tree-perm-desc text-muted small">
                                                            {{ $perm->deskripsi ?: 'Hak akses wewenang menu' }}
                                                        </div>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="text-muted small fst-italic py-1 px-3">
                                                    Belum ada permission granular yang terdaftar di menu ini.
                                                </div>
                                            @endforelse
                                        </div>
                                    </div>
                                @endif

                            </div>

                        </div>
                    @endforeach

                    <!-- JIKA ADA PERMISSION GLOBAL (BELUM DIKAITKAN KE MENU TERTENTU) -->
                    @if($unassignedPermissions->isNotEmpty())
                        @php
                            $unassignedSlug = 'global-extra-permissions';
                        @endphp
                        <div class="tree-parent-card mb-3.5" data-parent-slug="{{ $unassignedSlug }}" data-parent-name="izin tambahan lainnya">
                            <div class="tree-parent-header d-flex align-items-center justify-content-between p-2.5 px-3 rounded-3">
                                <div class="d-flex align-items-center gap-2 flex-grow-1 tree-toggle-trigger" data-toggle-target="parentContainer_{{ $unassignedSlug }}">
                                    <button type="button" class="btn-tree-chevron" id="chevronParent_{{ $unassignedSlug }}">
                                        <i class="bi bi-chevron-down"></i>
                                    </button>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="tree-parent-title">Izin Tambahan & Global</span>
                                        <span class="badge tree-counter-badge badge-neutral" id="badgeParent_{{ $unassignedSlug }}">
                                            0/{{ $unassignedPermissions->count() }} Izin
                                        </span>
                                    </div>
                                </div>
                                <div class="tree-parent-actions ps-2">
                                    <div class="form-check m-0 d-flex align-items-center gap-2">
                                        <input type="checkbox" class="form-check-input parent-master-check" id="masterParent_{{ $unassignedSlug }}" data-parent-slug="{{ $unassignedSlug }}">
                                        <label class="form-check-label small fw-bold text-slate-800 user-select-none d-none d-sm-inline" for="masterParent_{{ $unassignedSlug }}">Pilih Semua</label>
                                    </div>
                                </div>
                            </div>
                            <div class="tree-parent-content show mt-2 ps-3 ps-md-4" id="parentContainer_{{ $unassignedSlug }}">
                                <div class="tree-branch-trunk">
                                    @foreach($unassignedPermissions as $perm)
                                        @php
                                            $isChecked = in_array($perm->id, old('permissions', $rolePermissionIds));
                                        @endphp
                                        <div class="tree-leaf-item {{ $isChecked ? 'is-selected' : '' }}"
                                             data-parent-slug="{{ $unassignedSlug }}"
                                             data-sub-slug="{{ $unassignedSlug }}"
                                             data-perm-id="{{ $perm->id }}"
                                             data-search="{{ strtolower($perm->nama_permission . ' ' . $perm->deskripsi) }}">
                                            <div class="tree-connector-elbow"></div>
                                            <div class="tree-leaf-content d-flex align-items-center justify-content-between flex-wrap gap-2">
                                                <div class="d-flex align-items-center gap-2.5">
                                                    <input class="form-check-input perm-check" type="checkbox" name="permissions[]" value="{{ $perm->id }}" id="perm_{{ $perm->id }}" data-parent-slug="{{ $unassignedSlug }}" data-sub-slug="{{ $unassignedSlug }}" {{ $isChecked ? 'checked' : '' }}>
                                                    <span class="badge-action badge-action-default">GLOBAL</span>
                                                    <label class="tree-perm-code mb-0 user-select-none" for="perm_{{ $perm->id }}">{{ $perm->nama_permission }}</label>
                                                </div>
                                                <div class="tree-perm-desc text-muted small">{{ $perm->deskripsi }}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                </div>
            </div>

            <!-- CARD FOOTER (SEPARATED & SPACIOUS) -->
            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                    <a href="{{ route('roles.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali ke Daftar Role</span>
                    </a>
                    <button type="submit" form="roleForm" class="btn-primary-gradient">
                        <i class="bi bi-check2-circle fs-6"></i>
                        <span>Simpan Hak Akses</span>
                    </button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>

</div>

<style>
    /* Wrapper & General */
    .role-form-wrapper {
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

    /* Tree Toolbar */
    .tree-toolbar {
        background-color: #F8FAFC;
    }
    .tree-search-wrapper {
        position: relative;
    }
    .tree-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94A3B8;
        font-size: 12px;
        line-height: 1;
        pointer-events: none;
    }
    .tree-search-input {
        padding-left: 32px;
        padding-right: 32px;
        border-radius: 8px;
        border: 1px solid #CBD5E1;
        font-size: 12px;
        background: #FFFFFF;
        transition: all 0.15s ease;
    }
    .tree-search-input:focus {
        border-color: #3B82F6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
    }
    .btn-clear-search {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #94A3B8;
        font-size: 13px;
        line-height: 1;
        cursor: pointer;
        padding: 0;
    }
    .btn-clear-search:hover {
        color: #475569;
    }

    .tree-tool-btn {
        font-size: 11.5px;
        font-weight: 600;
        padding: 5px 11px;
        border-color: #CBD5E1;
        background: #FFFFFF;
        color: #334155;
    }
    .tree-tool-btn:hover {
        background: #F1F5F9;
        border-color: #94A3B8;
        color: #0F172A;
    }

    /* Level 1: Tree Parent Card (Menu Utama) */
    .tree-parent-card {
        border: 1px solid #CBD5E1;
        border-radius: 11px;
        background: #FFFFFF;
        box-shadow: 0 1px 4px rgba(15, 23, 42, 0.03);
    }
    .tree-parent-header {
        background: #F1F5F9;
        border-bottom: 1px solid #E2E8F0;
        user-select: none;
    }
    .tree-parent-icon {
        width: 30px;
        height: 30px;
        border-radius: 7px;
        background: #172B4D;
        color: #FFFFFF;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13.5px;
        flex-shrink: 0;
    }
    .tree-parent-title {
        font-size: 13.5px;
        font-weight: 800;
        color: #0F172A;
        letter-spacing: -0.2px;
    }

    /* Level 2: Sub-Menu Card */
    .tree-submenu-card {
        border: 1px solid #E2E8F0;
        border-radius: 8px;
        background: #FAFAFA;
        margin-right: 8px;
    }
    .tree-submenu-header {
        background: #F8FAFC;
        border-bottom: 1px solid #E2E8F0;
        user-select: none;
    }
    .tree-sub-icon {
        width: 24px;
        height: 24px;
        border-radius: 6px;
        background: #EFF6FF;
        color: #2563EB;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        flex-shrink: 0;
    }
    .tree-submenu-title {
        font-size: 12.5px;
        font-weight: 700;
        color: #1E293B;
    }

    .btn-tree-chevron {
        background: none;
        border: none;
        padding: 0;
        width: 22px;
        height: 22px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748B;
        font-size: 12px;
        transition: transform 0.2s ease;
        border-radius: 4px;
    }
    .btn-tree-chevron:hover {
        background: #E2E8F0;
        color: #1E293B;
    }
    .btn-tree-chevron.collapsed {
        transform: rotate(-90deg);
    }
    .tree-toggle-trigger {
        cursor: pointer;
    }

    /* Badges */
    .tree-counter-badge {
        font-size: 10.5px;
        font-weight: 600;
        padding: 2px 7px;
        border-radius: 999px;
    }
    .badge-neutral {
        background: #F1F5F9;
        color: #64748B;
        border: 1px solid #E2E8F0;
    }
    .badge-partial {
        background: #EFF6FF;
        color: #2563EB;
        border: 1px solid #BFDBFE;
    }
    .badge-complete {
        background: #F0FDF4;
        color: #16A34A;
        border: 1px solid #BBF7D0;
    }

    /* Level 3: Trunk Lines & Leaves */
    .tree-branch-trunk {
        position: relative;
        margin-left: 18px;
        padding-left: 14px;
        border-left: 2px dashed #CBD5E1;
        padding-top: 5px;
        padding-bottom: 6px;
    }
    .tree-leaves-container {
        padding: 0 12px 6px 12px;
        transition: all 0.25s ease;
    }
    .tree-leaves-container.collapsed,
    .tree-parent-content.collapsed {
        display: none;
    }

    /* Tree Leaf (Permission item) */
    .tree-leaf-item {
        position: relative;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 7px;
        padding: 7px 12px;
        margin-bottom: 6px;
        transition: all 0.15s ease-in-out;
        cursor: pointer;
    }
    .tree-leaf-item:hover {
        background: #F8FAFC;
        border-color: #CBD5E1;
        transform: translateX(2px);
    }
    .tree-leaf-item.is-selected {
        background: #F0FDF4;
        border-color: #86EFAC;
        border-left: 4px solid #16A34A;
    }
    .tree-connector-elbow {
        position: absolute;
        left: -16px;
        top: 50%;
        width: 14px;
        height: 2px;
        border-top: 2px dashed #CBD5E1;
    }

    /* Action Badges */
    .badge-action {
        font-size: 9.5px;
        font-weight: 800;
        letter-spacing: 0.4px;
        padding: 2px 6px;
        border-radius: 4px;
        border: 1px solid transparent;
        display: inline-block;
    }
    .badge-action-view {
        background: #EFF6FF;
        color: #1D4ED8;
        border-color: #BFDBFE;
    }
    .badge-action-create {
        background: #F0FDF4;
        color: #15803D;
        border-color: #BBF7D0;
    }
    .badge-action-edit {
        background: #FEFCE8;
        color: #A16207;
        border-color: #FEF08A;
    }
    .badge-action-delete {
        background: #FEF2F2;
        color: #B91C1C;
        border-color: #FECACA;
    }
    .badge-action-manage {
        background: #FAF5FF;
        color: #7E22CE;
        border-color: #E9D5FF;
    }
    .badge-action-export {
        background: #ECFEFF;
        color: #0E7490;
        border-color: #A5F3FC;
    }
    .badge-action-default {
        background: #F1F5F9;
        color: #475569;
        border-color: #E2E8F0;
    }

    .tree-perm-code {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        font-size: 12px;
        font-weight: 700;
        color: #0F172A;
        cursor: pointer;
    }
    .tree-perm-desc {
        color: #64748B;
        font-size: 11.5px;
    }

    /* Indeterminate styling */
    .parent-master-check:indeterminate,
    .sub-master-check:indeterminate {
        background-color: #2563EB;
        border-color: #2563EB;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3e%3cpath fill='none' stroke='%23fff' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='M6 10h8'/%3e%3c/svg%3e");
    }
</style>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('treeSearchInput');
        const searchClear = document.getElementById('treeSearchClear');
        const noMatchMsg = document.getElementById('noMatchMessage');
        const totalSelectedText = document.getElementById('selectedCountText');
        const treeProgressBar = document.getElementById('treeProgressBar');
        const allPermCheckboxes = document.querySelectorAll('.perm-check');
        const totalPermissions = allPermCheckboxes.length;

        // 1. Sinkronisasi Status Sub-Menu
        function syncSubMenu(subSlug) {
            const subCard = document.querySelector(`.tree-submenu-card[data-sub-slug="${subSlug}"]`);
            if (!subCard) return;

            const masterSub = subCard.querySelector('.sub-master-check');
            const subBadge = subCard.querySelector(`#badgeSub_${subSlug}`);
            const checks = subCard.querySelectorAll('.perm-check');
            const total = checks.length;
            let checkedCount = 0;

            checks.forEach(chk => {
                const leaf = chk.closest('.tree-leaf-item');
                if (chk.checked) {
                    checkedCount++;
                    leaf?.classList.add('is-selected');
                } else {
                    leaf?.classList.remove('is-selected');
                }
            });

            if (masterSub) {
                if (checkedCount === 0) {
                    masterSub.checked = false;
                    masterSub.indeterminate = false;
                    if (subBadge) subBadge.className = 'badge tree-counter-badge badge-neutral';
                } else if (checkedCount === total) {
                    masterSub.checked = true;
                    masterSub.indeterminate = false;
                    if (subBadge) subBadge.className = 'badge tree-counter-badge badge-complete';
                } else {
                    masterSub.checked = false;
                    masterSub.indeterminate = true;
                    if (subBadge) subBadge.className = 'badge tree-counter-badge badge-partial';
                }
            }

            if (subBadge) subBadge.textContent = `${checkedCount}/${total} Izin`;
        }

        // 2. Sinkronisasi Status Parent Menu
        function syncParentMenu(parentSlug) {
            const parentCard = document.querySelector(`.tree-parent-card[data-parent-slug="${parentSlug}"]`);
            if (!parentCard) return;

            const masterParent = parentCard.querySelector('.parent-master-check');
            const parentBadge = parentCard.querySelector(`#badgeParent_${parentSlug}`);
            const checks = parentCard.querySelectorAll('.perm-check');
            const total = checks.length;
            let checkedCount = 0;

            checks.forEach(chk => {
                if (chk.checked) checkedCount++;
            });

            if (masterParent) {
                if (checkedCount === 0) {
                    masterParent.checked = false;
                    masterParent.indeterminate = false;
                    if (parentBadge) parentBadge.className = 'badge tree-counter-badge badge-neutral';
                } else if (checkedCount === total) {
                    masterParent.checked = true;
                    masterParent.indeterminate = false;
                    if (parentBadge) parentBadge.className = 'badge tree-counter-badge badge-complete';
                } else {
                    masterParent.checked = false;
                    masterParent.indeterminate = true;
                    if (parentBadge) parentBadge.className = 'badge tree-counter-badge badge-partial';
                }
            }

            if (parentBadge) parentBadge.textContent = `${checkedCount}/${total} Izin`;
        }

        // 3. Sinkronisasi Seluruh Hierarki
        function syncAllStates() {
            let totalChecked = 0;
            const subSlugs = new Set();
            const parentSlugs = new Set();

            allPermCheckboxes.forEach(chk => {
                if (chk.checked) totalChecked++;
                const pSlug = chk.getAttribute('data-parent-slug');
                const sSlug = chk.getAttribute('data-sub-slug');
                if (pSlug) parentSlugs.add(pSlug);
                if (sSlug) subSlugs.add(sSlug);
            });

            document.querySelectorAll('.tree-submenu-card').forEach(s => {
                subSlugs.add(s.getAttribute('data-sub-slug'));
            });
            document.querySelectorAll('.tree-parent-card').forEach(p => {
                parentSlugs.add(p.getAttribute('data-parent-slug'));
            });

            subSlugs.forEach(slug => syncSubMenu(slug));
            parentSlugs.forEach(slug => syncParentMenu(slug));

            totalSelectedText.textContent = totalChecked;
            const pct = totalPermissions > 0 ? Math.round((totalChecked / totalPermissions) * 100) : 0;
            treeProgressBar.style.width = pct + '%';
        }

        syncAllStates();

        // 4. Klik Baris Leaf Item untuk Toggle Checkbox
        document.querySelectorAll('.tree-leaf-item').forEach(item => {
            item.addEventListener('click', function (e) {
                if (e.target.tagName.toLowerCase() === 'input' || e.target.tagName.toLowerCase() === 'label') {
                    return;
                }
                const chk = item.querySelector('.perm-check');
                if (chk) {
                    chk.checked = !chk.checked;
                    syncAllStates();
                }
            });
        });

        // 5. Perm Checkbox Change
        allPermCheckboxes.forEach(chk => {
            chk.addEventListener('change', function () {
                syncAllStates();
            });
        });

        // 6. Master Checkbox Sub-Menu Toggle
        document.querySelectorAll('.sub-master-check').forEach(master => {
            master.addEventListener('change', function () {
                const subSlug = this.getAttribute('data-sub-slug');
                const subCard = document.querySelector(`.tree-submenu-card[data-sub-slug="${subSlug}"]`);
                if (subCard) {
                    const isChecked = this.checked;
                    subCard.querySelectorAll('.perm-check').forEach(chk => {
                        chk.checked = isChecked;
                    });
                    syncAllStates();
                }
            });
        });

        // 7. Master Checkbox Parent Menu Toggle
        document.querySelectorAll('.parent-master-check').forEach(master => {
            master.addEventListener('change', function () {
                const parentSlug = this.getAttribute('data-parent-slug');
                const parentCard = document.querySelector(`.tree-parent-card[data-parent-slug="${parentSlug}"]`);
                if (parentCard) {
                    const isChecked = this.checked;
                    parentCard.querySelectorAll('.perm-check').forEach(chk => {
                        chk.checked = isChecked;
                    });
                    syncAllStates();
                }
            });
        });

        // 8. Expand / Collapse Trigger
        document.querySelectorAll('.tree-toggle-trigger').forEach(trigger => {
            trigger.addEventListener('click', function (e) {
                if (e.target.tagName.toLowerCase() === 'input' || e.target.tagName.toLowerCase() === 'label') {
                    return;
                }
                const targetId = this.getAttribute('data-toggle-target');
                const container = document.getElementById(targetId);
                const chevron = this.querySelector('.btn-tree-chevron');

                if (container) {
                    const isCollapsed = container.classList.toggle('collapsed');
                    if (chevron) {
                        chevron.classList.toggle('collapsed', isCollapsed);
                    }
                }
            });
        });

        // 9. Global Control Buttons
        document.getElementById('btnSelectAll')?.addEventListener('click', function () {
            allPermCheckboxes.forEach(chk => chk.checked = true);
            syncAllStates();
        });

        document.getElementById('btnDeselectAll')?.addEventListener('click', function () {
            allPermCheckboxes.forEach(chk => chk.checked = false);
            syncAllStates();
        });

        document.getElementById('btnExpandAll')?.addEventListener('click', function () {
            document.querySelectorAll('.tree-parent-content, .tree-leaves-container').forEach(el => el.classList.remove('collapsed'));
            document.querySelectorAll('.btn-tree-chevron').forEach(el => el.classList.remove('collapsed'));
        });

        document.getElementById('btnCollapseAll')?.addEventListener('click', function () {
            document.querySelectorAll('.tree-parent-content, .tree-leaves-container').forEach(el => el.classList.add('collapsed'));
            document.querySelectorAll('.btn-tree-chevron').forEach(el => el.classList.add('collapsed'));
        });

        // 10. Live Search Filter
        function performSearch(term) {
            const query = term.toLowerCase().trim();
            let anyMatch = false;

            if (query === '') {
                searchClear.classList.add('d-none');
                noMatchMsg.classList.add('d-none');
                document.querySelectorAll('.tree-parent-card, .tree-submenu-card, .tree-leaf-item').forEach(el => el.classList.remove('d-none'));
                return;
            }

            searchClear.classList.remove('d-none');

            document.querySelectorAll('.tree-parent-card').forEach(parentCard => {
                const parentName = parentCard.getAttribute('data-parent-name') || '';
                const parentSlug = parentCard.getAttribute('data-parent-slug');
                let parentHasMatch = parentName.includes(query);
                let visibleLeavesInParent = 0;

                // Check submenus
                parentCard.querySelectorAll('.tree-submenu-card').forEach(subCard => {
                    const subName = subCard.getAttribute('data-sub-name') || '';
                    const subSlug = subCard.getAttribute('data-sub-slug');
                    let subHasMatch = subName.includes(query) || parentHasMatch;
                    let visibleLeavesInSub = 0;

                    subCard.querySelectorAll('.tree-leaf-item').forEach(leaf => {
                        const searchData = leaf.getAttribute('data-search') || '';
                        if (subHasMatch || searchData.includes(query)) {
                            leaf.classList.remove('d-none');
                            visibleLeavesInSub++;
                            visibleLeavesInParent++;
                        } else {
                            leaf.classList.add('d-none');
                        }
                    });

                    if (visibleLeavesInSub > 0 || subHasMatch) {
                        subCard.classList.remove('d-none');
                        // Auto-expand submenu
                        const subContainer = document.getElementById(`subContainer_${subSlug}`);
                        const subChevron = document.getElementById(`chevronSub_${subSlug}`);
                        subContainer?.classList.remove('collapsed');
                        subChevron?.classList.remove('collapsed');
                    } else {
                        subCard.classList.add('d-none');
                    }
                });

                // Direct leaves check
                parentCard.querySelectorAll(':scope > .tree-parent-content > .tree-leaves-container .tree-leaf-item').forEach(leaf => {
                    const searchData = leaf.getAttribute('data-search') || '';
                    if (parentHasMatch || searchData.includes(query)) {
                        leaf.classList.remove('d-none');
                        visibleLeavesInParent++;
                    } else {
                        leaf.classList.add('d-none');
                    }
                });

                if (visibleLeavesInParent > 0 || parentHasMatch) {
                    parentCard.classList.remove('d-none');
                    const parentContainer = document.getElementById(`parentContainer_${parentSlug}`);
                    const parentChevron = document.getElementById(`chevronParent_${parentSlug}`);
                    parentContainer?.classList.remove('collapsed');
                    parentChevron?.classList.remove('collapsed');
                    anyMatch = true;
                } else {
                    parentCard.classList.add('d-none');
                }
            });

            if (!anyMatch) {
                noMatchMsg.classList.remove('d-none');
            } else {
                noMatchMsg.classList.add('d-none');
            }
        }

        searchInput?.addEventListener('input', function () {
            performSearch(this.value);
        });

        searchClear?.addEventListener('click', function () {
            searchInput.value = '';
            performSearch('');
            searchInput.focus();
        });
    });
</script>
@endpush
@endsection
