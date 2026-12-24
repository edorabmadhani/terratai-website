<?php

namespace App\Http\Controllers;

use App\Models\JabatanPengurus;
use App\Models\PeriodeKepengurusan;
use App\Services\LayananKepengurusan;
use Illuminate\View\View;

/** Halaman publik struktur kepengurusan: periode berjalan (nama + WA yang setuju) dan riwayat periode lalu (nama saja). */
class PengurusController extends Controller
{
    public function __invoke(LayananKepengurusan $layanan): View
    {
        $pengurus = $layanan->tampilPublik();

        return view('pengurus', [
            'periode' => PeriodeKepengurusan::berjalan(),
            'inti' => $pengurus->filter(fn (JabatanPengurus $j) => JabatanPengurus::inti($j->jabatan))->values(),
            'divisi' => collect(JabatanPengurus::DIVISI)->map(fn ($label, $kode) => $pengurus->where('jabatan', $kode)->values())->filter->isNotEmpty(),
            'riwayat' => $layanan->riwayatPublik(),
        ]);
    }
}
