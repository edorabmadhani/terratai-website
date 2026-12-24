<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /**
     * Unduhan CSV (dibuka Excel dengan benar: BOM UTF-8, pemisah titik koma).
     *
     * @param  list<string>  $kepala
     * @param  iterable<array<int, mixed>>  $baris
     */
    public static function unduh(string $namaBerkas, array $kepala, iterable $baris): StreamedResponse
    {
        return response()->streamDownload(function () use ($kepala, $baris) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $kepala, ';', escape: '');
            foreach ($baris as $b) {
                fputcsv($out, array_map([self::class, 'aman'], $b), ';', escape: '');
            }
            fclose($out);
        }, $namaBerkas, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    /** Cegah formula injection: sel yang diawali = + - @ dijalankan Excel sebagai rumus. */
    public static function aman(mixed $nilai): string
    {
        $teks = (string) $nilai;

        return preg_match('/^[=+\-@\t\r]/', $teks) && ! is_numeric($teks) ? "'".$teks : $teks;
    }
}
