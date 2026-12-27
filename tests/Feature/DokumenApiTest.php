<?php

namespace Tests\Feature;

use App\Api\Katalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** docs.<domain>: dokumentasi cek_email, noindex, dan subdomain lain yang dialihkan ke situs utama. */
class DokumenApiTest extends TestCase
{
    use RefreshDatabase;

    private function docs(string $jalur = '/'): string
    {
        return 'http://'.config('app.docs_host').$jalur;
    }

    public function test_halaman_docs_noindex_dan_hanya_memuat_cek_email(): void
    {
        $res = $this->get($this->docs())->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeaderMissing('Speculation-Rules')->assertHeaderMissing('Set-Cookie')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee(config('app.url').'/api/v1/cek_email')->assertSee('Cek email anggota')
            ->assertDontSee('admin/token-api'); // cara membuat token tidak dimuat di halaman umum

        foreach (Katalog::semua() as $aksi) {
            if ($aksi->nama !== 'cek_email' && str_contains($aksi->nama, '_')) {
                $res->assertDontSee($aksi->nama);
            }
        }
    }

    public function test_aset_docs_dari_host_docs_walau_alamat_dipaksa_ke_domain_utama(): void
    {
        // Di produksi forceRootUrl aktif; CSP hanya mengizinkan CSS, skrip, dan gambar dari host yang sama
        URL::forceRootUrl('https://utama.test');
        $isi = $this->get($this->docs())->assertOk()->assertSee($this->docs('/logo-terratai.svg'), false)->getContent();
        preg_match_all('/<(?:link|script|img)\b[^>]*(?:href|src)="(https?:[^"]+)"/', $isi, $aset);
        $this->assertNotEmpty($aset[1]);
        foreach ($aset[1] as $alamat) {
            $this->assertStringStartsWith($this->docs('/'), $alamat);
        }
    }

    public function test_robots_docs_membiarkan_noindex_terbaca(): void
    {
        $this->get($this->docs('/robots.txt'))->assertOk()->assertDontSee('Disallow')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_docs_tidak_melayani_halaman_situs(): void
    {
        $this->get($this->docs('/acara?bulan=1'))->assertStatus(301)->assertRedirect(config('app.url').'/acara?bulan=1');
        $this->post($this->docs('/api/v1/cek_email'))->assertNotFound();
        $this->get(config('app.url').'/')->assertOk()->assertDontSee('API cek email anggota');
    }

    public function test_subdomain_lain_dialihkan_ke_domain_utama(): void
    {
        config(['app.url' => 'https://utama.test']);
        $this->get('https://acak.utama.test/blog')->assertStatus(301)->assertRedirect('https://utama.test/blog');
        $this->get('https://utama.test/tentang')->assertOk();
        $this->get('https://lain.test/tentang')->assertOk();
    }
}
