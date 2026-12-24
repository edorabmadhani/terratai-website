<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JabatanPengurus;
use App\Models\PeriodeKepengurusan;
use App\Models\User;
use App\Services\LayananKepengurusan;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KepengurusanController extends Controller
{
    public function __construct(private LayananKepengurusan $layanan) {}

    public function index(Request $request): View
    {
        $semuaPeriode = PeriodeKepengurusan::orderByDesc('mulai')->get();
        $periode = $semuaPeriode->firstWhere('id', (int) $request->query('periode')) ?? PeriodeKepengurusan::berjalan() ?? $semuaPeriode->first();

        // Pencarian calon dilakukan di dalam kartu jabatan yang dibuka (?untuk=kode jabatan)
        $untuk = array_key_exists((string) $request->query('untuk'), JabatanPengurus::semuaJabatan()) ? (string) $request->query('untuk') : null;
        $kandidat = collect();
        $cari = trim((string) $request->query('cari'));
        if ($periode && $untuk && mb_strlen($cari) >= 2) {
            $kandidat = User::query()->aktif()->where('nama', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $cari).'%')
                ->orderBy('nama')->limit(20)->get()
                ->map(fn (User $u) => ['user' => $u, 'alasan' => $this->layanan->alasanTidakBisaDiundang($u, $periode)]);
        }

        return view('admin.kepengurusan.index', [
            'semuaPeriode' => $semuaPeriode,
            'periode' => $periode,
            'jabatan' => $periode ? $periode->jabatan()->with(['user', 'pengundang'])->latest()->get()->sortBy(fn (JabatanPengurus $j) => $j->urutan())->groupBy('jabatan') : collect(),
            'untuk' => $untuk,
            'cari' => $cari,
            'kandidat' => $kandidat,
        ]);
    }

    public function simpanPeriode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:40'],
            'mulai' => ['required', 'date'],
            'selesai' => ['required', 'date', 'after:mulai'],
        ]);
        $tumpang = PeriodeKepengurusan::whereDate('mulai', '<=', $data['selesai'])->whereDate('selesai', '>=', $data['mulai'])->exists();
        if ($tumpang) {
            return back()->withInput()->withErrors(['mulai' => 'Tanggal periode bertabrakan dengan periode lain.']);
        }
        $periode = PeriodeKepengurusan::create($data);
        Audit::catat('kepengurusan.periode', $periode, $data);

        return redirect()->route('admin.kepengurusan.index', ['periode' => $periode->id])->with('status', 'Periode '.$periode->nama.' dibuat.');
    }

    public function undang(Request $request, PeriodeKepengurusan $periode): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'jabatan' => ['required', Rule::in(array_keys(JabatanPengurus::semuaJabatan()))],
            'koordinator' => ['nullable', 'boolean'],
        ]);
        if ($periode->selesai->endOfDay()->isPast()) {
            return back()->withErrors(['jabatan' => 'Periode '.$periode->nama.' sudah selesai.']);
        }
        $target = User::findOrFail($data['user_id']);
        Gate::authorize('atur-jabatan', [$data['jabatan'], $target]);

        $j = $this->layanan->undang($request->user(), $periode, $target, $data['jabatan'], (bool) ($data['koordinator'] ?? false));

        return redirect()->route('admin.kepengurusan.index', ['periode' => $periode->id])->with('status', 'Undangan '.$j->label().' dikirim ke '.$target->nama.'.');
    }

    public function batalkan(Request $request, JabatanPengurus $jabatan): RedirectResponse
    {
        Gate::authorize('atur-jabatan', [$jabatan->jabatan, $jabatan->user]);
        $this->layanan->batalkan($jabatan);

        return back()->with('status', 'Undangan untuk '.$jabatan->user->nama.' dibatalkan.');
    }

    public function copot(Request $request, JabatanPengurus $jabatan): RedirectResponse
    {
        Gate::authorize('atur-jabatan', [$jabatan->jabatan, $jabatan->user]);
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:200']]);
        $this->layanan->akhiri($jabatan, $data['alasan']);

        return back()->with('status', $jabatan->user->nama.' tidak lagi menjabat '.$jabatan->label().'.');
    }
}
