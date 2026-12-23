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
            // Suppliers have no access to the internal chat
            if ($request->expectsJson() || $request->ajax() || ! $request->isMethod('GET')) {
                abort(403);
            }

            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}