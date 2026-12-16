<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureMenuPermission
{
    /**
     * Pakai di route: ->middleware('permission:nama.route.menu,aksi')
     *
     * Contoh:
     *   Route::get('/po', ...)->middleware('permission:po.index,view');
     *   Route::post('/po', ...)->middleware('permission:po.index,add');
     *   Route::put('/po/{po}', ...)->middleware('permission:po.index,edit');
     *   Route::delete('/po/{po}', ...)->middleware('permission:po.index,delete');
     *
     * Parameter pertama = route_name milik menu di tabel `menus` (atau id menu).
     * Aksi = add | edit | view | delete (default: view).
     * Parameter ketiga opsional: 'strict' -> kalau menu belum pernah diatur permission-nya,
     * non-admin DITOLAK (tanpa strict, menu yang belum diatur dianggap terbuka).
     * Administrator selalu lolos.
     */
    public function handle(Request $request, Closure $next, $menu, $action = 'view', $mode = null)
    {
        $user = $request->user();

        if (! $user || ! $user->canMenu($menu, $action, $mode === 'strict')) {
            abort(403, 'Kamu tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }
}
