<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Email dari pengurus (lewat LayananSiaran). Isi disimpan agar bisa diperiksa ulang; penerima tidak disimpan per orang. */
#[Guarded(['id'])]
class SiaranEmail extends Model
{
    protected $table = 'siaran_email';

    public const ANGGOTA = 'anggota';

    public const ACARA = 'acara';

    public const SEMUA = 'semua';

    public const UJI = 'uji';

    public const SASARAN = [
        self::ANGGOTA => 'Satu anggota',
        self::ACARA => 'Peserta acara',
        self::SEMUA => 'Semua anggota aktif',
        self::UJI => 'Kirim uji ke diri sendiri',
    ];

    public const STATUS_PESERTA = [
        'terdaftar' => 'Peserta terdaftar (kursi pasti)',
        'aktif' => 'Terdaftar + menunggu bayar + daftar tunggu',
        'hadir' => 'Yang hadir saja',
    ];

    /** @return BelongsTo<User, $this> */
    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Acara, $this> */
    public function acara(): BelongsTo
    {
        return $this->belongsTo(Acara::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikirim_oleh');
    }

    public function sasaranLabel(): string
    {
        return match ($this->sasaran) {
            self::ANGGOTA => 'Ke '.($this->penerima?->nama ?? 'akun dihapus'),
            self::ACARA => 'Peserta '.($this->acara?->judul ?? 'acara dihapus').' ('.(self::STATUS_PESERTA[$this->status_peserta] ?? $this->status_peserta).')',
            default => self::SASARAN[$this->sasaran] ?? $this->sasaran,
        };
    }
}
