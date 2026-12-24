<?php

namespace App\Http\Controllers;

use App\Models\Acara;
use App\Models\Artikel;
use App\Models\Karya;
use App\Models\Program;
use App\Services\LayananKepengurusan;
use App\Support\Sebaran;
use App\Support\Statistik;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(Statistik $statistik, Sebaran $sebaran, LayananKepengurusan $kepengurusan): View
    {
        $mendatang = Acara::query()->mendatang()->denganKursi()->denganPeserta()->limit(3)->get();

        return view('beranda', [
            'mendatang' => $mendatang,
            'berikutnya' => $mendatang->first(fn (Acara $a) => ! $a->batal()),
            'karyaTerbaru' => Karya::tayang()->with('pembuat')->latest()->limit(3)->get(),
            'tulisanTerbaru' => Artikel::terbit()->with('penulis')->limit(3)->get(),
            'programUtama' => Program::query()->tampil()->where('status', '!=', 'selesai')->limit(4)->get(),
            'statistik' => $statistik,
            'pengurus' => $kepengurusan->tampilPublik()->load('periode'),
            'sebaran' => $statistik->cukup() ? $sebaran->data(false) : null,
        ]);
    }
}
