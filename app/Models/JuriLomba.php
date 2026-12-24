<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Juri lomba, dicocokkan lewat email akun Google (boleh didaftarkan sebelum juri pernah login). */
#[Guarded(['id'])]
class JuriLomba extends Model
{
    protected $table = 'juri_lomba';

    protected static function booted(): void
    {
        static::saving(fn (JuriLomba $j) => $j->email = mb_strtolower(trim($j->email)));
    }

    /** Baris juri milik $user di $lomba (null bila bukan juri). Mengisi user_id saat pertama dicocokkan. */
    public static function untuk(?User $user, Lomba $lomba): ?self
    {
        if (! $user || ! $user->email) {
            return null;
        }
        $juri = self::where('lomba_id', $lomba->id)->where('email', mb_strtolower($user->email))->first();
        if ($juri && $juri->user_id === null) {
            $juri->forceFill(['user_id' => $user->id])->save();
        }

        return $juri;
    }

    /** @return BelongsTo<Lomba, $this> */
    public function lomba(): BelongsTo
    {
        return $this->belongsTo(Lomba::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<NilaiJuri, $this> */
    public function nilai(): HasMany
    {
        return $this->hasMany(NilaiJuri::class, 'juri_id');
    }
}
