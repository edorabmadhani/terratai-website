<?php

namespace App\Support;

use App\Models\Acara;
use App\Models\MinatAnggota;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Angka nyata untuk beranda (tab "Belajar bareng", "Minat anggota"). Peta sebaran: App\Support\Sebaran.
 * Disimpan di cache 10 menit. Di bawah ambang anggota, view menampilkan teks umum, bukan angka.
 */
class Statistik
{
    private const KUNCI_CACHE = 'statistik.beranda.v2';

    /** @var array<string, mixed>|null */
    private ?array $data = null;

    public function __construct(private Situs $situs) {}

    /** @return array<string, mixed> */
    private function data(): array
    {
        return $this->data ??= Cache::remember(self::KUNCI_CACHE, 600, fn () => $this->hitung());
    }

    /** @return array<string, mixed> */
    private function hitung(): array
    {
        $aktif = User::query()->aktif();

        $minat = MinatAnggota::query()
            ->whereIn('user_id', User::query()->aktif()->select('id'))
            ->selectRaw('kategori, count(*) as jumlah')
            ->groupBy('kategori')
            ->pluck('jumlah', 'kategori')
            ->all();

        return [
            'anggota' => (clone $aktif)->count(),
            'acara_terlaksana' => Acara::query()->selesai()->count(),
            // Jumlah kabupaten/kota dari kode_wilayah: sumber yang sama dengan peta Sebaran, agar angkanya tidak berselisih
            'daerah' => (clone $aktif)->whereNotNull('kode_wilayah')->distinct()->pluck('kode_wilayah')
                ->map(fn ($kode) => substr((string) $kode, 0, 5))->unique()->count(),
            // Semua kategori selalu ada (0 jika belum ada peminat), urutan mengikuti Minat::semua()
            'minat' => array_map(fn ($slug) => (int) ($minat[$slug] ?? 0), array_combine(Minat::slug(), Minat::slug())),
        ];
    }

    public function cukup(): bool
    {
        return $this->anggota() >= (int) $this->situs->ambil('ambang_statistik');
    }

    public function anggota(): int
    {
        return $this->data()['anggota'];
    }

    public function acaraTerlaksana(): int
    {
        return $this->data()['acara_terlaksana'];
    }

    public function daerah(): int
    {
        return $this->data()['daerah'];
    }

    /** @return array<string, int> slug kategori => jumlah peminat */
    public function minat(): array
    {
        return $this->data()['minat'];
    }

    /**
     * Tinggi batang grafik sebagai kelas Tailwind (kelipatan 5%, minimal 5%).
     * Kelas ditulis literal agar ikut ter-build; CSP melarang style="height:…".
     */
    public static function kelasTinggi(int $nilai, int $maks): string
    {
        $kelas = [
            'h-[5%]', 'h-[10%]', 'h-[15%]', 'h-[20%]', 'h-[25%]', 'h-[30%]', 'h-[35%]', 'h-[40%]', 'h-[45%]', 'h-[50%]',
            'h-[55%]', 'h-[60%]', 'h-[65%]', 'h-[70%]', 'h-[75%]', 'h-[80%]', 'h-[85%]', 'h-[90%]', 'h-[95%]', 'h-[100%]',
        ];
        $langkah = $maks > 0 ? (int) round($nilai / $maks * 20) : 0;

        return $kelas[max(1, min(20, $langkah)) - 1];
    }

    /** Lebar batang hasil voting (kelipatan 5%, 0 = tanpa batang). Kelas literal agar ikut ter-build. */
    public static function kelasLebar(int $nilai, int $total): string
    {
        $kelas = [
            'w-0', 'w-[5%]', 'w-[10%]', 'w-[15%]', 'w-[20%]', 'w-[25%]', 'w-[30%]', 'w-[35%]', 'w-[40%]', 'w-[45%]', 'w-[50%]',
            'w-[55%]', 'w-[60%]', 'w-[65%]', 'w-[70%]', 'w-[75%]', 'w-[80%]', 'w-[85%]', 'w-[90%]', 'w-[95%]', 'w-full',
        ];
        $langkah = $total > 0 ? (int) round($nilai / $total * 20) : 0;

        return $kelas[$nilai > 0 ? max(1, min(20, $langkah)) : 0];
    }

    /** Ukuran titik peta: kecil / sedang / besar menurut porsi anggota. */
    public static function kelasTitik(int $nilai, int $maks): string
    {
        $porsi = $maks > 0 ? $nilai / $maks : 0;

        return match (true) {
            $porsi >= 0.6 => 'size-4',
            $porsi >= 0.25 => 'size-3',
            default => 'size-2',
        };
    }

    public static function lupakanCache(): void
    {
        Cache::forget(self::KUNCI_CACHE);
    }
}
