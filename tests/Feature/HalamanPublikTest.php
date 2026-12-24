<?php

namespace Tests\Feature;

use App\Http\Middleware\TanpaGarisMiring;
use App\Models\Acara;
use App\Models\MinatAnggota;
use App\Models\PendaftaranAcara;
use App\Models\Pengaturan;
use App\Models\User;
use App\Support\Minat;
use App\Support\Sebaran;
use App\Support\Situs;
use App\Support\Statistik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HalamanPublikTest extends TestCase
{
    use RefreshDatabase;

    private function atur(string $kunci, string $nilai): void
    {
        Pengaturan::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        Situs::lupakanCache();
        Statistik::lupakanCache();
    }

    /** @return array<string, array{0: string}> */
    public static function halamanPublik(): array
    {
        return ['beranda' => ['/'], 'daftar acara' => ['/acara'], 'masuk' => ['/masuk'], 'blog' => ['/blog'], 'karya' => ['/karya'], 'anggota' => ['/anggota'], 'privasi' => ['/privasi'], 'cari sertifikat' => ['/sertifikat'], 'kemitraan' => ['/kemitraan'], 'chapter' => ['/chapter'], 'program' => ['/program'], 'tentang' => ['/tentang'], 'use case umkm' => ['/use-case/umkm'], 'use case sekolah' => ['/use-case/sekolah']];
    }

    #[DataProvider('halamanPublik')]
    public function test_halaman_publik_memenuhi_aturan_seo_dan_csp(string $url): void
    {
        Acara::factory()->create(['slug' => 'meetup-uji', 'judul' => 'Meetup Uji']);

        $res = $this->get($url)->assertOk();
        $html = $res->getContent();

        $this->assertSame(1, substr_count($html, '<h1'), 'tepat satu h1');
        preg_match('/<title>(.*?)<\/title>/s', $html, $judul);
        $this->assertLessThanOrEqual(60, mb_strlen(html_entity_decode($judul[1])), 'title ≤ 60 karakter');
        preg_match('/<meta name="description" content="([^"]*)"/', $html, $desk);
        $panjang = mb_strlen(html_entity_decode($desk[1]));
        $this->assertTrue($panjang >= 70 && $panjang <= 160, "meta description 70–160 karakter, dapat {$panjang}");
        $this->assertStringContainsString('<link rel="canonical"', $html);
        $this->assertStringContainsString('lang="id"', $html);

        // CSP ketat: tidak boleh ada style/handler inline
        $this->assertStringContainsString("script-src 'self'", $res->headers->get('Content-Security-Policy'));
        $this->assertDoesNotMatchRegularExpression('/\sstyle="/', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/', $html);
        // Tidak ada skrip pihak ketiga (bukan clone: tanpa GTM/Unicorn milik situs lain)
        $this->assertStringNotContainsString('googletagmanager', $html);
        $this->assertStringNotContainsString('unicorn', strtolower($html));
    }

    public function test_detail_acara_tampil_dengan_data_terstruktur_event(): void
    {
        $acara = Acara::factory()->create(['slug' => 'workshop-uji', 'judul' => 'Workshop Uji', 'harga' => 75000, 'kuota' => 10]);
        PendaftaranAcara::create(['acara_id' => $acara->id, 'user_id' => User::factory()->create()->id, 'status' => 'terdaftar']);

        $this->get('/acara/workshop-uji')
            ->assertOk()
            ->assertSee('Rp75.000')
            ->assertSee('Sisa 9 dari 10 kursi')
            ->assertSee('"@type":"Event"', false)
            ->assertSee('"priceCurrency":"IDR"', false);
    }

    public function test_acara_draf_tidak_bisa_dibuka_publik(): void
    {
        Acara::factory()->draf()->create(['slug' => 'rahasia']);

        $this->get('/acara/rahasia')->assertNotFound();
        $this->get('/acara')->assertDontSee('rahasia');
    }

    public function test_tautan_online_acara_tidak_pernah_tampil_di_halaman_publik(): void
    {
        Acara::factory()->create(['slug' => 'kelas-online', 'format' => 'online', 'tautan_online' => 'https://meet.google.com/abc-defg-hij']);

        $this->get('/acara/kelas-online')->assertOk()->assertDontSee('meet.google.com');
    }

    public function test_lencana_hero_menampilkan_meetup_terdekat_atau_teks_bawaan(): void
    {
        $this->get('/')->assertSee('Pendaftaran anggota dibuka');

        Acara::factory()->create(['mulai_at' => now()->addDays(5)->setTime(13, 0), 'selesai_at' => now()->addDays(5)->setTime(16, 0)]);
        $this->get('/')->assertSee('Meetup berikutnya');
    }

    public function test_tentang_kami_di_footer_dan_bisa_diubah_dari_pengaturan(): void
    {
        Pengaturan::updateOrCreate(['kunci' => 'tentang_isi'], ['nilai' => "## Cerita kami\n\n<script>alert(1)</script>"]);
        Cache::flush();
        $this->get('/')->assertSee('href="'.route('tentang').'"', false)->assertSee('Tentang kami');
        $this->get('/tentang')->assertSee('Cerita kami')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_statistik_disembunyikan_di_bawah_ambang_anggota(): void
    {
        $this->atur('ambang_statistik', '5');
        User::factory()->lengkap()->count(3)->create();

        $this->get('/')->assertSee('Peta sebaran tampil setelah 5 anggota');
    }

    public function test_statistik_tampil_setelah_ambang_dan_hanya_menghitung_anggota_aktif(): void
    {
        $this->atur('ambang_statistik', '3');
        $aktif = User::factory()->lengkap()->count(3)->create(['kode_wilayah' => '33.02.27']);
        User::factory()->lengkap()->create(['diblokir_at' => now()]);
        User::factory()->create(); // belum melengkapi profil
        User::factory()->lengkap()->create(['kode_wilayah' => '34.71.01', 'diblokir_at' => now()]);
        foreach ($aktif as $u) {
            MinatAnggota::create(['user_id' => $u->id, 'kategori' => 'konten-medsos', 'level' => 'pemula']);
        }

        $statistik = app(Statistik::class);
        $this->assertSame(3, $statistik->anggota());
        $this->assertSame(1, $statistik->daerah());
        $this->assertSame(3, $statistik->minat()['konten-medsos']);
        $this->assertCount(count(Minat::semua()), $statistik->minat());

        // Pita angka (anggota, daerah, acara) sengaja tidak ada di beranda; yang tampil hanya peta sebaran
        $this->get('/')->assertDontSee('Peta sebaran tampil setelah')->assertDontSee('Anggota terdaftar')->assertDontSee('Acara terlaksana');
    }

    public function test_jumlah_daerah_sama_dengan_kabupaten_kota_di_peta_sebaran(): void
    {
        User::factory()->lengkap()->create(['kode_wilayah' => '33.02.24']);
        User::factory()->lengkap()->create(['kode_wilayah' => '33.02']); // data lama: kabupaten saja
        User::factory()->lengkap()->create(['kode_wilayah' => '33.03.01']);
        User::factory()->lengkap()->create(['kode_wilayah' => null, 'domisili' => 'Cilacap']); // belum isi wilayah

        $this->assertSame(2, app(Statistik::class)->daerah());
        $this->assertSame(2, app(Sebaran::class)->data(false)['jumlah_kabupaten']);
    }

    public function test_hapus_acara_langsung_memperbarui_angka_acara_terlaksana(): void
    {
        $acara = Acara::factory()->create(['mulai_at' => now()->subDays(3), 'selesai_at' => now()->subDays(3)->addHours(2)]);
        $this->assertSame(1, app(Statistik::class)->acaraTerlaksana());

        $admin = User::factory()->lengkap()->create();
        $admin->forceFill(['peran' => User::ADMIN])->save();
        $this->actingAs($admin)->delete(route('admin.acara.destroy', $acara))->assertRedirect();

        $this->app->forgetInstance(Statistik::class); // permintaan berikutnya membuat objek baru, yang membaca cache
        $this->assertSame(0, app(Statistik::class)->acaraTerlaksana());
    }

    public function test_data_pribadi_anggota_tidak_tampil_di_beranda(): void
    {
        $this->atur('ambang_statistik', '1');
        User::factory()->lengkap()->create(['wa' => '6281299990000', 'email' => 'rahasia@contoh.test']);

        $this->get('/')->assertDontSee('6281299990000')->assertDontSee('rahasia@contoh.test');
    }

    public function test_beranda_hanya_menampilkan_karya_dan_tulisan_yang_tayang(): void
    {
        $this->get('/')->assertDontSee('Karya anggota')->assertDontSee('Tulisan terbaru');
    }

    public function test_foto_hero_tampil_bila_diisi(): void
    {
        $this->atur('hero_foto', '/foto/unggahan/meetup.webp');
        $this->get('/')->assertSee('src="/foto/unggahan/meetup.webp"', false);
    }

    public function test_kanal_kosong_tidak_tampil_dan_yang_terisi_tampil(): void
    {
        $this->get('/')->assertDontSee('aria-label="Kanal komunitas"', false);

        $this->atur('instagram_url', 'https://instagram.com/aipurwokerto');
        $this->get('/')->assertSee('aria-label="Kanal komunitas"', false)->assertSee('https://instagram.com/aipurwokerto');
    }

    public function test_saklar_sembunyikan_dari_google_mengatur_robots_dan_sitemap(): void
    {
        Acara::factory()->create(['slug' => 'meetup-terbuka']);

        // Bawaan: disembunyikan
        $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('content="noindex, nofollow"', false);
        $this->get('/robots.txt')->assertSee('Disallow: /');
        $this->get('/sitemap.xml')->assertDontSee('<sitemap>', false);
        $this->get('/sitemap-acara.xml')->assertDontSee('meetup-terbuka');

        $this->atur('sembunyikan_dari_google', '0');
        $this->get('/')->assertHeaderMissing('X-Robots-Tag');
        $this->get('/robots.txt')->assertSee('Sitemap: ')->assertSee('Disallow: /saya');
        $this->get('/sitemap.xml')->assertSee(route('sitemap.bagian', 'acara'), false);
        $this->get('/sitemap-acara.xml')->assertSee('/acara/meetup-terbuka');
    }

    public function test_tidak_ada_robots_txt_statis_yang_menimpa_rute_dinamis(): void
    {
        $this->assertFileDoesNotExist(public_path('robots.txt'));
    }

    public function test_garis_miring_di_akhir_diarahkan_permanen(): void
    {
        // Klien uji Laravel membuang "/" di akhir URL, jadi middleware diuji langsung
        $res = (new TanpaGarisMiring)->handle(Request::create('/acara/?x=1'), fn () => response('lanjut'));

        $this->assertSame(301, $res->getStatusCode());
        $this->assertStringEndsWith('/acara?x=1', $res->headers->get('Location'));
    }

    public function test_tautan_undangan_mengarah_ke_halaman_masuk(): void
    {
        $this->get('/gabung')->assertRedirect('/masuk');
    }

    public function test_halaman_tidak_ada_memakai_404_bertema(): void
    {
        $this->get('/tidak-ada-halaman-ini')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }

    public function test_menu_use_case_dan_isinya(): void
    {
        $this->get('/')->assertOk()->assertSee('AI for UMKM')->assertSee('AI for School')->assertSee('Chapter')
            ->assertSee(route('use-case', 'umkm'), false)->assertDontSee('Cabang');
        $this->get('/use-case/umkm')->assertOk()->assertSee('Balas chat pelanggan')->assertSee('aria-current="page"', false);
        $this->get('/use-case/lain')->assertNotFound();
    }
}
