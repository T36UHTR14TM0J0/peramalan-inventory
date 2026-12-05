<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisProvider extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_provider',
        'warna',
    ];

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class, 'provider_id');
    }
}
