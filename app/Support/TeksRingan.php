<?php

namespace App\Support;

/**
 * Format teks ringan untuk deskripsi acara, karya, dan blog → HTML aman.
 * Didukung: "## " subjudul (h2), "### " (h3), "- " daftar, "1. " daftar bernomor,
 * **tebal**, [teks](https://… atau /internal). Semua teks di-escape dulu; tidak ada HTML mentah.
 * Render deskripsi HANYA lewat kelas ini.
 */
class TeksRingan
{
    public static function html(?string $teks): string
    {
        $blok = preg_split("/\n\s*\n/", str_replace("\r\n", "\n", trim((string) $teks))) ?: [];
        $hasil = [];
        foreach ($blok as $b) {
            $baris = array_values(array_filter(array_map('rtrim', explode("\n", trim($b))), fn ($l) => $l !== ''));
            if ($baris === []) {
                continue;
            }
            if (preg_match('/^(#{2,3})\s+(.+)$/', $baris[0], $m) && count($baris) === 1) {
                $tag = strlen($m[1]) === 2 ? 'h2' : 'h3';
                $hasil[] = "<{$tag}>".self::sebaris($m[2])."</{$tag}>";
            } elseif (self::semua($baris, '/^[-*]\s+/')) {
                $hasil[] = '<ul>'.implode('', array_map(fn ($l) => '<li>'.self::sebaris(preg_replace('/^[-*]\s+/', '', $l)).'</li>', $baris)).'</ul>';
            } elseif (self::semua($baris, '/^\d+[.)]\s+/')) {
                $hasil[] = '<ol>'.implode('', array_map(fn ($l) => '<li>'.self::sebaris(preg_replace('/^\d+[.)]\s+/', '', $l)).'</li>', $baris)).'</ol>';
            } else {
                $hasil[] = '<p>'.implode('<br>', array_map([self::class, 'sebaris'], $baris)).'</p>';
            }
        }

        return implode("\n", $hasil);
    }

    /** @param list<string> $baris */
    private static function semua(array $baris, string $pola): bool
    {
        foreach ($baris as $l) {
            if (! preg_match($pola, $l)) {
                return false;
            }
        }

        return true;
    }

    private static function sebaris(string $teks): string
    {
        $aman = e($teks);
        $aman = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $aman);

        // Tautan: hanya https://, http://, atau jalur internal "/…" (bukan "//host" yang sebenarnya eksternal).
        // Teks & URL sudah di-escape.
        return preg_replace_callback('/\[([^\]]+)\]\(((?:https?:\/\/|\/(?!\/))[^\s)]*)\)/', function ($m) {
            $eksternal = ! str_starts_with($m[2], '/');

            return '<a href="'.$m[2].'"'.($eksternal ? ' rel="noopener nofollow" target="_blank"' : '').'>'.$m[1].'</a>';
        }, $aman);
    }
}
