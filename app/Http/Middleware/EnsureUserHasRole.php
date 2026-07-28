<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserHasRole
{
    /**
     * Contoh pemakaian di route: ->middleware('role:administrator')
     * Bisa juga lebih dari satu role: ->middleware('role:administrator,manager')
     */
    public function handle(Request $request, Closure $next, ...$allowedSlugs)
    {
        $user = $request->user();

        if (! $user || ! $user->role || ! in_array($user->role->slug, $allowedSlugs, true)) {
            abort(403, 'Kamu tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }
}
