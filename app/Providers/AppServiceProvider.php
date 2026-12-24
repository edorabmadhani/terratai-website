<?php

namespace App\Providers;

use App\Models\Artikel;
use App\Models\BerkasKiriman;
use App\Models\JuriLomba;
use App\Models\Lomba;
use App\Models\User;
use App\Pembayaran\PembayaranManual;
use App\Pembayaran\PenyediaPembayaran;
use App\Services\LayananLomba;
use App\Support\Situs;
use App\Support\Statistik;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\Middleware\AddWwwAuthenticateHeader;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Hosting dengan docroot terpisah dari folder aplikasi (StackCP): PUBLIC_PATH di .env.
        // Lewat config (bukan fungsi env) agar tetap terbaca setelah `config:cache` (dipakai artisan di server).
        if ($publik = config('app.public_path')) {
            $this->app->usePublicPath($publik);
        }
        $this->app->singleton(Situs::class);
        $this->app->singleton(Statistik::class);
        // Ganti penyedia di sini saat gateway ditambahkan (lihat App\Pembayaran\PenyediaPembayaran)
        $this->app->bind(PenyediaPembayaran::class, match (config('pembayaran.penyedia')) {
            default => PembayaranManual::class,
        });
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        // Di belakang Cloudflare: percayai X-Forwarded-* agar IP klien & https terbaca benar
        // (batas laju per IP tidak bercampur antar pengunjung). TRUSTED_PROXIES=* atau daftar IP.
        if ($proxies = config('app.trusted_proxies')) {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
        Paginator::defaultView('partials.paginasi');
        // Di belakang CDN/proxy, skema & host bisa keliru → canonical, sitemap, og:url tetap memakai APP_URL
        if ($this->app->isProduction() && config('app.url')) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }
        // Lazy: nilai baru dibaca dari DB/cache saat pertama dipakai di view
        View::share('situs', $this->app->make(Situs::class));

        $this->gate();

        // ":ukuran" di pesan max.file → "5 MB" (bukan "5120 kilobyte")
        Validator::replacer('max', function (string $pesan, string $atribut, string $aturan, array $param) {
            $kb = (int) ($param[0] ?? 0);
            $ukuran = $kb >= 1024 ? rtrim(rtrim(number_format($kb / 1024, 1, ',', ''), '0'), ',').' MB' : $kb.' KB';

            return str_replace([':ukuran', ':max'], [$ukuran, $param[0] ?? ''], $pesan);
        });

        RateLimiter::for('masuk', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('aksi', fn (Request $r) => Limit::perMinute(10)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('unggah', fn (Request $r) => $r->isMethod('GET') ? Limit::none() : [
            Limit::perMinute(10)->by('menit:'.($r->user()?->id ?: $r->ip())),
            Limit::perDay(60)->by('hari:'.($r->user()?->id ?: $r->ip())),
        ]);
        // Form publik tanpa login: 3 pengajuan per 10 menit per IP
        // Pengurus mengunggah foto kegiatan satu per satu (puluhan sekaligus); tetap dibatasi agar akun yang bocor tak memenuhi disk
        RateLimiter::for('dokumentasi', fn (Request $r) => [
            Limit::perMinute(60)->by('menit:'.$r->user()?->id),
            Limit::perDay(500)->by('hari:'.$r->user()?->id),
        ]);
        // Peserta lomba mengunggah banyak berkas sekaligus (satu per permintaan, maks 12 per kiriman)
        RateLimiter::for('unggah-lomba', fn (Request $r) => $r->isMethod('GET') ? Limit::none() : [
            Limit::perMinute(30)->by('menit:'.$r->user()?->id),
            Limit::perDay(150)->by('hari:'.$r->user()?->id),
        ]);
        RateLimiter::for('kemitraan', fn (Request $r) => Limit::perMinutes(10, 3)->by($r->ip()));
        RateLimiter::for('verifikasi', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));
        // API/MCP per token: baca 120/menit, ubah 30/menit, 3000/hari
        RateLimiter::for('api-token', fn (Request $r) => [
            Limit::perMinute($r->isMethod('GET') ? 120 : 30)->by('menit:'.$r->method().':'.$r->attributes->get('token_api')?->id),
            Limit::perDay(3000)->by('hari:'.$r->attributes->get('token_api')?->id),
        ]);
        // OAuth: pendaftaran klien publik dibatasi per IP; penukaran token per IP
        // Header 401 di /mcp menunjuk metadata OAuth kita (laravel/mcp menimpa header dari middleware token)
        AddWwwAuthenticateHeader::resolveResourceMetadataUrlUsing(fn () => url('/.well-known/oauth-protected-resource/mcp'));
        RateLimiter::for('oauth-daftar', fn (Request $r) => [Limit::perHour(20)->by($r->ip()), Limit::perDay(100)->by('hari:'.$r->ip())]);
        // Kunci PWT AI: per anggota, dan total di bawah batas reveal Token Manager (30/menit untuk satu akun layanan)
        RateLimiter::for('pwt-ai-kunci', fn (Request $r) => [Limit::perMinute(5)->by('anggota:'.($r->user()?->id ?: $r->ip())), Limit::perMinute(25)->by('semua')]);
        // Email keluar (Pemberitahuan): Stackmail memutus koneksi bila dibanjiri; 10/menit untuk seluruh situs
        RateLimiter::for('email', fn () => Limit::perMinute(10)->by('smtp'));
        RateLimiter::for('oauth-token', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));
        RateLimiter::for('komentar', fn (Request $r) => [
            Limit::perMinute(5)->by('menit:'.$r->user()?->id),
            Limit::perDay(60)->by('hari:'.$r->user()?->id),
        ]);
    }

    /** SEMUA hak akses di sini. Jangan cek peran tersebar di controller/view. */
    private function gate(): void
    {
        // Hak panel: admin/superadmin semua; pengurus sesuai jabatan aktif (JabatanPengurus::HAK). Lihat User::punyaHak().
        foreach (['akses-admin', 'kelola-acara', 'kelola-konten', 'kelola-sertifikat', 'kelola-kemitraan', 'kelola-voting', 'lihat-ringkasan', 'lihat-data-pribadi',
            'kelola-pembayaran', 'kelola-anggota', 'kelola-pengaturan', 'ekspor-data', 'kelola-kepengurusan', 'kirim-email', 'kelola-lomba', 'lihat-peta-minat'] as $hak) {
            Gate::define($hak, fn (User $u) => $u->punyaHak($hak));
        }
        // Email dari pengurus: satu/semua anggota butuh kirim-email; peserta acara cukup kelola-acara; uji ke diri sendiri boleh keduanya
        Gate::define('akses-email', fn (User $u) => $u->can('kirim-email') || $u->can('kelola-acara'));
        Gate::define('kirim-email-ke', fn (User $u, string $sasaran) => match ($sasaran) {
            'anggota', 'semua' => $u->can('kirim-email'),
            'acara' => $u->can('kelola-acara'),
            'uji' => $u->can('akses-email'),
            default => false,
        });
        // Sekretaris tidak boleh mengundang/mencopot Ketua; tidak ada yang mengubah jabatannya sendiri lewat panel
        Gate::define('atur-jabatan', fn (User $u, string $jabatan, ?User $target = null) => $u->can('kelola-kepengurusan')
            && ($target === null || $target->id !== $u->id)
            && ($jabatan !== 'ketua' || $u->tingkat() >= 3 || $u->jabatanBerlaku()?->jabatan === 'ketua'));
        Gate::define('jawab-undangan-pengurus', fn (User $u, $jabatan) => $jabatan->user_id === $u->id);
        // Extension PWT AI: anggota dengan profil lengkap, tidak diblokir, dan fitur diaktifkan pengurus
        Gate::define('pakai-pwt-ai', fn (User $u) => $u->profilLengkap() && ! $u->diblokir_at && app(Situs::class)->ambil('pwt_ai_aktif') === '1');
        // Lomba: mengirim karya (lihat LayananLomba::alasanTidakBoleh); berkas hanya untuk pemilik, juri (setelah dibuka), panitia
        Gate::define('kirim-lomba', fn (User $u, Lomba $l) => app(LayananLomba::class)->bolehKirim($l, $u));
        Gate::define('nilai-lomba', fn (User $u, Lomba $l) => ! $u->diblokir_at && JuriLomba::untuk($u, $l) !== null);
        Gate::define('lihat-berkas-lomba', function (User $u, BerkasKiriman $b) {
            $kiriman = $b->kiriman;
            if ($u->diblokir_at || ! $kiriman) {
                return false;
            }

            return $kiriman->user_id === $u->id
                || (JuriLomba::untuk($u, $kiriman->lomba) !== null && $kiriman->lomba->juriDibuka() && $kiriman->lengkap_at !== null)
                || $u->can('kelola-lomba');
        });
        Gate::define('lihat-audit', fn (User $u) => $u->peran === User::SUPERADMIN);
        // Kunci API moderasi (berbayar): hanya satu akun pemilik yang ditetapkan di .env server, bukan peran
        Gate::define('kelola-kunci-ai', fn (User $u) => filled(config('moderasi.pemilik_kunci')) && strcasecmp($u->email, (string) config('moderasi.pemilik_kunci')) === 0 && ! $u->diblokir_at);

        // Ubah peran: tidak untuk diri sendiri, hanya target di bawah tingkat pelaku.
        // Superadmin bisa mengangkat sampai admin; admin sampai pengurus. Superadmin baru hanya lewat CLI.
        Gate::define('ubah-peran', function (User $aktor, User $target, string $peranBaru) {
            if ($aktor->id === $target->id || $target->tingkat() >= $aktor->tingkat()) {
                return false;
            }
            $boleh = $aktor->peran === User::SUPERADMIN ? [User::ANGGOTA, User::PENGURUS, User::ADMIN] : [User::ANGGOTA, User::PENGURUS];

            // Pemegang jabatan aktif diturunkan lewat menu Kepengurusan (copot), bukan lewat peran
            if ($peranBaru === User::ANGGOTA && $target->jabatanBerlaku() !== null) {
                return false;
            }

            return $aktor->tingkat() >= 3 && in_array($peranBaru, $boleh, true);
        });
        // Admin/superadmin: siapa pun di bawahnya. Ketua (jabatan berlaku): hanya anggota biasa.
        Gate::define('blokir', fn (User $aktor, User $target) => $aktor->id !== $target->id && $target->tingkat() < $aktor->tingkat()
            && ($aktor->tingkat() >= 3 || ($aktor->can('kelola-anggota') && $aktor->jabatanBerlaku()?->jabatan === 'ketua' && $target->tingkat() === 1)));

        // Pemilik konten
        Gate::define('ubah-karya', fn (User $u, $karya) => $karya->user_id === $u->id);
        Gate::define('ubah-tulisan', fn (User $u, $artikel) => $artikel->user_id === $u->id && $artikel->status !== Artikel::TERBIT);
        // Pratinjau tulisan yang tersimpan: penulisnya sendiri (status apa pun) atau pengurus konten
        Gate::define('pratinjau-tulisan', fn (User $u, $artikel) => $artikel->user_id === $u->id || $u->can('kelola-konten'));
        // Token API: dicabut pemiliknya atau superadmin
        Gate::define('cabut-token', fn (User $u, $token) => $token->user_id === $u->id || $u->can('lihat-audit'));
        // Komentar: dihapus penulisnya sendiri atau pengurus konten
        Gate::define('hapus-komentar', fn (User $u, $komentar) => $komentar->user_id === $u->id || $u->can('kelola-konten'));
        Gate::define('lihat-tagihan', fn (User $u, $pembayaran) => $pembayaran->user_id === $u->id);
        Gate::define('unduh-sertifikat', fn (User $u, $sertifikat) => $sertifikat->user_id === $u->id && $sertifikat->sah());
    }
}
