<?php

namespace App\Http\Controllers\Saya;

use App\Http\Controllers\Controller;
use App\Models\Komentar;
use App\Services\Moderasi\AturanPasti;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Komentar anggota (profil lengkap) di karya, blog, dan acara yang tampil publik.
 * Tanpa moderasi awal: aturan pasti (judi, money game, phishing, dewasa, domain terlarang) menolak langsung;
 * sisanya tayang, dan bisa dihapus penulisnya atau pengurus.
 */
class KomentarController extends Controller
{
    public function store(Request $request, AturanPasti $aturan, string $tipe, string $slug): RedirectResponse
    {
        $objek = Komentar::cariObjek($tipe, $slug);
        abort_if($objek === null, 404);

        $isi = trim((string) $request->validate([
            'isi' => ['required', 'string', 'min:2', 'max:'.Komentar::MAKS_KARAKTER],
        ], [], ['isi' => 'komentar'])['isi']);

        $ditolak = $aturan->periksaTeks($isi) !== []
            || collect(AturanPasti::ambilTautan($isi))->contains(fn ($url) => $aturan->periksaDomain($url) === 'terlarang');
        if ($ditolak) {
            throw ValidationException::withMessages(['isi' => 'Komentar berisi kata atau tautan yang tidak diizinkan di komunitas ini.'])
                ->redirectTo(Komentar::urlObjek($objek));
        }

        // Klik ganda / kirim ulang: komentar yang sama dalam 2 menit tidak disimpan dua kali
        $kembar = Komentar::query()->untuk($objek)->where('user_id', $request->user()->id)
            ->where('isi', $isi)->where('created_at', '>=', now()->subMinutes(2))->exists();
        if (! $kembar) {
            $komentar = new Komentar(['isi' => $isi]);
            $komentar->forceFill(['user_id' => $request->user()->id, 'tipe' => $tipe, 'objek_id' => $objek->getKey()])->save();
        }

        return redirect()->to(Komentar::urlObjek($objek))->with('status', 'Komentar terkirim.');
    }

    public function destroy(Request $request, Komentar $komentar): RedirectResponse
    {
        Gate::authorize('hapus-komentar', $komentar);

        $kelas = Komentar::TIPE[$komentar->tipe] ?? null;
        $objek = $kelas ? $kelas::find($komentar->objek_id) : null;
        if ($komentar->user_id !== $request->user()->id) {
            Audit::catat('komentar.hapus', $komentar, ['tipe' => $komentar->tipe, 'objek_id' => $komentar->objek_id, 'isi' => mb_substr($komentar->isi, 0, 200)]);
        }
        $komentar->delete();

        return redirect()->to($objek ? Komentar::urlObjek($objek) : route('saya.dasbor'))->with('status', 'Komentar dihapus.');
    }
}
