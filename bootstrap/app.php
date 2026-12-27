<?php

use App\Http\Middleware\AkunAktif;
use App\Http\Middleware\AlamatResmi;
use App\Http\Middleware\AutentikasiTokenAi;
use App\Http\Middleware\AutentikasiTokenApi;
use App\Http\Middleware\HeaderAdmin;
use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\KueriSkalar;
use App\Http\Middleware\ProfilLengkap;
use App\Http\Middleware\TanpaGarisMiring;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Cegah Host-header poisoning (canonical, sitemap, og:url dibangun dari host permintaan).
        // Closure dievaluasi saat request (config sudah dimuat) — JANGAN pakai fungsi env di sini: setelah
        // `config:cache`, nilainya null. Lokal & tes dilewati otomatis oleh TrustHosts.
        $middleware->trustHosts(at: fn () => array_filter([parse_url((string) config('app.url'), PHP_URL_HOST)]), subdomains: false);
        // Proksi tepercaya (Cloudflare) diatur di AppServiceProvider::boot dari config('app.trusted_proxies').
        // HeaderKeamanan GLOBAL (bukan grup web): respons 404, redirect login, dan halaman galat juga mendapat CSP & kawan-kawan
        $middleware->append(HeaderKeamanan::class);
        $middleware->append(AlamatResmi::class);
        $middleware->web(prepend: [TanpaGarisMiring::class, KueriSkalar::class]);
        // Cookie "tema" (terang/gelap) diset JavaScript tombol tema, jadi tidak dienkripsi; nilainya disaring di Tema::pilihan()
        $middleware->encryptCookies(except: ['tema']);
        // Berhenti siaran satu klik dari Gmail/Outlook (POST tanpa token CSRF); dijaga tanda tangan URL
        $middleware->validateCsrfTokens(except: ['siaran/berhenti/*']);
        $middleware->redirectGuestsTo(fn () => route('masuk'));
        $middleware->redirectUsersTo(fn () => route('saya.dasbor'));
        $middleware->alias([
            'akun.aktif' => AkunAktif::class,
            'profil.lengkap' => ProfilLengkap::class,
            'header.admin' => HeaderAdmin::class,
            'token.api' => AutentikasiTokenApi::class,
            'token.ai' => AutentikasiTokenAi::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kunci API moderasi tidak boleh ikut tersimpan di session saat validasi gagal
        $exceptions->dontFlash(['kunci_anthropic', 'kunci_safebrowsing']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'mcp') || $request->expectsJson(),
        );
    })->create();
