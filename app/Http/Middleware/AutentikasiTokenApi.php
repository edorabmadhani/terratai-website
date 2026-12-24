<?php

namespace App\Http\Middleware;

use App\Models\TokenApi;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer token untuk /api/v1 dan /mcp. Tanpa sesi/cookie. Token ditolak bila dicabut, kedaluwarsa,
 * atau pemiliknya diblokir, profilnya belum lengkap, atau tidak lagi punya akses panel pengurus.
 */
class AutentikasiTokenApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = TokenApi::cari((string) $request->bearerToken());
        $pemilik = $token?->pemilik;

        // Token scope "ai" (extension PWT AI) tidak pernah berlaku di API/MCP panel
        if (! $token || ! $token->aktif() || in_array('ai', $token->izin ?? [], true) || ! $pemilik || $pemilik->diblokir_at || ! $pemilik->profilLengkap() || ! $pemilik->can('akses-admin')) {
            return response()->json(['ok' => false, 'galat' => ['kode' => 'token_tidak_sah', 'pesan' => 'Token API tidak ada, salah, dicabut, kedaluwarsa, atau pemiliknya tidak lagi berhak.']], 401)
                // resource_metadata: klien MCP (claude.ai) menemukan server OAuth dari sini (RFC 9728)
                ->header('WWW-Authenticate', 'Bearer resource_metadata="'.url('/.well-known/oauth-protected-resource/mcp').'"')->header('Cache-Control', 'no-store');
        }

        Auth::setUser($pemilik);
        $request->setUserResolver(fn () => $pemilik);
        $request->attributes->set('token_api', $token);

        // Catat pemakaian paling sering sekali per menit (hemat tulis ke database)
        if (! $token->terakhir_dipakai_at || $token->terakhir_dipakai_at->lt(now()->subMinute())) {
            $token->forceFill(['terakhir_dipakai_at' => now(), 'terakhir_ip' => $request->ip()])->saveQuietly();
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
