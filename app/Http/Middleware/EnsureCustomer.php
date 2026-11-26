<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->hasRole('admin', 'staff', 'finance')) {
            return redirect()->route('admin.dashboard')->with('error', 'Halaman belanja hanya tersedia untuk customer.');
        }

        return $next($request);
    }
}
