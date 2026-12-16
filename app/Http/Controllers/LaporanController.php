<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Distribusi;
use App\Models\Pemasok;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\StokCabang;
use App\Models\StokPusat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings as PhpWordSettings;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    // Halaman pusat laporan operasional terpadu
    public function index(Request $request)
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat', 'Karyawan Cabang'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat modul laporan.');
        }

        $data = $this->getReportData($request);

        return view('laporans.index', $data);
    }

    // Ekspor dokumen format PDF
    public function exportPdf(Request $request)
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat', 'Karyawan Cabang'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengekspor laporan.');
        }

        $data = $this->getReportData($request);

        $pdf = Pdf::loadView('laporans.export-pdf', $data)
            ->setPaper('a4', $data['jenisLaporan'] === 'distribusi' ? 'landscape' : 'portrait');

        $labelJenis = match ($data['jenisLaporan']) {
            'penjualan' => 'Barang_Keluar',
            'pembelian' => 'Barang_Masuk',
            default => ucfirst($data['jenisLaporan']),
        };
        $filename = 'Laporan_'.$labelJenis.'_'.date('Ymd', strtotime($data['tanggalMulai'])).'_'.date('Ymd', strtotime($data['tanggalSelesai'])).'.pdf';

        return $pdf->download($filename);
    }

    // Ekspor dokumen format Excel (.xlsx)
    public function exportExcel(Request $request): StreamedResponse
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat', 'Karyawan Cabang'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengekspor laporan.');
        }

        $data = $this->getReportData($request);
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $labelJenis = match ($data['jenisLaporan']) {
            'penjualan' => 'Barang Keluar',
            'pembelian' => 'Barang Masuk',
            default => ucfirst($data['jenisLaporan']),
        };
        $sheet->setTitle(substr($labelJenis, 0, 30));

        $lastCol = match ($data['jenisLaporan']) {
            'distribusi' => 'I',
            'stok' => 'F',
            default => 'G',
        };

        // Judul & Header Laporan (Colspan / Merge & Center)
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->mergeCells("A3:{$lastCol}3");

        $sheet->setCellValue('A1', 'WIJAYA INVENTORY — SISTEM MANAJEMEN INVENTORI');
        $sheet->setCellValue('A2', 'LAPORAN OPERASIONAL TERPADU: '.strtoupper($labelJenis));
        $sheet->setCellValue('A3', 'Periode: '.date('d M Y', strtotime($data['tanggalMulai'])).' s/d '.date('d M Y', strtotime($data['tanggalSelesai'])).' | Lokasi: '.$data['namaCabangFilter'].' | Waktu Cetak: '.now()->format('d/m/Y H:i').' WIB');

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('172B4D');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12)->getColor()->setARGB('2563EB');
        $sheet->getStyle('A3')->getFont()->setSize(10)->setItalic(true)->getColor()->setARGB('64748B');

        $sheet->getStyle("A1:{$lastCol}3")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A1:{$lastCol}3")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        $row = 5;

        // Styling Helper
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => '172B4D']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'CCCCCC']]],
        ];

        $dataBorderStyle = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'E2E8F0']]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ];

        switch ($data['jenisLaporan']) {
            case 'penjualan':
                $headers = ['No.', 'Kode Transaksi', 'Tanggal & Waktu', 'Lokasi / Cabang', 'Kasir / Petugas', 'Kuantitas (Unit)', 'Total Nilai (Rp)'];
                $sheet->fromArray($headers, null, "A{$row}");
                $sheet->getStyle("A{$row}:G{$row}")->applyFromArray($headerStyle);

                $startRow = $row + 1;
                foreach ($data['dataLaporan'] as $idx => $item) {
                    $row++;
                    $qty = $item->details->sum('jumlah');
                    $lokasi = $item->tipe_penjualan === 'Pusat' ? 'Kantor Pusat' : ($item->cabang?->nama_cabang ?? 'Cabang');
                    $sheet->fromArray([
                        $idx + 1,
                        $item->kode_penjualan,
                        $item->tanggal_penjualan ? $item->tanggal_penjualan->format('d/m/Y H:i') : '-',
                        $lokasi,
                        $item->kasir?->name ?? 'Kasir',
                        $qty,
                        $item->total_penjualan,
                    ], null, "A{$row}");
                    $sheet->getStyle("A{$row}:G{$row}")->applyFromArray($dataBorderStyle);
                    $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('#,##0');
                    $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
                }

                $row++;
                $sheet->setCellValue("A{$row}", 'GRAND TOTAL');
                $sheet->mergeCells("A{$row}:E{$row}");
                $sheet->setCellValue("F{$row}", "=SUM(F{$startRow}:F".($row - 1).')');
                $sheet->setCellValue("G{$row}", "=SUM(G{$startRow}:G".($row - 1).')');
                $sheet->getStyle("A{$row}:G{$row}")->getFont()->setBold(true);
                $sheet->getStyle("A{$row}:G{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('F1F5F9');
                $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
                break;

            case 'pembelian':
                $headers = ['No.', 'Kode Barang Masuk', 'Tanggal', 'Pemasok / Supplier', 'Petugas Input', 'Kuantitas (Unit)', 'Total Tagihan (Rp)'];
                $sheet->fromArray($headers, null, "A{$row}");
                $sheet->getStyle("A{$row}:G{$row}")->applyFromArray($headerStyle);

                $startRow = $row + 1;
                foreach ($data['dataLaporan'] as $idx => $item) {
                    $row++;
                    $qty = $item->details->sum('jumlah');
                    $sheet->fromArray([
                        $idx + 1,
                        $item->kode_pembelian,
                        $item->tanggal_pembelian ? $item->tanggal_pembelian->format('d/m/Y H:i') : '-',
                        $item->pemasok?->nama ?? '-',
                        $item->user?->name ?? 'Petugas',
                        $qty,
                        $item->total_pembelian,
                    ], null, "A{$row}");
                    $sheet->getStyle("A{$row}:G{$row}")->applyFromArray($dataBorderStyle);
                    $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('#,##0');
                    $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
                }

                $row++;
                $sheet->setCellValue("A{$row}", 'GRAND TOTAL');
                $sheet->mergeCells("A{$row}:E{$row}");
                $sheet->setCellValue("F{$row}", "=SUM(F{$startRow}:F".($row - 1).')');
                $sheet->setCellValue("G{$row}", "=SUM(G{$startRow}:G".($row - 1).')');
                $sheet->getStyle("A{$row}:G{$row}")->getFont()->setBold(true);
                $sheet->getStyle("A{$row}:G{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('F1F5F9');
                $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
                break;

            case 'distribusi':
                $headers = ['No.', 'Kode Distribusi', 'Tgl Pengajuan', 'Cabang Tujuan', 'Status Pengajuan', 'Tgl Pengiriman', 'Status Penerimaan', 'Qty Diminta', 'Qty Diterima'];
                $sheet->fromArray($headers, null, "A{$row}");
                $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($headerStyle);

                $startRow = $row + 1;
                foreach ($data['dataLaporan'] as $idx => $item) {
                    $row++;
                    $qtyDiminta = $item->details->sum('jumlah_diminta');
                    $qtyDiterima = $item->details->sum('jumlah_diterima');
                    $sheet->fromArray([
                        $idx + 1,
                        $item->kode_distribusi,
                        $item->tanggal_pengajuan ? $item->tanggal_pengajuan->format('d/m/Y') : '-',
                        $item->cabang?->nama_cabang ?? '-',
                        $item->status_pengajuan,
                        $item->tanggal_pengiriman ? $item->tanggal_pengiriman->format('d/m/Y') : '-',
                        $item->status_penerimaan,
                        $qtyDiminta,
                        $qtyDiterima ?: 0,
                    ], null, "A{$row}");
                    $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($dataBorderStyle);
                    $sheet->getStyle("H{$row}:I{$row}")->getNumberFormat()->setFormatCode('#,##0');
                }

                $row++;
                $sheet->setCellValue("A{$row}", 'TOTAL KUANTITAS');
                $sheet->mergeCells("A{$row}:G{$row}");
                $sheet->setCellValue("H{$row}", "=SUM(H{$startRow}:H".($row - 1).')');
                $sheet->setCellValue("I{$row}", "=SUM(I{$startRow}:I".($row - 1).')');
                $sheet->getStyle("A{$row}:I{$row}")->getFont()->setBold(true);
                $sheet->getStyle("A{$row}:I{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('F1F5F9');
                $sheet->getStyle("H{$row}:I{$row}")->getNumberFormat()->setFormatCode('#,##0');
                break;

            case 'stok':
                if ($data['dataLaporan']['pusat']->isNotEmpty()) {
                    $sheet->mergeCells("A{$row}:E{$row}");
                    $sheet->setCellValue("A{$row}", '1. PERSEDIAAN GUDANG PUSAT');
                    $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
                    $row++;

                    $headersPusat = ['No.', 'Nama Voucher', 'Provider', 'Kategori Voucher', 'Sisa Stok Pusat (Unit)'];
                    $sheet->fromArray($headersPusat, null, "A{$row}");
                    $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($headerStyle);

                    foreach ($data['dataLaporan']['pusat'] as $idx => $sp) {
                        $row++;
                        $sheet->fromArray([
                            $idx + 1,
                            $sp->voucher?->nama_voucher ?? '-',
                            $sp->voucher?->nama_provider ?? '-',
                            $sp->voucher?->jenisVoucher?->nama_jenis ?? '-',
                            $sp->stok,
                        ], null, "A{$row}");
                        $sheet->getStyle("A{$row}:E{$row}")->applyFromArray($dataBorderStyle);
                        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode('#,##0');
                    }

                    $row += 2;
                }

                if ($data['dataLaporan']['cabangs']->isNotEmpty()) {
                    $sheet->mergeCells("A{$row}:F{$row}");
                    $sheet->setCellValue("A{$row}", '2. PERSEDIAAN MASING-MASING CABANG');
                    $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(11);
                    $row++;

                    $headersCabang = ['No.', 'Lokasi Cabang', 'Nama Voucher', 'Provider', 'Kategori Voucher', 'Sisa Stok Cabang (Unit)'];
                    $sheet->fromArray($headersCabang, null, "A{$row}");
                    $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($headerStyle);

                    foreach ($data['dataLaporan']['cabangs'] as $idx => $sc) {
                        $row++;
                        $sheet->fromArray([
                            $idx + 1,
                            $sc->cabang?->nama_cabang ?? '-',
                            $sc->voucher?->nama_voucher ?? '-',
                            $sc->voucher?->nama_provider ?? '-',
                            $sc->voucher?->jenisVoucher?->nama_jenis ?? '-',
                            $sc->stok,
                        ], null, "A{$row}");
                        $sheet->getStyle("A{$row}:F{$row}")->applyFromArray($dataBorderStyle);
                        $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('#,##0');
                    }
                }
                break;
        }

        // Set ukuran lebar kolom A (No.) secara proporsional & presisi (tidak melebar)
        $sheet->getColumnDimension('A')->setAutoSize(false);
        $sheet->getColumnDimension('A')->setWidth(7);
        $sheet->getStyle("A5:A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Auto size untuk kolom data lainnya (B sampai lastCol)
        foreach (range('B', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Laporan_'.str_replace(' ', '_', $labelJenis).'_'.date('Ymd', strtotime($data['tanggalMulai'])).'_'.date('Ymd', strtotime($data['tanggalSelesai'])).'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // Ekspor dokumen format Word (.docx)
    public function exportWord(Request $request): StreamedResponse
    {
        if (! auth()->user()->hasRole(['Owner', 'Admin Pusat', 'Karyawan Cabang'])) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengekspor laporan.');
        }

        PhpWordSettings::setOutputEscapingEnabled(true);

        $data = $this->getReportData($request);
        $phpWord = new PhpWord;

        $isLandscape = in_array($data['jenisLaporan'], ['distribusi', 'penjualan', 'pembelian']);
        $section = $phpWord->addSection([
            'orientation' => $isLandscape ? 'landscape' : 'portrait',
            'marginTop' => 1000,
            'marginRight' => 1000,
            'marginBottom' => 1000,
            'marginLeft' => 1000,
        ]);

        // Judul Header Dokumen (Rata Tengah)
        $labelJenis = match ($data['jenisLaporan']) {
            'penjualan' => 'Barang Keluar',
            'pembelian' => 'Barang Masuk',
            default => ucfirst($data['jenisLaporan']),
        };
        $section->addText('WIJAYA INVENTORY — SISTEM MANAJEMEN INVENTORI', ['bold' => true, 'size' => 15, 'color' => '172B4D'], ['alignment' => Jc::CENTER]);
        $section->addText('LAPORAN OPERASIONAL TERPADU: '.strtoupper($labelJenis), ['bold' => true, 'size' => 12, 'color' => '2563EB'], ['alignment' => Jc::CENTER]);
        $section->addText('Periode: '.date('d M Y', strtotime($data['tanggalMulai'])).' s/d '.date('d M Y', strtotime($data['tanggalSelesai'])).' | Lokasi: '.$data['namaCabangFilter'].' | Waktu Cetak: '.now()->format('d/m/Y H:i').' WIB', ['italic' => true, 'size' => 9.5, 'color' => '64748B'], ['alignment' => Jc::CENTER]);
        $section->addTextBreak(1);

        // Styling Tabel Word (Rata Tengah / Centered di Halaman)
        $tableStyle = [
            'alignment' => JcTable::CENTER,
            'borderColor' => 'CBD5E1',
            'borderSize' => 6,
            'cellMarginTop' => 90,
            'cellMarginBottom' => 90,
            'cellMarginLeft' => 120,
            'cellMarginRight' => 120,
        ];
        $headerCellStyle = ['bgColor' => '172B4D', 'valign' => 'center'];
        $headerTextStyle = ['bold' => true, 'color' => 'FFFFFF', 'size' => 9];
        $cellTextStyle = ['size' => 9, 'color' => '1E293B'];
        $boldTextStyle = ['bold' => true, 'size' => 9, 'color' => '0F172A'];

        $phpWord->addTableStyle('ReportTable', $tableStyle);
        $table = $section->addTable('ReportTable');

        switch ($data['jenisLaporan']) {
            case 'penjualan':
                $table->addRow(400, ['tblHeader' => true, 'cantSplit' => true]);
                $table->addCell(800, $headerCellStyle)->addText('No.', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(2600, $headerCellStyle)->addText('Kode Transaksi', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(2300, $headerCellStyle)->addText('Tanggal & Waktu', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(2400, $headerCellStyle)->addText('Lokasi / Cabang', $headerTextStyle);
                $table->addCell(2200, $headerCellStyle)->addText('Kasir / Petugas', $headerTextStyle);
                $table->addCell(1700, $headerCellStyle)->addText('Kuantitas', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(2500, $headerCellStyle)->addText('Total Nilai', $headerTextStyle, ['alignment' => Jc::END]);

                foreach ($data['dataLaporan'] as $idx => $item) {
                    $table->addRow(null, ['cantSplit' => true]);
                    $rowBg = ($idx % 2 === 0) ? 'FFFFFF' : 'F8FAFC';
                    $dataCellStyle = ['bgColor' => $rowBg, 'valign' => 'center'];

                    $lokasi = $item->tipe_penjualan === 'Pusat' ? 'Kantor Pusat' : ($item->cabang?->nama_cabang ?? 'Cabang');
                    $table->addCell(800, $dataCellStyle)->addText($idx + 1, $cellTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(2600, $dataCellStyle)->addText($item->kode_penjualan, $boldTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(2300, $dataCellStyle)->addText($item->tanggal_penjualan ? $item->tanggal_penjualan->format('d/m/Y H:i') : '-', $cellTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(2400, $dataCellStyle)->addText($lokasi, $cellTextStyle);
                    $table->addCell(2200, $dataCellStyle)->addText($item->kasir?->name ?? 'Kasir', $cellTextStyle);
                    $table->addCell(1700, $dataCellStyle)->addText($item->details->sum('jumlah').' Unit', $cellTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(2500, $dataCellStyle)->addText('Rp '.number_format($item->total_penjualan, 0, ',', '.'), $boldTextStyle, ['alignment' => Jc::END]);
                }

                $table->addRow(null, ['cantSplit' => true]);
                $table->addCell(10300, ['gridSpan' => 5, 'bgColor' => 'F1F5F9', 'valign' => 'center'])->addText('GRAND TOTAL BARANG KELUAR:', $boldTextStyle, ['alignment' => Jc::END]);
                $table->addCell(1700, ['bgColor' => 'F1F5F9', 'valign' => 'center'])->addText(number_format($data['totalKuantitas']).' Unit', $boldTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(2500, ['bgColor' => 'F1F5F9', 'valign' => 'center'])->addText('Rp '.number_format($data['totalNominal'], 0, ',', '.'), $boldTextStyle, ['alignment' => Jc::END]);
                break;

            case 'pembelian':
                $table->addRow(400, ['tblHeader' => true, 'cantSplit' => true]);
                $table->addCell(800, $headerCellStyle)->addText('No.', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(2600, $headerCellStyle)->addText('Kode Barang Masuk', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(2300, $headerCellStyle)->addText('Tanggal', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(2600, $headerCellStyle)->addText('Pemasok / Supplier', $headerTextStyle);
                $table->addCell(2000, $headerCellStyle)->addText('Petugas Input', $headerTextStyle);
                $table->addCell(1700, $headerCellStyle)->addText('Kuantitas', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(2500, $headerCellStyle)->addText('Total Tagihan', $headerTextStyle, ['alignment' => Jc::END]);

                foreach ($data['dataLaporan'] as $idx => $item) {
                    $table->addRow(null, ['cantSplit' => true]);
                    $rowBg = ($idx % 2 === 0) ? 'FFFFFF' : 'F8FAFC';
                    $dataCellStyle = ['bgColor' => $rowBg, 'valign' => 'center'];

                    $table->addCell(800, $dataCellStyle)->addText($idx + 1, $cellTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(2600, $dataCellStyle)->addText($item->kode_pembelian, $boldTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(2300, $dataCellStyle)->addText($item->tanggal_pembelian ? $item->tanggal_pembelian->format('d/m/Y H:i') : '-', $cellTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(2600, $dataCellStyle)->addText($item->pemasok?->nama ?? '-', $cellTextStyle);
                    $table->addCell(2000, $dataCellStyle)->addText($item->user?->name ?? 'Petugas', $cellTextStyle);
                    $table->addCell(1700, $dataCellStyle)->addText($item->details->sum('jumlah').' Unit', $cellTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(2500, $dataCellStyle)->addText('Rp '.number_format($item->total_pembelian, 0, ',', '.'), $boldTextStyle, ['alignment' => Jc::END]);
                }

                $table->addRow(null, ['cantSplit' => true]);
                $table->addCell(10300, ['gridSpan' => 5, 'bgColor' => 'F1F5F9', 'valign' => 'center'])->addText('GRAND TOTAL BARANG MASUK:', $boldTextStyle, ['alignment' => Jc::END]);
                $table->addCell(1700, ['bgColor' => 'F1F5F9', 'valign' => 'center'])->addText(number_format($data['totalKuantitas']).' Unit', $boldTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(2500, ['bgColor' => 'F1F5F9', 'valign' => 'center'])->addText('Rp '.number_format($data['totalNominal'], 0, ',', '.'), $boldTextStyle, ['alignment' => Jc::END]);
                break;

            case 'distribusi':
                $table->addRow(400, ['tblHeader' => true, 'cantSplit' => true]);
                $table->addCell(700, $headerCellStyle)->addText('No.', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(2400, $headerCellStyle)->addText('Kode Distribusi', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(1700, $headerCellStyle)->addText('Tgl Pengajuan', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(2200, $headerCellStyle)->addText('Cabang Tujuan', $headerTextStyle);
                $table->addCell(1600, $headerCellStyle)->addText('Status Ajuan', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(1700, $headerCellStyle)->addText('Tgl Kirim', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(1600, $headerCellStyle)->addText('Status Terima', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(1300, $headerCellStyle)->addText('Qty Minta', $headerTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(1300, $headerCellStyle)->addText('Qty Terima', $headerTextStyle, ['alignment' => Jc::CENTER]);

                foreach ($data['dataLaporan'] as $idx => $item) {
                    $table->addRow(null, ['cantSplit' => true]);
                    $rowBg = ($idx % 2 === 0) ? 'FFFFFF' : 'F8FAFC';
                    $dataCellStyle = ['bgColor' => $rowBg, 'valign' => 'center'];

                    $table->addCell(700, $dataCellStyle)->addText($idx + 1, $cellTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(2400, $dataCellStyle)->addText($item->kode_distribusi, $boldTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(1700, $dataCellStyle)->addText($item->tanggal_pengajuan ? $item->tanggal_pengajuan->format('d/m/Y') : '-', $cellTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(2200, $dataCellStyle)->addText($item->cabang?->nama_cabang ?? '-', $cellTextStyle);
                    $table->addCell(1600, $dataCellStyle)->addText($item->status_pengajuan, $cellTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(1700, $dataCellStyle)->addText($item->tanggal_pengiriman ? $item->tanggal_pengiriman->format('d/m/Y') : '-', $cellTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(1600, $dataCellStyle)->addText($item->status_penerimaan, $cellTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(1300, $dataCellStyle)->addText($item->details->sum('jumlah_diminta'), $cellTextStyle, ['alignment' => Jc::CENTER]);
                    $table->addCell(1300, $dataCellStyle)->addText($item->details->sum('jumlah_diterima') ?: '-', $boldTextStyle, ['alignment' => Jc::CENTER]);
                }

                $table->addRow(null, ['cantSplit' => true]);
                $table->addCell(11900, ['gridSpan' => 7, 'bgColor' => 'F1F5F9', 'valign' => 'center'])->addText('TOTAL KUANTITAS DISTRIBUSI:', $boldTextStyle, ['alignment' => Jc::END]);
                $table->addCell(1300, ['bgColor' => 'F1F5F9', 'valign' => 'center'])->addText(number_format($data['totalKuantitas']), $boldTextStyle, ['alignment' => Jc::CENTER]);
                $table->addCell(1300, ['bgColor' => 'F1F5F9', 'valign' => 'center'])->addText(number_format($data['dataLaporan']->reduce(fn ($c, $i) => $c + $i->details->sum('jumlah_diterima'), 0)), $boldTextStyle, ['alignment' => Jc::CENTER]);
                break;

            case 'stok':
                if ($data['dataLaporan']['pusat']->isNotEmpty()) {
                    $section->addText('1. Persediaan Gudang Pusat', ['bold' => true, 'size' => 11, 'color' => '172B4D']);
                    $tablePusat = $section->addTable('ReportTable');
                    $tablePusat->addRow(400, ['tblHeader' => true, 'cantSplit' => true]);
                    $tablePusat->addCell(800, $headerCellStyle)->addText('No.', $headerTextStyle, ['alignment' => Jc::CENTER]);
                    $tablePusat->addCell(3800, $headerCellStyle)->addText('Nama Voucher', $headerTextStyle);
                    $tablePusat->addCell(2600, $headerCellStyle)->addText('Provider', $headerTextStyle);
                    $tablePusat->addCell(2700, $headerCellStyle)->addText('Sisa Stok Pusat', $headerTextStyle, ['alignment' => Jc::CENTER]);

                    foreach ($data['dataLaporan']['pusat'] as $idx => $sp) {
                        $tablePusat->addRow(null, ['cantSplit' => true]);
                        $rowBg = ($idx % 2 === 0) ? 'FFFFFF' : 'F8FAFC';
                        $dataCellStyle = ['bgColor' => $rowBg, 'valign' => 'center'];

                        $tablePusat->addCell(800, $dataCellStyle)->addText($idx + 1, $cellTextStyle, ['alignment' => Jc::CENTER]);
                        $tablePusat->addCell(3800, $dataCellStyle)->addText($sp->voucher?->nama_voucher ?? '-', $boldTextStyle);
                        $tablePusat->addCell(2600, $dataCellStyle)->addText($sp->voucher?->nama_provider ?? '-', $cellTextStyle);
                        $tablePusat->addCell(2700, $dataCellStyle)->addText(number_format($sp->stok).' Unit', $boldTextStyle, ['alignment' => Jc::CENTER]);
                    }

                    $section->addTextBreak(1);
                }

                if ($data['dataLaporan']['cabangs']->isNotEmpty()) {
                    $section->addText('2. Persediaan Masing-Masing Cabang', ['bold' => true, 'size' => 11, 'color' => '172B4D']);
                    $tableCabang = $section->addTable('ReportTable');
                    $tableCabang->addRow(400, ['tblHeader' => true, 'cantSplit' => true]);
                    $tableCabang->addCell(800, $headerCellStyle)->addText('No.', $headerTextStyle, ['alignment' => Jc::CENTER]);
                    $tableCabang->addCell(2500, $headerCellStyle)->addText('Cabang', $headerTextStyle);
                    $tableCabang->addCell(3000, $headerCellStyle)->addText('Nama Voucher', $headerTextStyle);
                    $tableCabang->addCell(1800, $headerCellStyle)->addText('Provider', $headerTextStyle);
                    $tableCabang->addCell(1800, $headerCellStyle)->addText('Sisa Stok', $headerTextStyle, ['alignment' => Jc::CENTER]);

                    foreach ($data['dataLaporan']['cabangs'] as $idx => $sc) {
                        $tableCabang->addRow(null, ['cantSplit' => true]);
                        $rowBg = ($idx % 2 === 0) ? 'FFFFFF' : 'F8FAFC';
                        $dataCellStyle = ['bgColor' => $rowBg, 'valign' => 'center'];

                        $tableCabang->addCell(800, $dataCellStyle)->addText($idx + 1, $cellTextStyle, ['alignment' => Jc::CENTER]);
                        $tableCabang->addCell(2500, $dataCellStyle)->addText($sc->cabang?->nama_cabang ?? '-', $cellTextStyle);
                        $tableCabang->addCell(3000, $dataCellStyle)->addText($sc->voucher?->nama_voucher ?? '-', $boldTextStyle);
                        $tableCabang->addCell(1800, $dataCellStyle)->addText($sc->voucher?->nama_provider ?? '-', $cellTextStyle);
                        $tableCabang->addCell(1800, $dataCellStyle)->addText(number_format($sc->stok).' Unit', $boldTextStyle, ['alignment' => Jc::CENTER]);
                    }
                }
                break;
        }

        // Tanda Tangan Dokumen (Tabel Rata Tengah)
        $section->addTextBreak(2);
        $sigTable = $section->addTable(['alignment' => JcTable::CENTER]);
        $sigTable->addRow(null, ['cantSplit' => true]);
        $sigWidth = $isLandscape ? 7000 : 4800;
        $sigTable->addCell($sigWidth)->addText("Mengetahui,\nPenanggung Jawab Operasional\n\n\n\n( ___________________________ )", ['size' => 9.5], ['alignment' => Jc::CENTER]);
        $sigTable->addCell($sigWidth)->addText('Dicetak Oleh,'."\n".(auth()->user()?->name ?? 'Admin Sistem')."\n\n\n\n( ___________________________ )", ['size' => 9.5], ['alignment' => Jc::CENTER]);

        $filename = 'Laporan_'.ucfirst($data['jenisLaporan']).'_'.date('Ymd', strtotime($data['tanggalMulai'])).'_'.date('Ymd', strtotime($data['tanggalSelesai'])).'.docx';

        return response()->streamDownload(function () use ($phpWord) {
            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    // Ekstraksi data filter laporan secara terpadu
    private function getReportData(Request $request): array
    {
        $user = auth()->user();
        $isKaryawan = $user && method_exists($user, 'hasRole') && $user->hasRole('Karyawan Cabang');
        $isAdminPusat = $user && method_exists($user, 'hasRole') && $user->hasRole('Admin Pusat');
        $isOwner = $user && method_exists($user, 'hasRole') && $user->hasRole('Owner');

        $jenisLaporan = $request->input('jenis', 'penjualan');

        // Karyawan Cabang dilarang mengakses laporan pembelian
        if ($isKaryawan && $jenisLaporan === 'pembelian') {
            $jenisLaporan = 'penjualan';
        }

        $tanggalMulai = $request->input('tanggal_mulai', now()->startOfMonth()->toDateString());
        $tanggalSelesai = $request->input('tanggal_selesai', now()->toDateString());
        $cabangId = $request->input('cabang_id');
        $pemasokId = $request->input('pemasok_id');

        // Penguncian Lokasi/Cabang per Role
        if ($isKaryawan) {
            $cabangId = $user->cabang_id;
        } elseif ($isAdminPusat) {
            // Admin Pusat: Laporan Penjualan, Pembelian, dan Sisa Stok khusus Kantor Pusat
            if (in_array($jenisLaporan, ['penjualan', 'pembelian', 'stok'])) {
                $cabangId = 'pusat';
            }
        }

        $cabangs = Cabang::all();
        $pemasoks = Pemasok::all();
        $dataLaporan = [];
        $totalNominal = 0;
        $totalKuantitas = 0;
        $namaCabangFilter = 'Semua Lokasi';

        if ($cabangId) {
            if ($cabangId === 'pusat') {
                $namaCabangFilter = 'Kantor Pusat';
            } else {
                $c = $cabangs->firstWhere('id', $cabangId);
                $namaCabangFilter = $c ? $c->nama_cabang : 'Semua Lokasi';
            }
        }

        switch ($jenisLaporan) {
            case 'penjualan':
                $q = Penjualan::with(['cabang', 'kasir', 'details.voucher'])
                    ->whereDate('tanggal_penjualan', '>=', $tanggalMulai)
                    ->whereDate('tanggal_penjualan', '<=', $tanggalSelesai);

                if ($cabangId) {
                    if ($cabangId === 'pusat') {
                        $q->where('tipe_penjualan', 'Pusat');
                    } else {
                        $q->where('cabang_id', $cabangId);
                    }
                }
                $dataLaporan = $q->latest('tanggal_penjualan')->get();
                $totalNominal = $dataLaporan->sum('total_penjualan');
                $totalKuantitas = $dataLaporan->reduce(fn ($carry, $item) => $carry + $item->details->sum('jumlah'), 0);
                break;

            case 'pembelian':
                $q = Pembelian::with(['pemasok', 'user', 'details.voucher'])
                    ->whereDate('tanggal_pembelian', '>=', $tanggalMulai)
                    ->whereDate('tanggal_pembelian', '<=', $tanggalSelesai);

                if ($pemasokId) {
                    $q->where('pemasok_id', $pemasokId);
                }
                $dataLaporan = $q->latest('tanggal_pembelian')->get();
                $totalNominal = $dataLaporan->sum('total_pembelian');
                $totalKuantitas = $dataLaporan->reduce(fn ($carry, $item) => $carry + $item->details->sum('jumlah'), 0);
                break;

            case 'distribusi':
                $q = Distribusi::with(['cabang', 'pemohon', 'penyetujui', 'details.voucher'])
                    ->whereDate('tanggal_pengajuan', '>=', $tanggalMulai)
                    ->whereDate('tanggal_pengajuan', '<=', $tanggalSelesai);

                if ($cabangId && $cabangId !== 'pusat') {
                    $q->where('cabang_id', $cabangId);
                }
                $dataLaporan = $q->latest('tanggal_pengajuan')->get();
                $totalKuantitas = $dataLaporan->reduce(fn ($carry, $item) => $carry + $item->details->sum('jumlah_diminta'), 0);
                break;

            case 'stok':
                $stokPusatQuery = StokPusat::with('voucher.provider', 'voucher.jenisVoucher');
                $stokCabangQuery = StokCabang::with(['cabang', 'voucher.provider', 'voucher.jenisVoucher']);

                if ($isKaryawan) {
                    $stokPusat = collect();
                    $stokCabangs = $stokCabangQuery->where('cabang_id', $user->cabang_id)->get();
                } elseif ($isAdminPusat) {
                    $stokPusat = $stokPusatQuery->get();
                    $stokCabangs = collect();
                } else {
                    if ($cabangId === 'pusat') {
                        $stokPusat = $stokPusatQuery->get();
                        $stokCabangs = collect();
                    } elseif ($cabangId) {
                        $stokPusat = collect();
                        $stokCabangs = $stokCabangQuery->where('cabang_id', $cabangId)->get();
                    } else {
                        $stokPusat = $stokPusatQuery->get();
                        $stokCabangs = $stokCabangQuery->get();
                    }
                }

                $dataLaporan = [
                    'pusat' => $stokPusat,
                    'cabangs' => $stokCabangs,
                ];
                $totalKuantitas = $stokPusat->sum('stok') + $stokCabangs->sum('stok');
                break;
        }

        return [
            'jenisLaporan' => $jenisLaporan,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'cabangId' => $cabangId,
            'pemasokId' => $pemasokId,
            'cabangs' => $cabangs,
            'pemasoks' => $pemasoks,
            'dataLaporan' => $dataLaporan,
            'totalNominal' => $totalNominal,
            'totalKuantitas' => $totalKuantitas,
            'namaCabangFilter' => $namaCabangFilter,
        ];
    }
}
