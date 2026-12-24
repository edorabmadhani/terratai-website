<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nilai satu juri untuk satu kiriman. skor = [kode_kriteria => int]. Disimpan lewat LayananLomba::simpanNilai(). */
#[Guarded(['id'])]
class NilaiJuri extends Model
{
    protected $table = 'nilai_juri';

    protected function casts(): array
    {
        return ['skor' => 'array'];
    }

    /** @return BelongsTo<KirimanLomba, $this> */
    public function kiriman(): BelongsTo
    {
        return $this->belongsTo(KirimanLomba::class, 'kiriman_id');
    }

    /** @return BelongsTo<JuriLomba, $this> */
    public function juri(): BelongsTo
    {
        return $this->belongsTo(JuriLomba::class, 'juri_id');
    }
}
