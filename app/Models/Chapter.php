<?php

namespace App\Models;

use App\Support\Wilayah;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Chapter Terratai di satu kabupaten/kota. Status HANYA berubah lewat App\Services\LayananChapter. */
#[Fillable(['kode_wilayah', 'jumlah_peminat', 'alasan', 'rencana'])]
class Chapter extends Model
{
    protected $table = 'chapter';

    public const DIAJUKAN = 'diajukan';

    public const DISETUJUI = 'disetujui';

    public const DITOLAK = 'ditolak';

    public const NONAKTIF = 'nonaktif';

    public const STATUS = ['diajukan' => 'Diajukan', 'disetujui' => 'Aktif', 'ditolak' => 'Belum disetujui', 'nonaktif' => 'Nonaktif'];

    protected function casts(): array
    {
        return ['jumlah_peminat' => 'integer', 'diputuskan_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function penangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh')->withTrashed();
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->where('status', self::DISETUJUI);
    }

    public function namaDaerah(): string
    {
        return Wilayah::nama($this->kode_wilayah) ?? $this->kode_wilayah;
    }

    public function namaProvinsi(): string
    {
        return Wilayah::nama(substr($this->kode_wilayah, 0, 2)) ?? '';
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
