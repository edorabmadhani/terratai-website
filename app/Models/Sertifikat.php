<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sertifikat acara. Kode verifikasi acak dan terpisah dari nomor (nomor bisa ditebak, kode tidak). */
#[Guarded(['id'])]
class Sertifikat extends Model
{
    protected $table = 'sertifikat';

    public const PESERTA = 'peserta';

    public const PEMATERI = 'pemateri';

    protected function casts(): array
    {
        return ['diterbitkan_at' => 'datetime', 'dicabut_at' => 'datetime'];
    }

    /** @return BelongsTo<Acara, $this> */
    public function acara(): BelongsTo
    {
        return $this->belongsTo(Acara::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sah(): bool
    {
        return $this->dicabut_at === null;
    }

    public function peranLabel(): string
    {
        return $this->peran === self::PEMATERI ? 'Pemateri' : 'Peserta';
    }

    public function urlVerifikasi(): string
    {
        return route('sertifikat.verifikasi', $this->kode_verifikasi);
    }
}
