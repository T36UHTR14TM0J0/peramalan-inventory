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
        $pemasoks = Pemasok::latest()->get();
        $totalCount = $pemasoks->count();

        return view('pemasoks.index', compact('pemasoks', 'totalCount'));
    }

    // Formulir tambah pemasok baru
    public function create()
    {
        return view('pemasoks.create');
    }

    // Menyimpan data pemasok baru
    public function store(Request $request)
    {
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
        $pemasok = Pemasok::findOrFail($id);

        return view('pemasoks.edit', compact('pemasok'));
    }

    // Memperbarui data pemasok
    public function update(Request $request, $id)
    {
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
