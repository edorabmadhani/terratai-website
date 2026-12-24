<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu kiriman per peserta per lomba. Status lengkap diatur LayananLomba::perbaruiStatus(). */
#[Guarded(['id'])]
class KirimanLomba extends Model
{
    protected $table = 'kiriman_lomba';

    protected function casts(): array
    {
        return ['lengkap_at' => 'datetime', 'tanda_terima_at' => 'datetime', 'finalis_at' => 'datetime', 'batas_khusus_at' => 'datetime'];
    }

    /** Masih dalam perpanjangan waktu khusus dari panitia (boleh unggah walau tenggat lomba lewat). */
    public function dalamBatasKhusus(): bool
    {
        return $this->batas_khusus_at !== null && $this->batas_khusus_at->isFuture();
    }

    /** Lengkap dan tidak sedang dalam perpanjangan waktu: siap dinilai juri dan masuk rekap. */
    public function scopeSiapDinilai(Builder $q): Builder
    {
        return $q->whereNotNull('lengkap_at')->where(fn ($w) => $w->whereNull('batas_khusus_at')->orWhere('batas_khusus_at', '<=', now()));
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

    /** @return HasMany<BerkasKiriman, $this> */
    public function berkas(): HasMany
    {
        return $this->hasMany(BerkasKiriman::class, 'kiriman_id')->orderBy('id');
    }

    /** @return HasMany<NilaiJuri, $this> */
    public function nilai(): HasMany
    {
        return $this->hasMany(NilaiJuri::class, 'kiriman_id');
    }

    /** Kode anonim untuk juri, mis. "Karya #07". */
    public function kode(): string
    {
        return 'Karya #'.str_pad((string) $this->nomor, 2, '0', STR_PAD_LEFT);
    }
}
