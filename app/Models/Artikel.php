<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Tulisan blog. Terbit = status terbit DAN terbit_at ≤ sekarang (masa depan = terjadwal). */
#[Guarded(['id', 'user_id', 'status', 'catatan_moderasi'])]
class Artikel extends Model
{
    use SoftDeletes;

    protected $table = 'artikel';

    public const DRAF = 'draf';

    public const MENUNGGU = 'menunggu';

    public const TERBIT = 'terbit';

    public const DITOLAK = 'ditolak';

    public const LABEL = [self::DRAF => 'Draf', self::MENUNGGU => 'Menunggu moderasi', self::TERBIT => 'Terbit', self::DITOLAK => 'Ditolak'];

    protected function casts(): array
    {
        return ['terbit_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Acara, $this> */
    public function acara(): BelongsTo
    {
        return $this->belongsTo(Acara::class);
    }

    public function scopeTerbit(Builder $q): Builder
    {
        return $q->where('status', self::TERBIT)->where('terbit_at', '<=', now())->orderByDesc('terbit_at');
    }

    public function sudahTerbit(): bool
    {
        return $this->status === self::TERBIT && $this->terbit_at !== null && $this->terbit_at->lte(now());
    }

    public function url(): string
    {
        return route('blog.show', $this->slug);
    }

    public function statusLabel(): string
    {
        if ($this->status === self::TERBIT && $this->terbit_at?->isFuture()) {
            return 'Terjadwal';
        }

        return self::LABEL[$this->status] ?? $this->status;
    }
}
