<?php

namespace App\Support;

use Illuminate\Support\Str;

class Slug
{
    /** Kata yang dipakai rute; tidak boleh jadi slug. */
    private const CADANGAN = ['feed', 'baru', 'create', 'edit', 'admin', 'saya', 'masuk'];

    /** Slug unik (termasuk baris terhapus lunak). Slug dibuat sekali dan tidak berubah saat judul diganti. */
    public static function unik(string $model, string $judul, int $maks = 100): string
    {
        $dasar = Str::limit(Str::slug($judul), $maks, '') ?: 'tanpa-judul';
        if (in_array($dasar, self::CADANGAN, true)) {
            $dasar .= '-1';
        }
        $calon = $dasar;
        $i = 2;
        while ($model::withTrashed()->where('slug', $calon)->exists()) {
            $calon = $dasar.'-'.$i++;
        }

        return $calon;
    }
}
