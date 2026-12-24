<?php

namespace App\Services\Moderasi;

use Closure;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

/**
 * Mengikuti tautan dari pengguna sampai tujuan akhir (3xx, meta refresh, pengalihan JS sederhana).
 * Penjaga SSRF di SETIAP lompatan: hanya http/https di port 80/443, IP hasil DNS harus publik, lalu koneksi
 * dipatok ke IP yang sudah dicek (CURLOPT_RESOLVE) agar DNS tidak bisa diganti di tengah jalan (DNS rebinding).
 */
class PenelusurTautan
{
    private const UA = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36';

    /** @param (Closure(string): list<string>)|null $dns host → daftar IPv4 (bisa diganti di tes) */
    public function __construct(private ?Closure $dns = null) {}

    /**
     * @return array{awal: string, akhir: string, langkah: list<string>, status: ?int, jenis: ?string, judul: ?string, teks: string, galat: ?string}
     */
    public function telusuri(string $url, float $tenggat = INF): array
    {
        $hasil = ['awal' => $url, 'akhir' => $url, 'langkah' => [$url], 'status' => null, 'jenis' => null, 'judul' => null, 'teks' => '', 'galat' => null];
        $sekarang = $url;

        for ($i = 0; $i <= (int) config('moderasi.maks_lompatan'); $i++) {
            if (microtime(true) > $tenggat) {
                return ['galat' => 'Waktu pemeriksaan habis'] + $hasil;
            }
            $tujuan = $this->periksaAlamat($sekarang);
            if (is_string($tujuan)) {
                return ['galat' => $tujuan] + $hasil;
            }
            try {
                [$status, $lokasi, $jenis, $html] = $this->ambil($sekarang, ...$tujuan);
            } catch (Throwable) {
                return ['galat' => 'Tautan tidak bisa dibuka'] + $hasil;
            }

            $berikut = null;
            if ($status >= 300 && $status < 400 && $lokasi !== '') {
                $berikut = $this->gabung($sekarang, $lokasi);
            } else {
                $hasil['status'] = $status;
                $hasil['jenis'] = strtolower(trim(explode(';', $jenis)[0])) ?: null;
                if (self::halaman($jenis)) {
                    $hasil['judul'] = preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m) ? mb_substr(trim(html_entity_decode(strip_tags($m[1]))), 0, 200) : null;
                    $hasil['teks'] = $this->teks($html);
                    $berikut = $this->pengalihanHalaman($html, $hasil['teks'], $sekarang);
                }
            }
            if ($berikut === null) {
                return $hasil;
            }
            $sekarang = $berikut;
            $hasil['akhir'] = $sekarang;
            $hasil['langkah'][] = $sekarang;
            $hasil['status'] = $hasil['jenis'] = $hasil['judul'] = null;
            $hasil['teks'] = '';
        }

        return ['galat' => 'Terlalu banyak pengalihan'] + $hasil;
    }

    /** @return array{0: string, 1: int, 2: string}|string [host, port, ip] atau alasan penolakan */
    public function periksaAlamat(string $url): array|string
    {
        $p = parse_url($url);
        $skema = strtolower($p['scheme'] ?? '');
        $host = strtolower(rtrim($p['host'] ?? '', '.'));
        if (! in_array($skema, ['http', 'https'], true) || $host === '') {
            return 'Bukan tautan http/https';
        }
        $port = (int) ($p['port'] ?? ($skema === 'https' ? 443 : 80));
        if (! in_array($port, [80, 443], true)) {
            return 'Port tidak diizinkan';
        }
        if (function_exists('idn_to_ascii') && preg_match('/[^\x20-\x7e]/', $host)) {
            $host = (string) idn_to_ascii($host);
        }
        $ipList = filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) ? [trim($host, '[]')] : ($this->dns ?? fn (string $h) => gethostbynamel($h) ?: [])($host);
        if ($ipList === []) {
            return 'Domain tidak ditemukan';
        }
        foreach ($ipList as $ip) {
            if (! self::ipPublik($ip)) {
                return 'Alamat jaringan internal tidak diizinkan';
            }
        }

        return [$host, $port, $ipList[0]];
    }

    public static function ipPublik(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false; // IPv6 juga ditolak: koneksi hanya lewat IPv4
        }
        $n = ip2long($ip);

        // 100.64.0.0/10 (CGNAT) dan 198.18.0.0/15 (uji jaringan) tidak dicakup flag PHP
        return ! (($n & 0xFFC00000) === (ip2long('100.64.0.0') & 0xFFC00000) || ($n & 0xFFFE0000) === ip2long('198.18.0.0'));
    }

    private static function halaman(string $jenis): bool
    {
        $jenis = strtolower($jenis);

        return $jenis === '' || str_starts_with($jenis, 'text/') || str_contains($jenis, 'html');
    }

    /**
     * Satu permintaan lewat cURL dengan IP dipatok. Berkas bukan halaman (APK, ZIP, video) tidak diunduh: dihentikan
     * begitu header terbaca. Halaman lebih dari 3 MB dihentikan di tengah jalan.
     *
     * @return array{0: int, 1: string, 2: string, 3: string} [status, Location, Content-Type, potongan HTML]
     */
    private function ambil(string $url, string $host, int $port, string $ip): array
    {
        $kepala = null;
        $batas = 3 * 1024 * 1024;
        try {
            $res = Http::withOptions([
                'allow_redirects' => false,
                'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]],
                'force_ip_resolve' => 'v4',
                'on_headers' => function (ResponseInterface $r) use (&$kepala, $batas) {
                    $kepala = [$r->getStatusCode(), $r->getHeaderLine('Location'), $r->getHeaderLine('Content-Type')];
                    $pengalihan = $r->getStatusCode() >= 300 && $r->getStatusCode() < 400;
                    if (! $pengalihan && (! self::halaman($kepala[2]) || (int) $r->getHeaderLine('Content-Length') > $batas)) {
                        throw new RuntimeException('Bukan halaman web, tidak diunduh');
                    }
                },
                'progress' => function ($total, $terunduh) use ($batas) {
                    if ($terunduh > $batas) {
                        throw new RuntimeException('Halaman terlalu besar');
                    }
                },
            ])->withHeaders(['User-Agent' => self::UA, 'Accept-Language' => 'id-ID,id;q=0.9,en;q=0.5', 'Accept' => 'text/html,*/*;q=0.8'])
                ->connectTimeout(5)->timeout((int) config('moderasi.detik_per_lompatan'))->get($url);
        } catch (Throwable $e) {
            if ($kepala) {
                return [...$kepala, '']; // header sudah terbaca: cukup untuk menilai (mis. unduhan APK)
            }
            throw $e;
        }

        return [$res->status(), $res->header('Location'), $res->header('Content-Type'), substr($res->body(), 0, (int) config('moderasi.maks_byte'))];
    }

    private function teks(string $html): string
    {
        $tanpaSkrip = (string) preg_replace('#<(script|style|noscript|svg)\b.*?</\1>#is', ' ', $html);

        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($tanpaSkrip), ENT_QUOTES | ENT_HTML5))), 0, 20000);
    }

    /** Meta refresh selalu; pengalihan JavaScript hanya di halaman yang nyaris kosong (halaman perantara). */
    private function pengalihanHalaman(string $html, string $teks, string $dasar): ?string
    {
        if (preg_match('#<meta[^>]+http-equiv\s*=\s*["\']?refresh[^>]*>#i', $html, $meta)
            && preg_match('#content\s*=\s*["\']?\s*\d*\s*;?\s*url\s*=\s*["\']?([^"\'>\s]+)#i', $meta[0], $m)) {
            return $this->gabung($dasar, html_entity_decode($m[1]));
        }
        if (mb_strlen($teks) < 300 && preg_match('#(?:window\.|document\.)?location(?:\.href)?\s*(?:=|\.replace\(|\.assign\()\s*["\']([^"\']+)["\']#i', $html, $m)) {
            return $this->gabung($dasar, $m[1]);
        }

        return null;
    }

    /** Alamat relatif dari header Location / meta refresh → alamat lengkap. */
    public function gabung(string $dasar, string $lokasi): string
    {
        $lokasi = trim($lokasi);
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $lokasi)) {
            return $lokasi;
        }
        $p = parse_url($dasar);
        $akar = ($p['scheme'] ?? 'https').'://'.($p['host'] ?? '').(isset($p['port']) ? ':'.$p['port'] : '');
        if (str_starts_with($lokasi, '//')) {
            return ($p['scheme'] ?? 'https').':'.$lokasi;
        }
        if (str_starts_with($lokasi, '/')) {
            return $akar.$lokasi;
        }
        $dir = preg_replace('#/[^/]*$#', '/', $p['path'] ?? '/') ?: '/';

        return $akar.$dir.$lokasi;
    }
}
