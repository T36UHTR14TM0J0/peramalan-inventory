<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->string('operator')->nullable()->change();
            $table->foreignId('provider_id')->nullable()->after('nama_voucher')->constrained('jenis_providers')->nullOnDelete();
            $table->foreignId('jenis_voucher_id')->nullable()->after('provider_id')->constrained('jenis_vouchers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropForeign(['provider_id']);
            $table->dropForeign(['jenis_voucher_id']);
            $table->dropColumn(['provider_id', 'jenis_voucher_id']);
        });
    }
};
