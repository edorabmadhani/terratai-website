<?php

namespace Tests\Feature;

use App\Models\LogAudit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Regresi audit keamanan 19 Nov 2026 (situs live). */
class KeamananLanjutanTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    public function test_header_keamanan_juga_ada_di_404_dan_redirect_login(): void
    {
        foreach (['/tidak-ada-halaman', '/saya', '/admin'] as $url) {
            $res = $this->get($url);
            $this->assertStringContainsString("script-src 'self'", (string) $res->headers->get('Content-Security-Policy'), "CSP di {$url}");
            $this->assertSame('nosniff', $res->headers->get('X-Content-Type-Options'), "nosniff di {$url}");
            $this->assertSame('SAMEORIGIN', $res->headers->get('X-Frame-Options'), "X-Frame di {$url}");
            $this->assertFalse($res->headers->has('X-Powered-By'));
        }
    }

    public function test_ip_tidak_bisa_dipalsukan_lewat_x_forwarded_for(): void
    {
        // Tanpa TRUSTED_PROXIES (setelan produksi StackCP), IP = REMOTE_ADDR walau header X-Forwarded-For diisi
        $admin = $this->anggota(User::ADMIN);
        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => '36.65.203.253'])
            ->withHeader('X-Forwarded-For', '1.2.3.4')
            ->get(route('admin.anggota.show', $this->anggota()));

        $this->assertSame('36.65.203.253', LogAudit::where('aksi', 'anggota.lihat')->value('ip'));
    }

    public function test_contoh_env_tidak_menyarankan_trusted_proxies_bintang(): void
    {
        foreach (['.env.example', 'scripts/deploy/env.production.example'] as $berkas) {
            $this->assertStringNotContainsString('TRUSTED_PROXIES=*', file_get_contents(base_path($berkas)), $berkas);
        }
    }

    public function test_parameter_query_berbentuk_array_ditolak_400_bukan_galat_server(): void
    {
        // Dulu (string) cast di controller → "Array to string conversion" → 500 + stack trace di log
        foreach (['/anggota?level[]=1', '/anggota?kota[]=1', '/sertifikat?kode[]=1', '/wilayah/cari.json?q[]=a', '/blog?kategori[a]=1', '/?utm_source[]=x'] as $url) {
            $this->get($url)->assertStatus(400)->assertSee('Permintaan tidak dikenali');
        }
        $this->get('/anggota?level=pemula')->assertOk();

        $this->actingAs($this->anggota(User::SUPERADMIN));
        foreach ([route('admin.pembayaran.index').'?tab[]=1', route('admin.anggota.index').'?cari[]=1', route('admin.audit').'?aksi[]=1'] as $url) {
            $this->get($url)->assertStatus(400);
        }
    }

    public function test_isian_profil_berbentuk_array_ditolak_validasi_bukan_galat_server(): void
    {
        $this->actingAs($this->anggota())->put(route('saya.profil.update'), $this->isianProfil(['wa' => ['0812'], 'instagram' => ['rina']]))
            ->assertSessionHasErrors(['wa', 'instagram']);
    }

    public function test_ingat_saya_hanya_untuk_anggota_biasa(): void
    {
        $cookieIngat = fn ($res) => collect($res->headers->getCookies())->first(fn ($c) => str_starts_with($c->getName(), 'remember_web_'));

        $anggota = $this->anggota(atribut: ['email' => 'anggota@contoh.test']);
        Artisan::call('masuk:tautan', ['email' => 'anggota@contoh.test']);
        $this->assertNotNull($cookieIngat($this->get(trim(explode("\n", Artisan::output())[0]))));
        $this->post('/keluar');

        $this->anggota(User::ADMIN, ['email' => 'admin@contoh.test']);
        $url = URL::temporarySignedRoute('masuk.tautan', now()->addMinutes(5), ['user' => User::where('email', 'admin@contoh.test')->value('id')]);
        $this->assertNull($cookieIngat($this->get($url)), 'admin tidak mendapat cookie ingat-saya');
        $this->assertNotNull($anggota);
    }

    public function test_tautan_kembali_di_halaman_galat_tidak_mengarah_ke_situs_lain(): void
    {
        $this->withHeader('Referer', 'https://jahat.example/phishing')->get('/admin')->assertRedirect();
        $html = $this->actingAs($this->anggota())->withHeader('Referer', 'https://jahat.example/phishing')->get('/admin')->assertForbidden()->getContent();

        $this->assertStringNotContainsString('jahat.example', $html);
    }

    public function test_cadangan_database_dibuat_privat_dan_dirotasi(): void
    {
        $dir = storage_path('app/private/cadangan');
        array_map('unlink', glob($dir.'/db-*.sqlite.gz') ?: []);
        // Database berkas sungguhan (koneksi terpisah, di luar transaksi RefreshDatabase; VACUUM tidak boleh di dalam transaksi)
        $db = tempnam(sys_get_temp_dir(), 'cadangan').'.sqlite';
        touch($db);
        $bawaan = config('database.default');
        config(['database.connections.cadangan_uji' => ['driver' => 'sqlite', 'database' => $db, 'prefix' => '', 'foreign_key_constraints' => true], 'database.default' => 'cadangan_uji']);
        DB::statement('CREATE TABLE contoh (id INTEGER PRIMARY KEY, nama TEXT)');
        DB::insert("INSERT INTO contoh (nama) VALUES ('isi cadangan')");
        foreach (range(1, 3) as $i) {
            $this->assertSame(0, Artisan::call('komunitas:cadangan', ['--simpan' => 2]));
            sleep(1);
        }
        $berkas = glob($dir.'/db-*.sqlite.gz');
        $this->assertCount(2, $berkas, 'hanya 2 terbaru yang disimpan');
        $this->assertSame('0600', substr(sprintf('%o', fileperms($berkas[0])), -4));
        $isi = gzdecode(file_get_contents($berkas[0]));
        $this->assertStringStartsWith('SQLite format 3', $isi);
        $this->assertStringContainsString('isi cadangan', $isi);
        array_map('unlink', $berkas);
        @unlink($db);
        config(['database.default' => $bawaan]);
    }
}
