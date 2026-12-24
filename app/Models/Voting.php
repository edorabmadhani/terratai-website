<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Voting anggota. Status hidup: draf → terjadwal → dibuka → selesai (selesai_at lewat atau ditutup pengurus). */
#[Guarded(['id', 'slug', 'status', 'dibuat_oleh', 'gambar'])]
class Voting extends Model
{
    use SoftDeletes;

    protected $table = 'voting';

    public const DRAF = 'draf';

    public const TERBIT = 'terbit';

    public const JENIS = ['satu' => 'Pilih satu', 'banyak' => 'Boleh pilih lebih dari satu'];

    public const TAMPIL_HASIL = [
        'setelah_memilih' => 'Setelah anggota memilih',
        'langsung' => 'Langsung, sebelum memilih pun terlihat',
        'setelah_selesai' => 'Setelah voting ditutup',
    ];

    protected function casts(): array
    {
        return ['mulai_at' => 'datetime', 'selesai_at' => 'datetime', 'rahasia' => 'boolean'];
    }

    /** @return HasMany<VotingOpsi, $this> */
    public function opsi(): HasMany
    {
        return $this->hasMany(VotingOpsi::class)->orderBy('urutan');
    }

    /** @return HasMany<VotingPemilih, $this> */
    public function pemilih(): HasMany
    {
        return $this->hasMany(VotingPemilih::class);
    }

    /** @return HasMany<VotingSuara, $this> */
    public function suara(): HasMany
    {
        return $this->hasMany(VotingSuara::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** Terlihat anggota: terbit dan sudah mulai. */
    public function scopeTampil(Builder $q): Builder
    {
        return $q->where('status', self::TERBIT)->where('mulai_at', '<=', now());
    }

    public function scopeDibuka(Builder $q): Builder
    {
        return $q->tampil()->where('selesai_at', '>', now());
    }

    public function dibuka(): bool
    {
        return $this->status === self::TERBIT && $this->mulai_at?->lte(now()) && $this->selesai_at?->isFuture();
    }

    public function selesai(): bool
    {
        return $this->status === self::TERBIT && $this->selesai_at !== null && $this->selesai_at->lte(now());
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->status === self::DRAF => 'Draf',
            $this->selesai() => 'Selesai',
            $this->dibuka() => 'Dibuka',
            default => 'Terjadwal',
        };
    }

    public function sudahMemilih(?User $user): bool
    {
        return $user !== null && $this->pemilih()->where('user_id', $user->id)->exists();
    }

    /** Anggota melihat jumlah suara sesuai pengaturan; pengurus ke atas selalu melihat. */
    public function hasilTerlihat(?User $user, bool $sudahMemilih): bool
    {
        if ($user?->can('kelola-voting')) {
            return true;
        }

        return match ($this->tampil_hasil) {
            'langsung' => true,
            'setelah_memilih' => $sudahMemilih || $this->selesai(),
            default => $this->selesai(),
        };
    }

    /** Ada pilihan jawaban bergambar: anggota memilih dari kartu gambar. Butuh relasi opsi sudah dimuat. */
    public function bergambar(): bool
    {
        return $this->opsi->contains(fn (VotingOpsi $o) => $o->gambar !== null);
    }

    public function url(): string
    {
        return route('saya.voting.show', $this->slug);
    }
}
