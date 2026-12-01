<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Distribusi extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_distribusi',
        'cabang_id',
        'tanggal_pengajuan',
        'status_pengajuan',
        'catatan_penolakan',
        'tanggal_pengiriman',
        'tanggal_diterima',
        'status_penerimaan',
        'catatan_penerimaan',
        'resolusi_selisih',
        'diajukan_oleh',
        'disetujui_oleh',
        'catatan',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'datetime',
        'tanggal_pengiriman' => 'datetime',
        'tanggal_diterima' => 'datetime',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function penyetujui(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DistribusiDetail::class);
    }
}
