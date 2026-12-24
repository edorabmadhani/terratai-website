<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto kegiatan satu acara (galeri dokumentasi publik). Berkas lewat PemrosesFoto::simpanDokumentasi(). */
#[Fillable(['acara_id', 'path', 'mini', 'lebar', 'tinggi', 'diunggah_oleh'])]
class FotoAcara extends Model
{
    protected $table = 'foto_acara';

    /** Batas foto per acara: galeri tetap ringan dan disk server bersama tidak cepat penuh. */
    public const MAKS_PER_ACARA = 150;

    protected function casts(): array
    {
        return ['lebar' => 'integer', 'tinggi' => 'integer'];
    }

    /** @return BelongsTo<Acara, $this> */
    public function acara(): BelongsTo
    {
        return $this->belongsTo(Acara::class);
    }
}
