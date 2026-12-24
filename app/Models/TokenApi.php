<?php

namespace App\Models;

use App\Api\Izin;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Token API/MCP pribadi pengurus. Lihat App\Api\Izin dan middleware AutentikasiTokenApi. */
#[Fillable(['nama'])]
class TokenApi extends Model
{
    protected $table = 'token_api';

    public const AWALAN = 'kaip_';

    public const MASA_BERLAKU = [30 => '30 hari', 90 => '90 hari', 365 => '1 tahun'];

    public const MAKS_PER_PENGGUNA = 10;

    protected function casts(): array
    {
        return ['izin' => 'array', 'kedaluwarsa_at' => 'datetime', 'refresh_kedaluwarsa_at' => 'datetime', 'terakhir_dipakai_at' => 'datetime', 'dicabut_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<OauthKlien, $this> */
    public function klien(): BelongsTo
    {
        return $this->belongsTo(OauthKlien::class, 'klien_id');
    }

    /** Masa berlaku token akses OAuth; diperpanjang lewat refresh token (berotasi). */
    public const AKSES_OAUTH_JAM = 24;

    /**
     * Token dari persetujuan OAuth: baris token_api biasa (terlihat & bisa dicabut di panel) + refresh token.
     *
     * @param  list<string>  $izin
     * @return array{0: self, 1: string, 2: string}
     */
    public static function terbitkanOauth(User $user, OauthKlien $klien, array $izin, int $hari): array
    {
        $token = new self(['nama' => mb_substr('OAuth: '.$klien->nama, 0, 60)]);
        $token->forceFill([
            'user_id' => $user->id,
            'klien_id' => $klien->id,
            'izin' => Izin::saring($user, $izin),
            'refresh_kedaluwarsa_at' => now()->addDays($hari),
        ]);
        [$akses, $refresh] = $token->putar();

        return [$token, $akses, $refresh];
    }

    /** Masa berlaku token OAuth scope "ai" (hanya untuk mengambil kunci gateway PWT AI); tanpa refresh token. */
    public const AKSES_AI_MENIT = 60;

    /**
     * Token untuk extension PWT AI: izin ['ai'] saja (tidak berlaku di API/MCP panel), 1 jam, tanpa refresh.
     *
     * @return array{0: self, 1: string}
     */
    public static function terbitkanAi(User $user, OauthKlien $klien): array
    {
        $teks = self::AWALAN.Str::random(40);
        $token = new self(['nama' => mb_substr('PWT AI: '.$klien->nama, 0, 60)]);
        $token->forceFill([
            'user_id' => $user->id,
            'klien_id' => $klien->id,
            'hash' => hash('sha256', $teks),
            'awalan' => substr($teks, 0, 12),
            'izin' => ['ai'],
            'kedaluwarsa_at' => now()->addMinutes(self::AKSES_AI_MENIT),
        ])->save();

        return [$token, $teks];
    }

    /** Ganti token akses & refresh token (yang lama langsung tidak berlaku). @return array{0: string, 1: string} */
    public function putar(): array
    {
        $akses = self::AWALAN.Str::random(40);
        $refresh = 'kaipr_'.Str::random(48);
        $kedaluwarsa = now()->addHours(self::AKSES_OAUTH_JAM);
        $this->forceFill([
            'hash' => hash('sha256', $akses),
            'awalan' => substr($akses, 0, 12),
            'refresh_hash' => hash('sha256', $refresh),
            'kedaluwarsa_at' => $this->refresh_kedaluwarsa_at && $this->refresh_kedaluwarsa_at->lt($kedaluwarsa) ? $this->refresh_kedaluwarsa_at : $kedaluwarsa,
        ])->save();

        return [$akses, $refresh];
    }

    /**
     * Buat token baru. Teks token hanya dikembalikan di sini (tidak tersimpan).
     *
     * @param  list<string>  $izin
     * @return array{0: self, 1: string}
     */
    public static function terbitkan(User $user, string $nama, array $izin, int $hari): array
    {
        $teks = self::AWALAN.Str::random(40);
        $token = new self(['nama' => $nama]);
        $token->forceFill([
            'user_id' => $user->id,
            'hash' => hash('sha256', $teks),
            'awalan' => substr($teks, 0, 12),
            'izin' => Izin::saring($user, $izin),
            'kedaluwarsa_at' => now()->addDays($hari),
        ])->save();

        return [$token, $teks];
    }

    public static function cari(string $teks): ?self
    {
        if (! str_starts_with($teks, self::AWALAN) || strlen($teks) > 100) {
            return null;
        }

        return self::where('hash', hash('sha256', $teks))->with('pemilik')->first();
    }

    public function aktif(): bool
    {
        return $this->dicabut_at === null && ($this->kedaluwarsa_at === null || $this->kedaluwarsa_at->isFuture());
    }

    /** Izin dicentang DAN Gate pemilik masih berlaku. */
    public function boleh(string $izin): bool
    {
        $gate = Izin::DAFTAR[$izin]['gate'] ?? null;

        return $gate !== null && in_array($izin, $this->izin ?? [], true) && $this->pemilik?->can($gate);
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->dicabut_at !== null => 'Dicabut',
            $this->klien_id && $this->refresh_kedaluwarsa_at?->isFuture() => 'Aktif',
            ! $this->aktif() => 'Kedaluwarsa',
            default => 'Aktif',
        };
    }
}
