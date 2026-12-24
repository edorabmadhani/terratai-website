<?php

namespace App\Services;

use App\Exceptions\GatewayPwtAiTidakTersedia;
use App\Models\KunciPwtAi;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Kunci gateway PWT AI anggota lewat admin API Token Manager, memakai token akun layanan.
 * Kunci tidak pernah disimpan, dicatat, atau ditulis ke audit di sini: hanya ID-nya (`atm_key_id`).
 * Tidak ada panggilan HTTP di dalam transaksi DB (SQLite IMMEDIATE akan mengunci semua tulisan situs).
 */
class GatewayPwtAi
{
    /** Batas waktu per panggilan ke Token Manager (detik): jalur terburuk 5 panggilan tetap di bawah max_execution_time. */
    public const BATAS_DETIK = 5;

    /** Kunci aktif milik anggota: reveal yang ada, atau buat baru bila belum ada / sudah dicabut. */
    public function kunciUntuk(User $u, bool $ulang = true): string
    {
        $baris = KunciPwtAi::where('user_id', $u->id)->first();

        if ($baris && $baris->dicabut_at === null) {
            $info = $this->panggil('get', "api-keys/{$baris->atm_key_id}", izinkan404: true);
            if ($info->successful() && self::masihHidup($info->json())) {
                Audit::catat('pwt_ai.kunci_diambil', $baris, ['atm_key_id' => $baris->atm_key_id]);

                return (string) $this->panggil('post', "api-keys/{$baris->atm_key_id}/reveal")->json('plain_key');
            }
        }

        $baru = $this->panggil('post', 'api-keys', ['project_id' => (int) config('services.pwt_ai.project'), 'name' => "anggota:{$u->id}"]);
        $id = (int) $baru->json('api_key.id');

        try {
            // Ganti baris lama hanya bila belum diganti permintaan lain (atm_key_id masih sama)
            $menang = $baris
                ? KunciPwtAi::whereKey($baris->id)->where('atm_key_id', $baris->atm_key_id)->update(['atm_key_id' => $id, 'dicabut_at' => null, 'updated_at' => now()]) === 1
                : (bool) ($baris = KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => $id]));
        } catch (UniqueConstraintViolationException) {
            $menang = false;
        }
        if (! $menang) {
            // Permintaan lain menang balapan: buang key yang baru dibuat, pakai milik pemenang
            $this->buangKeyEkstra($id);
            if (! $ulang) {
                throw new GatewayPwtAiTidakTersedia('Kunci PWT AI berubah bersamaan; coba lagi.');
            }

            return $this->kunciUntuk($u, false);
        }
        Audit::catat('pwt_ai.kunci_dibuat', $baris, ['atm_key_id' => $id]);

        return (string) $baru->json('plain_key');
    }

    /** Key Token Manager masih bisa dipakai: belum dicabut, belum kedaluwarsa, dan masih bisa direveal. */
    private static function masihHidup(?array $info): bool
    {
        $kedaluwarsa = $info['expires_at'] ?? null;

        return $info !== null && ($info['revoked_at'] ?? null) === null
            && ($kedaluwarsa === null || now()->lt($kedaluwarsa))
            && ($info['revealable'] ?? true) !== false;
    }

    private function buangKeyEkstra(int $id): void
    {
        try {
            $this->panggil('delete', "api-keys/{$id}", izinkan404: true);
        } catch (GatewayPwtAiTidakTersedia) {
            Audit::catat('pwt_ai.cabut_gagal', null, ['atm_key_id' => $id, 'sebab' => 'key ekstra dari balapan']);
        }
    }

    /** Cabut kunci aktif milik anggota (blokir/hapus akun). Gagal dicatat di audit; pwt-ai:cocokkan mengulang. */
    public function cabutMilik(User $u): void
    {
        $kunci = KunciPwtAi::aktif()->where('user_id', $u->id)->first();
        if ($kunci && ! $this->cabut($kunci)) {
            Audit::catat('pwt_ai.cabut_gagal', $kunci, ['atm_key_id' => $kunci->atm_key_id]);
        }
    }

    /** Cabut di Token Manager lalu tandai di sini. False bila Token Manager tidak bisa dihubungi. */
    public function cabut(KunciPwtAi $kunci): bool
    {
        try {
            $this->panggil('delete', "api-keys/{$kunci->atm_key_id}", izinkan404: true);
        } catch (GatewayPwtAiTidakTersedia) {
            return false;
        }
        $kunci->forceFill(['dicabut_at' => now()])->save();

        return true;
    }

    private function panggil(string $metode, string $jalur, array $data = [], bool $izinkan404 = false): Response
    {
        try {
            $res = $this->klien()->{$metode}($jalur, $data);
        } catch (ConnectionException $e) {
            throw new GatewayPwtAiTidakTersedia('Token Manager tidak bisa dihubungi.', previous: $e);
        }
        if ($res->successful() || ($izinkan404 && $res->status() === 404)) {
            return $res;
        }

        throw new GatewayPwtAiTidakTersedia("Token Manager menjawab HTTP {$res->status()} untuk {$metode} {$jalur}.");
    }

    private function klien(): PendingRequest
    {
        return Http::withToken((string) config('services.pwt_ai.token'))
            ->acceptJson()->asJson()->timeout(self::BATAS_DETIK)->connectTimeout(3)
            ->baseUrl(config('services.pwt_ai.url').'/api/admin');
    }
}
