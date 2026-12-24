<?php

namespace App\Http\Controllers;

use App\Models\Acara;
use App\Models\Artikel;
use App\Models\Komentar;
use App\Models\Lomba;
use App\Models\PendaftaranAcara;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcaraController extends Controller
{
    private const MAKS_WAJAH = 30;

    public function index(): View
    {
        return view('acara.index', [
            'mendatang' => Acara::query()->mendatang()->denganKursi()->denganPeserta()->with('pemateri')->get(),
            'arsip' => Acara::query()->selesai()->denganPeserta()->with('pemateri')->limit(24)->get(),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $acara = Acara::query()->tampil()->denganKursi()->denganPeserta()->with(['pemateri.user', 'program'])->where('slug', $slug)->firstOrFail();

        // Foto peserta: hanya yang profilnya publik (pilihan direktori dihormati, anak < 18 tidak), sisanya cukup angka
        $idPeserta = PendaftaranAcara::query()->where('acara_id', $acara->id)->where('status', PendaftaranAcara::TERDAFTAR)
            ->when($acara->pakaiHitunganHadir(), fn ($q) => $q->whereNotNull('hadir_at'))->select('user_id');
        $wajahPeserta = User::query()->publik()->whereNotNull('username')->whereIn('id', $idPeserta)->orderBy('nama')
            ->limit(self::MAKS_WAJAH)->get(['id', 'nama', 'username', 'foto_url', 'rentang_usia']);
        $pendaftaran = $request->user()
            ? PendaftaranAcara::where('acara_id', $acara->id)->where('user_id', $request->user()->id)->with('pembayaran')->first()
            : null;

        return view('acara.show', [
            'acara' => $acara,
            'komentarDaftar' => $acara->batal() ? collect() : Komentar::daftarUntuk($acara),
            'pendaftaran' => $pendaftaran,
            'urutanTunggu' => $pendaftaran?->status === PendaftaranAcara::DAFTAR_TUNGGU
                ? $acara->pendaftaran()->where('status', PendaftaranAcara::DAFTAR_TUNGGU)->where('created_at', '<=', $pendaftaran->created_at)->count()
                : null,
            'wajahPeserta' => $wajahPeserta,
            'lomba' => Lomba::where('acara_id', $acara->id)->first(),
            'pesertaLain' => max(0, $acara->jumlahPesertaPublik() - $wajahPeserta->count()),
            'rekap' => $acara->sudahSelesai() ? Artikel::terbit()->where('acara_id', $acara->id)->get() : collect(),
            'dokumentasi' => $acara->dokumentasi()->get(),
        ]);
    }
}
