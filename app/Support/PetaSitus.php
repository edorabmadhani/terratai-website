<?php

namespace App\Support;

use App\Models\Acara;
use App\Models\Artikel;
use App\Models\Chapter;
use App\Models\JabatanPengurus;
use App\Models\Karya;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Isi sitemap per bagian (dipakai sitemap.xml dan IndexNow). Hanya halaman publik yang boleh diindeks:
 * acara terbit (bukan batal), tulisan terbit, karya tayang, profil anggota yang sudah dikonfirmasi pemiliknya.
 */
class PetaSitus
{
    public const BAGIAN = ['halaman', 'blog', 'acara', 'karya', 'anggota'];

    /** @return list<array{loc: string, lastmod: ?Carbon, gambar: list<string>}> */
    public function bagian(string $jenis): array
    {
        return match ($jenis) {
            'halaman' => $this->halaman(),
            'blog' => $this->blog(),
            'acara' => Acara::query()->where('status', Acara::TERBIT)->orderByDesc('mulai_at')->get(['slug', 'foto', 'updated_at'])
                ->map(fn (Acara $a) => $this->entri($a->url(), $a->updated_at, $a->foto))->all(),
            'karya' => Karya::tayang()->latest('karya.updated_at')->get(['karya.slug', 'karya.foto', 'karya.updated_at', 'karya.user_id'])
                ->map(fn (Karya $k) => $this->entri($k->url(), $k->updated_at, $k->foto))->all(),
            'anggota' => $this->profilAnggota()->get(['username', 'updated_at'])
                ->map(fn (User $u) => $this->entri(route('anggota.show', $u->username), $u->updated_at))->all(),
            default => [],
        };
    }

    /** @return list<array{loc: string, lastmod: ?Carbon, gambar: list<string>}> */
    public function semua(): array
    {
        return array_merge(...array_map(fn ($j) => $this->bagian($j), self::BAGIAN));
    }

    /** @param list<array{lastmod: ?Carbon}> $entri */
    public static function terakhir(array $entri): ?Carbon
    {
        return collect($entri)->pluck('lastmod')->filter()->max();
    }

    /** @return list<array{loc: string, lastmod: ?Carbon, gambar: list<string>}> */
    private function halaman(): array
    {
        $acara = $this->waktu(Acara::query()->where('status', Acara::TERBIT)->max('updated_at'));
        $blog = self::terakhir($this->blog());
        $karya = $this->waktu(Karya::tayang()->max('karya.updated_at'));
        $anggota = $this->waktu($this->profilAnggota()->max('updated_at'));
        // Tanpa catatan IndexNow (diperbarui tiap jam) agar beranda tidak dianggap berubah terus
        $pengaturan = $this->waktu(Pengaturan::whereNotIn('kunci', ['indexnow_kunci', 'indexnow_terakhir'])->max('updated_at'));
        $berkas = fn (string $view) => Carbon::createFromTimestamp((int) @filemtime(resource_path("views/{$view}.blade.php")));

        return [
            $this->entri(route('beranda'), collect([$acara, $blog, $karya, $pengaturan, $berkas('beranda')])->filter()->max()),
            $this->entri(route('acara.index'), $acara),
            $this->entri(route('blog.index'), $blog),
            $this->entri(route('karya.index'), $karya),
            $this->entri(route('anggota.index'), $anggota),
            $this->entri(route('pengurus'), $this->waktu(JabatanPengurus::max('updated_at')) ?? $berkas('pengurus')),
            $this->entri(route('kemitraan'), $berkas('kemitraan')),
            $this->entri(route('chapter'), $this->waktu(Chapter::aktif()->max('updated_at')) ?? $berkas('chapter')),
            $this->entri(route('program.index'), $this->waktu(Program::query()->where('status', '!=', Program::DRAF)->max('updated_at')) ?? $berkas('program/index')),
            ...Program::query()->tampil()->get(['slug', 'status', 'updated_at'])->map(fn (Program $p) => $this->entri($p->url(), $p->updated_at))->all(),
            ...array_map(fn (string $jenis) => $this->entri(route('use-case', $jenis), $berkas('use-case')), UseCase::JENIS),
            $this->entri(route('tentang'), $pengaturan ?? $berkas('tentang')),
            $this->entri(route('privasi'), $berkas('privasi')),
        ];
    }

    /** Tulisan terbit + halaman kategori yang punya tulisan (halaman kategori bisa diindeks, kanonik sendiri). */
    private function blog(): array
    {
        $tulisan = Artikel::terbit()->get(['slug', 'kategori', 'foto_sampul', 'updated_at', 'terbit_at']);
        $entri = $tulisan->map(fn (Artikel $a) => $this->entri($a->url(), max($a->updated_at, $a->terbit_at), $a->foto_sampul))->all();
        foreach ($tulisan->whereNotNull('kategori')->groupBy('kategori') as $kategori => $isi) {
            if (in_array($kategori, Minat::slug(), true)) {
                $entri[] = $this->entri(route('blog.index', ['kategori' => $kategori]), $isi->map(fn ($a) => max($a->updated_at, $a->terbit_at))->max());
            }
        }

        return $entri;
    }

    private function profilAnggota()
    {
        return User::query()->publik()->whereNotNull('profil_lengkap_at')->whereNotNull('username');
    }

    /** @return array{loc: string, lastmod: ?Carbon, gambar: list<string>} */
    private function entri(string $loc, mixed $lastmod, ?string $gambar = null): array
    {
        return ['loc' => $loc, 'lastmod' => $this->waktu($lastmod), 'gambar' => $gambar ? [url($gambar)] : []];
    }

    private function waktu(mixed $nilai): ?Carbon
    {
        return $nilai ? Carbon::parse($nilai) : null;
    }
}
