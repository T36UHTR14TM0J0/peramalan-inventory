<?php

namespace App\Services;

use App\Models\PenjualanDetail;
use App\Models\StokCabang;
use App\Models\StokPusat;
use App\Models\Voucher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ForecastingService
{
    /**
     * Jalankan analisis peramalan kebutuhan stok voucher (Hybrid Multi-Model AI, ROP & Lead Time).
     *
     * @param  string  $alphaMode  'auto' atau 'manual'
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
        $voucher = Voucher::with(['provider', 'jenisVoucher'])->find($voucherId);

        // 1. Ambil histori penjualan per minggu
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

        // 2. Hitung Sisa Stok Real-Time
        $currentStock = $this->calculateCurrentStock($voucherId, $cabangId);

        // 3. Grid Search Auto-Tuning Alpha (Mencari Alpha dengan MAPE Terendah)
        $gridSearch = $this->findOptimalAlpha($histori);
        $optimalAlpha = $gridSearch['optimal_alpha'];
        $optimalMape = $gridSearch['min_mape'];

        if ($alphaMode === 'auto') {
            $selectedAlpha = $optimalAlpha;
        } else {
            $selectedAlpha = ($alpha > 0 && $alpha < 1) ? round($alpha, 2) : 0.20;
        }

        // 4. Kalkulasi Single Exponential Smoothing (SES) & Series MAPE
        $sesResult = $this->calculateSesSeries($histori, $selectedAlpha);
        $peramalanData = $sesResult['data'];
        $sesNextForecast = $sesResult['next_forecast'];
        $mapeAverage = $sesResult['mape_average'];
        $lastActual = $sesResult['last_actual'];
        $forecastPrev = $sesResult['forecast_prev'];

        // 5. Kalkulasi Model Pembanding (Holt's Linear Trend / DES & Simple Moving Average 3-Week)
        $modelsComparison = $this->evaluateMultiModels($histori, $selectedAlpha, $sesNextForecast, $mapeAverage);

        // 6. Integrasi AI / Heuristic Analysis
        $aiResult = $this->resolveAiForecast(
            $voucher,
            $cabangId,
            $histori,
            $sesNextForecast,
            $currentStock,
            $selectedAlpha
        );

        $finalPredictedDemand = $aiResult['predicted_demand'];

        // 7. Kalkulasi Ilmiah: Lead Time, Dynamic Safety Stock, dan Reorder Point (ROP)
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

        // Kuantitas Restock yang Disarankan: (Demand + Safety Stock) - Stok Saat Ini
        $suggestedOrderQty = max(0, (int) round(($finalPredictedDemand + $safetyStock) - $currentStock));

        // 8. Metrik Finansial untuk Owner & Admin
        $hargaModal = (int) ($voucher?->harga_modal ?? 0);
        $hargaJual = (int) ($voucher?->harga_jual ?? 0);
        $estimasiBiayaModal = $suggestedOrderQty * $hargaModal;
        $estimasiOmset = $suggestedOrderQty * $hargaJual;
        $estimasiMargin = $estimasiOmset - $estimasiBiayaModal;
        $marginPercent = $estimasiBiayaModal > 0 ? round(($estimasiMargin / $estimasiBiayaModal) * 100, 1) : 0;

        // Rincian Posisi Stok per Lokasi (Pusat & Cabang)
        $stokPusatQty = (int) (StokPusat::where('voucher_id', $voucherId)->value('stok') ?? 0);
        $stokCabangList = StokCabang::with('cabang')->where('voucher_id', $voucherId)->get()->map(function ($sc) {
            return [
                'cabang_id' => $sc->cabang_id,
                'nama_cabang' => $sc->cabang?->nama_cabang ?? 'Cabang #'.$sc->cabang_id,
                'stok' => (int) $sc->stok,
            ];
        })->all();
        $totalStokCabang = array_sum(array_column($stokCabangList, 'stok'));

        // Kategori Akurasi MAPE
        $kategoriAkurasi = match (true) {
            $mapeAverage <= 10 => 'Sangat Baik (Akurasi Tinggi)',
            $mapeAverage <= 20 => 'Baik',
            $mapeAverage <= 50 => 'Layak',
            default => 'Perlu Penyesuaian Data',
        };
        $tingkatAkurasi = max(0, round(100 - $mapeAverage, 1));

        // 9. Bangun URL Tindakan Cepat (1-Click Actionable Proposal)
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

        // 10. Bangun Formula Substitusi
        $formulaBreakdown = $this->buildFormulaBreakdown(
            $selectedAlpha,
            $lastActual,
            $forecastPrev ?? 0,
            $sesNextForecast,
            $aiResult,
            $mapeAverage,
            $currentStock,
            $safetyStock,
            $suggestedOrderQty,
            $reorderPoint,
            $leadTimeDays,
            $dailyBurnRate
        );

        // 11. Data Format Chart.js (Grafik Multi-Garis: Aktual vs SES vs Holt vs ROP)
        $chartData = $this->buildChartData(
            $peramalanData,
            $finalPredictedDemand,
            $safetyStock,
            $reorderPoint,
            $modelsComparison
        );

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
            'models_comparison' => $modelsComparison,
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
            'ai_result' => $aiResult,
            'formula_breakdown' => $formulaBreakdown,
            'chart_data' => $chartData,
        ];
    }

    /**
     * Grid Search Auto-Tuning Alpha (0.05 s/d 0.95 dengan step 0.05) untuk mencari MAPE terendah.
     */
    public function findOptimalAlpha(Collection $histori): array
    {
        if ($histori->count() < 2) {
            return [
                'optimal_alpha' => 0.20,
                'min_mape' => 0.0,
                'evaluated_alphas' => [],
            ];
        }

        $bestAlpha = 0.20;
        $minMape = PHP_FLOAT_MAX;
        $evaluated = [];

        for ($a = 0.05; $a <= 0.95; $a += 0.05) {
            $candidateAlpha = round($a, 2);
            $ses = $this->calculateSesSeries($histori, $candidateAlpha);
            $mape = $ses['mape_average'];

            $evaluated[] = [
                'alpha' => $candidateAlpha,
                'mape' => $mape,
                'accuracy' => max(0, round(100 - $mape, 1)),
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
     * Hitung deret SES dan MAPE untuk nilai alpha tertentu.
     */
    protected function calculateSesSeries(Collection $histori, float $alpha): array
    {
        $peramalanData = [];
        $forecastPrev = null;
        $totalErrorPct = 0;
        $validErrorCount = 0;

        foreach ($histori as $index => $row) {
            $aktual = (float) $row->aktual;

            if ($index === 0) {
                $forecast = $aktual;
                $error = 0;
                $errorPct = 0;
            } else {
                $forecast = ($alpha * $histori[$index - 1]->aktual) + ((1 - $alpha) * $forecastPrev);
                $error = abs($aktual - $forecast);
                $errorPct = $aktual > 0 ? ($error / $aktual) * 100 : 0;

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
            ];
        }

        $sesNextForecast = 0;
        $lastActual = 0;
        if ($histori->isNotEmpty()) {
            $lastActual = (float) $histori->last()->aktual;
            $sesNextForecast = round(($alpha * $lastActual) + ((1 - $alpha) * $forecastPrev), 2);
        }

        $mapeAverage = $validErrorCount > 0 ? round($totalErrorPct / $validErrorCount, 2) : 0;

        return [
            'data' => $peramalanData,
            'next_forecast' => $sesNextForecast,
            'mape_average' => $mapeAverage,
            'last_actual' => $lastActual,
            'forecast_prev' => $forecastPrev,
        ];
    }

    /**
     * Evaluasi Perbandingan Multi-Model (SES vs Holt's Trend vs Simple Moving Average 3-Week).
     */
    protected function evaluateMultiModels(Collection $histori, float $alpha, float $sesNextForecast, float $sesMape): array
    {
        $count = $histori->count();

        // 1. Model Double Exponential Smoothing (Holt's Linear Trend)
        $holtResult = $this->calculateHoltsModel($histori, $alpha);

        // 2. Model Simple Moving Average (SMA-3 Minggu)
        $smaResult = $this->calculateSmaModel($histori, 3);

        $models = [
            'ses' => [
                'key' => 'ses',
                'name' => 'Single Exponential Smoothing (SES)',
                'badge' => 'Model Stasioner',
                'description' => 'Sangat akurat untuk penjualan voucher stabil tanpa fluktuasi tren yang ekstrem.',
                'next_forecast' => (int) round($sesNextForecast),
                'mape' => $sesMape,
                'accuracy' => max(0, round(100 - $sesMape, 1)),
                'series' => array_column($this->calculateSesSeries($histori, $alpha)['data'], 'forecast'),
            ],
            'holt' => [
                'key' => 'holt',
                'name' => "Double Exponential Smoothing (Holt's Trend)",
                'badge' => 'Deteksi Tren',
                'description' => 'Mendeteksi momentum tren pertumbuhan atau penurunan penjualan mingguan.',
                'next_forecast' => (int) round($holtResult['next_forecast']),
                'mape' => $holtResult['mape'],
                'accuracy' => max(0, round(100 - $holtResult['mape'], 1)),
                'series' => $holtResult['series'],
            ],
            'sma' => [
                'key' => 'sma',
                'name' => 'Simple Moving Average (SMA-3 Minggu)',
                'badge' => 'Rata-rata Bergerak',
                'description' => 'Menghitung rata-rata dari 3 periode historis terakhir untuk meratakan lonjakan acak.',
                'next_forecast' => (int) round($smaResult['next_forecast']),
                'mape' => $smaResult['mape'],
                'accuracy' => max(0, round(100 - $smaResult['mape'], 1)),
                'series' => $smaResult['series'],
            ],
        ];

        // Tentukan model terbaik (Lowest MAPE)
        $bestKey = 'ses';
        $minMape = $sesMape;
        foreach ($models as $key => $m) {
            if ($count >= 3 && $m['mape'] > 0 && $m['mape'] < $minMape) {
                $minMape = $m['mape'];
                $bestKey = $key;
            }
        }

        foreach ($models as $key => &$m) {
            $m['is_best'] = ($key === $bestKey);
        }

        $bestModel = $models[$bestKey];
        $aiReason = match ($bestKey) {
            'holt' => "Model Holt's Linear Trend terpilih sebagai metode terbaik dengan MAPE terendah ({$bestModel['mape']}%) karena produk voucher ini menunjukkan tren penjualan yang aktif bergerak.",
            'sma' => 'Model Moving Average terpilih karena pergerakan penjualan memiliki variasi musiman acak yang lebih baik diredam dengan rata-rata 3 minggu.',
            default => 'Model Single Exponential Smoothing (SES) terpilih karena perputaran penjualan voucher ini relatif stabil di sekitar rata-rata normal.',
        };

        return [
            'models' => $models,
            'best_key' => $bestKey,
            'best_model' => $bestModel,
            'ai_reason' => $aiReason,
        ];
    }

    /**
     * Hitung model Double Exponential Smoothing (Holt's Linear Trend).
     */
    protected function calculateHoltsModel(Collection $histori, float $alpha, float $beta = 0.15): array
    {
        $count = $histori->count();
        if ($count < 2) {
            $val = (float) ($histori->first()?->aktual ?? 50);

            return ['next_forecast' => $val, 'mape' => 0.0, 'series' => [$val]];
        }

        $level = (float) $histori[0]->aktual;
        $trend = (float) $histori[1]->aktual - (float) $histori[0]->aktual;
        $series = [$level];
        $totalErrorPct = 0;
        $validCount = 0;

        for ($i = 1; $i < $count; $i++) {
            $aktual = (float) $histori[$i]->aktual;
            $forecast = $level + $trend;
            $series[] = round($forecast, 2);

            $error = abs($aktual - $forecast);
            if ($aktual > 0) {
                $totalErrorPct += ($error / $aktual) * 100;
                $validCount++;
            }

            $lastLevel = $level;
            $level = ($alpha * $aktual) + ((1 - $alpha) * ($level + $trend));
            $trend = ($beta * ($level - $lastLevel)) + ((1 - $beta) * $trend);
        }

        $nextForecast = max(0, round($level + $trend, 2));
        $mape = $validCount > 0 ? round($totalErrorPct / $validCount, 2) : 0.0;

        return [
            'next_forecast' => $nextForecast,
            'mape' => $mape,
            'series' => $series,
        ];
    }

    /**
     * Hitung model Simple Moving Average (SMA-3).
     */
    protected function calculateSmaModel(Collection $histori, int $window = 3): array
    {
        $count = $histori->count();
        if ($count === 0) {
            return ['next_forecast' => 50, 'mape' => 0.0, 'series' => []];
        }

        $actuals = $histori->pluck('aktual')->map(fn ($v) => (float) $v)->all();
        $series = [];
        $totalErrorPct = 0;
        $validCount = 0;

        for ($i = 0; $i < $count; $i++) {
            if ($i < $window) {
                $series[] = $actuals[$i];
            } else {
                $slice = array_slice($actuals, $i - $window, $window);
                $forecast = array_sum($slice) / $window;
                $series[] = round($forecast, 2);

                $aktual = $actuals[$i];
                if ($aktual > 0) {
                    $totalErrorPct += (abs($aktual - $forecast) / $aktual) * 100;
                    $validCount++;
                }
            }
        }

        $recentSlice = array_slice($actuals, -$window);
        $nextForecast = count($recentSlice) > 0 ? round(array_sum($recentSlice) / count($recentSlice), 2) : $actuals[0];
        $mape = $validCount > 0 ? round($totalErrorPct / $validCount, 2) : 0.0;

        return [
            'next_forecast' => $nextForecast,
            'mape' => $mape,
            'series' => $series,
        ];
    }

    /**
     * Kalkulasi Lead Time, Dynamic Safety Stock, dan Reorder Point (ROP).
     */
    protected function calculateRopAndSafetyStock(
        Collection $histori,
        int $finalPredictedDemand,
        int $currentStock,
        int $leadTimeDays
    ): array {
        // Rata-rata permintaan harian (daily burn rate)
        $dailyDemand = $finalPredictedDemand > 0 ? round($finalPredictedDemand / 7, 2) : 0.0;

        // Standar Deviasi Penjualan Historis
        $actuals = $histori->pluck('aktual')->map(fn ($v) => (float) $v)->all();
        $n = count($actuals);
        $stdDevWeekly = 0.0;
        if ($n >= 2) {
            $avg = array_sum($actuals) / $n;
            $variance = array_sum(array_map(fn ($x) => pow($x - $avg, 2), $actuals)) / ($n - 1);
            $stdDevWeekly = sqrt($variance);
        }
        $stdDevDaily = $stdDevWeekly / sqrt(7);

        // Safety Stock Ilmiah (Service Level 95% -> Z = 1.65): SS = Z * σ_d * sqrt(LeadTime)
        $statisticalSs = round(1.65 * $stdDevDaily * sqrt($leadTimeDays));
        // Buffer minimum 15% dari demand mingguan atau minimal 10 unit
        $minimumBuffer = max(10, (int) round($finalPredictedDemand * 0.15));
        $safetyStock = max($minimumBuffer, (int) $statisticalSs);

        // Reorder Point resmi: ROP = (Daily Demand * Lead Time) + Safety Stock
        $leadTimeDemand = round($dailyDemand * $leadTimeDays);
        $reorderPoint = (int) round($leadTimeDemand + $safetyStock);

        // Estimasi sisa hari sampai stok habis total
        $daysUntilStockout = $dailyDemand > 0 ? round($currentStock / $dailyDemand, 1) : 999;
        // Estimasi sisa hari sampai menyentuh batas ROP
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
     * Integrasi AI (Gemini API) dengan Intelligent Rule-Based Fallback.
     */
    protected function resolveAiForecast(
        ?Voucher $voucher,
        ?string $cabangId,
        $histori,
        float $sesNextForecast,
        int $currentStock,
        float $alpha
    ): array {
        $apiKey = config('services.gemini.api_key');
        $cacheKey = "ai_forecast_{$voucher?->id}_{$cabangId}_{$alpha}_".date('Y_W');

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        if (! empty($apiKey)) {
            try {
                $response = $this->callGeminiApi($voucher, $histori, $sesNextForecast, $currentStock, $apiKey);
                if ($response) {
                    Cache::put($cacheKey, $response, now()->addHours(12));

                    return $response;
                }
            } catch (\Throwable $e) {
                Log::warning('Gemini API call failed, falling back to local AI engine: '.$e->getMessage());
            }
        }

        $localAi = $this->computeLocalAiHeuristic($voucher, $histori, $sesNextForecast, $currentStock);
        Cache::put($cacheKey, $localAi, now()->addHours(6));

        return $localAi;
    }

    /**
     * Pemanggilan Gemini API via HTTP Client.
     */
    protected function callGeminiApi(
        ?Voucher $voucher,
        $histori,
        float $sesNextForecast,
        int $currentStock,
        string $apiKey
    ): ?array {
        $historyData = $histori->map(fn ($r) => ['periode' => $r->periode, 'aktual' => (int) $r->aktual])->values()->all();

        $prompt = "Anda adalah AI Inventory Forecaster untuk sistem 'Wijaya Inventory'.
Analisis data penjualan voucher berikut:
- Nama Voucher: ".($voucher?->nama_voucher ?? 'Voucher').' ('.($voucher?->provider?->nama_provider ?? 'Umum').")
- Baseline SES (Single Exponential Smoothing): {$sesNextForecast} unit
- Sisa Stok Saat Ini: {$currentStock} unit
- Riwayat Penjualan Mingguan: ".json_encode($historyData).'
- Tanggal Sekarang: '.date('d M Y').'

Tugas Anda:
1. Hitung rekomendasi predicted_demand (angka bulat) untuk minggu depan dengan mempertimbangkan tren dan pola musiman.
2. Tentukan faktor penyesuaian (ai_adjustment_pct, contoh: +12.5 atau -5.0).
3. Buat narasi ringkas (maksimal 2-3 kalimat) rekomendasi bisnis untuk manajer inventori.
4. Tentukan tingkat keyakinan analisis (High/Medium).

Kembalikan HANYA format JSON valid tanpa markdown:
{
  "predicted_demand": 180,
  "ai_adjustment_pct": 12.5,
  "trend_reason": "Tren meningkat menjelang periode akhir bulan",
  "recommendation_narrative": "Permintaan voucher meningkat karena siklus gajian. Disarankan mempercepat pengadaan sebelum stok kritis.",
  "confidence": "High"
}';

        $targetModel = config('services.gemini.model') ?: 'gemini-flash-lite-latest';
        $modelsToTry = array_unique([$targetModel, 'gemini-flash-lite-latest', 'gemini-flash-latest']);

        foreach ($modelsToTry as $modelName) {
            try {
                $res = Http::withoutVerifying()->timeout(10)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$apiKey}",
                    [
                        'contents' => [
                            [
                                'parts' => [
                                    ['text' => $prompt],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.2,
                            'responseMimeType' => 'application/json',
                        ],
                    ]
                );

                if ($res->successful()) {
                    $jsonText = $res->json('candidates.0.content.parts.0.text') ?? '';
                    $jsonText = preg_replace('/^```(?:json)?\s*/i', '', trim($jsonText));
                    $jsonText = preg_replace('/\s*```$/', '', $jsonText);
                    $data = json_decode($jsonText, true);

                    if (isset($data['predicted_demand'])) {
                        return [
                            'source' => 'Gemini AI ('.strtoupper(str_replace('models/', '', $modelName)).')',
                            'predicted_demand' => (int) round($data['predicted_demand']),
                            'ai_adjustment_pct' => (float) ($data['ai_adjustment_pct'] ?? 0),
                            'trend_reason' => $data['trend_reason'] ?? 'Analisis pola deret waktu AI Google Gemini',
                            'recommendation_narrative' => $data['recommendation_narrative'] ?? 'Rekomendasi pengadaan optimal oleh Gemini AI.',
                            'confidence' => $data['confidence'] ?? 'Tinggi',
                        ];
                    }
                }
            } catch (\Throwable $err) {
                Log::warning("Gemini model {$modelName} failed: ".$err->getMessage());
            }
        }

        return null;
    }

    /**
     * Local Heuristic AI Engine (Fallback Pintar tanpa ketergantungan koneksi eksternal).
     */
    protected function computeLocalAiHeuristic(
        ?Voucher $voucher,
        $histori,
        float $sesNextForecast,
        int $currentStock
    ): array {
        if ($histori->isEmpty()) {
            return [
                'source' => 'Model Cerdas Wijaya',
                'predicted_demand' => 50,
                'ai_adjustment_pct' => 0,
                'trend_reason' => 'Data historis belum tersedia, menggunakan kuota inisialisasi dasar.',
                'recommendation_narrative' => 'Belum ada histori transaksi penjualan yang tercatat. Disarankan memulai pengadaan awal secukupnya.',
                'confidence' => 'Inisialisasi',
            ];
        }

        $count = $histori->count();
        $recentSales = $histori->slice(-3)->pluck('aktual')->all();
        $recentAvg = count($recentSales) > 0 ? (array_sum($recentSales) / count($recentSales)) : $sesNextForecast;
        $overallAvg = $histori->avg('aktual') ?: 1;

        $trendRatio = ($recentAvg - $overallAvg) / $overallAvg;

        $dayOfMonth = (int) date('j');
        $isPaydaySeason = ($dayOfMonth >= 25 || $dayOfMonth <= 5);
        $paydayBoost = $isPaydaySeason ? 0.10 : 0.02;

        $totalAdjPct = max(-15, min(30, ($trendRatio * 50) + ($paydayBoost * 100)));
        $predicted = (int) round($sesNextForecast * (1 + ($totalAdjPct / 100)));
        $predicted = max(1, $predicted);

        $voucherName = $voucher?->nama_voucher ?? 'Voucher';
        $providerName = $voucher?->provider?->nama_provider ?? 'Provider';

        if ($trendRatio > 0.05) {
            $trendReason = "Tren permintaan {$providerName} mengalami kenaikan konsisten (+".round($trendRatio * 100, 1).'%) dalam 3 minggu terakhir.';
            $narrative = "Permintaan {$voucherName} diproyeksikan mencapai {$predicted} unit karena tren konsumsi data yang meningkat. ".
                ($isPaydaySeason ? 'Didukung momentum tanggal gajian/akhir bulan. Disarankan memperkuat stok penyangga.' : 'Pastikan ketersediaan aman di etalase cabang.');
        } elseif ($trendRatio < -0.05) {
            $trendReason = 'Penjualan mengalami perlambatan wajar ('.round($trendRatio * 100, 1).'%).';
            $narrative = "Permintaan diperkirakan moderat di kisaran {$predicted} unit. Prioritaskan perputaran stok eksisting sebelum menambah kuantitas besar ke supplier.";
        } else {
            $trendReason = 'Pola perputaran stabil mendekati rata-rata normal mingguan.';
            $narrative = "Kebutuhan {$voucherName} berada dalam rentang normal stabil ({$predicted} unit). Pertahankan jadwal restock rutin mingguan.";
        }

        return [
            'source' => 'Model Cerdas Wijaya (Hybrid SES & Trend)',
            'predicted_demand' => $predicted,
            'ai_adjustment_pct' => round($totalAdjPct, 1),
            'trend_reason' => $trendReason,
            'recommendation_narrative' => $narrative,
            'confidence' => $count >= 4 ? 'Tinggi' : 'Sedang',
        ];
    }

    /**
     * Mempersiapkan rincian formula matematika dengan substitusi angka riil.
     */
    protected function buildFormulaBreakdown(
        float $alpha,
        float $lastActual,
        float $lastForecast,
        float $sesNextForecast,
        array $aiResult,
        float $mapeAverage,
        int $currentStock,
        int $safetyStock,
        int $suggestedOrderQty,
        int $reorderPoint,
        int $leadTimeDays,
        float $dailyDemand
    ): array {
        $term1 = round($alpha * $lastActual, 2);
        $term2 = round((1 - $alpha) * $lastForecast, 2);

        return [
            'ses' => [
                'formula' => 'F_(t+1) = (α · A_t) + ((1 - α) · F_t)',
                'alpha' => $alpha,
                'last_actual' => $lastActual,
                'last_forecast' => $lastForecast,
                'term1' => $term1,
                'term2' => $term2,
                'result' => $sesNextForecast,
                'substitution' => "({$alpha} × {$lastActual}) + ((1 - {$alpha}) × {$lastForecast}) = {$term1} + {$term2} = {$sesNextForecast} Unit",
            ],
            'ai' => [
                'baseline_ses' => $sesNextForecast,
                'adjustment_pct' => $aiResult['ai_adjustment_pct'],
                'multiplier' => round(1 + ($aiResult['ai_adjustment_pct'] / 100), 3),
                'result' => $aiResult['predicted_demand'],
                'reason' => $aiResult['trend_reason'],
                'substitution' => "{$sesNextForecast} × (1 + ".($aiResult['ai_adjustment_pct'] / 100).") ≈ {$aiResult['predicted_demand']} Unit",
            ],
            'mape' => [
                'formula' => 'MAPE = (1/n) · ∑ (|A_t - F_t| / A_t) × 100%',
                'average_error' => $mapeAverage,
                'accuracy_rate' => max(0, round(100 - $mapeAverage, 1)),
            ],
            'rop' => [
                'formula' => 'ROP = (Daily Demand × Lead Time) + Safety Stock',
                'daily_demand' => $dailyDemand,
                'lead_time' => $leadTimeDays,
                'safety_stock' => $safetyStock,
                'result' => $reorderPoint,
                'substitution' => "({$dailyDemand} × {$leadTimeDays} Hari) + {$safetyStock} Unit = ".round($dailyDemand * $leadTimeDays)." + {$safetyStock} = {$reorderPoint} Unit",
            ],
            'restock' => [
                'formula' => 'Order = (Prediksi + Safety Stock) - Stok Tersedia',
                'predicted' => $aiResult['predicted_demand'],
                'safety_stock' => $safetyStock,
                'current_stock' => $currentStock,
                'result' => $suggestedOrderQty,
                'substitution' => "({$aiResult['predicted_demand']} + {$safetyStock}) - {$currentStock} = ".(($aiResult['predicted_demand'] + $safetyStock) - $currentStock)." → Disarankan Order: {$suggestedOrderQty} Unit",
            ],
        ];
    }

    /**
     * Mempersiapkan dataset untuk grafik Chart.js (Visualisasi Multi-Garis: Aktual vs SES vs Holt vs ROP).
     */
    protected function buildChartData(
        array $peramalanData,
        int $finalPredictedDemand,
        int $safetyStock,
        int $reorderPoint,
        array $modelsComparison
    ): array {
        $labels = [];
        $aktualData = [];
        $sesData = [];
        $holtData = [];
        $safetyStockData = [];
        $ropData = [];

        $holtSeries = $modelsComparison['models']['holt']['series'] ?? [];

        foreach ($peramalanData as $index => $row) {
            $labels[] = 'W'.substr($row['periode'], -2);
            $aktualData[] = $row['aktual'];
            $sesData[] = $row['forecast'];
            $holtData[] = $holtSeries[$index] ?? $row['forecast'];
            $safetyStockData[] = $safetyStock;
            $ropData[] = $reorderPoint;
        }

        // Tambahkan 1 titik ke depan untuk ramalan periode selanjutnya
        $labels[] = 'Prediksi Depan';
        $aktualData[] = null;
        $sesData[] = $finalPredictedDemand;
        $holtData[] = $modelsComparison['models']['holt']['next_forecast'] ?? $finalPredictedDemand;
        $safetyStockData[] = $safetyStock;
        $ropData[] = $reorderPoint;

        return [
            'labels' => $labels,
            'aktual' => $aktualData,
            'ses' => $sesData,
            'holt' => $holtData,
            'safety_stock' => $safetyStockData,
            'reorder_point' => $ropData,
        ];
    }
}
