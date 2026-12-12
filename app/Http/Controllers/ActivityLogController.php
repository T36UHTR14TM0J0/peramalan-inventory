<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Cabang;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    // Menampilkan halaman audit trail / log aktivitas
    public function index(Request $request)
    {
        if (! auth()->user()->hasRole('Owner')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat log aktivitas.');
        }

        $query = ActivityLog::with(['user', 'cabang'])->latest('created_at');

        if ($modul = $request->input('modul')) {
            $query->where('modul', $modul);
        }

        if ($aksi = $request->input('aksi')) {
            $query->where('aksi', $aksi);
        }

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($cabangId = $request->input('cabang_id')) {
            $query->where('cabang_id', $cabangId);
        }

        if ($tanggalMulai = $request->input('tanggal_mulai')) {
            $query->whereDate('created_at', '>=', $tanggalMulai);
        }

        if ($tanggalSelesai = $request->input('tanggal_selesai')) {
            $query->whereDate('created_at', '<=', $tanggalSelesai);
        }

        if ($search = $request->input('search') ?: $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('modul', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $totalCount = ActivityLog::count();
        $logs = $query->paginate(20)->withQueryString();

        $modules = ActivityLog::whereNotNull('modul')->distinct()->pluck('modul')->sort()->values();
        $actions = ActivityLog::whereNotNull('aksi')->distinct()->pluck('aksi')->sort()->values();
        $users = User::orderBy('name')->get();
        $cabangs = Cabang::orderBy('nama_cabang')->get();

        return view('logs.index', compact('logs', 'modules', 'actions', 'users', 'cabangs', 'totalCount'));
    }

    // Menampilkan detail payload perubahan log dalam format JSON
    public function show($id)
    {
        if (! auth()->user()->hasRole('Owner')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat log aktivitas.');
        }

        $log = ActivityLog::with(['user', 'cabang'])->findOrFail($id);

        return response()->json([
            'id' => $log->id,
            'aktor' => $log->user?->name ?? 'Sistem / Tamu',
            'role' => $log->user?->role ?? 'Sistem',
            'cabang' => $log->cabang?->nama_cabang ?? 'Kantor Pusat',
            'modul' => $log->modul ?? '-',
            'aksi' => $log->aksi ?? '-',
            'deskripsi' => $log->deskripsi ?? '-',
            'perubahan' => $log->perubahan,
            'ip_address' => $log->ip_address ?? '—',
            'user_agent' => $log->user_agent ?? '—',
            'waktu' => $log->created_at ? $log->created_at->format('d M Y, H:i:s').' WIB' : '—',
        ]);
    }
}
