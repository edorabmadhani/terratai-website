<?php

namespace App\Http\Controllers;

use App\Models\Acara;
use App\Models\Karya;
use App\Support\UseCase;
use Illuminate\View\View;

class UseCaseController extends Controller
{
    public function __invoke(string $jenis): View
    {
        $isi = UseCase::ambil($jenis);

        return view('use-case', [
            'isi' => $isi,
            'acaraTerkait' => Acara::query()->mendatang()->denganKursi()->denganPeserta()->where('kategori', $isi['kategori'])->limit(3)->get(),
            'karyaTerkait' => Karya::tayang()->with('pembuat')->where('kategori', $isi['kategori'])->latest()->limit(3)->get(),
        ]);
    }
}
