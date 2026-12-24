<?php

namespace App\Models;

use App\Support\Rupiah;
use Database\Factories\AcaraFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[Guarded(['id'])]
class Acara extends Model
{
    /** @use HasFactory<AcaraFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'acara';

    public const DRAF = 'draf';

    public const TERBIT = 'terbit';

    public const BATAL = 'batal';

    public const FORMAT = ['offline' => 'Offline', 'online' => 'Online', 'hybrid' => 'Hybrid'];

    /** Status pendaftaran yang memakan kursi. */
    public const MEMAKAI_KURSI = ['terdaftar', 'menunggu_bayar'];

    protected function casts(): array
    {
        return [
            'mulai_at' => 'datetime',
            'selesai_at' => 'datetime',
            'batas_refund_at' => 'datetime',
            'sertifikat_aktif' => 'boolean',
            'kuota' => 'integer',
            'harga' => 'integer',
        ];
    }

    /** Program tempat acara ini bernaung (boleh kosong). @return BelongsTo<Program, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** @return HasMany<PemateriAcara, $this> */
    public function pemateri(): HasMany
    {
        return $this->hasMany(PemateriAcara::class)->orderBy('urutan');
    }

    /** Foto kegiatan (galeri). Kolom `foto` = sampul acara, bukan galeri. @return HasMany<FotoAcara, $this> */
    public function dokumentasi(): HasMany
    {
        return $this->hasMany(FotoAcara::class)->orderBy('id');
    }

    /** @return HasMany<PendaftaranAcara, $this> */
    public function pendaftaran(): HasMany
    {
        return $this->hasMany(PendaftaranAcara::class);
    }

    /** @return HasMany<Sertifikat, $this> */
    public function sertifikat(): HasMany
    {
        return $this->hasMany(Sertifikat::class);
    }

    /** @return HasMany<Artikel, $this> */
    public function rekap(): HasMany
    {
        return $this->hasMany(Artikel::class);
    }

    /** Boleh dilihat publik: terbit, atau dibatalkan (tetap tampil dengan label). Draf tidak pernah. */
    public function scopeTampil(Builder $q): Builder
    {
        return $q->whereIn('status', [self::TERBIT, self::BATAL]);
    }

    public function scopeMendatang(Builder $q): Builder
    {
        return $q->tampil()->where('selesai_at', '>=', now())->orderBy('mulai_at');
    }

    public function scopeSelesai(Builder $q): Builder
    {
        return $q->where('status', self::TERBIT)->where('selesai_at', '<', now())->orderByDesc('mulai_at');
    }

    /** Hitung kursi terpakai sekaligus (hindari N+1 di daftar). */
    public function scopeDenganKursi(Builder $q): Builder
    {
        return $q->withCount(['pendaftaran as kursi_terpakai' => fn ($p) => $p->whereIn('status', self::MEMAKAI_KURSI)]);
    }

    /** Hitungan publik: `jumlah_peserta` (terdaftar, berarti lunas untuk acara berbayar) dan `jumlah_hadir`. */
    public function scopeDenganPeserta(Builder $q): Builder
    {
        return $q->withCount([
            'pendaftaran as jumlah_peserta' => fn ($p) => $p->where('status', PendaftaranAcara::TERDAFTAR),
            'pendaftaran as jumlah_hadir' => fn ($p) => $p->where('status', PendaftaranAcara::TERDAFTAR)->whereNotNull('hadir_at'),
        ]);
    }

    /** Acara selesai yang presensinya dicatat menampilkan "hadir"; selain itu "terdaftar". Butuh scope denganPeserta(). */
    public function pakaiHitunganHadir(): bool
    {
        return $this->sudahSelesai() && ($this->jumlah_hadir ?? 0) > 0;
    }

    public function jumlahPesertaPublik(): int
    {
        return (int) ($this->pakaiHitunganHadir() ? $this->jumlah_hadir : ($this->jumlah_peserta ?? 0));
    }

    public function url(): string
    {
        return route('acara.show', $this->slug);
    }

    public function batal(): bool
    {
        return $this->status === self::BATAL;
    }

    public function sudahSelesai(): bool
    {
        return $this->selesai_at->isPast();
    }

    public function gratis(): bool
    {
        return $this->harga === 0;
    }

    /**
     * Pendaftaran masih dibuka: terbit dan belum mulai. Acara lomba (pengumpulan karya berhari-hari)
     * tetap dibuka sampai acara selesai (keputusan pengurus 17 Des 2026).
     */
    public function bukaPendaftaran(): bool
    {
        if ($this->status !== self::TERBIT) {
            return false;
        }

        return $this->mulai_at->isFuture() || ($this->lomba()->exists() && $this->selesai_at->isFuture());
    }

    /** @return HasOne<Lomba, $this> */
    public function lomba(): HasOne
    {
        return $this->hasOne(Lomba::class);
    }

    /** Batas refund: bawaan H-3 dari mulai acara jika tidak diatur. */
    public function batasRefund(): Carbon
    {
        return $this->batas_refund_at ?? $this->mulai_at->copy()->subDays(3);
    }

    public function hargaLabel(): string
    {
        return $this->gratis() ? 'Gratis' : Rupiah::format($this->harga);
    }

    public function formatLabel(): string
    {
        return self::FORMAT[$this->format] ?? ucfirst((string) $this->format);
    }

    /** null = tanpa batas kuota. */
    public function sisaKursi(): ?int
    {
        if ($this->kuota === null) {
            return null;
        }
        $terpakai = $this->kursi_terpakai ?? $this->pendaftaran()->whereIn('status', self::MEMAKAI_KURSI)->count();

        return max(0, $this->kuota - $terpakai);
    }

    /** Contoh: "Sabtu, 29 November 2026 · 13.00–16.00 WIB". */
    public function waktuLabel(): string
    {
        $mulai = $this->mulai_at;
        $selesai = $this->selesai_at;
        $tanggal = $mulai->translatedFormat('l, j F Y');
        if (! $mulai->isSameDay($selesai)) {
            return $tanggal.' – '.$selesai->translatedFormat('l, j F Y');
        }

        return $tanggal.' · '.$mulai->format('H.i').'–'.$selesai->format('H.i').' WIB';
    }
}
