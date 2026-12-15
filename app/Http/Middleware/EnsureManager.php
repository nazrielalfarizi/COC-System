<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Halaman khusus SE2K Mgr (mis. Pengaturan) */
class EnsureManager
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isManager(), 403, 'Halaman ini hanya untuk SE2K Mgr.');

        return $next($request);
    }
}
