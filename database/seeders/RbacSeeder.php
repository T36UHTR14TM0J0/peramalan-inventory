<?php

namespace Database\Seeders;

use App\Models\Cabang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RbacSeeder extends Seeder
{
    /**
     * Seeder data cabang awal dan pengguna default berdasarkan role.
     */
    public function run(): void
    {
        $sampleCabang = Cabang::firstOrCreate(
            ['nama_cabang' => 'Cabang Surabaya Pusat'],
            [
                'no_telepon' => '081234567890',
                'alamat_jalan' => 'Jl. Pemuda No. 45',
                'rt' => '01',
                'rw' => '02',
                'kelurahan' => 'Embong Kaliasin',
                'kecamatan' => 'Genteng',
                'kabupaten_kota' => 'Surabaya',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '60271',
            ]
        );

        Cabang::firstOrCreate(
            ['nama_cabang' => 'Cabang Malang Kota'],
            [
                'no_telepon' => '081234567891',
                'alamat_jalan' => 'Jl. Ijen No. 12',
                'rt' => '03',
                'rw' => '04',
                'kelurahan' => 'Oro-oro Dowo',
                'kecamatan' => 'Klojen',
                'kabupaten_kota' => 'Malang',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '65119',
            ]
        );

        User::firstOrCreate(
            ['email' => 'owner@wijaya.test'],
            [
                'name' => 'Bapak Wijaya (Owner)',
                'no_karyawan' => 'OWN-001',
                'password' => Hash::make('owner123'),
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1980-05-15',
                'alamat' => 'Jl. Kertajaya Indah No. 88, Surabaya',
                'no_hp' => '081122334455',
                'role' => 'Owner',
                'cabang_id' => null,
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@wijaya.test'],
            [
                'name' => 'Admin Operasional Pusat',
                'no_karyawan' => 'ADM-001',
                'password' => Hash::make('admin123'),
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Sidoarjo',
                'tanggal_lahir' => '1992-08-20',
                'alamat' => 'Jl. Pahlawan No. 10, Sidoarjo',
                'no_hp' => '081298765432',
                'role' => 'Admin Pusat',
                'cabang_id' => null,
            ]
        );

        User::firstOrCreate(
            ['email' => 'karyawan1@wijaya.test'],
            [
                'name' => 'Budi Santoso (Karyawan SBY)',
                'no_karyawan' => 'KRY-001',
                'password' => Hash::make('karyawan123'),
                'jenis_kelamin' => 'L',
                'tempat_lahir' => 'Surabaya',
                'tanggal_lahir' => '1998-11-10',
                'alamat' => 'Jl. Ngagel Rejo No. 5, Surabaya',
                'no_hp' => '081345678901',
                'role' => 'Karyawan Cabang',
                'cabang_id' => $sampleCabang->id,
            ]
        );
    }
}
