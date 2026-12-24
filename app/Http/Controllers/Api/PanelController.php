<?php

namespace App\Http\Controllers\Api;

use App\Api\GalatApi;
use App\Api\Izin;
use App\Api\Katalog;
use App\Api\Konteks;
use App\Api\Pelaksana;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * REST API panel pengurus. GET /api/v1 = daftar aksi untuk token ini.
 * GET /api/v1/{aksi}?param=… untuk aksi baca, POST /api/v1/{aksi} (JSON) untuk aksi ubah.
 * Format: {"ok": true, "data": …, "pesan": …} atau {"ok": false, "galat": {"kode", "pesan", "bidang"}}.
 */
class PanelController extends Controller
{
    public function katalog(Request $request): JsonResponse
    {
        $k = self::konteks($request);

        return response()->json(['ok' => true, 'data' => [
            'pengguna' => ['id' => $k->user->id, 'nama' => $k->user->nama, 'peran' => $k->user->peran],
            'token' => ['nama' => $k->token->nama, 'izin' => array_values(array_filter($k->token->izin ?? [], fn ($i) => $k->token->boleh($i))), 'kedaluwarsa_at' => $k->token->kedaluwarsa_at?->toIso8601String()],
            'izin_tersedia' => array_map(fn ($i) => $i['label'], Izin::DAFTAR),
            'aksi' => array_values(array_map(fn ($a) => $a->keDaftar(), Katalog::untuk($k))),
        ]]);
    }

    public function jalankan(Request $request, Pelaksana $pelaksana, string $aksi): JsonResponse
    {
        $definisi = Katalog::cari($aksi);
        $metodeBenar = $definisi === null || ($definisi->jenis === 'baca') === $request->isMethod('GET');
        if (! $metodeBenar) {
            return self::galat(new GalatApi('metode_salah', 'Aksi baca memakai GET, aksi ubah memakai POST.', 405));
        }

        $input = $request->isMethod('GET') ? $request->query() : $request->json()->all();
        try {
            $hasil = $pelaksana->jalankan($aksi, is_array($input) ? $input : [], self::konteks($request));
        } catch (GalatApi $e) {
            return self::galat($e);
        }

        return response()->json(['ok' => true] + $hasil);
    }

    public static function konteks(Request $request): Konteks
    {
        return new Konteks($request->user(), $request->attributes->get('token_api'));
    }

    private static function galat(GalatApi $e): JsonResponse
    {
        return response()->json(['ok' => false, 'galat' => $e->keArray()], $e->status);
    }
}
