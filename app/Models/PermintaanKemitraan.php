<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Pengajuan kerja sama dari form publik /kemitraan. Ditangani pengurus di /admin/kemitraan. */
#[Fillable(['nama', 'lembaga', 'jenis_lembaga', 'email', 'wa', 'kebutuhan', 'pesan'])]
class PermintaanKemitraan extends Model
{
    use SoftDeletes;

    protected $table = 'permintaan_kemitraan';

    public const JENIS_LEMBAGA = ['Kampus', 'Sekolah', 'UMKM', 'Instansi pemerintah', 'Perusahaan', 'Penyedia tempat', 'Komunitas lain', 'Lainnya'];

    public const KEBUTUHAN = [
        'kelas' => 'Kelas atau workshop AI di tempat kami',
        'acara' => 'Acara bersama',
        'tempat' => 'Kami menyediakan tempat acara',
        'pemateri' => 'Pemateri untuk acara kami',
        'sponsor' => 'Sponsor atau dukungan',
        'lainnya' => 'Lainnya',
    ];

    public const BARU = 'baru';

    public const STATUS = ['baru' => 'Baru', 'diproses' => 'Sedang diproses', 'selesai' => 'Selesai', 'ditolak' => 'Tidak dilanjutkan'];

    protected function casts(): array
    {
        return ['kebutuhan' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function penangan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh')->withTrashed();
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /** @return list<string> */
    public function kebutuhanLabel(): array
    {
        return array_values(array_map(fn ($k) => self::KEBUTUHAN[$k] ?? $k, $this->kebutuhan ?? []));
    }
}
