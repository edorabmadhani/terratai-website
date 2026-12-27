<?php

namespace Tests\Feature;

use App\Models\Acara;
use App\Models\Pengaturan;
use App\Models\User;
use App\Services\PemrosesFoto;
use App\Support\DaftarPengaturan;
use App\Support\Seo;
use App\Support\Situs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Logo, favicon, gambar berbagi, verifikasi webmaster, Analytics, GEO (llms.txt, crawler AI, meta geo), sitemap. */
class SeoGeoTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path('foto/unggahan'));
        parent::tearDown();
    }

    private function atur(array $nilai): void
    {
        foreach ($nilai as $k => $v) {
            Pengaturan::updateOrCreate(['kunci' => $k], ['nilai' => $v]);
        }
        Situs::lupakanCache();
    }

    private function png(int $w, int $h): UploadedFile
    {
        $g = imagecreatetruecolor($w, $h);
        imagesavealpha($g, true);
        imagefill($g, 0, 0, imagecolorallocatealpha($g, 0, 0, 0, 127));
        imagefilledellipse($g, intdiv($w, 2), intdiv($h, 2), intdiv($w, 2), intdiv($h, 2), imagecolorallocate($g, 37, 99, 235));
        $berkas = tempnam(sys_get_temp_dir(), 'png').'.png';
        imagepng($g, $berkas);

        return new UploadedFile($berkas, 'gambar.png', 'image/png', null, true);
    }

    /** Isian wajib form Pengaturan (nilai bawaan) + timpaan. */
    private function isianPengaturan(array $timpa = []): array
    {
        $isian = [];
        foreach (DaftarPengaturan::bidang() as $k => $b) {
            if ($b['tipe'] !== 'gambar') {
                $isian[$k] = $b['default'];
            }
        }

        return array_replace($isian, $timpa);
    }

    public function test_unggah_favicon_membuat_png_semua_ukuran_dan_dipakai_situs(): void
    {
        $this->actingAs($this->anggota(User::ADMIN))
            ->put(route('admin.pengaturan.update'), $this->isianPengaturan(['favicon_gambar' => $this->png(800, 600)]))
            ->assertSessionHasNoErrors();

        $ikon = app(Situs::class)->favicon_gambar;
        $this->assertMatchesRegularExpression('#^/foto/unggahan/i-[a-z0-9]{24}-512\.png$#', $ikon);
        foreach (PemrosesFoto::UKURAN_IKON as $u) {
            $berkas = public_path(ltrim(PemrosesFoto::ikon($ikon, $u), '/'));
            $this->assertFileExists($berkas);
            [$w, $h] = getimagesize($berkas);
            $this->assertSame([$u, $u], [$w, $h], "ikon {$u} harus persegi");
        }
        $this->get('/')->assertSee(PemrosesFoto::ikon($ikon, 32), false)->assertSee('rel="apple-touch-icon"', false);
        $this->get('/site.webmanifest')->assertOk()->assertJsonPath('icons.1.sizes', '512x512')->assertJsonPath('short_name', 'Terratai');

        // Hapus favicon: semua ukuran ikut dihapus, kembali ke ikon bawaan
        $this->put(route('admin.pengaturan.update'), $this->isianPengaturan(['hapus_favicon_gambar' => '1']))->assertSessionHasNoErrors();
        $this->assertFileDoesNotExist(public_path(ltrim(PemrosesFoto::ikon($ikon, 180), '/')));
        $this->get('/')->assertSee('/favicon.svg', false);
    }

    public function test_logo_tampil_di_menu_dan_nama_bisa_disembunyikan(): void
    {
        $admin = $this->anggota(User::ADMIN);
        $this->actingAs($admin)->put(route('admin.pengaturan.update'), $this->isianPengaturan(['logo_gambar' => $this->png(400, 120), 'logo_dengan_teks' => '0']));
        $logo = app(Situs::class)->logo_gambar;

        $html = $this->get('/')->assertSee($logo, false)->getContent();
        $this->assertStringNotContainsString('<span class="logo-teks">', $html);
        $this->assertStringContainsString('"logo":"'.url($logo).'"', $html, 'logo masuk JSON-LD Organization');
    }

    public function test_data_organisasi_punya_logo_bawaan_dan_nama_lama(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringContainsString('"logo":"'.url('/logo-terratai.svg').'"', $html);
        $this->assertSame(2, substr_count($html, '"alternateName":"Komunitas AI Purwokerto"'), 'Organization dan WebSite');
    }

    public function test_lambang_di_semua_berkas_memakai_bentuk_yang_sama(): void
    {
        $bentuk = [];
        foreach ([public_path('logo-terratai.svg'), public_path('favicon.svg'), resource_path('views/partials/teratai.blade.php')] as $berkas) {
            $this->assertSame(1, preg_match('/ d="(M[^"]{1000,})"/', file_get_contents($berkas), $cocok), $berkas);
            $bentuk[] = $cocok[1];
        }

        $this->assertCount(1, array_unique($bentuk), 'logo berwarna, ikon tab, dan lambang satu warna harus dari vektor yang sama');
    }

    public function test_aset_docroot_ikut_dikirim_saat_deploy(): void
    {
        foreach (['favicon.svg', 'logo-terratai.svg', 'og-terratai.png'] as $berkas) {
            $this->assertFileExists(public_path($berkas));
            $this->assertStringContainsString("public/{$berkas}", file_get_contents(base_path('scripts/deploy-stackcp.sh')));
            $this->assertStringContainsString("doc/{$berkas}", file_get_contents(base_path('scripts/deploy/server.sh')));
        }
    }

    public function test_gambar_berbagi_situs_dan_per_halaman(): void
    {
        // Tanpa gambar di Pengaturan: gambar bawaan Terratai
        $this->get('/')->assertSee('<meta property="og:image" content="'.url('/og-terratai.png').'"', false)->assertSee('summary_large_image', false);
        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('og-terratai.png')), 0, 2));

        $this->actingAs($this->anggota(User::ADMIN))->put(route('admin.pengaturan.update'), $this->isianPengaturan(['og_gambar' => $this->png(2000, 2000)]));
        $og = app(Situs::class)->og_gambar;
        $this->assertSame([1200, 630], array_slice(getimagesize(public_path(ltrim($og, '/'))), 0, 2));
        $this->get('/')->assertSee('<meta property="og:image" content="'.url($og).'"', false)->assertSee('summary_large_image', false);

        // Halaman acara dengan foto memakai fotonya sendiri (versi JPEG 1200×630)
        $pengurus = $this->anggota(User::PENGURUS);
        $acara = Acara::factory()->create(['slug' => 'acara-foto'])->fresh();
        $isian = $acara->only(['judul', 'ringkasan', 'format', 'lokasi', 'harga', 'batas_bayar_jam', 'status']) + [
            'mulai_at' => $acara->mulai_at->format('Y-m-d\TH:i'), 'selesai_at' => $acara->selesai_at->format('Y-m-d\TH:i'), 'foto' => $this->png(1600, 900),
        ];
        $this->actingAs($pengurus)->put(route('admin.acara.update', $acara), $isian)->assertSessionHasNoErrors();
        $ogAcara = PemrosesFoto::og($acara->fresh()->foto);
        $this->assertNotNull($ogAcara);
        $this->get('/acara/acara-foto')->assertSee('og:image" content="'.url($ogAcara).'"', false);
    }

    public function test_kode_verifikasi_boleh_ditempel_sebagai_tag_meta(): void
    {
        $this->actingAs($this->anggota(User::ADMIN))->put(route('admin.pengaturan.update'), $this->isianPengaturan([
            'verifikasi_google' => '<meta name="google-site-verification" content="AbC123_xyz-9876543210" />',
            'verifikasi_bing' => 'BING1234567890ABCDEF',
        ]))->assertSessionHasNoErrors();

        $this->get('/')->assertSee('<meta name="google-site-verification" content="AbC123_xyz-9876543210">', false)
            ->assertSee('<meta name="msvalidate.01" content="BING1234567890ABCDEF">', false);
    }

    public function test_google_analytics_hanya_dimuat_dan_diizinkan_csp_jika_diisi(): void
    {
        $tanpa = $this->get('/');
        $this->assertStringNotContainsString('googletagmanager', $tanpa->headers->get('Content-Security-Policy'));
        $tanpa->assertDontSee('data-ga4', false);

        $this->atur(['ga4_id' => 'G-ABC123XYZ9']);
        $dengan = $this->get('/');
        $this->assertStringContainsString('script-src \'self\' https://www.googletagmanager.com', $dengan->headers->get('Content-Security-Policy'));
        $dengan->assertSee('data-ga4="G-ABC123XYZ9"', false);
        $this->get('/privasi')->assertSee('Google Analytics');
    }

    public function test_meta_geo_dan_tempat_di_data_terstruktur(): void
    {
        $html = $this->get('/')->assertSee('<meta name="geo.region" content="ID-JT">', false)
            ->assertSee('<meta name="geo.position" content="-7.4244;109.2302">', false)->getContent();
        $this->assertStringContainsString('"@type":"GeoCoordinates","latitude":-7.4244,"longitude":109.2302', $html);
        $this->assertMatchesRegularExpression('#"knowsAbout":\[[^]]*Keamanan Siber#', $html, 'knowsAbout memuat kategori minat');
    }

    public function test_llms_txt_merangkum_situs_untuk_asisten_ai(): void
    {
        $this->atur(['sembunyikan_dari_google' => '0']);
        Acara::factory()->create(['slug' => 'meetup-geo', 'judul' => 'Meetup GEO Banyumas', 'harga' => 50000]);

        $res = $this->get('/llms.txt')->assertOk();
        $this->assertStringStartsWith('text/markdown', $res->headers->get('Content-Type'));
        $res->assertSee('# Terratai', false)->assertSee('Meetup GEO Banyumas')->assertSee(route('acara.show', 'meetup-geo'))
            ->assertSee('Jaringan & Keamanan Siber', false)->assertSee('Rp50.000');

        // Halaman tetap yang menjelaskan komunitas, dan nama lama agar dikenali sebagai komunitas yang sama
        foreach ([route('program.index'), route('chapter'), route('use-case', 'umkm'), route('use-case', 'sekolah'), route('pengurus'), route('tentang')] as $alamat) {
            $res->assertSee('('.$alamat.')', false);
        }
        $res->assertSee('Sebelumnya bernama '.Seo::NAMA_LAMA, false);

        // Saat disembunyikan atau AI tidak diizinkan: hanya pemberitahuan singkat
        $this->atur(['izinkan_ai_crawler' => '0']);
        $this->get('/llms.txt')->assertDontSee('Meetup GEO Banyumas');
    }

    public function test_robots_mengatur_crawler_ai_sesuai_pengaturan(): void
    {
        $this->atur(['sembunyikan_dari_google' => '0']);
        $izin = $this->get('/robots.txt')->getContent();
        $this->assertMatchesRegularExpression('/User-agent: GPTBot\n.*User-agent: ClaudeBot.*Allow: \//s', $izin);
        $this->assertStringContainsString('llms.txt', $izin);

        $this->atur(['izinkan_ai_crawler' => '0']);
        $tolak = $this->get('/robots.txt')->getContent();
        $this->assertMatchesRegularExpression('/User-agent: meta-externalagent\nDisallow: \/\n/', $tolak);
        $this->assertStringContainsString("User-agent: *\nDisallow: /admin", $tolak, 'mesin pencari biasa tetap boleh');
    }

    public function test_sitemap_memuat_gambar_halaman(): void
    {
        $this->atur(['sembunyikan_dari_google' => '0']);
        Acara::factory()->create(['slug' => 'acara-bergambar', 'judul' => 'Acara Bergambar', 'foto' => '/foto/unggahan/abcdefghijklmnopqrstuvwx.webp']);

        $this->get('/sitemap-acara.xml')->assertOk()
            ->assertSee('xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"', false)
            ->assertSee('<image:loc>'.url('/foto/unggahan/abcdefghijklmnopqrstuvwx.webp').'</image:loc>', false)
            ->assertDontSee('<image:title>', false);
        $this->get('/sitemap-halaman.xml')->assertSee(route('kemitraan'), false);
    }

    public function test_kategori_jaringan_keamanan_bisa_dipilih_di_survei(): void
    {
        $u = User::factory()->create();
        $isian = $this->isianProfil();
        $isian['minat']['jaringan-keamanan'] = 'menengah';
        $isian['prioritas'] = ['jaringan-keamanan'];

        $this->actingAs($u)->post(route('saya.profil.simpan-awal'), $isian)->assertRedirect(route('saya.dasbor'));
        $this->assertSame('menengah', $u->minat()->where('kategori', 'jaringan-keamanan')->value('level'));
        $this->get(route('saya.profil'))->assertSee('Jaringan &amp; Keamanan Siber', false);
    }
}
