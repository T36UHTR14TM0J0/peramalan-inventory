@extends('layouts.app')

@section('title', 'Buat Pengajuan Distribusi | Wijaya Inventory')
@section('topbar_title', 'Form Pengajuan Permohonan Stok')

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

    /* Input Group with Select2 Fix - Sejajar Presisi */
    .input-group-select2,
    .input-group:has(.select2) {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: stretch !important;
        width: 100% !important;
    }
    .input-group-select2 > .select2-container,
    .input-group:has(.select2) > .select2-container {
        flex: 1 1 auto !important;
        width: 1% !important;
        min-width: 0 !important;
    }
    .input-group-select2 > .input-group-text,
    .input-group:has(.select2) > .input-group-text {
        height: 38px !important;
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
        border-right: none !important;
        background-color: #F8FAFC !important;
        border-color: #CBD5E1 !important;
        color: #64748B !important;
        padding: 0 14px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 14px !important;
    }
    .input-group-select2 > .select2-container--default .select2-selection--single,
    .input-group:has(.select2) > .select2-container--default .select2-selection--single {
        height: 38px !important;
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
        border-top-right-radius: 8px !important;
        border-bottom-right-radius: 8px !important;
        border-color: #CBD5E1 !important;
        display: flex !important;
        align-items: center !important;
    }
    .input-group-select2 > .select2-container--default .select2-selection--single .select2-selection__rendered,
    .input-group:has(.select2) > .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px !important;
        font-size: 12.5px !important;
    }

    .voucher-table-wrapper {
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
</style>
@endpush

@section('content')
<div class="distribusi-create-wrapper">

    <!-- PAGE HEADER REUSABLE -->
    <x-page-header
        title="Buat Permohonan Stok Baru"
        subtitle="Ajukan kebutuhan kuantitas produk voucher cabang ke kantor pusat dengan cepat dan terdata resmi."
        icon="bi-send-plus-fill"
        category="Logistik & Distribusi"
    />

    <!-- FORM CARD -->
    <form method="POST" action="{{ route('distribusi.store') }}" id="distribusiCreateForm" novalidate>
        @csrf

        <x-card
            title="Formulir Pengajuan Permohonan Distribusi"
            subtitle="Pastikan kuantitas unit yang diajukan sesuai dengan estimasi kebutuhan transaksi barang keluar cabang."
            icon="bi-file-earmark-text-fill"
        >
            <div class="row g-3 g-md-4 mb-4">
                <!-- Cabang Pemohon -->
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Cabang Pemohon <span class="text-danger">*</span>
                    </label>
                    @if($user && $user->hasRole('Karyawan Cabang') && $user->cabang)
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted" style="height: 38px; border-color: #CBD5E1;"><i class="bi bi-shop"></i></span>
                            <input type="text" class="form-control bg-light fw-bold" value="{{ $user->cabang->nama_cabang }}" readonly style="height: 38px; border-color: #CBD5E1;">
                            <input type="hidden" name="cabang_id" value="{{ $user->cabang->id }}">
                        </div>
                    @else
                        <div class="input-group input-group-select2">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-shop"></i></span>
                            <select name="cabang_id" id="cabangSelect" class="form-select @error('cabang_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Cabang Tujuan --</option>
                                @foreach($cabangs as $c)
                                    <option value="{{ $c->id }}" {{ old('cabang_id', request('cabang_id', $cabang?->id)) == $c->id ? 'selected' : '' }}>
                                        {{ $c->nama_cabang }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @error('cabang_id')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Diajukan Oleh -->
                <div class="col-md-6">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Diajukan Oleh (Pemohon)
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted" style="height: 38px; border-color: #CBD5E1;"><i class="bi bi-person-badge"></i></span>
                        <input type="text" class="form-control bg-light fw-medium" value="{{ $user->name }} ({{ $user->nomor_karyawan ?? 'Staff' }})" readonly style="height: 38px; border-color: #CBD5E1;">
                    </div>
                </div>

                <!-- Catatan Permohonan -->
                <div class="col-12">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Catatan Pengajuan (Opsional)
                    </label>
                    <input
                        type="text"
                        name="catatan"
                        class="form-control"
                        placeholder="Contoh: Kebutuhan promo weekend, persediaan menipis di kasir, restock berkala bulanan..."
                        value="{{ old('catatan') }}"
                    >
                </div>
            </div>

            <!-- TABEL DAFTAR VOUCHER -->
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-2 mb-2">
                <div>
                    <h6 class="fw-bold text-slate-900 mb-0">Rincian Produk Voucher yang Diajukan</h6>
                    <small class="text-muted">Pilih satu atau beberapa produk voucher beserta kuantitas unit yang dibutuhkan.</small>
                </div>
                <button type="button" class="btn-kelola-provider" onclick="addVoucherRow()">
                    <i class="bi bi-plus-circle-fill me-1"></i>
                    <span>Tambah Baris Voucher</span>
                </button>
            </div>

            <div class="voucher-table-wrapper mb-3">
                <table class="table items-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="min-width: 300px;">Produk Voucher & Provider</th>
                            <th style="width: 220px;" class="text-center">Kuantitas Permohonan (Unit)</th>
                            <th style="width: 70px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="distItemsBody">
                        <tr class="dist-row">
                            <td>
                                <select name="items[0][voucher_id]" class="form-select voucher-select" required>
                                    <option value="">-- Pilih Produk Voucher --</option>
                                    @foreach($vouchers as $v)
                                        <option value="{{ $v->id }}" {{ old('items.0.voucher_id', request('voucher_id')) == $v->id ? 'selected' : '' }}>
                                            {{ $v->nama_voucher }} ({{ $v->nama_provider }}{{ $v->jenisVoucher ? ' - ' . $v->jenisVoucher->nama_jenis : '' }}) [Stok Pusat: {{ number_format($stokPusatMap[$v->id] ?? 0) }}]
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <div class="input-group">
                                    <input type="number" name="items[0][jumlah_diminta]" class="form-control text-center fw-bold" value="{{ old('items.0.jumlah_diminta', request('jumlah', 20)) }}" min="1" required style="height: 38px; border-color: #CBD5E1; font-size: 13px;">
                                    <span class="input-group-text bg-light text-muted fw-semibold" style="height: 38px; border-color: #CBD5E1; font-size: 12px;">Unit</span>
                                </div>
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

            <!-- CARD FOOTER (SEPARATED & SPACIOUS) -->
            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 py-1">
                    <a href="{{ route('distribusi.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                    <button type="submit" form="distribusiCreateForm" class="btn-primary-gradient">
                        <i class="bi bi-send-fill fs-6"></i>
                        <span>Kirim Permohonan ke Pusat</span>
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
    const voucherOptions = `@foreach($vouchers as $v)<option value="{{ $v->id }}">{{ $v->nama_voucher }} ({{ $v->nama_provider }}{{ $v->jenisVoucher ? ' - ' . $v->jenisVoucher->nama_jenis : '' }}) [Stok Pusat: {{ number_format($stokPusatMap[$v->id] ?? 0) }}]</option>@endforeach`;

    $(document).ready(function () {
        if ($('#cabangSelect').length) {
            $('#cabangSelect').select2({
                placeholder: '-- Pilih Cabang Tujuan --',
                width: '100%'
            });
        }

        initVoucherSelect2($('.voucher-select'));
    });

    function initVoucherSelect2(elem) {
        elem.select2({
            placeholder: '-- Pilih Produk Voucher --',
            width: '100%'
        });
    }

    function addVoucherRow() {
        const tbody = document.getElementById('distItemsBody');
        const tr = document.createElement('tr');
        tr.className = 'dist-row';
        tr.innerHTML = `
            <td>
                <select name="items[${rowIndex}][voucher_id]" class="form-select voucher-select" required>
                    <option value="">-- Pilih Produk Voucher --</option>
                    ${voucherOptions}
                </select>
            </td>
            <td>
                <div class="input-group">
                    <input type="number" name="items[${rowIndex}][jumlah_diminta]" class="form-control text-center fw-bold" value="20" min="1" required style="height: 38px; border-color: #CBD5E1; font-size: 13px;">
                    <span class="input-group-text bg-light text-muted fw-semibold" style="height: 38px; border-color: #CBD5E1; font-size: 12px;">Unit</span>
                </div>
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

    function removeRow(btn) {
        const tbody = document.getElementById('distItemsBody');
        if (tbody.querySelectorAll('.dist-row').length > 1) {
            btn.closest('tr').remove();
        } else {
            window.showAlert('Minimal satu baris voucher wajib diajukan.', 'Peringatan Pengajuan', 'warning');
        }
    }

    document.getElementById('distribusiCreateForm')?.addEventListener('submit', function (e) {
        const rows = this.querySelectorAll('.dist-row');
        for (const row of rows) {
            const voucherSelect = row.querySelector('select[name*="[voucher_id]"]');
            const qtyInput = row.querySelector('input[name*="[jumlah_diminta]"]');

            if (!voucherSelect || !voucherSelect.value) {
                e.preventDefault();
                window.showAlert('Silakan pilih produk voucher terlebih dahulu pada semua baris.', 'Peringatan Pengajuan', 'warning');
                return;
            }

            const qty = parseInt(qtyInput?.value ?? '', 10);
            if (!qtyInput || isNaN(qty) || qty < 1) {
                e.preventDefault();
                qtyInput?.focus();
                window.showAlert('Jumlah pengajuan tidak boleh 0 atau kurang dari 1 unit.', 'Peringatan Pengajuan', 'warning');
                return;
            }
        }

        if (!this.checkValidity()) {
            e.preventDefault();
            this.reportValidity();
            return;
        }
        if (!this.dataset.confirmed) {
            e.preventDefault();
            const form = this;
            window.confirmAction({
                title: 'Kirim Permohonan Stok?',
                message: 'Permohonan kebutuhan voucher ini akan diteruskan ke kantor pusat untuk ditinjau.',
                icon: 'question',
                confirmText: '<i class="bi bi-send-fill"></i> Ya, Kirim Sekarang',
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
