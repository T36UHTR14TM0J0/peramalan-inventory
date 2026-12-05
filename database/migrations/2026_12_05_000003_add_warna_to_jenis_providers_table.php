<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_providers', function (Blueprint $table) {
            $table->string('warna', 7)->nullable()->after('nama_provider');
        });
    }

    public function down(): void
    {
        Schema::table('jenis_providers', function (Blueprint $table) {
            $table->dropColumn('warna');
        });
    }
};
