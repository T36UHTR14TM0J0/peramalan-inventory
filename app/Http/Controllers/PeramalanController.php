<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Voucher;
use App\Services\ForecastingService;
use Illuminate\Http\Request;

class PeramalanController extends Controller
{
    protected ForecastingService $forecastingService;

    public function __construct(ForecastingService $forecastingService)
    {
        $this->forecastingService = $forecastingService;
    }

    /**
     * Halaman utama peramalan kebutuhan stok voucher menggunakan metode
     * Single Exponential Smoothing (SES), evaluasi MAPE, Safety Stock & Reorder Point (ROP).
     */
    public function index(Request $request)
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat', 'Karyawan Cabang'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul peramalan.');
        }

        $vouchers = Voucher::with(['provider', 'jenisVoucher'])->get();
        $cabangs = Cabang::all();

        $user = auth()->user();
        $selectedVoucherId = (int) $request->input('voucher_id', $vouchers->first()?->id ?? 0);

        // Karyawan Cabang hanya dapat melihat analisis peramalan untuk cabang penugasannya sendiri
        if ($user->hasRole('Karyawan Cabang') && $user->cabang_id) {
            $selectedCabangId = (string) $user->cabang_id;
        } else {
            $selectedCabangId = $request->input('cabang_id'); // null = Semua / Pusat + Cabang
        }

        // Jika parameter alpha dikirim langsung tanpa alpha_mode, gunakan mode manual
        if ($request->filled('alpha_mode')) {
            $alphaMode = $request->input('alpha_mode') === 'manual' ? 'manual' : 'auto';
        } elseif ($request->filled('alpha')) {
            $alphaMode = 'manual';
        } else {
            $alphaMode = 'auto';
        }

        $alpha = (float) $request->input('alpha', 0.2);
        $leadTimeDays = (int) $request->input('lead_time', 3);

        $analysis = $this->forecastingService->analyze(
            $selectedVoucherId,
            $selectedCabangId,
            $alpha,
            $alphaMode,
            $leadTimeDays
        );

        $selectedVoucher = $analysis['voucher'];
        $alpha = $analysis['alpha'];
        $alphaMode = $analysis['alpha_mode'];
        $optimalAlpha = $analysis['optimal_alpha'];
        $optimalMape = $analysis['optimal_mape'];
        $gridSearch = $analysis['grid_search'];
        $leadTimeDays = $analysis['lead_time_days'];
        $peramalanData = $analysis['peramalan_data'];
        $nextPeriodForecast = $analysis['ses_next_forecast'];
        $nextPeriodDateRange = $analysis['next_period_date_range'];
        $mapeAverage = $analysis['mape_average'];
        $kategoriAkurasi = $analysis['kategori_akurasi'];
        $tingkatAkurasi = $analysis['tingkat_akurasi'];
        $currentStock = $analysis['current_stock'];
        $finalPredictedDemand = $analysis['final_predicted_demand'];
        $safetyStock = $analysis['safety_stock'];
        $reorderPoint = $analysis['reorder_point'];
        $dailyBurnRate = $analysis['daily_burn_rate'];
        $isReorderNow = $analysis['is_reorder_now'];
        $ropStatus = $analysis['rop_status'];
        $ropStatusBadge = $analysis['rop_status_badge'];
        $daysUntilRop = $analysis['days_until_rop'];
        $suggestedOrderQty = $analysis['suggested_order_qty'];
        $daysUntilStockout = $analysis['days_until_stockout'];
        $statusStok = $analysis['status_stok'];
        $actionUrls = $analysis['action_urls'];
        $sesSummary = $analysis['ses_summary'];
        $formulaBreakdown = $analysis['formula_breakdown'];
        $chartData = $analysis['chart_data'];
        $hargaModal = $analysis['harga_modal'];
        $hargaJual = $analysis['harga_jual'];
        $estimasiBiayaModal = $analysis['estimasi_biaya_modal'];
        $estimasiOmset = $analysis['estimasi_omset'];
        $estimasiMargin = $analysis['estimasi_margin'];
        $marginPercent = $analysis['margin_percent'];
        $stokPusatQty = $analysis['stok_pusat_qty'];
        $stokCabangList = $analysis['stok_cabang_list'];
        $totalStokCabang = $analysis['total_stok_cabang'];

        // Nama lokasi untuk judul/label laporan
        $namaLokasiFilter = 'Semua Lokasi (Pusat & Seluruh Cabang)';
        if ($selectedCabangId === 'pusat') {
            $namaLokasiFilter = 'Kantor Pusat Saja';
        } elseif ($selectedCabangId) {
            $cabangObj = $cabangs->firstWhere('id', $selectedCabangId);
            $namaLokasiFilter = $cabangObj ? 'Cabang '.$cabangObj->nama_cabang : 'Cabang Khusus';
        }

        return view('peramalans.index', compact(
            'vouchers',
            'cabangs',
            'selectedVoucher',
            'selectedVoucherId',
            'selectedCabangId',
            'namaLokasiFilter',
            'alpha',
            'alphaMode',
            'optimalAlpha',
            'optimalMape',
            'gridSearch',
            'leadTimeDays',
            'peramalanData',
            'nextPeriodForecast',
            'nextPeriodDateRange',
            'mapeAverage',
            'tingkatAkurasi',
            'kategoriAkurasi',
            'currentStock',
            'finalPredictedDemand',
            'safetyStock',
            'reorderPoint',
            'dailyBurnRate',
            'isReorderNow',
            'ropStatus',
            'ropStatusBadge',
            'daysUntilRop',
            'suggestedOrderQty',
            'daysUntilStockout',
            'statusStok',
            'actionUrls',
            'sesSummary',
            'formulaBreakdown',
            'chartData',
            'hargaModal',
            'hargaJual',
            'estimasiBiayaModal',
            'estimasiOmset',
            'estimasiMargin',
            'marginPercent',
            'stokPusatQty',
            'stokCabangList',
            'totalStokCabang'
        ));
    }
}
