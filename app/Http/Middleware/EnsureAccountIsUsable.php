<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAccountIsUsable
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user) {
            // Disabled account, or a deactivated supplier: log out (also ends a running session)
            if (! $user->is_active || ($user->isSupplier() && ! optional($user->supplier)->is_active)) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['nik' => 'Akun ini sudah dinonaktifkan. Hubungi admin.']);
            }

            // Temporary password: it must be changed before anything else
            if ($user->must_change_password && ! $request->routeIs('password.*', 'logout')) {
                return redirect()->route('password.edit')
                    ->with('status', 'Ganti password sementara kamu dulu sebelum lanjut.');
            }
        }

        return $next($request);
    }
}