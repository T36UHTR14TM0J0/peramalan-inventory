<?php

namespace App\Services;

use App\Models\Distribusi;
use App\Models\NotificationRead;
use App\Models\StokCabang;
use App\Models\StokPusat;
use App\Models\User;

class NotificationService
{
    /**
     * Ambil seluruh notifikasi operasional kontekstual sesuai role pengguna yang sedang login.
     */
    public function getNotificationsForUser(?User $user): array
    {
        if (! $user) {
            return [
                'count' => 0,
                'has_critical' => false,
                'items' => [],
                'timestamp' => now()->format('H:i').' WIB',
            ];
        }

        $items = [];

        // 1. Cabang Karyawan: Notifikasi khusus untuk cabang penugasannya
        if ($user->hasRole('Karyawan Cabang') && $user->cabang_id) {
            $items = array_merge(
                $items,
                $this->getBranchInTransitNotifications($user->cabang_id),
                $this->getBranchCriticalStockNotifications($user->cabang_id),
                $this->getBranchStatusUpdateNotifications($user->cabang_id)
            );
        }
        // 2. Admin Pusat: Notifikasi persetujuan permohonan cabang, stok gudang pusat, dan konfirmasi penerimaan
        elseif ($user->hasRole('Admin Pusat')) {
            $items = array_merge(
                $items,
                $this->getPendingApprovalNotifications(),
                $this->getCentralCriticalStockNotifications(),
                $this->getBranchReceivedNotifications()
            );
        }
        // 3. Owner: Pengawasan menyeluruh (Permohonan pending, stok pusat kritis, dan pengiriman berjalan)
        elseif ($user->hasRole('Owner')) {
            $items = array_merge(
                $items,
                $this->getPendingApprovalNotifications(),
                $this->getCentralCriticalStockNotifications(),
                $this->getAllInTransitNotifications()
            );
        } else {
            // Role default / Super Admin: ambil ringkasan permohonan dan stok
            $items = array_merge(
                $items,
                $this->getPendingApprovalNotifications(),
                $this->getCentralCriticalStockNotifications()
            );
        }

        // Filter notifikasi yang sudah dibaca oleh pengguna ini
        $readKeys = NotificationRead::where('user_id', $user->id)
            ->pluck('notification_key')
            ->all();

        if ($readKeys !== []) {
            $readMap = array_flip($readKeys);
            $items = array_values(array_filter($items, fn ($item) => ! isset($readMap[$item['id'] ?? ''])));
        }

        // Urutkan notifikasi: Prioritas Danger -> Warning -> Info -> Success
        $priorityWeight = ['danger' => 1, 'warning' => 2, 'info' => 3, 'success' => 4];
        usort($items, function ($a, $b) use ($priorityWeight) {
            $pA = $priorityWeight[$a['type']] ?? 5;
            $pB = $priorityWeight[$b['type']] ?? 5;

            return $pA <=> $pB;
        });

        $count = count($items);
        $hasCritical = collect($items)->contains(fn ($it) => in_array($it['type'], ['danger', 'warning']));

        return [
            'count' => $count,
            'has_critical' => $hasCritical,
            'items' => array_slice($items, 0, 10), // Maksimal tampilkan 10 notifikasi terpenting
            'timestamp' => now()->format('H:i').' WIB',
        ];
    }

    /**
     * Permohonan distribusi baru yang menunggu konfirmasi pusat.
     */
    protected function getPendingApprovalNotifications(): array
    {
        $list = Distribusi::with('cabang')
            ->where('status_pengajuan', 'Menunggu Konfirmasi')
            ->latest('tanggal_pengajuan')
            ->take(4)
            ->get();

        $notifications = [];
        foreach ($list as $dst) {
            $namaCabang = $dst->cabang?->nama_cabang ?? 'Cabang';
            $notifications[] = [
                'id' => 'dist-pending-'.$dst->id,
                'type' => 'warning',
                'badge' => 'Menunggu Persetujuan',
                'badge_class' => 'badge-soft-warning',
                'icon' => 'bi-hourglass-split',
                'title' => 'Permohonan Stok Masuk',
                'message' => "Cabang {$namaCabang} mengajukan permohonan stok [{$dst->kode_distribusi}].",
                'time' => $dst->tanggal_pengajuan ? $dst->tanggal_pengajuan->diffForHumans() : 'Menunggu',
                'url' => route('distribusi.show', $dst->id),
                'action_label' => 'Tinjau Sekarang',
            ];
        }

        return $notifications;
    }

    /**
     * Peringatan stok gudang pusat menipis / kritis.
     */
    protected function getCentralCriticalStockNotifications(): array
    {
        $lowStocks = StokPusat::with('voucher')
            ->where('stok', '<=', 25)
            ->orderBy('stok', 'asc')
            ->take(4)
            ->get();

        $notifications = [];
        foreach ($lowStocks as $sp) {
            $namaVoucher = $sp->voucher?->nama_voucher ?? 'Voucher';
            $notifications[] = [
                'id' => 'stok-pusat-low-'.$sp->id,
                'type' => 'danger',
                'badge' => 'Stok Kritis',
                'badge_class' => 'badge-soft-danger',
                'icon' => 'bi-exclamation-triangle-fill',
                'title' => 'Stok Gudang Pusat Menipis',
                'message' => "Persediaan [{$namaVoucher}] tersisa {$sp->stok} unit di gudang pusat.",
                'time' => 'Batas Kritis',
                'url' => route('pembelian.create', ['voucher_id' => $sp->voucher_id]),
                'action_label' => 'Restock Barang Masuk',
            ];
        }

        return $notifications;
    }

    /**
     * Paket distribusi yang sedang dikirim menuju cabang tertentu.
     */
    protected function getBranchInTransitNotifications(int $cabangId): array
    {
        $inTransit = Distribusi::where('cabang_id', $cabangId)
            ->whereNotNull('tanggal_pengiriman')
            ->where('status_penerimaan', '!=', 'Sudah Diterima')
            ->latest('tanggal_pengiriman')
            ->take(3)
            ->get();

        $notifications = [];
        foreach ($inTransit as $dst) {
            $notifications[] = [
                'id' => 'dist-transit-'.$dst->id,
                'type' => 'info',
                'badge' => 'Dalam Pengiriman',
                'badge_class' => 'badge-soft-info',
                'icon' => 'bi-truck',
                'title' => 'Paket Pengiriman Menuju Toko',
                'message' => "Paket [{$dst->kode_distribusi}] telah dikirim oleh Pusat. Harap verifikasi fisik saat tiba.",
                'time' => $dst->tanggal_pengiriman ? $dst->tanggal_pengiriman->diffForHumans() : 'Sedang Dikirim',
                'url' => route('distribusi.show', $dst->id),
                'action_label' => 'Konfirmasi Fisik',
            ];
        }

        return $notifications;
    }

    /**
     * Peringatan stok cabang tertentu yang menipis di etalase.
     */
    protected function getBranchCriticalStockNotifications(int $cabangId): array
    {
        $lowStocks = StokCabang::with('voucher')
            ->where('cabang_id', $cabangId)
            ->where('stok', '<=', 10)
            ->orderBy('stok', 'asc')
            ->take(4)
            ->get();

        $notifications = [];
        foreach ($lowStocks as $sc) {
            $namaVoucher = $sc->voucher?->nama_voucher ?? 'Voucher';
            $notifications[] = [
                'id' => 'stok-cabang-low-'.$sc->id,
                'type' => 'danger',
                'badge' => 'Etalase Kritis',
                'badge_class' => 'badge-soft-danger',
                'icon' => 'bi-shop',
                'title' => 'Stok Etalase Cabang Menipis',
                'message' => "Stok [{$namaVoucher}] di etalase Anda tinggal {$sc->stok} unit. Segera ajukan permohonan ke pusat.",
                'time' => 'Perlu Restock',
                'url' => route('distribusi.create', ['voucher_id' => $sc->voucher_id]),
                'action_label' => 'Ajukan Permohonan',
            ];
        }

        return $notifications;
    }

    /**
     * Notifikasi pembaruan status permohonan cabang (Disetujui/Ditolak).
     */
    protected function getBranchStatusUpdateNotifications(int $cabangId): array
    {
        $list = Distribusi::where('cabang_id', $cabangId)
            ->whereIn('status_pengajuan', ['Dikonfirmasi', 'Ditolak'])
            ->whereNull('tanggal_pengiriman')
            ->latest('updated_at')
            ->take(3)
            ->get();

        $notifications = [];
        foreach ($list as $dst) {
            $isApproved = $dst->status_pengajuan === 'Dikonfirmasi';
            $notifications[] = [
                'id' => 'dist-update-'.$dst->id,
                'type' => $isApproved ? 'success' : 'warning',
                'badge' => $dst->status_pengajuan,
                'badge_class' => $isApproved ? 'badge-soft-success' : 'badge-soft-warning',
                'icon' => $isApproved ? 'bi-check2-circle' : 'bi-x-circle',
                'title' => "Permohonan Stok {$dst->status_pengajuan}",
                'message' => $isApproved
                    ? "Permohonan [{$dst->kode_distribusi}] telah disetujui pusat dan siap dikemas."
                    : "Permohonan [{$dst->kode_distribusi}] ditolak: ".($dst->catatan_penolakan ?: 'Stok belum dapat diproses.'),
                'time' => $dst->updated_at ? $dst->updated_at->diffForHumans() : 'Terkini',
                'url' => route('distribusi.show', $dst->id),
                'action_label' => 'Lihat Detail',
            ];
        }

        return $notifications;
    }

    /**
     * Konfirmasi penerimaan cabang yang sudah selesai (untuk Admin Pusat).
     */
    protected function getBranchReceivedNotifications(): array
    {
        $list = Distribusi::with('cabang')
            ->where('status_penerimaan', 'Sudah Diterima')
            ->whereNotNull('tanggal_diterima')
            ->latest('tanggal_diterima')
            ->take(3)
            ->get();

        $notifications = [];
        foreach ($list as $dst) {
            $namaCabang = $dst->cabang?->nama_cabang ?? 'Cabang';
            $notifications[] = [
                'id' => 'dist-received-'.$dst->id,
                'type' => 'success',
                'badge' => 'Selesai Diterima',
                'badge_class' => 'badge-soft-success',
                'icon' => 'bi-check-all',
                'title' => 'Pengiriman Telah Diterima',
                'message' => "Cabang {$namaCabang} telah mengonfirmasi penerimaan fisik voucher [{$dst->kode_distribusi}].",
                'time' => $dst->tanggal_diterima ? $dst->tanggal_diterima->diffForHumans() : 'Selesai',
                'url' => route('distribusi.show', $dst->id),
                'action_label' => 'Lihat Berita Acara',
            ];
        }

        return $notifications;
    }

    /**
     * Seluruh pengiriman berjalan (untuk Owner).
     */
    protected function getAllInTransitNotifications(): array
    {
        $list = Distribusi::with('cabang')
            ->whereNotNull('tanggal_pengiriman')
            ->where('status_penerimaan', '!=', 'Sudah Diterima')
            ->latest('tanggal_pengiriman')
            ->take(3)
            ->get();

        $notifications = [];
        foreach ($list as $dst) {
            $namaCabang = $dst->cabang?->nama_cabang ?? 'Cabang';
            $notifications[] = [
                'id' => 'owner-transit-'.$dst->id,
                'type' => 'info',
                'badge' => 'Dalam Logistik',
                'badge_class' => 'badge-soft-info',
                'icon' => 'bi-box-seam',
                'title' => 'Pengiriman Paket ke Cabang',
                'message' => "Paket [{$dst->kode_distribusi}] sedang diantar ke Cabang {$namaCabang}.",
                'time' => $dst->tanggal_pengiriman ? $dst->tanggal_pengiriman->diffForHumans() : 'Perjalanan',
                'url' => route('distribusi.show', $dst->id),
                'action_label' => 'Pantau Distribusi',
            ];
        }

        return $notifications;
    }
}
