<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembelian extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_pembelian',
        'tanggal_pembelian',
        'pemasok_id',
        'user_id',
        'total_pembelian',
        'bukti_struk',
        'catatan',
    ];

    protected $casts = [
        'tanggal_pembelian' => 'datetime',
        'total_pembelian' => 'integer',
    ];

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(PembelianDetail::class);
    }
}
