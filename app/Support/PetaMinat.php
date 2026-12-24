<?php

namespace App\Support;

use App\Models\MinatAnggota;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Peta minat untuk divisi Akademi: saringan query string → matriks kategori × level, rincian kelompok,
 * daftar nama (tanpa kontak), dan gambaran umum. Populasi = User::bersurvei().
 *
 * Privasi anak < 18: tidak pernah cocok dengan saringan wilayah/profesi dan tidak dihitung di sebaran
 * wilayah/profesi, agar tempat tinggal atau sekolahnya tidak bisa ditebak lewat saringan.
 */
final class PetaMinat
{
    public const PER_HALAMAN = 50;

    private const KUNCI = ['kategori', 'level', 'prioritas', 'usia', 'profesi', 'hari', 'waktu', 'format', 'wilayah'];

    /** @param array{kategori: ?string, level: ?string, prioritas: bool, usia: ?string, profesi: ?string, hari: ?string, waktu: ?string, format: ?string, wilayah: ?string} $saringan */
    private function __construct(public readonly array $saringan) {}

    /** Nilai bukan string atau di luar daftar pilihan dibuang (bukan galat). */
    public static function dariPermintaan(array $q): self
    {
        $ambil = fn (string $kunci, array $pilihan) => is_string($q[$kunci] ?? null) && in_array($q[$kunci], $pilihan, true) ? $q[$kunci] : null;

        $kategori = $ambil('kategori', Minat::slug());
        $wilayah = is_string($q['wilayah'] ?? null) && preg_match('/^\d{2}\.\d{2}(\.\d{2})?$/', $q['wilayah']) ? $q['wilayah'] : null;

        return new self([
            'kategori' => $kategori,
            'level' => $kategori ? $ambil('level', array_keys(Minat::LEVEL)) : null,
            'prioritas' => $kategori !== null && ($q['prioritas'] ?? null) === '1',
            'usia' => $ambil('usia', Survei::USIA),
            'profesi' => $ambil('profesi', Survei::PROFESI),
            'hari' => $ambil('hari', Survei::HARI),
            'waktu' => $ambil('waktu', Survei::WAKTU),
            'format' => $ambil('format', array_keys(Survei::FORMAT)),
            'wilayah' => $wilayah,
        ]);
    }

    /** @return array<string, string> saringan yang terisi, siap dipakai sebagai query string */
    public function aktif(): array
    {
        $hasil = [];
        foreach (self::KUNCI as $kunci) {
            $nilai = $this->saringan[$kunci];
            if ($nilai === true) {
                $hasil[$kunci] = '1';
            } elseif (is_string($nilai)) {
                $hasil[$kunci] = $nilai;
            }
        }

        return $hasil;
    }

    /** Anggota bersurvei + saringan non-minat (usia, profesi, wilayah, hari, waktu, format). */
    public function populasi(): Builder
    {
        $s = $this->saringan;

        return User::query()->bersurvei()
            ->when($s['usia'], fn ($q, $v) => $q->where('rentang_usia', $v))
            ->when($s['profesi'], fn ($q, $v) => $q->where('profesi', $v))
            ->when($s['format'], fn ($q, $v) => $q->where('format_meetup', $v))
            ->when($s['hari'], fn ($q, $v) => $q->whereJsonContains('hari', $v))
            ->when($s['waktu'], fn ($q, $v) => $q->whereJsonContains('waktu', $v))
            ->when($s['wilayah'], fn ($q, $v) => $q->where(fn ($w) => $w->where('kode_wilayah', $v)->orWhere('kode_wilayah', 'like', $v.'.%')))
            ->when($s['wilayah'] || $s['profesi'], fn ($q) => $q->where(fn ($w) => $w->whereNull('rentang_usia')->orWhere('rentang_usia', '!=', Survei::DI_BAWAH_18)));
    }

    /** populasi() yang punya minat pada kategori (dan level/prioritas) terpilih. */
    public function kelompok(): Builder
    {
        $s = $this->saringan;

        return $this->populasi()->when($s['kategori'], fn ($q, $kategori) => $q->whereHas('minat', fn ($m) => $m->where('kategori', $kategori)
            ->when($s['level'], fn ($m, $level) => $m->where('level', $level))
            ->when($s['prioritas'], fn ($m) => $m->where('prioritas', true))));
    }

    /** @return array<string, array{pemula: int, menengah: int, lanjut: int, prioritas: int}> 12 kategori, urut prioritas */
    public function matriks(): array
    {
        $minat = array_fill_keys(Minat::slug(), ['pemula' => 0, 'menengah' => 0, 'lanjut' => 0, 'prioritas' => 0]);
        $baris = MinatAnggota::whereIn('user_id', $this->populasi()->select('users.id'))
            ->selectRaw('kategori, level, prioritas, count(*) as n')->groupBy('kategori', 'level', 'prioritas')->get();
        foreach ($baris as $b) {
            if (isset($minat[$b->kategori][$b->level])) {
                $minat[$b->kategori][$b->level] += $b->n;
                $minat[$b->kategori]['prioritas'] += $b->prioritas ? $b->n : 0;
            }
        }
        // Sama seperti /admin/minat: prioritas lebih membedakan daripada jumlah level (survei lama meminta level untuk semua kategori).
        uasort($minat, fn ($a, $b) => [$b['prioritas'], $b['pemula'] + $b['menengah'] + $b['lanjut']] <=> [$a['prioritas'], $a['pemula'] + $a['menengah'] + $a['lanjut']]);

        return $minat;
    }

    /**
     * Rincian kelompok terpilih (null bila kategori kosong). Dihitung di PHP: populasi hanya ratusan orang.
     *
     * @return array{jumlah: int, jumlahPrioritas: int, jadwal: array<string, array<string, int>>, jadwalTerbaik: ?array{hari: string, waktu: string, n: int},
     *     format: array<string, int>, usia: array<string, int>, kabupaten: array<string, int>, kecamatanBanyumas: array<string, int>,
     *     profesi: array<string, int>, tools: array<string, int>, levelLain: array{pemula: int, menengah: int, lanjut: int},
     *     pemateri: list<array{nama: string, kesediaan: string, topik: ?string}>}|null
     */
    public function rincian(): ?array
    {
        $kategori = $this->saringan['kategori'];
        if (! $kategori) {
            return null;
        }

        $orang = $this->kelompok()
            ->with(['minat' => fn ($m) => $m->where('kategori', $kategori)])
            ->get(['id', 'nama', 'rentang_usia', 'profesi', 'kode_wilayah', 'format_meetup', 'hari', 'waktu', 'tools']);

        $jadwal = [];
        $terbaik = null;
        foreach (Survei::HARI as $hari) {
            foreach (Survei::WAKTU as $waktu) {
                $n = $orang->filter(fn ($u) => in_array($hari, $u->hari ?? [], true) && in_array($waktu, $u->waktu ?? [], true))->count();
                $jadwal[$hari][$waktu] = $n;
                if ($n > 0 && ($terbaik === null || $n > $terbaik['n'])) {
                    $terbaik = ['hari' => $hari, 'waktu' => $waktu, 'n' => $n];
                }
            }
        }

        $levelLain = ['pemula' => 0, 'menengah' => 0, 'lanjut' => 0];
        MinatAnggota::whereIn('user_id', $this->populasi()->select('users.id'))->where('kategori', $kategori)
            ->selectRaw('level, count(*) as n')->groupBy('level')->get()
            ->each(function ($b) use (&$levelLain) {
                if (isset($levelLain[$b->level])) {
                    $levelLain[$b->level] = (int) $b->n;
                }
            });

        $pemateri = $this->populasi()
            ->whereIn('bersedia_pemateri', ['ya', 'mungkin'])
            ->whereHas('minat', fn ($m) => $m->where('kategori', $kategori)->where('level', 'lanjut'))
            ->get(['id', 'nama', 'rentang_usia', 'bersedia_pemateri', 'topik_pemateri'])
            ->sortBy(fn ($u) => [$u->bersedia_pemateri === 'ya' ? 0 : 1, $u->nama])
            ->map(fn ($u) => ['nama' => $u->namaPublik(), 'kesediaan' => $u->bersedia_pemateri, 'topik' => $u->topik_pemateri])
            ->values()->all();

        $dewasa = $orang->reject(fn ($u) => $u->diBawah18());

        return [
            'jumlah' => $orang->count(),
            'jumlahPrioritas' => $orang->filter(fn ($u) => $u->minat->contains('prioritas', true))->count(),
            'jadwal' => $jadwal,
            'jadwalTerbaik' => $terbaik,
            'format' => collect(Survei::FORMAT)->map(fn ($label, $kunci) => $orang->where('format_meetup', $kunci)->count())->all(),
            'usia' => self::hitungUsia($orang),
            ...self::sebaranWilayah($dewasa),
            'profesi' => $dewasa->whereNotNull('profesi')->countBy('profesi')->sortDesc()->take(8)->all(),
            'tools' => $orang->flatMap(fn ($u) => $u->tools ?? [])->countBy()->sortDesc()->take(8)->all(),
            'levelLain' => $levelLain,
            'pemateri' => $pemateri,
        ];
    }

    /**
     * Daftar anggota kelompok, 50 per halaman, saringan ikut di tautan halaman. Kolom kontak (email, WA, Instagram)
     * sengaja tidak diambil. Yang memprioritaskan kategori terpilih tampil dulu, lalu urut nama.
     */
    public function daftar(): LengthAwarePaginator
    {
        $kategori = $this->saringan['kategori'];

        return $this->kelompok()
            ->select(['users.id', 'users.nama', 'users.rentang_usia', 'users.profesi', 'users.kode_wilayah', 'users.domisili', 'users.bersedia_pemateri'])
            ->with('minat')
            ->withCount(['pendaftaran as jumlah_hadir' => fn ($q) => $q->whereNotNull('hadir_at')])
            ->when($kategori, fn ($q, $k) => $q->orderByDesc(
                MinatAnggota::selectRaw('max(prioritas)')->whereColumn('user_id', 'users.id')->where('kategori', $k)
            ))
            ->orderBy('users.nama')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();
    }

    /**
     * Gambaran umum seluruh anggota bersurvei (tanpa saringan).
     *
     * @return array{total: int, terkonfirmasi: int, baru30Hari: int, bersediaPemateri: int, usia: array<string, int>,
     *     kabupaten: array<string, int>, kecamatanBanyumas: array<string, int>, pertumbuhan: array<string, int>}
     */
    public function gambaran(): array
    {
        $orang = User::query()->bersurvei()->get(['id', 'rentang_usia', 'kode_wilayah', 'profil_lengkap_at', 'bersedia_pemateri', 'created_at']);

        $pertumbuhan = [];
        for ($i = 11; $i >= 0; $i--) {
            $pertumbuhan[now()->startOfMonth()->subMonths($i)->format('Y-m')] = 0;
        }
        foreach ($orang as $u) {
            $bulan = $u->created_at?->format('Y-m');
            if ($bulan !== null && isset($pertumbuhan[$bulan])) {
                $pertumbuhan[$bulan]++;
            }
        }

        return [
            'total' => $orang->count(),
            'terkonfirmasi' => $orang->whereNotNull('profil_lengkap_at')->count(),
            'baru30Hari' => $orang->filter(fn ($u) => $u->created_at?->gte(now()->subDays(30)))->count(),
            'bersediaPemateri' => $orang->whereIn('bersedia_pemateri', ['ya', 'mungkin'])->count(),
            'usia' => self::hitungUsia($orang),
            ...self::sebaranWilayah($orang->reject(fn ($u) => $u->diBawah18())),
            'pertumbuhan' => $pertumbuhan,
        ];
    }

    /** @return array<string, int> per rentang Survei::USIA (+ "Belum diisi" bila ada) */
    private static function hitungUsia($orang): array
    {
        $usia = collect(Survei::USIA)->mapWithKeys(fn ($r) => [$r => $orang->where('rentang_usia', $r)->count()])->all();
        $kosong = $orang->whereNull('rentang_usia')->count();

        return $kosong ? $usia + ['Belum diisi' => $kosong] : $usia;
    }

    /**
     * Sebaran kabupaten dan kecamatan Banyumas. Panggil dengan orang dewasa saja (aturan privasi anak).
     *
     * @return array{kabupaten: array<string, int>, kecamatanBanyumas: array<string, int>}
     */
    private static function sebaranWilayah($orang): array
    {
        $berkode = $orang->filter(fn ($u) => filled($u->kode_wilayah));
        $label = fn (string $kode) => Wilayah::nama($kode) ?? $kode;

        return [
            'kabupaten' => $berkode->countBy(fn ($u) => $label(substr($u->kode_wilayah, 0, 5)))->sortDesc()->all(),
            'kecamatanBanyumas' => $berkode->filter(fn ($u) => strlen($u->kode_wilayah) === 8 && str_starts_with($u->kode_wilayah, '33.02.'))
                ->countBy(fn ($u) => $label($u->kode_wilayah))->sortDesc()->all(),
        ];
    }
}
