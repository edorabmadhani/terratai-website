<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Pendaftaran anggota ke acara. Status hanya diubah lewat App\Services\LayananPendaftaran. */
#[Fillable(['acara_id', 'user_id', 'status', 'hadir_at'])]
class PendaftaranAcara extends Model
{
    protected $table = 'pendaftaran_acara';

    public const MENUNGGU_BAYAR = 'menunggu_bayar';

    public const TERDAFTAR = 'terdaftar';

    public const DAFTAR_TUNGGU = 'daftar_tunggu';

    public const BATAL = 'batal';

    public const KEDALUWARSA = 'kedaluwarsa';

    public const LABEL = [
        self::MENUNGGU_BAYAR => 'Menunggu pembayaran',
        self::TERDAFTAR => 'Terdaftar',
        self::DAFTAR_TUNGGU => 'Daftar tunggu',
        self::BATAL => 'Batal',
        self::KEDALUWARSA => 'Kedaluwarsa',
    ];

    /** Status yang masih "aktif" (anggota tidak boleh mendaftar dua kali). */
    public const AKTIF = [self::MENUNGGU_BAYAR, self::TERDAFTAR, self::DAFTAR_TUNGGU];

    protected function casts(): array
    {
        return ['hadir_at' => 'datetime'];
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

    /** @return HasMany<Pembayaran, $this> */
    public function semuaPembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    /** Tagihan terbaru (pendaftaran bisa punya beberapa tagihan jika pernah kedaluwarsa lalu daftar lagi). */
    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class)->latestOfMany();
    }

    public function statusLabel(): string
    {
        return self::LABEL[$this->status] ?? $this->status;
    }

    public function aktif(): bool
    {
        return in_array($this->status, self::AKTIF, true);
    }
}
