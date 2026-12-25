<?php

namespace Tests\Feature;

use App\Models\Acara;
use App\Models\Artikel;
use App\Models\Pengaturan;
use App\Services\IndexNow;
use App\Support\Situs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as PermintaanHttp;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PetaSitusTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Pengaturan::updateOrCreate(['kunci' => 'sembunyikan_dari_google'], ['nilai' => '0']);
        Situs::lupakanCache();
    }

    private function tulisan(string $slug, ?string $kategori, array $atribut = []): Artikel
    {
        $a = new Artikel(['judul' => 'Judul '.$slug, 'ringkasan' => str_repeat('Ringkasan tulisan. ', 5), 'isi' => str_repeat('Isi. ', 60), 'kategori' => $kategori, 'foto_sampul' => '/foto/unggahan/'.str_pad($slug, 24, 'x').'.webp']);
        $a->forceFill(['user_id' => $this->anggota()->id, 'slug' => $slug, 'status' => Artikel::TERBIT, 'terbit_at' => now()->subDay(), ...$atribut])->save();

        return $a;
    }

    public function test_sitemap_indeks_memecah_per_bagian_dengan_lastmod(): void
    {
        $this->tulisan('tulisan-satu', 'pendidikan');
        $this->acara(['slug' => 'meetup-ada']);
        $this->anggota(atribut: ['tampil_di_direktori' => true]);

        $indeks = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<sitemapindex', false)->getContent();
        foreach (['halaman', 'blog', 'acara', 'anggota'] as $jenis) {
            $this->assertStringContainsString('<loc>'.route('sitemap.bagian', $jenis).'</loc>', $indeks);
        }
        $this->assertStringNotContainsString('sitemap-karya.xml', $indeks, 'bagian kosong tidak dicantumkan');
        $this->assertSame(substr_count($indeks, '<sitemap>'), substr_count($indeks, '<lastmod>'));
        $this->assertNotFalse(simplexml_load_string($indeks));
    }

    public function test_bagian_blog_memuat_tulisan_terbit_dan_halaman_kategorinya_saja(): void
    {
        $this->tulisan('tulisan-terbit', 'pendidikan');
        $this->tulisan('tulisan-terjadwal', 'etika-hukum', ['terbit_at' => now()->addDay()]);
        $this->tulisan('tulisan-draf', 'bisnis-umkm', ['status' => Artikel::DRAF]);

        $xml = $this->get('/sitemap-blog.xml')->assertOk()->getContent();
        $this->assertStringContainsString(route('blog.show', 'tulisan-terbit'), $xml);
        $this->assertStringContainsString('<loc>'.e(route('blog.index', ['kategori' => 'pendidikan'])).'</loc>', $xml);
        foreach (['tulisan-terjadwal', 'tulisan-draf', 'kategori=etika-hukum', 'kategori=bisnis-umkm'] as $tidak) {
            $this->assertStringNotContainsString($tidak, $xml);
        }
        $this->assertStringContainsString('<image:loc>'.url('/foto/unggahan/tulisan-terbitxxxxxxxxxx.webp').'</image:loc>', $xml);
        $this->assertNotFalse(simplexml_load_string($xml));
    }

    public function test_halaman_statis_semua_punya_lastmod_dan_acara_batal_tidak_masuk(): void
    {
        $this->acara(['slug' => 'acara-jalan']);
        $this->acara(['slug' => 'acara-batal', 'status' => Acara::BATAL]);
        $this->tulisan('tulisan-satu', null);
        $this->anggota(atribut: ['tampil_di_direktori' => true]);

        $halaman = $this->get('/sitemap-halaman.xml')->getContent();
        $this->assertSame(substr_count($halaman, '<url>'), substr_count($halaman, '<lastmod>') + 1, 'hanya /karya (belum ada karya) tanpa lastmod');
        $this->get('/sitemap-acara.xml')->assertSee('acara-jalan')->assertDontSee('acara-batal');
    }

    public function test_sitemap_menjawab_304_jika_belum_berubah(): void
    {
        $this->tulisan('tulisan-satu', null);
        $terakhir = $this->get('/sitemap-blog.xml')->assertOk()->headers->get('Last-Modified');

        $this->assertNotNull($terakhir);
        $this->get('/sitemap-blog.xml', ['If-Modified-Since' => $terakhir])->assertStatus(304);
        $this->get('/sitemap-tidak-ada.xml')->assertNotFound();
    }

    public function test_login_tidak_mengubah_lastmod_profil(): void
    {
        $anggota = $this->anggota(atribut: ['tampil_di_direktori' => true]);
        $sebelum = $anggota->fresh()->updated_at;
        $this->travel(3)->days();

        $this->get(URL::temporarySignedRoute('masuk.tautan', now()->addMinutes(5), ['user' => $anggota->id]))->assertRedirect();

        $this->assertAuthenticatedAs($anggota);
        $this->assertTrue($anggota->fresh()->terakhir_masuk_at->isToday());
        $this->assertTrue($sebelum->equalTo($anggota->fresh()->updated_at), 'login bukan perubahan isi profil');
    }

    public function test_halaman_kategori_punya_judul_dan_deskripsi_sendiri_dan_yang_kosong_noindex(): void
    {
        $this->tulisan('tulisan-satu', 'bisnis-umkm');
        $ambil = fn (string $url, string $pola) => preg_match($pola, $this->get($url)->assertOk()->getContent(), $m) ? $m[1] : null;
        $judul = '#<title>(.*?)</title>#';
        $deskripsi = '#<meta name="description" content="(.*?)"#';
        $robots = '#<meta name="robots" content="(.*?)"#';

        foreach (['/blog', '/karya'] as $halaman) {
            foreach ([$judul, $deskripsi] as $pola) {
                $this->assertNotSame($ambil($halaman, $pola), $ambil("{$halaman}?kategori=bisnis-umkm", $pola));
            }
            $this->assertStringContainsString('Bisnis &amp; UMKM', $ambil("{$halaman}?kategori=bisnis-umkm", $deskripsi));
            $this->assertSame('noindex, follow', $ambil("{$halaman}?kategori=etika-hukum", $robots));
            $this->assertStringStartsWith('index', $ambil($halaman, $robots), 'halaman utama tetap diindeks walau masih kosong');
        }
        $this->assertStringStartsWith('index', $ambil('/blog?kategori=bisnis-umkm', $robots));
    }

    public function test_judul_dengan_ampersand_tidak_di_escape_dua_kali(): void
    {
        $html = $this->get('/acara')->getContent();

        $this->assertStringContainsString('<title>Acara &amp; Meetup AI', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
    }

    public function test_berkas_kunci_indexnow_hanya_untuk_kunci_yang_benar(): void
    {
        $kunci = app(IndexNow::class)->kunci();

        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $kunci);
        $this->get("/{$kunci}.txt")->assertOk()->assertSeeText($kunci);
        $this->get('/'.str_repeat('a', 32).'.txt')->assertNotFound();
        $this->assertSame($kunci, app(IndexNow::class)->kunci(), 'kunci tetap');
    }

    public function test_perintah_indexnow_mengirim_yang_berubah_saja(): void
    {
        Http::fake([IndexNow::TITIK => Http::response('', 202)]);
        $this->tulisan('tulisan-lama', 'pendidikan');

        $this->artisan('seo:indexnow')->assertSuccessful();
        Http::assertSent(fn (PermintaanHttp $r) => in_array(route('blog.show', 'tulisan-lama'), $r['urlList'], true)
            && $r['key'] === app(IndexNow::class)->kunci() && $r['keyLocation'] === url('/'.$r['key'].'.txt'));

        $this->travel(5)->minutes();
        $this->tulisan('tulisan-baru', 'pendidikan');
        $this->artisan('seo:indexnow')->assertSuccessful();

        $kedua = Http::recorded()[1][0];
        $this->assertContains(route('blog.show', 'tulisan-baru'), $kedua['urlList']);
        $this->assertNotContains(route('blog.show', 'tulisan-lama'), $kedua['urlList']);

        $this->travel(1)->hours();
        $this->artisan('seo:indexnow')->expectsOutputToContain('Tidak ada yang perlu dikirim.')->assertSuccessful();
        $this->assertCount(2, Http::recorded(), 'catatan IndexNow sendiri tidak membuat beranda dianggap berubah');
    }

    public function test_indexnow_tidak_mengirim_saat_situs_disembunyikan(): void
    {
        Http::fake();
        Pengaturan::updateOrCreate(['kunci' => 'sembunyikan_dari_google'], ['nilai' => '1']);
        Situs::lupakanCache();

        $this->artisan('seo:indexnow', ['--semua' => true])->assertSuccessful();
        Http::assertNothingSent();
    }
}
