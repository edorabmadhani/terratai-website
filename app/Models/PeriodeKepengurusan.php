<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Periode kepengurusan (mis. 2026/2027). Hak jabatan hanya berlaku selama periodenya berjalan. */
#[Fillable(['nama', 'mulai', 'selesai'])]
class PeriodeKepengurusan extends Model
{
    protected $table = 'periode_kepengurusan';

    protected function casts(): array
    {
        return ['mulai' => 'date', 'selesai' => 'date'];
    }

    /** @return HasMany<JabatanPengurus, $this> */
    public function jabatan(): HasMany
    {
        return $this->hasMany(JabatanPengurus::class, 'periode_id');
    }

    /** Periode yang sedang berjalan hari ini (WIB). Jika tumpang tindih, yang mulai paling akhir. */
    public static function berjalan(): ?self
    {
        $hariIni = now()->toDateString();

        return self::whereDate('mulai', '<=', $hariIni)->whereDate('selesai', '>=', $hariIni)->orderByDesc('mulai')->first();
    }

    public function sedangBerjalan(): bool
    {
        $hariIni = now()->startOfDay();

        return $this->mulai->lte($hariIni) && $this->selesai->gte($hariIni);
    }
}
