<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisVoucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_jenis',
        'jumlah',
        'masa_aktif',
        'deskripsi',
    ];

    protected $casts = [
        'masa_aktif' => 'integer',
    ];

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class, 'jenis_voucher_id');
    }
}
