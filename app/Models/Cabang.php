<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cabang extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_cabang',
        'alamat_jalan',
        'rt',
        'rw',
        'kelurahan',
        'kecamatan',
        'kabupaten_kota',
        'provinsi',
        'kode_pos',
        'alamat',
        'no_telepon',
        'status',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function getAlamatLengkapAttribute(): string
    {
        if ($this->alamat_jalan) {
            $parts = [
                $this->alamat_jalan,
                ($this->rt || $this->rw) ? 'RT '.($this->rt ?: '-').'/RW '.($this->rw ?: '-') : null,
                $this->kelurahan ? 'Kel. '.$this->kelurahan : null,
                $this->kecamatan ? 'Kec. '.$this->kecamatan : null,
                $this->kabupaten_kota,
                $this->provinsi,
                $this->kode_pos,
            ];

            return implode(', ', array_filter($parts));
        }

        return $this->alamat ?: '-';
    }
}
