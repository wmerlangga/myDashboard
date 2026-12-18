<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserIsEmployee
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->isSupplier()) {
            // Suppliers only live in the portal
            if ($request->expectsJson() || $request->ajax() || ! $request->isMethod('GET')) {
                abort(403);
            }

            return redirect()->route('portal.home');
        }

        return $next($request);
    }
}