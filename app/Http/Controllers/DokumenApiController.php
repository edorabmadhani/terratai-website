<?php

namespace App\Http\Controllers;

use App\Api\Izin;
use App\Api\Katalog;
use App\Models\JabatanPengurus;
use Illuminate\Http\Response;

/** docs.<domain>: dokumentasi API yang dibuka untuk umum, hanya aksi cek_email. Aksi panel lain ada di docs/API-MCP.md. */
class DokumenApiController extends Controller
{
    public function tampil(): Response
    {
        $aksi = Katalog::cari('cek_email');
        $situsUtama = rtrim((string) config('app.url'), '/');

        return response()->view('dokumen-api', [
            'situsUtama' => $situsUtama,
            'alamatApi' => "{$situsUtama}/api/v1/{$aksi->nama}",
            'aksi' => $aksi,
            'izin' => Izin::DAFTAR[$aksi->izinDibutuhkan()]['label'],
            'jabatan' => array_values(array_filter(JabatanPengurus::semuaJabatan(), fn ($kode) => in_array($aksi->gate, JabatanPengurus::hakUntuk($kode), true), ARRAY_FILTER_USE_KEY)),
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** Sengaja tidak menutup perayapan: mesin pencari harus bisa membaca perintah noindex di halamannya. */
    public function robots(): Response
    {
        return response("User-agent: *\nAllow: /\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Robots-Tag' => 'noindex, nofollow']);
    }
}
