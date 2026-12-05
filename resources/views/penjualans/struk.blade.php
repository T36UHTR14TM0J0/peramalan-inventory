<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Penjualan - {{ $penjualan->kode_penjualan }} | Wijaya Inventory</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Courier New', Courier, monospace;
            background: #E2E8F0;
            color: #111827;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 24px 12px;
        }

        /* Toolbar Pratinjau (Tidak Ikut Tercetak) */
        .print-toolbar {
            width: 100%;
            max-width: 420px;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 18px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }

        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-toolbar {
            border: 1px solid #CBD5E1;
            background: #F8FAFC;
            color: #1E293B;
            font-size: 12px;
            font-weight: 600;
            padding: 7px 12px;
            border-radius: 7px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .btn-toolbar:hover {
            background: #E2E8F0;
        }

        .btn-toolbar.active {
            background: #172B4D;
            color: #FFFFFF;
            border-color: #172B4D;
        }

        .btn-print-primary {
            background: #2563EB;
            color: #FFFFFF;
            border-color: #2563EB;
        }

        .btn-print-primary:hover {
            background: #1D4ED8;
            border-color: #1D4ED8;
        }

        /* Kertas Struk POS */
        .receipt-paper {
            width: 80mm;
            background: #FFFFFF;
            padding: 14px 12px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
            font-size: 12px;
            line-height: 1.4;
            color: #000000;
        }

        .receipt-paper.size-58 {
            width: 58mm;
            padding: 10px 8px;
            font-size: 10.5px;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .fw-bold { font-weight: 700; }

        .store-header {
            text-align: center;
            margin-bottom: 8px;
        }

        .store-name {
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .receipt-paper.size-58 .store-name {
            font-size: 13px;
        }

        .store-branch {
            font-size: 11.5px;
            font-weight: 700;
            margin-top: 2px;
        }

        .store-address {
            font-size: 10.5px;
            margin-top: 2px;
            word-break: break-word;
        }

        .divider {
            border: none;
            border-top: 1px dashed #000000;
            margin: 8px 0;
        }

        .divider-double {
            border: none;
            border-top: 2px dashed #000000;
            margin: 8px 0;
        }

        .meta-table,
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }

        .meta-table td {
            padding: 1.5px 0;
            vertical-align: top;
        }

        .meta-label {
            width: 34%;
            white-space: nowrap;
        }

        .meta-sep {
            width: 6%;
            text-align: center;
        }

        .meta-val {
            width: 60%;
            word-break: break-word;
        }

        .items-header {
            display: flex;
            justify-content: space-between;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .item-row {
            margin-bottom: 6px;
        }

        .item-row:last-child {
            margin-bottom: 0;
        }

        .item-name {
            font-weight: 700;
            word-break: break-word;
        }

        .item-calc {
            display: flex;
            justify-content: space-between;
            padding-left: 6px;
        }

        .summary-table td {
            padding: 2px 0;
        }

        .grand-total-row td {
            font-size: 14px;
            font-weight: 700;
            padding-top: 4px;
            padding-bottom: 4px;
        }

        .receipt-paper.size-58 .grand-total-row td {
            font-size: 12.5px;
        }

        .notes-box {
            font-size: 10.5px;
            margin-top: 4px;
            word-break: break-word;
        }

        .receipt-footer {
            text-align: center;
            margin-top: 8px;
            font-size: 10.5px;
        }

        .receipt-footer .thanks {
            font-weight: 700;
            margin-bottom: 3px;
        }

        .print-time {
            margin-top: 6px;
            font-size: 9.5px;
        }

        @page {
            margin: 0;
        }

        @media print {
            body {
                background: #FFFFFF;
                padding: 0;
                margin: 0;
                display: block;
            }

            .print-toolbar {
                display: none !important;
            }

            .receipt-paper {
                box-shadow: none;
                margin: 0;
                width: 80mm;
            }

            .receipt-paper.size-58 {
                width: 58mm;
            }
        }
    </style>
</head>
<body>

    <!-- TOOLBAR AKSI (NON-PRINT) -->
    @if(session('success'))
        <div class="print-toolbar" style="background: #ECFDF5; border-color: #A7F3D0; color: #065F46; font-size: 12.5px; font-weight: 600;">
            <span><i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}</span>
        </div>
    @endif

    <div class="print-toolbar">
        <div class="toolbar-group">
            <a href="{{ route('penjualan.index') }}" class="btn-toolbar" title="Kembali ke Riwayat Penjualan">
                <i class="bi bi-list-ul"></i>
                <span>Riwayat</span>
            </a>
            <a href="{{ route('penjualan.show', $penjualan->id) }}" class="btn-toolbar" title="Lihat Detail Penjualan">
                <i class="bi bi-eye"></i>
                <span>Detail</span>
            </a>
            <button type="button" class="btn-toolbar active" id="btnSize80" onclick="setPaperSize('80')">80mm</button>
            <button type="button" class="btn-toolbar" id="btnSize58" onclick="setPaperSize('58')">58mm</button>
        </div>

        <button type="button" class="btn-toolbar btn-print-primary" onclick="window.print()">
            <i class="bi bi-printer-fill"></i>
            <span>Cetak Struk</span>
        </button>
    </div>

    <!-- STRUK POINT OF SALE -->
    <div class="receipt-paper" id="receiptPaper">
        <!-- HEADER TOKO / OUTLET -->
        <div class="store-header">
            <div class="store-name">WIJAYA INVENTORY</div>
            <div class="store-branch">
                @if($penjualan->tipe_penjualan === 'Pusat')
                    Kantor Pusat
                @else
                    Cabang {{ $penjualan->cabang?->nama_cabang ?? '-' }}
                @endif
            </div>
            @if($penjualan->tipe_penjualan !== 'Pusat' && $penjualan->cabang)
                @if($penjualan->cabang->alamat_lengkap && $penjualan->cabang->alamat_lengkap !== '-')
                    <div class="store-address">{{ $penjualan->cabang->alamat_lengkap }}</div>
                @endif
                @if($penjualan->cabang->no_telepon)
                    <div class="store-address">Telp: {{ $penjualan->cabang->no_telepon }}</div>
                @endif
            @else
                <div class="store-address">Gudang &amp; Distribusi Pusat</div>
            @endif
        </div>

        <hr class="divider-double">

        <!-- METADATA TRANSAKSI -->
        <table class="meta-table">
            <tr>
                <td class="meta-label">No. Struk</td>
                <td class="meta-sep">:</td>
                <td class="meta-val fw-bold">{{ $penjualan->kode_penjualan }}</td>
            </tr>
            <tr>
                <td class="meta-label">Tanggal</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $penjualan->tanggal_penjualan->format('d/m/Y H:i') }} WIB</td>
            </tr>
            <tr>
                <td class="meta-label">Kasir</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $penjualan->kasir?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Pembayaran</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $penjualan->metode_pembayaran ?? 'Tunai' }}</td>
            </tr>
        </table>

        <hr class="divider">

        <!-- DAFTAR ITEM -->
        <div class="items-header">
            <span>ITEM</span>
            <span>SUBTOTAL</span>
        </div>

        <div class="items-list">
            @foreach($penjualan->details as $item)
                <div class="item-row">
                    <div class="item-name">
                        {{ $item->voucher?->nama_voucher ?? 'Voucher' }}
                        @if($item->voucher?->nama_provider)
                            ({{ $item->voucher->nama_provider }})
                        @endif
                    </div>
                    <div class="item-calc">
                        <span>{{ number_format($item->jumlah, 0, ',', '.') }} x Rp {{ number_format($item->harga_jual, 0, ',', '.') }}</span>
                        <span class="fw-bold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <hr class="divider">

        <!-- RINGKASAN TOTAL -->
        @php
            $bayarNominal = $penjualan->jumlah_bayar > 0 ? $penjualan->jumlah_bayar : $penjualan->total_penjualan;
            $kembalianNominal = $penjualan->jumlah_bayar > 0 ? $penjualan->kembalian : 0;
        @endphp
        <table class="summary-table">
            <tr>
                <td>Total Item</td>
                <td class="text-right">{{ $penjualan->details->count() }} Jenis ({{ number_format($penjualan->details->sum('jumlah'), 0, ',', '.') }} Unit)</td>
            </tr>
            <tr class="grand-total-row">
                <td>TOTAL</td>
                <td class="text-right">Rp {{ number_format($penjualan->total_penjualan, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>{{ $penjualan->metode_pembayaran ?? 'Tunai' }}</td>
                <td class="text-right">Rp {{ number_format($bayarNominal, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td class="fw-bold">KEMBALIAN</td>
                <td class="text-right fw-bold">Rp {{ number_format($kembalianNominal, 0, ',', '.') }}</td>
            </tr>
        </table>

        @if($penjualan->catatan)
            <hr class="divider">
            <div class="notes-box">
                <span class="fw-bold">Catatan:</span> {{ $penjualan->catatan }}
            </div>
        @endif

        <hr class="divider-double">

        <!-- FOOTER POS -->
        <div class="receipt-footer">
            <div class="thanks">TERIMA KASIH</div>
            <div>Struk ini merupakan bukti transaksi resmi.</div>
            <div>Barang yang sudah dibeli tidak dapat ditukar/dikembalikan.</div>
            <div class="print-time">Dicetak: {{ now()->format('d/m/Y H:i:s') }} WIB</div>
        </div>
    </div>

    <script>
        function setPaperSize(size) {
            const paper = document.getElementById('receiptPaper');
            const btn80 = document.getElementById('btnSize80');
            const btn58 = document.getElementById('btnSize58');

            if (size === '58') {
                paper.classList.add('size-58');
                btn58.classList.add('active');
                btn80.classList.remove('active');
            } else {
                paper.classList.remove('size-58');
                btn80.classList.add('active');
                btn58.classList.remove('active');
            }
        }
    </script>
</body>
</html>
