@props([
    'id' => 'deleteConfirmModal',
    'title' => 'Konfirmasi Hapus Data',
    'message' => 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini permanen dan tidak dapat dibatalkan.',
])

<!-- REUSABLE SWEETALERT2 DELETE CONFIRMATION -->
@include('layouts.sweetalert')
