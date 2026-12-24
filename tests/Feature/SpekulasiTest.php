<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Speculation Rules lewat header (CSP melarang skrip inline). */
class SpekulasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_html_mengumumkan_aturan_spekulasi(): void
    {
        $this->get(route('beranda'))->assertOk()->assertHeader('Speculation-Rules', '"/aturan-spekulasi.json"');
    }

    public function test_respons_bukan_html_tanpa_header_spekulasi(): void
    {
        $this->get(route('manifest'))->assertOk()->assertHeaderMissing('Speculation-Rules');
        $this->get(route('robots'))->assertOk()->assertHeaderMissing('Speculation-Rules');
    }

    public function test_aturan_hanya_prefetch_dan_mengecualikan_halaman_berakun(): void
    {
        $respons = $this->get(route('spekulasi'))->assertOk()
            ->assertHeader('Content-Type', 'application/speculationrules+json');
        $aturan = $respons->json();

        $this->assertSame(['prefetch'], array_keys($aturan), 'Prerender menjalankan JS (GA4, tombol): jangan dipakai');
        $this->assertSame('moderate', $aturan['prefetch'][0]['eagerness']);
        $kecuali = collect($aturan['prefetch'][0]['where']['and'])->pluck('not.href_matches')->filter()->all();
        foreach (['/saya', '/saya/*', '/admin', '/admin/*', '/masuk', '/masuk/*', '/keluar', '/siaran/*', '/lomba/*/berkas/*', '/*.csv', '/*.pdf'] as $pola) {
            $this->assertContains($pola, $kecuali, "Pola {$pola} harus dikecualikan");
        }
    }
}
