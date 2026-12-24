<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Akun yang diblokir (atau dihapus) langsung dikeluarkan, termasuk sesi yang masih terbuka. */
class AkunAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->diblokir_at !== null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('masuk')->withErrors(['masuk' => 'Akunmu dinonaktifkan pengurus. Hubungi pengurus jika menurutmu ini keliru.']);
        }

        return $next($request);
    }
}
