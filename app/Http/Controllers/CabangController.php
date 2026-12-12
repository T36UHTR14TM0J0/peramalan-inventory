<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class CabangController extends Controller
{
    // Menampilkan daftar cabang
    public function index()
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat data cabang.');
        }

        $cabangs = Cabang::withCount('users')->latest()->get();
        $totalCount = $cabangs->count();

        return view('cabangs.index', compact('cabangs', 'totalCount'));
    }

    // Menampilkan formulir tambah cabang
    public function create()
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah data cabang.');
        }

        return view('cabangs.create');
    }

    // Menyimpan data cabang baru
    public function store(Request $request)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah data cabang.');
        }

        $this->rapikanNamaCabang($request);

        $validated = $request->validate([
            'nama_cabang' => 'required|string|max:255|unique:cabangs,nama_cabang',
            'alamat_jalan' => 'nullable|string|max:255',
            'rt' => 'nullable|string|max:5',
            'rw' => 'nullable|string|max:5',
            'kelurahan' => 'nullable|string|max:100',
            'kecamatan' => 'nullable|string|max:100',
            'kabupaten_kota' => 'nullable|string|max:100',
            'provinsi' => 'nullable|string|max:100',
            'kode_pos' => 'nullable|string|max:10',
            'no_telepon' => 'nullable|string|max:30',
        ], [
            'nama_cabang.required' => 'Nama cabang wajib diisi.',
            'nama_cabang.unique' => 'Nama cabang tersebut sudah terdaftar.',
        ]);

        $cabang = Cabang::create($validated);

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'CREATE',
            deskripsi: "Menambahkan cabang baru: {$cabang->nama_cabang}"
        );

        return redirect()->route('cabang.index')
            ->with('success', "Cabang {$cabang->nama_cabang} berhasil ditambahkan.");
    }

    // Menampilkan formulir edit cabang
    public function edit($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data cabang.');
        }

        $cabang = Cabang::findOrFail($id);

        return view('cabangs.edit', compact('cabang'));
    }

    // Memperbarui data cabang
    public function update(Request $request, $id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data cabang.');
        }

        $cabang = Cabang::findOrFail($id);
        $this->rapikanNamaCabang($request);

        $nama = $request->input('nama_cabang');
        if ($this->cekNamaDuplikat($nama, $id)) {
            return back()->withInput()->withErrors(['nama_cabang' => 'Nama cabang tersebut sudah digunakan oleh cabang lain.']);
        }

        $validated = $request->validate([
            'nama_cabang' => 'required|string|max:255',
            'alamat_jalan' => 'nullable|string|max:255',
            'rt' => 'nullable|string|max:5',
            'rw' => 'nullable|string|max:5',
            'kelurahan' => 'nullable|string|max:100',
            'kecamatan' => 'nullable|string|max:100',
            'kabupaten_kota' => 'nullable|string|max:100',
            'provinsi' => 'nullable|string|max:100',
            'kode_pos' => 'nullable|string|max:10',
            'no_telepon' => 'nullable|string|max:30',
        ]);

        $cabang->update($validated);

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'UPDATE',
            deskripsi: "Memperbarui data cabang: {$cabang->nama_cabang}"
        );

        return redirect()->route('cabang.index')
            ->with('success', "Data cabang {$cabang->nama_cabang} berhasil diperbarui.");
    }

    // Menghapus data cabang
    public function destroy($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data cabang.');
        }

        $cabang = Cabang::withCount('users')->findOrFail($id);

        if ($cabang->users_count > 0) {
            return back()->with('error', "Cabang {$cabang->nama_cabang} tidak dapat dihapus karena masih memiliki {$cabang->users_count} karyawan aktif.");
        }

        $nama = $cabang->nama_cabang;
        $cabang->delete();

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'DELETE',
            deskripsi: "Menghapus cabang: {$nama}"
        );

        return redirect()->route('cabang.index')
            ->with('success', "Cabang {$nama} berhasil dihapus.");
    }

    private function rapikanNamaCabang(Request $request)
    {
        $nama = trim((string) $request->input('nama_cabang', ''));
        $nama = preg_replace('/\s+/', ' ', $nama);
        $request->merge(['nama_cabang' => $nama]);
    }

    private function cekNamaDuplikat($nama, $id = null)
    {
        $query = Cabang::whereRaw('LOWER(TRIM(nama_cabang)) = ?', [mb_strtolower(trim($nama))]);
        if ($id !== null) {
            $query->where('id', '!=', $id);
        }

        return $query->exists();
    }
}
