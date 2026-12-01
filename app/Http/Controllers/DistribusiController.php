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
        abort_if(! auth()->user()->can('distribusi.view'), 403, 'Anda tidak memiliki hak akses untuk melihat distribusi.');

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
        abort_if(! auth()->user()->can('distribusi.ajukan'), 403, 'Anda tidak memiliki hak akses untuk mengajukan permohonan distribusi.');

        $user = auth()->user();
        $cabangs = Cabang::all();
        $cabang = $user?->cabang ?? Cabang::first();
        $vouchers = Voucher::with(['provider', 'jenisVoucher'])->get();

        return view('distribusis.create', compact('cabang', 'cabangs', 'vouchers', 'user'));
    }

    // Menyimpan pengajuan distribusi multi-voucher
    public function store(Request $request)
    {
        abort_if(! auth()->user()->can('distribusi.ajukan'), 403, 'Anda tidak memiliki hak akses untuk mengajukan permohonan distribusi.');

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
        ]);

        return DB::transaction(function () use ($validated, $user, $cabangId) {
            $kode = 'DST-'.now()->format('Ym').'-'.strtoupper(Str::random(4));

            $distribusi = Distribusi::create([
                'kode_distribusi' => $kode,
                'cabang_id' => $cabangId,
                'tanggal_pengajuan' => now(),
                'status_pengajuan' => 'Menunggu Konfirmasi',
                'status_penerimaan' => 'Belum Diterima',
                'diajukan_oleh' => $user?->id ?? 1,
                'catatan' => $validated['catatan'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                DistribusiDetail::create([
                    'distribusi_id' => $distribusi->id,
                    'voucher_id' => $item['voucher_id'],
                    'jumlah_diminta' => $item['jumlah_diminta'],
                ]);
            }

            ActivityLogger::log(
                modul: 'Distribusi',
                aksi: 'CREATE',
                deskripsi: "Pengajuan permohonan stok {$kode} oleh Cabang {$distribusi->cabang->nama_cabang}",
                perubahan: ['kode' => $kode, 'items_count' => count($validated['items'])]
            );

            return redirect()->route('distribusi.index')
                ->with('success', "Permohonan distribusi {$kode} berhasil diajukan dan menunggu konfirmasi pusat.");
        });
    }

    // Menampilkan detail pengajuan dan form aksi
    public function show($id)
    {
        abort_if(! auth()->user()->can('distribusi.view'), 403, 'Anda tidak memiliki hak akses untuk melihat detail distribusi.');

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
        abort_if(! auth()->user()->can('distribusi.konfirmasi'), 403, 'Anda tidak memiliki hak akses untuk mengonfirmasi permohonan distribusi.');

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
        abort_if(! auth()->user()->can('distribusi.kirim'), 403, 'Anda tidak memiliki hak akses untuk mengirim distribusi.');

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

    // Konfirmasi penerimaan fisik & checklist voucher oleh cabang (Karyawan Cabang)
    public function terima(Request $request, $id)
    {
        abort_if(! auth()->user()->can('distribusi.terima'), 403, 'Anda tidak memiliki hak akses untuk menerima distribusi.');

        $distribusi = Distribusi::with('details.voucher')->findOrFail($id);
        $user = auth()->user();

        if ($user && $user->hasRole('Karyawan Cabang') && $user->cabang_id && $distribusi->cabang_id !== $user->cabang_id) {
            abort(403, 'Anda hanya dapat mengonfirmasi penerimaan untuk cabang penugasan Anda.');
        }

        if (! $distribusi->tanggal_pengiriman) {
            return back()->with('error', 'Pengiriman belum dilakukan oleh kantor pusat.');
        }

        if ($distribusi->status_penerimaan === 'Sudah Diterima') {
            return back()->with('error', 'Pengiriman ini sudah dikonfirmasi selesai diterima sebelumnya.');
        }

        if ($distribusi->status_penerimaan === 'Menunggu Kekurangan') {
            return back()->with('error', 'Distribusi ini sedang menunggu tindak lanjut pengiriman kekurangan atau retur dari kantor pusat.');
        }

        $validated = $request->validate([
            'catatan_penerimaan' => 'nullable|string|max:1000',
            'items' => 'required|array',
            'items.*.jumlah_diterima' => 'required|integer|min:0',
            'items.*.status_checklist' => 'nullable|in:Sesuai,Kurang,Tidak Sesuai',
            'items.*.catatan_checklist' => 'nullable|string|max:500',
        ]);

        // Validasi bisnis per item sebelum menulis ke database
        foreach ($validated['items'] as $detailId => $data) {
            $detail = $distribusi->details->firstWhere('id', (int) $detailId);
            if (! $detail) {
                return back()->withInput()->with('error', 'Item distribusi tidak valid.');
            }

            $sudahDiterimaSebelumnya = (int) ($detail->jumlah_diterima ?? 0);
            $sisaDiharapkan = max(0, (int) $detail->jumlah_dikirim - $sudahDiterimaSebelumnya);
            $inputDiterima = (int) $data['jumlah_diterima'];
            $statusChecklist = $data['status_checklist'] ?? ($inputDiterima === $sisaDiharapkan ? 'Sesuai' : 'Kurang');
            $catatanItem = trim((string) ($data['catatan_checklist'] ?? ''));

            if ($inputDiterima > $sisaDiharapkan) {
                return back()->withInput()->with(
                    'error',
                    "Jumlah diterima untuk {$detail->voucher->nama_voucher} ({$inputDiterima} unit) tidak boleh melebihi sisa yang dikirim ({$sisaDiharapkan} unit)."
                );
            }

            if ($statusChecklist === 'Sesuai' && $inputDiterima !== $sisaDiharapkan) {
                return back()->withInput()->with(
                    'error',
                    "Item {$detail->voucher->nama_voucher} ditandai Sesuai, sehingga jumlah diterima harus {$sisaDiharapkan} unit."
                );
            }

            if ($statusChecklist === 'Kurang' && $inputDiterima >= $sisaDiharapkan) {
                return back()->withInput()->with(
                    'error',
                    "Item {$detail->voucher->nama_voucher} ditandai Kurang, sehingga jumlah diterima harus lebih kecil dari {$sisaDiharapkan} unit."
                );
            }

            if (in_array($statusChecklist, ['Kurang', 'Tidak Sesuai'], true) && $catatanItem === '' && trim((string) ($validated['catatan_penerimaan'] ?? '')) === '') {
                return back()->withInput()->with(
                    'error',
                    "Mohon isi catatan feedback untuk {$detail->voucher->nama_voucher} karena berstatus {$statusChecklist}."
                );
            }
        }

        return DB::transaction(function () use ($distribusi, $validated) {
            $adaMasalah = false;

            foreach ($validated['items'] as $detailId => $data) {
                $detail = DistribusiDetail::where('distribusi_id', $distribusi->id)->findOrFail($detailId);
                $sudahDiterimaSebelumnya = (int) ($detail->jumlah_diterima ?? 0);
                $sisaDiharapkan = max(0, (int) $detail->jumlah_dikirim - $sudahDiterimaSebelumnya);
                $inputDiterima = (int) $data['jumlah_diterima'];
                $statusChecklist = $data['status_checklist'] ?? ($inputDiterima === $sisaDiharapkan ? 'Sesuai' : 'Kurang');

                // Jika barang ditolak/dikembalikan (Tidak Sesuai), tidak ada tambahan stok masuk cabang
                $tambahanStok = $statusChecklist === 'Tidak Sesuai' ? 0 : $inputDiterima;
                $totalDiterima = $sudahDiterimaSebelumnya + $tambahanStok;

                if ($totalDiterima < (int) $detail->jumlah_dikirim || $statusChecklist === 'Tidak Sesuai') {
                    $adaMasalah = true;
                }

                $detail->update([
                    'jumlah_diterima' => $totalDiterima,
                    'status_checklist' => $statusChecklist,
                    'catatan_checklist' => $data['catatan_checklist'] ?? null,
                ]);

                if ($tambahanStok > 0) {
                    $stokCabang = StokCabang::firstOrCreate([
                        'cabang_id' => $distribusi->cabang_id,
                        'voucher_id' => $detail->voucher_id,
                    ], ['stok' => 0]);

                    $stokCabang->increment('stok', $tambahanStok);
                }
            }

            if ($adaMasalah) {
                $distribusi->update([
                    'status_penerimaan' => 'Menunggu Kekurangan',
                    'catatan_penerimaan' => $validated['catatan_penerimaan'] ?? $distribusi->catatan_penerimaan,
                ]);

                ActivityLogger::log(
                    modul: 'Distribusi',
                    aksi: 'UPDATE',
                    deskripsi: "Cabang {$distribusi->cabang->nama_cabang} melaporkan selisih/retur pada penerimaan {$distribusi->kode_distribusi}"
                );

                return redirect()->route('distribusi.show', $distribusi->id)
                    ->with('success', 'Checklist penerimaan tersimpan. Stok fisik yang sesuai telah ditambahkan ke cabang, dan feedback kekurangan/retur diteruskan ke pusat.');
            }

            $distribusi->update([
                'tanggal_diterima' => now(),
                'status_penerimaan' => 'Sudah Diterima',
                'catatan_penerimaan' => $validated['catatan_penerimaan'] ?? $distribusi->catatan_penerimaan,
                'resolusi_selisih' => $distribusi->resolusi_selisih ?? 'Lengkap Sesuai Surat Jalan',
            ]);

            ActivityLogger::log(
                modul: 'Distribusi',
                aksi: 'UPDATE',
                deskripsi: "Cabang {$distribusi->cabang->nama_cabang} mengonfirmasi penerimaan lengkap voucher {$distribusi->kode_distribusi}"
            );

            return redirect()->route('distribusi.show', $distribusi->id)
                ->with('success', 'Penerimaan stok lengkap berhasil dikonfirmasi dan ditambahkan ke stok cabang.');
        });
    }

    // Tindak lanjut pusat atas kekurangan atau barang tidak sesuai dari cabang
    public function tindakLanjut(Request $request, $id)
    {
        abort_if(! auth()->user()->can('distribusi.kirim'), 403, 'Anda tidak memiliki hak akses untuk menindaklanjuti kekurangan distribusi.');

        $distribusi = Distribusi::with('details.voucher')->findOrFail($id);

        if ($distribusi->status_penerimaan !== 'Menunggu Kekurangan') {
            return back()->with('error', 'Hanya distribusi berstatus Menunggu Kekurangan yang dapat ditindaklanjuti.');
        }

        $validated = $request->validate([
            'aksi_tindak_lanjut' => 'required|in:kirim_susulan_tanpa_potong,kirim_susulan_potong_stok,kembalikan_ke_pusat,catat_hilang',
        ]);

        $aksi = $validated['aksi_tindak_lanjut'];

        return DB::transaction(function () use ($distribusi, $aksi) {
            if (in_array($aksi, ['kirim_susulan_tanpa_potong', 'kirim_susulan_potong_stok'], true)) {
                if ($aksi === 'kirim_susulan_potong_stok') {
                    foreach ($distribusi->details as $item) {
                        $sisa = max(0, (int) $item->jumlah_dikirim - (int) ($item->jumlah_diterima ?? 0));
                        if ($sisa <= 0) {
                            continue;
                        }

                        $stokPusat = StokPusat::firstOrCreate(['voucher_id' => $item->voucher_id], ['stok' => 0]);
                        if ($stokPusat->stok < $sisa) {
                            return back()->with('error', "Stok gudang pusat untuk voucher [{$item->voucher->nama_voucher}] tidak mencukupi untuk kirim susulan (Tersedia: {$stokPusat->stok}, Dibutuhkan: {$sisa}).");
                        }

                        $stokPusat->decrement('stok', $sisa);
                    }
                }

                $distribusi->update([
                    'status_penerimaan' => 'Pengiriman Susulan',
                    'tanggal_pengiriman' => now(),
                    'resolusi_selisih' => $aksi === 'kirim_susulan_tanpa_potong'
                        ? 'Kirim Susulan (Barang Tertinggal di Gudang)'
                        : 'Kirim Susulan (Ambil Stok Baru Pusat)',
                ]);

                ActivityLogger::log(
                    modul: 'Distribusi',
                    aksi: 'UPDATE',
                    deskripsi: "Pusat mengirim susulan/pengganti untuk {$distribusi->kode_distribusi} ({$distribusi->resolusi_selisih})"
                );

                return redirect()->route('distribusi.show', $distribusi->id)
                    ->with('success', 'Pengiriman susulan/pengganti telah diterbitkan. Menunggu konfirmasi checklist penerimaan dari cabang.');
            }

            // Penutupan selisih tanpa kirim susulan
            if ($aksi === 'kembalikan_ke_pusat') {
                foreach ($distribusi->details as $item) {
                    $sisa = max(0, (int) $item->jumlah_dikirim - (int) ($item->jumlah_diterima ?? 0));
                    if ($sisa > 0) {
                        $stokPusat = StokPusat::firstOrCreate(['voucher_id' => $item->voucher_id], ['stok' => 0]);
                        $stokPusat->increment('stok', $sisa);
                    }
                }
            }

            $labelResolusi = $aksi === 'kembalikan_ke_pusat'
                ? 'Ditutup (Sisa Dikembalikan ke Stok Pusat)'
                : 'Ditutup (Selisih Dicatat Hilang/Rusak)';

            $distribusi->update([
                'status_penerimaan' => 'Sudah Diterima',
                'tanggal_diterima' => now(),
                'resolusi_selisih' => $labelResolusi,
            ]);

            ActivityLogger::log(
                modul: 'Distribusi',
                aksi: 'UPDATE',
                deskripsi: "Pusat menutup selisih distribusi {$distribusi->kode_distribusi}: {$labelResolusi}"
            );

            return redirect()->route('distribusi.show', $distribusi->id)
                ->with('success', "Selisih distribusi berhasil diselesaikan ({$labelResolusi}).");
        });
    }
}
