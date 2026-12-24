<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Satu hasil pemeriksaan otomatis. Rincian: aturan, tautan (rantai), safe_browsing, ai. */
#[Fillable(['subjek_tipe', 'subjek_id', 'hasil', 'mode', 'ringkasan', 'rincian', 'pakai_ai', 'created_at'])]
class ModerasiOtomatis extends Model
{
    public const LOLOS = 'lolos';

    public const TAHAN = 'tahan';

    public const TOLAK = 'tolak';

    public const UPDATED_AT = null;

    protected $table = 'moderasi_otomatis';

    protected function casts(): array
    {
        return ['rincian' => 'array', 'pakai_ai' => 'boolean'];
    }

    /**
     * Pemeriksaan terakhir untuk banyak karya/tulisan sekaligus (daftar moderasi).
     *
     * @param  iterable<int>  $id
     * @return Collection<int, self> kunci = subjek_id
     */
    public static function terakhirUntuk(string $tipe, iterable $id): Collection
    {
        return self::where('subjek_tipe', $tipe)->whereIn('subjek_id', collect($id)->all())->latest('id')->get()->unique('subjek_id')->keyBy('subjek_id');
    }

    /** Pemeriksaan terakhir untuk satu karya/tulisan. */
    public static function terakhir(string $tipe, int $id): ?self
    {
        return self::where('subjek_tipe', $tipe)->where('subjek_id', $id)->latest('id')->first();
    }
}
