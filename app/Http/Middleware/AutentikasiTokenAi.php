<?php

namespace App\Http\Middleware;

use App\Models\TokenApi;
use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Token OAuth scope "ai" (extension PWT AI). Hanya untuk /api/ai/*, tidak pernah untuk API/MCP panel. */
/** Menandai middleware autentikasi: prioritas Laravel menjalankannya SEBELUM throttle (batas per anggota). */
class AutentikasiTokenAi implements AuthenticatesRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = TokenApi::cari((string) $request->bearerToken());
        $pemilik = $token?->pemilik;

        if (! $token || ! $token->aktif() || ($token->izin ?? []) !== ['ai'] || ! $pemilik || ! $pemilik->can('pakai-pwt-ai')) {
            return response()->json(['ok' => false, 'galat' => ['kode' => 'token_tidak_sah', 'pesan' => 'Masuk ulang ke PWT AI dari editor.']], 401)
                ->header('Cache-Control', 'no-store');
        }

        Auth::setUser($pemilik);
        $request->setUserResolver(fn () => $pemilik);
        $request->attributes->set('token_api', $token);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
