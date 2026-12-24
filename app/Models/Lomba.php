<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lomba dengan pengumpulan karya tertutup. Aturan bisnis di App\Services\LayananLomba,
 * berkas di App\Services\BerkasLomba.
 */
#[Guarded(['id'])]
class Lomba extends Model
{
    protected $table = 'lomba';

    /** Rubrik Penilaian Juri (Tahap 1) Sayembara Logo Terratai, dari pengurus 12 Des 2026. */
    public const RUBRIK_LOGO = [
        ['kode' => 'filosofi', 'nama' => 'Filosofi & Relevansi', 'bobot' => 30, 'maks' => 10,
            'fokus' => 'Kejelasan makna simbol/warna, kesesuaian dengan konsep Terratai dan nuansa AI/teknologi, serta kekuatan narasi.'],
        ['kode' => 'estetika', 'nama' => 'Estetika & Orisinalitas', 'bobot' => 30, 'maks' => 10,
            'fokus' => 'Daya tarik visual, kerapian komposisi, keunikan desain, dan bukti olahan tangan manusia (human-crafted).'],
        ['kode' => 'fungsi', 'nama' => 'Fungsionalitas & Skalabilitas', 'bobot' => 20, 'maks' => 10,
            'fokus' => 'Ketajaman dan keterbacaan logo saat diperkecil (favicon/foto profil) maupun dalam versi ikon dan monokrom.'],
        ['kode' => 'guideline', 'nama' => 'Mini Brand Guideline', 'bobot' => 20, 'maks' => 10,
            'fokus' => 'Kelengkapan kode warna HEX, kesesuaian font, variasi light/dark mode, serta kemudahan pengembangan aset lanjutan.'],
    ];

    protected function casts(): array
    {
        return [
            'tenggat_at' => 'datetime',
            'juri_dibuka_at' => 'datetime',
            'kurasi_dikunci_at' => 'datetime',
            'pengumuman_at' => 'datetime',
            'kriteria' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<Acara, $this> */
    public function acara(): BelongsTo
    {
        return $this->belongsTo(Acara::class)->withTrashed();
    }

    /** @return HasMany<JuriLomba, $this> */
    public function juri(): HasMany
    {
        return $this->hasMany(JuriLomba::class);
    }

    /** @return HasMany<KirimanLomba, $this> */
    public function kiriman(): HasMany
    {
        return $this->hasMany(KirimanLomba::class);
    }

    /** @return BelongsTo<Voting, $this> */
    public function voting(): BelongsTo
    {
        return $this->belongsTo(Voting::class);
    }

    public function dibukaUntukKirim(): bool
    {
        return now()->lt($this->tenggat_at);
    }

    public function juriDibuka(): bool
    {
        return now()->gte($this->juri_dibuka_at ?? $this->tenggat_at);
    }

    public function diumumkan(): bool
    {
        return $this->pengumuman_at !== null;
    }
}
