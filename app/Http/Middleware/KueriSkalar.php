<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Parameter query (?x=…) di situs ini selalu teks tunggal. `?level[]=1` dulu membuat (string) cast di
 * controller melempar "Array to string conversion" → 500 + stack trace di log. Kini 400 sebelum controller.
 */
class KueriSkalar
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach ($request->query->all() as $nilai) {
            if (is_array($nilai)) {
                abort(400);
            }
        }

        return $next($request);
    }
}
