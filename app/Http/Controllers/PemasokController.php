<?php

namespace App\Http\Controllers;

use App\Models\Pemasok;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class PemasokController extends Controller
{
    // Menampilkan daftar pemasok / supplier
    public function index()
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat data pemasok.');
        }

        $pemasoks = Pemasok::latest()->get();
        $totalCount = $pemasoks->count();

        return view('pemasoks.index', compact('pemasoks', 'totalCount'));
    }

    // Formulir tambah pemasok baru
    public function create()
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah data pemasok.');
        }

        return view('pemasoks.create');
    }

    // Menyimpan data pemasok baru
    public function store(Request $request)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah data pemasok.');
        }

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'no_hp' => 'nullable|string|max:50',
            'alamat' => 'nullable|string',
        ], [
            'nama.required' => 'Nama pemasok / supplier wajib diisi.',
        ]);

        $pemasok = Pemasok::create($validated);

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'CREATE',
            deskripsi: "Menambahkan pemasok baru: {$pemasok->nama}"
        );

        return redirect()->route('pemasok.index')
            ->with('success', "Pemasok {$pemasok->nama} berhasil ditambahkan.");
    }

    // Formulir edit data pemasok
    public function edit($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data pemasok.');
        }

        $pemasok = Pemasok::findOrFail($id);

        return view('pemasoks.edit', compact('pemasok'));
    }

    // Memperbarui data pemasok
    public function update(Request $request, $id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data pemasok.');
        }

        $pemasok = Pemasok::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'no_hp' => 'nullable|string|max:50',
            'alamat' => 'nullable|string',
        ], [
            'nama.required' => 'Nama pemasok / supplier wajib diisi.',
        ]);

        $pemasok->update($validated);

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'UPDATE',
            deskripsi: "Memperbarui data pemasok: {$pemasok->nama}"
        );

        return redirect()->route('pemasok.index')
            ->with('success', "Data pemasok {$pemasok->nama} berhasil diperbarui.");
    }

    // Menghapus data pemasok
    public function destroy($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data pemasok.');
        }

        $pemasok = Pemasok::findOrFail($id);
        $nama = $pemasok->nama;

        $pemasok->delete();

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'DELETE',
            deskripsi: "Menghapus pemasok: {$nama}"
        );

        return redirect()->route('pemasok.index')
            ->with('success', "Pemasok {$nama} berhasil dihapus.");
    }
}
