<?php

namespace App\Http\Controllers;

use App\Models\FotoAcara;
use App\Models\Program;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(): View
    {
        $daftar = Program::query()->tampil()->get();
        // Satu acara terdekat per program
        $daftar->each(fn (Program $p) => $p->setRelation('acara', $p->acara()->mendatang()->where('status', 'terbit')->limit(1)->get()));

        return view('program.index', ['daftar' => $daftar]);
    }

    public function show(string $slug): View
    {
        $program = Program::query()->tampil()->where('slug', $slug)->firstOrFail();
        $selesai = $program->acara()->selesai()->denganPeserta()->limit(6)->get();

        return view('program.show', [
            'program' => $program,
            'acaraMendatang' => $program->acara()->mendatang()->denganKursi()->denganPeserta()->limit(6)->get(),
            'acaraSelesai' => $selesai,
            'fotoKegiatan' => FotoAcara::query()->whereIn('acara_id', $selesai->pluck('id'))->with('acara')->latest('id')->limit(6)->get(),
        ]);
    }
}
