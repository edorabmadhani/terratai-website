<?php

namespace App\Http\Controllers\Saya;

use App\Http\Controllers\Controller;
use App\Models\JabatanPengurus;
use App\Services\LayananKepengurusan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Anggota menjawab undangan pengurus, mengatur tampil di beranda, atau mundur. */
class KepengurusanController extends Controller
{
    public function __construct(private LayananKepengurusan $layanan) {}

    public function index(Request $request): View
    {
        return view('saya.kepengurusan-daftar', [
            'daftar' => $request->user()->jabatan()->whereIn('status', [JabatanPengurus::DIUNDANG, JabatanPengurus::AKTIF, JabatanPengurus::BERAKHIR])
                ->with('periode')->latest()->get(),
        ]);
    }

    public function show(JabatanPengurus $jabatan): View
    {
        Gate::authorize('jawab-undangan-pengurus', $jabatan);

        return view('saya.kepengurusan', [
            'jabatan' => $jabatan->load(['periode', 'pengundang']),
            'hak' => JabatanPengurus::hakUntuk($jabatan->jabatan),
        ]);
    }

    public function terima(Request $request, JabatanPengurus $jabatan): RedirectResponse
    {
        Gate::authorize('jawab-undangan-pengurus', $jabatan);
        $data = $request->validate(['tampil_publik' => ['nullable', 'boolean']]);
        $this->layanan->terima($jabatan, (bool) ($data['tampil_publik'] ?? false));

        return redirect()->route('saya.kepengurusan.show', $jabatan)->with('status', 'Selamat bergabung sebagai '.$jabatan->label().'! Panel pengurus sudah bisa dibuka.');
    }

    public function tolak(JabatanPengurus $jabatan): RedirectResponse
    {
        Gate::authorize('jawab-undangan-pengurus', $jabatan);
        $this->layanan->tolak($jabatan);

        return redirect()->route('saya.dasbor')->with('status', 'Undangan '.$jabatan->label().' ditolak.');
    }

    public function tampil(Request $request, JabatanPengurus $jabatan): RedirectResponse
    {
        Gate::authorize('jawab-undangan-pengurus', $jabatan);
        $data = $request->validate(['tampil_publik' => ['required', 'boolean']]);
        $this->layanan->aturTampil($jabatan, (bool) $data['tampil_publik']);

        return back()->with('status', $data['tampil_publik'] ? 'Nama dan nomormu tampil di halaman utama.' : 'Nama dan nomormu tidak lagi tampil di halaman utama.');
    }

    public function mundur(Request $request, JabatanPengurus $jabatan): RedirectResponse
    {
        Gate::authorize('jawab-undangan-pengurus', $jabatan);
        $data = $request->validate(['alasan' => ['nullable', 'string', 'max:200']]);
        $this->layanan->akhiri($jabatan, ($data['alasan'] ?? null) ?: 'Mengundurkan diri', mundur: true);

        return redirect()->route('saya.dasbor')->with('status', 'Kamu sudah mundur dari '.$jabatan->label().'. Terima kasih atas kontribusimu.');
    }
}
