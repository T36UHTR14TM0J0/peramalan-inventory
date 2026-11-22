<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Permission;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    // Menampilkan daftar master permission dengan pencarian dan filter grup/menu
    public function index(Request $request)
    {
        abort_if(! auth()->user()->can('permission.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola master permission.');

        $query = Permission::with(['roles', 'menu.parent'])->withCount('roles');

        if ($request->filled('q')) {
            $keyword = strtolower(trim($request->input('q')));
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_permission', 'like', "%{$keyword}%")
                    ->orWhere('deskripsi', 'like', "%{$keyword}%")
                    ->orWhere('grup', 'like', "%{$keyword}%")
                    ->orWhereHas('menu', function ($mq) use ($keyword) {
                        $mq->where('nama_menu', 'like', "%{$keyword}%");
                    });
            });
        }

        if ($request->filled('menu_id')) {
            $query->where('menu_id', $request->input('menu_id'));
        } elseif ($request->filled('grup')) {
            $query->where('grup', $request->input('grup'));
        }

        $permissions = $query->orderBy('grup')->orderBy('nama_permission')->paginate(15)->withQueryString();
        $totalCount = Permission::count();
        $menus = Menu::with('parent')->orderBy('parent_id')->orderBy('urutan')->get();
        $groups = Permission::select('grup')->distinct()->orderBy('grup')->pluck('grup');

        return view('permissions.index', compact('permissions', 'totalCount', 'groups', 'menus'));
    }

    // Formulir tambah permission baru
    public function create()
    {
        abort_if(! auth()->user()->can('permission.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola master permission.');

        $menus = Menu::with('parent')->orderBy('parent_id')->orderBy('urutan')->get();
        $groups = Permission::select('grup')->distinct()->orderBy('grup')->pluck('grup');

        return view('permissions.create', compact('groups', 'menus'));
    }

    // Menyimpan permission baru
    public function store(Request $request)
    {
        abort_if(! auth()->user()->can('permission.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola master permission.');

        $validated = $request->validate([
            'nama_permission' => 'required|string|max:100|unique:permissions,nama_permission',
            'menu_id' => 'nullable|exists:menus,id',
            'grup' => 'nullable|string|max:50',
            'deskripsi' => 'nullable|string|max:255',
        ], [
            'nama_permission.required' => 'Kode nama hak akses (permission) wajib diisi.',
            'nama_permission.unique' => 'Nama permission ini sudah ada di sistem.',
        ]);

        $menu = ! empty($validated['menu_id']) ? Menu::with('parent')->find($validated['menu_id']) : null;
        $grupName = ! empty($validated['grup']) ? trim($validated['grup']) : ($menu ? ($menu->parent ? $menu->parent->nama_menu : $menu->nama_menu) : 'Umum');

        $permission = Permission::create([
            'menu_id' => $menu?->id,
            'nama_permission' => strtolower(trim($validated['nama_permission'])),
            'grup' => $grupName,
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        ActivityLogger::log(
            modul: 'RBAC',
            aksi: 'CREATE',
            deskripsi: "Menambahkan permission baru: {$permission->nama_permission}",
            perubahan: ['permission_id' => $permission->id, 'menu_id' => $permission->menu_id, 'grup' => $permission->grup]
        );

        return redirect()->route('permissions.index')
            ->with('success', "Hak akses {$permission->nama_permission} berhasil dibuat.");
    }

    // Formulir edit permission
    public function edit($id)
    {
        abort_if(! auth()->user()->can('permission.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola master permission.');

        $permission = Permission::findOrFail($id);
        $menus = Menu::with('parent')->orderBy('parent_id')->orderBy('urutan')->get();
        $groups = Permission::select('grup')->distinct()->orderBy('grup')->pluck('grup');

        return view('permissions.edit', compact('permission', 'groups', 'menus'));
    }

    // Memperbarui permission
    public function update(Request $request, $id)
    {
        abort_if(! auth()->user()->can('permission.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola master permission.');

        $permission = Permission::findOrFail($id);

        $validated = $request->validate([
            'nama_permission' => ['required', 'string', 'max:100', Rule::unique('permissions', 'nama_permission')->ignore($permission->id)],
            'menu_id' => 'nullable|exists:menus,id',
            'grup' => 'nullable|string|max:50',
            'deskripsi' => 'nullable|string|max:255',
        ], [
            'nama_permission.required' => 'Kode nama hak akses (permission) wajib diisi.',
            'nama_permission.unique' => 'Nama permission ini sudah ada di sistem.',
        ]);

        $menu = ! empty($validated['menu_id']) ? Menu::with('parent')->find($validated['menu_id']) : null;
        $grupName = ! empty($validated['grup']) ? trim($validated['grup']) : ($menu ? ($menu->parent ? $menu->parent->nama_menu : $menu->nama_menu) : $permission->grup);

        $permission->update([
            'menu_id' => $menu?->id,
            'nama_permission' => strtolower(trim($validated['nama_permission'])),
            'grup' => $grupName,
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        ActivityLogger::log(
            modul: 'RBAC',
            aksi: 'UPDATE',
            deskripsi: "Memperbarui permission: {$permission->nama_permission}",
            perubahan: ['permission_id' => $permission->id, 'menu_id' => $permission->menu_id, 'grup' => $permission->grup]
        );

        return redirect()->route('permissions.index')
            ->with('success', "Hak akses {$permission->nama_permission} berhasil diperbarui.");
    }

    // Menghapus permission
    public function destroy($id)
    {
        abort_if(! auth()->user()->can('permission.manage'), 403, 'Anda tidak memiliki hak akses untuk mengelola master permission.');

        $permission = Permission::withCount('roles')->findOrFail($id);
        $nama = $permission->nama_permission;

        $permission->roles()->detach();
        $permission->delete();

        ActivityLogger::log(
            modul: 'RBAC',
            aksi: 'DELETE',
            deskripsi: "Menghapus permission: {$nama}",
            perubahan: ['nama_permission' => $nama]
        );

        return redirect()->route('permissions.index')
            ->with('success', "Hak akses {$nama} berhasil dihapus dari sistem.");
    }
}
