<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DistribusiDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'distribusi_id',
        'voucher_id',
        'jumlah_diminta',
        'jumlah_dikirim',
        'jumlah_diterima',
        'status_checklist',
        'catatan_checklist',
    ];

    protected $casts = [
        'jumlah_diminta' => 'integer',
        'jumlah_dikirim' => 'integer',
        'jumlah_diterima' => 'integer',
    ];

    public function distribusi(): BelongsTo
    {
        return $this->belongsTo(Distribusi::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }
}
