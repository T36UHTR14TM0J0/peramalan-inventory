<?php

namespace App\Console\Commands;

use App\Models\Cabang;
use App\Models\Penjualan;
use App\Models\PenjualanDetail;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImportPeramalanCommand extends Command
{
    protected $signature = 'peramalan:import
        {file? : Path file Excel (.xlsx/.xls) atau CSV (.csv)}
        {--voucher= : ID atau nama voucher (untuk format Periode)}
        {--cabang= : ID, nama cabang, atau "pusat" (untuk format Periode)}
        {--replace : Hapus histori penjualan lama milik voucher yang di-import sebelum memasukkan data baru}
        {--template : Buat file template Excel (.xlsx) di storage/app/template-peramalan.xlsx}';

    protected $description = 'Import data histori penjualan peramalan dari file Excel (.xlsx/.xls) atau CSV';

    public function handle(): int
    {
        if ($this->option('template')) {
            return $this->generateTemplate();
        }

        $filePath = $this->argument('file');
        if (! $filePath) {
            $this->error('Argumen {file} wajib diisi, atau gunakan --template untuk membuat contoh file Excel.');

            return Command::FAILURE;
        }

        if (! is_file($filePath)) {
            $this->error("File tidak ditemukan: {$filePath}");

            return Command::FAILURE;
        }

        try {
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            $this->error('Gagal membaca file spreadsheet: '.$e->getMessage());

            return Command::FAILURE;
        }

        if (count($rows) < 2) {
            $this->error('File kosong atau hanya berisi header.');

            return Command::FAILURE;
        }

        $headers = array_map(fn ($h) => $this->normalizeHeader((string) $h), $rows[0]);
        $dataRows = array_slice($rows, 1);

        $userId = User::value('id') ?? 1;

        try {
            $records = $this->parseRows($headers, $dataRows);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return Command::FAILURE;
        }

        if (empty($records)) {
            $this->warn('Tidak ada baris data valid yang ditemukan untuk di-import.');

            return Command::FAILURE;
        }

        $replace = (bool) $this->option('replace');

        DB::transaction(function () use ($records, $userId, $replace) {
            if ($replace) {
                $voucherIds = array_values(array_unique(array_column($records, 'voucher_id')));
                PenjualanDetail::whereIn('voucher_id', $voucherIds)->delete();
                Penjualan::doesntHave('details')->delete();
            }

            foreach ($records as $item) {
                $locKey = $item['cabang_id'] ? 'C'.$item['cabang_id'] : 'PST';
                $kode = 'IMP-V'.$item['voucher_id'].'-'.$item['tanggal']->format('Ymd').'-'.$locKey;

                $subtotal = $item['jumlah'] * $item['harga_jual'];

                $penjualan = Penjualan::updateOrCreate(
                    ['kode_penjualan' => $kode],
                    [
                        'tanggal_penjualan' => $item['tanggal'],
                        'tipe_penjualan' => $item['cabang_id'] ? 'Cabang' : 'Pusat',
                        'cabang_id' => $item['cabang_id'],
                        'user_id' => $userId,
                        'total_penjualan' => $subtotal,
                        'catatan' => 'Import data histori peramalan',
                    ]
                );

                PenjualanDetail::updateOrCreate(
                    [
                        'penjualan_id' => $penjualan->id,
                        'voucher_id' => $item['voucher_id'],
                    ],
                    [
                        'jumlah' => $item['jumlah'],
                        'harga_jual' => $item['harga_jual'],
                        'subtotal' => $subtotal,
                    ]
                );
            }
        });

        $this->info('✓ Berhasil mengimpor '.count($records).' baris data penjualan peramalan.');
        if ($replace) {
            $this->line('  Mode --replace aktif: histori penjualan lama untuk voucher terkait telah diganti.');
        }

        return Command::SUCCESS;
    }

    /**
     * Deteksi format spreadsheet (Format Lengkap vs Format Periode) dan konversi menjadi array siap simpan.
     */
    protected function parseRows(array $headers, array $dataRows): array
    {
        $colTanggal = $this->findColumnIndex($headers, ['tanggal', 'tanggal_penjualan', 'tgl']);
        $colVoucher = $this->findColumnIndex($headers, ['voucher', 'nama_voucher', 'voucher_id']);
        $colLokasi = $this->findColumnIndex($headers, ['lokasi', 'cabang', 'cabang_id']);
        $colJumlah = $this->findColumnIndex($headers, ['jumlah', 'qty', 'aktual', 'data_aktual', 'data_aktual_xt', 'data_aktualxt']);
        $colPeriode = $this->findColumnIndex($headers, ['periode', 'minggu', 'week']);

        if ($colTanggal !== null && $colJumlah !== null && $colVoucher !== null) {
            return $this->parseDetailedFormat($dataRows, $colTanggal, $colVoucher, $colLokasi, $colJumlah);
        }

        if ($colPeriode !== null && $colJumlah !== null) {
            return $this->parsePeriodFormat($dataRows, $colPeriode, $colJumlah);
        }

        throw new \RuntimeException(
            'Format kolom tidak dikenali. Gunakan kolom (tanggal, voucher, lokasi, jumlah) atau (Periode, Data aktual(xt)).'
        );
    }

    protected function parseDetailedFormat(
        array $dataRows,
        int $colTanggal,
        int $colVoucher,
        ?int $colLokasi,
        int $colJumlah
    ): array {
        $vouchers = Voucher::all();
        $cabangs = Cabang::all();
        $records = [];

        foreach ($dataRows as $idx => $row) {
            $lineNo = $idx + 2;
            $rawDate = $row[$colTanggal] ?? null;
            $rawVoucher = trim((string) ($row[$colVoucher] ?? ''));
            $rawJumlah = $row[$colJumlah] ?? null;

            if ($rawDate === null && $rawVoucher === '' && ($rawJumlah === null || $rawJumlah === '')) {
                continue;
            }

            $tanggal = $this->parseDateValue($rawDate);
            if (! $tanggal) {
                throw new \RuntimeException("Baris {$lineNo}: format tanggal tidak valid.");
            }

            $voucher = $this->resolveVoucher($vouchers, $rawVoucher);
            if (! $voucher) {
                throw new \RuntimeException("Baris {$lineNo}: voucher '{$rawVoucher}' tidak ditemukan.");
            }

            if (! is_numeric($rawJumlah) || (int) $rawJumlah < 0) {
                throw new \RuntimeException("Baris {$lineNo}: jumlah harus berupa angka >= 0.");
            }

            $rawLokasi = $colLokasi !== null ? trim((string) ($row[$colLokasi] ?? '')) : '';
            $cabangId = $this->resolveCabangId($cabangs, $rawLokasi, $lineNo);

            $records[] = [
                'tanggal' => $tanggal,
                'voucher_id' => $voucher->id,
                'harga_jual' => (int) $voucher->harga_jual,
                'cabang_id' => $cabangId,
                'jumlah' => (int) round((float) $rawJumlah),
            ];
        }

        return $records;
    }

    protected function parsePeriodFormat(array $dataRows, int $colPeriode, int $colJumlah): array
    {
        $vouchers = Voucher::all();
        $voucherArg = $this->option('voucher');
        $voucher = $voucherArg
            ? $this->resolveVoucher($vouchers, (string) $voucherArg)
            : $vouchers->first();

        if (! $voucher) {
            throw new \RuntimeException('Voucher tidak ditemukan di database.');
        }

        $cabangs = Cabang::all();
        $cabangOpt = trim((string) ($this->option('cabang') ?? ''));
        $cabangId = $this->resolveCabangId($cabangs, $cabangOpt);

        $this->line("  Target Voucher : {$voucher->nama_voucher} (ID: {$voucher->id})");
        $this->line('  Target Lokasi  : '.($cabangId ? 'Cabang #'.$cabangId : 'Pusat'));

        $parsed = [];
        foreach ($dataRows as $row) {
            $rawPeriod = $row[$colPeriode] ?? null;
            $rawActual = $row[$colJumlah] ?? null;

            // Lewati baris non-periode (mis. RATA-RATA MAPE) atau baris prediksi yang aktualnya kosong (mis. Periode 53)
            if (! is_numeric($rawPeriod) || (int) $rawPeriod <= 0) {
                continue;
            }
            if ($rawActual === null || $rawActual === '' || ! is_numeric($rawActual)) {
                continue;
            }

            $parsed[] = [
                'periode' => (int) $rawPeriod,
                'jumlah' => max(0, (int) round((float) $rawActual)),
            ];
        }

        if (empty($parsed)) {
            return [];
        }

        $maxPeriod = max(array_column($parsed, 'periode'));
        $records = [];

        foreach ($parsed as $item) {
            $tanggal = now()->subWeeks($maxPeriod - $item['periode'])->startOfWeek()->addDays(2);
            $records[] = [
                'tanggal' => $tanggal,
                'voucher_id' => $voucher->id,
                'harga_jual' => (int) $voucher->harga_jual,
                'cabang_id' => $cabangId,
                'jumlah' => $item['jumlah'],
            ];
        }

        return $records;
    }

    protected function resolveVoucher($vouchers, string $input): ?Voucher
    {
        if ($input === '') {
            return null;
        }

        if (is_numeric($input)) {
            return $vouchers->firstWhere('id', (int) $input);
        }

        $needle = mb_strtolower(trim($input));

        return $vouchers->first(fn (Voucher $v) => mb_strtolower(trim($v->nama_voucher)) === $needle);
    }

    protected function resolveCabangId($cabangs, string $input, ?int $lineNo = null): ?int
    {
        $clean = mb_strtolower(trim($input));
        if ($clean === '' || $clean === 'pusat' || $clean === 'kantor pusat') {
            return null;
        }

        $cabang = is_numeric($input)
            ? $cabangs->firstWhere('id', (int) $input)
            : $cabangs->first(fn (Cabang $c) => mb_strtolower(trim($c->nama_cabang)) === $clean);

        if (! $cabang) {
            $prefix = $lineNo ? "Baris {$lineNo}: " : '';
            throw new \RuntimeException("{$prefix}cabang '{$input}' tidak ditemukan.");
        }

        return $cabang->id;
    }

    protected function parseDateValue(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->setTime(10, 0);
            }

            return Carbon::parse((string) $value)->setTime(10, 0);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function normalizeHeader(string $header): string
    {
        $lower = mb_strtolower(trim($header));
        $alnum = preg_replace('/[^a-z0-9]+/u', '_', $lower);

        return trim((string) $alnum, '_');
    }

    protected function findColumnIndex(array $headers, array $candidates): ?int
    {
        foreach ($candidates as $candidate) {
            $idx = array_search($candidate, $headers, true);
            if ($idx !== false) {
                return (int) $idx;
            }
        }

        return null;
    }

    protected function generateTemplate(): int
    {
        $spreadsheet = new Spreadsheet;
        $voucherName = Voucher::value('nama_voucher') ?? 'Voucher Telkomsel 10GB';
        $cabangName = Cabang::value('nama_cabang') ?? 'Pusat';

        // Sheet 1: Format Periode
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Format_Periode');
        $sheet1->fromArray([
            ['Periode', 'Data aktual(xt)'],
            [1, 196],
            [2, 241],
            [3, 204],
        ]);

        // Sheet 2: Format Lengkap
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Format_Lengkap');
        $sheet2->fromArray([
            ['tanggal', 'voucher', 'lokasi', 'jumlah'],
            [now()->subWeeks(2)->format('Y-m-d'), $voucherName, 'Pusat', 120],
            [now()->subWeek()->format('Y-m-d'), $voucherName, $cabangName, 145],
        ]);

        $path = storage_path('app/template-peramalan.xlsx');
        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        $this->info("✓ Template Excel berhasil dibuat di: {$path}");

        return Command::SUCCESS;
    }
}
