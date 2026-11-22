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
     * Halaman utama peramalan kebutuhan stok voucher terintegrasi AI & SES.
     */
    public function index(Request $request)
    {
        $vouchers = Voucher::with(['provider', 'jenisVoucher'])->get();
        $cabangs = Cabang::all();

        $selectedVoucherId = (int) $request->input('voucher_id', $vouchers->first()?->id ?? 0);
        $selectedCabangId = $request->input('cabang_id'); // null = Semua / Pusat + Cabang
        $alpha = (float) $request->input('alpha', 0.2); // Parameter Alpha SES (0.05 - 0.95)
        if ($alpha <= 0 || $alpha >= 1) {
            $alpha = 0.2;
        }

        $analysis = $this->forecastingService->analyze($selectedVoucherId, $selectedCabangId, $alpha);

        $selectedVoucher = $analysis['voucher'];
        $peramalanData = $analysis['peramalan_data'];
        $nextPeriodForecast = $analysis['ses_next_forecast'];
        $mapeAverage = $analysis['mape_average'];
        $kategoriAkurasi = $analysis['kategori_akurasi'];
        $tingkatAkurasi = $analysis['tingkat_akurasi'];
        $currentStock = $analysis['current_stock'];
        $finalPredictedDemand = $analysis['final_predicted_demand'];
        $safetyStock = $analysis['safety_stock'];
        $suggestedOrderQty = $analysis['suggested_order_qty'];
        $daysUntilStockout = $analysis['days_until_stockout'];
        $statusStok = $analysis['status_stok'];
        $aiResult = $analysis['ai_result'];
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
            'peramalanData',
            'nextPeriodForecast',
            'mapeAverage',
            'tingkatAkurasi',
            'kategoriAkurasi',
            'currentStock',
            'finalPredictedDemand',
            'safetyStock',
            'suggestedOrderQty',
            'daysUntilStockout',
            'statusStok',
            'aiResult',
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
