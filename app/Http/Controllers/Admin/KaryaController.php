<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\KaryaRequest;
use App\Models\Karya;
use App\Models\ModerasiOtomatis;
use App\Services\Moderasi\LayananModerasi;
use App\Services\PemrosesFoto;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/** Moderasi karya anggota. */
class KaryaController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), Karya::LABEL) ? $request->query('status') : Karya::MENUNGGU;

        $daftar = Karya::where('status', $status)->with('pembuat')->oldest('updated_at')->paginate(20)->withQueryString();

        return view('admin.karya.index', [
            'daftar' => $daftar,
            'status' => $status,
            'hasilAi' => ModerasiOtomatis::terakhirUntuk('karya', $daftar->pluck('id')),
        ]);
    }

    public function setujui(Karya $karya, LayananModerasi $moderasi): RedirectResponse
    {
        $moderasi->setujui($karya);

        return back()->with('status', 'Karya disetujui dan tayang.');
    }

    public function tolak(Request $request, Karya $karya, LayananModerasi $moderasi): RedirectResponse
    {
        $moderasi->tolak($karya, $request->validate(['catatan' => ['required', 'string', 'min:5', 'max:300']])['catatan']);

        return back()->with('status', 'Karya ditolak dengan catatan.');
    }

    public function edit(Karya $karya): View
    {
        return view('admin.karya.form', ['karya' => $karya->load('pembuat')]);
    }

    /** Pengurus merapikan karya (salah ketik, tautan, foto). Status tidak berubah, berbeda dengan ubahan oleh pemiliknya. */
    public function update(KaryaRequest $request, Karya $karya, PemrosesFoto $foto): RedirectResponse
    {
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
        $karya->fill($data);
        $berubah = array_keys($karya->getDirty());
        $karya->save();
        $foto->hapus($fotoLama ?? null);
        Audit::catat('karya.ubah_pengurus', $karya, ['bidang' => $berubah]);

        return redirect()->route('admin.karya.index', ['status' => $karya->status])->with('status', 'Karya diperbarui.');
    }

    public function destroy(Karya $karya, PemrosesFoto $foto): RedirectResponse
    {
        Audit::catat('karya.hapus', $karya, ['judul' => $karya->judul]);
        $foto->hapus($karya->foto);
        $karya->delete();

        // Bukan back(): hapus dari halaman karya publik akan kembali ke halaman yang sudah tidak ada (404)
        return redirect()->route('admin.karya.index', ['status' => $karya->status])->with('status', 'Karya dihapus.');
    }
}
