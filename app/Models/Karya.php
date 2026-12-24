<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Karya anggota. Tampil publik hanya setelah disetujui pengurus (status tayang). */
#[Guarded(['id', 'user_id', 'status', 'catatan_moderasi'])]
class Karya extends Model
{
    use SoftDeletes;

    protected $table = 'karya';

    public const MENUNGGU = 'menunggu';

    public const TAYANG = 'tayang';

    public const DITOLAK = 'ditolak';

    public const LABEL = [self::MENUNGGU => 'Menunggu moderasi', self::TAYANG => 'Tayang', self::DITOLAK => 'Ditolak'];

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeTayang(Builder $q): Builder
    {
        return $q->where('status', self::TAYANG)->whereHas('pembuat', fn ($u) => $u->whereNull('diblokir_at'));
    }

    public function url(): string
    {
        return route('karya.show', $this->slug);
    }

    public function statusLabel(): string
    {
        return self::LABEL[$this->status] ?? $this->status;
    }
}
