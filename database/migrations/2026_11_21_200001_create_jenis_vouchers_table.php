<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('nama_jenis')->unique();
            $table->string('jumlah')->nullable(); // Misal: 5 GB, 10 GB, Pulsa 50rb
            $table->unsignedInteger('masa_aktif')->nullable(); // Dalam satuan hari, misal: 30
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_vouchers');
    }
};
