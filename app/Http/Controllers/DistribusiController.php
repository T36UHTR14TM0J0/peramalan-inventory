<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Distribusi;
use App\Models\DistribusiDetail;
use App\Models\StokCabang;
use App\Models\StokPusat;
use App\Models\Voucher;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DistribusiController extends Controller
{
    // Menampilkan daftar permohonan & distribusi stok
    public function index(Request $request)
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat', 'Karyawan Cabang'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat distribusi.');
        }

        $user = auth()->user();
        $query = Distribusi::with(['cabang', 'pemohon', 'penyetujui', 'details.voucher'])->latest('tanggal_pengajuan');

        // Jika karyawan cabang, filter ke cabang penugasan
        if ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id) {
            $query->where('cabang_id', $user->cabang_id);
        } elseif ($cabangId = $request->input('cabang_id')) {
            $query->where('cabang_id', $cabangId);
        }

        if ($status = $request->input('status_pengajuan')) {
            $query->where('status_pengajuan', $status);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_distribusi', 'like', "%{$search}%")
                    ->orWhereHas('cabang', function ($cb) use ($search) {
                        $cb->where('nama_cabang', 'like', "%{$search}%");
                    });
            });
        }

        $baseMetricsQuery = Distribusi::query();
        if ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id) {
            $baseMetricsQuery->where('cabang_id', $user->cabang_id);
        }

        $totalCount = (clone $query)->count();
        $totalSemua = (clone $baseMetricsQuery)->count();
        $menungguCount = (clone $baseMetricsQuery)->where('status_pengajuan', 'Menunggu Konfirmasi')->count();
        $dalamPengirimanCount = (clone $baseMetricsQuery)->whereNotNull('tanggal_pengiriman')->where('status_penerimaan', '!=', 'Sudah Diterima')->count();
        $selesaiCount = (clone $baseMetricsQuery)->where('status_penerimaan', 'Sudah Diterima')->count();

        $distribusis = $query->paginate(10)->withQueryString();
        $cabangs = Cabang::all();

        return view('distribusis.index', compact(
            'distribusis',
            'cabangs',
            'user',
            'totalCount',
            'totalSemua',
            'menungguCount',
            'dalamPengirimanCount',
            'selesaiCount'
        ));
    }

    // Formulir pengajuan permohonan stok baru (Cabang)
    public function create()
    {
        if (! auth()->user()->hasRole('Karyawan Cabang')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengajukan permohonan distribusi.');
        }

        $user = auth()->user();
        $cabangs = Cabang::all();
        $cabang = $user?->cabang ?? Cabang::first();
        $vouchers = Voucher::with(['provider', 'jenisVoucher'])->get();
        $stokPusatMap = StokPusat::pluck('stok', 'voucher_id');

        return view('distribusis.create', compact('cabang', 'cabangs', 'vouchers', 'user', 'stokPusatMap'));
    }

    // Menyimpan pengajuan distribusi multi-voucher
    public function store(Request $request)
    {
        if (! auth()->user()->hasRole('Karyawan Cabang')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengajukan permohonan distribusi.');
        }

        $user = auth()->user();
        $cabangId = $user?->cabang_id ?? $request->input('cabang_id');

        $validated = $request->validate([
            'cabang_id' => 'required|exists:cabangs,id',
            'catatan' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.voucher_id' => 'required|exists:vouchers,id',
            'items.*.jumlah_diminta' => 'required|integer|min:1',
        ], [
            'items.required' => 'Minimal pilih satu voucher yang diajukan.',
            'items.*.voucher_id.required' => 'Produk voucher wajib dipilih.',
            'items.*.jumlah_diminta.required' => 'Jumlah pengajuan wajib diisi.',
            'items.*.jumlah_diminta.integer' => 'Jumlah pengajuan harus berupa angka bulat.',
            'items.*.jumlah_diminta.min' => 'Jumlah pengajuan tidak boleh 0 atau kurang dari 1 unit.',
        ]);

        return DB::transaction(function () use ($validated, $user, $cabangId) {
            // 1. Validasi ketersediaan stok pusat per voucher (akumulasi jika ada voucher duplikat)
            $permintaanPerVoucher = [];
            foreach ($validated['items'] as $item) {
                $voucherId = (int) $item['voucher_id'];
                $permintaanPerVoucher[$voucherId] = ($permintaanPerVoucher[$voucherId] ?? 0) + (int) $item['jumlah_diminta'];
            }

            foreach ($permintaanPerVoucher as $voucherId => $totalDiminta) {
                $voucher = Voucher::find($voucherId);
                $stokPusat = StokPusat::firstOrCreate(['voucher_id' => $voucherId], ['stok' => 0]);
                $stokTersedia = (int) $stokPusat->stok;

                if ($stokTersedia <= 0) {
                    return back()->withInput()->with(
                        'error',
                        "Pengajuan ditolak sistem: stok gudang pusat untuk [{$voucher->nama_voucher}] sedang kosong (0)."
                    );
                }

                // Minimal sisa stok pusat setelah pengajuan >= 20% dari stok tersedia (maksimal pengajuan 80%: 4 * S / 5)
                $maksimalPengajuan = intdiv(4 * $stokTersedia, 5);
                $minimalSisa = $stokTersedia - $maksimalPengajuan;

                if ($totalDiminta > $maksimalPengajuan) {
                    return back()->withInput()->with(
                        'error',
                        "Pengajuan ditolak sistem: stok gudang pusat untuk [{$voucher->nama_voucher}] harus menyisakan minimal 20% dari stok tersedia agar tidak kosong (Stok tersedia: {$stokTersedia}, Minimal sisa: {$minimalSisa}, Maksimal pengajuan: {$maksimalPengajuan}, Diminta: {$totalDiminta})."
                    );
                }
            }

            // 2. Jika semua stok tersedia, buat pengajuan dan langsung konfirmasi otomatis
            $kode = 'DST-'.now()->format('Ym').'-'.strtoupper(Str::random(4));

            $distribusi = Distribusi::create([
                'kode_distribusi' => $kode,
                'cabang_id' => $cabangId,
                'tanggal_pengajuan' => now(),
                'status_pengajuan' => 'Dikonfirmasi',
                'status_penerimaan' => 'Belum Diterima',
                'diajukan_oleh' => $user?->id ?? 1,
                'catatan' => $validated['catatan'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                DistribusiDetail::create([
                    'distribusi_id' => $distribusi->id,
                    'voucher_id' => $item['voucher_id'],
                    'jumlah_diminta' => $item['jumlah_diminta'],
                    'jumlah_dikirim' => $item['jumlah_diminta'],
                ]);
            }

            ActivityLogger::log(
                modul: 'Distribusi',
                aksi: 'CREATE',
                deskripsi: "Pengajuan permohonan stok {$kode} oleh Cabang {$distribusi->cabang->nama_cabang} (Dikonfirmasi otomatis oleh sistem)",
                perubahan: ['kode' => $kode, 'status' => 'Dikonfirmasi', 'items_count' => count($validated['items'])]
            );

            return redirect()->route('distribusi.index')
                ->with('success', "Permohonan distribusi {$kode} berhasil diajukan dan langsung dikonfirmasi otomatis karena stok pusat tersedia.");
        });
    }

    // Menampilkan detail pengajuan dan form aksi
    public function show($id)
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat', 'Karyawan Cabang'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat detail distribusi.');
        }

        $distribusi = Distribusi::with(['cabang', 'pemohon', 'penyetujui', 'details.voucher.provider'])->findOrFail($id);
        $user = auth()->user();

        if ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id && $distribusi->cabang_id !== $user->cabang_id) {
            abort(403, 'Anda hanya dapat melihat permohonan distribusi cabang Anda.');
        }

        return view('distribusis.show', compact('distribusi', 'user'));
    }

    // Konfirmasi atau tolak pengajuan (Admin Pusat)
    public function konfirmasi(Request $request, $id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengonfirmasi permohonan distribusi.');
        }

        $distribusi = Distribusi::with('details')->findOrFail($id);

        $request->validate([
            'aksi' => 'required|in:setuju,tolak',
            'catatan_penolakan' => 'required_if:aksi,tolak|nullable|string',
            'items' => 'required_if:aksi,setuju|array',
        ]);

        if ($request->input('aksi') === 'tolak') {
            $distribusi->update([
                'status_pengajuan' => 'Ditolak',
                'catatan_penolakan' => $request->input('catatan_penolakan'),
                'disetujui_oleh' => auth()->id(),
            ]);

            ActivityLogger::log(
                modul: 'Distribusi',
                aksi: 'REJECT',
                deskripsi: "Menolak permohonan distribusi {$distribusi->kode_distribusi}: {$request->input('catatan_penolakan')}"
            );

            return redirect()->route('distribusi.show', $distribusi->id)
                ->with('success', "Permohonan distribusi {$distribusi->kode_distribusi} telah ditolak.");
        }

        // Setuju: simpan jumlah_dikirim yang disetujui pusat
        foreach ($request->input('items', []) as $itemId => $data) {
            $detail = DistribusiDetail::where('distribusi_id', $distribusi->id)->find($itemId);
            if ($detail) {
                $detail->update(['jumlah_dikirim' => (int) ($data['jumlah_dikirim'] ?? $detail->jumlah_diminta)]);
            }
        }

        $distribusi->update([
            'status_pengajuan' => 'Dikonfirmasi',
            'disetujui_oleh' => auth()->id(),
        ]);

        ActivityLogger::log(
            modul: 'Distribusi',
            aksi: 'APPROVE',
            deskripsi: "Menyetujui pengajuan distribusi {$distribusi->kode_distribusi}"
        );

        return redirect()->route('distribusi.show', $distribusi->id)
            ->with('success', "Permohonan distribusi {$distribusi->kode_distribusi} berhasil disetujui. Siap dikirim.");
    }

    // Pengiriman barang fisik ke cabang (Admin Pusat)
    public function kirim($id)
    {
        if (! auth()->user()->hasRole('Admin Pusat')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengirim distribusi.');
        }

        $distribusi = Distribusi::with('details')->findOrFail($id);

        if ($distribusi->status_pengajuan !== 'Dikonfirmasi') {
            return back()->with('error', 'Hanya pengajuan yang berstatus Dikonfirmasi yang dapat dikirim.');
        }

        return DB::transaction(function () use ($distribusi) {
            // Validasi & potong stok pusat
            foreach ($distribusi->details as $item) {
                $jumlahKirim = $item->jumlah_dikirim ?: $item->jumlah_diminta;
                $stokPusat = StokPusat::firstOrCreate(['voucher_id' => $item->voucher_id], ['stok' => 0]);

                if ($stokPusat->stok < $jumlahKirim) {
                    return back()->with('error', "Stok gudang pusat untuk voucher [{$item->voucher->nama_voucher}] tidak mencukupi (Tersedia: {$stokPusat->stok}, Dibutuhkan: {$jumlahKirim}).");
                }

                $stokPusat->decrement('stok', $jumlahKirim);
                if (! $item->jumlah_dikirim) {
                    $item->update(['jumlah_dikirim' => $jumlahKirim]);
                }
            }

            $distribusi->update([
                'tanggal_pengiriman' => now(),
            ]);

            ActivityLogger::log(
                modul: 'Distribusi',
                aksi: 'UPDATE',
                deskripsi: "Mengirim paket distribusi {$distribusi->kode_distribusi} ke Cabang {$distribusi->cabang->nama_cabang}"
            );

            return redirect()->route('distribusi.show', $distribusi->id)
                ->with('success', "Distribusi {$distribusi->kode_distribusi} berhasil dikirim dan stok gudang pusat telah dipotong.");
        });
    }

    // Konfirmasi penerimaan fisik voucher oleh cabang (Karyawan Cabang)
    public function terima(Request $request, $id)
    {
        if (! auth()->user()->hasRole('Karyawan Cabang')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menerima distribusi.');
        }

        $distribusi = Distribusi::with('details')->findOrFail($id);
        $user = auth()->user();

        if ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id && $distribusi->cabang_id !== $user->cabang_id) {
            abort(403, 'Anda hanya dapat mengonfirmasi penerimaan untuk cabang penugasan Anda.');
        }

        if (! $distribusi->tanggal_pengiriman) {
            return back()->with('error', 'Pengiriman belum dilakukan oleh kantor pusat.');
        }

        if ($distribusi->status_penerimaan === 'Sudah Diterima') {
            return back()->with('error', 'Pengiriman ini sudah dikonfirmasi diterima sebelumnya.');
        }

        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.jumlah_diterima' => 'required|integer|min:0',
        ]);

        return DB::transaction(function () use ($distribusi, $validated) {
            foreach ($validated['items'] as $detailId => $data) {
                $detail = DistribusiDetail::where('distribusi_id', $distribusi->id)->findOrFail($detailId);
                $diterima = (int) $data['jumlah_diterima'];

                $detail->update(['jumlah_diterima' => $diterima]);

                // Tambah stok cabang
                $stokCabang = StokCabang::firstOrCreate([
                    'cabang_id' => $distribusi->cabang_id,
                    'voucher_id' => $detail->voucher_id,
                ], ['stok' => 0]);

                $stokCabang->increment('stok', $diterima);
            }

            $distribusi->update([
                'tanggal_diterima' => now(),
                'status_penerimaan' => 'Sudah Diterima',
            ]);

            ActivityLogger::log(
                modul: 'Distribusi',
                aksi: 'UPDATE',
                deskripsi: "Cabang {$distribusi->cabang->nama_cabang} mengonfirmasi penerimaan voucher {$distribusi->kode_distribusi}"
            );

            return redirect()->route('distribusi.show', $distribusi->id)
                ->with('success', 'Penerimaan stok berhasil dikonfirmasi dan ditambahkan ke stok cabang.');
        });
    }
}
