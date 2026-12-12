<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columnsToDrop = array_values(array_filter(
            ['metode_pembayaran', 'jumlah_bayar', 'kembalian'],
            fn (string $col) => Schema::hasColumn('penjualans', $col)
        ));

        if ($columnsToDrop !== []) {
            Schema::table('penjualans', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }

    public function down(): void
    {
        Schema::table('penjualans', function (Blueprint $table) {
            if (! Schema::hasColumn('penjualans', 'jumlah_bayar')) {
                $table->unsignedBigInteger('jumlah_bayar')->default(0)->after('total_penjualan');
            }
            if (! Schema::hasColumn('penjualans', 'kembalian')) {
                $table->unsignedBigInteger('kembalian')->default(0)->after('jumlah_bayar');
            }
            if (! Schema::hasColumn('penjualans', 'metode_pembayaran')) {
                $table->string('metode_pembayaran')->nullable()->default(null)->after('kembalian');
            }
        });
    }
};
