<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distribusi_stoks', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pengiriman')->unique();
            $table->string('cabang_tujuan');
            $table->string('nama_voucher');
            $table->unsignedInteger('jumlah_dikirim');
            $table->unsignedInteger('jumlah_diterima')->nullable();
            $table->dateTime('waktu_pengiriman');
            $table->string('status')->default('Menunggu');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribusi_stoks');
    }
};
