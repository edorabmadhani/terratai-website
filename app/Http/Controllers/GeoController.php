<?php

namespace App\Http\Controllers;

use App\Models\Acara;
use App\Models\Artikel;
use App\Services\PemrosesFoto;
use App\Support\Minat;
use App\Support\Seo;
use App\Support\Situs;
use App\Support\UseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * GEO (Generative Engine Optimization) & ikon aplikasi:
 * - /llms.txt: ringkasan situs berformat Markdown untuk asisten AI (ChatGPT, Claude, Gemini, Perplexity).
 * - /site.webmanifest: nama & ikon saat situs dipasang di layar utama HP.
 */
class GeoController extends Controller
{
    public function llms(Situs $situs): Response
    {
        $teks = $situs->disembunyikan() || $situs->izinkan_ai_crawler !== '1'
            ? "# {$situs->nama_komunitas}\n\n> Situs ini belum dibuka untuk dirangkum mesin pencari atau asisten AI.\n"
            : view('geo.llms', [
                'ringkasan' => $situs->deskripsi_ai ?: trim($situs->tagline.' '.$situs->hero_deskripsi),
                'namaLama' => Seo::NAMA_LAMA,
                'useCase' => array_map(fn (string $jenis) => UseCase::ambil($jenis) + ['url' => route('use-case', $jenis)], UseCase::JENIS),
                'kategori' => array_column(Minat::semua(), 'label'),
                'acara' => Acara::query()->mendatang()->where('status', Acara::TERBIT)->limit(10)->get(),
                'tulisan' => Artikel::terbit()->limit(15)->get(['slug', 'judul', 'ringkasan', 'terbit_at']),
            ])->render();

        return response($teks, 200, ['Content-Type' => 'text/markdown; charset=UTF-8', 'X-Robots-Tag' => 'noindex']);
    }

    public function manifest(Situs $situs): JsonResponse
    {
        $ikon = $situs->favicon_gambar
            ? array_map(fn ($u) => ['src' => PemrosesFoto::ikon($situs->favicon_gambar, $u), 'sizes' => "{$u}x{$u}", 'type' => 'image/png', 'purpose' => 'any'], [192, 512])
            : [['src' => '/favicon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml']];

        return response()->json([
            'name' => $situs->nama_komunitas,
            'short_name' => $situs->nama_pendek,
            'description' => $situs->tagline,
            'lang' => 'id',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#0046ad',
            'icons' => $ikon,
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Speculation Rules (diumumkan lewat header Speculation-Rules di HeaderKeamanan, karena CSP melarang skrip inline).
     * Hanya prefetch (bukan prerender) dengan eagerness "moderate": halaman diambil saat tautan disorot/ditekan, tanpa
     * menjalankan JS (GA4 tidak terhitung). Dikecualikan: halaman berakun (/saya, /admin, juri & kiriman lomba), masuk,
     * OAuth, API/MCP, berkas & data (.json/.txt/.csv/.xml/.pdf, berkas lomba, sertifikat), tautan berhenti siaran, dan
     * tautan bertanda [download], [rel~=nofollow], atau [data-tanpa-prefetch]. Peramban tanpa dukungan mengabaikannya.
     */
    public function spekulasi(): JsonResponse
    {
        $kecuali = [
            '/saya', '/saya/*', '/admin', '/admin/*', '/masuk', '/masuk/*', '/keluar', '/oauth/*', '/api/*', '/mcp', '/mcp/*',
            '/siaran/*', '/lomba/*/kiriman', '/lomba/*/kiriman/*', '/lomba/*/juri', '/lomba/*/juri/*', '/lomba/*/berkas/*',
            '/*.json', '/*.txt', '/*.csv', '/*.xml', '/*.pdf',
        ];
        $syarat = [['href_matches' => '/*']];
        foreach ($kecuali as $pola) {
            $syarat[] = ['not' => ['href_matches' => $pola]];
        }
        foreach (['[download]', '[rel~=nofollow]', '[data-tanpa-prefetch]'] as $selektor) {
            $syarat[] = ['not' => ['selector_matches' => $selektor]];
        }

        return response()->json([
            'prefetch' => [['tag' => 'kaip-prefetch', 'where' => ['and' => $syarat], 'eagerness' => 'moderate']],
        ], 200, ['Content-Type' => 'application/speculationrules+json', 'Cache-Control' => 'public, max-age=86400'], JSON_UNESCAPED_SLASHES);
    }
}
