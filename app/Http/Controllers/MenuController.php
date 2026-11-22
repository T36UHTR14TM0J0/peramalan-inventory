<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    // Menampilkan pohon hierarki menu navigasi
    public function index(Request $request)
    {
        abort_if(! auth()->user()->can('menu.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola struktur menu.');

        $menus = Menu::with(['children.roles', 'roles'])
            ->topLevel()
            ->paginate(10)
            ->withQueryString();

        $totalItemsCount = Menu::count();

        return view('menus.index', compact('menus', 'totalItemsCount'));
    }

    // Formulir tambah menu baru
    public function create()
    {
        abort_if(! auth()->user()->can('menu.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola struktur menu.');

        $parentMenus = Menu::whereNull('parent_id')->orderBy('urutan')->get();
        $roles = Role::all();

        return view('menus.create', compact('parentMenus', 'roles'));
    }

    // Menyimpan menu baru
    public function store(Request $request)
    {
        abort_if(! auth()->user()->can('menu.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola struktur menu.');

        $validated = $request->validate([
            'nama_menu' => 'required|string|max:100',
            'parent_id' => 'nullable|exists:menus,id',
            'route_name' => 'nullable|string|max:100',
            'icon' => 'nullable|string|max:50',
            'urutan' => 'required|integer|min:0',
            'is_active' => 'boolean',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
            'auto_permissions' => 'nullable|boolean',
        ], [
            'nama_menu.required' => 'Nama menu wajib diisi.',
            'urutan.required' => 'Urutan tampilan menu wajib ditentukan.',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $menu = Menu::create([
            'parent_id' => ! empty($validated['parent_id']) ? $validated['parent_id'] : null,
            'nama_menu' => $validated['nama_menu'],
            'route_name' => $validated['route_name'] ?? null,
            'icon' => $validated['icon'] ?? 'bi-dot',
            'urutan' => $validated['urutan'],
            'is_active' => $validated['is_active'],
        ]);

        if (! empty($validated['roles'])) {
            $menu->roles()->sync($validated['roles']);
        }

        // Otomatisasi generate permissions jika diminta dan memiliki target rute
        if ($request->boolean('auto_permissions', true) && ! empty($menu->route_name)) {
            $parentMenu = $menu->parent;
            $grupName = $parentMenu ? $parentMenu->nama_menu : $menu->nama_menu;
            $moduleKey = strtolower(explode('.', $menu->route_name)[0]);
            if (empty($moduleKey)) {
                $moduleKey = str()->slug($menu->nama_menu, '_');
            }

            $generatedPermissions = [
                "{$moduleKey}.view" => "Melihat halaman {$menu->nama_menu}",
                "{$moduleKey}.create" => "Menambah data {$menu->nama_menu}",
                "{$moduleKey}.edit" => "Mengubah data {$menu->nama_menu}",
                "{$moduleKey}.delete" => "Menghapus data {$menu->nama_menu}",
            ];

            $createdPermissionIds = [];
            foreach ($generatedPermissions as $permName => $permDesc) {
                $permissionModel = Permission::firstOrCreate(
                    ['nama_permission' => $permName],
                    ['menu_id' => $menu->id, 'grup' => $grupName, 'deskripsi' => $permDesc]
                );
                if ($permissionModel->menu_id !== $menu->id) {
                    $permissionModel->update(['menu_id' => $menu->id, 'grup' => $grupName]);
                }
                $createdPermissionIds[] = $permissionModel->id;
            }

            // Sync permission ke role terpilih
            if (! empty($validated['roles'])) {
                foreach ($validated['roles'] as $roleId) {
                    $roleObj = Role::find($roleId);
                    if ($roleObj) {
                        $roleObj->permissions()->syncWithoutDetaching($createdPermissionIds);
                    }
                }
            }
        }

        ActivityLogger::log(
            modul: 'Menu',
            aksi: 'CREATE',
            deskripsi: "Menambahkan menu baru: {$menu->nama_menu}",
            perubahan: ['menu_id' => $menu->id, 'route' => $menu->route_name]
        );

        return redirect()->route('menus.index')
            ->with('success', "Menu {$menu->nama_menu} berhasil ditambahkan dan permission disinkronkan.");
    }

    // Formulir edit menu
    public function edit($id)
    {
        abort_if(! auth()->user()->can('menu.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola struktur menu.');

        $menu = Menu::with('roles')->findOrFail($id);
        $parentMenus = Menu::whereNull('parent_id')
            ->where('id', '!=', $menu->id)
            ->orderBy('urutan')
            ->get();
        $roles = Role::all();
        $menuRoleIds = $menu->roles->pluck('id')->toArray();

        return view('menus.edit', compact('menu', 'parentMenus', 'roles', 'menuRoleIds'));
    }

    // Memperbarui data menu
    public function update(Request $request, $id)
    {
        abort_if(! auth()->user()->can('menu.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola struktur menu.');

        $menu = Menu::findOrFail($id);

        $validated = $request->validate([
            'nama_menu' => 'required|string|max:100',
            'parent_id' => 'nullable|exists:menus,id|not_in:'.$menu->id,
            'route_name' => 'nullable|string|max:100',
            'icon' => 'nullable|string|max:50',
            'urutan' => 'required|integer|min:0',
            'is_active' => 'boolean',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $menu->update([
            'parent_id' => ! empty($validated['parent_id']) ? $validated['parent_id'] : null,
            'nama_menu' => $validated['nama_menu'],
            'route_name' => $validated['route_name'] ?? null,
            'icon' => $validated['icon'] ?? 'bi-dot',
            'urutan' => $validated['urutan'],
            'is_active' => $validated['is_active'],
        ]);

        $menu->roles()->sync($validated['roles'] ?? []);

        ActivityLogger::log(
            modul: 'Menu',
            aksi: 'UPDATE',
            deskripsi: "Memperbarui konfigurasi menu: {$menu->nama_menu}",
            perubahan: ['menu_id' => $menu->id, 'route' => $menu->route_name]
        );

        return redirect()->route('menus.index')
            ->with('success', "Menu {$menu->nama_menu} berhasil diperbarui.");
    }

    // Menghapus menu
    public function destroy($id)
    {
        abort_if(! auth()->user()->can('menu.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola struktur menu.');

        $menu = Menu::withCount('children')->findOrFail($id);
        $nama = $menu->nama_menu;

        $menu->delete();

        ActivityLogger::log(
            modul: 'Menu',
            aksi: 'DELETE',
            deskripsi: "Menghapus menu: {$nama}"
        );

        return redirect()->route('menus.index')
            ->with('success', "Menu {$nama} berhasil dihapus.");
    }
}
