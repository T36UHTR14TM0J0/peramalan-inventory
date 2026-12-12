<?php

namespace App\Http\Controllers;

use App\Models\JenisVoucher;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JenisVoucherController extends Controller
{
    // Menampilkan daftar jenis voucher
    public function index()
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat', 'Karyawan Cabang'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat jenis voucher.');
        }

        $jenisVouchers = JenisVoucher::withCount('vouchers')->get();
        $totalCount = $jenisVouchers->count();

        return view('jenis-vouchers.index', compact('jenisVouchers', 'totalCount'));
    }

    // Formulir tambah jenis voucher
    public function create()
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola jenis voucher.');
        }

        return view('jenis-vouchers.create');
    }

    // Menyimpan jenis voucher baru
    public function store(Request $request)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola jenis voucher.');
        }

        $validated = $request->validate([
            'nama_jenis' => 'required|string|max:100|unique:jenis_vouchers,nama_jenis',
            'jumlah' => 'nullable|string|max:50',
            'masa_aktif' => 'nullable|integer|min:0',
            'deskripsi' => 'nullable|string',
        ], [
            'nama_jenis.required' => 'Nama jenis voucher wajib diisi.',
            'nama_jenis.unique' => 'Nama jenis voucher ini sudah terdaftar.',
        ]);

        $jenis = JenisVoucher::create($validated);

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'CREATE',
            deskripsi: "Menambahkan jenis voucher: {$jenis->nama_jenis}"
        );

        return redirect()->route('jenis-voucher.index')
            ->with('success', "Jenis voucher {$jenis->nama_jenis} berhasil ditambahkan.");
    }

    // Formulir edit jenis voucher
    public function edit($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola jenis voucher.');
        }

        $jenisVoucher = JenisVoucher::findOrFail($id);
        $jenis = $jenisVoucher;

        return view('jenis-vouchers.edit', compact('jenisVoucher', 'jenis'));
    }

    // Memperbarui jenis voucher
    public function update(Request $request, $id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola jenis voucher.');
        }

        $jenis = JenisVoucher::findOrFail($id);

        $validated = $request->validate([
            'nama_jenis' => ['required', 'string', 'max:100', Rule::unique('jenis_vouchers', 'nama_jenis')->ignore($jenis->id)],
            'jumlah' => 'nullable|string|max:50',
            'masa_aktif' => 'nullable|integer|min:0',
            'deskripsi' => 'nullable|string',
        ]);

        $jenis->update($validated);

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'UPDATE',
            deskripsi: "Memperbarui jenis voucher: {$jenis->nama_jenis}"
        );

        return redirect()->route('jenis-voucher.index')
            ->with('success', "Jenis voucher {$jenis->nama_jenis} berhasil diperbarui.");
    }

    // Menghapus jenis voucher
    public function destroy($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola jenis voucher.');
        }

        $jenis = JenisVoucher::withCount('vouchers')->findOrFail($id);

        if ($jenis->vouchers_count > 0) {
            return back()->with('error', "Jenis voucher {$jenis->nama_jenis} tidak dapat dihapus karena masih digunakan oleh {$jenis->vouchers_count} voucher.");
        }

        $nama = $jenis->nama_jenis;
        $jenis->delete();

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'DELETE',
            deskripsi: "Menghapus jenis voucher: {$nama}"
        );

        return redirect()->route('jenis-voucher.index')
            ->with('success', "Jenis voucher {$nama} berhasil dihapus.");
    }
}
