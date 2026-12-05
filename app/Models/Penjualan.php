<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penjualan extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_penjualan',
        'tanggal_penjualan',
        'tipe_penjualan',
        'cabang_id',
        'user_id',
        'total_penjualan',
        'jumlah_bayar',
        'kembalian',
        'metode_pembayaran',
        'catatan',
    ];

    protected $casts = [
        'tanggal_penjualan' => 'datetime',
        'total_penjualan' => 'integer',
        'jumlah_bayar' => 'integer',
        'kembalian' => 'integer',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(PenjualanDetail::class);
    }
}
