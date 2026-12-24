<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\Audit;
use App\Support\PetaIndonesia;
use App\Support\Sebaran;
use App\Support\Situs;
use App\Support\Wilayah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat status chapter berubah: ajukan → disetujui/ditolak, disetujui ↔ nonaktif.
 * Aturan: satu pengajuan terbuka per orang, satu chapter aktif per kabupaten/kota, Banyumas = pusat (bukan chapter).
 */
class LayananChapter
{
    /** Status asal yang boleh => status tujuan. */
    private const ALUR = [
        Chapter::DIAJUKAN => [Chapter::DISETUJUI, Chapter::DITOLAK],
        Chapter::DISETUJUI => [Chapter::NONAKTIF],
        Chapter::NONAKTIF => [Chapter::DISETUJUI],
        Chapter::DITOLAK => [],
    ];

    public function __construct(private Situs $situs) {}

    /** @return list<string> status yang bisa dipilih dari status sekarang */
    public static function pilihan(Chapter $chapter): array
    {
        return self::ALUR[$chapter->status] ?? [];
    }

    /** @param array{kode_wilayah: string, jumlah_peminat: int, alasan: string, rencana: string} $data */
    public function ajukan(User $user, array $data): Chapter
    {
        $chapter = DB::transaction(function () use ($user, $data) {
            $alasan = match (true) {
                $user->rentang_usia === null || $user->diBawah18() => 'Pengaju chapter harus berusia 18 tahun ke atas.',
                $data['kode_wilayah'] === PetaIndonesia::KODE_PUSAT => 'Banyumas adalah pusat Terratai, jadi tidak perlu chapter.',
                Chapter::where('user_id', $user->id)->where('status', Chapter::DIAJUKAN)->exists() => 'Kamu masih punya pengajuan yang belum dijawab.',
                Chapter::aktif()->where('kode_wilayah', $data['kode_wilayah'])->exists() => 'Daerah ini sudah punya chapter.',
                default => null,
            };
            if ($alasan) {
                throw ValidationException::withMessages(['kode_wilayah' => $alasan]);
            }
            $c = new Chapter($data);
            $c->forceFill(['user_id' => $user->id, 'status' => Chapter::DIAJUKAN])->save();

            return $c;
        });

        Audit::catat('chapter.ajukan', $chapter, ['daerah' => $chapter->namaDaerah()]);
        $penerima = User::query()->aktif()->whereIn('peran', [User::PENGURUS, User::ADMIN, User::SUPERADMIN])->get()
            ->filter(fn (User $u) => $u->can('kelola-kepengurusan'));
        Notification::send($penerima, new Pemberitahuan(
            'Pengajuan chapter baru: '.$chapter->namaDaerah(),
            [$user->nama.' mengajukan chapter di '.$chapter->namaDaerah().', '.$chapter->namaProvinsi().'.', 'Perkiraan peminat: '.$chapter->jumlah_peminat.' orang.'],
            route('admin.chapter.index'), 'Lihat pengajuan',
        ));

        return $chapter;
    }

    public function putuskan(User $penangan, Chapter $chapter, string $status, ?string $pesan): Chapter
    {
        $chapter = DB::transaction(function () use ($penangan, $chapter, $status, $pesan) {
            $c = Chapter::whereKey($chapter->id)->lockForUpdate()->firstOrFail();
            if (! in_array($status, self::pilihan($c), true)) {
                throw ValidationException::withMessages(['status' => 'Status "'.$c->statusLabel().'" tidak bisa diubah menjadi "'.(Chapter::STATUS[$status] ?? $status).'".']);
            }
            if ($status === Chapter::DISETUJUI && Chapter::aktif()->where('kode_wilayah', $c->kode_wilayah)->whereKeyNot($c->id)->exists()) {
                throw ValidationException::withMessages(['status' => $c->namaDaerah().' sudah punya chapter aktif.']);
            }
            $c->forceFill(['status' => $status, 'pesan' => $pesan, 'ditangani_oleh' => $penangan->id, 'diputuskan_at' => now()])->save();

            return $c;
        });

        Audit::catat('chapter.'.$status, $chapter, ['daerah' => $chapter->namaDaerah(), 'pesan' => $pesan]);
        Sebaran::lupakanCache();
        $this->kabari($chapter);

        return $chapter;
    }

    private function kabari(Chapter $chapter): void
    {
        $pengaju = $chapter->pengaju;
        if (! $pengaju || $pengaju->trashed() || $pengaju->diblokir_at) {
            return;
        }
        $nama = $this->situs->nama_pendek.' '.Wilayah::singkat($chapter->namaDaerah());
        [$subjek, $baris] = match ($chapter->status) {
            Chapter::DISETUJUI => ['Chapter disetujui: '.$nama, ['Selamat, '.$nama.' resmi menjadi chapter. Pengurus pusat akan menghubungimu untuk langkah berikutnya.']],
            Chapter::NONAKTIF => ['Chapter dinonaktifkan: '.$nama, [$nama.' tidak lagi tercatat sebagai chapter aktif.']],
            default => ['Pengajuan chapter belum disetujui: '.$nama, ['Pengajuan '.$nama.' belum bisa kami setujui saat ini. Kamu boleh mengajukan lagi kapan saja.']],
        };
        if ($chapter->pesan) {
            $baris[] = 'Pesan pengurus: '.$chapter->pesan;
        }
        $pengaju->notify(new Pemberitahuan($subjek, $baris, route('chapter'), 'Buka halaman chapter'));
    }
}
