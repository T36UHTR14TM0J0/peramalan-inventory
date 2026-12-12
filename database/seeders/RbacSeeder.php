<?php

namespace Database\Seeders;

use App\Models\Cabang;
use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles
        $roles = [
            'Owner' => 'Pemilik bisnis dengan akses monitoring, laporan eksekutif, dan analitik.',
            'Admin Pusat' => 'Pengelola operasional pusat, master data, inventori, dan persetujuan distribusi.',
            'Karyawan Cabang' => 'Staf operasional cabang untuk pengajuan stok, penerimaan, dan penjualan.',
        ];

        $roleModels = [];
        foreach ($roles as $nama => $deskripsi) {
            $roleModels[$nama] = Role::firstOrCreate(
                ['nama_role' => $nama],
                ['deskripsi' => $deskripsi]
            );
        }

        // 2. Dynamic Menus Tree
        $menuTree = [
            [
                'nama_menu' => 'Dashboard',
                'route_name' => 'dashboard',
                'icon' => 'bi-speedometer2',
                'urutan' => 1,
                'roles' => ['Owner', 'Admin Pusat', 'Karyawan Cabang'],
            ],
            [
                'nama_menu' => 'Master Data',
                'route_name' => null,
                'icon' => 'bi-database',
                'urutan' => 2,
                'roles' => ['Admin Pusat', 'Owner', 'Karyawan Cabang'],
                'children' => [
                    ['nama_menu' => 'Data Voucher', 'route_name' => 'voucher.index', 'icon' => 'bi-ticket-perforated', 'urutan' => 1, 'roles' => ['Admin Pusat', 'Owner', 'Karyawan Cabang']],
                    ['nama_menu' => 'Data Cabang', 'route_name' => 'cabang.index', 'icon' => 'bi-shop', 'urutan' => 2, 'roles' => ['Admin Pusat', 'Owner']],
                    ['nama_menu' => 'Data Pemasok', 'route_name' => 'pemasok.index', 'icon' => 'bi-truck', 'urutan' => 3, 'roles' => ['Admin Pusat', 'Owner']],
                    ['nama_menu' => 'Provider & Jenis', 'route_name' => 'provider.index', 'icon' => 'bi-tags', 'urutan' => 4, 'roles' => ['Admin Pusat', 'Owner', 'Karyawan Cabang']],
                ],
            ],
            [
                'nama_menu' => 'Inventori & Distribusi',
                'route_name' => null,
                'icon' => 'bi-boxes',
                'urutan' => 3,
                'roles' => ['Admin Pusat', 'Owner', 'Karyawan Cabang'],
                'children' => [
                    ['nama_menu' => 'Stok Gudang Pusat', 'route_name' => 'stok-pusat.index', 'icon' => 'bi-box-seam', 'urutan' => 1, 'roles' => ['Admin Pusat', 'Owner']],
                    ['nama_menu' => 'Distribusi Stok', 'route_name' => 'distribusi-stok', 'icon' => 'bi-send', 'urutan' => 2, 'roles' => ['Admin Pusat', 'Owner', 'Karyawan Cabang']],
                    ['nama_menu' => 'Stok Cabang', 'route_name' => 'karyawan.stok', 'icon' => 'bi-shop-window', 'urutan' => 3, 'roles' => ['Owner', 'Karyawan Cabang']],
                ],
            ],
            [
                'nama_menu' => 'Transaksi',
                'route_name' => null,
                'icon' => 'bi-cash-coin',
                'urutan' => 4,
                'roles' => ['Admin Pusat', 'Owner', 'Karyawan Cabang'],
                'children' => [
                    ['nama_menu' => 'Barang Masuk (Pusat)', 'route_name' => 'pembelian.index', 'icon' => 'bi-box-arrow-in-down', 'urutan' => 1, 'roles' => ['Admin Pusat', 'Owner']],
                    ['nama_menu' => 'Barang Keluar', 'route_name' => 'penjualan.index', 'icon' => 'bi-box-arrow-up-right', 'urutan' => 2, 'roles' => ['Admin Pusat', 'Owner', 'Karyawan Cabang']],
                ],
            ],
            [
                'nama_menu' => 'Peramalan',
                'route_name' => 'peramalan.index',
                'icon' => 'bi-graph-up-arrow',
                'urutan' => 5,
                'roles' => ['Owner', 'Admin Pusat', 'Karyawan Cabang'],
            ],
            [
                'nama_menu' => 'Laporan & Audit',
                'route_name' => null,
                'icon' => 'bi-file-earmark-bar-graph',
                'urutan' => 6,
                'roles' => ['Owner', 'Admin Pusat', 'Karyawan Cabang'],
                'children' => [
                    ['nama_menu' => 'Laporan Terpadu', 'route_name' => 'laporan.index', 'icon' => 'bi-clipboard-data', 'urutan' => 1, 'roles' => ['Owner', 'Admin Pusat', 'Karyawan Cabang']],
                    ['nama_menu' => 'Log Aktivitas', 'route_name' => 'logs.index', 'icon' => 'bi-clock-history', 'urutan' => 2, 'roles' => ['Owner']],
                ],
            ],
            [
                'nama_menu' => 'Pengaturan Sistem',
                'route_name' => null,
                'icon' => 'bi-gear',
                'urutan' => 7,
                'roles' => ['Owner'],
                'children' => [
                    ['nama_menu' => 'Manajemen Pengguna', 'route_name' => 'pengguna.index', 'icon' => 'bi-people', 'urutan' => 1, 'roles' => ['Owner']],
                    ['nama_menu' => 'Role & Hak Akses', 'route_name' => 'roles.index', 'icon' => 'bi-shield-lock', 'urutan' => 2, 'roles' => ['Owner']],
                    ['nama_menu' => 'Manajemen Permission', 'route_name' => 'permissions.index', 'icon' => 'bi-key', 'urutan' => 3, 'roles' => ['Owner']],
                    ['nama_menu' => 'Manajemen Menu', 'route_name' => 'menus.index', 'icon' => 'bi-list-ul', 'urutan' => 4, 'roles' => ['Owner']],
                ],
            ],
        ];

        $menuModels = [];
        foreach ($menuTree as $item) {
            $menu = Menu::firstOrCreate(
                ['nama_menu' => $item['nama_menu'], 'parent_id' => null],
                [
                    'route_name' => $item['route_name'],
                    'icon' => $item['icon'],
                    'urutan' => $item['urutan'],
                    'is_active' => true,
                ]
            );
            $menuModels[$item['nama_menu']] = $menu;

            // Sync roles
            $roleIds = collect($item['roles'])->map(fn ($r) => $roleModels[$r]->id);
            $menu->roles()->sync($roleIds);

            if (! empty($item['children'])) {
                foreach ($item['children'] as $child) {
                    $childMenu = Menu::firstOrCreate(
                        ['nama_menu' => $child['nama_menu'], 'parent_id' => $menu->id],
                        [
                            'route_name' => $child['route_name'],
                            'icon' => $child['icon'],
                            'urutan' => $child['urutan'],
                            'is_active' => true,
                        ]
                    );
                    $menuModels[$child['nama_menu']] = $childMenu;

                    $childRoleIds = collect($child['roles'])->map(fn ($r) => $roleModels[$r]->id);
                    $childMenu->roles()->sync($childRoleIds);
                }
            }
        }

        // 3. Permissions aligned with Menus
        $permissionsByMenu = [
            'Dashboard' => [
                'dashboard.pusat' => 'Melihat dashboard KPI kantor pusat',
                'dashboard.cabang' => 'Melihat dashboard operasional cabang',
                'dashboard.owner' => 'Melihat dashboard eksekutif owner',
            ],
            'Data Voucher' => [
                'voucher.view' => 'Melihat daftar master voucher',
                'voucher.create' => 'Menambah data master voucher',
                'voucher.edit' => 'Mengubah data master voucher',
                'voucher.delete' => 'Menghapus data master voucher',
            ],
            'Data Cabang' => [
                'cabang.view' => 'Melihat data cabang',
                'cabang.create' => 'Menambah cabang baru',
                'cabang.edit' => 'Mengubah data cabang',
                'cabang.delete' => 'Menghapus data cabang',
            ],
            'Data Pemasok' => [
                'pemasok.view' => 'Melihat data pemasok / supplier',
                'pemasok.create' => 'Menambah data pemasok',
                'pemasok.edit' => 'Mengubah data pemasok',
                'pemasok.delete' => 'Menghapus data pemasok',
            ],
            'Provider & Jenis' => [
                'provider.view' => 'Melihat data jenis provider',
                'provider.manage' => 'Mengelola master provider & jenis voucher',
            ],
            'Stok Gudang Pusat' => [
                'stok_pusat.view' => 'Melihat persediaan stok di gudang pusat',
            ],
            'Distribusi Stok' => [
                'distribusi.view' => 'Melihat daftar distribusi stok',
                'distribusi.ajukan' => 'Mengajukan permohonan stok (karyawan)',
                'distribusi.konfirmasi' => 'Menyetujui atau menolak permohonan distribusi (pusat)',
                'distribusi.kirim' => 'Mengirim barang distribusi fisik (pusat)',
                'distribusi.terima' => 'Mengonfirmasi penerimaan fisik voucher (cabang)',
            ],
            'Stok Cabang' => [
                'stok_cabang.view' => 'Melihat persediaan stok di cabang',
            ],
            'Pembelian (Pusat)' => [
                'pembelian.view' => 'Melihat riwayat pembelian dari pemasok',
                'pembelian.create' => 'Mencatat transaksi pembelian (restock pusat)',
                'pembelian.delete' => 'Membatalkan / menghapus data pembelian',
            ],
            'Penjualan' => [
                'penjualan.view' => 'Melihat riwayat transaksi penjualan',
                'penjualan.create' => 'Mencatat transaksi penjualan (kasir pusat/cabang)',
                'penjualan.delete' => 'Membatalkan transaksi penjualan',
            ],
            'Peramalan' => [
                'peramalan.view' => 'Melihat peramalan kebutuhan stok voucher',
            ],
            'Laporan Terpadu' => [
                'laporan.view' => 'Melihat laporan transaksi dan mutasi stok',
                'laporan.export' => 'Mengekspor laporan ke format PDF / Excel',
            ],
            'Log Aktivitas' => [
                'log.view' => 'Melihat audit trail dan monitoring log aktivitas',
            ],
            'Manajemen Pengguna' => [
                'pengguna.view' => 'Melihat daftar pengguna / karyawan',
                'pengguna.create' => 'Menambah pengguna baru',
                'pengguna.edit' => 'Mengubah data pengguna',
                'pengguna.delete' => 'Menonaktifkan / menghapus pengguna',
            ],
            'Role & Hak Akses' => [
                'role.view' => 'Melihat daftar role',
                'role.manage' => 'Mengatur role dan matriks permission',
            ],
            'Manajemen Permission' => [
                'permission.manage' => 'Mengelola daftar master permission / hak akses',
            ],
            'Manajemen Menu' => [
                'menu.manage' => 'Mengatur struktur menu navigasi dinamis',
            ],
        ];

        $permissionModels = [];
        foreach ($permissionsByMenu as $menuName => $items) {
            $menuModel = $menuModels[$menuName] ?? null;
            $grupName = $menuModel && $menuModel->parent ? $menuModel->parent->nama_menu : ($menuModel ? $menuModel->nama_menu : 'Umum');

            foreach ($items as $name => $desc) {
                $permissionModels[$name] = Permission::firstOrCreate(
                    ['nama_permission' => $name],
                    [
                        'menu_id' => $menuModel?->id,
                        'grup' => $grupName,
                        'deskripsi' => $desc,
                    ]
                );

                if ($permissionModels[$name]->menu_id !== $menuModel?->id) {
                    $permissionModels[$name]->update([
                        'menu_id' => $menuModel?->id,
                        'grup' => $grupName,
                    ]);
                }
            }
        }

        // 4. Sync Permissions to Roles
        // Owner: Pengaturan Sistem ALL AKSES, Dashboard, Master Data Read Only, Stok Pusat/Cabang Read Only, Distribusi Read Only, Pembelian/Penjualan Read Only, Peramalan, Laporan Terpadu, Log Aktivitas
        $ownerPermissions = [
            'pengguna.view',
            'pengguna.create',
            'pengguna.edit',
            'pengguna.delete',
            'role.view',
            'role.manage',
            'permission.manage',
            'menu.manage',
            'dashboard.owner',
            'dashboard.pusat',
            'voucher.view',
            'cabang.view',
            'pemasok.view',
            'provider.view',
            'stok_pusat.view',
            'stok_cabang.view',
            'distribusi.view',
            'pembelian.view',
            'penjualan.view',
            'peramalan.view',
            'laporan.view',
            'laporan.export',
            'log.view',
        ];
        $roleModels['Owner']->permissions()->sync(
            collect($ownerPermissions)->map(fn ($p) => $permissionModels[$p]->id)
        );

        // Admin Pusat: Dashboard, Master Data CRUD, Stok Gudang Pusat All Akses, Distribusi Stok (persetujuan, pengiriman, penolakan), Pembelian Pusat All Akses, Penjualan All Akses, Peramalan (Pusat & Cabang), Laporan Terpadu (Pusat Only)
        $adminPermissions = [
            'dashboard.pusat',
            'voucher.view',
            'voucher.create',
            'voucher.edit',
            'voucher.delete',
            'cabang.view',
            'cabang.create',
            'cabang.edit',
            'cabang.delete',
            'pemasok.view',
            'pemasok.create',
            'pemasok.edit',
            'pemasok.delete',
            'provider.view',
            'provider.manage',
            'stok_pusat.view',
            'distribusi.view',
            'distribusi.konfirmasi',
            'distribusi.kirim',
            'pembelian.view',
            'pembelian.create',
            'pembelian.delete',
            'penjualan.view',
            'penjualan.create',
            'penjualan.delete',
            'peramalan.view',
            'laporan.view',
            'laporan.export',
        ];
        $roleModels['Admin Pusat']->permissions()->sync(
            collect($adminPermissions)->map(fn ($p) => $permissionModels[$p]->id)
        );

        // Karyawan Cabang: Dashboard, Master Data Read Only (Voucher, Provider & Jenis), Stok Cabang All Akses, Distribusi Stok (Permohonan & Penerimaan), Penjualan All Akses, Peramalan Cabang Sendiri, Laporan Terpadu Cabang Sendiri
        $karyawanPermissions = [
            'dashboard.cabang',
            'voucher.view',
            'provider.view',
            'stok_cabang.view',
            'distribusi.view',
            'distribusi.ajukan',
            'distribusi.terima',
            'penjualan.view',
            'penjualan.create',
            'peramalan.view',
            'laporan.view',
            'laporan.export',
        ];
        $roleModels['Karyawan Cabang']->permissions()->sync(
            collect($karyawanPermissions)->map(fn ($p) => $permissionModels[$p]->id)
        );

        // 5. Sample Cabangs if none exist
        $sampleCabang = Cabang::firstOrCreate(
            ['nama_cabang' => 'Cabang Surabaya Pusat'],
            [
                'no_telepon' => '081234567890',
                'alamat_jalan' => 'Jl. Pemuda No. 45',
                'rt' => '01',
                'rw' => '02',
                'kelurahan' => 'Embong Kaliasin',
                'kecamatan' => 'Genteng',
                'kabupaten_kota' => 'Surabaya',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '60271',
            ]
        );

        Cabang::firstOrCreate(
            ['nama_cabang' => 'Cabang Malang Kota'],
            [
                'no_telepon' => '081234567891',
                'alamat_jalan' => 'Jl. Ijen No. 12',
                'rt' => '03',
                'rw' => '04',
                'kelurahan' => 'Oro-oro Dowo',
                'kecamatan' => 'Klojen',
                'kabupaten_kota' => 'Malang',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '65119',
            ]
        );

        // 6. Default Users
        User::firstOrCreate(
            ['email' => 'owner@wijaya.test'],
            [
                'name' => 'Bapak Wijaya (Owner)',
                'no_karyawan' => 'OWN-001',
                'password' => Hash::make('owner123'),
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1980-05-15',
                'alamat' => 'Jl. Kertajaya Indah No. 88, Surabaya',
                'no_hp' => '081122334455',
                'role_id' => $roleModels['Owner']->id,
                'cabang_id' => null,
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@wijaya.test'],
            [
                'name' => 'Admin Operasional Pusat',
                'no_karyawan' => 'ADM-001',
                'password' => Hash::make('admin123'),
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Sidoarjo',
                'tanggal_lahir' => '1992-08-20',
                'alamat' => 'Jl. Pahlawan No. 10, Sidoarjo',
                'no_hp' => '081298765432',
                'role_id' => $roleModels['Admin Pusat']->id,
                'cabang_id' => null,
            ]
        );

        User::firstOrCreate(
            ['email' => 'karyawan1@wijaya.test'],
            [
                'name' => 'Budi Santoso (Karyawan SBY)',
                'no_karyawan' => 'KRY-001',
                'password' => Hash::make('karyawan123'),
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1998-11-10',
                'alamat' => 'Jl. Ngagel Rejo No. 5, Surabaya',
                'no_hp' => '081345678901',
                'role_id' => $roleModels['Karyawan Cabang']->id,
                'cabang_id' => $sampleCabang->id,
            ]
        );
    }
}
