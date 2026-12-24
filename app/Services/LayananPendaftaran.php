<?php

namespace App\Services;

use App\Models\Acara;
use App\Models\Pembayaran;
use App\Models\PendaftaranAcara;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Alur pendaftaran acara: daftar, daftar tunggu, batal, refund, kedaluwarsa, pembatalan acara.
 * Semua perubahan kursi di dalam transaksi + kunci baris acara, agar satu kursi tidak terjual dua kali.
 */
class LayananPendaftaran
{
    public function __construct(private LayananPembayaran $pembayaran) {}

    public function kursiTerpakai(Acara $acara): int
    {
        return $acara->pendaftaran()->whereIn('status', Acara::MEMAKAI_KURSI)->count();
    }

    public function adaKursi(Acara $acara): bool
    {
        return $acara->kuota === null || $this->kursiTerpakai($acara) < $acara->kuota;
    }

    public function daftar(Acara $acara, User $user): PendaftaranAcara
    {
        if (! $user->profilLengkap() || $user->diblokir_at) {
            throw new RuntimeException('Lengkapi profil dulu sebelum mendaftar acara.');
        }

        $pendaftaran = DB::transaction(function () use ($acara, $user) {
            $acara = Acara::whereKey($acara->id)->lockForUpdate()->firstOrFail();
            if (! $acara->bukaPendaftaran()) {
                throw new RuntimeException('Pendaftaran acara ini sudah ditutup.');
            }
            $ada = PendaftaranAcara::where('acara_id', $acara->id)->where('user_id', $user->id)->lockForUpdate()->first();
            if ($ada?->aktif()) {
                throw new RuntimeException('Kamu sudah terdaftar di acara ini.');
            }

            $status = ! $this->adaKursi($acara) ? PendaftaranAcara::DAFTAR_TUNGGU
                : ($acara->gratis() ? PendaftaranAcara::TERDAFTAR : PendaftaranAcara::MENUNGGU_BAYAR);

            // Baris lama (batal/kedaluwarsa) dipakai ulang karena unik per acara+anggota.
            // created_at diperbarui agar urutan daftar tunggu adil.
            $p = $ada ?? new PendaftaranAcara(['acara_id' => $acara->id, 'user_id' => $user->id]);
            $p->fill(['status' => $status, 'hadir_at' => null]);
            $p->created_at = now();
            $p->save();
            $p->setRelation('acara', $acara);

            if ($status === PendaftaranAcara::MENUNGGU_BAYAR) {
                $this->pembayaran->buatTagihan($p);
            }

            return $p;
        });

        $this->kabariStatus($pendaftaran);

        return $pendaftaran;
    }

    /**
     * Pendaftaran otomatis oleh sistem (mis. peserta lomba saat mengunggah karya pertama), tanpa melihat batas pendaftaran
     * biasa (mulai_at) dan kuota. Idempoten. Tanpa tagihan dan email; ditolak bila acara sudah selesai, kecuali
     * $bolehSetelahSelesai (peserta lomba dengan batas khusus dari panitia).
     */
    public function daftarkanOlehSistem(Acara $acara, User $user, bool $bolehSetelahSelesai = false): PendaftaranAcara
    {
        return DB::transaction(function () use ($acara, $user, $bolehSetelahSelesai) {
            $acara = Acara::whereKey($acara->id)->lockForUpdate()->firstOrFail();
            if ($acara->sudahSelesai() && ! $bolehSetelahSelesai) {
                throw new RuntimeException('Acara sudah selesai.');
            }
            $p = PendaftaranAcara::where('acara_id', $acara->id)->where('user_id', $user->id)->lockForUpdate()->first();
            if ($p?->status === PendaftaranAcara::TERDAFTAR) {
                return $p;
            }
            $p ??= new PendaftaranAcara(['acara_id' => $acara->id, 'user_id' => $user->id]);
            $p->fill(['status' => PendaftaranAcara::TERDAFTAR, 'hadir_at' => null]);
            $p->save();
            Audit::catat('peserta.daftar-sistem', $p, ['acara_id' => $acara->id]);

            return $p;
        });
    }

    /**
     * Membatalkan pendaftaran. Anggota: sudah lunas & sebelum batas refund → antrean refund.
     * Pengurus (peserta dikeluarkan): yang sudah lunas selalu direfund, boleh sampai acara selesai.
     * Kursi kosong → daftar tunggu naik.
     */
    public function batal(PendaftaranAcara $pendaftaran, bool $olehPengurus = false): bool
    {
        $refund = false;
        DB::transaction(function () use ($pendaftaran, $olehPengurus, &$refund) {
            $acara = Acara::whereKey($pendaftaran->acara_id)->lockForUpdate()->firstOrFail();
            $p = PendaftaranAcara::whereKey($pendaftaran->id)->lockForUpdate()->firstOrFail();
            if (! $p->aktif()) {
                throw new RuntimeException('Pendaftaran ini sudah tidak aktif.');
            }
            if ($olehPengurus ? $acara->sudahSelesai() : $acara->mulai_at->isPast()) {
                throw new RuntimeException($olehPengurus ? 'Acara sudah selesai.' : 'Acara sudah dimulai, pendaftaran tidak bisa dibatalkan.');
            }
            $tagihan = $p->pembayaran;
            if ($tagihan?->status === Pembayaran::MENUNGGU) {
                $tagihan->update(['status' => Pembayaran::KEDALUWARSA, 'catatan' => $olehPengurus ? 'Dibatalkan pengurus' : 'Dibatalkan anggota']);
            } elseif ($tagihan?->status === Pembayaran::LUNAS && ($olehPengurus || now()->lt($acara->batasRefund()))) {
                $tagihan->update(['status' => Pembayaran::MINTA_REFUND, 'catatan' => $olehPengurus ? 'Peserta dikeluarkan pengurus' : null]);
                $refund = true;
            }
            if ($olehPengurus) {
                Audit::catat('peserta.keluarkan', $p, ['acara_id' => $acara->id, 'refund' => $refund]);
            }
            $p->update(['status' => PendaftaranAcara::BATAL]);
            $this->naikkanDaftarTunggu($acara);
        });

        return $refund;
    }

    /** Isi kursi kosong dari daftar tunggu (yang paling awal mendaftar lebih dulu). Panggil di dalam transaksi. */
    public function naikkanDaftarTunggu(Acara $acara): void
    {
        if (! $acara->bukaPendaftaran()) {
            return;
        }
        while ($this->adaKursi($acara)) {
            $berikut = $acara->pendaftaran()->where('status', PendaftaranAcara::DAFTAR_TUNGGU)->orderBy('created_at')->orderBy('id')->lockForUpdate()->first();
            if (! $berikut) {
                return;
            }
            $berikut->update(['status' => $acara->gratis() ? PendaftaranAcara::TERDAFTAR : PendaftaranAcara::MENUNGGU_BAYAR]);
            $berikut->setRelation('acara', $acara);
            if (! $acara->gratis()) {
                $this->pembayaran->buatTagihan($berikut);
            }
            DB::afterCommit(fn () => $this->kabariStatus($berikut->fresh(), naik: true));
        }
    }

    /** Tagihan lewat batas bayar → kedaluwarsa, kursi dilepas, daftar tunggu naik. Dijalankan scheduler tiap menit. */
    public function kedaluwarsakan(): int
    {
        $jumlah = 0;
        $lewat = Pembayaran::where('status', Pembayaran::MENUNGGU)->where('batas_bayar_at', '<', now())->pluck('id');
        foreach ($lewat as $id) {
            DB::transaction(function () use ($id, &$jumlah) {
                // Urutan kunci acara → pendaftaran → pembayaran, sama dengan daftar(), batal(), dan tandaiLunas()
                $pendaftaranId = Pembayaran::whereKey($id)->value('pendaftaran_acara_id');
                $acara = Acara::whereKey(PendaftaranAcara::whereKey($pendaftaranId)->value('acara_id'))->lockForUpdate()->first();
                $pendaftaran = PendaftaranAcara::whereKey($pendaftaranId)->lockForUpdate()->first();
                $tagihan = Pembayaran::whereKey($id)->lockForUpdate()->first();
                if (! $tagihan || $tagihan->status !== Pembayaran::MENUNGGU || $tagihan->batas_bayar_at->isFuture()) {
                    return;
                }
                $tagihan->update(['status' => Pembayaran::KEDALUWARSA]);
                // Hanya lepas kursi yang memang menunggu bayar (bukan peserta yang sudah lunas lewat tagihan lain)
                if ($pendaftaran?->status === PendaftaranAcara::MENUNGGU_BAYAR) {
                    $pendaftaran->update(['status' => PendaftaranAcara::KEDALUWARSA]);
                }
                $jumlah++;
                if ($acara) {
                    $this->naikkanDaftarTunggu($acara);
                }
            });
        }

        return $jumlah;
    }

    /** Pengurus membatalkan acara: semua pendaftaran batal, yang sudah lunas masuk antrean refund. */
    public function batalkanAcara(Acara $acara, string $alasan): void
    {
        $peserta = DB::transaction(function () use ($acara, $alasan) {
            $acara = Acara::whereKey($acara->id)->lockForUpdate()->firstOrFail();
            if ($acara->batal() || $acara->sudahSelesai()) {
                throw new RuntimeException('Acara yang sudah selesai atau sudah dibatalkan tidak bisa dibatalkan.');
            }
            $acara->update(['status' => Acara::BATAL]);
            $aktif = $acara->pendaftaran()->whereIn('status', PendaftaranAcara::AKTIF)->with('pembayaran', 'user')->get();
            foreach ($aktif as $p) {
                match ($p->pembayaran?->status) {
                    Pembayaran::LUNAS => $p->pembayaran->update(['status' => Pembayaran::MINTA_REFUND, 'catatan' => 'Acara dibatalkan']),
                    Pembayaran::MENUNGGU => $p->pembayaran->update(['status' => Pembayaran::KEDALUWARSA, 'catatan' => 'Acara dibatalkan']),
                    default => null,
                };
                $p->update(['status' => PendaftaranAcara::BATAL]);
            }
            Audit::catat('acara.batal', $acara, ['alasan' => $alasan, 'peserta' => $aktif->count()]);

            return $aktif;
        });

        foreach ($peserta as $p) {
            $p->user?->notify(new Pemberitahuan(
                'Acara dibatalkan: '.$acara->judul,
                array_filter(['Mohon maaf, acara '.$acara->judul.' ('.$acara->waktuLabel().') dibatalkan.', 'Alasan: '.$alasan,
                    $p->pembayaran?->status === Pembayaran::MINTA_REFUND ? 'Pembayaranmu akan dikembalikan penuh. Pengurus akan menghubungimu.' : null]),
                route('acara.index'), 'Lihat acara lain',
            ));
        }
    }

    private function kabariStatus(PendaftaranAcara $p, bool $naik = false): void
    {
        $acara = $p->acara;
        $baris = match ($p->status) {
            PendaftaranAcara::TERDAFTAR => [($naik ? 'Ada kursi kosong! ' : '').'Kamu terdaftar sebagai peserta '.$acara->judul.'.', 'Waktu: '.$acara->waktuLabel().'.'],
            PendaftaranAcara::MENUNGGU_BAYAR => [($naik ? 'Ada kursi kosong untukmu. ' : '').'Selesaikan pembayaran '.$p->pembayaran?->totalLabel().' sebelum '.$p->pembayaran?->batas_bayar_at->translatedFormat('j F Y H.i').' WIB agar kursimu tidak dilepas.'],
            PendaftaranAcara::DAFTAR_TUNGGU => ['Kuota '.$acara->judul.' sedang penuh. Kamu masuk daftar tunggu dan akan dikabari jika ada kursi kosong.'],
            default => null,
        };
        if ($baris && $p->user) {
            $tautan = $p->status === PendaftaranAcara::MENUNGGU_BAYAR && $p->pembayaran ? route('saya.tagihan', $p->pembayaran) : route('saya.dasbor');
            $p->user->notify(new Pemberitahuan($acara->judul.' — '.$p->statusLabel(), $baris, $tautan, $p->status === PendaftaranAcara::MENUNGGU_BAYAR ? 'Bayar sekarang' : 'Buka dasbor'));
        }
    }
}
