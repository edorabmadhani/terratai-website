<?php

namespace App\Http\Controllers\Saya;

use App\Http\Controllers\Controller;
use App\Http\Requests\KaryaRequest;
use App\Models\Karya;
use App\Services\Moderasi\LayananModerasi;
use App\Services\PemrosesFoto;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

/** Karya milik anggota. Setiap simpan → status menunggu moderasi pengurus. */
class KaryaController extends Controller
{
    public function index(Request $request): View
    {
        return view('saya.karya.index', ['daftar' => $request->user()->karya()->latest()->get()]);
    }

    public function create(): View
    {
        return view('saya.karya.form', ['karya' => new Karya]);
    }

    /** Cegah banjir unggahan: karya yang menunggu moderasi dibatasi per anggota. */
    public const MAKS_MENUNGGU = 5;

    public function store(KaryaRequest $request, PemrosesFoto $foto, LayananModerasi $moderasi): RedirectResponse
    {
        if ($request->user()->karya()->where('status', Karya::MENUNGGU)->count() >= self::MAKS_MENUNGGU) {
            return back()->withInput()->withErrors(['judul' => 'Kamu punya '.self::MAKS_MENUNGGU.' karya yang masih menunggu moderasi. Tunggu ditinjau pengurus dulu.']);
        }
        $data = $request->validated();
        $karya = new Karya(collect($data)->except('foto')->all());
        $karya->forceFill(['user_id' => $request->user()->id, 'slug' => Slug::unik(Karya::class, $data['judul']), 'status' => Karya::MENUNGGU]);
        try {
            $karya->foto = $request->hasFile('foto') ? $foto->simpan($request->file('foto'), og: true) : null;
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['foto' => $e->getMessage()]);
        }
        $karya->save();
        $moderasi->jadwalkan($karya);

        return redirect()->route('saya.karya.index')->with('status', 'Karya terkirim. Tampil setelah disetujui pengurus.');
    }

    public function edit(Karya $karya): View
    {
        Gate::authorize('ubah-karya', $karya);

        return view('saya.karya.form', ['karya' => $karya]);
    }

    public function update(KaryaRequest $request, Karya $karya, PemrosesFoto $foto, LayananModerasi $moderasi): RedirectResponse
    {
        Gate::authorize('ubah-karya', $karya);
        // Input file kosong ikut tervalidasi sebagai null: jangan sampai menimpa foto lama
        $data = collect($request->validated())->except('foto')->all();
        try {
            if ($request->hasFile('foto')) {
                // Simpan yang baru dulu: jika gagal, foto lama tetap ada
                $data['foto'] = $foto->simpan($request->file('foto'), og: true);
                $fotoLama = $karya->foto;
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['foto' => $e->getMessage()]);
        }
        $karya->fill($data)->forceFill(['status' => Karya::MENUNGGU, 'catatan_moderasi' => null])->save();
        $foto->hapus($fotoLama ?? null);
        $moderasi->jadwalkan($karya);

        return redirect()->route('saya.karya.index')->with('status', 'Perubahan tersimpan dan menunggu moderasi ulang.');
    }

    public function destroy(Karya $karya, PemrosesFoto $foto): RedirectResponse
    {
        Gate::authorize('ubah-karya', $karya);
        $foto->hapus($karya->foto);
        $karya->delete();

        return redirect()->route('saya.karya.index')->with('status', 'Karya dihapus.');
    }
}
