<?php

namespace App\Http\View\Composers;

use App\Models\Menu;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SidebarComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();

        if ($user && $user->role_id) {
            $roleId = $user->role_id;

            // Ambil menu berdasarkan hak akses role user yang sedang login
            $menus = Menu::with(['children' => function ($q) use ($roleId) {
                $q->active()
                    ->whereHas('roles', fn ($rq) => $rq->where('roles.id', $roleId))
                    ->orderBy('urutan');
            }])
                ->topLevel()
                ->active()
                ->whereHas('roles', fn ($q) => $q->where('roles.id', $roleId))
                ->get();
        } else {
            // Jika guest / publik, tampilkan menu top-level aktif
            $menus = Menu::with(['children' => function ($q) {
                $q->active()->orderBy('urutan');
            }])
                ->topLevel()
                ->active()
                ->get();
        }

        $view->with('sidebarMenus', $menus);
        $view->with('currentUser', $user);
    }
}
