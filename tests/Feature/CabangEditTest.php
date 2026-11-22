<?php

use App\Models\Cabang;
use App\Models\User;

function dataCabang(array $overrides = []): array
{
    return array_merge([
        'nama_cabang' => 'Cabang Cikampek',
        'alamat_jalan' => 'Jalan Merdeka No. 12',
        'rt' => '001',
        'rw' => '002',
        'kelurahan' => 'Cikampek',
        'kecamatan' => 'Cikampek',
        'kabupaten_kota' => 'Karawang',
        'provinsi' => 'Jawa Barat',
        'kode_pos' => '41373',
        'no_telepon' => '081234567890',
    ], $overrides);
}

test('halaman edit cabang menampilkan form yang terisi', function () {
    $this->withoutVite();

    $admin = User::where('email', 'admin@wijaya.test')->first();
    $cabang = Cabang::create(dataCabang());

    $this->actingAs($admin)->get(route('cabang.edit', $cabang->id))
        ->assertOk()
        ->assertSee('action="'.route('cabang.update', $cabang->id).'"', false)
        ->assertSee('value="Cabang Cikampek"', false)
        ->assertSee('value="Jalan Merdeka No. 12"', false)
        ->assertSee('value="41373"', false)
        ->assertSee('value="081234567890"', false);
});

test('edit cabang menyimpan perubahan', function () {
    $admin = User::where('email', 'admin@wijaya.test')->first();
    $cabang = Cabang::create(dataCabang());

    $this->actingAs($admin)->put(route('cabang.update', $cabang->id), dataCabang([
        'nama_cabang' => 'Cabang Cikampek Baru',
        'alamat_jalan' => 'Jalan Sudirman No. 5',
    ]))->assertRedirect('/cabang');

    $this->assertDatabaseHas('cabangs', [
        'id' => $cabang->id,
        'nama_cabang' => 'Cabang Cikampek Baru',
        'alamat_jalan' => 'Jalan Sudirman No. 5',
    ]);
});
