<?php

namespace App\Http\Controllers;

use App\Services\IndexNow;
use App\Support\PetaSitus;
use App\Support\Situs;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

/**
 * sitemap.xml (indeks) → sitemap-{bagian}.xml, robots.txt, dan berkas kunci IndexNow.
 * Saat situs disembunyikan: sitemap kosong, robots menutup semua.
 */
class SitemapController extends Controller
{
    public function sitemap(Request $request, Situs $situs, PetaSitus $peta): Response
    {
        $bagian = [];
        if (! $situs->disembunyikan()) {
            foreach (PetaSitus::BAGIAN as $jenis) {
                if ($entri = $peta->bagian($jenis)) {
                    $bagian[] = ['loc' => route('sitemap.bagian', $jenis), 'lastmod' => PetaSitus::terakhir($entri)];
                }
            }
        }

        return $this->xml($request, view('sitemap-indeks', ['bagian' => $bagian])->render(), PetaSitus::terakhir($bagian));
    }

    public function bagian(Request $request, string $jenis, Situs $situs, PetaSitus $peta): Response
    {
        $halaman = $situs->disembunyikan() ? [] : $peta->bagian($jenis);

        return $this->xml($request, view('sitemap', ['halaman' => $halaman])->render(), PetaSitus::terakhir($halaman));
    }

    public function robots(Situs $situs): Response
    {
        // Crawler AI (GEO). Tanpa izin: ditolak semua; dengan izin: sama seperti mesin pencari biasa.
        $botAi = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'anthropic-ai', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'meta-externalagent'];
        $tertutup = ['Disallow: /admin', 'Disallow: /saya', 'Disallow: /masuk', 'Disallow: /sertifikat/'];
        if ($situs->disembunyikan()) {
            $baris = ['User-agent: *', 'Disallow: /'];
        } else {
            $baris = ['User-agent: *', ...$tertutup, 'Allow: /', ''];
            foreach ($botAi as $bot) {
                $baris[] = "User-agent: {$bot}";
            }
            $baris = [...$baris, ...($situs->izinkan_ai_crawler === '1' ? [...$tertutup, 'Allow: /'] : ['Disallow: /']), '', '# Ringkasan untuk asisten AI: '.route('llms'), 'Sitemap: '.route('sitemap')];
        }

        return response(implode("\n", $baris)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** Berkas verifikasi IndexNow (/<kunci>.txt) berisi kunci itu sendiri. */
    public function kunciIndexNow(string $kunci, IndexNow $indexNow): Response
    {
        abort_unless(hash_equals($indexNow->kunci(), $kunci), 404);

        return response($kunci, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function xml(Request $request, string $isi, ?Carbon $terakhir): Response
    {
        // Deklarasi XML ditambahkan di sini, BUKAN di Blade: server dengan short_open_tag=On menganggap `<?xml` sebagai kode PHP.
        $respons = response('<?xml version="1.0" encoding="UTF-8"?>'."\n".$isi, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
        if ($terakhir) {
            $respons->setLastModified($terakhir)->isNotModified($request);
        }

        return $respons;
    }
}
