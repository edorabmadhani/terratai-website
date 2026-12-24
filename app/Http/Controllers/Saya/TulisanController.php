<?php

namespace App\Http\Controllers\Saya;

use App\Http\Controllers\Controller;
use App\Models\Artikel;
use App\Services\Moderasi\LayananModerasi;
use App\Services\PemrosesFoto;
use App\Support\Minat;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/** Tulisan blog kiriman anggota. "Kirim" → menunggu moderasi; tulisan terbit tidak bisa diubah anggota. */
class TulisanController extends Controller
{
    public function index(Request $request): View
    {
        return view('saya.tulisan.index', ['daftar' => $request->user()->artikel()->latest()->get()]);
    }

    public function create(): View
    {
        return view('saya.tulisan.form', ['artikel' => new Artikel]);
    }

    public const MAKS_MENUNGGU = 5;

    public function store(Request $request, PemrosesFoto $foto, LayananModerasi $moderasi): RedirectResponse
    {
        if ($request->user()->artikel()->whereIn('status', [Artikel::MENUNGGU, Artikel::DRAF])->count() >= self::MAKS_MENUNGGU * 4) {
            return back()->withInput()->withErrors(['judul' => 'Draf dan tulisan menunggumu sudah '.(self::MAKS_MENUNGGU * 4).'. Selesaikan atau hapus sebagian dulu.']);
        }
        $data = self::validasi($request);
        if ($data['aksi'] === 'kirim' && $request->user()->artikel()->where('status', Artikel::MENUNGGU)->count() >= self::MAKS_MENUNGGU) {
            return back()->withInput()->withErrors(['judul' => 'Kamu punya '.self::MAKS_MENUNGGU.' tulisan yang masih menunggu moderasi. Simpan sebagai draf dulu.']);
        }
        $artikel = new Artikel(collect($data)->except('foto_sampul', 'aksi')->all());
        $artikel->forceFill([
            'user_id' => $request->user()->id,
            'slug' => Slug::unik(Artikel::class, $data['judul']),
            'status' => $data['aksi'] === 'kirim' ? Artikel::MENUNGGU : Artikel::DRAF,
        ]);
        try {
            $artikel->foto_sampul = $request->hasFile('foto_sampul') ? $foto->simpan($request->file('foto_sampul'), og: true) : null;
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['foto_sampul' => $e->getMessage()]);
        }
        $artikel->save();
        $moderasi->jadwalkan($artikel);

        return redirect()->route('saya.tulisan.index')->with('status', $artikel->status === Artikel::MENUNGGU ? 'Tulisan terkirim ke pengurus untuk ditinjau.' : 'Draf tersimpan.');
    }

    public function edit(Artikel $artikel): View
    {
        Gate::authorize('ubah-tulisan', $artikel);

        return view('saya.tulisan.form', ['artikel' => $artikel]);
    }

    public function update(Request $request, Artikel $artikel, PemrosesFoto $foto, LayananModerasi $moderasi): RedirectResponse
    {
        Gate::authorize('ubah-tulisan', $artikel);
        $data = self::validasi($request);
        try {
            if ($request->hasFile('foto_sampul')) {
                // Simpan yang baru dulu: jika gagal, sampul lama tetap ada
                $fotoLama = $artikel->foto_sampul;
                $artikel->foto_sampul = $foto->simpan($request->file('foto_sampul'), og: true);
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['foto_sampul' => $e->getMessage()]);
        }
        $artikel->fill(collect($data)->except('foto_sampul', 'aksi')->all())
            ->forceFill(['status' => $data['aksi'] === 'kirim' ? Artikel::MENUNGGU : Artikel::DRAF, 'catatan_moderasi' => null])->save();
        $foto->hapus($fotoLama ?? null);
        $moderasi->jadwalkan($artikel);

        return redirect()->route('saya.tulisan.index')->with('status', $artikel->status === Artikel::MENUNGGU ? 'Tulisan terkirim ke pengurus untuk ditinjau.' : 'Draf tersimpan.');
    }

    public function destroy(Artikel $artikel, PemrosesFoto $foto): RedirectResponse
    {
        Gate::authorize('ubah-tulisan', $artikel);
        $foto->hapus($artikel->foto_sampul);
        $artikel->delete();

        return redirect()->route('saya.tulisan.index')->with('status', 'Tulisan dihapus.');
    }

    /** Dipakai juga oleh Admin\ArtikelController. */
    public static function validasi(Request $request, array $tambahan = []): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'min:10', 'max:140'],
            'ringkasan' => ['required', 'string', 'min:70', 'max:160'],
            'isi' => ['required', 'string', 'min:200', 'max:30000'],
            'kategori' => ['nullable', Rule::in(Minat::slug())],
            'foto_sampul' => ['nullable', ...PemrosesFoto::aturan()],
            'aksi' => ['sometimes', Rule::in(['draf', 'kirim', 'terbit'])],
            ...$tambahan,
        ], [
            'ringkasan.min' => 'Ringkasan minimal 70 karakter (dipakai sebagai deskripsi di Google).',
            'isi.min' => 'Isi tulisan minimal 200 karakter.',
        ]) + ['aksi' => $request->input('aksi', 'draf')];
    }
}
