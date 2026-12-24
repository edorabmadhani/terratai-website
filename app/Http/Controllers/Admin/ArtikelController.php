<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Saya\TulisanController;
use App\Models\Acara;
use App\Models\Artikel;
use App\Models\ModerasiOtomatis;
use App\Services\Moderasi\LayananModerasi;
use App\Services\PemrosesFoto;
use App\Support\Audit;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/** Blog: pengurus menulis & menerbitkan langsung (bisa terjadwal), dan memoderasi kiriman anggota. */
class ArtikelController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), Artikel::LABEL) ? $request->query('status') : null;

        $daftar = Artikel::with('penulis')->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("case status when 'menunggu' then 0 else 1 end")->latest('updated_at')->paginate(25)->withQueryString();

        return view('admin.blog.index', [
            'daftar' => $daftar,
            'hasilAi' => ModerasiOtomatis::terakhirUntuk('artikel', $daftar->pluck('id')),
            'status' => $status,
            'menunggu' => Artikel::where('status', Artikel::MENUNGGU)->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.blog.form', ['artikel' => new Artikel(['terbit_at' => now()]), 'acara' => $this->pilihanAcara()]);
    }

    public function store(Request $request, PemrosesFoto $foto): RedirectResponse
    {
        $data = $this->validasi($request);
        $artikel = new Artikel(collect($data)->except('foto_sampul', 'aksi')->all());
        $artikel->forceFill(['user_id' => $request->user()->id, 'slug' => Slug::unik(Artikel::class, $data['judul']), 'status' => $data['aksi'] === 'terbit' ? Artikel::TERBIT : Artikel::DRAF]);
        try {
            $artikel->foto_sampul = $request->hasFile('foto_sampul') ? $foto->simpan($request->file('foto_sampul'), og: true) : null;
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['foto_sampul' => $e->getMessage()]);
        }
        $artikel->save();

        return redirect()->route('admin.blog.edit', $artikel)->with('status', $artikel->status === Artikel::TERBIT ? 'Tulisan diterbitkan.' : 'Draf tersimpan.');
    }

    public function edit(Artikel $artikel): View
    {
        return view('admin.blog.form', ['artikel' => $artikel, 'acara' => $this->pilihanAcara()]);
    }

    public function update(Request $request, Artikel $artikel, PemrosesFoto $foto): RedirectResponse
    {
        $data = $this->validasi($request);
        try {
            if ($request->hasFile('foto_sampul')) {
                // Simpan yang baru dulu: jika gagal, sampul lama tetap ada
                $fotoLama = $artikel->foto_sampul;
                $artikel->foto_sampul = $foto->simpan($request->file('foto_sampul'), og: true);
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['foto_sampul' => $e->getMessage()]);
        }
        $artikel->fill(collect($data)->except('foto_sampul', 'aksi')->all());
        $artikel->status = $data['aksi'] === 'terbit' ? Artikel::TERBIT : Artikel::DRAF;
        $artikel->save();
        $foto->hapus($fotoLama ?? null);

        return back()->with('status', $artikel->status === Artikel::TERBIT ? 'Tulisan terbit/terjadwal.' : 'Disimpan sebagai draf.');
    }

    public function setujui(Artikel $artikel, LayananModerasi $moderasi): RedirectResponse
    {
        $moderasi->setujui($artikel);

        return back()->with('status', 'Tulisan disetujui dan terbit.');
    }

    public function tolak(Request $request, Artikel $artikel, LayananModerasi $moderasi): RedirectResponse
    {
        $moderasi->tolak($artikel, $request->validate(['catatan' => ['required', 'string', 'min:5', 'max:300']])['catatan']);

        return back()->with('status', 'Tulisan dikembalikan ke penulis dengan catatan.');
    }

    public function destroy(Artikel $artikel, PemrosesFoto $foto): RedirectResponse
    {
        Audit::catat('blog.hapus', $artikel, ['judul' => $artikel->judul]);
        $foto->hapus($artikel->foto_sampul);
        $artikel->delete();

        return redirect()->route('admin.blog.index')->with('status', 'Tulisan dihapus.');
    }

    private function validasi(Request $request): array
    {
        $data = TulisanController::validasi($request, [
            'terbit_at' => ['nullable', 'date'],
            'acara_id' => ['nullable', 'exists:acara,id'],
        ]);
        // Kosong = terbit sekarang. Tanggal di masa depan = terjadwal.
        $data['terbit_at'] ??= now();

        return $data;
    }

    private function pilihanAcara()
    {
        return Acara::query()->tampil()->orderByDesc('mulai_at')->limit(50)->get(['id', 'judul', 'mulai_at']);
    }
}
