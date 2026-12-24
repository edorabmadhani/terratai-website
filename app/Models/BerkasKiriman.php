<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Berkas karya lomba di disk local (privat). Dibuat/dihapus HANYA lewat App\Services\BerkasLomba. */
#[Guarded(['id'])]
class BerkasKiriman extends Model
{
    protected $table = 'berkas_kiriman';

    public const JENIS = [
        'logo' => 'Logo utama',
        'guideline' => 'Brand guideline',
        'screenshot' => 'Screenshot workspace',
        'lainnya' => 'Lainnya',
    ];

    /** @return BelongsTo<KirimanLomba, $this> */
    public function kiriman(): BelongsTo
    {
        return $this->belongsTo(KirimanLomba::class, 'kiriman_id');
    }

    public function ekstensi(): string
    {
        return strtolower(pathinfo($this->path, PATHINFO_EXTENSION));
    }

    public function raster(): bool
    {
        return in_array($this->ekstensi(), ['png', 'jpg', 'jpeg'], true);
    }

    /** Nama tampilan tanpa identitas pembuat, mis. "logo-1.png" (urutan dihitung per jenis). */
    public function namaAnonim(int $urut): string
    {
        return $this->jenis.'-'.$urut.'.'.$this->ekstensi();
    }
}
