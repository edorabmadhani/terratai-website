<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Acara;
use App\Models\Pembayaran;
use App\Models\PendaftaranAcara;
use App\Models\Sertifikat;
use App\Services\LayananPendaftaran;
use App\Services\LayananSertifikat;
use App\Support\Audit;
use App\Support\Csv;
use App\Support\Wilayah;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Peserta satu acara: presensi, laporan pemasukan, ekspor, sertifikat. */
class PesertaController extends Controller
{
    public function index(Acara $acara): View
    {
        $peserta = $acara->pendaftaran()->with(['user' => fn ($q) => $q->withTrashed(), 'pembayaran'])
            ->orderByRaw("case status when 'terdaftar' then 0 when 'menunggu_bayar' then 1 when 'daftar_tunggu' then 2 else 3 end")
            ->orderBy('created_at')->get();
        $tagihan = Pembayaran::whereIn('pendaftaran_acara_id', $peserta->pluck('id'))->get();

        return view('admin.acara.peserta', [
            'acara' => $acara,
            'peserta' => $peserta,
            'laporan' => [
                'lunas' => $tagihan->where('status', Pembayaran::LUNAS)->count(),
                'pemasukan' => $tagihan->where('status', Pembayaran::LUNAS)->sum('total'),
                'menunggu' => $tagihan->where('status', Pembayaran::MENUNGGU)->count(),
                'kedaluwarsa' => $tagihan->where('status', Pembayaran::KEDALUWARSA)->count(),
                'refund' => $tagihan->whereIn('status', [Pembayaran::MINTA_REFUND, Pembayaran::DIKEMBALIKAN])->count(),
                'dikembalikan' => $tagihan->where('status', Pembayaran::DIKEMBALIKAN)->sum('total'),
            ],
            'sertifikat' => $acara->sertifikat()->orderBy('nomor')->get(),
        ]);
    }

    public function hadir(Request $request, PendaftaranAcara $pendaftaran): RedirectResponse
    {
        if ($pendaftaran->status !== PendaftaranAcara::TERDAFTAR) {
            return back()->withErrors(['hadir' => 'Hanya peserta terdaftar (lunas untuk acara berbayar) yang bisa dicatat hadir.']);
        }
        $pendaftaran->update(['hadir_at' => $request->boolean('hadir') ? ($pendaftaran->hadir_at ?? now()) : null]);

        return back()->with('status', $pendaftaran->user?->nama.($pendaftaran->hadir_at ? ' dicatat hadir.' : ' batal dicatat hadir.'));
    }

    /** Pengurus mengeluarkan peserta (spam, salah daftar, permintaan peserta). Lunas → antrean refund. */
    public function keluarkan(PendaftaranAcara $pendaftaran, LayananPendaftaran $layanan): RedirectResponse
    {
        try {
            $refund = $layanan->batal($pendaftaran, olehPengurus: true);
        } catch (RuntimeException $e) {
            return back()->withErrors(['peserta' => $e->getMessage()]);
        }

        return back()->with('status', ($pendaftaran->user?->nama ?? 'Peserta').' dikeluarkan'.($refund ? '; pembayarannya masuk antrean refund.' : '.'));
    }

    public function unduhSertifikat(Sertifikat $sertifikat, LayananSertifikat $layanan): Response
    {
        Audit::catat('sertifikat.unduh_pengurus', $sertifikat, ['nomor' => $sertifikat->nomor]);

        return $layanan->pdf($sertifikat);
    }

    public function ekspor(Acara $acara): StreamedResponse
    {
        Audit::catat('ekspor.peserta', $acara);
        $baris = $acara->pendaftaran()->with(['user' => fn ($q) => $q->withTrashed(), 'pembayaran'])->orderBy('created_at')->get()->map(fn ($p) => [
            $p->user?->nama, $p->user?->email, $p->user?->wa, $p->user?->kode_wilayah ? Wilayah::labelLengkap($p->user->kode_wilayah) : $p->user?->domisili, $p->statusLabel(),
            $p->pembayaran?->statusLabel(), $p->pembayaran?->total, $p->hadir_at ? 'Ya' : 'Tidak', $p->created_at->format('Y-m-d H:i'),
        ]);

        return Csv::unduh("peserta-{$acara->slug}.csv", ['Nama', 'Email', 'WhatsApp', 'Domisili', 'Status', 'Pembayaran', 'Total', 'Hadir', 'Mendaftar'], $baris);
    }

    public function terbitkanSertifikat(Acara $acara, LayananSertifikat $layanan): RedirectResponse
    {
        try {
            $jumlah = $layanan->terbitkan($acara);
        } catch (RuntimeException $e) {
            return back()->withErrors(['sertifikat' => $e->getMessage()]);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['sertifikat' => 'Penerbitan sedang berjalan dari permintaan lain. Muat ulang halaman ini.']);
        }

        return back()->with('status', $jumlah ? "{$jumlah} sertifikat diterbitkan dan penerima dikabari." : 'Semua yang berhak sudah punya sertifikat.');
    }

    public function cabutSertifikat(Request $request, Sertifikat $sertifikat, LayananSertifikat $layanan): RedirectResponse
    {
        $alasan = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:200']])['alasan'];
        $layanan->cabut($sertifikat, $alasan);

        return back()->with('status', "Sertifikat {$sertifikat->nomor} dicabut.");
    }
}
