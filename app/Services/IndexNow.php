<?php

namespace App\Services;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * IndexNow: memberi tahu Bing, Yandex, Naver, Seznam (dan pencarian ChatGPT yang memakai indeks Bing) saat halaman
 * baru/berubah. Google tidak memakai IndexNow; Google membaca sitemap.xml. Kunci dibuat otomatis di tabel pengaturan
 * (dibaca langsung dari tabel: Situs hanya memuat kunci yang terdaftar di DaftarPengaturan).
 */
class IndexNow
{
    public const TITIK = 'https://api.indexnow.org/indexnow';

    public function kunci(): string
    {
        $kunci = (string) Pengaturan::whereKey('indexnow_kunci')->value('nilai');
        if (! preg_match('/^[a-f0-9]{32}$/', $kunci)) {
            $kunci = bin2hex(random_bytes(16));
            Pengaturan::updateOrCreate(['kunci' => 'indexnow_kunci'], ['nilai' => $kunci]);
        }

        return $kunci;
    }

    /** @param list<string> $url */
    public function kirim(array $url): bool
    {
        $url = array_values(array_unique($url));
        if ($url === []) {
            return true;
        }
        $kunci = $this->kunci();
        try {
            $respons = Http::timeout(20)->acceptJson()->post(self::TITIK, [
                'host' => parse_url(config('app.url'), PHP_URL_HOST),
                'key' => $kunci,
                'keyLocation' => url("/{$kunci}.txt"),
                'urlList' => array_slice($url, 0, 10000),
            ]);
        } catch (Throwable $e) {
            report($e);

            return false;
        }
        if (! $respons->successful()) {
            logger()->warning('IndexNow ditolak', ['status' => $respons->status(), 'isi' => mb_substr($respons->body(), 0, 300)]);
        }

        return $respons->successful();
    }
}
