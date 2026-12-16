@php
    $role = auth()->user()?->role;
@endphp

<aside class="sidebar" id="sidebar">

    <!-- BRAND -->
    <div class="brand">
        <img src="{{ asset('images/logo-wijaya.png') }}" alt="Logo Wijaya">

        <div>
            <div class="brand-name">WIJAYA INVENTORY</div>
            <div class="brand-subtitle">Portal Terpadu Multi-Peran</div>
        </div>
    </div>

    <a href="{{ url('/Admin') }}"
       class="menu-link {{ request()->is('Admin*') || request()->is('dashboard*') || (request()->is('/') && !request()->has('tab')) ? 'active' : '' }}"
       data-title="Dashboard"
       title="Dashboard">
        <i class="bi bi-grid-1x2"></i>
        <span>Dashboard</span>
    </a>

    <!-- MASTER DATA -->
    <div class="menu-label">MASTER DATA</div>

    <a href="{{ route('voucher.index') }}"
       class="menu-link {{ request()->routeIs('voucher.*') ? 'active' : '' }}"
       data-title="Data Voucher"
       title="Data Voucher">
        <i class="bi bi-ticket-perforated"></i>
        <span>Data Voucher</span>
    </a>

    @if($role === 'Admin Pusat' || $role === 'Owner')
        <a href="{{ route('cabang.index') }}"
           class="menu-link {{ request()->routeIs('cabang.*') ? 'active' : '' }}"
           data-title="Data Cabang"
           title="Data Cabang">
            <i class="bi bi-shop"></i>
            <span>Data Cabang</span>
        </a>
    @endif

    <a href="{{ route('provider.index') }}"
       class="menu-link {{ request()->routeIs('provider.*') ? 'active' : '' }}"
       data-title="Jenis Provider"
       title="Jenis Provider">
        <i class="bi bi-broadcast"></i>
        <span>Jenis Provider</span>
    </a>

    <a href="{{ route('jenis-voucher.index') }}"
       class="menu-link {{ request()->routeIs('jenis-voucher.*') ? 'active' : '' }}"
       data-title="Jenis Voucher"
       title="Jenis Voucher">
        <i class="bi bi-tags"></i>
        <span>Jenis Voucher</span>
    </a>

    @if($role === 'Admin Pusat' || $role === 'Owner')
        <a href="{{ route('pemasok.index') }}"
           class="menu-link {{ request()->routeIs('pemasok.*') ? 'active' : '' }}"
           data-title="Data Pemasok"
           title="Data Pemasok">
            <i class="bi bi-truck"></i>
            <span>Data Pemasok</span>
        </a>
    @endif

    <!-- INVENTORI & DISTRIBUSI -->
    <div class="menu-label">INVENTORI &amp; DISTRIBUSI</div>

    @if($role === 'Admin Pusat' || $role === 'Owner')
        <a href="{{ route('stok-pusat.index') }}"
           class="menu-link {{ request()->routeIs('stok-pusat.*') ? 'active' : '' }}"
           data-title="Stok Gudang Pusat"
           title="Stok Gudang Pusat">
            <i class="bi bi-building-check"></i>
            <span>Stok Gudang Pusat</span>
        </a>
    @endif

    <a href="{{ route('stok-cabang.index') }}"
       class="menu-link {{ request()->routeIs('stok-cabang.*') ? 'active' : '' }}"
       data-title="Stok Cabang"
       title="Stok Cabang">
        <i class="bi bi-boxes"></i>
        <span>Stok Cabang</span>
    </a>

    <a href="{{ route('distribusi.index') }}"
       class="menu-link {{ request()->routeIs('distribusi.*') ? 'active' : '' }}"
       data-title="Distribusi Stok"
       title="Distribusi Stok">
        <i class="bi bi-arrow-left-right"></i>
        <span>Distribusi Stok</span>
    </a>

    <!-- TRANSAKSI -->
    <div class="menu-label">TRANSAKSI</div>

    @if($role === 'Admin Pusat' || $role === 'Owner')
        <a href="{{ route('pembelian.index') }}"
           class="menu-link {{ request()->routeIs('pembelian.*') ? 'active' : '' }}"
           data-title="Barang Masuk (Pusat)"
           title="Barang Masuk (Pusat)">
            <i class="bi bi-box-arrow-in-down"></i>
            <span>Barang Masuk (Pusat)</span>
        </a>
    @endif

    <a href="{{ route('penjualan.index') }}"
       class="menu-link {{ request()->routeIs('penjualan.*') ? 'active' : '' }}"
       data-title="Barang Keluar"
       title="Barang Keluar">
        <i class="bi bi-box-arrow-up-right"></i>
        <span>Barang Keluar</span>
    </a>

    @if($role === 'Admin Pusat' || $role === 'Owner')
        <a href="{{ route('peramalan.index') }}"
           class="menu-link {{ request()->routeIs('peramalan.*') ? 'active' : '' }}"
           data-title="Peramalan"
           title="Peramalan">
            <i class="bi bi-graph-up-arrow"></i>
            <span>Peramalan</span>
        </a>
    @endif

    <a href="{{ route('laporan.index') }}"
       class="menu-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}"
       data-title="Laporan"
       title="Laporan">
        <i class="bi bi-file-earmark-bar-graph"></i>
        <span>Laporan</span>
    </a>

    @if($role === 'Owner')
        <!-- PENGATURAN SISTEM -->
        <div class="menu-label">PENGATURAN SISTEM</div>

        <a href="{{ route('pengguna.index') }}"
           class="menu-link {{ request()->routeIs('pengguna.*') ? 'active' : '' }}"
           data-title="Manajemen Pengguna"
           title="Manajemen Pengguna">
            <i class="bi bi-people"></i>
            <span>Manajemen Pengguna</span>
        </a>

        <a href="{{ route('logs.index') }}"
           class="menu-link {{ request()->routeIs('logs.*') ? 'active' : '' }}"
           data-title="Log Aktivitas"
           title="Log Aktivitas">
            <i class="bi bi-journal-text"></i>
            <span>Log Aktivitas</span>
        </a>
    @endif

</aside>
