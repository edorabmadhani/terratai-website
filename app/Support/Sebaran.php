<?php

namespace App\Support;

use App\Models\Chapter;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Sebaran anggota aktif. Publik (beranda): peta Indonesia per provinsi + daftar kabupaten/kota. Anggota (dasbor): ubin per kecamatan.
 * Privasi: angka < AMBANG tidak pernah dikirim ke peramban (termasuk atribut data-*); ubin kecamatan hanya menyala
 * jika anggotanya >= AMBANG. Janji di form & kebijakan privasi: kecamatan perorangan hanya untuk pengurus.
 */
class Sebaran
{
    public const AMBANG = 3;

    private const MAKS_BARIS = 8;

    /** @return array<string, mixed> */
    public function data(bool $detail): array
    {
        return Cache::remember('sebaran.v3:'.($detail ? 'kecamatan' : 'kabupaten'), 60, fn () => $this->hitung($detail));
    }

    /** Dipanggil saat chapter berubah agar peta langsung ikut. */
    public static function lupakanCache(): void
    {
        Cache::forget('sebaran.v3:kabupaten');
        Cache::forget('sebaran.v3:kecamatan');
    }

    /** Angka yang aman ditampilkan: null jika di bawah ambang. */
    public static function tampil(int $n): ?int
    {
        return $n >= self::AMBANG ? $n : null;
    }

    private function hitung(bool $detail): array
    {
        $aktif = User::query()->aktif();
        $perKode = (clone $aktif)->whereNotNull('kode_wilayah')->selectRaw('kode_wilayah, count(*) as n')
            ->groupBy('kode_wilayah')->pluck('n', 'kode_wilayah')->mapWithKeys(fn ($n, $k) => [(string) $k => (int) $n]);

        $perKabupaten = [];
        foreach ($perKode as $kode => $n) {
            $perKabupaten[substr($kode, 0, 5)][$kode] = $n;
        }
        uasort($perKabupaten, fn ($a, $b) => array_sum($b) <=> array_sum($a));

        $data = [
            'total' => (clone $aktif)->count(),
            'baru' => (clone $aktif)->where('profil_lengkap_at', '>=', now()->subDays(7))->count(),
            'belum_isi' => (clone $aktif)->whereNull('kode_wilayah')->count(),
            'jumlah_kabupaten' => count($perKabupaten),
            'jumlah_kecamatan' => $perKode->keys()->filter(fn ($k) => strlen($k) === 8)->count(),
        ];
        $chapter = $detail ? [] : Chapter::aktif()->orderBy('id')->pluck('kode_wilayah')->all();
        $data += $detail ? $this->ubin($perKabupaten) : $this->peta($perKabupaten, $chapter);
        $data['versi'] = md5(json_encode([$data['total'], $data['belum_isi'], $perKode->all(), $chapter]));

        return $data;
    }

    /** @param array<string, array<string, int>> $perKabupaten urut dari terbanyak @param list<string> $chapter kode kabupaten */
    private function peta(array $perKabupaten, array $chapter): array
    {
        $jumlah = array_map('array_sum', $perKabupaten);

        return [
            'peta' => $jumlah === [] ? null : PetaIndonesia::tata($jumlah, $chapter),
            'teratas' => collect($jumlah)->filter(fn ($n) => $n >= self::AMBANG)->take(5)
                ->map(fn ($n, $kode) => ['nama' => Wilayah::singkat(Wilayah::nama((string) $kode) ?? (string) $kode), 'induk' => null, 'jumlah' => $n])
                ->values()->all(),
        ];
    }

    /** Satu baris per kabupaten/kota: semua kecamatannya (data Kemendagri) sebagai ubin. @param array<string, array<string, int>> $perKabupaten */
    private function ubin(array $perKabupaten): array
    {
        $baris = [];
        $kecamatanTampil = [];
        $sisa = ['jumlah' => 0, 'daerah' => 0];
        foreach ($perKabupaten as $kab => $isi) {
            $total = array_sum($isi);
            if (count($baris) >= self::MAKS_BARIS) {
                $sisa['jumlah'] += $total;
                $sisa['daerah']++;

                continue;
            }
            $namaKab = Wilayah::singkat(Wilayah::nama($kab) ?? $kab);
            $ubin = [];
            foreach (array_keys(Wilayah::anak($kab)) as $kodeKec) {
                $kodeKec = (string) $kodeKec;
                $n = $isi[$kodeKec] ?? 0;
                $ubin[$kodeKec] = [
                    'kode' => $kodeKec,
                    'nama' => Wilayah::nama($kodeKec),
                    'jumlah' => self::tampil($n), // null = kosong ATAU < ambang (tidak dibedakan di peramban)
                    'tingkat' => match (true) {
                        $n >= 10 => 3, $n >= 5 => 2, $n >= self::AMBANG => 1, default => 0
                    },
                ];
                if ($n >= self::AMBANG) {
                    $kecamatanTampil[] = ['nama' => Wilayah::nama($kodeKec), 'induk' => $namaKab, 'jumlah' => $n];
                }
            }
            ksort($ubin);
            $baris[] = [
                'kode' => $kab,
                'nama' => $namaKab,
                'jumlah' => self::tampil($total),
                'terisi' => count(array_filter($isi, fn ($n, $k) => strlen($k) === 8 && $n > 0, ARRAY_FILTER_USE_BOTH)),
                'semua' => count($ubin),
                'belum_pilih' => self::tampil($isi[$kab] ?? 0),
                'ubin' => array_values($ubin),
            ];
        }

        return [
            'baris' => $baris,
            'baris_lain' => $sisa['daerah'] > 0 ? ['daerah' => $sisa['daerah'], 'jumlah' => self::tampil($sisa['jumlah'])] : null,
            'teratas' => collect($kecamatanTampil)->sortByDesc('jumlah')->take(5)->values()->all(),
        ];
    }
}
