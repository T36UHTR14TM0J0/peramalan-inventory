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
        $menus = $this->getMenusForRole($user?->role_id);

        $view->with('sidebarMenus', $menus);
        $view->with('currentUser', $user);
    }

    /**
     * Ambil menu berdasarkan hak akses role user.
     */
    public function getMenusForRole(?int $roleId)
    {
        if ($roleId) {
            // Ambil menu berdasarkan hak akses role user yang sedang login.
            // Menu induk (topLevel) ditampilkan jika role user memiliki akses langsung ke menu tersebut
            // ATAU memiliki akses ke salah satu sub-menu (children) aktif di dalamnya.
            return Menu::with(['children' => function ($q) use ($roleId) {
                $q->active()
                    ->whereHas('roles', fn ($rq) => $rq->where('roles.id', $roleId))
                    ->orderBy('urutan');
            }])
                ->topLevel()
                ->active()
                ->where(function ($query) use ($roleId) {
                    $query->whereHas('roles', fn ($q) => $q->where('roles.id', $roleId))
                        ->orWhereHas('children', function ($cq) use ($roleId) {
                            $cq->active()->whereHas('roles', fn ($rq) => $rq->where('roles.id', $roleId));
                        });
                })
                ->orderBy('urutan')
                ->get()
                ->filter(function ($menu) {
                    // Jika menu adalah kategori/induk tanpa rute langsung dan seluruh sub-menunya kosong untuk role ini, sembunyikan
                    if (empty($menu->route_name) && $menu->children->isEmpty()) {
                        return false;
                    }

                    return true;
                });
        }

        // Jika guest / publik, tampilkan menu top-level aktif
        return Menu::with(['children' => function ($q) {
            $q->active()->orderBy('urutan');
        }])
            ->topLevel()
            ->active()
            ->get();
    }
}
