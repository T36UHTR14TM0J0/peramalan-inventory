<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\JenisProvider;
use App\Models\StokCabang;
use App\Models\StokPusat;
use App\Models\Voucher;
use Illuminate\Http\Request;

class StokController extends Controller
{
    // Menampilkan persediaan stok gudang pusat
    public function pusat(Request $request)
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat stok gudang pusat.');
        }

        $vouchers = Voucher::with(['provider', 'jenisVoucher'])->get();

        // Pastikan setiap voucher memiliki record di stok_pusat
        foreach ($vouchers as $v) {
            StokPusat::firstOrCreate(['voucher_id' => $v->id], ['stok' => 0]);
        }

        $query = StokPusat::with(['voucher.provider', 'voucher.jenisVoucher']);

        if ($search = $request->input('search')) {
            $query->whereHas('voucher', function ($q) use ($search) {
                $q->where('nama_voucher', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($providerId = $request->input('provider_id')) {
            $query->whereHas('voucher', function ($q) use ($providerId) {
                $q->where('provider_id', $providerId);
            });
        }

        if ($status = $request->input('status')) {
            if ($status === 'aman') {
                $query->where('stok', '>', 20);
            } elseif ($status === 'menipis') {
                $query->where('stok', '>', 0)->where('stok', '<=', 20);
            } elseif ($status === 'habis') {
                $query->where('stok', '<=', 0);
            }
        }

        $totalCount = (clone $query)->count();
        $stokPusat = $query->orderBy('stok', 'asc')->paginate(15)->withQueryString();

        // Summary metrics
        $totalStokFisik = (int) StokPusat::sum('stok');
        $totalVoucherJenis = $vouchers->count();
        $stokAmanCount = StokPusat::where('stok', '>', 20)->count();
        $stokMenipisCount = StokPusat::where('stok', '>', 0)->where('stok', '<=', 20)->count();
        $stokHabisCount = StokPusat::where('stok', '<=', 0)->count();

        $providers = JenisProvider::orderBy('nama_provider')->get();

        return view('stok.pusat', compact(
            'stokPusat',
            'totalCount',
            'totalStokFisik',
            'totalVoucherJenis',
            'stokAmanCount',
            'stokMenipisCount',
            'stokHabisCount',
            'providers'
        ));
    }

    // Menampilkan stok per cabang
    public function cabang(Request $request)
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat', 'Karyawan Cabang'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat stok cabang.');
        }

        $user = auth()->user();
        $cabangs = Cabang::orderBy('nama_cabang')->get();

        // Jika user adalah Karyawan Cabang, kunci ke cabang miliknya
        if ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id) {
            $selectedCabangId = $user->cabang_id;
        } else {
            $selectedCabangId = $request->input('cabang_id', $cabangs->first()?->id);
        }

        $vouchers = Voucher::with(['provider', 'jenisVoucher'])->get();
        if ($selectedCabangId) {
            foreach ($vouchers as $v) {
                StokCabang::firstOrCreate([
                    'cabang_id' => $selectedCabangId,
                    'voucher_id' => $v->id,
                ], ['stok' => 0]);
            }
        }

        $query = StokCabang::with(['voucher.provider', 'voucher.jenisVoucher', 'cabang'])
            ->where('cabang_id', $selectedCabangId);

        if ($search = $request->input('search')) {
            $query->whereHas('voucher', function ($q) use ($search) {
                $q->where('nama_voucher', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($providerId = $request->input('provider_id')) {
            $query->whereHas('voucher', function ($q) use ($providerId) {
                $q->where('provider_id', $providerId);
            });
        }

        if ($status = $request->input('status')) {
            if ($status === 'aman') {
                $query->where('stok', '>', 10);
            } elseif ($status === 'menipis') {
                $query->where('stok', '>', 0)->where('stok', '<=', 10);
            } elseif ($status === 'habis') {
                $query->where('stok', '<=', 0);
            }
        }

        $totalCount = (clone $query)->count();
        $stokCabangs = $query->orderBy('stok', 'asc')->paginate(15)->withQueryString();
        $selectedCabang = Cabang::find($selectedCabangId);

        // Summary metrics untuk cabang ini
        $baseCabangQuery = StokCabang::where('cabang_id', $selectedCabangId);
        $totalStokFisik = (int) (clone $baseCabangQuery)->sum('stok');
        $totalVoucherJenis = $vouchers->count();
        $stokAmanCount = (clone $baseCabangQuery)->where('stok', '>', 10)->count();
        $stokMenipisCount = (clone $baseCabangQuery)->where('stok', '>', 0)->where('stok', '<=', 10)->count();
        $stokHabisCount = (clone $baseCabangQuery)->where('stok', '<=', 0)->count();

        $providers = JenisProvider::orderBy('nama_provider')->get();

        return view('stok.cabang', compact(
            'stokCabangs',
            'cabangs',
            'selectedCabang',
            'user',
            'totalCount',
            'totalStokFisik',
            'totalVoucherJenis',
            'stokAmanCount',
            'stokMenipisCount',
            'stokHabisCount',
            'providers'
        ));
    }
}
