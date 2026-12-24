<?php

namespace App\Http\Controllers;

use App\Models\Sertifikat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Verifikasi publik: hanya nama, acara, tanggal, peran, dan status. Tidak ada data lain. */
class SertifikatController extends Controller
{
    public function cari(Request $request): View|RedirectResponse
    {
        $kode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->query('kode')));
        if ($kode !== '') {
            return redirect()->route('sertifikat.verifikasi', $kode);
        }

        return view('sertifikat.cari');
    }

    public function verifikasi(string $kode): Response
    {
        $sertifikat = Sertifikat::where('kode_verifikasi', strtoupper($kode))->with('acara')->first();

        return response()->view('sertifikat.verifikasi', ['sertifikat' => $sertifikat, 'kode' => strtoupper($kode)], $sertifikat ? 200 : 404);
    }
}
