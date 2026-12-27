<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * DNS *.domain mengarah ke aplikasi ini, jadi tanpa penjaga setiap subdomain menampilkan salinan situs (konten ganda di
 * mesin pencari). Hanya domain utama yang melayani situs; docs.<domain> hanya dokumentasi API; sisanya dialihkan.
 */
class AlamatResmi
{
    private const JALUR_DOCS = ['/', 'robots.txt'];

    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());
        $utama = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        $docs = $host === config('app.docs_host');

        if ($docs ? in_array($request->path(), self::JALUR_DOCS, true) : ! str_ends_with($host, '.'.$utama)) {
            return $next($request);
        }
        if (! $request->isMethodSafe()) {
            return response('', 404);
        }

        return redirect()->away(rtrim((string) config('app.url'), '/').$request->getRequestUri(), 301);
    }
}
