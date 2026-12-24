<?php

namespace App\Http\Controllers\Saya;

use App\Http\Controllers\Controller;
use App\Models\JuriLomba;
use App\Models\KirimanLomba;
use App\Models\Lomba;
use App\Models\Pembayaran;
use App\Models\PendaftaranAcara;
use App\Models\Voting;
use App\Support\Sebaran;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DasborController extends Controller
{
    public function __invoke(Request $request, Sebaran $sebaran): View
    {
        $user = $request->user();
        $pendaftaran = $user->pendaftaran()->with(['acara.pemateri', 'pembayaran'])->latest('updated_at')->get();
        [$mendatang, $riwayat] = $pendaftaran->partition(fn (PendaftaranAcara $p) => $p->aktif() && ! $p->acara->sudahSelesai() && ! $p->acara->batal());

        // Lomba yang belum diumumkan: juri diarahkan ke halaman penilaian, anggota lain ke halaman unggah selama dibuka
        $lombaSaya = Lomba::whereNull('pengumuman_at')->latest('id')->get()
            ->map(fn (Lomba $l) => [
                'lomba' => $l,
                'juri' => JuriLomba::untuk($user, $l) !== null,
                'kiriman' => KirimanLomba::where('lomba_id', $l->id)->where('user_id', $user->id)->first(),
            ])
            ->filter(fn ($b) => $b['juri'] || $b['lomba']->dibukaUntukKirim())
            ->values();

        return view('saya.dasbor', [
            'lombaSaya' => $lombaSaya,
            'user' => $user,
            'mendatang' => $mendatang->sortBy(fn ($p) => $p->acara->mulai_at),
            'riwayat' => $riwayat->take(20),
            'tagihan' => Pembayaran::where('user_id', $user->id)->where('status', Pembayaran::MENUNGGU)->with('pendaftaran.acara')->get(),
            'sertifikat' => $user->sertifikat()->whereNull('dicabut_at')->with('acara')->latest('diterbitkan_at')->get(),
            'karya' => $user->karya()->latest()->take(5)->get(),
            'tulisan' => $user->artikel()->latest()->take(5)->get(),
            'sebaran' => $sebaran->data(true),
            'undanganPengurus' => $user->jabatan()->menunggu()->with('periode')->get(),
            'jabatanSaya' => $user->jabatanBerlaku(),
            'votingBaru' => Voting::query()->dibuka()->whereDoesntHave('pemilih', fn ($q) => $q->where('user_id', $user->id))->orderBy('selesai_at')->take(3)->get(),
        ]);
    }
}
