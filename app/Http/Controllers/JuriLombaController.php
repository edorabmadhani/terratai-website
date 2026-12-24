<?php

namespace App\Http\Controllers;

use App\Models\JuriLomba;
use App\Models\KirimanLomba;
use App\Models\Lomba;
use App\Services\LayananLomba;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Penilaian juri. Juri hanya melihat nomor anonim, filosofi, dan berkas berganti nama; tidak pernah nama/email peserta. */
class JuriLombaController extends Controller
{
    public function __construct(private LayananLomba $lomba) {}

    public function index(Request $request, Lomba $lomba): View
    {
        $juri = JuriLomba::untuk($request->user(), $lomba);
        $daftar = $lomba->juriDibuka() ? $this->lomba->kirimanDinilai($lomba)->get(['id', 'nomor']) : collect();
        $sudahDinilai = $juri->nilai()->pluck('kiriman_id')->all();

        return view('lomba.juri.index', compact('lomba', 'daftar', 'sudahDinilai'));
    }

    public function nilai(Request $request, Lomba $lomba, int $nomor): View
    {
        $kiriman = $this->kiriman($lomba, $nomor);
        $juri = JuriLomba::untuk($request->user(), $lomba);
        $urutan = $this->lomba->kirimanDinilai($lomba)->pluck('nomor')->all();
        $posisi = array_search($nomor, $urutan, true);

        return view('lomba.juri.nilai', [
            'lomba' => $lomba,
            'kiriman' => $kiriman,
            'berkas' => $kiriman->berkas,
            'nilaiSaya' => $kiriman->nilai()->where('juri_id', $juri->id)->first(),
            'sebelumnya' => $posisi > 0 ? $urutan[$posisi - 1] : null,
            'berikutnya' => $urutan[$posisi + 1] ?? null,
        ]);
    }

    public function simpan(Request $request, Lomba $lomba, int $nomor): RedirectResponse
    {
        $kiriman = $this->kiriman($lomba, $nomor);
        $aturan = ['skor' => ['required', 'array'], 'catatan' => ['nullable', 'string', 'max:2000']];
        foreach ($lomba->kriteria ?? [] as $k) {
            $aturan['skor.'.$k['kode']] = ['required', 'integer', 'between:1,'.$k['maks']];
        }
        $label = collect($lomba->kriteria ?? [])->mapWithKeys(fn ($k) => ['skor.'.$k['kode'] => $k['nama']])->all();
        $data = $request->validate($aturan, [], $label);

        $this->lomba->simpanNilai($lomba, JuriLomba::untuk($request->user(), $lomba), $kiriman, $data['skor'], $data['catatan'] ?? null);

        return redirect()->route('lomba.juri.nilai', [$lomba, $nomor])->with('status', 'Nilai '.$kiriman->kode().' tersimpan.');
    }

    /** Kiriman ber-nomor yang sudah boleh dinilai; selain itu 404 (termasuk sebelum penilaian dibuka). */
    private function kiriman(Lomba $lomba, int $nomor): KirimanLomba
    {
        abort_unless($lomba->juriDibuka(), 404);

        return $this->lomba->kirimanDinilai($lomba)->where('nomor', $nomor)->with('berkas')->firstOrFail();
    }
}
