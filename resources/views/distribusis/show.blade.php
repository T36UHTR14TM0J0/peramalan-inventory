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
        @endphp
        <div class="stepper-step {{ $isReceived ? 'step-completed' : ($isShipped ? 'step-current' : 'step-pending') }}">
            <div class="step-icon-box">
                <i class="bi {{ $isReceived ? 'bi-patch-check-fill' : 'bi-box-seam' }}"></i>
            </div>
            <div>
                <div class="step-title">4. Penerimaan Fisik</div>
                <div class="step-desc">
                    @if($isReceived)
                        Diterima {{ $distribusi->tanggal_diterima?->format('d M Y, H:i') ?? '-' }} WIB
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
    @if($distribusi->status_pengajuan === 'Menunggu Konfirmasi' && (!$user || !$user->hasRole('Karyawan Cabang')))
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

    @elseif($distribusi->status_pengajuan === 'Dikonfirmasi' && !$distribusi->tanggal_pengiriman && (!$user || !$user->hasRole('Karyawan Cabang')))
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

    @elseif($distribusi->tanggal_pengiriman && $distribusi->status_penerimaan !== 'Sudah Diterima' && ($user && $user->hasRole('Karyawan Cabang')))
        <!-- FORM PENERIMAAN FISIK OLEH KARYAWAN CABANG -->
        <form method="POST" action="{{ route('distribusi.terima', $distribusi->id) }}" id="penerimaanForm">
            @csrf
            <x-card
                title="Penerimaan Fisik Voucher di Cabang"
                subtitle="Verifikasi jumlah fisik voucher yang tiba di cabang secara teliti sebelum mengonfirmasi penerimaan."
                icon="bi-box-seam-fill"
                :badge="$distribusi->details->count() . ' Item'"
            >
                <div class="alert alert-info d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-box-seam fs-4 text-primary"></i>
                    <div>
                        <strong>Barang Fisik Sedang Dikirim:</strong> Silakan hitung fisik voucher yang diterima, sesuaikan kuantitas di bawah ini jika terdapat selisih, lalu konfirmasi selesai diterima.
                    </div>
                </div>

                <div class="table-responsive mb-4">
                    <table class="table table-detail-items align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 55px;" class="text-center">NO</th>
                                <th>Nama Produk Voucher</th>
                                <th>Provider</th>
                                <th class="text-center" style="width: 170px;">Jumlah Dikirim Pusat</th>
                                <th class="text-center" style="width: 220px;">Jumlah Diterima Fisik</th>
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
                                    </td>
                                    <td>
                                        <span class="badge-provider">
                                            <i class="bi bi-broadcast"></i>
                                            <span>{{ $item->voucher->nama_provider }}</span>
                                        </span>
                                    </td>
                                    <td class="text-center fw-bold text-primary fs-6">
                                        {{ number_format($item->jumlah_dikirim) }} Unit
                                    </td>
                                    <td>
                                        <div class="input-group">
                                            <input
                                                type="number"
                                                name="items[{{ $item->id }}][jumlah_diterima]"
                                                class="form-control text-center fw-bold text-success fs-6"
                                                value="{{ $item->jumlah_dikirim }}"
                                                min="0"
                                                max="{{ $item->jumlah_dikirim }}"
                                                required
                                                style="height: 38px; border-color: #CBD5E1;"
                                            >
                                            <span class="input-group-text bg-light text-muted fw-semibold" style="height: 38px; border-color: #CBD5E1; font-size: 12px;">Unit</span>
                                        </div>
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
                        <button type="button" class="btn-primary-gradient" onclick="handleReceiveDistribution()">
                            <i class="bi bi-check-all fs-5"></i>
                            <span>Konfirmasi Selesai Diterima (Tambah Stok Cabang)</span>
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
            <div class="table-responsive">
                <table class="table table-detail-items align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 55px;" class="text-center">NO</th>
                            <th>Nama Produk Voucher</th>
                            <th>Provider</th>
                            <th class="text-center" style="width: 140px;">Diminta</th>
                            <th class="text-center" style="width: 140px;">Dikirim</th>
                            <th class="text-center" style="width: 140px;">Diterima</th>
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
                                <td class="text-center fw-semibold text-muted">
                                    {{ number_format($item->jumlah_diminta) }} Unit
                                </td>
                                <td class="text-center fw-bold text-primary">
                                    {{ $item->jumlah_dikirim ? number_format($item->jumlah_dikirim) . ' Unit' : '—' }}
                                </td>
                                <td class="text-center fw-bold text-success">
                                    {{ $item->jumlah_diterima ? number_format($item->jumlah_diterima) . ' Unit' : '—' }}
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
            title: 'Konfirmasi Penerimaan Fisik?',
            message: 'Pastikan seluruh fisik voucher yang tiba sudah Anda hitung dengan teliti. Stok voucher cabang Anda akan langsung bertambah sesuai angka yang diinput.',
            icon: 'question',
            confirmText: '<i class="bi bi-check-all"></i> Ya, Konfirmasi Diterima',
            cancelText: 'Periksa Lagi',
            isSuccess: true,
            onConfirm: function() {
                document.getElementById('penerimaanForm').submit();
            }
        });
    }
</script>
@endpush
