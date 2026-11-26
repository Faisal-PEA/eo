<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        if (auth()->user()->isSuspended()) {
            abort(403, 'Akun Anda sedang ditangguhkan. Hubungi administrator.');
        }

        if ($roles !== [] && ! in_array(auth()->user()->role, $roles, true)) {
            abort(403, 'Akses ditolak: peran akun Anda tidak memiliki izin untuk halaman ini.');
        }

        return $next($request);
    }
}
