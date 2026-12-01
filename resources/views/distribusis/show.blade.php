@extends('layouts.app')

@section('title', 'Detail Permohonan Distribusi | Wijaya Inventory')
@section('topbar_title', 'Proses Distribusi Stok')

@push('styles')
<style>
    /* ========================================================
       STEPPER / TIMELINE SIKLUS DISTRIBUSI
       ======================================================== */
    .stepper-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 12px;
        margin-bottom: 20px;
    }
    .stepper-step {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 14px 16px;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        position: relative;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        transition: all 0.2s ease;
    }
    .step-icon-box {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .step-active {
        border-color: #3B82F6;
        background: #F8FAFC;
    }
    .step-completed {
        border-color: #10B981;
    }
    .step-completed .step-icon-box {
        background: #ECFDF5;
        color: #059669;
        border: 1.5px solid #A7F3D0;
    }
    .step-current .step-icon-box {
        background: #EFF6FF;
        color: #2563EB;
        border: 1.5px solid #BFDBFE;
    }
    .step-pending .step-icon-box {
        background: #F1F5F9;
        color: #94A3B8;
        border: 1px solid #CBD5E1;
    }
    .step-rejected .step-icon-box {
        background: #FFF1F2;
        color: #E11D48;
        border: 1.5px solid #FECDD3;
    }
    .step-title {
        font-size: 12.5px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.3;
    }
    .step-desc {
        font-size: 11px;
        color: #64748B;
        margin-top: 2px;
        line-height: 1.3;
    }

    /* ========================================================
       TABEL RINCIAN ITEM DEEP NAVY (#172B4D)
       ======================================================== */
    .detail-table-card {
        border-radius: 12px;
        overflow: hidden;
    }
    .table-detail-items {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
    }
    .table-detail-items thead th {
        background: #172B4D !important;
        color: #FFFFFF !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 11px 14px;
        border: none !important;
        border-right: 1px solid rgba(255, 255, 255, 0.12) !important;
        vertical-align: middle;
    }
    .table-detail-items tbody td {
        padding: 11px 14px;
        font-size: 12px;
        color: #1E293B;
        border-top: none;
        border-bottom: 1px solid #EDF2F7;
        border-right: 1px solid #EDF2F7;
        vertical-align: middle;
    }
    .table-detail-items tbody td:first-child {
        border-left: 1px solid #EDF2F7;
    }

    /* Badges */
    .badge-menunggu {
        background: #FFFBEB;
        color: #B45309;
        border: 1px solid #FDE68A;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
    }
    .badge-dikonfirmasi {
        background: #ECFDF5;
        color: #047857;
        border: 1px solid #A7F3D0;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
    }
    .badge-ditolak {
        background: #FFF1F2;
        color: #BE123C;
        border: 1px solid #FECDD3;
        font-size: 11.5px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
    }
</style>
@endpush

@section('content')
<div class="distribusi-show-wrapper">

    <!-- PAGE HEADER REUSABLE -->
    <x-page-header
        title="Permohonan: {{ $distribusi->kode_distribusi }}"
        subtitle="Tracking siklus permohonan stok cabang {{ $distribusi->cabang->nama_cabang }} dan aksi proses operasional."
        icon="bi-box-seam-fill"
        category="Logistik & Distribusi"
    >
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('distribusi.index') }}" class="btn-kelola-voucher">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali ke Daftar</span>
            </a>
            @if($distribusi->status_pengajuan === 'Menunggu Konfirmasi')
                <span class="badge-menunggu">
                    <i class="bi bi-hourglass-split me-1"></i>Menunggu Konfirmasi
                </span>
            @elseif($distribusi->status_pengajuan === 'Dikonfirmasi')
                <span class="badge-dikonfirmasi">
                    <i class="bi bi-check-circle-fill me-1"></i>Dikonfirmasi
                </span>
            @else
                <span class="badge-ditolak">
                    <i class="bi bi-x-circle-fill me-1"></i>Ditolak
                </span>
            @endif
        </div>
    </x-page-header>

    <!-- STEPPER TIMELINE SIKLUS DISTRIBUSI -->
    <div class="stepper-container">
        <!-- Step 1: Pengajuan -->
        <div class="stepper-step step-completed">
            <div class="step-icon-box">
                <i class="bi bi-file-earmark-check-fill"></i>
            </div>
            <div>
                <div class="step-title">1. Diajukan Cabang</div>
                <div class="step-desc">
                    {{ $distribusi->tanggal_pengajuan->format('d M Y, H:i') }} WIB<br>
                    Oleh: <strong>{{ $distribusi->pemohon->name }}</strong>
                </div>
            </div>
        </div>

        <!-- Step 2: Persetujuan Pusat -->
        @php
            $isApproved = $distribusi->status_pengajuan === 'Dikonfirmasi';
            $isRejected = $distribusi->status_pengajuan === 'Ditolak';
            $isWaitApprove = $distribusi->status_pengajuan === 'Menunggu Konfirmasi';
        @endphp
        <div class="stepper-step {{ $isApproved ? 'step-completed' : ($isRejected ? 'step-rejected' : 'step-current') }}">
            <div class="step-icon-box">
                <i class="bi {{ $isApproved ? 'bi-check2-circle' : ($isRejected ? 'bi-x-circle' : 'bi-hourglass-split') }}"></i>
            </div>
            <div>
                <div class="step-title">2. Persetujuan Pusat</div>
                <div class="step-desc">
                    @if($isApproved)
                        Disetujui oleh <strong>{{ $distribusi->penyetujui?->name ?? 'Admin Pusat' }}</strong>
                    @elseif($isRejected)
                        <span class="text-danger fw-bold">Ditolak:</span> {{ $distribusi->catatan_penolakan ?: 'Tidak disetujui' }}
                    @else
                        Menunggu verifikasi admin pusat
                    @endif
                </div>
            </div>
        </div>

        <!-- Step 3: Pengiriman Fisik -->
        @php
            $isShipped = !is_null($distribusi->tanggal_pengiriman);
        @endphp
        <div class="stepper-step {{ $isShipped ? 'step-completed' : ($isApproved ? 'step-current' : 'step-pending') }}">
            <div class="step-icon-box">
                <i class="bi bi-truck"></i>
            </div>
            <div>
                <div class="step-title">3. Pengiriman Fisik</div>
                <div class="step-desc">
                    @if($isShipped)
                        Dikirim {{ $distribusi->tanggal_pengiriman->format('d M Y, H:i') }} WIB
                    @elseif($isApproved)
                        Barang siap dikirim dari gudang
                    @else
                        Menunggu persetujuan
                    @endif
                </div>
            </div>
        </div>

        <!-- Step 4: Penerimaan Cabang -->
        @php
            $isReceived = $distribusi->status_penerimaan === 'Sudah Diterima';
            $isShortage = $distribusi->status_penerimaan === 'Menunggu Kekurangan';
            $isFollowUp = $distribusi->status_penerimaan === 'Pengiriman Susulan';
        @endphp
        <div class="stepper-step {{ $isReceived ? 'step-completed' : ($isShortage ? 'step-rejected' : (($isShipped || $isFollowUp) ? 'step-current' : 'step-pending')) }}">
            <div class="step-icon-box">
                <i class="bi {{ $isReceived ? 'bi-patch-check-fill' : ($isShortage ? 'bi-exclamation-triangle-fill' : 'bi-box-seam') }}"></i>
            </div>
            <div>
                <div class="step-title">4. Penerimaan Fisik</div>
                <div class="step-desc">
                    @if($isReceived)
                        Diterima {{ $distribusi->tanggal_diterima?->format('d M Y, H:i') ?? '-' }} WIB
                    @elseif($isShortage)
                        <span class="text-danger fw-bold">Ada selisih/retur:</span> menunggu tindak lanjut pusat
                    @elseif($isFollowUp)
                        Pengiriman susulan menuju cabang
                    @elseif($isShipped)
                        Dalam perjalanan menuju cabang
                    @else
                        Menunggu pengiriman
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN CARD TABLE ITEM & OPERATIONAL ACTION -->
    @if($distribusi->status_pengajuan === 'Menunggu Konfirmasi' && auth()->user()?->can('distribusi.konfirmasi'))
        <!-- FORM PERSETUJUAN OLEH ADMIN PUSAT -->
        <form method="POST" action="{{ route('distribusi.konfirmasi', $distribusi->id) }}" id="konfirmasiForm">
            @csrf
            <input type="hidden" name="aksi" id="aksiInput" value="setuju">

            <x-card
                title="Rincian Item Permohonan Voucher"
                subtitle="Rincian kuantitas produk voucher telekomunikasi yang diajukan beserta status persetujuan kuantitas kirim."
                icon="bi-collection-fill"
                :badge="$distribusi->details->count() . ' Item'"
            >
                @if($distribusi->catatan)
                    <div class="alert alert-light border d-flex align-items-center gap-2 mb-3 py-2 px-3" style="font-size: 12.5px;">
                        <i class="bi bi-info-circle text-primary fs-5"></i>
                        <div>
                            <span class="text-muted">Catatan Permohonan Cabang:</span>
                            <strong class="text-slate-800 ms-1">{{ $distribusi->catatan }}</strong>
                        </div>
                    </div>
                @endif

                <div class="table-responsive mb-4">
                    <table class="table table-detail-items align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 55px;" class="text-center">NO</th>
                                <th>Nama Produk Voucher</th>
                                <th>Provider</th>
                                <th class="text-center" style="width: 170px;">Jumlah Diminta</th>
                                <th class="text-center" style="width: 220px;">Jumlah Disetujui Kirim</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($distribusi->details as $item)
                                <tr>
                                    <td class="text-center">
                                        <span class="order-pill">{{ $loop->iteration }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-slate-900 mb-0.5">{{ $item->voucher->nama_voucher }}</div>
                                        @if($item->voucher->keterangan)
                                            <small class="text-muted">{{ $item->voucher->keterangan }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge-provider">
                                            <i class="bi bi-broadcast"></i>
                                            <span>{{ $item->voucher->nama_provider }}</span>
                                        </span>
                                    </td>
                                    <td class="text-center fw-bold text-slate-800 fs-6">
                                        {{ number_format($item->jumlah_diminta) }} Unit
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input
                                                type="number"
                                                name="items[{{ $item->id }}][jumlah_dikirim]"
                                                class="form-control text-center fw-bold text-primary"
                                                value="{{ $item->jumlah_diminta }}"
                                                min="1"
                                                required
                                                style="height: 38px; border-color: #CBD5E1; font-size: 13.5px;"
                                            >
                                            <span class="input-group-text bg-light text-muted fw-semibold" style="height: 38px; border-color: #CBD5E1; font-size: 12px;">Unit</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-light rounded border mb-2">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Catatan Penolakan (Hanya diisi jika Anda memutuskan menolak pengajuan ini)
                    </label>
                    <input
                        type="text"
                        name="catatan_penolakan"
                        class="form-control"
                        placeholder="Tuliskan alasan penolakan secara jelas agar cabang dapat memperbaiki permohonannya..."
                    >
                </div>

                <x-slot:footer>
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 py-1">
                        <a href="{{ route('distribusi.index') }}" class="btn-danger-gradient">
                            <i class="bi bi-arrow-left"></i>
                            <span>Kembali</span>
                        </a>
                        <div class="d-flex align-items-center gap-2">
                            <button
                                type="button"
                                form="konfirmasiForm"
                                class="btn btn-outline-danger fw-semibold px-3 py-2"
                                style="border-radius: 9px; font-size: 12.5px; transition: all .15s ease;"
                                onclick="handleRejectDistribution()"
                            >
                                <i class="bi bi-x-circle me-1"></i>
                                <span>Tolak Permohonan</span>
                            </button>
                            <button
                                type="button"
                                form="konfirmasiForm"
                                class="btn-primary-gradient"
                                onclick="handleApproveDistribution()"
                            >
                                <i class="bi bi-check2-circle fs-6"></i>
                                <span>Setujui & Terbitkan Permohonan</span>
                            </button>
                        </div>
                    </div>
                </x-slot:footer>
            </x-card>
        </form>

    @elseif($distribusi->status_pengajuan === 'Dikonfirmasi' && !$distribusi->tanggal_pengiriman && auth()->user()?->can('distribusi.kirim'))
        <!-- FORM KIRIM BARANG OLEH PUSAT -->
        <x-card
            title="Rincian Item Permohonan Voucher"
            subtitle="Rincian kuantitas produk voucher telekomunikasi yang telah disetujui untuk dikirim ke cabang."
            icon="bi-collection-fill"
            :badge="$distribusi->details->count() . ' Item'"
        >
            @if($distribusi->catatan)
                <div class="alert alert-light border d-flex align-items-center gap-2 mb-3 py-2 px-3" style="font-size: 12.5px;">
                    <i class="bi bi-info-circle text-primary fs-5"></i>
                    <div>
                        <span class="text-muted">Catatan Permohonan Cabang:</span>
                        <strong class="text-slate-800 ms-1">{{ $distribusi->catatan }}</strong>
                    </div>
                </div>
            @endif

            <div class="table-responsive mb-4">
                <table class="table table-detail-items align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 55px;" class="text-center">NO</th>
                            <th>Nama Produk Voucher</th>
                            <th>Provider</th>
                            <th class="text-center" style="width: 170px;">Jumlah Diminta</th>
                            <th class="text-center" style="width: 200px;">Jumlah Disetujui Kirim</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($distribusi->details as $item)
                            <tr>
                                <td class="text-center">
                                    <span class="order-pill">{{ $loop->iteration }}</span>
                                </td>
                                <td>
                                    <div class="fw-bold text-slate-900 mb-0.5">{{ $item->voucher->nama_voucher }}</div>
                                    @if($item->voucher->keterangan)
                                        <small class="text-muted">{{ $item->voucher->keterangan }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge-provider">
                                        <i class="bi bi-broadcast"></i>
                                        <span>{{ $item->voucher->nama_provider }}</span>
                                    </span>
                                </td>
                                <td class="text-center text-muted">
                                    {{ number_format($item->jumlah_diminta) }} Unit
                                </td>
                                <td class="text-center fw-bold text-primary fs-6">
                                    {{ number_format($item->jumlah_dikirim ?: $item->jumlah_diminta) }} Unit
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 py-1">
                    <a href="{{ route('distribusi.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali</span>
                    </a>
                    <form method="POST" action="{{ route('distribusi.kirim', $distribusi->id) }}" id="kirimDistribusiForm">
                        @csrf
                        <button type="button" class="btn-primary-gradient" onclick="handleDispatchDistribution()">
                            <i class="bi bi-truck fs-6"></i>
                            <span>Kirim Barang Sekarang (Potong Stok Pusat)</span>
                        </button>
                    </form>
                </div>
            </x-slot:footer>
        </x-card>

    @elseif($distribusi->tanggal_pengiriman && in_array($distribusi->status_penerimaan, ['Belum Diterima', 'Pengiriman Susulan'], true) && auth()->user()?->can('distribusi.terima'))
        <!-- FORM CHECKLIST PENERIMAAN FISIK OLEH KARYAWAN CABANG -->
        <form method="POST" action="{{ route('distribusi.terima', $distribusi->id) }}" id="penerimaanForm">
            @csrf
            <x-card
                title="{{ $distribusi->status_penerimaan === 'Pengiriman Susulan' ? 'Checklist Penerimaan Susulan di Cabang' : 'Checklist Penerimaan Fisik Voucher di Cabang' }}"
                subtitle="Periksa kesesuaian jenis voucher dan jumlah fisik yang tiba. Jika kurang atau tidak sesuai, pilih status checklist dan tuliskan feedback untuk pusat."
                icon="bi-box-seam-fill"
                :badge="$distribusi->details->count() . ' Item'"
            >
                <div class="alert alert-info d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-clipboard-check fs-4 text-primary"></i>
                    <div>
                        @if($distribusi->status_penerimaan === 'Pengiriman Susulan')
                            <strong>Pengiriman Susulan Telah Tiba:</strong> Masukkan hanya jumlah tambahan fisik yang baru tiba pada tahap susulan ini.
                        @else
                            <strong>Barang Fisik Sedang Dikirim:</strong> Lakukan checklist per item. Barang yang <strong>Sesuai/Kurang</strong> akan langsung menambah stok cabang sesuai fisik yang masuk, sedangkan barang <strong>Tidak Sesuai</strong> dikembalikan (+0 stok) dan status tetap menunggu tindak lanjut pusat.
                        @endif
                    </div>
                </div>

                <div class="table-responsive mb-3">
                    <table class="table table-detail-items align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;" class="text-center">NO</th>
                                <th>Nama Produk Voucher</th>
                                <th class="text-center" style="width: 130px;">Dikirim</th>
                                <th class="text-center" style="width: 130px;">Sisa Harapan</th>
                                <th style="width: 170px;">Checklist Kondisi</th>
                                <th class="text-center" style="width: 170px;">Diterima Sekarang</th>
                                <th style="min-width: 210px;">Feedback / Alasan (Jika Bermasalah)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($distribusi->details as $item)
                                @php
                                    $sudahDiterima = (int) ($item->jumlah_diterima ?? 0);
                                    $sisaHarapan = max(0, (int) $item->jumlah_dikirim - $sudahDiterima);
                                    $isItemDone = $distribusi->status_penerimaan === 'Pengiriman Susulan' && $sisaHarapan === 0;
                                @endphp
                                <tr>
                                    <td class="text-center">
                                        <span class="order-pill">{{ $loop->iteration }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-slate-900 mb-0.5">{{ $item->voucher->nama_voucher }}</div>
                                        <small class="text-muted">{{ $item->voucher->nama_provider }}</small>
                                        @if($sudahDiterima > 0)
                                            <div class="text-success small fw-semibold mt-1">
                                                Sudah diterima sebelumnya: {{ number_format($sudahDiterima) }} Unit
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-center fw-bold text-primary">
                                        {{ number_format($item->jumlah_dikirim) }} Unit
                                    </td>
                                    <td class="text-center fw-bold text-slate-800">
                                        {{ number_format($sisaHarapan) }} Unit
                                    </td>
                                    <td>
                                        @if($isItemDone)
                                            <input type="hidden" name="items[{{ $item->id }}][status_checklist]" value="Sesuai">
                                            <span class="badge-dikonfirmasi"><i class="bi bi-check-circle me-1"></i>Sudah Lengkap</span>
                                        @else
                                            <select
                                                name="items[{{ $item->id }}][status_checklist]"
                                                class="form-select form-select-sm checklist-status-select fw-semibold"
                                                data-target-qty="qty-input-{{ $item->id }}"
                                                data-target-note="note-input-{{ $item->id }}"
                                                data-expected="{{ $sisaHarapan }}"
                                                style="height: 38px; border-color: #CBD5E1;"
                                            >
                                                <option value="Sesuai" {{ old("items.{$item->id}.status_checklist", 'Sesuai') === 'Sesuai' ? 'selected' : '' }}>✓ Sesuai</option>
                                                <option value="Kurang" {{ old("items.{$item->id}.status_checklist") === 'Kurang' ? 'selected' : '' }}>! Kurang (Minta Susulan)</option>
                                                <option value="Tidak Sesuai" {{ old("items.{$item->id}.status_checklist") === 'Tidak Sesuai' ? 'selected' : '' }}>✗ Tidak Sesuai (Kembalikan)</option>
                                            </select>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input
                                                type="number"
                                                id="qty-input-{{ $item->id }}"
                                                name="items[{{ $item->id }}][jumlah_diterima]"
                                                class="form-control text-center fw-bold text-success fs-6"
                                                value="{{ old("items.{$item->id}.jumlah_diterima", $sisaHarapan) }}"
                                                min="0"
                                                max="{{ $sisaHarapan }}"
                                                required
                                                {{ $isItemDone ? 'readonly' : '' }}
                                                style="height: 38px; border-color: #CBD5E1;"
                                            >
                                            <span class="input-group-text bg-light text-muted fw-semibold" style="height: 38px; border-color: #CBD5E1; font-size: 12px;">Unit</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input
                                            type="text"
                                            id="note-input-{{ $item->id }}"
                                            name="items[{{ $item->id }}][catatan_checklist]"
                                            class="form-control form-control-sm"
                                            value="{{ old("items.{$item->id}.catatan_checklist", $item->catatan_checklist) }}"
                                            placeholder="Contoh: Kurang 10 pcs / Salah kirim Indosat..."
                                            {{ $isItemDone ? 'readonly' : '' }}
                                            style="height: 38px; border-color: #CBD5E1;"
                                        >
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-light rounded border mb-2">
                    <label class="form-label fw-semibold text-slate-800 small mb-1">
                        Feedback Tambahan Penerimaan untuk Pusat (Opsional jika sudah diisi per item)
                    </label>
                    <input
                        type="text"
                        name="catatan_penerimaan"
                        class="form-control"
                        value="{{ old('catatan_penerimaan', $distribusi->catatan_penerimaan) }}"
                        placeholder="Tuliskan ringkasan kondisi paket atau permintaan pengiriman kekurangan..."
                    >
                </div>

                <x-slot:footer>
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 py-1">
                        <a href="{{ route('distribusi.index') }}" class="btn-danger-gradient">
                            <i class="bi bi-arrow-left"></i>
                            <span>Kembali</span>
                        </a>
                        <button type="button" class="btn-primary-gradient" onclick="handleReceiveDistribution()">
                            <i class="bi bi-check-all fs-5"></i>
                            <span>Simpan Checklist Penerimaan</span>
                        </button>
                    </div>
                </x-slot:footer>
            </x-card>
        </form>

    @elseif($distribusi->status_penerimaan === 'Menunggu Kekurangan' && auth()->user()?->can('distribusi.kirim'))
        <!-- PANEL TINDAK LANJUT PUSAT ATAS KEKURANGAN / RETUR CABANG -->
        <form method="POST" action="{{ route('distribusi.tindak-lanjut', $distribusi->id) }}" id="tindakLanjutForm">
            @csrf
            <x-card
                title="Tindak Lanjut Kekurangan & Retur Cabang"
                subtitle="Cabang melaporkan adanya selisih atau barang tidak sesuai. Pilih tindakan penyelesaian dari kantor pusat."
                icon="bi-exclamation-triangle-fill"
                badge="Butuh Tindak Lanjut"
            >
                @if($distribusi->catatan_penerimaan)
                    <div class="alert alert-warning d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-chat-left-text-fill fs-5"></i>
                        <div>
                            <strong>Feedback Cabang:</strong> {{ $distribusi->catatan_penerimaan }}
                        </div>
                    </div>
                @endif

                <div class="table-responsive mb-4">
                    <table class="table table-detail-items align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;" class="text-center">NO</th>
                                <th>Produk Voucher</th>
                                <th class="text-center">Dikirim</th>
                                <th class="text-center">Diterima</th>
                                <th class="text-center">Selisih / Kurang</th>
                                <th class="text-center">Status Checklist</th>
                                <th>Catatan Cabang</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($distribusi->details as $item)
                                @php
                                    $sisa = max(0, (int) $item->jumlah_dikirim - (int) ($item->jumlah_diterima ?? 0));
                                @endphp
                                <tr>
                                    <td class="text-center"><span class="order-pill">{{ $loop->iteration }}</span></td>
                                    <td>
                                        <div class="fw-bold text-slate-900">{{ $item->voucher->nama_voucher }}</div>
                                        <small class="text-muted">{{ $item->voucher->nama_provider }}</small>
                                    </td>
                                    <td class="text-center fw-bold text-primary">{{ number_format($item->jumlah_dikirim) }} Unit</td>
                                    <td class="text-center fw-bold text-success">{{ number_format($item->jumlah_diterima ?? 0) }} Unit</td>
                                    <td class="text-center fw-bold text-danger">{{ number_format($sisa) }} Unit</td>
                                    <td class="text-center">
                                        @if($item->status_checklist === 'Sesuai')
                                            <span class="badge-dikonfirmasi">Sesuai</span>
                                        @elseif($item->status_checklist === 'Kurang')
                                            <span class="badge-menunggu">Kurang</span>
                                        @else
                                            <span class="badge-ditolak">Tidak Sesuai</span>
                                        @endif
                                    </td>
                                    <td class="text-muted">{{ $item->catatan_checklist ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-light rounded border">
                    <label class="form-label fw-bold text-slate-900 mb-2">Pilih Keputusan Tindak Lanjut Pusat:</label>
                    <div class="d-grid gap-2">
                        <label class="p-2 bg-white rounded border d-flex align-items-start gap-2" style="cursor: pointer;">
                            <input type="radio" name="aksi_tindak_lanjut" value="kirim_susulan_tanpa_potong" class="form-check-input mt-1" checked>
                            <div>
                                <div class="fw-bold text-slate-900">Kirim Susulan — Barang Tertinggal di Gudang (Tidak Potong Stok Pusat)</div>
                                <small class="text-muted">Gunakan ini jika stok memang sudah terpotong saat pengiriman pertama dan fisiknya masih ada di gudang pusat untuk disusulkan.</small>
                            </div>
                        </label>
                        <label class="p-2 bg-white rounded border d-flex align-items-start gap-2" style="cursor: pointer;">
                            <input type="radio" name="aksi_tindak_lanjut" value="kirim_susulan_potong_stok" class="form-check-input mt-1">
                            <div>
                                <div class="fw-bold text-slate-900">Kirim Susulan / Pengganti — Ambil Stok Baru (Potong Stok Pusat)</div>
                                <small class="text-muted">Gunakan ini jika barang sebelumnya hilang/rusak di jalan atau salah kirim sehingga harus mengambil stok baru lagi dari gudang pusat.</small>
                            </div>
                        </label>
                        <label class="p-2 bg-white rounded border d-flex align-items-start gap-2" style="cursor: pointer;">
                            <input type="radio" name="aksi_tindak_lanjut" value="kembalikan_ke_pusat" class="form-check-input mt-1">
                            <div>
                                <div class="fw-bold text-slate-900">Tutup Tanpa Susulan — Kembalikan Selisih ke Stok Pusat</div>
                                <small class="text-muted">Tidak ada pengiriman susulan; sisa selisih dikembalikan ke stok gudang pusat dan distribusi dinyatakan selesai.</small>
                            </div>
                        </label>
                        <label class="p-2 bg-white rounded border d-flex align-items-start gap-2" style="cursor: pointer;">
                            <input type="radio" name="aksi_tindak_lanjut" value="catat_hilang" class="form-check-input mt-1">
                            <div>
                                <div class="fw-bold text-danger">Tutup Tanpa Susulan — Catat Selisih sebagai Hilang / Rusak</div>
                                <small class="text-muted">Stok pusat tidak dikembalikan; selisih dicatat sebagai kerugian/susut pengiriman dan distribusi ditutup.</small>
                            </div>
                        </label>
                    </div>
                </div>

                <x-slot:footer>
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 py-1">
                        <a href="{{ route('distribusi.index') }}" class="btn-danger-gradient">
                            <i class="bi bi-arrow-left"></i>
                            <span>Kembali</span>
                        </a>
                        <button type="button" class="btn-primary-gradient" onclick="handleTindakLanjut()">
                            <i class="bi bi-check2-circle fs-6"></i>
                            <span>Eksekusi Tindak Lanjut Pusat</span>
                        </button>
                    </div>
                </x-slot:footer>
            </x-card>
        </form>

    @else
        <!-- VIEW STATIS RIWAYAT DISTRIBUSI -->
        <x-card
            title="Rincian Item Permohonan Voucher"
            subtitle="Riwayat lengkap produk voucher telekomunikasi yang telah diajukan, dikirim, dan diterima."
            icon="bi-collection-fill"
            :badge="$distribusi->details->count() . ' Item'"
        >
            @if($distribusi->catatan_penerimaan || $distribusi->resolusi_selisih)
                <div class="alert alert-light border mb-3 py-2 px-3" style="font-size: 12.5px;">
                    @if($distribusi->catatan_penerimaan)
                        <div><span class="text-muted">Feedback Penerimaan Cabang:</span> <strong class="text-slate-800">{{ $distribusi->catatan_penerimaan }}</strong></div>
                    @endif
                    @if($distribusi->resolusi_selisih)
                        <div class="mt-1"><span class="text-muted">Status Penyelesaian:</span> <strong class="text-primary">{{ $distribusi->resolusi_selisih }}</strong></div>
                    @endif
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-detail-items align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 55px;" class="text-center">NO</th>
                            <th>Nama Produk Voucher</th>
                            <th>Provider</th>
                            <th class="text-center" style="width: 120px;">Diminta</th>
                            <th class="text-center" style="width: 120px;">Dikirim</th>
                            <th class="text-center" style="width: 120px;">Diterima</th>
                            <th class="text-center" style="width: 140px;">Checklist</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($distribusi->details as $item)
                            <tr>
                                <td class="text-center">
                                    <span class="order-pill">{{ $loop->iteration }}</span>
                                </td>
                                <td>
                                    <div class="fw-bold text-slate-900 mb-0.5">{{ $item->voucher->nama_voucher }}</div>
                                    @if($item->voucher->keterangan)
                                        <small class="text-muted">{{ $item->voucher->keterangan }}</small>
                                    @endif
                                    @if($item->catatan_checklist)
                                        <div class="text-danger small mt-0.5"><i class="bi bi-chat-dots me-1"></i>{{ $item->catatan_checklist }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge-provider">
                                        <i class="bi bi-broadcast"></i>
                                        <span>{{ $item->voucher->nama_provider }}</span>
                                    </span>
                                </td>
                                <td class="text-center fw-semibold text-muted">
                                    {{ number_format($item->jumlah_diminta) }} Unit
                                </td>
                                <td class="text-center fw-bold text-primary">
                                    {{ $item->jumlah_dikirim ? number_format($item->jumlah_dikirim) . ' Unit' : '—' }}
                                </td>
                                <td class="text-center fw-bold text-success">
                                    {{ !is_null($item->jumlah_diterima) ? number_format($item->jumlah_diterima) . ' Unit' : '—' }}
                                </td>
                                <td class="text-center">
                                    @if($item->status_checklist === 'Sesuai')
                                        <span class="badge-dikonfirmasi">Sesuai</span>
                                    @elseif($item->status_checklist === 'Kurang')
                                        <span class="badge-menunggu">Kurang</span>
                                    @elseif($item->status_checklist === 'Tidak Sesuai')
                                        <span class="badge-ditolak">Tidak Sesuai</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-slot:footer>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 py-1">
                    <a href="{{ route('distribusi.index') }}" class="btn-danger-gradient">
                        <i class="bi bi-arrow-left"></i>
                        <span>Kembali ke Daftar</span>
                    </a>
                </div>
            </x-slot:footer>
        </x-card>
    @endif

</div>
@endsection

@push('scripts')
<script>
    function handleRejectDistribution() {
        const catatanInput = document.querySelector('input[name="catatan_penolakan"]');
        const catatan = catatanInput ? catatanInput.value.trim() : '';
        if (!catatan) {
            window.showAlert('Silakan tuliskan alasan penolakan pada input Catatan Penolakan terlebih dahulu agar cabang mengetahui kekurangannya.', 'Alasan Penolakan Wajib Diisi', 'warning');
            if (catatanInput) catatanInput.focus();
            return;
        }

        window.confirmAction({
            title: 'Tolak Permohonan Ini?',
            message: 'Apakah Anda yakin ingin menolak permohonan stok distribusi ini? Tindakan ini akan membatalkan pengajuan cabang.',
            icon: 'warning',
            confirmText: '<i class="bi bi-x-circle-fill"></i> Ya, Tolak Pengajuan',
            cancelText: 'Batal',
            isDanger: true,
            onConfirm: function() {
                const aksiInput = document.getElementById('aksiInput');
                if (aksiInput) aksiInput.value = 'tolak';
                document.getElementById('konfirmasiForm').submit();
            }
        });
    }

    function handleApproveDistribution() {
        window.confirmAction({
            title: 'Setujui & Terbitkan Permohonan?',
            message: 'Pastikan jumlah kuantitas voucher yang disetujui kirim sudah tepat sebelum menerbitkan distribusi ini ke cabang.',
            icon: 'question',
            confirmText: '<i class="bi bi-check2-circle"></i> Ya, Setujui & Terbitkan',
            cancelText: 'Periksa Lagi',
            isSuccess: true,
            onConfirm: function() {
                const aksiInput = document.getElementById('aksiInput');
                if (aksiInput) aksiInput.value = 'setuju';
                document.getElementById('konfirmasiForm').submit();
            }
        });
    }

    function handleDispatchDistribution() {
        window.confirmAction({
            title: 'Kirim Fisik Voucher Sekarang?',
            message: 'Pengiriman fisik akan diterbitkan dan persediaan voucher di gudang pusat akan langsung terpotong secara otomatis.',
            icon: 'question',
            confirmText: '<i class="bi bi-truck"></i> Ya, Kirim Sekarang',
            cancelText: 'Batal',
            isSuccess: true,
            onConfirm: function() {
                document.getElementById('kirimDistribusiForm').submit();
            }
        });
    }

    function handleReceiveDistribution() {
        window.confirmAction({
            title: 'Simpan Checklist Penerimaan?',
            message: 'Pastikan kondisi dan jumlah fisik voucher sudah sesuai checklist. Stok cabang akan bertambah sesuai fisik yang sesuai, sedangkan item kurang/tidak sesuai akan diteruskan ke pusat.',
            icon: 'question',
            confirmText: '<i class="bi bi-check-all"></i> Ya, Simpan Checklist',
            cancelText: 'Periksa Lagi',
            isSuccess: true,
            onConfirm: function() {
                document.getElementById('penerimaanForm').submit();
            }
        });
    }

    function handleTindakLanjut() {
        window.confirmAction({
            title: 'Eksekusi Tindak Lanjut Pusat?',
            message: 'Keputusan yang Anda pilih akan langsung memperbarui status distribusi dan persediaan stok pusat (jika dipilih).',
            icon: 'question',
            confirmText: '<i class="bi bi-check2-circle"></i> Ya, Eksekusi',
            cancelText: 'Batal',
            isSuccess: true,
            onConfirm: function() {
                document.getElementById('tindakLanjutForm').submit();
            }
        });
    }

    document.querySelectorAll('.checklist-status-select').forEach(function (selectEl) {
        function syncChecklistRow() {
            const qtyInput = document.getElementById(selectEl.dataset.targetQty);
            const noteInput = document.getElementById(selectEl.dataset.targetNote);
            const expected = parseInt(selectEl.dataset.expected || '0', 10);
            if (!qtyInput) return;

            if (selectEl.value === 'Sesuai') {
                qtyInput.value = expected;
                qtyInput.readOnly = true;
                if (noteInput) noteInput.required = false;
            } else if (selectEl.value === 'Tidak Sesuai') {
                qtyInput.value = 0;
                qtyInput.readOnly = true;
                if (noteInput) noteInput.required = true;
            } else {
                qtyInput.readOnly = false;
                if (parseInt(qtyInput.value || '0', 10) >= expected) {
                    qtyInput.value = Math.max(0, expected - 1);
                }
                if (noteInput) noteInput.required = true;
            }
        }

        selectEl.addEventListener('change', syncChecklistRow);
        syncChecklistRow();
    });
</script>
@endpush
