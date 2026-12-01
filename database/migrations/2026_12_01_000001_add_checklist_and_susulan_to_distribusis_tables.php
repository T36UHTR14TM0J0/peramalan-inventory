<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('distribusis', function (Blueprint $table) {
            $table->string('status_penerimaan', 50)->default('Belum Diterima')->change();
            $table->text('catatan_penerimaan')->nullable()->after('status_penerimaan');
            $table->string('resolusi_selisih', 100)->nullable()->after('catatan_penerimaan');
        });

        Schema::table('distribusi_details', function (Blueprint $table) {
            $table->string('status_checklist', 30)->nullable()->after('jumlah_diterima');
            $table->text('catatan_checklist')->nullable()->after('status_checklist');
        });
    }

    public function down(): void
    {
        Schema::table('distribusi_details', function (Blueprint $table) {
            $table->dropColumn(['status_checklist', 'catatan_checklist']);
        });

        Schema::table('distribusis', function (Blueprint $table) {
            $table->dropColumn(['catatan_penerimaan', 'resolusi_selisih']);
        });
    }
};
