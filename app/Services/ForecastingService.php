<?php

namespace App\Services;

use App\Models\PenjualanDetail;
use App\Models\StokCabang;
use App\Models\StokPusat;
use App\Models\Voucher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ForecastingService
{
    /**
     * Jalankan analisis peramalan kebutuhan stok voucher (Hybrid AI & SES).
     */
    public function analyze(int $voucherId, ?string $cabangId = null, float $alpha = 0.2): array
    {
        if ($alpha <= 0 || $alpha >= 1) {
            $alpha = 0.2;
        }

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

        // 3. Kalkulasi Single Exponential Smoothing (SES) & MAPE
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
                // Rumus SES: F_t = alpha * A_(t-1) + (1 - alpha) * F_(t-1)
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

        // Prediksi baseline periode berikutnya (SES)
        $sesNextForecast = 0;
        $lastActual = 0;
        if ($histori->isNotEmpty()) {
            $lastActual = (float) $histori->last()->aktual;
            $sesNextForecast = round(($alpha * $lastActual) + ((1 - $alpha) * $forecastPrev), 2);
        }

        $mapeAverage = $validErrorCount > 0 ? round($totalErrorPct / $validErrorCount, 2) : 0;
        $kategoriAkurasi = match (true) {
            $mapeAverage <= 10 => 'Sangat Baik (Akurasi Tinggi)',
            $mapeAverage <= 20 => 'Baik',
            $mapeAverage <= 50 => 'Layak',
            default => 'Perlu Penyesuaian Data',
        };
        $tingkatAkurasi = max(0, round(100 - $mapeAverage, 1));

        // 4. Integrasi AI / Heuristic Analysis
        $aiResult = $this->resolveAiForecast(
            $voucher,
            $cabangId,
            $histori,
            $sesNextForecast,
            $currentStock,
            $alpha
        );

        $finalPredictedDemand = $aiResult['predicted_demand'];
        $safetyStock = max(10, (int) round($finalPredictedDemand * 0.20)); // Buffer 20%
        $suggestedOrderQty = max(0, (int) round(($finalPredictedDemand + $safetyStock) - $currentStock));

        // Metrik Finansial untuk Owner & Admin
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

        // Estimasi waktu habis stok (hari)
        $dailyBurnRate = $finalPredictedDemand > 0 ? ($finalPredictedDemand / 7) : 0;
        $daysUntilStockout = $dailyBurnRate > 0 ? round($currentStock / $dailyBurnRate, 1) : 999;

        $statusStok = match (true) {
            $currentStock <= 0 => 'Habis (Kritis)',
            $daysUntilStockout <= 3 => 'Kritis (Segera Restock)',
            $daysUntilStockout <= 7 => 'Menipis (Perlu Perhatian)',
            default => 'Aman (Tercukupi)',
        };

        // 5. Bangun Data Formula Substitusi
        $formulaBreakdown = $this->buildFormulaBreakdown(
            $alpha,
            $lastActual,
            $forecastPrev ?? 0,
            $sesNextForecast,
            $aiResult,
            $mapeAverage,
            $currentStock,
            $safetyStock,
            $suggestedOrderQty
        );

        // 6. Data Format Chart.js
        $chartData = $this->buildChartData($peramalanData, $finalPredictedDemand, $safetyStock);

        return [
            'voucher' => $voucher,
            'cabang_id' => $cabangId,
            'alpha' => $alpha,
            'current_stock' => $currentStock,
            'peramalan_data' => $peramalanData,
            'ses_next_forecast' => $sesNextForecast,
            'final_predicted_demand' => $finalPredictedDemand,
            'safety_stock' => $safetyStock,
            'suggested_order_qty' => $suggestedOrderQty,
            'days_until_stockout' => $daysUntilStockout,
            'status_stok' => $statusStok,
            'mape_average' => $mapeAverage,
            'tingkat_akurasi' => $tingkatAkurasi,
            'kategori_akurasi' => $kategoriAkurasi,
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

        // Cek cache untuk performa tinggi & hemat kuota
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        // Coba panggil Gemini jika API key dikonfigurasi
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

        // Heuristic AI Fallback Engine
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
1. Hitung rekomendasi predicted_demand (angka bulat) untuk minggu depan dengan mempertimbangkan tren dan pola musiman (seperti tanggal gajian / akhir bulan).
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
                    // Bersihkan jika ada bungkus markdown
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

        // Faktor tren: apakah 3 minggu terakhir lebih tinggi dari rata-rata total
        $trendRatio = ($recentAvg - $overallAvg) / $overallAvg;

        // Faktor musiman akhir bulan / awal bulan
        $dayOfMonth = (int) date('j');
        $isPaydaySeason = ($dayOfMonth >= 25 || $dayOfMonth <= 5);
        $paydayBoost = $isPaydaySeason ? 0.10 : 0.02;

        // Gabungan faktor penyesuaian (dibatasi -15% s/d +30%)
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
        int $suggestedOrderQty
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
     * Mempersiapkan dataset untuk grafik Chart.js.
     */
    protected function buildChartData(array $peramalanData, int $finalPredictedDemand, int $safetyStock): array
    {
        $labels = [];
        $aktualData = [];
        $forecastData = [];
        $safetyStockData = [];

        foreach ($peramalanData as $row) {
            $labels[] = 'W'.substr($row['periode'], -2);
            $aktualData[] = $row['aktual'];
            $forecastData[] = $row['forecast'];
            $safetyStockData[] = $safetyStock;
        }

        // Tambahkan 1 titik ke depan untuk ramalan periode selanjutnya
        $labels[] = 'Target Ramalan (AI)';
        $aktualData[] = null; // Masa depan belum ada data aktual
        $forecastData[] = $finalPredictedDemand;
        $safetyStockData[] = $safetyStock;

        return [
            'labels' => $labels,
            'aktual' => $aktualData,
            'forecast' => $forecastData,
            'safety_stock' => $safetyStockData,
        ];
    }
}
