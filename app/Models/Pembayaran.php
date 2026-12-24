<?php

namespace App\Models;

use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tagihan satu pendaftaran acara berbayar.
 * Status lunas HANYA diubah lewat App\Services\LayananPembayaran (verifikasi admin / webhook terverifikasi).
 */
#[Guarded(['id'])]
class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    public const MENUNGGU = 'menunggu';

    public const LUNAS = 'lunas';

    public const KEDALUWARSA = 'kedaluwarsa';

    public const DITOLAK = 'ditolak';

    public const MINTA_REFUND = 'minta_refund';

    public const DIKEMBALIKAN = 'dikembalikan';

    public const LABEL = [
        self::MENUNGGU => 'Menunggu pembayaran',
        self::LUNAS => 'Lunas',
        self::KEDALUWARSA => 'Kedaluwarsa',
        self::DITOLAK => 'Ditolak',
        self::MINTA_REFUND => 'Menunggu refund',
        self::DIKEMBALIKAN => 'Dana dikembalikan',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'kode_unik' => 'integer',
            'total' => 'integer',
            'batas_bayar_at' => 'datetime',
            'bukti_diunggah_at' => 'datetime',
            'dibayar_at' => 'datetime',
            'dikembalikan_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PendaftaranAcara, $this> */
    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(PendaftaranAcara::class, 'pendaftaran_acara_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function nomor(): string
    {
        return 'INV-'.$this->created_at->format('ymd').'-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function totalLabel(): string
    {
        return Rupiah::format($this->total);
    }

    public function statusLabel(): string
    {
        return self::LABEL[$this->status] ?? $this->status;
    }

    public function masihBisaDibayar(): bool
    {
        return $this->status === self::MENUNGGU && $this->batas_bayar_at->isFuture();
    }
}
