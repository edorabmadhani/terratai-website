<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Acara;
use App\Models\Artikel;
use App\Models\Karya;
use App\Models\Pembayaran;
use App\Models\PermintaanKemitraan;
use App\Models\User;
use Illuminate\View\View;

class DasborController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dasbor', [
            'angka' => [
                'anggota' => User::query()->aktif()->count(),
                'anggota_baru' => User::query()->aktif()->where('profil_lengkap_at', '>=', now()->subDays(7))->count(),
                'acara_mendatang' => Acara::query()->mendatang()->count(),
                'verifikasi' => Pembayaran::where('status', Pembayaran::MENUNGGU)->whereNotNull('bukti_berkas')->count(),
                'refund' => Pembayaran::where('status', Pembayaran::MINTA_REFUND)->count(),
                'karya' => Karya::where('status', Karya::MENUNGGU)->count(),
                'tulisan' => Artikel::where('status', Artikel::MENUNGGU)->count(),
                'kemitraan' => PermintaanKemitraan::where('status', PermintaanKemitraan::BARU)->count(),
            ],
            // Semua akun, bukan hanya yang aktif: yang belum mengisi survei & impor Google Form juga perlu disapa
            'keanggotaan' => [
                'aktif' => User::query()->aktif()->count(),
                'belum_lengkap' => User::whereNull('profil_lengkap_at')->whereNull('diimpor_at')->whereNull('diblokir_at')->count(),
                'impor' => User::whereNotNull('diimpor_at')->whereNull('profil_lengkap_at')->whereNull('diblokir_at')->count(),
                'diblokir' => User::whereNotNull('diblokir_at')->count(),
                'total' => User::count(),
                // Bergabung (login pertama) per hari, 14 hari terakhir
                'harian' => User::where('created_at', '>=', now()->subDays(13)->startOfDay())->get(['created_at'])
                    ->countBy(fn ($u) => $u->created_at->format('Y-m-d'))->all(),
            ],
            'mendatang' => Acara::query()->mendatang()->denganKursi()->limit(5)->get(),
            'perluSertifikat' => Acara::query()->selesai()->where('sertifikat_aktif', true)->whereDoesntHave('sertifikat')->limit(5)->get(),
        ]);
    }
}
