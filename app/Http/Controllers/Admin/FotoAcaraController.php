<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Acara;
use App\Models\FotoAcara;
use App\Services\PemrosesFoto;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * Foto kegiatan acara (dokumentasi). Peramban mengunggah satu foto per permintaan (lihat data-unggah-foto di app.js)
 * karena batas POST server ±8 MB; tanpa JavaScript, form biasa tetap bisa mengirim beberapa foto sekaligus.
 */
class FotoAcaraController extends Controller
{
    public function index(Acara $acara): View
    {
        return view('admin.acara.foto', ['acara' => $acara, 'daftar' => $acara->dokumentasi()->get()]);
    }

    public function store(Request $request, Acara $acara, PemrosesFoto $pemroses): JsonResponse|RedirectResponse
    {
        $sisa = FotoAcara::MAKS_PER_ACARA - $acara->dokumentasi()->count();
        $request->validate([
            'foto' => ['required', 'array', 'min:1', 'max:'.max(1, min(20, $sisa))],
            'foto.*' => PemrosesFoto::aturan(),
        ], [
            'foto.required' => 'Pilih atau tempel minimal satu foto.',
            'foto.max' => 'Satu kali kirim maksimal :max foto.',
        ], ['foto.*' => 'foto']);
        if ($sisa < count($request->file('foto'))) {
            return $this->gagal($request, 'Batas '.FotoAcara::MAKS_PER_ACARA.' foto per acara sudah tercapai. Hapus beberapa foto dulu.');
        }

        $baru = [];
        try {
            foreach ($request->file('foto') as $berkas) {
                $baru[] = $acara->dokumentasi()->create($pemroses->simpanDokumentasi($berkas) + ['diunggah_oleh' => $request->user()->id]);
            }
        } catch (RuntimeException $e) {
            if ($baru === []) {
                return $this->gagal($request, $e->getMessage());
            }
            // Foto yang sudah tersimpan dibiarkan; sisanya dilaporkan
            $galat = $e->getMessage();
        }
        Audit::catat('acara.foto_tambah', $acara, ['jumlah' => count($baru)]);
        $pesan = count($baru).' foto ditambahkan.'.(isset($galat) ? ' Sebagian gagal: '.$galat : '');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => array_map(fn (FotoAcara $f) => ['id' => $f->id, 'mini' => $f->mini], $baru),
                'message' => $pesan,
            ], 201);
        }

        return back()->with('status', $pesan);
    }

    public function destroy(FotoAcara $foto, PemrosesFoto $pemroses): RedirectResponse
    {
        $acara = $foto->acara;
        $foto->delete();
        $pemroses->hapus($foto->path); // ikut menghapus versi mini
        Audit::catat('acara.foto_hapus', $acara, ['foto_id' => $foto->id]);

        return back()->with('status', 'Foto dihapus.');
    }

    private function gagal(Request $request, string $pesan): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['success' => false, 'data' => null, 'message' => $pesan], 422)
            : back()->withErrors(['foto' => $pesan]);
    }
}
