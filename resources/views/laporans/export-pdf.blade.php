<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Operasional Terpadu - {{ ucfirst($jenisLaporan) }}</title>
    <style>
        @page {
            margin: 12mm 15mm;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            color: #1E293B;
            line-height: 1.4;
        }
        .header-kop {
            text-align: center;
            border-bottom: 2px solid #172B4D;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .header-kop h1 {
            font-size: 16px;
            font-weight: bold;
            color: #172B4D;
            margin: 0 0 3px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header-kop h2 {
            font-size: 13px;
            font-weight: bold;
            color: #2563EB;
            margin: 0 0 4px 0;
            text-transform: uppercase;
        }
        .header-kop p {
            font-size: 9.5px;
            color: #64748B;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 12px;
            font-size: 10px;
        }
        .meta-table td {
            padding: 2px 4px;
        }
        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .report-table th {
            background-color: #172B4D;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            padding: 6px 8px;
            border: 1px solid #172B4D;
        }
        .report-table td {
            padding: 5px 8px;
            border: 1px solid #CBD5E1;
            font-size: 9.5px;
            vertical-align: middle;
        }
        .report-table tr:nth-child(even) td {
            background-color: #F8FAFC;
        }
        .report-table tfoot th {
            background-color: #F1F5F9;
            color: #0F172A;
            font-weight: bold;
            padding: 6px 8px;
            border: 1px solid #CBD5E1;
        }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .text-start { text-align: left; }
        .fw-bold { font-weight: bold; }
        .font-mono { font-family: monospace; }
        .signature-table {
            width: 100%;
            margin-top: 30px;
            page-break-inside: avoid;
        }
        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 10px;
        }
        .signature-space {
            height: 55px;
        }
    </style>
</head>
<body>

    <!-- KOP RESMI LAPORAN -->
    <div class="header-kop">
        <h1>WIJAYA INVENTORY</h1>
        @php
            $labelJenisPdf = match ($jenisLaporan) {
                'penjualan' => 'BARANG KELUAR',
                'pembelian' => 'BARANG MASUK',
                default => strtoupper($jenisLaporan),
            };
        @endphp
        <h2>LAPORAN OPERASIONAL TERPADU: {{ $labelJenisPdf }}</h2>
        <p>Sistem Informasi Manajemen Inventori  Distribusi Voucher Telekomunikasi</p>
    </div>

    <!-- METADATA LAPORAN -->
    <table class="meta-table">
        <tr>
            <td style="width: 15%;"><strong>Periode:</strong></td>
            <td style="width: 35%;">{{ date('d M Y', strtotime($tanggalMulai)) }} s/d {{ date('d M Y', strtotime($tanggalSelesai)) }}</td>
            <td style="width: 15%;"><strong>Waktu Cetak:</strong></td>
            <td style="width: 35%;">{{ now()->format('d M Y, H:i') }} WIB</td>
        </tr>
        <tr>
            <td><strong>Filter Lokasi:</strong></td>
            <td>{{ $namaCabangFilter }}</td>
            <td><strong>Petugas:</strong></td>
            <td>{{ auth()->user()?->name ?? 'Admin Sistem' }}</td>
        </tr>
    </table>

    <!-- KONTEN TABEL DATA -->
    @if($jenisLaporan === 'penjualan')
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 30px;" class="text-center">No.</th>
                    <th class="text-start">Kode Transaksi</th>
                    <th class="text-start">Waktu</th>
                    <th class="text-start">Lokasi / Cabang</th>
                    <th class="text-start">Kasir</th>
                    <th style="width: 70px;" class="text-center">Kuantitas</th>
                    <th style="width: 110px;" class="text-end">Total Nilai</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dataLaporan as $idx => $item)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="fw-bold font-mono">{{ $item->kode_penjualan }}</td>
                        <td>{{ $item->tanggal_penjualan ? $item->tanggal_penjualan->format('d/m/Y H:i') : '-' }}</td>
                        <td>{{ $item->tipe_penjualan === 'Pusat' ? 'Kantor Pusat' : ($item->cabang?->nama_cabang ?? 'Cabang') }}</td>
                        <td>{{ $item->kasir?->name ?? 'Kasir' }}</td>
                        <td class="text-center">{{ $item->details->sum('jumlah') }} Unit</td>
                        <td class="text-end fw-bold">Rp {{ number_format($item->total_penjualan, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 15px;">Tidak ada data transaksi yang ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" class="text-end">GRAND TOTAL BARANG KELUAR:</th>
                    <th class="text-center">{{ $totalKuantitas }} Unit</th>
                    <th class="text-end" style="color: #1D4ED8;">Rp {{ number_format($totalNominal, 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        </table>

    @elseif($jenisLaporan === 'pembelian')
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 30px;" class="text-center">No.</th>
                    <th class="text-start">Kode Barang Masuk</th>
                    <th class="text-start">Tanggal</th>
                    <th class="text-start">Pemasok / Supplier</th>
                    <th class="text-start">Petugas Input</th>
                    <th style="width: 70px;" class="text-center">Kuantitas</th>
                    <th style="width: 110px;" class="text-end">Total Tagihan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dataLaporan as $idx => $item)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="fw-bold font-mono">{{ $item->kode_pembelian }}</td>
                        <td>{{ $item->tanggal_pembelian ? $item->tanggal_pembelian->format('d/m/Y H:i') : '-' }}</td>
                        <td>{{ $item->pemasok?->nama ?? '-' }}</td>
                        <td>{{ $item->user?->name ?? 'Petugas' }}</td>
                        <td class="text-center">{{ $item->details->sum('jumlah') }} Unit</td>
                        <td class="text-end fw-bold">Rp {{ number_format($item->total_pembelian, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 15px;">Tidak ada data pengadaan yang ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" class="text-end">GRAND TOTAL BARANG MASUK:</th>
                    <th class="text-center">{{ $totalKuantitas }} Unit</th>
                    <th class="text-end" style="color: #1D4ED8;">Rp {{ number_format($totalNominal, 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        </table>

    @elseif($jenisLaporan === 'distribusi')
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 25px;" class="text-center">No.</th>
                    <th class="text-start">Kode Distribusi</th>
                    <th class="text-start">Tgl Pengajuan</th>
                    <th class="text-start">Cabang Tujuan</th>
                    <th class="text-start">Status Pengajuan</th>
                    <th class="text-start">Tgl Kirim</th>
                    <th class="text-start">Status Penerimaan</th>
                    <th style="width: 60px;" class="text-center">Qty Minta</th>
                    <th style="width: 60px;" class="text-center">Qty Terima</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dataLaporan as $idx => $item)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="fw-bold font-mono">{{ $item->kode_distribusi }}</td>
                        <td>{{ $item->tanggal_pengajuan ? $item->tanggal_pengajuan->format('d/m/Y') : '-' }}</td>
                        <td>{{ $item->cabang?->nama_cabang ?? '-' }}</td>
                        <td>{{ $item->status_pengajuan }}</td>
                        <td>{{ $item->tanggal_pengiriman ? $item->tanggal_pengiriman->format('d/m/Y') : '-' }}</td>
                        <td>{{ $item->status_penerimaan }}</td>
                        <td class="text-center">{{ $item->details->sum('jumlah_diminta') }}</td>
                        <td class="text-center fw-bold">{{ $item->details->sum('jumlah_diterima') ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 15px;">Tidak ada data distribusi yang ditemukan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    @elseif($jenisLaporan === 'stok')
        @if(count($dataLaporan['pusat']) > 0)
        <h4 style="margin: 0 0 6px 0; font-size: 11px; color: #172B4D;">1. Persediaan Gudang Pusat</h4>
        <table class="report-table" style="margin-bottom: 14px;">
            <thead>
                <tr>
                    <th style="width: 30px;" class="text-center">No.</th>
                    <th class="text-start">Nama Voucher</th>
                    <th class="text-start">Provider</th>
                    <th class="text-start">Kategori</th>
                    <th style="width: 100px;" class="text-center">Sisa Stok Pusat</th>
                </tr>
            </thead>
            <tbody>
                @foreach($dataLaporan['pusat'] as $idx => $sp)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="fw-bold">{{ $sp->voucher?->nama_voucher ?? '-' }}</td>
                        <td>{{ $sp->voucher?->nama_provider ?? '-' }}</td>
                        <td>{{ $sp->voucher?->jenisVoucher?->nama_jenis ?? '-' }}</td>
                        <td class="text-center fw-bold">{{ number_format($sp->stok) }} Unit</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        @if(count($dataLaporan['cabangs']) > 0)
        <h4 style="margin: 10px 0 6px 0; font-size: 11px; color: #172B4D;">{{ count($dataLaporan['pusat']) > 0 ? '2.' : '1.' }} Persediaan Masing-Masing Cabang</h4>
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 30px;" class="text-center">No.</th>
                    <th class="text-start">Cabang</th>
                    <th class="text-start">Nama Voucher</th>
                    <th class="text-start">Provider</th>
                    <th class="text-start">Kategori</th>
                    <th style="width: 100px;" class="text-center">Sisa Stok Cabang</th>
                </tr>
            </thead>
            <tbody>
                @foreach($dataLaporan['cabangs'] as $idx => $sc)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $sc->cabang?->nama_cabang ?? '-' }}</td>
                        <td class="fw-bold">{{ $sc->voucher?->nama_voucher ?? '-' }}</td>
                        <td>{{ $sc->voucher?->nama_provider ?? '-' }}</td>
                        <td>{{ $sc->voucher?->jenisVoucher?->nama_jenis ?? '-' }}</td>
                        <td class="text-center fw-bold">{{ number_format($sc->stok) }} Unit</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    @endif

    <!-- TANDA TANGAN DOKUMEN -->
    <table class="signature-table">
        <tr>
            <td>
                Mengetahui,<br>
                <strong>Penanggung Jawab Operasional</strong>
                <div class="signature-space"></div>
                ( ___________________________ )
            </td>
            <td>
                Dicetak Oleh,<br>
                <strong>{{ auth()->user()?->name ?? 'Admin Sistem' }}</strong>
                <div class="signature-space"></div>
                ( ___________________________ )
            </td>
        </tr>
    </table>

</body>
</html>
