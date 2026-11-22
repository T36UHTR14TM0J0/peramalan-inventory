<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokPusat extends Model
{
    use HasFactory;

    protected $table = 'stok_pusat';

    protected $fillable = [
        'voucher_id',
        'stok',
    ];

    protected $casts = [
        'stok' => 'integer',
    ];

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }
}
