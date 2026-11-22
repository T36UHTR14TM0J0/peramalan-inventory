<aside class="sidebar" id="sidebar">

    <!-- BRAND -->
    <div class="brand">
        <img src="{{ asset('images/logo-wijaya.png') }}" alt="Logo Wijaya">

        <div>
            <div class="brand-name">WIJAYA INVENTORY</div>
            <div class="brand-subtitle">Portal Terpadu Multi-Peran</div>
        </div>
    </div>

    @if(isset($sidebarMenus) && $sidebarMenus->isNotEmpty())
        @foreach($sidebarMenus as $menu)
            @if($menu->children->isNotEmpty())
                <!-- SECTION LABEL -->
                <div class="menu-label">{{ strtoupper($menu->nama_menu) }}</div>

                @foreach($menu->children as $child)
                    @php
                        $childUrl = '#';
                        $isChildActive = false;
                        if (!empty($child->route_name)) {
                            if (\Illuminate\Support\Facades\Route::has($child->route_name)) {
                                $childUrl = route($child->route_name);
                                $isChildActive = request()->routeIs($child->route_name . '*');
                            } else {
                                $childUrl = url($child->route_name);
                                $isChildActive = request()->is(ltrim($child->route_name, '/') . '*');
                            }
                        }
                    @endphp
                    <a href="{{ $childUrl }}"
                       class="menu-link {{ $isChildActive ? 'active' : '' }}"
                       data-title="{{ $child->nama_menu }}"
                       title="{{ $child->nama_menu }}">
                        <i class="bi {{ $child->icon ?? 'bi-dot' }}"></i>
                        <span>{{ $child->nama_menu }}</span>
                    </a>
                @endforeach
            @else
                @php
                    $menuUrl = '#';
                    $isMenuActive = false;
                    if (!empty($menu->route_name)) {
                        if ($menu->route_name === 'dashboard') {
                            $menuUrl = url('/Admin');
                            $isMenuActive = request()->is('Admin*') || request()->is('dashboard*') || (request()->is('/') && !request()->has('tab'));
                        } elseif (\Illuminate\Support\Facades\Route::has($menu->route_name)) {
                            $menuUrl = route($menu->route_name);
                            $isMenuActive = request()->routeIs($menu->route_name . '*');
                        } else {
                            $menuUrl = url($menu->route_name);
                            $isMenuActive = request()->is(ltrim($menu->route_name, '/') . '*');
                        }
                    }
                @endphp
                <a href="{{ $menuUrl }}"
                   class="menu-link {{ $isMenuActive ? 'active' : '' }}"
                   data-title="{{ $menu->nama_menu }}"
                   title="{{ $menu->nama_menu }}">
                    <i class="bi {{ $menu->icon ?? 'bi-grid-1x2' }}"></i>
                    <span>{{ $menu->nama_menu }}</span>
                </a>
            @endif
        @endforeach
    @else
        <!-- FALLBACK DEFAULT MENU -->
        <div class="menu-label">PORTAL UTAMA</div>

        <a href="{{ url('/Admin') }}"
           class="menu-link {{ request()->is('Admin*') || request()->is('dashboard*') || (request()->is('/') && !request()->has('tab')) ? 'active' : '' }}"
           data-title="Dashboard Terpadu"
           title="Dashboard Terpadu">
            <i class="bi bi-grid-1x2"></i>
            <span>Dashboard Terpadu</span>
        </a>

        <div class="menu-label">ADMIN PUSAT</div>

        <a href="{{ url('/voucher') }}"
           class="menu-link {{ request()->is('voucher*') ? 'active' : '' }}"
           data-title="Data Master Voucher"
           title="Data Master Voucher">
            <i class="bi bi-ticket-perforated"></i>
            <span>Data Master Voucher</span>
        </a>

        <a href="{{ url('/distribusi-stok') }}"
           class="menu-link {{ request()->is('distribusi-stok*') ? 'active' : '' }}"
           data-title="Distribusi Stok"
           title="Distribusi Stok">
            <i class="bi bi-truck"></i>
            <span>Distribusi Stok</span>
        </a>

        <a href="{{ url('/cabang') }}"
           class="menu-link {{ request()->is('cabang*') ? 'active' : '' }}"
           data-title="Data Cabang"
           title="Data Cabang">
            <i class="bi bi-building"></i>
            <span>Data Cabang</span>
        </a>

        <div class="menu-label">KARYAWAN CABANG</div>

        <a href="{{ url('/karyawan/penerimaan') }}"
           class="menu-link {{ request()->is('karyawan/penerimaan*') ? 'active' : '' }}"
           data-title="Penerimaan Stok"
           title="Penerimaan Stok">
            <i class="bi bi-box-arrow-in-down"></i>
            <span>Penerimaan Stok</span>
        </a>

        <a href="{{ url('/karyawan/voucher') }}"
           class="menu-link {{ request()->is('karyawan/voucher*') ? 'active' : '' }}"
           data-title="Daftar Voucher Cabang"
           title="Daftar Voucher Cabang">
            <i class="bi bi-card-checklist"></i>
            <span>Daftar Voucher Cabang</span>
        </a>

        <a href="{{ url('/karyawan/stok') }}"
           class="menu-link {{ request()->is('karyawan/stok*') ? 'active' : '' }}"
           data-title="Stok Cabang"
           title="Stok Cabang">
            <i class="bi bi-boxes"></i>
            <span>Stok Cabang</span>
        </a>

        <div class="menu-label">OWNER  MONITORING</div>

        <a href="{{ url('/owner') }}"
           class="menu-link {{ request()->is('owner*') ? 'active' : '' }}"
           data-title="Monitoring  Peramalan"
           title="Monitoring  Peramalan">
            <i class="bi bi-graph-up-arrow"></i>
            <span>Monitoring  Peramalan</span>
        </a>
    @endif

    <!-- SIDEBAR FOOTER -->
    <div class="sidebar-footer">
        <div><strong>Wijaya Inventory</strong></div>
        <div class="small">
            @if(auth()->check() && auth()->user()->cabang)
                {{ auth()->user()->cabang->nama_cabang }}
            @else
                Pusat &middot; Cabang &middot; Owner
            @endif
        </div>
        <div class="text-white-50 mt-1">
            @if(auth()->check())
                Role: <strong>{{ auth()->user()->role?->nama_role ?? 'Karyawan' }}</strong>
            @else
                Versi 1.0 (Terpadu)
            @endif
        </div>
    </div>

</aside>
