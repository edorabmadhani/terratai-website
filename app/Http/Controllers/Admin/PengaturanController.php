<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Services\PemrosesFoto;
use App\Support\Audit;
use App\Support\DaftarPengaturan;
use App\Support\Situs;
use App\Support\Statistik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

/** Form dibangun otomatis dari App\Support\DaftarPengaturan. */
class PengaturanController extends Controller
{
    public function edit(): View
    {
        return view('admin.pengaturan', ['kelompok' => DaftarPengaturan::kelompok()]);
    }

    public function update(Request $request, Situs $situs, PemrosesFoto $foto): RedirectResponse
    {
        $bidang = DaftarPengaturan::bidang();
        // Kode verifikasi boleh ditempel sebagai seluruh tag <meta ... content="KODE">: ambil kodenya saja
        foreach (['verifikasi_google', 'verifikasi_bing'] as $kunci) {
            if (is_string($request->input($kunci)) && preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $request->input($kunci), $m)) {
                $request->merge([$kunci => $m[1]]);
            }
        }
        $aturan = [];
        $pesan = [];
        foreach ($bidang as $kunci => $b) {
            $aturan[$kunci] = match ($b['tipe']) {
                'gambar' => ['nullable', ...PemrosesFoto::aturan()],
                'saklar' => ['nullable', 'boolean'],
                default => [! empty($b['kosong_ok']) ? 'nullable' : 'required', ...$b['aturan']],
            };
            if (isset($b['pesan'])) {
                $pesan["{$kunci}.regex"] = $b['pesan'];
            }
        }
        $data = $request->validate($aturan, $pesan, array_map(fn ($b) => mb_strtolower($b['label']), $bidang));

        $berubah = [];
        foreach ($bidang as $kunci => $b) {
            $nilai = match ($b['tipe']) {
                'saklar' => $request->boolean($kunci) ? '1' : '0',
                'gambar' => $this->gambar($request, $kunci, $situs, $foto),
                default => trim((string) ($data[$kunci] ?? '')),
            };
            if ($nilai === null) {
                continue; // gambar tidak diganti
            }
            if ($kunci === 'rekening_nomor') {
                $nilai = preg_replace('/\s+/', ' ', $nilai);
            }
            if ($nilai !== $situs->ambil($kunci)) {
                $berubah[] = $kunci;
            }
            Pengaturan::updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        }
        Situs::lupakanCache();
        Statistik::lupakanCache();
        if ($berubah) {
            Audit::catat('pengaturan.ubah', null, ['kunci' => $berubah]);
        }

        return back()->with('status', 'Pengaturan tersimpan.');
    }

    /** null = tidak berubah; '' = dihapus; path = gambar baru. */
    private function gambar(Request $request, string $kunci, Situs $situs, PemrosesFoto $foto): ?string
    {
        if ($request->boolean("hapus_{$kunci}")) {
            $foto->hapus($situs->ambil($kunci));

            return '';
        }
        if (! $request->hasFile($kunci)) {
            return null;
        }
        try {
            $berkas = $request->file($kunci);
            $baru = match ($kunci) {
                'favicon_gambar' => $foto->simpanIkon($berkas),
                'og_gambar' => $foto->simpanOg($berkas),
                'logo_gambar' => $foto->simpan($berkas, 600, transparan: true),
                'tanda_tangan_gambar' => $foto->simpan($berkas, 1200, transparan: true),
                default => $foto->simpan($berkas, 1200),
            };
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages([$kunci => $e->getMessage()]);
        }
        $foto->hapus($situs->ambil($kunci));

        return $baru;
    }
}
