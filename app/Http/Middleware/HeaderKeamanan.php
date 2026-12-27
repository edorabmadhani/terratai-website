<?php

namespace App\Http\Middleware;

use App\Support\Situs;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua halaman web.
 * CSP ketat: semua aset dari domain sendiri (font & ikon dibundel), tanpa skrip/gaya inline.
 * Menambah domain eksternal (analytics, gateway pembayaran) = ubah CSP di sini.
 */
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h = $response->headers;

        // Berkas unggahan yang disajikan langsung (BerkasLomba::respons/responsBaca) membawa CSP sendiri yang lebih ketat
        // ("sandbox…" atau "default-src 'none'…"): jangan ditimpa
        $cspBerkas = (string) $h->get('Content-Security-Policy');
        if (! str_starts_with($cspBerkas, 'sandbox') && ! str_starts_with($cspBerkas, "default-src 'none'")) {
            $h->set('Content-Security-Policy', $this->csp());
        }
        // Jangan bocorkan versi PHP (expose_php di server tidak bisa diubah dari .user.ini)
        $h->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        if (app()->isProduction() && $request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if (app(Situs::class)->disembunyikan()) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }
        // Speculation Rules (prefetch tautan saat disorot, GeoController::spekulasi): lewat header karena CSP melarang
        // <script type="speculationrules"> inline. Hanya halaman HTML; Content-Type kosong = view (diisi text/html saat dikirim).
        $jenis = (string) $h->get('Content-Type');
        if (! $response->isRedirection() && $request->getHost() !== config('app.docs_host') && ($jenis === '' || str_starts_with($jenis, 'text/html'))) {
            $h->set('Speculation-Rules', '"'.route('spekulasi', absolute: false).'"');
        }

        return $response;
    }

    private function csp(): string
    {
        $skrip = "'self'";
        $gaya = "'self'";
        $sambung = "'self'";
        $gambar = "'self' data: https://lh3.googleusercontent.com";
        // Google Analytics 4 (hanya jika ID diisi di Pengaturan)
        if (app(Situs::class)->ga4_id) {
            $skrip .= ' https://www.googletagmanager.com';
            $sambung .= ' https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com';
            $gambar .= ' https://*.google-analytics.com https://*.googletagmanager.com';
        }
        // `npm run dev`: Vite menyuntik CSS lewat <style> dan memakai websocket. Hanya lokal.
        if (app()->isLocal() && Vite::isRunningHot()) {
            $hot = rtrim((string) file_get_contents(public_path('hot')));
            $ws = preg_replace('#^http#', 'ws', $hot);
            $skrip .= " {$hot}";
            $gaya .= " {$hot} 'unsafe-inline'";
            $sambung .= " {$hot} {$ws}";
        }

        return "default-src 'self'; script-src {$skrip}; style-src {$gaya}; font-src 'self' data:; "
            ."img-src {$gambar}; connect-src {$sambung}; "
            ."object-src 'none'; base-uri 'self'; form-action 'self' https://accounts.google.com; frame-ancestors 'self'";
    }
}
