<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Stok Gudang Pusat
        Schema::create('stok_pusat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->unique()->constrained('vouchers')->cascadeOnDelete();
            $table->unsignedInteger('stok')->default(0);
            $table->timestamps();
        });

        // 2. Stok Cabang
        Schema::create('stok_cabangs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->constrained('cabangs')->cascadeOnDelete();
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->unsignedInteger('stok')->default(0);
            $table->timestamps();

            $table->unique(['cabang_id', 'voucher_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_cabangs');
        Schema::dropIfExists('stok_pusat');
    }
};
