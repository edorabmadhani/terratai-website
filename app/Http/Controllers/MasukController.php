<?php

namespace App\Http\Controllers;

use App\Models\JuriLomba;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as RedirectSymfony;
use Throwable;

/** Masuk HANYA lewat Google. Tautan bertanda tangan (masuk:tautan) untuk pengembangan/darurat. */
class MasukController extends Controller
{
    public static function googleSiap(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function form(): View
    {
        return view('masuk', ['googleSiap' => self::googleSiap()]);
    }

    public function google(): RedirectSymfony
    {
        abort_unless(self::googleSiap(), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(self::googleSiap(), 404);
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('masuk')->withErrors(['masuk' => 'Login Google gagal atau dibatalkan. Silakan coba lagi.']);
        }
        $email = strtolower((string) $google->getEmail());
        // Hanya email yang Google nyatakan terverifikasi; bidang yang hilang dianggap belum terverifikasi
        if ($email === '' || ! filter_var($google->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return redirect()->route('masuk')->withErrors(['masuk' => 'Email akun Google belum terverifikasi.']);
        }

        $user = User::where('google_id', $google->getId())->first() ?? User::where('email', $email)->first();
        if ($user && $user->google_id && $user->google_id !== (string) $google->getId()) {
            report(new \RuntimeException("Login Google ditolak: email {$email} terikat ke akun Google lain."));

            return redirect()->route('masuk')->withErrors(['masuk' => 'Email ini sudah terhubung dengan akun Google lain. Hubungi pengurus.']);
        }
        if (! $user) {
            $nama = trim((string) $google->getName()) ?: strstr($email, '@', true);
            $user = new User(['email' => $email, 'nama' => $nama, 'nama_sertifikat' => $nama, 'username' => User::buatUsername($nama)]);
        }
        $user->forceFill(['google_id' => $google->getId(), 'foto_url' => $this->fotoAman($google->getAvatar())])->save();

        return $this->masukkan($request, $user);
    }

    /** Tautan dari `php artisan masuk:tautan`. Bertanda tangan, kedaluwarsa, dan hanya bisa dipakai sekali. */
    public function tautan(Request $request, User $user): RedirectResponse
    {
        $kunci = 'masuk-tautan:'.hash('sha256', (string) $request->query('signature'));
        abort_unless(Cache::add($kunci, true, now()->addDay()), 403, 'Tautan ini sudah pernah dipakai.');

        return $this->masukkan($request, $user);
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }

    private function masukkan(Request $request, User $user): RedirectResponse
    {
        if ($user->diblokir_at) {
            return redirect()->route('masuk')->withErrors(['masuk' => 'Akunmu dinonaktifkan pengurus. Hubungi pengurus jika menurutmu ini keliru.']);
        }
        // Tanpa menyentuh updated_at: login bukan perubahan isi profil (updated_at = lastmod di sitemap & IndexNow)
        User::withoutTimestamps(fn () => $user->forceFill(['terakhir_masuk_at' => now()])->save());
        // "Ingat saya" hanya untuk anggota biasa. Akun pengurus ke atas (akses data pribadi & uang)
        // berakhir setelah sesi idle (SESSION_LIFETIME), agar perangkat yang tertinggal tidak terbuka berbulan-bulan.
        Auth::login($user, remember: $user->tingkat() < 2);
        $request->session()->regenerate();

        if ($user->profilLengkap()) {
            return redirect()->intended(route('saya.dasbor'));
        }
        // Juri lomba boleh bukan anggota: jangan paksa mengisi survei profil, langsung ke halaman juri
        $juri = JuriLomba::where('email', mb_strtolower($user->email))->with('lomba')->latest('id')->first();

        return $juri?->lomba
            ? redirect()->intended(route('lomba.juri.index', $juri->lomba))
            : redirect()->route('saya.profil.awal');
    }

    /** Foto profil hanya dari server foto Google (sesuai CSP img-src). */
    private function fotoAman(?string $url): ?string
    {
        return $url && str_starts_with($url, 'https://lh3.googleusercontent.com/') ? $url : null;
    }
}
