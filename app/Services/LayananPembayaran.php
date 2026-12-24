<?php

namespace App\Services;

use App\Models\Acara;
use App\Models\Pembayaran;
use App\Models\PendaftaranAcara;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Pembayaran\PenyediaPembayaran;
use App\Support\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Semua perubahan status pembayaran lewat sini. Status lunas tidak pernah diubah dari sisi anggota. */
class LayananPembayaran
{
    public function __construct(private PenyediaPembayaran $penyedia) {}

    public function penyedia(): PenyediaPembayaran
    {
        return $this->penyedia;
    }

    /** Buat tagihan untuk pendaftaran berbayar. Dipanggil di dalam transaksi LayananPendaftaran. */
    public function buatTagihan(PendaftaranAcara $pendaftaran): Pembayaran
    {
        $acara = $pendaftaran->acara;
        for ($coba = 1; ; $coba++) {
            try {
                $pembayaran = $this->simpanTagihan($pendaftaran, $acara);
                break;
            } catch (UniqueConstraintViolationException $e) {
                if ($coba >= 5) {
                    throw $e;
                }
            }
        }
        $this->penyedia->siapkan($pembayaran);

        return $pembayaran;
    }

    private function simpanTagihan(PendaftaranAcara $pendaftaran, Acara $acara): Pembayaran
    {
        $kode = $this->kodeUnik($acara->harga);

        return Pembayaran::create([
            'pendaftaran_acara_id' => $pendaftaran->id,
            'user_id' => $pendaftaran->user_id,
            'harga' => $acara->harga,
            'kode_unik' => $kode,
            'total' => $acara->harga + $kode,
            'metode' => $this->penyedia->kode(),
            'status' => Pembayaran::MENUNGGU,
            // Batas bayar tidak melewati waktu mulai acara
            'batas_bayar_at' => min(now()->addHours($acara->batas_bayar_jam), $acara->mulai_at->copy()),
        ]);
    }

    /** Kode 1–999 yang belum dipakai tagihan menunggu dengan harga sama (agar mutasi bisa dicocokkan). */
    public function kodeUnik(int $harga): int
    {
        $terpakai = Pembayaran::where('status', Pembayaran::MENUNGGU)->where('harga', $harga)->pluck('kode_unik')->all();
        $bebas = array_values(array_diff(range(1, 999), $terpakai));
        if ($bebas === []) {
            throw new RuntimeException('Kode unik untuk harga ini habis. Coba lagi nanti.');
        }

        return $bebas[random_int(0, count($bebas) - 1)];
    }

    /** Admin mencocokkan mutasi lalu menandai lunas. Juga dipakai webhook gateway terverifikasi. */
    public function tandaiLunas(Pembayaran $pembayaran, ?User $verifikator, ?string $referensi = null): void
    {
        $hasil = DB::transaction(function () use ($pembayaran, $verifikator, $referensi) {
            // Urutan kunci sama dengan LayananPendaftaran: acara → pendaftaran → pembayaran. Tanpa kunci acara, dua
            // verifikasi bersamaan (MySQL/MariaDB) bisa sama-sama melihat kursi terakhir kosong; urutan beda = deadlock.
            $acaraId = PendaftaranAcara::whereKey($pembayaran->pendaftaran_acara_id)->value('acara_id');
            $acara = Acara::whereKey($acaraId)->lockForUpdate()->firstOrFail();
            $pendaftaran = PendaftaranAcara::whereKey($pembayaran->pendaftaran_acara_id)->lockForUpdate()->firstOrFail();
            $p = Pembayaran::whereKey($pembayaran->id)->lockForUpdate()->firstOrFail();
            if (in_array($p->status, [Pembayaran::LUNAS, Pembayaran::MINTA_REFUND, Pembayaran::DIKEMBALIKAN], true) && $p->dibayar_at) {
                return null; // idempoten: verifikasi/notifikasi ganda tidak mengubah apa-apa
            }
            if (! in_array($p->status, [Pembayaran::MENUNGGU, Pembayaran::KEDALUWARSA], true)) {
                throw new RuntimeException('Tagihan ini tidak bisa ditandai lunas (status: '.$p->statusLabel().').');
            }
            $bayar = ['dibayar_at' => now(), 'diverifikasi_oleh' => $verifikator?->id, 'referensi_penyedia' => $referensi ?? $p->referensi_penyedia];

            // Uang masuk tapi kursi tidak bisa diberikan → langsung antrean refund (bukan kursi "hantu").
            $alasanRefund = match (true) {
                $acara->batal() => 'Dibayar setelah acara dibatalkan',
                $pendaftaran->status === PendaftaranAcara::BATAL => 'Dibayar setelah pendaftaran dibatalkan',
                $pendaftaran->status === PendaftaranAcara::TERDAFTAR => 'Pembayaran ganda (sudah lunas lewat tagihan lain)',
                $acara->mulai_at->isPast() => 'Dibayar setelah acara dimulai',
                $p->status === Pembayaran::KEDALUWARSA && ! app(LayananPendaftaran::class)->adaKursi($acara) => 'Dibayar setelah batas bayar dan kuota sudah penuh',
                default => null,
            };
            if ($alasanRefund) {
                $p->update($bayar + ['status' => Pembayaran::MINTA_REFUND, 'catatan' => $alasanRefund]);
                Audit::catat('pembayaran.lunas_refund', $p, ['total' => $p->total, 'alasan' => $alasanRefund]);

                return 'refund';
            }

            $p->update($bayar + ['status' => Pembayaran::LUNAS]);
            $pendaftaran->update(['status' => PendaftaranAcara::TERDAFTAR]);
            // Tagihan lain yang masih menunggu untuk pendaftaran yang sama tidak berlaku lagi
            // (tanpa ini, penjadwal akan mengedaluwarsakan peserta yang sudah lunas).
            $pendaftaran->semuaPembayaran()->whereKeyNot($p->id)->where('status', Pembayaran::MENUNGGU)
                ->update(['status' => Pembayaran::KEDALUWARSA, 'catatan' => 'Digantikan tagihan '.$p->nomor().' yang sudah lunas']);
            Audit::catat('pembayaran.lunas', $p, ['total' => $p->total, 'acara_id' => $pendaftaran->acara_id]);

            return 'lunas';
        });
        if ($hasil === null) {
            return;
        }
        $pembayaran->refresh();

        $pembayaran->user?->notify($hasil === 'lunas'
            ? new Pemberitahuan(
                'Pembayaran diterima: '.$pembayaran->pendaftaran->acara->judul,
                ['Pembayaran '.$pembayaran->totalLabel().' sudah kami terima. Kamu terdaftar sebagai peserta.', 'Detail acara dan kuitansi ada di dasbor.'],
                route('saya.dasbor'), 'Buka dasbor')
            : new Pemberitahuan(
                'Pembayaran diterima, akan dikembalikan: '.$pembayaran->pendaftaran->acara->judul,
                ['Pembayaran '.$pembayaran->totalLabel().' sudah kami terima, tetapi kursi tidak bisa diberikan ('.$pembayaran->catatan.').', 'Dana akan dikembalikan penuh. Pengurus akan menghubungimu.'],
            ));
    }

    /** Hasil `tandaiLunas` untuk pesan admin: lunas biasa atau langsung masuk antrean refund. */
    public function terakhirRefund(Pembayaran $pembayaran): bool
    {
        return $pembayaran->fresh()->status === Pembayaran::MINTA_REFUND;
    }

    /** Bukti tidak cocok: bukti dihapus, tagihan tetap menunggu sampai batas bayar. */
    public function tolakBukti(Pembayaran $pembayaran, string $alasan): void
    {
        if ($pembayaran->status !== Pembayaran::MENUNGGU) {
            throw new RuntimeException('Hanya tagihan yang menunggu yang bisa ditolak buktinya.');
        }
        $this->hapusBukti($pembayaran);
        $pembayaran->update(['catatan' => $alasan]);
        Audit::catat('pembayaran.tolak_bukti', $pembayaran, ['alasan' => $alasan]);
        $pembayaran->user?->notify(new Pemberitahuan(
            'Bukti pembayaran perlu diunggah ulang',
            ['Bukti pembayaran untuk '.$pembayaran->pendaftaran->acara->judul.' belum bisa kami cocokkan.', 'Alasan: '.$alasan, 'Batas bayar: '.$pembayaran->batas_bayar_at->translatedFormat('j F Y H.i').' WIB.'],
            route('saya.tagihan', $pembayaran), 'Unggah ulang bukti',
        ));
    }

    public function tandaiDikembalikan(Pembayaran $pembayaran, ?string $catatan = null): void
    {
        if ($pembayaran->status !== Pembayaran::MINTA_REFUND) {
            throw new RuntimeException('Hanya tagihan di antrean refund yang bisa ditandai dikembalikan.');
        }
        $pembayaran->update(['status' => Pembayaran::DIKEMBALIKAN, 'dikembalikan_at' => now(), 'catatan' => $catatan ?: $pembayaran->catatan]);
        Audit::catat('pembayaran.dikembalikan', $pembayaran, ['total' => $pembayaran->total]);
        $pembayaran->user?->notify(new Pemberitahuan(
            'Dana dikembalikan: '.$pembayaran->pendaftaran->acara->judul,
            ['Dana '.$pembayaran->totalLabel().' sudah kami kembalikan.', $catatan ?: 'Hubungi pengurus jika dana belum masuk dalam 2 hari kerja.'],
        ));
    }

    public function hapusBukti(Pembayaran $pembayaran): void
    {
        if ($pembayaran->bukti_berkas && str_starts_with($pembayaran->bukti_berkas, 'bukti/')) {
            Storage::disk('local')->delete($pembayaran->bukti_berkas);
        }
        $pembayaran->update(['bukti_berkas' => null, 'bukti_diunggah_at' => null]);
    }
}
