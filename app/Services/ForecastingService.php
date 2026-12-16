<?php

namespace App\Services;

use App\Models\PenjualanDetail;
use App\Models\StokCabang;
use App\Models\StokPusat;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ForecastingService
{
    /**
     * Jalankan analisis peramalan kebutuhan stok voucher murni menggunakan
     * metode Single Exponential Smoothing (SES), evaluasi MAPE, Safety Stock & Reorder Point (ROP).
     *
     * @param  string  $alphaMode  'auto' (Grid Search MAPE terkecil) atau 'manual'
     * @param  int  $leadTimeDays  waktu tunggu kirim supplier (hari)
     */
    public function analyze(
        int $voucherId,
        ?string $cabangId = null,
        float $alpha = 0.2,
        string $alphaMode = 'auto',
        int $leadTimeDays = 3
    ): array {
        $leadTimeDays = max(1, min(30, (int) $leadTimeDays));
        $alphaMode = in_array($alphaMode, ['auto', 'manual'], true) ? $alphaMode : 'auto';
        $voucher = Voucher::with(['provider', 'jenisVoucher'])->find($voucherId);

        // 1. Ambil histori penjualan aktual mingguan dari transaksi kasir
        $query = PenjualanDetail::query()
            ->join('penjualans', 'penjualan_details.penjualan_id', '=', 'penjualans.id')
            ->where('penjualan_details.voucher_id', $voucherId)
            ->select(
                DB::raw("DATE_FORMAT(penjualans.tanggal_penjualan, '%Y-%u') as periode"),
                DB::raw('MIN(penjualans.tanggal_penjualan) as tgl_mulai'),
                DB::raw('SUM(penjualan_details.jumlah) as aktual')
            )
            ->groupBy('periode')
            ->orderBy('periode', 'asc');

        if ($cabangId) {
            if ($cabangId === 'pusat') {
                $query->where('penjualans.tipe_penjualan', 'Pusat');
            } else {
                $query->where('penjualans.cabang_id', $cabangId);
            }
        }

        $histori = $query->get();

        // 2. Hitung sisa stok fisik saat ini sesuai cakupan lokasi
        $currentStock = $this->calculateCurrentStock($voucherId, $cabangId);

        // 3. Evaluasi Grid Search konstanta pemulusan Alpha (0.1 s/d 0.9) berdasarkan MAPE terkecil
        $gridSearch = $this->findOptimalAlpha($histori);
        $optimalAlpha = $gridSearch['optimal_alpha'];
        $optimalMape = $gridSearch['min_mape'];

        if ($alphaMode === 'auto') {
            $selectedAlpha = $optimalAlpha;
        } else {
            $selectedAlpha = ($alpha > 0 && $alpha < 1)
                ? max(0.1, min(0.9, round($alpha, 2)))
                : 0.2;
        }

        // 4. Kalkulasi deret Single Exponential Smoothing (SES) & evaluasi galat MAPE
        $sesResult = $this->calculateSesSeries($histori, $selectedAlpha);
        $peramalanData = $sesResult['data'];
        $sesNextForecast = $sesResult['next_forecast'];
        $mapeAverage = $sesResult['mape_average'];
        $lastActual = $sesResult['last_actual'];
        $forecastPrev = $sesResult['forecast_prev'];
        $validErrorCount = $sesResult['valid_error_count'];

        // Hasil prediksi periode berikutnya murni dari rumus SES (dibulatkan ke satuan unit terdekat)
        $finalPredictedDemand = (int) round($sesNextForecast);

        // 5. Kalkulasi rantai pasok ilmiah: Lead Time, Safety Stock (Z=1.65 / 95%), dan Reorder Point (ROP)
        $ropAnalysis = $this->calculateRopAndSafetyStock(
            $histori,
            $finalPredictedDemand,
            $currentStock,
            $leadTimeDays
        );

        $safetyStock = $ropAnalysis['safety_stock'];
        $reorderPoint = $ropAnalysis['reorder_point'];
        $dailyBurnRate = $ropAnalysis['daily_demand'];
        $daysUntilStockout = $ropAnalysis['days_until_stockout'];
        $daysUntilRop = $ropAnalysis['days_until_rop'];
        $isReorderNow = $ropAnalysis['is_reorder_now'];
        $ropStatus = $ropAnalysis['rop_status'];
        $ropStatusBadge = $ropAnalysis['rop_status_badge'];
        $statusStok = $ropAnalysis['status_stok'];

        // Kuantitas Restock yang Disarankan: (Prediksi SES + Safety Stock) - Stok Tersedia
        $suggestedOrderQty = $histori->isEmpty()
            ? 0
            : max(0, (int) round(($finalPredictedDemand + $safetyStock) - $currentStock));

        // 6. Metrik finansial pengadaan untuk Owner & Admin Pusat
        $hargaModal = (int) ($voucher?->harga_modal ?? 0);
        $hargaJual = (int) ($voucher?->harga_jual ?? 0);
        $estimasiBiayaModal = $suggestedOrderQty * $hargaModal;
        $estimasiOmset = $suggestedOrderQty * $hargaJual;
        $estimasiMargin = $estimasiOmset - $estimasiBiayaModal;
        $marginPercent = $estimasiBiayaModal > 0 ? round(($estimasiMargin / $estimasiBiayaModal) * 100, 1) : 0;

        // 7. Rincian posisi stok fisik per lokasi (Pusat & Cabang)
        $stokPusatQty = (int) (StokPusat::where('voucher_id', $voucherId)->value('stok') ?? 0);
        $stokCabangList = StokCabang::with('cabang')->where('voucher_id', $voucherId)->get()->map(function ($sc) {
            return [
                'cabang_id' => $sc->cabang_id,
                'nama_cabang' => $sc->cabang?->nama_cabang ?? 'Cabang #'.$sc->cabang_id,
                'stok' => (int) $sc->stok,
            ];
        })->all();
        $totalStokCabang = array_sum(array_column($stokCabangList, 'stok'));

        // 8. Kategori akurasi MAPE berdasarkan kriteria standar Lewis (1982)
        if ($validErrorCount === 0) {
            $kategoriAkurasi = 'Belum Cukup Data Uji';
            $tingkatAkurasi = 0.0;
        } else {
            $kategoriAkurasi = match (true) {
                $mapeAverage < 10 => 'Sangat Akurat (MAPE < 10%)',
                $mapeAverage <= 20 => 'Baik (MAPE 10–20%)',
                $mapeAverage <= 50 => 'Layak / Wajar (MAPE 20–50%)',
                default => 'Tidak Akurat (MAPE > 50%)',
            };
            $tingkatAkurasi = max(0, round(100 - $mapeAverage, 1));
        }

        // 9. Ringkasan analitis statistik SES (murni matematis tanpa AI)
        $sesSummary = $this->buildSesSummary(
            $voucher,
            $histori,
            $selectedAlpha,
            $alphaMode,
            $optimalAlpha,
            $sesNextForecast,
            $finalPredictedDemand,
            $mapeAverage,
            $kategoriAkurasi,
            $currentStock,
            $reorderPoint,
            $suggestedOrderQty
        );

        // 10. URL tindakan cepat (1-Click Draft Pembelian / Distribusi)
        $actionUrls = [
            'pembelian' => route('pembelian.create', [
                'voucher_id' => $voucherId,
                'jumlah' => max(10, $suggestedOrderQty),
            ]),
            'distribusi' => route('distribusi.create', [
                'voucher_id' => $voucherId,
                'jumlah' => max(10, $suggestedOrderQty),
                'cabang_id' => ($cabangId && $cabangId !== 'pusat') ? $cabangId : '',
            ]),
        ];

        // 11. Substitusi formula terbuka SES, MAPE, ROP & Restock
        $formulaBreakdown = $this->buildFormulaBreakdown(
            $selectedAlpha,
            $lastActual,
            $forecastPrev ?? 0,
            $sesNextForecast,
            $finalPredictedDemand,
            $mapeAverage,
            $validErrorCount,
            $currentStock,
            $safetyStock,
            $suggestedOrderQty,
            $reorderPoint,
            $leadTimeDays,
            $dailyBurnRate
        );

        // 12. Dataset grafik Chart.js (Aktual vs Peramalan SES vs ROP vs Safety Stock)
        $chartData = $this->buildChartData(
            $peramalanData,
            $sesNextForecast,
            $safetyStock,
            $reorderPoint
        );

        // 13. Periode & rentang tanggal untuk peramalan minggu berikutnya (t+1)
        $lastPeriode = ! empty($peramalanData) ? end($peramalanData) : null;
        $nextWeekStart = $lastPeriode
            ? Carbon::parse($lastPeriode['tanggal'])->addWeek()
            : now()->startOfWeek()->addWeek();
        $nextWeekEnd = $nextWeekStart->copy()->addDays(6);
        $nextPeriodDateRange = $nextWeekStart->format('d M Y').' – '.$nextWeekEnd->format('d M Y');

        return [
            'voucher' => $voucher,
            'cabang_id' => $cabangId,
            'alpha' => $selectedAlpha,
            'alpha_mode' => $alphaMode,
            'optimal_alpha' => $optimalAlpha,
            'optimal_mape' => $optimalMape,
            'grid_search' => $gridSearch,
            'lead_time_days' => $leadTimeDays,
            'current_stock' => $currentStock,
            'peramalan_data' => $peramalanData,
            'ses_next_forecast' => $sesNextForecast,
            'next_period_date_range' => $nextPeriodDateRange,
            'final_predicted_demand' => $finalPredictedDemand,
            'safety_stock' => $safetyStock,
            'reorder_point' => $reorderPoint,
            'daily_burn_rate' => $dailyBurnRate,
            'is_reorder_now' => $isReorderNow,
            'rop_status' => $ropStatus,
            'rop_status_badge' => $ropStatusBadge,
            'days_until_rop' => $daysUntilRop,
            'suggested_order_qty' => $suggestedOrderQty,
            'days_until_stockout' => $daysUntilStockout,
            'status_stok' => $statusStok,
            'mape_average' => $mapeAverage,
            'tingkat_akurasi' => $tingkatAkurasi,
            'kategori_akurasi' => $kategoriAkurasi,
            'ses_summary' => $sesSummary,
            'action_urls' => $actionUrls,
            'harga_modal' => $hargaModal,
            'harga_jual' => $hargaJual,
            'estimasi_biaya_modal' => $estimasiBiayaModal,
            'estimasi_omset' => $estimasiOmset,
            'estimasi_margin' => $estimasiMargin,
            'margin_percent' => $marginPercent,
            'stok_pusat_qty' => $stokPusatQty,
            'stok_cabang_list' => $stokCabangList,
            'total_stok_cabang' => $totalStokCabang,
            'formula_breakdown' => $formulaBreakdown,
            'chart_data' => $chartData,
        ];
    }

    /**
     * Grid Search evaluasi konstanta Alpha (0.1 s/d 0.9 dengan step 0.1) untuk mencari MAPE terkecil.
     */
    public function findOptimalAlpha(Collection $histori): array
    {
        if ($histori->count() < 2) {
            return [
                'optimal_alpha' => 0.2,
                'min_mape' => 0.0,
                'evaluated_alphas' => [],
            ];
        }

        $bestAlpha = 0.2;
        $minMape = PHP_FLOAT_MAX;
        $evaluated = [];

        for ($step = 1; $step <= 9; $step++) {
            $candidateAlpha = round($step * 0.1, 2);
            $ses = $this->calculateSesSeries($histori, $candidateAlpha);
            $mape = $ses['mape_average'];

            $evaluated[] = [
                'alpha' => $candidateAlpha,
                'mape' => $mape,
                'accuracy' => max(0, round(100 - $mape, 1)),
                'next_forecast' => $ses['next_forecast'],
            ];

            if ($mape < $minMape) {
                $minMape = $mape;
                $bestAlpha = $candidateAlpha;
            }
        }

        return [
            'optimal_alpha' => $bestAlpha,
            'min_mape' => round($minMape, 2),
            'evaluated_alphas' => $evaluated,
        ];
    }

    /**
     * Hitung deret waktu Single Exponential Smoothing (SES) dan MAPE untuk nilai alpha tertentu.
     * Rumus: F_(t+1) = (α * A_t) + ((1 - α) * F_t)
     */
    protected function calculateSesSeries(Collection $histori, float $alpha): array
    {
        $peramalanData = [];
        $forecastPrev = null;
        $totalErrorPct = 0.0;
        $validErrorCount = 0;

        foreach ($histori as $index => $row) {
            $aktual = (float) $row->aktual;

            if ($index === 0) {
                // Inisialisasi periode pertama: F_1 = A_1
                $forecast = $aktual;
                $error = 0.0;
                $errorPct = 0.0;
            } else {
                $forecast = ($alpha * (float) $histori[$index - 1]->aktual) + ((1 - $alpha) * $forecastPrev);
                $error = abs($aktual - $forecast);
                $errorPct = $aktual > 0 ? ($error / $aktual) * 100 : 0.0;

                $totalErrorPct += $errorPct;
                $validErrorCount++;
            }

            $forecastPrev = $forecast;

            $peramalanData[] = [
                'periode' => $row->periode,
                'tanggal' => date('d M Y', strtotime($row->tgl_mulai)),
                'aktual' => $aktual,
                'forecast' => round($forecast, 2),
                'error' => round($error, 2),
                'mape' => round($errorPct, 2),
                'is_initial' => $index === 0,
            ];
        }

        $sesNextForecast = 0.0;
        $lastActual = 0.0;
        if ($histori->isNotEmpty()) {
            $lastActual = (float) $histori->last()->aktual;
            $sesNextForecast = round(($alpha * $lastActual) + ((1 - $alpha) * $forecastPrev), 2);
        }

        $mapeAverage = $validErrorCount > 0 ? round($totalErrorPct / $validErrorCount, 2) : 0.0;

        return [
            'data' => $peramalanData,
            'next_forecast' => $sesNextForecast,
            'mape_average' => $mapeAverage,
            'last_actual' => $lastActual,
            'forecast_prev' => $forecastPrev !== null ? round($forecastPrev, 2) : 0.0,
            'valid_error_count' => $validErrorCount,
        ];
    }

    /**
     * Kalkulasi Lead Time, Safety Stock ilmiah (Z = 1.65 untuk Service Level 95%), dan Reorder Point (ROP).
     */
    protected function calculateRopAndSafetyStock(
        Collection $histori,
        int $finalPredictedDemand,
        int $currentStock,
        int $leadTimeDays
    ): array {
        if ($histori->isEmpty()) {
            return [
                'lead_time_days' => $leadTimeDays,
                'daily_demand' => 0.0,
                'lead_time_demand' => 0,
                'safety_stock' => 0,
                'reorder_point' => 0,
                'is_reorder_now' => false,
                'rop_status' => 'Menunggu Data Transaksi',
                'rop_status_badge' => ['class' => 'bg-secondary text-white', 'icon' => 'bi-hourglass-split'],
                'days_until_stockout' => 999,
                'days_until_rop' => 0,
                'status_stok' => 'Belum Ada Histori',
            ];
        }

        // Rata-rata permintaan harian berdasarkan proyeksi mingguan SES
        $dailyDemand = $finalPredictedDemand > 0 ? round($finalPredictedDemand / 7, 2) : 0.0;

        // Standar deviasi penjualan mingguan historis
        $actuals = $histori->pluck('aktual')->map(fn ($v) => (float) $v)->all();
        $n = count($actuals);
        $stdDevWeekly = 0.0;
        if ($n >= 2) {
            $avg = array_sum($actuals) / $n;
            $variance = array_sum(array_map(fn ($x) => pow($x - $avg, 2), $actuals)) / ($n - 1);
            $stdDevWeekly = sqrt($variance);
        }
        $stdDevDaily = $stdDevWeekly / sqrt(7);

        // Safety Stock (Service Level 95% -> Z = 1.65): SS = Z * σ_d * sqrt(LeadTime)
        $statisticalSs = round(1.65 * $stdDevDaily * sqrt($leadTimeDays));
        $minimumBuffer = max(10, (int) round($finalPredictedDemand * 0.15));
        $safetyStock = max($minimumBuffer, (int) $statisticalSs);

        // Reorder Point: ROP = (Permintaan Harian * Lead Time) + Safety Stock
        $leadTimeDemand = (int) round($dailyDemand * $leadTimeDays);
        $reorderPoint = $leadTimeDemand + $safetyStock;

        $daysUntilStockout = $dailyDemand > 0 ? round($currentStock / $dailyDemand, 1) : 999;
        $daysUntilRop = $dailyDemand > 0 ? max(0, round(($currentStock - $reorderPoint) / $dailyDemand, 1)) : 0;

        $isReorderNow = ($currentStock <= $reorderPoint);

        $ropStatus = match (true) {
            $currentStock <= 0 => 'Stok Habis Total',
            $isReorderNow => 'WAKTUNYA REORDER!',
            $daysUntilRop <= 3 => 'Mendekati Batas ROP',
            default => 'Stok Aman di Atas ROP',
        };

        $ropStatusBadge = match (true) {
            $currentStock <= 0 => ['class' => 'bg-danger text-white', 'icon' => 'bi-exclamation-octagon-fill'],
            $isReorderNow => ['class' => 'bg-danger text-white', 'icon' => 'bi-bell-fill'],
            $daysUntilRop <= 3 => ['class' => 'bg-warning text-dark', 'icon' => 'bi-exclamation-triangle-fill'],
            default => ['class' => 'bg-success text-white', 'icon' => 'bi-shield-check'],
        };

        $statusStok = match (true) {
            $currentStock <= 0 => 'Habis (Kritis)',
            $daysUntilStockout <= 3 => 'Kritis (Segera Restock)',
            $daysUntilStockout <= 7 => 'Menipis (Perlu Perhatian)',
            default => 'Aman (Tercukupi)',
        };

        return [
            'lead_time_days' => $leadTimeDays,
            'daily_demand' => $dailyDemand,
            'lead_time_demand' => $leadTimeDemand,
            'safety_stock' => $safetyStock,
            'reorder_point' => $reorderPoint,
            'is_reorder_now' => $isReorderNow,
            'rop_status' => $ropStatus,
            'rop_status_badge' => $ropStatusBadge,
            'days_until_stockout' => $daysUntilStockout,
            'days_until_rop' => $daysUntilRop,
            'status_stok' => $statusStok,
        ];
    }

    /**
     * Hitung sisa stok fisik saat ini.
     */
    protected function calculateCurrentStock(int $voucherId, ?string $cabangId): int
    {
        if ($cabangId === 'pusat') {
            return (int) (StokPusat::where('voucher_id', $voucherId)->value('stok') ?? 0);
        }

        if ($cabangId && is_numeric($cabangId)) {
            return (int) (StokCabang::where('cabang_id', $cabangId)->where('voucher_id', $voucherId)->value('stok') ?? 0);
        }

        $pusat = (int) (StokPusat::where('voucher_id', $voucherId)->value('stok') ?? 0);
        $cabangs = (int) (StokCabang::where('voucher_id', $voucherId)->sum('stok') ?? 0);

        return $pusat + $cabangs;
    }

    /**
     * Menyusun kesimpulan analitis berbasis murni perhitungan statistik SES, MAPE, dan ROP.
     */
    protected function buildSesSummary(
        ?Voucher $voucher,
        Collection $histori,
        float $selectedAlpha,
        string $alphaMode,
        float $optimalAlpha,
        float $sesNextForecast,
        int $finalPredictedDemand,
        float $mapeAverage,
        string $kategoriAkurasi,
        int $currentStock,
        int $reorderPoint,
        int $suggestedOrderQty
    ): array {
        $voucherName = $voucher?->nama_voucher ?? 'Voucher';
        $alphaFormatted = $this->formatAlpha($selectedAlpha);
        $optimalFormatted = $this->formatAlpha($optimalAlpha);
        $modeLabel = $alphaMode === 'auto'
            ? "Otomatis / Optimal MAPE (α = {$alphaFormatted})"
            : "Manual Pilihan Pengguna (α = {$alphaFormatted})";

        if ($histori->isEmpty()) {
            return [
                'method_label' => 'Single Exponential Smoothing (SES)',
                'mode_label' => $modeLabel,
                'narrative' => "Belum tersedia data historis barang keluar untuk {$voucherName} pada cakupan lokasi ini, sehingga perhitungan deret waktu SES belum dapat menghasilkan proyeksi periode berikutnya.",
                'parameter_note' => 'Minimal dibutuhkan 1–2 periode transaksi mingguan untuk menginisialisasi pemulusan eksponensial dan evaluasi MAPE.',
            ];
        }

        $periodCount = $histori->count();
        $forecastFormatted = number_format($sesNextForecast, 2, ',', '.');

        if ($suggestedOrderQty > 0) {
            $stockAction = "Karena stok fisik tersedia ({$currentStock} unit) berada di bawah total kebutuhan periode depan beserta cadangan aman, disarankan melakukan pengadaan restock sebanyak {$suggestedOrderQty} unit.";
        } elseif ($currentStock <= $reorderPoint) {
            $stockAction = "Stok fisik saat ini ({$currentStock} unit) telah menyentuh batas Reorder Point ({$reorderPoint} unit). Segera jadwalkan pemesanan ulang ke pemasok.";
        } else {
            $stockAction = "Stok fisik tersedia ({$currentStock} unit) masih berada di atas ambang Reorder Point ({$reorderPoint} unit) dan mencukupi proyeksi permintaan minggu depan.";
        }

        $parameterNote = $alphaMode === 'auto'
            ? "Konstanta α = {$alphaFormatted} dipilih secara otomatis melalui evaluasi Grid Search (0.1–0.9) karena menghasilkan tingkat kesalahan MAPE terendah sebesar {$mapeAverage}% ({$kategoriAkurasi})."
            : "Perhitungan menggunakan konstanta manual α = {$alphaFormatted} dengan MAPE {$mapeAverage}% ({$kategoriAkurasi}). Sebagai pembanding statistik, nilai α paling optimal pada data ini adalah {$optimalFormatted}.";

        return [
            'method_label' => 'Single Exponential Smoothing (SES)',
            'mode_label' => $modeLabel,
            'narrative' => "Berdasarkan pemulusan eksponensial tunggal (SES) terhadap {$periodCount} periode barang keluar mingguan dengan α = {$alphaFormatted}, estimasi kebutuhan {$voucherName} untuk periode berikutnya adalah {$forecastFormatted} unit (dibulatkan {$finalPredictedDemand} unit). {$stockAction}",
            'parameter_note' => $parameterNote,
        ];
    }

    /**
     * Mempersiapkan rincian formula matematika terbuka dengan substitusi angka riil.
     */
    protected function buildFormulaBreakdown(
        float $alpha,
        float $lastActual,
        float $lastForecast,
        float $sesNextForecast,
        int $finalPredictedDemand,
        float $mapeAverage,
        int $validErrorCount,
        int $currentStock,
        int $safetyStock,
        int $suggestedOrderQty,
        int $reorderPoint,
        int $leadTimeDays,
        float $dailyDemand
    ): array {
        $term1 = round($alpha * $lastActual, 2);
        $term2 = round((1 - $alpha) * $lastForecast, 2);
        $oneMinusAlpha = round(1 - $alpha, 2);

        return [
            'ses' => [
                'formula' => 'F_(t+1) = (α × A_t) + ((1 - α) × F_t)',
                'alpha' => $alpha,
                'last_actual' => $lastActual,
                'last_forecast' => $lastForecast,
                'term1' => $term1,
                'term2' => $term2,
                'result' => $sesNextForecast,
                'rounded_result' => $finalPredictedDemand,
                'substitution' => "({$alpha} × {$lastActual}) + ({$oneMinusAlpha} × {$lastForecast}) = {$term1} + {$term2} = {$sesNextForecast} ≈ {$finalPredictedDemand} Unit",
            ],
            'mape' => [
                'formula' => 'MAPE = (1/n) × ∑ (|A_t - F_t| / A_t) × 100%',
                'average_error' => $mapeAverage,
                'valid_periods' => $validErrorCount,
                'accuracy_rate' => $validErrorCount > 0 ? max(0, round(100 - $mapeAverage, 1)) : 0,
                'substitution' => $validErrorCount > 0
                    ? "Rata-rata |Galat Persentase| dari {$validErrorCount} periode uji = {$mapeAverage}% (Akurasi ".max(0, round(100 - $mapeAverage, 1)).'%)'
                    : 'Belum cukup periode uji (minimal 2 minggu histori)',
            ],
            'rop' => [
                'formula' => 'ROP = (Permintaan Harian × Lead Time) + Safety Stock',
                'daily_demand' => $dailyDemand,
                'lead_time' => $leadTimeDays,
                'safety_stock' => $safetyStock,
                'result' => $reorderPoint,
                'substitution' => "({$dailyDemand} × {$leadTimeDays} Hari) + {$safetyStock} Unit = ".round($dailyDemand * $leadTimeDays)." + {$safetyStock} = {$reorderPoint} Unit",
            ],
            'restock' => [
                'formula' => 'Order = (Prediksi SES + Safety Stock) - Stok Tersedia',
                'predicted' => $finalPredictedDemand,
                'safety_stock' => $safetyStock,
                'current_stock' => $currentStock,
                'result' => $suggestedOrderQty,
                'substitution' => "({$finalPredictedDemand} + {$safetyStock}) - {$currentStock} = ".(($finalPredictedDemand + $safetyStock) - $currentStock)." → Saran Order: {$suggestedOrderQty} Unit",
            ],
        ];
    }

    /**
     * Mempersiapkan dataset untuk grafik Chart.js (Visualisasi Aktual vs Peramalan SES vs ROP vs Safety Stock).
     */
    protected function buildChartData(
        array $peramalanData,
        float $sesNextForecast,
        int $safetyStock,
        int $reorderPoint
    ): array {
        $labels = [];
        $aktualData = [];
        $sesData = [];
        $safetyStockData = [];
        $ropData = [];

        foreach ($peramalanData as $row) {
            $labels[] = 'W'.substr($row['periode'], -2);
            $aktualData[] = $row['aktual'];
            $sesData[] = $row['forecast'];
            $safetyStockData[] = $safetyStock;
            $ropData[] = $reorderPoint;
        }

        if (! empty($peramalanData)) {
            $labels[] = 'Prediksi SES (t+1)';
            $aktualData[] = null;
            $sesData[] = $sesNextForecast;
            $safetyStockData[] = $safetyStock;
            $ropData[] = $reorderPoint;
        }

        return [
            'labels' => $labels,
            'aktual' => $aktualData,
            'ses' => $sesData,
            'safety_stock' => $safetyStockData,
            'reorder_point' => $ropData,
        ];
    }

    /**
     * Format tampilan Alpha tanpa angka nol berlebih di belakang koma (contoh: 0.10 -> 0.1, 0.25 -> 0.25).
     */
    protected function formatAlpha(float $alpha): string
    {
        return rtrim(rtrim(number_format($alpha, 2, '.', ''), '0'), '.');
    }
}
