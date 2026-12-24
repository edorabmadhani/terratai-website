<?php

namespace App\Http\Controllers\Saya;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProfilRequest;
use App\Models\Artikel;
use App\Models\Komentar;
use App\Models\MinatAnggota;
use App\Models\Pembayaran;
use App\Models\PendaftaranAcara;
use App\Models\User;
use App\Models\VotingPemilih;
use App\Models\VotingSuara;
use App\Services\GatewayPwtAi;
use App\Services\LayananPendaftaran;
use App\Services\LayananSambutan;
use App\Services\PemrosesFoto;
use App\Support\Audit;
use App\Support\Statistik;
use App\Support\Survei;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Survei profil (pengganti Google Form), ubah profil, dan hapus akun. */
class ProfilController extends Controller
{
    public function awal(Request $request): View|RedirectResponse
    {
        if ($request->user()->profilLengkap()) {
            return redirect()->route('saya.profil');
        }

        return $this->form($request->user(), true);
    }

    public function simpanAwal(ProfilRequest $request): RedirectResponse
    {
        $this->simpan($request->user(), $request->validated(), true);
        app(LayananSambutan::class)->kirim($request->user());

        return redirect()->intended(route('saya.dasbor'))->with('status', 'Selamat datang! Profilmu sudah lengkap. Tautan grup WhatsApp komunitas ada di dasbor ini.');
    }

    public function edit(Request $request): View
    {
        return $this->form($request->user(), false);
    }

    public function update(ProfilRequest $request): RedirectResponse
    {
        $this->simpan($request->user(), $request->validated(), false);

        return redirect()->route('saya.profil')->with('status', 'Profil tersimpan.');
    }

    /** Satu klik "Tampilkan profil saya" (persetujuan eksplisit dari pemilik akun). Anak di bawah 18 tidak bisa. */
    public function tampilkanDiDirektori(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->diBawah18()) {
            return back()->withErrors(['direktori' => 'Profil anggota di bawah 18 tahun tidak ditampilkan di direktori publik.']);
        }
        $user->forceFill(['tampil_di_direktori' => true])->save();
        Statistik::lupakanCache();

        return back()->with('status', 'Profilmu sekarang tampil di direktori anggota. Bisa disembunyikan lagi kapan saja di Profil & privasi.');
    }

    public function hapusForm(): View
    {
        return view('saya.hapus-akun');
    }

    /** Data pribadi dihapus; riwayat kehadiran & pembayaran tetap (tanpa identitas) agar statistik/pembukuan benar. */
    public function hapus(Request $request, PemrosesFoto $foto, LayananPendaftaran $layanan, GatewayPwtAi $gateway): RedirectResponse
    {
        $user = $request->user();
        $request->validate(['konfirmasi' => ['required', Rule::in([$user->email])]], ['konfirmasi.in' => 'Ketik email akunmu persis untuk mengonfirmasi.']);
        if ($user->peran === User::SUPERADMIN && User::where('peran', User::SUPERADMIN)->count() === 1) {
            return back()->withErrors(['konfirmasi' => 'Kamu satu-satunya superadmin. Angkat superadmin lain dulu lewat server.']);
        }

        $uangTertahan = Pembayaran::where('user_id', $user->id)->where(fn ($q) => $q->where('status', Pembayaran::MINTA_REFUND)
            ->orWhere(fn ($l) => $l->where('status', Pembayaran::LUNAS)->whereHas('pendaftaran.acara', fn ($a) => $a->where('mulai_at', '>', now()))))->exists();
        if ($uangTertahan) {
            return back()->withErrors(['konfirmasi' => 'Kamu masih punya pembayaran lunas untuk acara mendatang atau refund yang belum selesai. Batalkan pendaftaran/tunggu refund selesai dulu, agar pengurus masih bisa menghubungimu.']);
        }
        // Lepaskan kursi & daftar tunggu acara mendatang (daftar tunggu berikutnya naik)
        foreach ($user->pendaftaran()->whereIn('status', PendaftaranAcara::AKTIF)->with('acara')->get() as $p) {
            if ($p->acara && ! $p->acara->mulai_at->isPast()) {
                $layanan->batal($p);
            }
        }

        // Cabut kunci PWT AI di luar transaksi (panggilan HTTP); gagal tidak menghalangi hapus akun, pwt-ai:cocokkan menyusul
        $gateway->cabutMilik($user);

        DB::transaction(function () use ($user, $foto) {
            foreach ($user->karya()->get() as $k) {
                $foto->hapus($k->foto);
                $k->delete();
            }
            foreach ($user->artikel()->where('status', '!=', Artikel::TERBIT)->get() as $a) {
                $foto->hapus($a->foto_sampul);
                $a->delete();
            }
            $user->minat()->delete();
            Komentar::where('user_id', $user->id)->delete();
            // Pilihan voting atas namanya dihapus; jumlah suara (anonim) di voting_opsi tetap
            VotingSuara::where('user_id', $user->id)->delete();
            VotingPemilih::where('user_id', $user->id)->delete();
            Audit::catat('anggota.hapus_akun', $user);
            $user->forceFill([
                'google_id' => null, 'email' => "terhapus-{$user->id}@hapus.invalid", 'nama' => 'Anggota terhapus',
                'nama_sertifikat' => null, 'foto_url' => null, 'username' => null, 'wa' => null, 'instagram' => null,
                'domisili' => null, 'kode_wilayah' => null, 'rentang_usia' => null, 'nama_wali' => null, 'profesi' => null, 'bio' => null,
                'tools' => null, 'topik_lain' => null, 'harapan' => null, 'format_meetup' => null, 'hari' => null,
                'waktu' => null, 'bersedia_pemateri' => null, 'topik_pemateri' => null, 'bersedia_pengurus' => null,
                'tampil_di_direktori' => false, 'tampil_instagram' => false, 'peran' => User::ANGGOTA, 'remember_token' => null,
            ])->save();
            $user->delete();
        });
        Statistik::lupakanCache();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda')->with('status', 'Akunmu sudah dihapus. Terima kasih pernah bergabung.');
    }

    private function form(User $user, bool $awal): View
    {
        return view('saya.profil', [
            'user' => $user,
            'awal' => $awal,
            'minatSaya' => $user->minat->pluck('level', 'kategori')->all(),
            'prioritasSaya' => $user->minat->where('prioritas', true)->pluck('kategori')->all(),
        ]);
    }

    private function simpan(User $user, array $data, bool $awal): void
    {
        DB::transaction(function () use ($user, $data, $awal) {
            $diBawah18 = $data['rentang_usia'] === Survei::DI_BAWAH_18;
            $user->fill([
                ...collect($data)->only([
                    'nama', 'nama_sertifikat', 'wa', 'instagram', 'rentang_usia', 'profesi', 'bio', 'topik_lain',
                    'harapan', 'format_meetup', 'hari', 'waktu', 'bersedia_pemateri', 'topik_pemateri', 'bersedia_pengurus', 'tampil_instagram',
                ])->all(),
                'tools' => $data['tools'] ?? [],
                'kode_wilayah' => $data['kecamatan'],
                'nama_wali' => $diBawah18 ? $data['nama_wali'] : null,
                // Anak di bawah 18 tidak pernah tampil di direktori publik
                'tampil_di_direktori' => ! $diBawah18 && $data['tampil_di_direktori'],
            ]);
            // Siaran pengurus ke semua anggota (email acara, tagihan, dan sertifikat tetap dikirim)
            $user->tolak_siaran_at = $data['terima_siaran'] ? null : ($user->tolak_siaran_at ?? now());
            if ($diBawah18 && ! $user->setuju_wali_at) {
                $user->setuju_wali_at = now();
            }
            if ($awal) {
                $user->forceFill(['profil_lengkap_at' => now(), 'setuju_privasi_at' => now(), 'versi_privasi' => Survei::VERSI_PRIVASI]);
            }
            $user->save();

            $user->minat()->delete();
            foreach ($data['minat'] as $kategori => $level) {
                if ($level !== 'tidak') {
                    MinatAnggota::create(['user_id' => $user->id, 'kategori' => $kategori, 'level' => $level, 'prioritas' => in_array($kategori, $data['prioritas'], true)]);
                }
            }
        });
        Statistik::lupakanCache();
    }
}
