<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'))
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
        }

        if (! $user->hasPermission($permission)) {
            abort(403, "Akses ditolak: Anda tidak memiliki izin [{$permission}] untuk melakukan aksi ini.");
        }

        return $next($request);
    }
}
