<?php

namespace App\Support;

use App\Models\Wilayah as ModelWilayah;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Wilayah Kemendagri: provinsi "33" → kabupaten/kota "33.02" → kecamatan "33.02.27".
 * Publik hanya melihat kabupaten/kota (kecamatan lebih dekat ke alamat rumah); kecamatan hanya untuk pengurus.
 */
class Wilayah
{
    /** Ganti jika data wilayah diperbarui, agar cache lama tidak terpakai. */
    private const VERSI = 'kepmendagri-2025';

    public const PROVINSI_BAWAAN = '33';

    /** Empat kecamatan Purwokerto (Kab. Banyumas): label publiknya "Purwokerto". */
    public const PURWOKERTO = ['33.02.24', '33.02.25', '33.02.26', '33.02.27'];

    /** @var array<string, string> */
    private static array $memo = [];

    /** Anak sebuah wilayah (null = semua provinsi), diurutkan menurut nama. @return array<string, string> kode => nama */
    public static function anak(?string $induk): array
    {
        if ($induk !== null && ! preg_match('/^\d{2}(\.\d{2})?$/', $induk)) {
            return [];
        }

        return Cache::rememberForever('wilayah:'.self::VERSI.':anak:'.($induk ?? 'akar'), function () use ($induk) {
            $daftar = ModelWilayah::query()
                ->when($induk, fn ($q) => $q->where('induk', $induk), fn ($q) => $q->whereNull('induk'))
                ->pluck('nama', 'kode')->all();
            uasort($daftar, fn ($a, $b) => strcmp(self::tanpaAwalan($a), self::tanpaAwalan($b)));

            return $daftar;
        });
    }

    /** Semua kabupaten/kota dikelompokkan per provinsi, untuk <select> tanpa JavaScript. @return array<string, array<string, string>> */
    public static function kabupatenPerProvinsi(): array
    {
        return Cache::rememberForever('wilayah:'.self::VERSI.':kabupaten-per-provinsi', function () {
            $hasil = [];
            foreach (self::anak(null) as $kode => $nama) {
                $hasil[$nama] = self::anak((string) $kode);
            }

            return $hasil;
        });
    }

    /**
     * Cari wilayah lintas tingkat untuk kotak "Cari cepat". Semua kata harus ada di nama wilayah atau induknya.
     * Peringkat: nama sama persis → diawali kata kunci → memuat kata kunci → cocok lewat nama induk.
     *
     * @return list<array{kode: string, nama: string, keterangan: string, tingkat: string}>
     */
    public static function cari(string $kata, int $batas = 15): array
    {
        // Nama wilayah hanya huruf, angka, spasi, titik, petik, tanda hubung: buang sisanya (termasuk % dan _ milik LIKE)
        $kata = trim(preg_replace('/\s+/u', ' ', preg_replace("/[^\p{L}\p{N}\s.'-]/u", '', mb_strtolower($kata)) ?? '') ?? '');
        if (mb_strlen($kata) < 2) {
            return [];
        }

        return Cache::remember('wilayah:'.self::VERSI.':cari:'.md5($kata.'|'.$batas), 86400, fn () => self::cariLangsung($kata, $batas));
    }

    /** @return list<array{kode: string, nama: string, keterangan: string, tingkat: string}> */
    private static function cariLangsung(string $kata, int $batas): array
    {
        $token = array_slice(explode(' ', $kata), 0, 4);
        $dasar = fn () => DB::table('wilayah as w')
            ->leftJoin('wilayah as i', 'i.kode', '=', 'w.induk')
            ->leftJoin('wilayah as k', 'k.kode', '=', 'i.induk')
            ->select('w.kode', 'w.nama', 'i.nama as nama_induk', 'k.nama as nama_kakek');

        $calon = $dasar()->where('w.nama', 'like', '%'.$kata.'%')->limit(80)->get();
        if ($calon->count() < $batas) {
            $lintas = $dasar();
            foreach ($token as $t) {
                $lintas->where(fn ($w) => $w->where('w.nama', 'like', "%{$t}%")->orWhere('i.nama', 'like', "%{$t}%")->orWhere('k.nama', 'like', "%{$t}%"));
            }
            $calon = $calon->concat($lintas->limit(80)->get())->unique('kode');
        }

        $skor = function ($w) use ($kata) {
            $nama = self::tanpaAwalan($w->nama);
            $nilai = match (true) {
                $nama === $kata || Str::lower($w->nama) === $kata => 0,
                str_starts_with($nama, $kata) || str_starts_with(Str::lower($w->nama), $kata) => 1,
                str_contains(Str::lower($w->nama), $kata) => 2,
                default => 3,
            };

            // Seri: provinsi → kabupaten/kota → kecamatan, lalu yang dekat (Banyumas Raya → Jawa Tengah → lainnya), lalu abjad
            $dekat = match (true) {
                in_array(substr($w->kode, 0, 5), array_keys(Domisili::AREA_KABUPATEN), true) => 0,
                str_starts_with($w->kode, self::PROVINSI_BAWAAN) => 1,
                default => 2,
            };

            return [$nilai, strlen($w->kode), $dekat, $nama];
        };

        return $calon->sortBy([fn ($a, $b) => $skor($a) <=> $skor($b)])->take($batas)->map(fn ($w) => [
            'kode' => $w->kode,
            'nama' => $w->nama,
            'keterangan' => implode(', ', array_filter([$w->nama_induk, $w->nama_kakek])),
            'tingkat' => match (strlen($w->kode)) {
                2 => 'Provinsi', 5 => str_starts_with($w->nama, 'Kota') ? 'Kota' : 'Kabupaten', default => 'Kecamatan'
            },
        ])->values()->all();
    }

    public static function nama(?string $kode): ?string
    {
        if (! $kode) {
            return null;
        }
        if (! array_key_exists($kode, self::$memo)) {
            self::$memo[$kode] = strlen($kode) <= 5
                ? (self::kabupatenDanProvinsi()[$kode] ?? null)
                : ModelWilayah::whereKey($kode)->value('nama');
        }

        return self::$memo[$kode];
    }

    /** Label di halaman publik: "Purwokerto", "Banyumas", "Kota Semarang". */
    public static function labelPublik(?string $kode, ?string $domisiliLama = null): string
    {
        if (! $kode) {
            return Domisili::singkat((string) $domisiliLama);
        }
        if (in_array($kode, self::PURWOKERTO, true) || ($kode === '33.02' && $domisiliLama === 'Purwokerto')) {
            return 'Purwokerto';
        }

        return self::singkat(self::nama(substr($kode, 0, 5)) ?? '');
    }

    /** Label untuk pengurus: "Purwokerto Utara, Kabupaten Banyumas, Jawa Tengah". */
    public static function labelLengkap(?string $kode): string
    {
        if (! $kode) {
            return '';
        }
        $bagian = array_filter([
            strlen($kode) === 8 ? self::nama($kode) : null,
            self::nama(substr($kode, 0, 5)),
            self::nama(substr($kode, 0, 2)),
        ]);

        return implode(', ', $bagian);
    }

    /** "Kabupaten Banyumas" → "Banyumas"; "Kota Administrasi Jakarta Selatan" → "Jakarta Selatan"; kota lain tetap "Kota …". */
    public static function singkat(string $nama): string
    {
        return preg_replace('/^(Kabupaten Administrasi |Kota Administrasi |Kabupaten )/', '', $nama) ?? $nama;
    }

    /** Pilihan saringan kabupaten/kota dari daftar kode yang ada. @param iterable<string> $kodeKabupaten @return array<string, string> */
    public static function pilihanKabupaten(iterable $kodeKabupaten): array
    {
        $hasil = [];
        foreach ($kodeKabupaten as $kode) {
            if ($nama = self::nama((string) $kode)) {
                $hasil[(string) $kode] = self::singkat($nama);
            }
        }
        asort($hasil);

        return $hasil;
    }

    /** @return array<string, string> */
    private static function kabupatenDanProvinsi(): array
    {
        return Cache::rememberForever('wilayah:'.self::VERSI.':kabprov', fn () => ModelWilayah::query()
            ->whereRaw('length(kode) <= 5')->pluck('nama', 'kode')->mapWithKeys(fn ($n, $k) => [(string) $k => $n])->all());
    }

    private static function tanpaAwalan(string $nama): string
    {
        return Str::lower(preg_replace('/^(Kabupaten Administrasi |Kota Administrasi |Kabupaten |Kota )/', '', $nama) ?? $nama);
    }
}
