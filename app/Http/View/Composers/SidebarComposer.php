<?php

namespace App\Http\View\Composers;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SidebarComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();
        $menus = $this->getMenusForRole($user?->role);

        $view->with('sidebarMenus', $menus);
        $view->with('currentUser', $user);
    }

    /**
     * Ambil daftar menu berdasarkan role user menggunakan if / else.
     */
    public function getMenusForRole(?string $role): Collection
    {
        $items = [
            $this->makeMenu('Dashboard', 'dashboard', 'bi-grid-1x2'),
        ];

        $masterChildren = [];
        $masterChildren[] = $this->makeMenu('Data Voucher', 'voucher.index', 'bi-ticket-perforated');
        if ($role === 'Admin Pusat' || $role === 'Owner') {
            $masterChildren[] = $this->makeMenu('Data Cabang', 'cabang.index', 'bi-shop');
        }
        $masterChildren[] = $this->makeMenu('Jenis Provider', 'provider.index', 'bi-broadcast');
        $masterChildren[] = $this->makeMenu('Jenis Voucher', 'jenis-voucher.index', 'bi-tags');
        if ($role === 'Admin Pusat' || $role === 'Owner') {
            $masterChildren[] = $this->makeMenu('Data Pemasok', 'pemasok.index', 'bi-truck');
        }
        $items[] = $this->makeMenu('Master Data', null, 'bi-database', $masterChildren);

        $stokChildren = [];
        if ($role === 'Admin Pusat' || $role === 'Owner') {
            $stokChildren[] = $this->makeMenu('Stok Gudang Pusat', 'stok-pusat.index', 'bi-building-check');
        }
        $stokChildren[] = $this->makeMenu('Stok Cabang', 'stok-cabang.index', 'bi-boxes');
        $stokChildren[] = $this->makeMenu('Distribusi Stok', 'distribusi.index', 'bi-arrow-left-right');
        $items[] = $this->makeMenu('Inventori & Distribusi', null, 'bi-box-seam', $stokChildren);

        $transaksiChildren = [];
        if ($role === 'Admin Pusat' || $role === 'Owner') {
            $transaksiChildren[] = $this->makeMenu('Barang Masuk (Pusat)', 'pembelian.index', 'bi-box-arrow-in-down');
        }
        $transaksiChildren[] = $this->makeMenu('Barang Keluar', 'penjualan.index', 'bi-box-arrow-up-right');
        $items[] = $this->makeMenu('Transaksi', null, 'bi-cash-coin', $transaksiChildren);

        if ($role === 'Admin Pusat' || $role === 'Owner') {
            $items[] = $this->makeMenu('Peramalan', 'peramalan.index', 'bi-graph-up-arrow');
        }
        $items[] = $this->makeMenu('Laporan & Audit', 'laporan.index', 'bi-file-earmark-bar-graph');

        if ($role === 'Owner') {
            $items[] = $this->makeMenu('Pengaturan Sistem', null, 'bi-gear-wide-connected', [
                $this->makeMenu('Manajemen Pengguna', 'pengguna.index', 'bi-people'),
                $this->makeMenu('Log Aktivitas', 'logs.index', 'bi-journal-text'),
            ]);
        }

        return collect($items);
    }

    private function makeMenu(string $namaMenu, ?string $routeName, string $icon, array $children = []): object
    {
        return (object) [
            'nama_menu' => $namaMenu,
            'route_name' => $routeName,
            'icon' => $icon,
            'children' => collect($children),
        ];
    }
}
