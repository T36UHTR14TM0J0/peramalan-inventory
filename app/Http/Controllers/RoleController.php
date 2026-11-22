<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    // Menampilkan daftar peran dan hak akses
    public function index()
    {
        abort_if(! auth()->user()->can('role.view') && ! auth()->user()->can('role.manage'), 403, 'Anda tidak memiliki hak akses untuk melihat data peran.');

        $roles = Role::withCount(['users', 'permissions'])->get();
        $totalCount = $roles->count();

        return view('roles.index', compact('roles'));
    }

    // Formulir tambah peran baru
    public function create()
    {
        abort_if(! auth()->user()->can('role.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola peran.');

        $menus = Menu::topLevel()
            ->with([
                'permissions',
                'children' => fn ($q) => $q->orderBy('urutan')->with('permissions'),
            ])
            ->orderBy('urutan')
            ->get();

        $unassignedPermissions = Permission::whereNull('menu_id')->get();
        $permissionsByGroup = Permission::all()->groupBy('grup');

        return view('roles.create', compact('menus', 'unassignedPermissions', 'permissionsByGroup'));
    }

    // Menyimpan peran baru beserta permission
    public function store(Request $request)
    {
        abort_if(! auth()->user()->can('role.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola peran.');

        $validated = $request->validate([
            'nama_role' => 'required|string|max:100|unique:roles,nama_role',
            'deskripsi' => 'nullable|string',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ], [
            'nama_role.required' => 'Nama peran (role) wajib diisi.',
            'nama_role.unique' => 'Nama peran ini sudah terdaftar.',
        ]);

        $role = Role::create([
            'nama_role' => $validated['nama_role'],
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        if (! empty($validated['permissions'])) {
            $role->permissions()->sync($validated['permissions']);

            // Sinkronkan role ke menu terkait berdasarkan permissions yang dipilih
            $menuIds = Permission::whereIn('id', $validated['permissions'])
                ->whereNotNull('menu_id')
                ->pluck('menu_id')
                ->unique();
            $parentMenuIds = Menu::whereIn('id', $menuIds)->whereNotNull('parent_id')->pluck('parent_id')->unique();
            $finalMenuIds = $menuIds->merge($parentMenuIds)->unique()->values()->all();
            $role->menus()->sync($finalMenuIds);
        } else {
            $role->menus()->detach();
        }

        ActivityLogger::log(
            modul: 'Role',
            aksi: 'CREATE',
            deskripsi: "Membuat role baru: {$role->nama_role}",
            perubahan: ['role_id' => $role->id, 'permissions_count' => count($validated['permissions'] ?? [])]
        );

        return redirect()->route('roles.index')
            ->with('success', "Peran {$role->nama_role} berhasil ditambahkan.");
    }

    // Formulir edit peran & matriks checklist permission
    public function edit($id)
    {
        abort_if(! auth()->user()->can('role.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola peran.');

        $role = Role::with('permissions')->findOrFail($id);
        $menus = Menu::topLevel()
            ->with([
                'permissions',
                'children' => fn ($q) => $q->orderBy('urutan')->with('permissions'),
            ])
            ->orderBy('urutan')
            ->get();

        $unassignedPermissions = Permission::whereNull('menu_id')->get();
        $permissionsByGroup = Permission::all()->groupBy('grup');
        $rolePermissionIds = $role->permissions->pluck('id')->toArray();

        return view('roles.edit', compact('role', 'menus', 'unassignedPermissions', 'permissionsByGroup', 'rolePermissionIds'));
    }

    // Memperbarui hak akses peran
    public function update(Request $request, $id)
    {
        abort_if(! auth()->user()->can('role.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola peran.');

        $role = Role::findOrFail($id);

        $validated = $request->validate([
            'nama_role' => ['required', 'string', 'max:100', Rule::unique('roles', 'nama_role')->ignore($role->id)],
            'deskripsi' => 'nullable|string',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role->update([
            'nama_role' => $validated['nama_role'],
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        $role->permissions()->sync($validated['permissions'] ?? []);

        // Sinkronisasi otomatis akses menu navigasi berdasarkan permissions yang dipilih
        if (! empty($validated['permissions'])) {
            $menuIds = Permission::whereIn('id', $validated['permissions'])
                ->whereNotNull('menu_id')
                ->pluck('menu_id')
                ->unique();
            $parentMenuIds = Menu::whereIn('id', $menuIds)->whereNotNull('parent_id')->pluck('parent_id')->unique();
            $finalMenuIds = $menuIds->merge($parentMenuIds)->unique()->values()->all();
            $role->menus()->sync($finalMenuIds);
        } else {
            $role->menus()->detach();
        }

        ActivityLogger::log(
            modul: 'Role',
            aksi: 'UPDATE',
            deskripsi: "Memperbarui hak akses role: {$role->nama_role}",
            perubahan: ['role_id' => $role->id, 'permissions_count' => count($validated['permissions'] ?? [])]
        );

        return redirect()->route('roles.index')
            ->with('success', "Hak akses peran {$role->nama_role} berhasil diperbarui.");
    }

    // Menghapus peran (melindungi peran sistem bawaan)
    public function destroy($id)
    {
        abort_if(! auth()->user()->can('role.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola peran.');

        $role = Role::withCount('users')->findOrFail($id);

        $systemRoles = ['Owner', 'Admin Pusat', 'Karyawan Cabang'];
        if (in_array($role->nama_role, $systemRoles, true)) {
            return back()->with('error', "Peran sistem [{$role->nama_role}] tidak boleh dihapus.");
        }

        if ($role->users_count > 0) {
            return back()->with('error', "Peran {$role->nama_role} tidak dapat dihapus karena masih digunakan oleh {$role->users_count} pengguna.");
        }

        $nama = $role->nama_role;
        $role->delete();

        ActivityLogger::log(
            modul: 'Role',
            aksi: 'DELETE',
            deskripsi: "Menghapus role: {$nama}"
        );

        return redirect()->route('roles.index')
            ->with('success', "Peran {$nama} berhasil dihapus.");
    }
}
