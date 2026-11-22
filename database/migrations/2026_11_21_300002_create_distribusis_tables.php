<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Header Distribusi Stok
        Schema::create('distribusis', function (Blueprint $table) {
            $table->id();
            $table->string('kode_distribusi')->unique();
            $table->foreignId('cabang_id')->constrained('cabangs')->restrictOnDelete();
            $table->dateTime('tanggal_pengajuan');
            $table->enum('status_pengajuan', ['Menunggu Konfirmasi', 'Dikonfirmasi', 'Ditolak'])->default('Menunggu Konfirmasi');
            $table->text('catatan_penolakan')->nullable();
            $table->dateTime('tanggal_pengiriman')->nullable();
            $table->dateTime('tanggal_diterima')->nullable();
            $table->enum('status_penerimaan', ['Belum Diterima', 'Sudah Diterima'])->default('Belum Diterima');
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // Detail Distribusi
        Schema::create('distribusi_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribusi_id')->constrained('distribusis')->cascadeOnDelete();
            $table->foreignId('voucher_id')->constrained('vouchers')->restrictOnDelete();
            $table->unsignedInteger('jumlah_diminta');
            $table->unsignedInteger('jumlah_dikirim')->nullable();
            $table->unsignedInteger('jumlah_diterima')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribusi_details');
        Schema::dropIfExists('distribusis');
    }
};
