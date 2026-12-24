<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BerkasKiriman;
use App\Models\JuriLomba;
use App\Models\Lomba;
use App\Services\LayananLomba;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Panel panitia lomba (hak kelola-lomba: divisi Event & Media, admin, superadmin). Semua aksi tercatat di audit. */
class LombaController extends Controller
{
    public function __construct(private LayananLomba $lomba) {}

    public function index(): View
    {
        $lomba = Lomba::latest('id')->first();
        if ($lomba) {
            $this->lomba->beriNomor($lomba);
        }

        return view('admin.lomba.index', [
            'lomba' => $lomba,
            'rekap' => $lomba ? $this->lomba->rekap($lomba) : collect(),
            'belumLengkap' => $lomba ? $lomba->kiriman()->whereNull('lengkap_at')->with('user')->get() : collect(),
            'juri' => $lomba ? $lomba->juri()->with('user')->withCount('nilai')->orderBy('email')->get() : collect(),
        ]);
    }

    public function simpanJuri(Request $request, Lomba $lomba): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $this->lomba->tambahJuri($lomba, $data['email']);

        return back()->with('status', 'Juri ditambahkan.');
    }

    public function hapusJuri(Lomba $lomba, JuriLomba $juri): RedirectResponse
    {
        abort_unless($juri->lomba_id === $lomba->id, 404);
        $juri->delete();
        Audit::catat('lomba.juri-hapus', $lomba, ['email' => $juri->email]);

        return back()->with('status', 'Juri dihapus beserta nilainya.');
    }

    public function kriteria(Request $request, Lomba $lomba): RedirectResponse
    {
        $data = $request->validate(['kriteria' => ['required', 'string', 'max:5000']]);
        $this->lomba->aturKriteria($lomba, $data['kriteria']);

        return back()->with('status', 'Rubrik penilaian tersimpan.');
    }

    public function kunci(Lomba $lomba): RedirectResponse
    {
        $lomba->forceFill(['kurasi_dikunci_at' => $lomba->kurasi_dikunci_at ? null : now()])->save();
        Audit::catat($lomba->kurasi_dikunci_at ? 'lomba.kunci' : 'lomba.buka-kunci', $lomba);

        return back()->with('status', $lomba->kurasi_dikunci_at ? 'Kurasi dikunci: juri tidak bisa mengubah nilai.' : 'Kunci kurasi dibuka.');
    }

    public function finalis(Request $request, Lomba $lomba): RedirectResponse
    {
        $data = $request->validate(['kiriman' => ['array'], 'kiriman.*' => ['integer']]);
        $this->lomba->aturFinalis($lomba, array_map('intval', $data['kiriman'] ?? []));

        return back()->with('status', 'Finalis tersimpan.');
    }

    public function voting(Request $request, Lomba $lomba): RedirectResponse
    {
        $voting = $this->lomba->buatVoting($lomba, $request->user());

        return $request->user()->can('kelola-voting')
            ? redirect()->route('admin.voting.edit', $voting)->with('status', 'Draf voting finalis dibuat. Atur jadwal lalu terbitkan.')
            : back()->with('status', 'Draf voting finalis dibuat. Minta pengurus dengan hak voting menerbitkannya.');
    }

    public function juara(Request $request, Lomba $lomba): RedirectResponse
    {
        $data = $request->validate(['juara' => ['array'], 'juara.*' => ['nullable', 'integer']]);
        $this->lomba->aturJuara($lomba, $data['juara'] ?? []);

        return back()->with('status', 'Juara tersimpan.');
    }

    public function umumkan(Lomba $lomba): RedirectResponse
    {
        $diumumkan = $this->lomba->umumkan($lomba);

        return back()->with('status', $diumumkan ? 'Pemenang diumumkan di halaman lomba.' : 'Pengumuman ditarik dari halaman lomba.');
    }

    public function berkas(Lomba $lomba, BerkasKiriman $berkas): StreamedResponse
    {
        abort_unless($berkas->kiriman?->lomba_id === $lomba->id, 404);
        Audit::catat('lomba.unduh', $berkas, ['kiriman_id' => $berkas->kiriman_id]);

        return Storage::disk('local')->download($berkas->path, $berkas->nama_asli, [
            'Content-Type' => $berkas->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
