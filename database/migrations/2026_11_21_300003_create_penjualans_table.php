<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Header Penjualan (Pusat & Cabang)
        Schema::create('penjualans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_penjualan')->unique();
            $table->dateTime('tanggal_penjualan');
            $table->enum('tipe_penjualan', ['Pusat', 'Cabang'])->default('Cabang');
            $table->foreignId('cabang_id')->nullable()->constrained('cabangs')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('total_penjualan')->default(0);
            $table->string('metode_pembayaran')->default('Tunai');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        // Detail Penjualan
        Schema::create('penjualan_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_id')->constrained('penjualans')->cascadeOnDelete();
            $table->foreignId('voucher_id')->constrained('vouchers')->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->unsignedBigInteger('harga_jual');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penjualan_details');
        Schema::dropIfExists('penjualans');
    }
};
