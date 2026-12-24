<?php

namespace App\Http\Controllers;

use App\Support\Wilayah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Daftar anak wilayah untuk pilihan bertingkat di form profil (data publik Kemendagri, aman di-cache). */
class WilayahController extends Controller
{
    public function cari(Request $request): JsonResponse
    {
        return response()->json(Wilayah::cari(mb_substr((string) $request->query('q'), 0, 60)));
    }

    public function anak(string $induk): JsonResponse
    {
        $daftar = Wilayah::anak($induk);
        abort_if($daftar === [], 404);

        return response()->json(
            collect($daftar)->map(fn ($nama, $kode) => ['kode' => (string) $kode, 'nama' => $nama])->values(),
            200,
            ['Cache-Control' => 'public, max-age=604800'],
        );
    }
}
