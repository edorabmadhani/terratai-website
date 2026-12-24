<?php

namespace App\Http\Controllers;

use App\Support\Sebaran;
use App\Support\Statistik;
use Illuminate\Http\JsonResponse;

/** Pembaruan berkala sebaran anggota: peta Indonesia publik (provinsi) dan ubin anggota (kecamatan). */
class SebaranController extends Controller
{
    public function publik(Sebaran $sebaran, Statistik $statistik): JsonResponse
    {
        abort_unless($statistik->cukup(), 404);

        return $this->jawab($sebaran->data(false), false, 'sebaran-publik')->header('Cache-Control', 'public, max-age=60');
    }

    public function detail(Sebaran $sebaran): JsonResponse
    {
        return $this->jawab($sebaran->data(true), true, 'sebaran-anggota');
    }

    private function jawab(array $data, bool $detail, string $idSvg): JsonResponse
    {
        return response()->json([
            'versi' => $data['versi'],
            'waktu' => now()->format('H.i'),
            'html' => view('partials.sebaran.isi', ['sebaran' => $data, 'detail' => $detail, 'idSvg' => $idSvg])->render(),
        ]);
    }
}
