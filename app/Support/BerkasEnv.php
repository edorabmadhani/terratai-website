<?php

namespace App\Support;

/** Ubah nilai di berkas .env dengan aman (dipakai perintah server seperti surel:atur). */
class BerkasEnv
{
    /** @param array<string, string|null> $nilai */
    public static function tulis(string $berkas, array $nilai): void
    {
        $isi = is_file($berkas) ? (string) file_get_contents($berkas) : '';
        foreach ($nilai as $kunci => $v) {
            $baris = $kunci.'='.self::kutip($v);
            $pola = '/^'.preg_quote($kunci, '/').'=.*$/m';
            $isi = preg_match($pola, $isi) ? preg_replace_callback($pola, fn () => $baris, $isi) : rtrim($isi)."\n".$baris."\n";
        }
        file_put_contents($berkas, $isi, LOCK_EX);
        @chmod($berkas, 0600);
    }

    /** Nilai dengan spasi/karakter khusus dikutip ganda; \ " $ di-escape agar tidak ditafsirkan phpdotenv. */
    public static function kutip(?string $v): string
    {
        if ($v === null || $v === '') {
            return '';
        }
        if (preg_match('/^[A-Za-z0-9_.@:\/+-]+$/', $v)) {
            return $v;
        }

        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $v).'"';
    }
}
