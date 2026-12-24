<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Komentar anggota pada karya, tulisan blog, atau acara. Teks polos: tampil lewat {{ }},
 * tautan tidak dibuat bisa diklik (mencegah spam SEO). Komentar akun yang diblokir disembunyikan.
 */
#[Fillable(['isi'])]
class Komentar extends Model
{
    protected $table = 'komentar';

    /** Objek yang bisa dikomentari. Kunci = nilai kolom `tipe` (juga dipakai di URL). */
    public const TIPE = ['karya' => Karya::class, 'artikel' => Artikel::class, 'acara' => Acara::class];

    public const MAKS_KARAKTER = 1000;

    public const MAKS_TAMPIL = 200;

    /** @return BelongsTo<User, $this> */
    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function tipeDari(Model $objek): string
    {
        return (string) array_search($objek::class, self::TIPE, true);
    }

    /** Komentar untuk satu objek. */
    public function scopeUntuk(Builder $q, Model $objek): Builder
    {
        return $q->where('tipe', self::tipeDari($objek))->where('objek_id', $objek->getKey());
    }

    /** Hanya dari akun yang tidak diblokir dan belum dihapus. */
    public function scopeTampil(Builder $q): Builder
    {
        return $q->whereHas('penulis', fn ($u) => $u->whereNull('diblokir_at'));
    }

    /** Daftar siap tampil, terlama dulu (alur percakapan). */
    public static function daftarUntuk(Model $objek)
    {
        return self::query()->untuk($objek)->tampil()->with('penulis')->oldest()->oldest('id')->limit(self::MAKS_TAMPIL)->get();
    }

    /** Objek yang boleh dikomentari: hanya yang tampil publik. */
    public static function cariObjek(string $tipe, string $slug): ?Model
    {
        return match ($tipe) {
            'karya' => Karya::tayang()->where('slug', $slug)->first(),
            'artikel' => ($a = Artikel::where('slug', $slug)->first()) && $a->sudahTerbit() ? $a : null,
            'acara' => Acara::query()->tampil()->where('slug', $slug)->first(),
            default => null,
        };
    }

    /** URL objek + jangkar bagian komentar. */
    public static function urlObjek(Model $objek): string
    {
        return $objek->url().'#komentar';
    }
}
