<?php

namespace App\Http\Controllers;

use App\Models\Pemasok;
use App\Models\Pembelian;
use App\Models\PembelianDetail;
use App\Models\StokPusat;
use App\Models\Voucher;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PembelianController extends Controller
{
    // Menampilkan riwayat transaksi pembelian restock
    public function index(Request $request)
    {
        abort_if(! auth()->user()->can('pembelian.view'), 403, 'Anda tidak memiliki hak akses untuk melihat data pembelian.');

        $query = Pembelian::with(['pemasok', 'user', 'details.voucher'])->latest('tanggal_pembelian');

        if ($pemasokId = $request->input('pemasok_id')) {
            $query->where('pemasok_id', $pemasokId);
        }

        if ($search = $request->input('search')) {
            $query->where('kode_pembelian', 'like', "%{$search}%");
        }

        $totalFaktur = Pembelian::count();
        $totalNilai = Pembelian::sum('total_pembelian');
        $totalUnit = PembelianDetail::sum('jumlah');
        $totalPemasok = Pemasok::count();

        $pembelians = $query->paginate(10)->withQueryString();
        $pemasoks = Pemasok::all();

        return view('pembelians.index', compact(
            'pembelians',
            'pemasoks',
            'totalFaktur',
            'totalNilai',
            'totalUnit',
            'totalPemasok'
        ));
    }

    // Formulir input transaksi pembelian baru
    public function create()
    {
        abort_if(! auth()->user()->can('pembelian.create'), 403, 'Anda tidak memiliki hak akses untuk menambah transaksi pembelian.');

        $pemasoks = Pemasok::all();
        $vouchers = Voucher::with('provider')->get();

        return view('pembelians.create', compact('pemasoks', 'vouchers'));
    }

    // Menyimpan transaksi pembelian dan menambah stok pusat otomatis
    public function store(Request $request)
    {
        abort_if(! auth()->user()->can('pembelian.create'), 403, 'Anda tidak memiliki hak akses untuk menambah transaksi pembelian.');

        $validated = $request->validate([
            'pemasok_id' => 'required|exists:pemasoks,id',
            'tanggal_pembelian' => 'required|date',
            'bukti_struk' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:4096',
            'catatan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.voucher_id' => 'required|exists:vouchers,id',
            'items.*.jumlah' => 'required|integer|min:1',
            'items.*.harga_beli' => 'required|integer|min:0',
        ], [
            'pemasok_id.required' => 'Pemasok wajib dipilih.',
            'items.required' => 'Minimal harus menambahkan satu voucher yang dibeli.',
        ]);

        return DB::transaction(function () use ($request, $validated) {
            // Upload bukti struk jika ada
            $strukPath = null;
            if ($request->hasFile('bukti_struk')) {
                $strukPath = $request->file('bukti_struk')->store('struk_pembelian', 'public');
            }

            // Generate kode unik
            $kode = 'BL-'.now()->format('Ym').'-'.strtoupper(Str::random(4));

            $total = 0;
            foreach ($validated['items'] as $item) {
                $total += $item['jumlah'] * $item['harga_beli'];
            }

            $pembelian = Pembelian::create([
                'kode_pembelian' => $kode,
                'tanggal_pembelian' => $validated['tanggal_pembelian'],
                'pemasok_id' => $validated['pemasok_id'],
                'user_id' => auth()->id() ?? 1,
                'total_pembelian' => $total,
                'bukti_struk' => $strukPath,
                'catatan' => $validated['catatan'] ?? null,
            ]);

            // Simpan detail dan tambah stok pusat
            foreach ($validated['items'] as $item) {
                $subtotal = $item['jumlah'] * $item['harga_beli'];

                PembelianDetail::create([
                    'pembelian_id' => $pembelian->id,
                    'voucher_id' => $item['voucher_id'],
                    'jumlah' => $item['jumlah'],
                    'harga_beli' => $item['harga_beli'],
                    'subtotal' => $subtotal,
                ]);

                // Tambah stok pusat
                $stokPusat = StokPusat::firstOrCreate(['voucher_id' => $item['voucher_id']], ['stok' => 0]);
                $stokPusat->increment('stok', $item['jumlah']);
            }

            ActivityLogger::log(
                modul: 'Pembelian',
                aksi: 'CREATE',
                deskripsi: "Mencatat pembelian restock {$kode} senilai Rp ".number_format($total, 0, ',', '.'),
                perubahan: ['kode' => $kode, 'total' => $total, 'items_count' => count($validated['items'])]
            );

            return redirect()->route('pembelian.index')
                ->with('success', "Transaksi pembelian {$kode} berhasil dicatat dan stok gudang pusat telah bertambah.");
        });
    }

    // Menampilkan detail transaksi pembelian
    public function show($id)
    {
        abort_if(! auth()->user()->can('pembelian.view'), 403, 'Anda tidak memiliki hak akses untuk melihat data pembelian.');

        $pembelian = Pembelian::with(['pemasok', 'user', 'details.voucher.provider'])->findOrFail($id);

        return view('pembelians.show', compact('pembelian'));
    }
}
