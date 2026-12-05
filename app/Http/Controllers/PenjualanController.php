<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\StokCabang;
use App\Models\StokPusat;
use App\Models\Voucher;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PenjualanController extends Controller
{
    // Menampilkan riwayat transaksi penjualan (Pusat & Cabang)
    public function index(Request $request)
    {
        abort_if(! auth()->user()->can('penjualan.view'), 403, 'Anda tidak memiliki hak akses untuk melihat transaksi penjualan.');

        $user = auth()->user();
        $query = Penjualan::with(['cabang', 'kasir', 'details.voucher'])->latest('tanggal_penjualan');

        // Jika karyawan cabang, hanya melihat transaksi cabangnya
        if ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id) {
            $query->where('cabang_id', $user->cabang_id);
        } elseif ($cabangId = $request->input('cabang_id')) {
            if ($cabangId === 'pusat') {
                $query->where('tipe_penjualan', 'Pusat');
            } else {
                $query->where('cabang_id', $cabangId);
            }
        }

        if ($search = $request->input('search')) {
            $query->where('kode_penjualan', 'like', "%{$search}%");
        }

        // Hitung metrik KPI ringkasan
        $metricQuery = Penjualan::query();
        if ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id) {
            $metricQuery->where('cabang_id', $user->cabang_id);
        }
        $totalTransaksi = (clone $metricQuery)->count();
        $totalNilai = (clone $metricQuery)->sum('total_penjualan');
        $transaksiHariIni = (clone $metricQuery)->whereDate('tanggal_penjualan', today())->count();

        $detailQuery = PenjualanDetail::query();
        if ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id) {
            $detailQuery->whereHas('penjualan', fn ($q) => $q->where('cabang_id', $user->cabang_id));
        }
        $totalUnit = $detailQuery->sum('jumlah');

        $penjualans = $query->paginate(15)->withQueryString();
        $cabangs = Cabang::all();

        return view('penjualans.index', compact(
            'penjualans',
            'cabangs',
            'user',
            'totalTransaksi',
            'totalNilai',
            'totalUnit',
            'transaksiHariIni'
        ));
    }

    // Formulir kasir transaksi penjualan baru
    public function create()
    {
        abort_if(! auth()->user()->can('penjualan.create'), 403, 'Anda tidak memiliki hak akses untuk mencatat transaksi penjualan.');

        $user = auth()->user();
        $isPusat = ! ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id);
        $cabang = $isPusat ? null : $user->cabang;
        $vouchers = Voucher::with('provider')->get();

        return view('penjualans.create', compact('vouchers', 'user', 'isPusat', 'cabang'));
    }

    // Menyimpan transaksi penjualan dan memotong stok otomatis (Pusat / Cabang)
    public function store(Request $request)
    {
        abort_if(! auth()->user()->can('penjualan.create'), 403, 'Anda tidak memiliki hak akses untuk mencatat transaksi penjualan.');

        $user = auth()->user();
        $isPusat = ! ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id);

        $validated = $request->validate([
            'tanggal_penjualan' => 'required|date',
            'metode_pembayaran' => 'nullable|string|max:50',
            'jumlah_bayar' => 'nullable|integer|min:0',
            'catatan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.voucher_id' => 'required|exists:vouchers,id',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.harga_jual' => 'required|integer|min:0',
        ], [
            'items.required' => 'Minimal harus menambahkan satu voucher yang dijual.',
        ]);

        return DB::transaction(function () use ($validated, $user, $isPusat) {
            $prefix = $isPusat ? 'PJ-PST-' : 'PJ-CAB-';
            $kode = $prefix.now()->format('Ym').'-'.strtoupper(Str::random(4));

            // 1. Validasi ketersediaan stok sebelum transaksi
            foreach ($validated['items'] as $item) {
                $voucher = Voucher::find($item['voucher_id']);
                $qty = $item['jumlah'];

                if ($isPusat) {
                    $stokPusat = StokPusat::firstOrCreate(['voucher_id' => $item['voucher_id']], ['stok' => 0]);
                    if ($stokPusat->stok < $qty) {
                        return back()->withInput()->with('error', "Stok gudang pusat untuk [{$voucher->nama_voucher}] tidak mencukupi (Sisa stok: {$stokPusat->stok}, Diminta: {$qty}).");
                    }
                } else {
                    $stokCabang = StokCabang::firstOrCreate([
                        'cabang_id' => $user->cabang_id,
                        'voucher_id' => $item['voucher_id'],
                    ], ['stok' => 0]);
                    if ($stokCabang->stok < $qty) {
                        return back()->withInput()->with('error', "Stok cabang untuk [{$voucher->nama_voucher}] tidak mencukupi (Sisa stok: {$stokCabang->stok}, Diminta: {$qty}).");
                    }
                }
            }

            // 2. Hitung Total, Validasi Pembayaran & Simpan Header Penjualan
            $total = 0;
            foreach ($validated['items'] as $item) {
                $total += $item['jumlah'] * $item['harga_jual'];
            }

            $jumlahBayar = array_key_exists('jumlah_bayar', $validated) && $validated['jumlah_bayar'] !== null
                ? (int) $validated['jumlah_bayar']
                : $total;

            if ($jumlahBayar < $total) {
                return back()->withInput()->with('error', 'Nominal uang bayar (Rp '.number_format($jumlahBayar, 0, ',', '.').') kurang dari total penjualan (Rp '.number_format($total, 0, ',', '.').').');
            }

            $kembalian = $jumlahBayar - $total;

            $penjualan = Penjualan::create([
                'kode_penjualan' => $kode,
                'tanggal_penjualan' => $validated['tanggal_penjualan'],
                'tipe_penjualan' => $isPusat ? 'Pusat' : 'Cabang',
                'cabang_id' => $isPusat ? null : $user->cabang_id,
                'user_id' => $user?->id ?? 1,
                'total_penjualan' => $total,
                'jumlah_bayar' => $jumlahBayar,
                'kembalian' => $kembalian,
                'metode_pembayaran' => $validated['metode_pembayaran'] ?? 'Tunai',
                'catatan' => $validated['catatan'] ?? null,
            ]);

            // 3. Simpan Detail dan Potong Stok
            foreach ($validated['items'] as $item) {
                $subtotal = $item['jumlah'] * $item['harga_jual'];

                PenjualanDetail::create([
                    'penjualan_id' => $penjualan->id,
                    'voucher_id' => $item['voucher_id'],
                    'jumlah' => $item['jumlah'],
                    'harga_jual' => $item['harga_jual'],
                    'subtotal' => $subtotal,
                ]);

                if ($isPusat) {
                    StokPusat::where('voucher_id', $item['voucher_id'])->decrement('stok', $item['jumlah']);
                } else {
                    StokCabang::where('cabang_id', $user->cabang_id)
                        ->where('voucher_id', $item['voucher_id'])
                        ->decrement('stok', $item['jumlah']);
                }
            }

            ActivityLogger::log(
                modul: 'Penjualan',
                aksi: 'CREATE',
                deskripsi: "Transaksi penjualan {$kode} senilai Rp ".number_format($total, 0, ',', '.').' ('.($isPusat ? 'Penjualan Pusat' : 'Cabang '.$user->cabang?->nama_cabang).')',
                perubahan: ['kode' => $kode, 'total' => $total, 'tipe' => $penjualan->tipe_penjualan]
            );

            return redirect()->route('penjualan.struk', $penjualan->id)
                ->with('success', "Transaksi penjualan {$kode} berhasil disimpan dan stok telah otomatis terpotong.");
        });
    }

    // Menampilkan detail transaksi penjualan
    public function show($id)
    {
        abort_if(! auth()->user()->can('penjualan.view'), 403, 'Anda tidak memiliki hak akses untuk melihat detail transaksi penjualan.');

        $penjualan = Penjualan::with(['cabang', 'kasir', 'details.voucher.provider'])->findOrFail($id);
        $user = auth()->user();

        if ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id && $penjualan->cabang_id !== $user->cabang_id) {
            abort(403, 'Anda hanya dapat melihat transaksi penjualan cabang Anda.');
        }

        return view('penjualans.show', compact('penjualan', 'user'));
    }

    // Menampilkan halaman cetak struk standar Point of Sale (POS)
    public function struk($id)
    {
        abort_if(! auth()->user()->can('penjualan.view'), 403, 'Anda tidak memiliki hak akses untuk mencetak struk transaksi penjualan.');

        $penjualan = Penjualan::with(['cabang', 'kasir', 'details.voucher.provider'])->findOrFail($id);
        $user = auth()->user();

        if ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id && $penjualan->cabang_id !== $user->cabang_id) {
            abort(403, 'Anda hanya dapat mencetak struk transaksi penjualan cabang Anda.');
        }

        return view('penjualans.struk', compact('penjualan', 'user'));
    }
}
