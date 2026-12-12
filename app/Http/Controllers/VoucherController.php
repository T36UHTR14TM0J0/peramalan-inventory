<?php

namespace App\Http\Controllers;

use App\Models\JenisProvider;
use App\Models\JenisVoucher;
use App\Models\Voucher;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    // Menampilkan daftar voucher (Pusat CRUD / Cabang view-only)
    public function index(Request $request)
    {
        $query = Voucher::with(['provider', 'jenisVoucher'])->latest();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_voucher', 'like', "%{$search}%")
                    ->orWhere('operator', 'like', "%{$search}%");
            });
        }

        if ($providerId = $request->input('provider_id')) {
            $query->where('provider_id', $providerId);
        }

        $vouchers = $query->paginate(20)->withQueryString();
        $providers = JenisProvider::all();
        $jenisVouchers = JenisVoucher::all();
        $totalCount = Voucher::count();

        // Jika user adalah Karyawan Cabang, tampilkan view khusus katalog cabang
        if (auth()->check() && auth()->user()->hasRole('Karyawan Cabang')) {
            return view('vouchers.karyawan', compact('vouchers', 'providers', 'totalCount'));
        }

        return view('vouchers.index', compact('vouchers', 'providers', 'jenisVouchers', 'totalCount'));
    }

    // Formulir tambah voucher (Khusus Pusat)
    public function create()
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah voucher.');
        }

        $providers = JenisProvider::all();
        $jenisVouchers = JenisVoucher::all();

        return view('vouchers.create', compact('providers', 'jenisVouchers'));
    }

    // Menyimpan voucher baru
    public function store(Request $request)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah voucher.');
        }

        $validated = $request->validate([
            'nama_voucher' => 'required|string|max:255',
            'provider_id' => 'nullable|exists:jenis_providers,id',
            'jenis_voucher_id' => 'nullable|exists:jenis_vouchers,id',
            'operator' => 'nullable|string|max:100',
            'harga_modal' => 'required|integer|min:0',
            'harga_jual' => 'required|integer|min:0',
            'keterangan' => 'nullable|string',
        ], [
            'nama_voucher.required' => 'Nama voucher wajib diisi.',
            'harga_modal.required' => 'Harga modal wajib ditentukan.',
            'harga_jual.required' => 'Harga jual wajib ditentukan.',
        ]);

        // Sinkronisasi nama operator dari provider_id jika dipilih
        if (! empty($validated['provider_id'])) {
            $provider = JenisProvider::find($validated['provider_id']);
            $validated['operator'] = $provider?->nama_provider ?? $validated['operator'];
        }

        // Cek duplikasi nama voucher pada provider yang sama
        $providerName = $validated['operator'] ?? '';
        $voucherExists = Voucher::where('operator', $providerName)
            ->whereRaw('LOWER(TRIM(nama_voucher)) = ?', [strtolower(trim($validated['nama_voucher']))])
            ->exists();

        if ($voucherExists) {
            return back()->withInput()->withErrors(['nama_voucher' => 'Voucher tersebut sudah terdaftar pada provider ini.']);
        }

        $voucher = Voucher::create($validated);

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'CREATE',
            deskripsi: "Menambahkan voucher baru: {$voucher->nama_voucher} ({$voucher->operator})"
        );

        return redirect()->route('voucher.index')
            ->with('success', "Voucher {$voucher->nama_voucher} berhasil ditambahkan.");
    }

    // Formulir edit voucher
    public function edit($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit voucher.');
        }

        $voucher = Voucher::findOrFail($id);
        $providers = JenisProvider::all();
        $jenisVouchers = JenisVoucher::all();

        return view('vouchers.edit', compact('voucher', 'providers', 'jenisVouchers'));
    }

    // Memperbarui voucher
    public function update(Request $request, $id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit voucher.');
        }

        $voucher = Voucher::findOrFail($id);

        $validated = $request->validate([
            'nama_voucher' => 'required|string|max:255',
            'provider_id' => 'nullable|exists:jenis_providers,id',
            'jenis_voucher_id' => 'nullable|exists:jenis_vouchers,id',
            'operator' => 'nullable|string|max:100',
            'harga_modal' => 'required|integer|min:0',
            'harga_jual' => 'required|integer|min:0',
            'keterangan' => 'nullable|string',
        ]);

        if (! empty($validated['provider_id'])) {
            $provider = JenisProvider::find($validated['provider_id']);
            $validated['operator'] = $provider?->nama_provider ?? $validated['operator'];
        }

        $voucher->update($validated);

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'UPDATE',
            deskripsi: "Memperbarui voucher: {$voucher->nama_voucher}"
        );

        return redirect()->route('voucher.index')
            ->with('success', "Voucher {$voucher->nama_voucher} berhasil diperbarui.");
    }

    // Menghapus voucher
    public function destroy($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus voucher.');
        }

        $voucher = Voucher::findOrFail($id);
        $nama = $voucher->nama_voucher;

        $voucher->delete();

        ActivityLogger::log(
            modul: 'Master Data',
            aksi: 'DELETE',
            deskripsi: "Menghapus voucher: {$nama}"
        );

        return redirect()->route('voucher.index')
            ->with('success', "Voucher {$nama} berhasil dihapus.");
    }
}
