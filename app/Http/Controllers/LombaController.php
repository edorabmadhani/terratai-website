<?php

namespace App\Http\Controllers;

use App\Models\BerkasKiriman;
use App\Models\JuriLomba;
use App\Models\KirimanLomba;
use App\Models\Lomba;
use App\Services\BerkasLomba;
use App\Services\LayananLomba;
use App\Services\PemrosesFoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** Halaman publik lomba + kiriman peserta. Berkas milik orang lain selalu 404 (bukan 403) agar ID tidak bisa ditebak. */
class LombaController extends Controller
{
    public function __construct(private LayananLomba $lomba, private BerkasLomba $berkas) {}

    public function show(Request $request, Lomba $lomba): View
    {
        $juara = $lomba->diumumkan()
            ? $lomba->kiriman()->whereNotNull('juara')->with('user')->orderBy('juara')->get()
            : collect();

        return view('lomba.show', [
            'lomba' => $lomba,
            'juara' => $juara,
            'juri' => $request->user() && JuriLomba::untuk($request->user(), $lomba) !== null,
        ]);
    }

    public function kiriman(Request $request, Lomba $lomba): View
    {
        $user = $request->user();
        $kiriman = KirimanLomba::where('lomba_id', $lomba->id)->where('user_id', $user->id)->with('berkas')->first();

        return view('lomba.kiriman', [
            'lomba' => $lomba,
            'kiriman' => $kiriman,
            'kekurangan' => $kiriman ? $this->lomba->kekurangan($kiriman) : null,
            'alasanTutup' => $this->lomba->alasanTidakBoleh($lomba, $user),
            'juri' => JuriLomba::untuk($user, $lomba) !== null,
        ]);
    }

    public function simpan(Request $request, Lomba $lomba): JsonResponse|RedirectResponse
    {
        $this->lomba->pastikanBolehKirim($lomba, $request->user(), 'filosofi');
        $data = $request->validate(['filosofi' => ['nullable', 'string', 'max:5000']]);

        $kiriman = $this->lomba->kirimanUntuk($lomba, $request->user());
        $kiriman->forceFill(['filosofi' => trim((string) ($data['filosofi'] ?? ''))])->save();
        $this->lomba->perbaruiStatus($kiriman);

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : redirect()->route('lomba.kiriman', $lomba)->with('status', 'Filosofi logo tersimpan.');
    }

    public function unggah(Request $request, Lomba $lomba): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->lomba->pastikanBolehKirim($lomba, $user);
        $request->validate(['jenis' => ['required', Rule::in(array_keys(BerkasKiriman::JENIS))]]);
        $jenis = (string) $request->input('jenis');
        $request->validate(['berkas' => BerkasLomba::aturan($jenis), 'pratinjau' => ['nullable', ...PemrosesFoto::aturan()]], [
            'berkas.extensions' => BerkasKiriman::JENIS[$jenis].' hanya boleh '.BerkasLomba::formatLabel($jenis).'.',
            'berkas.max' => 'Ukuran berkas maksimal '.BerkasLomba::maksLabel().'.',
        ]);

        $kiriman = $this->lomba->kirimanUntuk($lomba, $user);
        if ($kiriman->berkas()->count() >= BerkasLomba::MAKS_BERKAS) {
            throw ValidationException::withMessages(['berkas' => 'Maksimal '.BerkasLomba::MAKS_BERKAS.' berkas per kiriman. Hapus berkas yang tidak perlu dulu.']);
        }
        $this->berkas->simpan($kiriman, $request->file('berkas'), $jenis, $request->file('pratinjau'));
        $this->lomba->perbaruiStatus($kiriman);

        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : redirect()->route('lomba.kiriman', $lomba)->with('status', 'Berkas tersimpan.');
    }

    public function hapus(Request $request, Lomba $lomba, int $berkas): RedirectResponse
    {
        $b = $this->milik($request, $lomba, $berkas);
        $this->lomba->pastikanBolehKirim($lomba, $request->user());
        $kiriman = $b->kiriman;
        $this->berkas->hapus($b);
        $this->lomba->perbaruiStatus($kiriman);

        return redirect()->route('lomba.kiriman', $lomba)->with('status', 'Berkas dihapus.');
    }

    public function lihat(Request $request, Lomba $lomba, int $berkas): Response
    {
        $b = BerkasKiriman::with('kiriman.lomba')->find($berkas);
        abort_unless($b && $b->kiriman?->lomba_id === $lomba->id && Gate::allows('lihat-berkas-lomba', $b), 404);
        // Selain pemilik dan panitia (mis. juri), nama berkas asli disembunyikan
        $anonim = $b->kiriman->user_id !== $request->user()->id && ! Gate::allows('kelola-lomba');

        $urut = $anonim ? BerkasKiriman::where('kiriman_id', $b->kiriman_id)->where('jenis', $b->jenis)->where('id', '<=', $b->id)->count() : 1;
        $namaTampil = $anonim ? $b->namaAnonim($urut) : null;

        // ?baca=1: PDF utuh untuk penampil PDF peramban (iframe/tab baru)
        if ($request->boolean('baca') && $b->ekstensi() === 'pdf') {
            return $this->berkas->responsBaca($b, $namaTampil);
        }

        // Juri menerima pratinjau WebP untuk PNG/JPG (metadata pembuat terbuang); berkas asli hanya untuk pemilik & panitia.
        // PDF: juri tetap mengunduh aslinya (guideline perlu dibaca utuh); pratinjau halaman 1 hanya bila ?pratinjau=1.
        return $this->berkas->respons($b, ($anonim && $b->raster()) || $request->boolean('pratinjau'), $namaTampil);
    }

    /** Berkas milik user ini di lomba ini, selain itu 404. */
    private function milik(Request $request, Lomba $lomba, int $id): BerkasKiriman
    {
        $b = BerkasKiriman::with('kiriman')->find($id);
        abort_unless($b && $b->kiriman?->lomba_id === $lomba->id && $b->kiriman->user_id === $request->user()->id, 404);

        return $b;
    }
}
