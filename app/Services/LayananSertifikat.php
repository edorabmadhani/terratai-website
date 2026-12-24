<?php

namespace App\Services;

use App\Models\Acara;
use App\Models\PendaftaranAcara;
use App\Models\Sertifikat;
use App\Notifications\Pemberitahuan;
use App\Support\Audit;
use App\Support\Situs;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/** Penerbitan, pencabutan, dan PDF sertifikat. Penerima peserta = tercatat HADIR di presensi. */
class LayananSertifikat
{
    public function __construct(private Situs $situs) {}

    /** Terbitkan untuk semua yang berhak dan belum punya. Aman diulang (susulan). @return int jumlah baru */
    public function terbitkan(Acara $acara): int
    {
        if ($acara->batal()) {
            throw new RuntimeException('Acara dibatalkan, sertifikat tidak bisa diterbitkan.');
        }
        if (! $acara->sertifikat_aktif) {
            throw new RuntimeException('Sertifikat tidak diaktifkan untuk acara ini.');
        }
        if (! $acara->sudahSelesai()) {
            throw new RuntimeException('Sertifikat baru bisa diterbitkan setelah acara selesai.');
        }

        $baru = DB::transaction(function () use ($acara) {
            $baru = collect();
            $hadir = $acara->pendaftaran()->where('status', PendaftaranAcara::TERDAFTAR)->whereNotNull('hadir_at')->whereNotNull('user_id')->with('user')->get();
            $sudah = $acara->sertifikat()->where('peran', Sertifikat::PESERTA)->pluck('user_id')->all();
            foreach ($hadir as $p) {
                if (! in_array($p->user_id, $sudah, true) && $p->user) {
                    $baru->push($this->buat($acara, Sertifikat::PESERTA, $p->user->nama_sertifikat ?: $p->user->nama, $p->user_id, null));
                }
            }
            $sudahPemateri = $acara->sertifikat()->where('peran', Sertifikat::PEMATERI)->pluck('pemateri_acara_id')->all();
            foreach ($acara->pemateri as $pm) {
                if (! in_array($pm->id, $sudahPemateri, true)) {
                    $nama = $pm->user ? ($pm->user->nama_sertifikat ?: $pm->user->nama) : $pm->nama;
                    $baru->push($this->buat($acara, Sertifikat::PEMATERI, $nama, $pm->user_id, $pm->id));
                }
            }
            Audit::catat('sertifikat.terbit', $acara, ['jumlah' => $baru->count()]);

            return $baru;
        });

        foreach ($baru as $s) {
            $s->user?->notify(new Pemberitahuan(
                'Sertifikat terbit: '.$acara->judul,
                ['Sertifikat '.$s->peranLabel().' untuk '.$acara->judul.' sudah bisa diunduh.', 'Nomor: '.$s->nomor],
                route('saya.dasbor').'#sertifikat', 'Unduh sertifikat',
            ));
        }

        return $baru->count();
    }

    public function cabut(Sertifikat $sertifikat, string $alasan): void
    {
        $sertifikat->update(['dicabut_at' => now(), 'alasan_cabut' => $alasan]);
        Audit::catat('sertifikat.cabut', $sertifikat, ['nomor' => $sertifikat->nomor, 'alasan' => $alasan]);
    }

    public function pdf(Sertifikat $sertifikat): Response
    {
        $qr = (new Writer(new GDLibRenderer(360, 2)))->writeString($sertifikat->urlVerifikasi());
        $ttd = $this->situs->tanda_tangan_gambar ? public_path(ltrim($this->situs->tanda_tangan_gambar, '/')) : null;

        return Pdf::loadView('sertifikat.pdf', [
            'sertifikat' => $sertifikat->loadMissing('acara'),
            'qr' => 'data:image/png;base64,'.base64_encode($qr),
            'ttd' => $ttd && is_file($ttd) ? $this->dataUriPng($ttd) : null,
        ])->setPaper('a4', 'landscape')->setOption('isFontSubsettingEnabled', true)->download(Str::slug('sertifikat-'.$sertifikat->nomor).'.pdf');
    }

    private function buat(Acara $acara, string $peran, string $nama, ?int $userId, ?int $pemateriId): Sertifikat
    {
        $tahun = $acara->mulai_at->year;
        $urut = Sertifikat::where('nomor', 'like', $this->situs->sertifikat_prefiks."/{$tahun}/%")->count() + 1;
        do {
            $kode = Str::upper(Str::random(12));
        } while (Sertifikat::where('kode_verifikasi', $kode)->exists());

        return Sertifikat::create([
            'acara_id' => $acara->id,
            'user_id' => $userId,
            'pemateri_acara_id' => $pemateriId,
            'peran' => $peran,
            'nomor' => sprintf('%s/%d/%s/%04d', $this->situs->sertifikat_prefiks, $tahun, $acara->mulai_at->format('m'), $urut),
            'kode_verifikasi' => $kode,
            'nama_tercetak' => $nama,
            'diterbitkan_at' => now(),
        ]);
    }

    /** dompdf tidak membaca WebP: ubah tanda tangan ke PNG di memori. */
    private function dataUriPng(string $berkas): ?string
    {
        $gambar = @imagecreatefromstring((string) file_get_contents($berkas));
        if (! $gambar) {
            return null;
        }
        imagesavealpha($gambar, true);
        ob_start();
        imagepng($gambar);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }
}
