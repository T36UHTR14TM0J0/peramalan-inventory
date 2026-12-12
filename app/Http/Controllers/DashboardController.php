<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Distribusi;
use App\Models\DistribusiDetail;
use App\Models\JenisProvider;
use App\Models\Pembelian;
use App\Models\PembelianDetail;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\StokCabang;
use App\Models\StokPusat;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // Palet warna standar per provider untuk Chart.js
    private array $providerColorMap = [
        'telkomsel' => '#EF4444',
        'indosat' => '#F59E0B',
        'indosat ooredoo' => '#F59E0B',
        'xl' => '#2563EB',
        'xl axiata' => '#2563EB',
        'axis' => '#8B5CF6',
        'tri' => '#10B981',
        'three' => '#10B981',
        'smartfren' => '#EC4899',
        'by.u' => '#06B6D4',
    ];

    private array $paletteFallback = [
        '#2563EB', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899',
        '#06B6D4', '#64748B', '#F97316', '#14B8A6', '#6366F1',
    ];

    // Menampilkan Dashboard Utama yang ditentukan secara otomatis berdasarkan peran pengguna yang login
    public function index(Request $request)
    {
        $user = auth()->user();

        // 1. Tentukan tampilan dashboard mutlak berdasarkan Peran (Role) pengguna yang sedang login
        if ($user && $user->hasRole('Owner')) {
            $activeView = 'owner';
        } elseif ($user && $user->hasRole('Karyawan Cabang')) {
            $activeView = 'cabang';
        } else {
            // Admin Pusat atau staf manajemen pusat lainnya
            $activeView = 'pusat';
        }

        // 2. Data Cabang, Provider & Parameter Filter Dashboard
        $semuaCabang = Cabang::orderBy('nama_cabang')->get();
        $semuaProvider = JenisProvider::orderBy('nama_provider')->get();

        $filterBulan = $request->has('bulan')
            ? ($request->filled('bulan') ? max(1, min(12, (int) $request->input('bulan'))) : null)
            : now()->month;
        $filterTahun = $request->has('tahun')
            ? ($request->filled('tahun') ? max(2020, min(now()->year + 1, (int) $request->input('tahun'))) : null)
            : now()->year;
        $anchorYear = $filterTahun ?? now()->year;
        $anchorMonth = $filterBulan ?? ($anchorYear === now()->year ? now()->month : 12);
        $filterDate = Carbon::createFromDate($anchorYear, $anchorMonth, 1);
        $filterCabangId = $activeView === 'cabang' ? null : $request->input('cabang_id');
        $filterProviderId = $request->filled('provider_id') ? (int) $request->input('provider_id') : null;

        if ($activeView === 'cabang') {
            $selectedCabangId = $user?->cabang_id ?: $semuaCabang->first()?->id;
            $selectedCabang = $user?->cabang ?? Cabang::find($selectedCabangId) ?? $semuaCabang->first();
        } else {
            $selectedCabangId = ($user && $user->cabang_id) ? $user->cabang_id : $semuaCabang->first()?->id;
            $selectedCabang = Cabang::find($selectedCabangId) ?? $semuaCabang->first();
        }

        // Helper scope filter periode (bulan & tahun opsional: null = semua)
        $applyDateScope = function ($query, string $column = 'tanggal_penjualan') use ($filterBulan, $filterTahun) {
            if ($filterTahun !== null) {
                $query->whereYear($column, $filterTahun);
            }
            if ($filterBulan !== null) {
                $query->whereMonth($column, $filterBulan);
            }

            return $query;
        };

        // Helper scope filter lokasi & provider untuk query Penjualan
        $applyPenjualanScope = function ($query) use ($filterCabangId, $filterProviderId) {
            if ($filterCabangId === 'pusat') {
                $query->where('tipe_penjualan', 'Pusat');
            } elseif (! empty($filterCabangId)) {
                $query->where('cabang_id', (int) $filterCabangId);
            }

            if ($filterProviderId) {
                $query->whereHas('details.voucher', fn ($q) => $q->where('provider_id', $filterProviderId));
            }

            return $query;
        };

        // Helper scope filter cabang untuk query Distribusi
        $applyDistribusiScope = function ($query) use ($filterCabangId) {
            if (! empty($filterCabangId) && $filterCabangId !== 'pusat') {
                $query->where('cabang_id', (int) $filterCabangId);
            }

            return $query;
        };

        // 3. Metrik Utama Global
        $totalCabang = $semuaCabang->count();
        $totalVoucher = $filterProviderId
            ? Voucher::where('provider_id', $filterProviderId)->count()
            : Voucher::count();
        $totalPengguna = User::count();

        // Total Penjualan & Pembelian Periode Terpilih + Rincian Pusat vs Cabang
        $penjualanBulanIni = (int) $applyDateScope(
            $applyPenjualanScope(Penjualan::query())
        )->sum('total_penjualan');

        $penjualanBulanIniPusat = (int) $applyDateScope(
            $applyPenjualanScope(Penjualan::where('tipe_penjualan', 'Pusat'))
        )->sum('total_penjualan');
        $penjualanBulanIniCabang = max(0, $penjualanBulanIni - $penjualanBulanIniPusat);

        $penjualanHariIniPusat = (int) $applyPenjualanScope(
            Penjualan::whereDate('tanggal_penjualan', today())
                ->where('tipe_penjualan', 'Pusat')
        )->sum('total_penjualan');
        $penjualanHariIniCabang = (int) $applyPenjualanScope(
            Penjualan::whereDate('tanggal_penjualan', today())
                ->where('tipe_penjualan', '!=', 'Pusat')
        )->sum('total_penjualan');

        $pembelianQuery = $applyDateScope(Pembelian::query(), 'tanggal_pembelian');
        if ($filterProviderId) {
            $pembelianQuery->whereHas('details.voucher', fn ($q) => $q->where('provider_id', $filterProviderId));
        }
        $pembelianBulanIni = (int) $pembelianQuery->sum('total_pembelian');

        // Status Distribusi Global
        $distribusiMenunggu = $applyDistribusiScope(Distribusi::where('status_pengajuan', 'Menunggu Konfirmasi'))->count();
        $distribusiDalamKirim = $applyDistribusiScope(
            Distribusi::where('status_pengajuan', 'Dikonfirmasi')
                ->whereNotNull('tanggal_pengiriman')
                ->where('status_penerimaan', 'Belum Diterima')
        )->count();
        $distribusiSelesai = $applyDistribusiScope(Distribusi::where('status_penerimaan', 'Sudah Diterima'))->count();
        $distribusiDitolak = $applyDistribusiScope(Distribusi::where('status_pengajuan', 'Ditolak'))->count();

        // Transaksi Global Terbaru
        $penjualanTerbaru = $applyPenjualanScope(
            Penjualan::with(['cabang', 'kasir'])->latest('tanggal_penjualan')
        )->take(5)->get();
        $distribusiTerbaru = $applyDistribusiScope(
            Distribusi::with(['cabang', 'pemohon'])->latest('tanggal_pengajuan')
        )->take(5)->get();

        // Alert Stok Menipis di Pusat (<= 20 unit)
        $stokPusatMenipisQuery = StokPusat::with(['voucher.provider', 'voucher.jenisVoucher'])
            ->where('stok', '<=', 20);
        if ($filterProviderId) {
            $stokPusatMenipisQuery->whereHas('voucher', fn ($q) => $q->where('provider_id', $filterProviderId));
        }
        $stokPusatMenipis = $stokPusatMenipisQuery->get();

        // 4. Data Khusus & Analitik OWNER (Eksekutif & Finansial)
        $cogsBulanIni = (int) PenjualanDetail::whereHas('penjualan', function ($q) use ($applyDateScope, $applyPenjualanScope) {
            $applyDateScope($q);
            $applyPenjualanScope($q);
        })
            ->when($filterProviderId, fn ($q) => $q->whereHas('voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
            ->join('vouchers', 'penjualan_details.voucher_id', '=', 'vouchers.id')
            ->sum(DB::raw('penjualan_details.jumlah * vouchers.harga_modal'));

        $labaKotorBulanIni = max(0, $penjualanBulanIni - $cogsBulanIni);
        $marginPersen = $penjualanBulanIni > 0 ? round(($labaKotorBulanIni / $penjualanBulanIni) * 100, 1) : 0;
        $unitTerjualBulanIni = (int) PenjualanDetail::whereHas('penjualan', function ($q) use ($applyDateScope, $applyPenjualanScope) {
            $applyDateScope($q);
            $applyPenjualanScope($q);
        })
            ->when($filterProviderId, fn ($q) => $q->whereHas('voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
            ->sum('jumlah');

        // Chart Owner 1: Tren Finansial 6 Bulan Terakhir (berakhir pada periode terpilih)
        $bulanLabels = [];
        $ownerPenjualanData = [];
        $ownerPembelianData = [];
        for ($i = 5; $i >= 0; $i--) {
            $tgl = $filterDate->copy()->subMonths($i);
            $bulanLabels[] = $tgl->translatedFormat('M Y');

            $pj = (int) $applyPenjualanScope(
                Penjualan::whereYear('tanggal_penjualan', $tgl->year)
                    ->whereMonth('tanggal_penjualan', $tgl->month)
            )->sum('total_penjualan');
            $ownerPenjualanData[] = $pj;

            $pbQuery = Pembelian::whereYear('tanggal_pembelian', $tgl->year)
                ->whereMonth('tanggal_pembelian', $tgl->month);
            if ($filterProviderId) {
                $pbQuery->whereHas('details.voucher', fn ($q) => $q->where('provider_id', $filterProviderId));
            }
            $ownerPembelianData[] = (int) $pbQuery->sum('total_pembelian');
        }

        // Chart Owner 2: Komposisi Penjualan per Operator / Provider
        $providerSales = PenjualanDetail::with(['voucher.provider'])
            ->whereHas('penjualan', function ($q) use ($applyDateScope, $applyPenjualanScope) {
                $applyDateScope($q);
                $applyPenjualanScope($q);
            })
            ->when($filterProviderId, fn ($q) => $q->whereHas('voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
            ->select('voucher_id', DB::raw('SUM(subtotal) as total_omset'), DB::raw('SUM(jumlah) as total_unit'))
            ->groupBy('voucher_id')
            ->get()
            ->groupBy(function ($item) {
                return $item->voucher?->provider?->nama_provider ?? $item->voucher?->operator ?? 'Lainnya';
            })
            ->map(function ($items) {
                return [
                    'omset' => (int) $items->sum('total_omset'),
                    'unit' => (int) $items->sum('total_unit'),
                ];
            })
            ->sortByDesc('omset');

        $ownerProviderLabels = $providerSales->keys()->values()->all();
        $ownerProviderOmsetData = $providerSales->pluck('omset')->values()->all();
        $ownerProviderUnitData = $providerSales->pluck('unit')->values()->all();
        $ownerProviderColors = $this->resolveColors($ownerProviderLabels);

        // Chart Owner 3: Peringkat Penjualan per Cabang vs Pusat (Horizontal Bar Chart)
        $cabangSales = $applyDateScope(
            $applyPenjualanScope(Penjualan::with('cabang'))
        )
            ->select('cabang_id', 'tipe_penjualan', DB::raw('SUM(total_penjualan) as omset'))
            ->groupBy('cabang_id', 'tipe_penjualan')
            ->get()
            ->groupBy(function ($item) {
                if ($item->tipe_penjualan === 'Pusat' || empty($item->cabang_id)) {
                    return 'Kantor Pusat';
                }

                return $item->cabang?->nama_cabang ?? 'Cabang #'.$item->cabang_id;
            })
            ->map(function ($items) {
                return (int) $items->sum('omset');
            })
            ->sortByDesc(fn ($val) => $val);

        $ownerCabangLabels = $cabangSales->keys()->values()->all();
        $ownerCabangOmsetData = $cabangSales->values()->all();

        // Chart Owner 4: Tren Omset Harian 14 Hari Terakhir
        $dailyLabels = [];
        $dailyOmsetData = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = today()->copy()->subDays($i);
            $dailyLabels[] = $day->format('d M');
            $dailyOmsetData[] = (int) $applyPenjualanScope(
                Penjualan::whereDate('tanggal_penjualan', $day)
            )->sum('total_penjualan');
        }

        // 5. Data Khusus & Analitik PUSAT (Admin Logistik & Gudang Pusat)
        $stokPusatQuery = StokPusat::query()
            ->when($filterProviderId, fn ($q) => $q->whereHas('voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)));

        $totalUnitStokPusat = (int) (clone $stokPusatQuery)->sum('stok');
        $nilaiAsetStokPusat = (int) (clone $stokPusatQuery)
            ->join('vouchers', 'stok_pusat.voucher_id', '=', 'vouchers.id')
            ->sum(DB::raw('stok_pusat.stok * vouchers.harga_modal'));

        $unitDalamPengiriman = (int) DistribusiDetail::whereHas('distribusi', function ($q) use ($applyDistribusiScope) {
            $q->where('status_pengajuan', 'Dikonfirmasi')
                ->whereNotNull('tanggal_pengiriman')
                ->where('status_penerimaan', 'Belum Diterima');
            $applyDistribusiScope($q);
        })
            ->when($filterProviderId, fn ($q) => $q->whereHas('voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
            ->sum('jumlah_dikirim');

        // Chart Pusat 1: Alur Logistik Masuk vs Keluar 6 Bulan Terakhir
        $pusatMasukUnitData = [];
        $pusatKeluarUnitData = [];
        for ($i = 5; $i >= 0; $i--) {
            $tgl = $filterDate->copy()->subMonths($i);

            $masuk = (int) PembelianDetail::whereHas('pembelian', function ($q) use ($tgl) {
                $q->whereYear('tanggal_pembelian', $tgl->year)->whereMonth('tanggal_pembelian', $tgl->month);
            })
                ->when($filterProviderId, fn ($q) => $q->whereHas('voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
                ->sum('jumlah');
            $pusatMasukUnitData[] = $masuk;

            $keluar = (int) DistribusiDetail::whereHas('distribusi', function ($q) use ($tgl, $applyDistribusiScope) {
                $q->whereYear('tanggal_pengajuan', $tgl->year)
                    ->whereMonth('tanggal_pengajuan', $tgl->month)
                    ->whereIn('status_pengajuan', ['Dikonfirmasi', 'Selesai']);
                $applyDistribusiScope($q);
            })
                ->when($filterProviderId, fn ($q) => $q->whereHas('voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
                ->sum('jumlah_dikirim');
            $pusatKeluarUnitData[] = $keluar;
        }

        // Chart Pusat 2: Alokasi Distribusi per Cabang
        $distribusiPerCabang = $applyDateScope(
            DistribusiDetail::join('distribusis', 'distribusi_details.distribusi_id', '=', 'distribusis.id')
                ->join('cabangs', 'distribusis.cabang_id', '=', 'cabangs.id')
                ->whereIn('distribusis.status_pengajuan', ['Dikonfirmasi', 'Selesai']),
            'distribusis.tanggal_pengajuan'
        )
            ->when(! empty($filterCabangId) && $filterCabangId !== 'pusat', fn ($q) => $q->where('distribusis.cabang_id', (int) $filterCabangId))
            ->when($filterProviderId, fn ($q) => $q->whereHas('voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
            ->select('cabangs.nama_cabang', DB::raw('SUM(distribusi_details.jumlah_dikirim) as total_unit'))
            ->groupBy('cabangs.nama_cabang')
            ->pluck('total_unit', 'cabangs.nama_cabang');

        $pusatCabangDistLabels = $distribusiPerCabang->keys()->values()->all();
        $pusatCabangDistData = $distribusiPerCabang->values()->all();

        // Chart Pusat 3: Komposisi Stok Gudang Pusat per Operator
        $stokPusatProvider = StokPusat::with('voucher.provider')
            ->when($filterProviderId, fn ($q) => $q->whereHas('voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
            ->get()
            ->groupBy(function ($item) {
                return $item->voucher?->provider?->nama_provider ?? $item->voucher?->operator ?? 'Lainnya';
            })
            ->map(fn ($items) => (int) $items->sum('stok'))
            ->filter(fn ($val) => $val > 0)
            ->sortByDesc(fn ($v) => $v);

        $pusatStokProviderLabels = $stokPusatProvider->keys()->values()->all();
        $pusatStokProviderData = $stokPusatProvider->values()->all();
        $pusatStokProviderColors = $this->resolveColors($pusatStokProviderLabels);

        // 6. Data Khusus & Analitik CABANG (Karyawan Cabang & Operasional Lokal)
        $stokCabangUser = collect();
        $penjualanCabangHariIni = 0;
        $penjualanCabangBulanIni = 0;
        $totalUnitStokCabang = 0;
        $distribusiCabangPending = 0;
        $distribusiCabangKirim = 0;
        $distribusiCabangSelesai = 0;
        $transaksiCabangTerbaru = collect();
        $distribusiCabangTerbaru = collect();

        $cabangHarianLabels = [];
        $cabangHarianOmsetData = [];
        $cabangProviderLabels = [];
        $cabangProviderData = [];
        $cabangProviderColors = [];
        $cabangMetodeLabels = [];
        $cabangMetodeData = [];
        $topVoucherLabels = [];
        $topVoucherUnitData = [];

        if ($selectedCabangId) {
            $stokCabangUser = StokCabang::with(['voucher.provider', 'voucher.jenisVoucher'])
                ->where('cabang_id', $selectedCabangId)
                ->when($filterProviderId, fn ($q) => $q->whereHas('voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
                ->get();
            $totalUnitStokCabang = (int) $stokCabangUser->sum('stok');

            $penjualanCabangHariIni = (int) Penjualan::where('cabang_id', $selectedCabangId)
                ->whereDate('tanggal_penjualan', today())
                ->when($filterProviderId, fn ($q) => $q->whereHas('details.voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
                ->sum('total_penjualan');

            $penjualanCabangBulanIni = (int) $applyDateScope(
                Penjualan::where('cabang_id', $selectedCabangId)
                    ->when($filterProviderId, fn ($q) => $q->whereHas('details.voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
            )->sum('total_penjualan');

            $distribusiCabangPending = Distribusi::where('cabang_id', $selectedCabangId)
                ->where('status_pengajuan', 'Menunggu Konfirmasi')
                ->count();

            $distribusiCabangKirim = Distribusi::where('cabang_id', $selectedCabangId)
                ->where('status_pengajuan', 'Dikonfirmasi')
                ->where('status_penerimaan', 'Belum Diterima')
                ->count();

            $distribusiCabangSelesai = Distribusi::where('cabang_id', $selectedCabangId)
                ->where('status_penerimaan', 'Sudah Diterima')
                ->count();

            $transaksiCabangTerbaru = Penjualan::where('cabang_id', $selectedCabangId)
                ->when($filterProviderId, fn ($q) => $q->whereHas('details.voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
                ->with(['kasir'])
                ->latest('tanggal_penjualan')
                ->take(5)
                ->get();

            $distribusiCabangTerbaru = Distribusi::where('cabang_id', $selectedCabangId)
                ->with(['pemohon'])
                ->latest('tanggal_pengajuan')
                ->take(5)
                ->get();

            // Chart Cabang 1: Tren Penjualan 7 Hari Terakhir
            for ($i = 6; $i >= 0; $i--) {
                $day = today()->copy()->subDays($i);
                $cabangHarianLabels[] = $day->translatedFormat('D, d M');
                $cabangHarianOmsetData[] = (int) Penjualan::where('cabang_id', $selectedCabangId)
                    ->whereDate('tanggal_penjualan', $day)
                    ->when($filterProviderId, fn ($q) => $q->whereHas('details.voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
                    ->sum('total_penjualan');
            }

            // Chart Cabang 2: Komposisi Stok Cabang per Provider
            $cabangProviderStok = $stokCabangUser->groupBy(function ($item) {
                return $item->voucher?->provider?->nama_provider ?? $item->voucher?->operator ?? 'Lainnya';
            })->map(fn ($items) => (int) $items->sum('stok'))->filter(fn ($v) => $v > 0);

            $cabangProviderLabels = $cabangProviderStok->keys()->values()->all();
            $cabangProviderData = $cabangProviderStok->values()->all();
            $cabangProviderColors = $this->resolveColors($cabangProviderLabels);

            // Chart Cabang 3: Top 5 Voucher Terlaris di Cabang Ini
            $topVouchers = PenjualanDetail::whereHas('penjualan', function ($q) use ($selectedCabangId, $applyDateScope) {
                $q->where('cabang_id', $selectedCabangId);
                $applyDateScope($q);
            })
                ->when($filterProviderId, fn ($q) => $q->whereHas('voucher', fn ($vq) => $vq->where('provider_id', $filterProviderId)))
                ->with('voucher')
                ->select('voucher_id', DB::raw('SUM(jumlah) as total_terjual'))
                ->groupBy('voucher_id')
                ->orderByDesc('total_terjual')
                ->take(5)
                ->get();

            $topVoucherLabels = $topVouchers->map(fn ($t) => $t->voucher?->nama_voucher ?? 'Voucher #'.$t->voucher_id)->values()->all();
            $topVoucherUnitData = $topVouchers->pluck('total_terjual')->map(fn ($v) => (int) $v)->values()->all();

            // Chart Cabang 4: Komposisi Nilai Barang Keluar per Operator
            $operatorSales = PenjualanDetail::join('penjualans', 'penjualan_details.penjualan_id', '=', 'penjualans.id')
                ->join('vouchers', 'penjualan_details.voucher_id', '=', 'vouchers.id')
                ->leftJoin('jenis_providers', 'vouchers.provider_id', '=', 'jenis_providers.id')
                ->where('penjualans.cabang_id', $selectedCabangId)
                ->when($filterTahun, fn ($q) => $q->whereYear('penjualans.tanggal_penjualan', $filterTahun))
                ->when($filterBulan, fn ($q) => $q->whereMonth('penjualans.tanggal_penjualan', $filterBulan))
                ->when($filterProviderId, fn ($q) => $q->where('vouchers.provider_id', $filterProviderId))
                ->selectRaw('COALESCE(jenis_providers.nama_provider, "Lainnya") as provider, SUM(penjualan_details.subtotal) as total')
                ->groupBy('provider')
                ->orderByDesc('total')
                ->get();

            $cabangMetodeLabels = $operatorSales->pluck('provider')->values()->all();
            $cabangMetodeData = $operatorSales->pluck('total')->map(fn ($v) => (int) $v)->values()->all();
        }

        // Kompatibilitas variabel lama untuk tes Feature
        $penjualanCabangUser = $penjualanCabangHariIni;

        return view('dashboard.index', compact(
            'user',
            'activeView',
            'semuaCabang',
            'semuaProvider',
            'filterBulan',
            'filterTahun',
            'filterDate',
            'filterCabangId',
            'filterProviderId',
            'selectedCabang',
            'selectedCabangId',
            'totalCabang',
            'totalVoucher',
            'totalPengguna',
            'penjualanBulanIni',
            'penjualanBulanIniPusat',
            'penjualanBulanIniCabang',
            'penjualanHariIniPusat',
            'penjualanHariIniCabang',
            'pembelianBulanIni',
            'distribusiMenunggu',
            'distribusiDalamKirim',
            'distribusiSelesai',
            'distribusiDitolak',
            'penjualanTerbaru',
            'distribusiTerbaru',
            'stokPusatMenipis',
            // Variabel Owner
            'cogsBulanIni',
            'labaKotorBulanIni',
            'marginPersen',
            'unitTerjualBulanIni',
            'bulanLabels',
            'ownerPenjualanData',
            'ownerPembelianData',
            'ownerProviderLabels',
            'ownerProviderOmsetData',
            'ownerProviderUnitData',
            'ownerProviderColors',
            'ownerCabangLabels',
            'ownerCabangOmsetData',
            'dailyLabels',
            'dailyOmsetData',
            // Variabel Pusat
            'totalUnitStokPusat',
            'nilaiAsetStokPusat',
            'unitDalamPengiriman',
            'pusatMasukUnitData',
            'pusatKeluarUnitData',
            'pusatCabangDistLabels',
            'pusatCabangDistData',
            'pusatStokProviderLabels',
            'pusatStokProviderData',
            'pusatStokProviderColors',
            // Variabel Cabang
            'stokCabangUser',
            'penjualanCabangUser',
            'penjualanCabangHariIni',
            'penjualanCabangBulanIni',
            'totalUnitStokCabang',
            'distribusiCabangPending',
            'distribusiCabangKirim',
            'distribusiCabangSelesai',
            'transaksiCabangTerbaru',
            'distribusiCabangTerbaru',
            'cabangHarianLabels',
            'cabangHarianOmsetData',
            'cabangProviderLabels',
            'cabangProviderData',
            'cabangProviderColors',
            'topVoucherLabels',
            'topVoucherUnitData',
            'cabangMetodeLabels',
            'cabangMetodeData'
        ));
    }

    private function resolveColors(array $labels): array
    {
        $dbColorMap = JenisProvider::whereNotNull('warna')
            ->where('warna', '!=', '')
            ->get()
            ->mapWithKeys(fn ($prov) => [strtolower(trim($prov->nama_provider)) => $prov->warna])
            ->all();

        $colors = [];
        $paletteIndex = 0;
        foreach ($labels as $name) {
            $key = strtolower(trim($name));
            if (isset($dbColorMap[$key])) {
                $colors[] = $dbColorMap[$key];
            } elseif (isset($this->providerColorMap[$key])) {
                $colors[] = $this->providerColorMap[$key];
            } else {
                $colors[] = $this->paletteFallback[$paletteIndex % count($this->paletteFallback)];
                $paletteIndex++;
            }
        }

        return $colors;
    }
}
