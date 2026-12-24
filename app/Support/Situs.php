<?php

namespace App\Support;

use App\Models\Pengaturan;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** Akses pengaturan situs (dengan cache). Dibagikan ke semua view sebagai `$situs`. */
class Situs
{
    private const KUNCI_CACHE = 'situs.pengaturan.v1';

    /** @var array<string, string>|null */
    private ?array $nilai = null;

    /** @return array<string, string> */
    private function semua(): array
    {
        if ($this->nilai !== null) {
            return $this->nilai;
        }
        try {
            $tersimpan = Cache::rememberForever(self::KUNCI_CACHE, fn () => Pengaturan::pluck('nilai', 'kunci')->all());
        } catch (Throwable $e) {
            report($e);
            $tersimpan = []; // database/cache bermasalah: situs tetap tampil dengan nilai bawaan
        }
        $hasil = DaftarPengaturan::bawaan();
        foreach (DaftarPengaturan::bidang() as $kunci => $b) {
            if (array_key_exists($kunci, $tersimpan) && ($tersimpan[$kunci] !== null && $tersimpan[$kunci] !== '' || ! empty($b['kosong_ok']))) {
                $hasil[$kunci] = (string) ($tersimpan[$kunci] ?? '');
            }
        }

        return $this->nilai = $hasil;
    }

    public function ambil(string $kunci): string
    {
        return $this->semua()[$kunci] ?? '';
    }

    public function __get(string $kunci): string
    {
        return $this->ambil($kunci);
    }

    /**
     * Kanal komunitas PUBLIK yang terisi (footer, bilah kanal beranda, JSON-LD).
     * Grup WhatsApp sengaja tidak ada di sini: hanya untuk anggota, lihat waGrup().
     *
     * @return list<array{nama: string, url: string, ikon: string}>
     */
    public function kanal(): array
    {
        $daftar = [
            ['nama' => 'Instagram', 'url' => $this->ambil('instagram_url'), 'ikon' => 'instagram'],
            ['nama' => 'Discord', 'url' => $this->ambil('discord_url'), 'ikon' => 'discord'],
            ['nama' => 'YouTube', 'url' => $this->ambil('youtube_url'), 'ikon' => 'youtube'],
            ['nama' => 'TikTok', 'url' => $this->ambil('tiktok_url'), 'ikon' => 'tiktok'],
            ['nama' => 'Email', 'url' => $this->ambil('email_kontak') ? 'mailto:'.$this->ambil('email_kontak') : '', 'ikon' => 'mail'],
        ];

        return array_values(array_filter($daftar, fn ($k) => $k['url'] !== ''));
    }

    /**
     * Tautan grup WhatsApp. HANYA untuk anggota yang profilnya lengkap & tidak diblokir (dasbor /saya).
     * Jangan tampilkan di halaman publik: tautan undangan grup mudah dipanen bot spam.
     */
    public function waGrup(): ?string
    {
        return $this->ambil('wa_grup_url') ?: null;
    }

    public function disembunyikan(): bool
    {
        return $this->ambil('sembunyikan_dari_google') === '1';
    }

    /** Buang cache lintas-request DAN memo di instance yang sedang hidup. */
    public static function lupakanCache(): void
    {
        Cache::forget(self::KUNCI_CACHE);
        app(self::class)->nilai = null;
    }
}
