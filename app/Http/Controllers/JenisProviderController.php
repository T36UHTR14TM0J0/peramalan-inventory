<?php

namespace App\Http\Controllers;

use App\Models\JenisProvider;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JenisProviderController extends Controller
{
    // Menampilkan daftar provider
    public function index()
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat', 'Karyawan Cabang'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat data provider.');
        }

        $providers = JenisProvider::withCount('vouchers')->get();
        $totalCount = $providers->count();

        return view('providers.index', compact('providers', 'totalCount'));
    }

    // Formulir tambah provider
    public function create()
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola provider.');
        }

        return view('providers.create');
    }

    // Menyimpan provider baru
    public function store(Request $request)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola provider.');
        }

        $validated = $request->validate([
            'nama_provider' => 'required|string|max:100|unique:jenis_providers,nama_provider',
            'warna' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'nama_provider.required' => 'Nama provider wajib diisi.',
            'nama_provider.unique' => 'Nama provider ini sudah terdaftar.',
            'warna.regex' => 'Format warna harus berupa kode hex yang valid (contoh: #2563EB).',
        ]);

        $provider = JenisProvider::create($validated);

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'CREATE',
            deskripsi: "Menambahkan jenis provider baru: {$provider->nama_provider}"
        );

        return redirect()->route('provider.index')
            ->with('success', "Provider {$provider->nama_provider} berhasil ditambahkan.");
    }

    // Formulir edit provider
    public function edit($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola provider.');
        }

        $provider = JenisProvider::findOrFail($id);

        return view('providers.edit', compact('provider'));
    }

    // Memperbarui provider
    public function update(Request $request, $id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola provider.');
        }

        $provider = JenisProvider::findOrFail($id);

        $validated = $request->validate([
            'nama_provider' => ['required', 'string', 'max:100', Rule::unique('jenis_providers', 'nama_provider')->ignore($provider->id)],
            'warna' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'nama_provider.required' => 'Nama provider wajib diisi.',
            'nama_provider.unique' => 'Nama provider ini sudah terdaftar.',
            'warna.regex' => 'Format warna harus berupa kode hex yang valid (contoh: #2563EB).',
        ]);

        $provider->update($validated);

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'UPDATE',
            deskripsi: "Memperbarui nama provider menjadi: {$provider->nama_provider}"
        );

        return redirect()->route('provider.index')
            ->with('success', "Provider {$provider->nama_provider} berhasil diperbarui.");
    }

    // Menghapus provider
    public function destroy($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola provider.');
        }

        $provider = JenisProvider::withCount('vouchers')->findOrFail($id);

        if ($provider->vouchers_count > 0) {
            return back()->with('error', "Provider {$provider->nama_provider} tidak dapat dihapus karena masih digunakan oleh {$provider->vouchers_count} voucher.");
        }

        $nama = $provider->nama_provider;
        $provider->delete();

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'DELETE',
            deskripsi: "Menghapus provider: {$nama}"
        );

        return redirect()->route('provider.index')
            ->with('success', "Provider {$nama} berhasil dihapus.");
    }
}
