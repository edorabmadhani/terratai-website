<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use App\Models\Karya;
use App\Models\User;
use App\Support\Minat;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Direktori publik: anggota aktif + akun impor Google Form yang tanda tampilnya menyala, tanpa data kontak. */
class AnggotaController extends Controller
{
    public function index(Request $request): View
    {
        $minat = in_array($request->query('minat'), Minat::slug(), true) ? $request->query('minat') : null;
        $level = array_key_exists((string) $request->query('level'), Minat::LEVEL) ? $request->query('level') : null;
        $kota = preg_match('/^\d{2}\.\d{2}$/', (string) $request->query('kota')) ? (string) $request->query('kota') : null;

        $daftar = User::query()->publik()
            ->when($minat, fn ($q) => $q->whereHas('minat', fn ($m) => $m->where('kategori', $minat)->when($level, fn ($l) => $l->where('level', $level))))
            ->when($level && ! $minat, fn ($q) => $q->whereHas('minat', fn ($m) => $m->where('level', $level)))
            ->when($kota, fn ($q) => $q->where(fn ($w) => $w->where('kode_wilayah', $kota)->orWhere('kode_wilayah', 'like', $kota.'.%')))
            ->with(['minat' => fn ($q) => $q->orderByDesc('prioritas')])
            ->orderBy('nama')
            ->paginate(24)->withQueryString();

        // Angka agregat saja: berapa yang tampil & berapa yang belum/tidak menampilkan profil (tanpa nama)
        $jumlahTampil = User::query()->publik()->count();
        $jumlahLain = max(0, User::query()->bersurvei()->count() - $jumlahTampil);
        $sayaTersembunyi = ($u = $request->user()) && $u->profilLengkap() && ! $u->profilPublik() && ! $u->diBawah18() && $u->rentang_usia;

        // Pilihan saringan: hanya kabupaten/kota yang memang punya anggota tampil
        $pilihanKota = Wilayah::pilihanKabupaten(User::query()->publik()->whereNotNull('kode_wilayah')
            ->selectRaw('substr(kode_wilayah, 1, 5) as kab')->distinct()->pluck('kab'));

        return view('anggota.index', compact('daftar', 'minat', 'level', 'kota', 'pilihanKota', 'jumlahTampil', 'jumlahLain', 'sayaTersembunyi'));
    }

    public function show(string $username): View
    {
        $anggota = User::query()->publik()->where('username', $username)->with('minat')->firstOrFail();

        return view('anggota.show', [
            'anggota' => $anggota,
            'karya' => Karya::tayang()->where('user_id', $anggota->id)->latest()->get(),
            'tulisan' => Artikel::terbit()->where('user_id', $anggota->id)->get(),
        ]);
    }
}
