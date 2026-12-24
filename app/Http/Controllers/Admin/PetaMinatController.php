<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PetaMinat;
use App\Support\Wilayah;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Peta minat untuk divisi Akademi: minat per kategori & level sampai daftar nama (tanpa kontak). Hitungan di App\Support\PetaMinat. */
class PetaMinatController extends Controller
{
    public function __invoke(Request $request): View
    {
        $peta = PetaMinat::dariPermintaan($request->query());

        return view('admin.peta-minat', [
            'peta' => $peta,
            'matriks' => $peta->matriks(),
            'rincian' => $peta->rincian(),
            'daftar' => $peta->daftar(),
            'gambaran' => $peta->saringan['kategori'] ? null : $peta->gambaran(),
            'pilihanKabupaten' => Wilayah::pilihanKabupaten(User::query()->bersurvei()->whereNotNull('kode_wilayah')
                ->selectRaw('substr(kode_wilayah, 1, 5) as kab')->distinct()->pluck('kab')),
            'pilihanKecamatan' => Wilayah::anak('33.02'),
        ]);
    }
}
