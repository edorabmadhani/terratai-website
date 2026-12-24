<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** /slug/ → 301 ke /slug agar tidak ada dua URL untuk satu halaman (duplikat konten). */
class TanpaGarisMiring
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->getPathInfo();
        if ($request->isMethod('GET') && strlen($path) > 1 && str_ends_with($path, '/')) {
            $query = $request->getQueryString();

            return redirect(rtrim($path, '/').($query ? '?'.$query : ''), 301);
        }

        return $next($request);
    }
}
