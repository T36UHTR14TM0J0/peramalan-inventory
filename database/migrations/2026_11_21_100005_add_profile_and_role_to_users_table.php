<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('no_karyawan')->nullable()->unique()->after('id');
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable()->after('password');
            $table->string('tempat_lahir')->nullable()->after('jenis_kelamin');
            $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            $table->text('alamat')->nullable()->after('tanggal_lahir');
            $table->string('no_hp')->nullable()->after('alamat');
            $table->foreignId('role_id')->nullable()->after('no_hp')->constrained('roles')->nullOnDelete();
            $table->foreignId('cabang_id')->nullable()->after('role_id')->constrained('cabangs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropForeign(['cabang_id']);
            $table->dropColumn([
                'no_karyawan',
                'jenis_kelamin',
                'tempat_lahir',
                'tanggal_lahir',
                'alamat',
                'no_hp',
                'role_id',
                'cabang_id',
            ]);
        });
    }
};
