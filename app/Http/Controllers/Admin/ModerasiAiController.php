<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\PeriksaKiriman;
use App\Models\Artikel;
use App\Models\Karya;
use App\Models\ModerasiOtomatis;
use App\Services\Moderasi\KunciModerasi;
use App\Services\Moderasi\LayananModerasi;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Pengaturan & riwayat moderasi otomatis. Mode: admin. Kunci API: hanya pemilik (gate kelola-kunci-ai). */
class ModerasiAiController extends Controller
{
    public function index(KunciModerasi $kunci, LayananModerasi $moderasi): View
    {
        return view('admin.moderasi-ai', [
            'mode' => $kunci->mode(),
            'kunciAi' => $kunci->petunjuk(KunciModerasi::ANTHROPIC),
            'kunciSb' => $kunci->petunjuk(KunciModerasi::SAFE_BROWSING),
            'sisaKuota' => $moderasi->sisaKuota(),
            'rekap' => ModerasiOtomatis::where('created_at', '>=', now()->subDays(7))->selectRaw('hasil, count(*) as n')->groupBy('hasil')->pluck('n', 'hasil')->all(),
            'riwayat' => ModerasiOtomatis::latest('id')->limit(30)->get(),
        ]);
    }

    public function mode(Request $request, KunciModerasi $kunci): RedirectResponse
    {
        $mode = $request->validate(['mode' => ['required', Rule::in(array_keys(KunciModerasi::MODE))]])['mode'];
        $kunci->aturMode($mode);
        Audit::catat('moderasi.mode', null, ['mode' => $mode]);

        return back()->with('status', 'Mode moderasi: '.KunciModerasi::MODE[$mode].'.');
    }

    public function kunci(Request $request, KunciModerasi $kunci): RedirectResponse
    {
        Gate::authorize('kelola-kunci-ai');
        $data = $request->validate([
            'kunci_anthropic' => ['nullable', 'string', 'max:300', 'regex:/^sk-ant-[A-Za-z0-9_\-]+$/'],
            'kunci_safebrowsing' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'hapus' => ['nullable', Rule::in([KunciModerasi::ANTHROPIC, KunciModerasi::SAFE_BROWSING])],
        ], ['kunci_anthropic.regex' => 'Kunci Anthropic diawali "sk-ant-".', 'kunci_safebrowsing.regex' => 'Format kunci Google tidak dikenali.']);

        $berubah = [];
        foreach ([KunciModerasi::ANTHROPIC, KunciModerasi::SAFE_BROWSING] as $nama) {
            if (filled($data[$nama] ?? null)) {
                $kunci->simpan($nama, $data[$nama]);
                $berubah[] = $nama;
            }
        }
        if (filled($data['hapus'] ?? null)) {
            $kunci->simpan($data['hapus'], null);
            $berubah[] = $data['hapus'].' (dihapus)';
        }
        // Nilai kunci TIDAK pernah dicatat, hanya nama kuncinya
        Audit::catat('moderasi.kunci', null, ['kunci' => $berubah]);

        return back()->with('status', $berubah ? 'Kunci tersimpan (terenkripsi).' : 'Tidak ada yang diubah.');
    }

    /** Pengurus meminta pemeriksaan ulang (mis. setelah kunci dipasang atau tautan diperbaiki). */
    public function periksaUlang(string $tipe, int $id): RedirectResponse
    {
        $subjek = match ($tipe) {
            'karya' => Karya::findOrFail($id),
            'artikel' => Artikel::findOrFail($id),
            default => abort(404),
        };
        PeriksaKiriman::dispatch($tipe, $subjek->id, (string) $subjek->updated_at?->toIso8601String());

        return back()->with('status', 'Pemeriksaan otomatis dijadwalkan, hasilnya muncul ±1–2 menit lagi.');
    }
}
