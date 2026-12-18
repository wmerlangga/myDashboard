<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserIsSupplier
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user() && $request->user()->isSupplier(), 403);

        return $next($request);
    }
}