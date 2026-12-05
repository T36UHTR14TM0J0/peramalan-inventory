@extends('layouts.app')

@section('title', 'Input Pembelian Restock | Wijaya Inventory')
@section('topbar_title', 'Form Pengadaan Restock Pusat')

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
<div class="pembelian-create-wrapper">

    <!-- PAGE HEADER -->
    <x-page-header
        title="Input Pembelian Restock Baru"
        subtitle="Catat faktur pengadaan voucher dari supplier resmi untuk menambah kuantitas stok persediaan gudang pusat otomatis."
        icon="bi-bag-plus-fill"
        category="Pengadaan & Inventori"
    />

    <!-- FORM CARD -->
    <form method="POST" action="{{ route('pembelian.store') }}" id="pembelianCreateForm" enctype="multipart/form-data" novalidate>
        @csrf

        <x-card
            title="Informasi Faktur Pengadaan"
            subtitle="Pilih mitra supplier dan tanggal faktur pembelian dengan teliti."
            icon="bi-file-earmark-text-fill"
        >
            <div class="row g-3 g-md-4 mb-4">
                <!-- Pemasok -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Pemasok / Supplier <span class="text-danger">*</span>
                    </label>
                    <select name="pemasok_id" id="pemasokSelect" class="form-select @error('pemasok_id') is-invalid @enderror" required>
                        <option value="">-- Pilih Pemasok --</option>
                        @foreach($pemasoks as $p)
                            <option value="{{ $p->id }}" {{ old('pemasok_id') == $p->id ? 'selected' : '' }}>
                                {{ $p->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('pemasok_id')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Tanggal Pembelian -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Tanggal Faktur Pembelian <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted" style="border-color: #CBD5E1;"><i class="bi bi-calendar3"></i></span>
                        <input
                            type="date"
                            name="tanggal_pembelian"
                            class="form-control"
                            value="{{ old('tanggal_pembelian', date('Y-m-d')) }}"
                            required
                            style="border-color: #CBD5E1; font-size: 13px;"
                        >
                    </div>
                </div>

                <!-- Upload Bukti Struk -->
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Upload Bukti Faktur / Struk (Opsional)
                    </label>
                    <input
                        type="file"
                        name="bukti_struk"
                        class="form-control"
                        accept="image/*,.pdf"
                        style="border-color: #CBD5E1; font-size: 12.5px;"
                    >
                    <small class="text-muted" style="font-size: 11px;">Format: JPG, PNG, atau PDF (maks 4 MB)</small>
                </div>

                <!-- Catatan Pembelian -->
                <div class="col-12">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Catatan Transaksi (Opsional)
                    </label>
                    <input
                        type="text"
                        name="catatan"
                        class="form-control"
                        placeholder="Contoh: Pembelian invoice #PO-1029, restock berkala kuartal II, bonus kuota provider..."
                        value="{{ old('catatan') }}"
                        style="border-color: #CBD5E1; font-size: 13px;"
                    >
                </div>
            </div>

            <!-- TABEL DAFTAR ITEM VOUCHER -->
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-2 mb-2">
                <div>
                    <h6 class="fw-bold text-slate-900 mb-0">Rincian Item Voucher yang Dibeli</h6>
                    <small class="text-muted">Pilih produk voucher, kuantitas unit restock, dan harga beli satuan (otomatis memperbarui harga modal master voucher).</small>
                </div>
                <button type="button" class="btn-kelola-provider" onclick="addItemRow()">
                    <i class="bi bi-plus-circle-fill me-1"></i>
                    <span>Tambah Baris Voucher</span>
                </button>
            </div>

            <div class="table-items-wrapper mb-3">
                <table class="table items-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="min-width: 280px;">Produk Voucher & Provider</th>
                            <th style="width: 150px;" class="text-center">Kuantitas Masuk (Unit)</th>
                            <th style="width: 180px;" class="text-end">Harga Beli Satuan (Rp)</th>
                            <th style="width: 180px;" class="text-end">Subtotal (Rp)</th>
                            <th style="width: 60px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        <tr class="item-row">
                            <td>
                                <select name="items[0][voucher_id]" class="form-select voucher-select" required onchange="setHargaModal(this, 0)">
                                    <option value="">-- Pilih Voucher --</option>
                                    @foreach($vouchers as $v)
                                        <option value="{{ $v->id }}" data-modal="{{ $v->harga_modal }}" {{ old('items.0.voucher_id', request('voucher_id')) == $v->id ? 'selected' : '' }}>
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
                                    value="{{ old('items.0.jumlah', request('jumlah', 10)) }}"
                                    min="1"
                                    required
                                    oninput="calcSubtotal(0)"
                                    style="height: 38px; border-color: #CBD5E1; font-size: 13px;"
                                >
                            </td>
                            <td>
                                <input
                                    type="number"
                                    name="items[0][harga_beli]"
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
                    <i class="bi bi-cash-stack text-primary fs-5"></i>
                    <span class="fw-bold text-slate-700">Grand Total Tagihan Pengadaan:</span>
                </div>
                <div class="fs-5 fw-extrabold text-primary" id="grandTotalDisplay">
                    Rp 0
                </div>
            </div>

            <!-- CARD FOOTER -->
            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                    <a href="{{ route('pembelian.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                    <button type="submit" form="pembelianCreateForm" class="btn-primary-gradient">
                        <i class="bi bi-check2-circle fs-6"></i>
                        <span>Simpan Transaksi Pembelian</span>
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
    const voucherOptions = `@foreach($vouchers as $v)<option value="{{ $v->id }}" data-modal="{{ $v->harga_modal }}">{{ $v->nama_voucher }} ({{ $v->nama_provider }})</option>@endforeach`;

    $(document).ready(function () {
        if ($('#pemasokSelect').length) {
            $('#pemasokSelect').select2({
                placeholder: '-- Pilih Pemasok --',
                width: '100%'
            });
        }

        initVoucherSelect2($('.voucher-select'));

        // Set harga modal awal untuk baris pertama jika sudah ada value
        const firstSel = document.querySelector('.voucher-select');
        if (firstSel && firstSel.value) {
            setHargaModal(firstSel, 0);
        }
    });

    function initVoucherSelect2(elem) {
        elem.select2({
            placeholder: '-- Pilih Voucher --',
            width: '100%'
        });
    }

    function addItemRow() {
        const tbody = document.getElementById('itemsBody');
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.innerHTML = `
            <td>
                <select name="items[${rowIndex}][voucher_id]" class="form-select voucher-select" required onchange="setHargaModal(this, ${rowIndex})">
                    <option value="">-- Pilih Voucher --</option>
                    ${voucherOptions}
                </select>
            </td>
            <td>
                <input
                    type="number"
                    name="items[${rowIndex}][jumlah]"
                    class="form-control text-center fw-bold qty-input"
                    value="10"
                    min="1"
                    required
                    oninput="calcSubtotal(${rowIndex})"
                    style="height: 38px; border-color: #CBD5E1; font-size: 13px;"
                >
            </td>
            <td>
                <input
                    type="number"
                    name="items[${rowIndex}][harga_beli]"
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

    function setHargaModal(select, idx) {
        const option = select.options[select.selectedIndex];
        const modal = option ? (option.getAttribute('data-modal') || 0) : 0;
        const row = select.closest('tr');
        row.querySelector('.price-input').value = modal;
        calcSubtotal(idx, row);
    }

    function calcSubtotal(idx, rowElement = null) {
        const rows = document.querySelectorAll('.item-row');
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
        const tbody = document.getElementById('itemsBody');
        if (tbody.querySelectorAll('.item-row').length > 1) {
            btn.closest('tr').remove();
            calcSubtotal(0);
        } else {
            window.showAlert('Minimal harus menyisakan satu baris item transaksi.', 'Peringatan Restock', 'warning');
        }
    }

    // Auto set harga modal dan subtotal saat pertama kali dimuat jika ada query parameter
    document.addEventListener('DOMContentLoaded', function () {
        const firstSelect = document.querySelector('.voucher-select');
        if (firstSelect && firstSelect.value) {
            setHargaModal(firstSelect, 0);
        }
    });

    document.getElementById('pembelianCreateForm')?.addEventListener('submit', function (e) {
        if (!this.checkValidity()) {
            return;
        }
        if (!this.dataset.confirmed) {
            e.preventDefault();
            const form = this;
            window.confirmAction({
                title: 'Simpan Transaksi Pembelian?',
                message: 'Stok voucher di gudang pusat akan langsung bertambah otomatis sesuai kuantitas yang diinput.',
                icon: 'question',
                confirmText: '<i class="bi bi-check2-circle"></i> Ya, Simpan Pembelian',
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
