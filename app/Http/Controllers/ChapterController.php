<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Services\LayananChapter;
use App\Support\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChapterController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $boleh = $user?->profilLengkap() ?? false;

        return view('chapter', [
            'daftarChapter' => Chapter::aktif()->orderBy('diputuskan_at')->get(),
            'bolehMengajukan' => $boleh,
            'pengajuanku' => $boleh ? Chapter::where('user_id', $user->id)->latest('id')->first() : null,
            'pilihanDaerah' => $boleh ? Wilayah::kabupatenPerProvinsi() : [],
        ]);
    }

    public function ajukan(Request $request, LayananChapter $layanan): RedirectResponse
    {
        $data = $request->validate([
            'kode_wilayah' => ['required', 'string', 'regex:/^\d{2}\.\d{2}$/', Rule::exists('wilayah', 'kode')],
            'jumlah_peminat' => ['required', 'integer', 'min:1', 'max:10000'],
            'alasan' => ['required', 'string', 'min:20', 'max:1500'],
            'rencana' => ['required', 'string', 'min:20', 'max:1500'],
        ], ['kode_wilayah.regex' => 'Pilih kabupaten atau kota dari daftar.'],
            ['kode_wilayah' => 'kabupaten/kota', 'jumlah_peminat' => 'perkiraan peminat', 'alasan' => 'alasan', 'rencana' => 'rencana kegiatan pertama']);
        $layanan->ajukan($request->user(), $data);

        return redirect()->route('chapter')->with('status', 'Pengajuan terkirim. Jawabannya kami kirim ke emailmu.');
    }
}
