<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Anggota baru wajib mengisi survei profil sebelum memakai fitur anggota. */
class ProfilLengkap
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->profilLengkap()) {
            // Ingat halaman yang dituju (mis. unggah karya lomba) agar setelah survei kembali ke sana
            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()->route('saya.profil.awal');
        }

        return $next($request);
    }
}
