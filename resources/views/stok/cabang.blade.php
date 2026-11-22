@extends('layouts.app')

@section('title', 'Stok Cabang | Wijaya Inventory')
@section('topbar_title', 'Persediaan Stok Cabang')

@section('content')
<x-page-header
    title="Persediaan Stok Cabang"
    subtitle="Monitoring persediaan stok fisik voucher yang siap dijual di masing-masing cabang operasional."
    icon="bi-shop"
>
    @if($user && $user->hasRole('Karyawan Cabang'))
        <a href="{{ route('distribusi.create') }}" class="btn-primary-gradient">
            <i class="bi bi-send-plus"></i> + Ajukan Stok ke Pusat
        </a>
    @endif
</x-page-header>

<!-- PILIH CABANG & FILTER (Jika Pusat/Owner) -->
@if(!$user || !$user->hasRole('Karyawan Cabang'))
    <div class="card shadow-sm border-0 mb-4 p-3 bg-white" style="border-radius: 12px; border: 1px solid #E2E8F0 !important;">
        <form method="GET" action="{{ route('karyawan.stok') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <label class="form-label fw-semibold small mb-1 text-muted">Pilih Cabang:</label>
                <select name="cabang_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach($cabangs as $c)
                        <option value="{{ $c->id }}" {{ $selectedCabang?->id == $c->id ? 'selected' : '' }}>
                            {{ $c->nama_cabang }} ({{ $c->kode_cabang ?? 'CBG' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold small mb-1 text-muted">Cari Voucher:</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Ketik nama voucher..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-1">
                <label class="form-label d-block small mb-1">&nbsp;</label>
                <button type="submit" class="btn btn-sm btn-primary w-100" title="Terapkan Filter"><i class="bi bi-funnel"></i></button>
            </div>
        </form>
    </div>
@endif

<x-card
    title="Katalog Stok: {{ $selectedCabang?->nama_cabang ?? 'Cabang' }}"
    subtitle="Rincian seluruh persediaan unit voucher fisik yang siap dijual di cabang ini"
    icon="bi-boxes"
    :noPadding="true"
>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 50px;" class="ps-3 text-center">No.</th>
                    <th>Nama Voucher</th>
                    <th>Provider</th>
                    <th>Kategori</th>
                    <th class="text-end">Harga Jual Resmi</th>
                    <th class="text-center" style="width: 150px;">Sisa Stok Cabang</th>
                    <th class="text-center pe-3" style="width: 140px;">Status Ketersediaan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stokCabangs as $stok)
                    <tr>
                        <td class="ps-3 text-center text-muted">{{ $stokCabangs->firstItem() + $loop->index }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $stok->voucher->nama_voucher }}</div>
                        </td>
                        <td>
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2 py-1">
                                {{ $stok->voucher->nama_provider }}
                            </span>
                        </td>
                        <td>{{ $stok->voucher->jenisVoucher?->nama_jenis ?? '-' }}</td>
                        <td class="text-end fw-bold text-dark">
                            Rp {{ number_format($stok->voucher->harga_jual, 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            <span class="fs-6 fw-bold {{ $stok->stok <= 5 ? 'text-danger' : 'text-dark' }}">
                                {{ number_format($stok->stok) }} Unit
                            </span>
                        </td>
                        <td class="text-center pe-3">
                            @if($stok->stok > 10)
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25"><i class="bi bi-check-circle me-1"></i>Tersedia</span>
                            @elseif($stok->stok > 0)
                                <span class="badge bg-warning bg-opacity-25 text-dark border border-warning"><i class="bi bi-exclamation-triangle me-1"></i>Hampir Habis</span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25"><i class="bi bi-x-circle me-1"></i>Kosong</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary opacity-50"></i>
                            Belum ada stok voucher yang tercatat di cabang ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-slot:footer>
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <div class="small text-muted" style="font-size: 11.5px;">
                Menampilkan <strong>{{ $stokCabangs->firstItem() ?? 0 }}</strong> - <strong>{{ $stokCabangs->lastItem() ?? 0 }}</strong> dari <strong>{{ $stokCabangs->total() }}</strong> stok voucher cabang
            </div>
            <div class="pagination-wrapper">
                @if($stokCabangs->hasPages())
                    {{ $stokCabangs->links() }}
                @else
                    <ul class="pagination">
                        <li class="page-item disabled"><span class="page-link">&laquo;</span></li>
                        <li class="page-item active"><span class="page-link">1</span></li>
                        <li class="page-item disabled"><span class="page-link">&raquo;</span></li>
                    </ul>
                @endif
            </div>
        </div>
    </x-slot:footer>
</x-card>
@endsection
