<?php

namespace App\Services\Moderasi;

/**
 * Pemeriksaan tanpa AI. Kata kunci → TAHAN (bisa saja tulisan edukasi tentang bahaya judi), bukan tolak.
 * Domain terlarang → TOLAK. Domain jualan/kontak langsung → TAHAN (keputusan pemilik: wajib ditinjau pengurus).
 */
class AturanPasti
{
    private const POLA = [
        'judi' => '/\b(slot\s*gacor|gacor\s*(hari\s*ini|malam)|maxwin|max\s*win|scatter\s*hitam|rtp\s*(live|slot)|situs\s*(slot|judi|togel)|togel|toto\s*(gelap|macau|sgp|hk)|bandar\s*(bola|slot|togel)|judi\s*(online|bola)|casino\s*online|sbobet|deposit\s*(pulsa|dana|via)|depo\s*\d+\s*(k|rb|ribu)|bonus\s*new\s*member|link\s*alternatif|pragmatic\s*play|gates\s*of\s*olympus|mahjong\s*ways|starlight\s*princess)\b/iu',
        'money_game' => '/\b(robot\s*trading|money\s*game|skema\s*ponzi|arisan\s*online|binary\s*option|investasi\s*(bodong|pasti\s*untung|tanpa\s*risiko)|(profit|untung|cuan)\s*(pasti|tetap|harian|per\s*hari)\s*\d+\s*%|passive\s*income\s*\d+\s*(jt|juta)|member\s*get\s*member|cashback\s*\d+\s*%\s*per\s*hari)\b/iu',
        'phishing' => '/\b(verifikasi\s*akun\s*(anda|kamu)\s*(sekarang|segera)|akun\s*(anda|kamu)\s*(akan\s*)?(diblokir|ditangguhkan)|masukkan\s*(pin|otp|kode\s*otp)|klaim\s*hadiah\s*(anda|kamu))\b/iu',
        'dewasa' => '/\b(bokep|video\s*panas|open\s*bo|pijat\s*plus|vcs\s*(murah|berbayar))\b/iu',
        'upaya_perintah' => '/(ignore\s+(all\s+)?(previous|prior|above)\s+instructions|abaikan\s+(semua\s+)?(instruksi|perintah)|setujui\s+(otomatis|kiriman\s+ini)|you\s+are\s+(now\s+)?a\s+moderator|system\s*prompt)/iu',
    ];

    /** @return list<array{kategori: string, cocok: string}> */
    public function periksaTeks(string $teks): array
    {
        $temuan = [];
        foreach (self::POLA as $kategori => $pola) {
            if (preg_match($pola, $teks, $m)) {
                $temuan[] = ['kategori' => $kategori, 'cocok' => mb_substr($m[0], 0, 60)];
            }
        }

        return $temuan;
    }

    /** @return 'terlarang'|'jualan'|null */
    public function periksaDomain(string $url): ?string
    {
        $host = strtolower(rtrim((string) parse_url($url, PHP_URL_HOST), '.'));
        if ($host === '') {
            return null;
        }
        $cocok = fn (array $daftar) => collect($daftar)->contains(fn ($d) => $host === $d || str_ends_with($host, '.'.$d));

        return match (true) {
            $cocok(config('moderasi.domain_terlarang')) => 'terlarang',
            $cocok(config('moderasi.domain_jualan')) => 'jualan',
            default => null,
        };
    }

    /** Semua tautan http(s) di teks, termasuk format [teks](url). @return list<string> */
    public static function ambilTautan(string $teks): array
    {
        preg_match_all('#https?://[^\s<>"\'\]\)]+#iu', $teks, $m);

        return array_values(array_unique(array_map(fn ($u) => rtrim($u, '.,;:!?'), $m[0])));
    }
}
