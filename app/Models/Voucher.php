<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_voucher',
        'provider_id',
        'jenis_voucher_id',
        'operator',
        'harga_modal',
        'harga_jual',
        'keterangan',
    ];

    protected $casts = [
        'harga_modal' => 'integer',
        'harga_jual' => 'integer',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(JenisProvider::class, 'provider_id');
    }

    public function jenisVoucher(): BelongsTo
    {
        return $this->belongsTo(JenisVoucher::class, 'jenis_voucher_id');
    }

    /**
     * Nama provider yang ramah tampilan (mengutamakan relasi provider_id, fallback ke operator string).
     */
    public function getNamaProviderAttribute(): string
    {
        return $this->provider?->nama_provider ?? $this->operator ?? '-';
    }
}
