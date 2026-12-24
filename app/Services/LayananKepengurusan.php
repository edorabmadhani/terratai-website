<?php

namespace App\Services;

use App\Models\JabatanPengurus;
use App\Models\PeriodeKepengurusan;
use App\Models\TokenApi;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\Audit;
use App\Support\Situs;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya tempat status jabatan pengurus berubah: undang, terima, tolak, batalkan, copot, mundur.
 * Peran "pengurus" diberikan saat undangan diterima dan dicabut saat tidak ada lagi jabatan berlaku.
 */
class LayananKepengurusan
{
    public function __construct(private Situs $situs) {}

    /** Alasan anggota tidak bisa diundang, atau null bila bisa. */
    public function alasanTidakBisaDiundang(User $user, PeriodeKepengurusan $periode): ?string
    {
        return match (true) {
            $user->diblokir_at !== null => 'akun diblokir',
            ! $user->profilLengkap() => 'profil belum lengkap',
            $user->rentang_usia === null || $user->diBawah18() => 'pengurus harus berusia 18 tahun ke atas',
            $periode->jabatan()->mengisi()->where('user_id', $user->id)->exists() => 'sudah punya jabatan atau undangan di periode ini',
            default => null,
        };
    }

    public function undang(User $pengundang, PeriodeKepengurusan $periode, User $user, string $jabatan, bool $koordinator): JabatanPengurus
    {
        if (! array_key_exists($jabatan, JabatanPengurus::semuaJabatan())) {
            throw ValidationException::withMessages(['jabatan' => 'Jabatan tidak dikenal.']);
        }
        $koordinator = JabatanPengurus::inti($jabatan) || $koordinator;

        $hasil = DB::transaction(function () use ($pengundang, $periode, $user, $jabatan, $koordinator) {
            if ($alasan = $this->alasanTidakBisaDiundang($user, $periode)) {
                throw ValidationException::withMessages(['user_id' => $user->nama.' tidak bisa diundang: '.$alasan.'.']);
            }
            if ($koordinator && $periode->jabatan()->mengisi()->where('jabatan', $jabatan)->where('koordinator', true)->exists()) {
                $label = JabatanPengurus::semuaJabatan()[$jabatan];
                throw ValidationException::withMessages(['jabatan' => (JabatanPengurus::inti($jabatan) ? $label : 'Koordinator '.$label).' sudah terisi atau sedang diundang. Copot/batalkan dulu.']);
            }

            $j = new JabatanPengurus;
            $j->forceFill([
                'periode_id' => $periode->id,
                'user_id' => $user->id,
                'jabatan' => $jabatan,
                'koordinator' => $koordinator,
                'status' => JabatanPengurus::DIUNDANG,
                'diundang_oleh' => $pengundang->id,
                'kedaluwarsa_at' => now()->addDays(JabatanPengurus::MASA_UNDANGAN_HARI),
            ])->save();

            return $j;
        });

        Audit::catat('kepengurusan.undang', $hasil, ['anggota' => $user->id, 'jabatan' => $hasil->label(), 'periode' => $periode->nama]);
        $user->notify(new Pemberitahuan(
            'Undangan pengurus: '.$hasil->label().' — '.$this->situs->nama_komunitas,
            [
                $pengundang->nama.' mengundangmu menjadi '.$hasil->label().' '.$this->situs->nama_komunitas.' periode '.$periode->nama.'.',
                'Buka undangan untuk melihat tugas dan hak aksesnya, lalu terima atau tolak. Undangan berlaku '.JabatanPengurus::MASA_UNDANGAN_HARI.' hari.',
            ],
            route('saya.kepengurusan.show', $hasil),
            'Buka undangan',
        ));

        return $hasil;
    }

    public function terima(JabatanPengurus $j, bool $setujuTampil): void
    {
        DB::transaction(function () use ($j, $setujuTampil) {
            $j = JabatanPengurus::whereKey($j->id)->firstOrFail();
            if (! $j->menunggu()) {
                throw ValidationException::withMessages(['undangan' => 'Undangan ini sudah tidak berlaku.']);
            }
            $j->forceFill([
                'status' => JabatanPengurus::AKTIF,
                'diterima_at' => now(),
                'setuju_tampil_at' => $setujuTampil ? now() : null,
            ])->save();

            $user = $j->user;
            if ($user->peran === User::ANGGOTA) {
                $user->forceFill(['peran' => User::PENGURUS])->save();
            }
            $user->lupakanJabatan();
        });
        Audit::catat('kepengurusan.terima', $j, ['jabatan' => $j->label(), 'tampil_publik' => $setujuTampil]);
    }

    public function tolak(JabatanPengurus $j): void
    {
        if (! $j->menunggu()) {
            throw ValidationException::withMessages(['undangan' => 'Undangan ini sudah tidak berlaku.']);
        }
        $j->forceFill(['status' => JabatanPengurus::DITOLAK, 'berakhir_at' => now()])->save();
        Audit::catat('kepengurusan.tolak', $j, ['jabatan' => $j->label()]);
    }

    public function batalkan(JabatanPengurus $j): void
    {
        if ($j->status !== JabatanPengurus::DIUNDANG) {
            throw ValidationException::withMessages(['undangan' => 'Hanya undangan yang belum dijawab yang bisa dibatalkan.']);
        }
        $j->forceFill(['status' => JabatanPengurus::DIBATALKAN, 'berakhir_at' => now()])->save();
        Audit::catat('kepengurusan.batal', $j, ['jabatan' => $j->label()]);
    }

    /** Dicopot pengurus lain (alasan wajib) atau mundur sendiri. */
    public function akhiri(JabatanPengurus $j, string $alasan, bool $mundur = false): void
    {
        if ($j->status !== JabatanPengurus::AKTIF) {
            throw ValidationException::withMessages(['jabatan' => 'Jabatan ini sudah tidak aktif.']);
        }
        DB::transaction(function () use ($j, $alasan) {
            $j->forceFill(['status' => JabatanPengurus::BERAKHIR, 'berakhir_at' => now(), 'alasan_berakhir' => mb_substr($alasan, 0, 200)])->save();
            $this->sesuaikanPeran($j->user);
        });
        Audit::catat($mundur ? 'kepengurusan.mundur' : 'kepengurusan.copot', $j, ['anggota' => $j->user_id, 'jabatan' => $j->label(), 'alasan' => $alasan]);
    }

    public function aturTampil(JabatanPengurus $j, bool $tampil): void
    {
        $j->forceFill(['setuju_tampil_at' => $tampil ? ($j->setuju_tampil_at ?? now()) : null])->save();
        Audit::catat('kepengurusan.tampil', $j, ['tampil_publik' => $tampil]);
    }

    /** Peran "pengurus" turun ke "anggota" bila tidak ada jabatan berlaku. Admin/superadmin tidak disentuh. */
    public function sesuaikanPeran(User $user): bool
    {
        $user->lupakanJabatan();
        if ($user->peran !== User::PENGURUS || $user->jabatanBerlaku() !== null || ! $user->jabatan()->exists()) {
            return false;
        }
        $user->forceFill(['peran' => User::ANGGOTA])->save();
        $this->cabutTokenPanel($user);

        return true;
    }

    /** Token API/MCP panel ikut dicabut saat hak panel hilang; token extension PWT AI (izin "ai") tidak disentuh. */
    private function cabutTokenPanel(User $user): void
    {
        TokenApi::where('user_id', $user->id)->whereNull('dicabut_at')->get()
            ->reject(fn (TokenApi $t) => $t->izin === ['ai'])
            ->each(fn (TokenApi $t) => $t->forceFill(['dicabut_at' => now()])->save());
    }

    /** Dijalankan harian: pengurus yang periodenya sudah selesai kembali menjadi anggota. @return int jumlah yang diturunkan */
    public function sinkronPeran(): int
    {
        $n = 0;
        User::where('peran', User::PENGURUS)->whereHas('jabatan')->each(function (User $u) use (&$n) {
            if ($this->sesuaikanPeran($u)) {
                $n++;
                Audit::catat('kepengurusan.periode-selesai', $u);
            }
        });

        return $n;
    }

    /**
     * Pengurus periode-periode sebelumnya (nama + jabatan saja, tanpa nomor) yang dulu menyetujui tampil.
     *
     * @return Collection<int, array{periode: PeriodeKepengurusan, jabatan: Collection<int, JabatanPengurus>}>
     */
    public function riwayatPublik(): Collection
    {
        return PeriodeKepengurusan::whereDate('selesai', '<', now()->toDateString())->orderByDesc('mulai')->get()
            ->map(fn (PeriodeKepengurusan $p) => [
                'periode' => $p,
                'jabatan' => $p->jabatan()->whereIn('status', [JabatanPengurus::AKTIF, JabatanPengurus::BERAKHIR])->whereNotNull('diterima_at')
                    ->whereNotNull('setuju_tampil_at')->whereHas('user', fn ($q) => $q->whereNull('diblokir_at'))->with('user')->get()
                    ->reject(fn (JabatanPengurus $j) => $j->user->diBawah18())
                    ->sortBy(fn (JabatanPengurus $j) => $j->urutan())->values(),
            ])
            ->filter(fn (array $r) => $r['jabatan']->isNotEmpty())->values();
    }

    /**
     * Pengurus yang tampil di beranda: jabatan aktif periode berjalan, setuju tampil, akun aktif, 18+.
     *
     * @return Collection<int, JabatanPengurus>
     */
    public function tampilPublik(): Collection
    {
        return JabatanPengurus::query()->berlaku()->whereNotNull('setuju_tampil_at')
            ->whereHas('user', fn ($q) => $q->whereNull('diblokir_at')->whereNotNull('profil_lengkap_at'))
            ->with('user')->get()
            ->reject(fn (JabatanPengurus $j) => $j->user->diBawah18())
            ->sortBy(fn (JabatanPengurus $j) => $j->urutan() * 10000000000 + (int) $j->diterima_at?->timestamp)
            ->values();
    }
}
