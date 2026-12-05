@extends('layouts.app')

@section('title', 'Kasir Penjualan POS | Wijaya Inventory')
@section('topbar_title', 'Kasir Penjualan (Point of Sale)')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .select2-container--default .select2-selection--single {
        height: 38px !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        background-color: #FFFFFF !important;
        display: flex;
        align-items: center;
        padding: 0 12px !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #1E293B !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        line-height: 36px !important;
        padding-left: 0 !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
        right: 8px !important;
    }
    .select2-container--default.select2-container--open .select2-selection--single,
    .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #3B82F6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15) !important;
        outline: none;
    }

    .table-items-wrapper {
        border: 1px solid #E2E8F0;
        border-radius: 8px;
        overflow: hidden;
    }
    .items-table thead th {
        background: #172B4D !important;
        color: #FFFFFF !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 10px 12px;
        border: none !important;
        border-right: 1px solid rgba(255, 255, 255, 0.12) !important;
    }
    .items-table thead th:last-child {
        border-right: none !important;
    }
    .items-table tbody td {
        padding: 10px 12px;
        font-size: 12px;
        vertical-align: middle;
        border-bottom: 1px solid #EDF2F7;
    }
    .items-table tbody tr:last-child td {
        border-bottom: none;
    }
    .btn-remove-row {
        width: 32px;
        height: 32px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #FFF1F2;
        color: #E11D48;
        border: 1px solid #FECDD3;
        transition: all 0.15s ease;
        cursor: pointer;
    }
    .btn-remove-row:hover {
        background: #E11D48;
        color: #FFFFFF;
        border-color: #E11D48;
        transform: translateY(-1px);
    }

    /* POS Cashier Panel */
    .pos-payment-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        overflow: hidden;
        position: sticky;
        top: 84px;
    }
    .pos-total-display {
        background: linear-gradient(135deg, #0F172A 0%, #1E3A8A 100%);
        color: #FFFFFF;
        padding: 18px 20px;
    }
    .pos-total-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        color: #93C5FD;
        font-weight: 700;
    }
    .pos-total-amount {
        font-size: 28px;
        font-weight: 800;
        letter-spacing: -0.5px;
        line-height: 1.2;
        margin-top: 4px;
    }
    .pos-total-meta {
        font-size: 11.5px;
        color: #CBD5E1;
        margin-top: 6px;
        display: flex;
        justify-content: space-between;
    }
    .pos-payment-body {
        padding: 18px 20px;
    }
    .pos-quick-cash {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 6px;
        margin-top: 8px;
    }
    .btn-quick-cash {
        border: 1px solid #CBD5E1;
        background: #F8FAFC;
        color: #1E293B;
        font-size: 11.5px;
        font-weight: 700;
        padding: 6px 8px;
        border-radius: 7px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-quick-cash:hover {
        background: #EFF6FF;
        border-color: #3B82F6;
        color: #1D4ED8;
    }
    .btn-quick-cash.pas {
        background: #ECFDF5;
        border-color: #A7F3D0;
        color: #059669;
    }
    .btn-quick-cash.pas:hover {
        background: #059669;
        color: #FFFFFF;
        border-color: #059669;
    }
    .pos-change-box {
        border-radius: 10px;
        padding: 12px 14px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border: 1px solid #A7F3D0;
        background: #ECFDF5;
        color: #065F46;
        transition: all 0.2s ease;
    }
    .pos-change-box.kurang {
        border-color: #FECDD3;
        background: #FFF1F2;
        color: #9F1239;
    }
    .pos-change-label {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .pos-change-value {
        font-size: 20px;
        font-weight: 800;
    }
</style>
@endpush

@section('content')
<div class="penjualan-create-wrapper">

    <!-- PAGE HEADER -->
    <x-page-header
        title="Kasir Penjualan (Point of Sale)"
        subtitle="Input transaksi penjualan voucher lengkap dengan perhitungan bayar, kembalian, dan cetak struk otomatis."
        icon="bi-cart-plus-fill"
        category="Transaksi & Logistik"
    >
        <a href="{{ route('penjualan.index') }}" class="btn-danger-gradient">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Riwayat</span>
        </a>
    </x-page-header>

    <!-- FORM POS -->
    <form method="POST" action="{{ route('penjualan.store') }}" id="penjualanCreateForm" novalidate>
        @csrf

        <div class="row g-3 g-lg-4 align-items-start">
            <!-- KOLOM KIRI: INFORMASI & KERANJANG ITEM -->
            <div class="col-lg-8">
                <x-card
                    title="Keranjang Belanja Voucher"
                    subtitle="Pilih produk voucher, tentukan kuantitas, dan periksa harga jual satuan."
                    icon="bi-basket2-fill"
                >
                    <div class="row g-3 mb-4">
                        <!-- Tanggal Penjualan -->
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-slate-800 small mb-1">
                                Tanggal &amp; Waktu <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted" style="border-color: #CBD5E1;"><i class="bi bi-calendar3"></i></span>
                                <input
                                    type="datetime-local"
                                    name="tanggal_penjualan"
                                    class="form-control"
                                    value="{{ old('tanggal_penjualan', date('Y-m-d\TH:i')) }}"
                                    required
                                    style="border-color: #CBD5E1; font-size: 12.5px;"
                                >
                            </div>
                        </div>

                        <!-- Lokasi Pencatatan -->
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-slate-800 small mb-1">
                                Lokasi Pengeluaran Stok
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted" style="border-color: #CBD5E1;"><i class="bi {{ $isPusat ? 'bi-building' : 'bi-shop' }}"></i></span>
                                <input
                                    type="text"
                                    class="form-control bg-light fw-bold text-primary"
                                    value="{{ $isPusat ? 'Kantor Pusat' : 'Cabang ' . $cabang->nama_cabang }}"
                                    readonly
                                    style="border-color: #CBD5E1; font-size: 12.5px;"
                                >
                            </div>
                        </div>

                        <!-- Kasir -->
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-slate-800 small mb-1">
                                Kasir / Petugas
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted" style="border-color: #CBD5E1;"><i class="bi bi-person-badge"></i></span>
                                <input
                                    type="text"
                                    class="form-control bg-light fw-medium"
                                    value="{{ $user->name }}"
                                    readonly
                                    style="border-color: #CBD5E1; font-size: 12.5px;"
                                >
                            </div>
                        </div>

                        <!-- Catatan Penjualan -->
                        <div class="col-12">
                            <label class="form-label fw-semibold text-slate-800 small mb-1">
                                Catatan Transaksi (Opsional)
                            </label>
                            <input
                                type="text"
                                name="catatan"
                                class="form-control"
                                placeholder="Contoh: Pembeli counter, promo paket data, atau catatan kasir..."
                                value="{{ old('catatan') }}"
                                style="border-color: #CBD5E1; font-size: 12.5px;"
                            >
                        </div>
                    </div>

                    <!-- TABEL DAFTAR ITEM VOUCHER -->
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-2 mb-2">
                        <div>
                            <h6 class="fw-bold text-slate-900 mb-0">Daftar Item Voucher</h6>
                            <small class="text-muted">Tambahkan satu atau beberapa produk voucher yang dibeli pelanggan.</small>
                        </div>
                        <button type="button" class="btn-kelola-provider" onclick="addSaleRow()">
                            <i class="bi bi-plus-circle-fill me-1"></i>
                            <span>Tambah Baris Voucher</span>
                        </button>
                    </div>

                    <div class="table-items-wrapper">
                        <table class="table items-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="min-width: 230px;">Produk Voucher &amp; Provider</th>
                                    <th style="width: 100px;" class="text-center">Qty</th>
                                    <th style="width: 150px;" class="text-end">Harga (Rp)</th>
                                    <th style="width: 150px;" class="text-end">Subtotal (Rp)</th>
                                    <th style="width: 55px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="saleItemsBody">
                                <tr class="sale-row">
                                    <td>
                                        <select name="items[0][voucher_id]" class="form-select voucher-select" required onchange="setHargaJual(this, 0)">
                                            <option value="">-- Pilih Voucher --</option>
                                            @foreach($vouchers as $v)
                                                <option value="{{ $v->id }}" data-harga="{{ $v->harga_jual }}">
                                                    {{ $v->nama_voucher }} ({{ $v->nama_provider }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input
                                            type="number"
                                            name="items[0][jumlah]"
                                            class="form-control text-center fw-bold qty-input"
                                            value="1"
                                            min="1"
                                            required
                                            oninput="calcSubtotal(0)"
                                            style="height: 38px; border-color: #CBD5E1; font-size: 13px;"
                                        >
                                    </td>
                                    <td>
                                        <input
                                            type="number"
                                            name="items[0][harga_jual]"
                                            class="form-control text-end fw-semibold price-input"
                                            value="0"
                                            min="0"
                                            required
                                            oninput="calcSubtotal(0)"
                                            style="height: 38px; border-color: #CBD5E1; font-size: 13px;"
                                        >
                                    </td>
                                    <td>
                                        <input
                                            type="text"
                                            class="form-control subtotal-display bg-light text-end fw-bold text-slate-800"
                                            readonly
                                            value="Rp 0"
                                            style="height: 38px; border-color: #CBD5E1; font-size: 13px;"
                                        >
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn-remove-row" onclick="removeRow(this)" title="Hapus baris">
                                            <i class="bi bi-trash3-fill"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>

            <!-- KOLOM KANAN: LAYAR PEMBAYARAN KASIR ALA ALFAMART -->
            <div class="col-lg-4">
                <div class="pos-payment-card">
                    <div class="pos-total-display">
                        <div class="pos-total-label">Total Belanja</div>
                        <div class="pos-total-amount" id="grandTotalDisplay">Rp 0</div>
                        <div class="pos-total-meta">
                            <span id="totalJenisText">0 Jenis Produk</span>
                            <span id="totalUnitText">0 Unit</span>
                        </div>
                    </div>

                    <div class="pos-payment-body">
                        <!-- Metode Pembayaran -->
                        <div class="mb-3">
                            <label class="form-label fw-bold text-slate-800 small mb-1">
                                Metode Pembayaran
                            </label>
                            <select name="metode_pembayaran" id="metodePembayaran" class="form-select fw-semibold" style="border-color: #CBD5E1; font-size: 13px; height: 38px;" onchange="handleMetodeChange()">
                                <option value="Tunai" {{ old('metode_pembayaran', 'Tunai') === 'Tunai' ? 'selected' : '' }}>Tunai (Cash)</option>
                                <option value="QRIS" {{ old('metode_pembayaran') === 'QRIS' ? 'selected' : '' }}>QRIS</option>
                                <option value="Transfer Bank" {{ old('metode_pembayaran') === 'Transfer Bank' ? 'selected' : '' }}>Transfer Bank</option>
                                <option value="Debit" {{ old('metode_pembayaran') === 'Debit' ? 'selected' : '' }}>Kartu Debit</option>
                            </select>
                        </div>

                        <!-- Input Uang Bayar -->
                        <div class="mb-3">
                            <label for="jumlahBayarInput" class="form-label fw-bold text-slate-800 small mb-1">
                                Uang Diterima / Bayar <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold text-slate-700" style="border-color: #CBD5E1;">Rp</span>
                                <input
                                    type="number"
                                    name="jumlah_bayar"
                                    id="jumlahBayarInput"
                                    class="form-control text-end fw-extrabold fs-5 text-primary"
                                    value="{{ old('jumlah_bayar', 0) }}"
                                    min="0"
                                    required
                                    oninput="calcKembalian()"
                                    style="border-color: #CBD5E1; height: 44px;"
                                >
                            </div>

                            <!-- Tombol Pecahan Uang Cepat -->
                            <div class="pos-quick-cash" id="quickCashButtons">
                                <button type="button" class="btn-quick-cash pas" onclick="setBayarPas()">Uang Pas</button>
                                <button type="button" class="btn-quick-cash" onclick="setNominalBayar(10000)">10.000</button>
                                <button type="button" class="btn-quick-cash" onclick="setNominalBayar(20000)">20.000</button>
                                <button type="button" class="btn-quick-cash" onclick="setNominalBayar(50000)">50.000</button>
                                <button type="button" class="btn-quick-cash" onclick="setNominalBayar(100000)">100.000</button>
                                <button type="button" class="btn-quick-cash" onclick="setNominalBayar(200000)">200.000</button>
                            </div>
                        </div>

                        <!-- Kotak Kembalian -->
                        <div class="pos-change-box mb-3" id="kembalianBox">
                            <span class="pos-change-label" id="kembalianLabel">Kembalian</span>
                            <span class="pos-change-value" id="kembalianDisplay">Rp 0</span>
                        </div>

                        <!-- Tombol Simpan & Cetak Struk -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn-primary-gradient justify-content-center py-2 fs-6" id="btnSubmitPos">
                                <i class="bi bi-printer-fill"></i>
                                <span>Simpan &amp; Cetak Struk</span>
                            </button>
                            <a href="{{ route('penjualan.index') }}" class="btn btn-outline-secondary fw-semibold" style="font-size: 12.5px; border-radius: 8px;">
                                Batal / Kembali
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

</div>
@endsection

@push('scripts')
<script>
    let rowIndex = 1;
    let currentGrandTotal = 0;
    const voucherOptions = `@foreach($vouchers as $v)<option value="{{ $v->id }}" data-harga="{{ $v->harga_jual }}">{{ $v->nama_voucher }} ({{ $v->nama_provider }})</option>@endforeach`;

    $(document).ready(function () {
        initVoucherSelect2($('.voucher-select'));
        calcSubtotal(0);
    });

    function initVoucherSelect2(elem) {
        elem.select2({
            placeholder: '-- Pilih Voucher --',
            width: '100%'
        });
    }

    function addSaleRow() {
        const tbody = document.getElementById('saleItemsBody');
        const tr = document.createElement('tr');
        tr.className = 'sale-row';
        tr.innerHTML = `
            <td>
                <select name="items[${rowIndex}][voucher_id]" class="form-select voucher-select" required onchange="setHargaJual(this, ${rowIndex})">
                    <option value="">-- Pilih Voucher --</option>
                    ${voucherOptions}
                </select>
            </td>
            <td>
                <input
                    type="number"
                    name="items[${rowIndex}][jumlah]"
                    class="form-control text-center fw-bold qty-input"
                    value="1"
                    min="1"
                    required
                    oninput="calcSubtotal(${rowIndex})"
                    style="height: 38px; border-color: #CBD5E1; font-size: 13px;"
                >
            </td>
            <td>
                <input
                    type="number"
                    name="items[${rowIndex}][harga_jual]"
                    class="form-control text-end fw-semibold price-input"
                    value="0"
                    min="0"
                    required
                    oninput="calcSubtotal(${rowIndex})"
                    style="height: 38px; border-color: #CBD5E1; font-size: 13px;"
                >
            </td>
            <td>
                <input
                    type="text"
                    class="form-control subtotal-display bg-light text-end fw-bold text-slate-800"
                    readonly
                    value="Rp 0"
                    style="height: 38px; border-color: #CBD5E1; font-size: 13px;"
                >
            </td>
            <td class="text-center">
                <button type="button" class="btn-remove-row" onclick="removeRow(this)" title="Hapus baris">
                    <i class="bi bi-trash3-fill"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
        initVoucherSelect2($(tr).find('.voucher-select'));
        rowIndex++;
    }

    function setHargaJual(select, idx) {
        const option = select.options[select.selectedIndex];
        const harga = option ? (option.getAttribute('data-harga') || 0) : 0;
        const row = select.closest('tr');
        row.querySelector('.price-input').value = harga;
        calcSubtotal(idx, row);
    }

    function calcSubtotal(idx, rowElement = null) {
        const rows = document.querySelectorAll('.sale-row');
        let grandTotal = 0;
        let totalUnit = 0;
        let jenisCount = 0;

        rows.forEach(r => {
            const qty = parseInt(r.querySelector('.qty-input').value) || 0;
            const price = parseInt(r.querySelector('.price-input').value) || 0;
            const voucherVal = r.querySelector('.voucher-select').value;
            const subtotal = qty * price;
            r.querySelector('.subtotal-display').value = 'Rp ' + subtotal.toLocaleString('id-ID');
            grandTotal += subtotal;
            if (voucherVal) {
                jenisCount++;
                totalUnit += qty;
            }
        });

        currentGrandTotal = grandTotal;
        document.getElementById('grandTotalDisplay').innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');
        document.getElementById('totalJenisText').innerText = jenisCount + ' Jenis Produk';
        document.getElementById('totalUnitText').innerText = totalUnit.toLocaleString('id-ID') + ' Unit';

        // Jika metode non-tunai, uang bayar otomatis menyesuaikan total belanja
        const metode = document.getElementById('metodePembayaran').value;
        if (metode !== 'Tunai') {
            document.getElementById('jumlahBayarInput').value = grandTotal;
        }

        calcKembalian();
    }

    function handleMetodeChange() {
        const metode = document.getElementById('metodePembayaran').value;
        const bayarInput = document.getElementById('jumlahBayarInput');
        if (metode !== 'Tunai') {
            bayarInput.value = currentGrandTotal;
        }
        calcKembalian();
    }

    function setBayarPas() {
        document.getElementById('jumlahBayarInput').value = currentGrandTotal;
        calcKembalian();
    }

    function setNominalBayar(nominal) {
        document.getElementById('jumlahBayarInput').value = nominal;
        calcKembalian();
    }

    function calcKembalian() {
        const bayar = parseInt(document.getElementById('jumlahBayarInput').value) || 0;
        const selisih = bayar - currentGrandTotal;
        const box = document.getElementById('kembalianBox');
        const label = document.getElementById('kembalianLabel');
        const display = document.getElementById('kembalianDisplay');

        if (selisih < 0) {
            box.classList.add('kurang');
            label.innerText = 'Kurang Bayar';
            display.innerText = 'Rp ' + Math.abs(selisih).toLocaleString('id-ID');
        } else {
            box.classList.remove('kurang');
            label.innerText = 'Kembalian';
            display.innerText = 'Rp ' + selisih.toLocaleString('id-ID');
        }
    }

    function removeRow(btn) {
        const tbody = document.getElementById('saleItemsBody');
        if (tbody.querySelectorAll('.sale-row').length > 1) {
            btn.closest('tr').remove();
            calcSubtotal(0);
        } else {
            window.showAlert('Minimal harus menyisakan satu baris item penjualan.', 'Peringatan Transaksi', 'warning');
        }
    }

    document.getElementById('penjualanCreateForm')?.addEventListener('submit', function (e) {
        if (!this.checkValidity()) {
            return;
        }

        const bayar = parseInt(document.getElementById('jumlahBayarInput').value) || 0;
        if (bayar < currentGrandTotal) {
            e.preventDefault();
            const kurang = currentGrandTotal - bayar;
            window.showAlert(
                'Nominal uang bayar masih kurang sebesar Rp ' + kurang.toLocaleString('id-ID') + '. Silakan lengkapi pembayaran terlebih dahulu.',
                'Pembayaran Kurang',
                'warning'
            );
            return;
        }

        if (!this.dataset.confirmed) {
            e.preventDefault();
            const form = this;
            const kembalian = bayar - currentGrandTotal;
            window.confirmAction({
                title: 'Simpan & Cetak Struk?',
                message: 'Total: Rp ' + currentGrandTotal.toLocaleString('id-ID') + ' | Bayar: Rp ' + bayar.toLocaleString('id-ID') + ' | Kembalian: Rp ' + kembalian.toLocaleString('id-ID') + '. Stok voucher akan langsung terpotong.',
                icon: 'question',
                confirmText: '<i class="bi bi-printer-fill"></i> Ya, Simpan & Tampilkan Struk',
                cancelText: 'Periksa Lagi',
                isSuccess: true,
                onConfirm: function () {
                    form.dataset.confirmed = 'true';
                    form.submit();
                }
            });
        }
    });
</script>
@endpush
