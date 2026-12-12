<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    private const ROLES = ['Owner', 'Admin Pusat', 'Karyawan Cabang'];

    // Menampilkan daftar pengguna / karyawan
    public function index(Request $request)
    {
        if (! auth()->user()->hasRole('Owner')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat data pengguna.');
        }

        $query = User::with(['cabang'])->latest();

        if ($search = ($request->input('search') ?: $request->input('q'))) {
            $keyword = trim($search);
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('no_karyawan', 'like', "%{$keyword}%");
            });
        }

        if ($role = $request->input('role')) {
            $query->where('role', $role);
        }

        if ($cabangId = $request->input('cabang_id')) {
            $query->where('cabang_id', $cabangId);
        }

        $penggunas = $query->paginate(15)->withQueryString();
        $totalCount = User::count();
        $roles = self::ROLES;
        $cabangs = Cabang::all();

        return view('pengguna.index', compact('penggunas', 'roles', 'cabangs', 'totalCount'));
    }

    // Formulir tambah pengguna baru
    public function create()
    {
        if (! auth()->user()->hasRole('Owner')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah data pengguna.');
        }

        $roles = self::ROLES;
        $cabangs = Cabang::all();

        return view('pengguna.create', compact('roles', 'cabangs'));
    }

    // Menyimpan data pengguna baru
    public function store(Request $request)
    {
        if (! auth()->user()->hasRole('Owner')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah data pengguna.');
        }

        $validated = $request->validate([
            'no_karyawan' => 'nullable|string|max:50|unique:users,no_karyawan',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => ['required', Rule::in(self::ROLES)],
            'cabang_id' => 'nullable|exists:cabangs,id',
            'jenis_kelamin' => 'nullable|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'no_hp' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'no_karyawan.unique' => 'Nomor karyawan ini sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal terdiri dari 6 karakter.',
            'role.required' => 'Peran (Role) wajib dipilih.',
        ]);

        // Jika role Karyawan Cabang, cabang_id wajib diisi
        if ($validated['role'] === 'Karyawan Cabang' && empty($validated['cabang_id'])) {
            return back()->withInput()->withErrors(['cabang_id' => 'Cabang penugasan wajib dipilih untuk Karyawan Cabang.']);
        }

        $validated['password'] = Hash::make($validated['password']);
        $user = User::create($validated);

        ActivityLogger::log(
            modul: 'Pengguna',
            aksi: 'CREATE',
            deskripsi: "Menambahkan pengguna baru: {$user->name} ({$user->role})",
            perubahan: ['user_id' => $user->id, 'email' => $user->email, 'role' => $user->role]
        );

        return redirect()->route('pengguna.index')
            ->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    // Formulir edit data pengguna
    public function edit($id)
    {
        if (! auth()->user()->hasRole('Owner')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data pengguna.');
        }

        $pengguna = User::findOrFail($id);
        $roles = self::ROLES;
        $cabangs = Cabang::all();

        return view('pengguna.edit', compact('pengguna', 'roles', 'cabangs'));
    }

    // Memperbarui data pengguna
    public function update(Request $request, $id)
    {
        if (! auth()->user()->hasRole('Owner')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data pengguna.');
        }

        $pengguna = User::findOrFail($id);

        $validated = $request->validate([
            'no_karyawan' => ['nullable', 'string', 'max:50', Rule::unique('users', 'no_karyawan')->ignore($pengguna->id)],
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pengguna->id)],
            'password' => 'nullable|string|min:6',
            'role' => ['required', Rule::in(self::ROLES)],
            'cabang_id' => 'nullable|exists:cabangs,id',
            'jenis_kelamin' => 'nullable|in:L,P',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'no_hp' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar oleh pengguna lain.',
            'no_karyawan.unique' => 'Nomor karyawan ini sudah digunakan oleh pengguna lain.',
            'password.min' => 'Password minimal terdiri dari 6 karakter.',
            'role.required' => 'Peran (Role) wajib dipilih.',
        ]);

        if ($validated['role'] === 'Karyawan Cabang' && empty($validated['cabang_id'])) {
            return back()->withInput()->withErrors(['cabang_id' => 'Cabang penugasan wajib dipilih untuk Karyawan Cabang.']);
        }

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $pengguna->update($validated);

        ActivityLogger::log(
            modul: 'Pengguna',
            aksi: 'UPDATE',
            deskripsi: "Memperbarui data pengguna: {$pengguna->name}",
            perubahan: ['user_id' => $pengguna->id, 'email' => $pengguna->email, 'role' => $pengguna->role]
        );

        return redirect()->route('pengguna.index')
            ->with('success', "Data pengguna {$pengguna->name} berhasil diperbarui.");
    }

    // Menghapus data pengguna
    public function destroy($id)
    {
        if (! auth()->user()->hasRole('Owner')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data pengguna.');
        }

        $pengguna = User::findOrFail($id);

        if (auth()->id() === $pengguna->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $name = $pengguna->name;
        $pengguna->delete();

        ActivityLogger::log(
            modul: 'Pengguna',
            aksi: 'DELETE',
            deskripsi: "Menghapus akun pengguna: {$name}"
        );

        return redirect()->route('pengguna.index')
            ->with('success', "Pengguna {$name} berhasil dihapus.");
    }
}
