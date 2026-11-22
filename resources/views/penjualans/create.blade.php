@extends('layouts.app')

@section('title', 'Catat Penjualan Baru | Wijaya Inventory')
@section('topbar_title', 'Form Input Penjualan Internal')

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
        padding: 10px 14px;
        border: none !important;
        border-right: 1px solid rgba(255, 255, 255, 0.12) !important;
    }
    .items-table thead th:last-child {
        border-right: none !important;
    }
    .items-table tbody td {
        padding: 10px 14px;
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
    .grand-total-box {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 8px;
        padding: 12px 18px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
</style>
@endpush

@section('content')
<div class="penjualan-create-wrapper">

    <!-- PAGE HEADER -->
    <x-page-header
        title="Catat Penjualan Internal"
        subtitle="Input transaksi penjualan voucher internal untuk otomatis memotong persediaan stok (Pusat / Cabang)."
        icon="bi-cart-plus-fill"
        category="Transaksi & Logistik"
    />

    <!-- FORM CARD -->
    <form method="POST" action="{{ route('penjualan.store') }}" id="penjualanCreateForm" novalidate>
        @csrf

        <x-card
            title="Informasi Transaksi Penjualan"
            subtitle="Pastikan lokasi stok dan produk voucher yang dipilih telah sesuai dengan fisik barang yang dikeluarkan."
            icon="bi-file-earmark-text-fill"
        >
            <div class="row g-3 g-md-4 mb-4">
                <!-- Tanggal Penjualan -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Tanggal & Waktu Transaksi <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted" style="border-color: #CBD5E1;"><i class="bi bi-calendar3"></i></span>
                        <input
                            type="datetime-local"
                            name="tanggal_penjualan"
                            class="form-control"
                            value="{{ date('Y-m-d\TH:i') }}"
                            required
                            style="border-color: #CBD5E1; font-size: 13px;"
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
                            value="{{ $isPusat ? 'Kantor Pusat (Stok Pusat)' : 'Cabang ' . $cabang->nama_cabang . ' (Stok Cabang)' }}"
                            readonly
                            style="border-color: #CBD5E1; font-size: 13px;"
                        >
                    </div>
                </div>

                <!-- Petugas Pencatat -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Petugas Pencatat
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted" style="border-color: #CBD5E1;"><i class="bi bi-person-badge"></i></span>
                        <input
                            type="text"
                            class="form-control bg-light fw-medium"
                            value="{{ $user->name }}"
                            readonly
                            style="border-color: #CBD5E1; font-size: 13px;"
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
                        placeholder="Contoh: Pembeli grosir counter A, penjualan event promo, keperluan operasional..."
                        value="{{ old('catatan') }}"
                        style="border-color: #CBD5E1; font-size: 13px;"
                    >
                </div>
            </div>

            <!-- TABEL DAFTAR ITEM VOUCHER -->
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-2 mb-2">
                <div>
                    <h6 class="fw-bold text-slate-900 mb-0">Rincian Item Voucher yang Dikeluarkan</h6>
                    <small class="text-muted">Pilih produk voucher, tentukan kuantitas unit, dan periksa harga jual satuan.</small>
                </div>
                <button type="button" class="btn-kelola-provider" onclick="addSaleRow()">
                    <i class="bi bi-plus-circle-fill me-1"></i>
                    <span>Tambah Baris Voucher</span>
                </button>
            </div>

            <div class="table-items-wrapper mb-3">
                <table class="table items-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="min-width: 280px;">Produk Voucher & Provider</th>
                            <th style="width: 140px;" class="text-center">Kuantitas (Unit)</th>
                            <th style="width: 180px;" class="text-end">Harga Jual (Rp)</th>
                            <th style="width: 180px;" class="text-end">Subtotal (Rp)</th>
                            <th style="width: 60px;" class="text-center">Aksi</th>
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

            <!-- TOTAL SUMMARY BOX -->
            <div class="grand-total-box mb-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-calculator text-primary fs-5"></i>
                    <span class="fw-bold text-slate-700">Total Nilai Penjualan:</span>
                </div>
                <div class="fs-5 fw-extrabold text-success" id="grandTotalDisplay">
                    Rp 0
                </div>
            </div>

            <!-- CARD FOOTER -->
            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                    <a href="{{ route('penjualan.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                    <button type="submit" form="penjualanCreateForm" class="btn-primary-gradient">
                        <i class="bi bi-check2-circle fs-6"></i>
                        <span>Simpan Transaksi Penjualan</span>
                    </button>
                </div>
            </x-slot:footer>
        </x-card>
    </form>

</div>
@endsection

@push('scripts')
<script>
    let rowIndex = 1;
    const voucherOptions = `@foreach($vouchers as $v)<option value="{{ $v->id }}" data-harga="{{ $v->harga_jual }}">{{ $v->nama_voucher }} ({{ $v->nama_provider }})</option>@endforeach`;

    $(document).ready(function () {
        initVoucherSelect2($('.voucher-select'));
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

        rows.forEach(r => {
            const qty = parseInt(r.querySelector('.qty-input').value) || 0;
            const price = parseInt(r.querySelector('.price-input').value) || 0;
            const subtotal = qty * price;
            r.querySelector('.subtotal-display').value = 'Rp ' + subtotal.toLocaleString('id-ID');
            grandTotal += subtotal;
        });

        document.getElementById('grandTotalDisplay').innerText = 'Rp ' + grandTotal.toLocaleString('id-ID');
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
        if (!this.dataset.confirmed) {
            e.preventDefault();
            const form = this;
            window.confirmAction({
                title: 'Simpan Transaksi Penjualan?',
                message: 'Stok voucher akan langsung dipotong otomatis sesuai kuantitas yang diinput.',
                icon: 'question',
                confirmText: '<i class="bi bi-check2-circle"></i> Ya, Simpan Transaksi',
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
