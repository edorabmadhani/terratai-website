<?php

namespace App\Services\Moderasi;

use App\Models\Pengaturan;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Kunci API moderasi + mode. Kunci disimpan TERENKRIPSI (APP_KEY) di tabel pengaturan, tidak pernah ditampilkan
 * utuh. Hanya pemilik (config moderasi.pemilik_kunci, gate kelola-kunci-ai) yang bisa memasang/mengganti.
 */
class KunciModerasi
{
    public const ANTHROPIC = 'kunci_anthropic';

    public const SAFE_BROWSING = 'kunci_safebrowsing';

    public const MODE = ['mati' => 'Mati', 'saran' => 'Saran saja (pengurus tetap memutuskan)', 'otomatis' => 'Otomatis (yang aman langsung tayang)'];

    public function ambil(string $nama): ?string
    {
        $nilai = Pengaturan::where('kunci', $nama)->value('nilai');
        if (! $nilai) {
            return null;
        }
        try {
            return Crypt::decryptString($nilai);
        } catch (DecryptException) {
            return null; // APP_KEY berganti: anggap belum dipasang
        }
    }

    public function simpan(string $nama, ?string $kunci): void
    {
        $kunci === null || $kunci === ''
            ? Pengaturan::where('kunci', $nama)->delete()
            : Pengaturan::updateOrCreate(['kunci' => $nama], ['nilai' => Crypt::encryptString($kunci)]);
    }

    /** "…a1b2" untuk ditampilkan; null jika belum dipasang. */
    public function petunjuk(string $nama): ?string
    {
        $kunci = $this->ambil($nama);

        return $kunci ? '…'.substr($kunci, -4) : null;
    }

    public function mode(): string
    {
        $mode = Pengaturan::where('kunci', 'moderasi_mode')->value('nilai');

        return array_key_exists((string) $mode, self::MODE) ? $mode : 'mati';
    }

    public function aturMode(string $mode): void
    {
        Pengaturan::updateOrCreate(['kunci' => 'moderasi_mode'], ['nilai' => $mode]);
    }
}
