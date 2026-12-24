<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GatewayPwtAi;
use App\Support\Audit;
use App\Support\Csv;
use App\Support\Minat;
use App\Support\Statistik;
use App\Support\Wilayah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnggotaController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.anggota.index', [
            'daftar' => $this->query($request)->paginate(30)->withQueryString(),
            'filter' => $request->only('cari', 'peran', 'minat', 'kota', 'status'),
            'pilihanKota' => Wilayah::pilihanKabupaten(User::query()->whereNotNull('kode_wilayah')->selectRaw('substr(kode_wilayah, 1, 5) as kab')->distinct()->pluck('kab')),
        ]);
    }

    public function show(User $user): View
    {
        Audit::catat('anggota.lihat', $user);

        return view('admin.anggota.show', [
            'anggota' => $user->load('minat'),
            'pendaftaran' => $user->pendaftaran()->with('acara', 'pembayaran')->latest()->get(),
        ]);
    }

    public function peran(Request $request, User $user): RedirectResponse
    {
        $peran = $request->validate(['peran' => ['required', Rule::in(User::PERAN)]])['peran'];
        Gate::authorize('ubah-peran', [$user, $peran]);
        $lama = $user->peran;
        $user->forceFill(['peran' => $peran])->save();
        Audit::catat('anggota.peran', $user, ['dari' => $lama, 'ke' => $peran]);

        return back()->with('status', "{$user->nama} sekarang {$user->peranLabel()}.");
    }

    public function blokir(Request $request, User $user, GatewayPwtAi $gateway): RedirectResponse
    {
        Gate::authorize('blokir', $user);
        $blokir = $request->boolean('blokir');
        $user->forceFill(['diblokir_at' => $blokir ? now() : null])->save();
        Audit::catat($blokir ? 'anggota.blokir' : 'anggota.buka_blokir', $user);
        Statistik::lupakanCache();
        if ($blokir) {
            $gateway->cabutMilik($user);
        }

        return back()->with('status', $blokir ? "{$user->nama} diblokir." : "Blokir {$user->nama} dibuka.");
    }

    public function ekspor(Request $request): StreamedResponse
    {
        Audit::catat('ekspor.anggota', null, $request->only('cari', 'peran', 'minat', 'kota', 'status'));
        $baris = $this->query($request)->with('minat')->lazy(500)->map(fn (User $u) => [
            $u->nama, $u->email, $u->wa, $u->instagram,
            $u->kode_wilayah ? Wilayah::nama(substr($u->kode_wilayah, 0, 2)) : null,
            $u->kode_wilayah ? Wilayah::nama(substr($u->kode_wilayah, 0, 5)) : null,
            strlen((string) $u->kode_wilayah) === 8 ? Wilayah::nama($u->kode_wilayah) : null,
            $u->kode_wilayah ? null : $u->domisili, $u->rentang_usia, $u->profesi, $u->peranLabel(),
            $u->minat->map(fn ($m) => Minat::semua()[$m->kategori]['singkat'].':'.$m->level.($m->prioritas ? '*' : ''))->implode(', '),
            implode(', ', $u->tools ?? []), $u->format_meetup, implode(', ', $u->hari ?? []), implode(', ', $u->waktu ?? []),
            $u->bersedia_pemateri, $u->topik_pemateri, $u->bersedia_pengurus, $u->harapan, $u->profil_lengkap_at?->format('Y-m-d'),
        ]);

        return Csv::unduh('anggota-'.now()->format('Ymd').'.csv', [
            'Nama', 'Email', 'WhatsApp', 'Instagram', 'Provinsi', 'Kabupaten/Kota', 'Kecamatan', 'Domisili (survei lama)', 'Usia', 'Profesi', 'Peran', 'Minat (*prioritas)', 'Tools',
            'Format', 'Hari', 'Waktu', 'Pemateri', 'Topik pemateri', 'Pengurus', 'Harapan', 'Bergabung',
        ], $baris);
    }

    public function query(Request $request)
    {
        $cari = trim((string) $request->query('cari'));

        return User::query()
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $w->where('nama', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%");
                $angka = preg_replace('/\D/', '', $cari);
                if (strlen($angka) >= 4) {
                    $w->orWhere('wa', 'like', '%'.ltrim($angka, '0').'%');
                }
            }))
            ->when(in_array($request->query('peran'), User::PERAN, true), fn ($q) => $q->where('peran', $request->query('peran')))
            ->when(in_array($request->query('minat'), Minat::slug(), true), fn ($q) => $q->whereHas('minat', fn ($m) => $m->where('kategori', $request->query('minat'))))
            ->when(preg_match('/^\d{2}\.\d{2}$/', (string) $request->query('kota')), fn ($q) => $q->where(fn ($w) => $w
                ->where('kode_wilayah', $request->query('kota'))->orWhere('kode_wilayah', 'like', $request->query('kota').'.%')))
            ->when($request->query('status') === 'belum-lengkap', fn ($q) => $q->whereNull('profil_lengkap_at')->whereNull('diimpor_at'))
            ->when($request->query('status') === 'impor', fn ($q) => $q->whereNotNull('diimpor_at')->whereNull('profil_lengkap_at'))
            ->when($request->query('status') === 'diblokir', fn ($q) => $q->whereNotNull('diblokir_at'))
            ->orderByDesc('created_at');
    }
}
