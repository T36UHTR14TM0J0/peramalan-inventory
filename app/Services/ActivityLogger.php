<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class ActivityLogger
{
    /**
     * Catat aktivitas ke database activity_logs.
     */
    public static function log(
        string $modul,
        string $aksi,
        string $deskripsi,
        ?array $perubahan = null,
        ?int $userId = null,
        ?int $cabangId = null
    ): ActivityLog {
        $user = Auth::user();

        return ActivityLog::create([
            'user_id' => $userId ?? $user?->id,
            'cabang_id' => $cabangId ?? $user?->cabang_id,
            'modul' => $modul,
            'aksi' => strtoupper($aksi),
            'deskripsi' => $deskripsi,
            'perubahan' => $perubahan,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'created_at' => now(),
        ]);
    }
}
