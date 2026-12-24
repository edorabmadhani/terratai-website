<?php

namespace App\Support;

/**
 * Peta Indonesia di beranda (SVG buatan server): daratan titik-titik (resources/peta/indonesia.txt, dibuat
 * scripts/buat-peta-titik.mjs), Banyumas sebagai pusat, dan satu simpul per provinsi yang punya anggota.
 */
class PetaIndonesia
{
    public const KODE_PUSAT = '33.02'; // Kabupaten Banyumas

    public const LEBAR = 1030;

    public const TINGGI = 400;

    private const PUSAT = [109.2, -7.43];

    /** Titik tengah kira-kira tiap provinsi: kode Kemendagri => [bujur, lintang]. */
    private const PROVINSI = [
        '11' => [96.7, 4.6], '12' => [99.0, 2.3], '13' => [100.6, -0.8], '14' => [101.8, 0.5], '15' => [102.8, -1.6],
        '16' => [104.2, -3.2], '17' => [102.6, -3.7], '18' => [105.1, -4.9], '19' => [106.2, -2.4], '21' => [104.5, 1.0],
        '31' => [106.8, -6.15], '32' => [107.7, -6.9], '33' => [110.5, -7.1], '34' => [110.4, -7.85], '35' => [112.6, -7.7],
        '36' => [106.0, -6.5], '51' => [115.1, -8.4], '52' => [117.5, -8.7], '53' => [121.3, -8.7], '61' => [111.1, 0.0],
        '62' => [113.4, -1.6], '63' => [115.4, -3.0], '64' => [116.5, 0.5], '65' => [116.6, 3.1], '71' => [124.6, 1.1],
        '72' => [121.0, -1.2], '73' => [120.0, -4.0], '74' => [122.2, -4.1], '75' => [122.4, 0.65], '76' => [119.3, -2.5],
        '81' => [129.5, -3.1], '82' => [127.9, 0.9], '91' => [139.3, -2.7], '92' => [133.4, -1.3], '93' => [139.7, -7.4],
        '94' => [136.3, -3.7], '95' => [139.3, -4.6], '96' => [131.9, -1.0],
    ];

    /** @return array{0: float, 1: float} */
    public static function titik(float $bujur, float $lintang): array
    {
        return [round(($bujur - 94) * 21.5, 1), round((7 - $lintang) * 21.5, 1)];
    }

    /**
     * Angka di bawah Sebaran::AMBANG tidak pernah keluar dari sini (null), juga ukuran simpulnya tidak membedakan.
     *
     * @param  array<string, int>  $perKabupaten  kode kabupaten => jumlah
     * @param  list<string>  $kodeChapter  kode kabupaten/kota chapter aktif
     * @return array{pusat: array<string, mixed>, simpul: list<array<string, mixed>>}
     */
    public static function tata(array $perKabupaten, array $kodeChapter = []): array
    {
        $perProvinsi = [];
        foreach ($perKabupaten as $kode => $n) {
            if ((string) $kode !== self::KODE_PUSAT) {
                $provinsi = substr((string) $kode, 0, 2);
                $perProvinsi[$provinsi] = ($perProvinsi[$provinsi] ?? 0) + $n;
            }
        }
        $chapter = [];
        foreach ($kodeChapter as $kode) {
            $provinsi = substr($kode, 0, 2);
            $chapter[$provinsi][] = Wilayah::singkat(Wilayah::nama($kode) ?? $kode);
            $perProvinsi[$provinsi] ??= 0;
        }
        arsort($perProvinsi);

        [$px, $py] = self::titik(...self::PUSAT);
        $simpul = [];
        foreach ($perProvinsi as $kode => $n) {
            if (! isset(self::PROVINSI[$kode])) {
                continue;
            }
            [$x, $y] = self::titik(...self::PROVINSI[$kode]);
            $jarak = hypot($x - $px, $y - $py);
            $simpul[] = [
                'kode' => (string) $kode,
                'nama' => (Wilayah::nama((string) $kode) ?? (string) $kode).((string) $kode === '33' ? ' (luar Banyumas)' : ''),
                'jumlah' => Sebaran::tampil($n),
                'chapter' => $chapter[$kode] ?? [],
                'x' => $x,
                'y' => $y,
                'r' => match (true) {
                    $n >= 50 => 9, $n >= 10 => 7.5, $n >= Sebaran::AMBANG => 6, default => 5
                },
                // Busur melengkung ke atas dari pusat
                'garis' => sprintf('M%.1f %.1f Q%.1f %.1f %.1f %.1f', $px, $py, ($px + $x) / 2, min($py, $y) - $jarak * 0.22, $x, $y),
            ];
        }

        return [
            'pusat' => ['x' => $px, 'y' => $py, 'jumlah' => Sebaran::tampil($perKabupaten[self::KODE_PUSAT] ?? 0)],
            'simpul' => $simpul,
        ];
    }

    public static function daratan(): string
    {
        return trim((string) file_get_contents(resource_path('peta/indonesia.txt')));
    }
}
