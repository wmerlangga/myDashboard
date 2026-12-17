<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use App\Models\Menu;
use App\Models\Message;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        // @canmenu('route.menu', 'delete') ... @endcanmenu
        // Param ke-3 opsional (true = strict, sama seperti middleware 'permission:...,strict').
        Blade::if('canmenu', function ($menu, $action, $strict = false) {
            $user = auth()->user();

            return $user && $user->canMenu($menu, $action, (bool) $strict);
        });

        // Bagikan data menu sidebar (nested + terfilter sesuai role user) ke semua view yang pakai layouts.app
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();

            $menus = Menu::whereNull('parent_id')
                ->where('is_active', true)
                ->visibleTo($user)
                ->with(['children' => function ($q) use ($user) {
                    $q->where('is_active', true)->visibleTo($user)->orderBy('order');
                }])
                ->orderBy('order')
                ->get()
                // Buang menu induk yang jadi dropdown kosong: gak punya link sendiri
                // DAN semua submenu-nya kefilter habis karena role.
                ->filter(function ($menu) {
                    return $menu->children->isNotEmpty() || $menu->route_name || $menu->url;
                })
                ->values();

            $view->with('menus', $menus);
            $view->with('breadcrumbs', $this->buildBreadcrumbs());
            $view->with('unreadChatCount', $this->unreadChatCount($user));
        });
    }

    /**
     * Total pesan belum dibaca dari SEMUA lawan bicara (buat badge di navbar).
     * Dihitung server-side biar badge langsung bener pas halaman pertama kali
     * kebuka, gak nunggu fetch() JS yang bisa aja gagal diam-diam.
     */
    private function unreadChatCount($user): int
    {
        if (! $user) {
            return 0;
        }

        return Message::whereIn('conversation_id', function ($query) use ($user) {
            $query->select('id')->from('conversations')
                ->where('user_one_id', $user->id)
                ->orWhere('user_two_id', $user->id);
        })
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    /**
     * Susun breadcrumb dari hierarki tabel `menus`, berdasarkan route yang lagi aktif.
     * Mis. kalau lagi di admin.menus.index -> "Manajemen > Menu".
     * Halaman tambah/edit bukan menu sendiri, jadi dicari menu induknya lewat nama route
     * (admin.users.edit -> admin.users.index) lalu nama halamannya ditambah di ujung:
     * "Master > Karyawan > Edit".
     */
    private function buildBreadcrumbs()
    {
        $routeName = optional(request()->route())->getName();

        if (! $routeName) {
            return collect();
        }

        $activeMenu = Menu::where('route_name', $routeName)->first();
        $pageLabel = null;

        if (! $activeMenu) {
            $segments = explode('.', $routeName);

            // Coba dari prefix terpanjang: admin.menus.permissions.edit -> admin.menus.permissions.index,
            // lalu admin.menus.index, dst.
            for ($i = count($segments) - 1; $i >= 1; $i--) {
                $prefix = implode('.', array_slice($segments, 0, $i));
                $activeMenu = Menu::where('route_name', $prefix.'.index')->first();

                if ($activeMenu) {
                    $pageLabel = $this->pageLabel(implode('.', array_slice($segments, $i)));
                    break;
                }
            }
        }

        if (! $activeMenu) {
            return collect();
        }

        $chain = collect();
        $node = $activeMenu;

        while ($node) {
            $chain->prepend($node);
            $node = $node->parent_id ? Menu::find($node->parent_id) : null;
        }

        if ($pageLabel) {
            // Bukan model Menu: cukup name + route_name (kosong = tampil sebagai teks, bukan link)
            $chain->push((object) ['name' => $pageLabel, 'route_name' => null]);
        }

        return $chain;
    }

    /**
     * Nama halaman di ujung breadcrumb, dari akhiran nama route (mis. "create" -> "Tambah").
     */
    private function pageLabel(string $suffix): string
    {
        $labels = [
            'create' => 'Add',
            'edit' => 'Edit',
            'show' => 'Detail',
            'permissions.edit' => 'Permission',
        ];

        return $labels[$suffix] ?? ucfirst(str_replace(['.', '_', '-'], ' ', $suffix));
    }
}
