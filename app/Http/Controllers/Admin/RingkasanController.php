<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MinatAnggota;
use App\Models\User;
use App\Support\Minat;
use App\Support\Survei;
use Illuminate\View\View;

/** Pengganti rekap spreadsheet survei: dasar memilih tema meetup. */
class RingkasanController extends Controller
{
    public function __invoke(): View
    {
        $aktif = User::query()->bersurvei();
        $idAktif = (clone $aktif)->select('id');
        $total = (clone $aktif)->count();

        // kategori => [pemula, menengah, lanjut, prioritas]
        $baris = MinatAnggota::whereIn('user_id', $idAktif)->selectRaw('kategori, level, prioritas, count(*) as n')->groupBy('kategori', 'level', 'prioritas')->get();
        $minat = [];
        foreach (Minat::slug() as $slug) {
            $minat[$slug] = ['pemula' => 0, 'menengah' => 0, 'lanjut' => 0, 'prioritas' => 0];
        }
        foreach ($baris as $b) {
            $minat[$b->kategori][$b->level] += $b->n;
            $minat[$b->kategori]['prioritas'] += $b->prioritas ? $b->n : 0;
        }
        // Urut menurut prioritas (3 pilihan utama tiap orang): jumlah "peminat" kurang membedakan karena survei lama
        // meminta level untuk SEMUA kategori, sehingga banyak yang memilih "Pemula" di semuanya.
        uasort($minat, fn ($a, $b) => [$b['prioritas'], $b['pemula'] + $b['menengah'] + $b['lanjut']] <=> [$a['prioritas'], $a['pemula'] + $a['menengah'] + $a['lanjut']]);

        $pengguna = (clone $aktif)->get(['id', 'nama', 'email', 'wa', 'domisili', 'kode_wilayah', 'format_meetup', 'hari', 'waktu', 'tools', 'bersedia_pemateri', 'topik_pemateri', 'bersedia_pengurus', 'profesi', 'rentang_usia']);
        $hitung = fn (string $kolom, array $pilihan) => collect($pilihan)->mapWithKeys(fn ($p) => [$p => $pengguna->filter(fn ($u) => in_array($p, $u->{$kolom} ?? [], true))->count()])->sortDesc()->all();

        return view('admin.ringkasan', [
            'total' => $total,
            'belumKonfirmasi' => User::query()->bersurvei()->whereNull('profil_lengkap_at')->count(),
            'minat' => $minat,
            'hari' => $hitung('hari', Survei::HARI),
            'waktu' => $hitung('waktu', Survei::WAKTU),
            'tools' => $hitung('tools', Survei::TOOLS),
            'format' => collect(Survei::FORMAT)->map(fn ($label, $k) => $pengguna->where('format_meetup', $k)->count())->all(),
            'profesi' => $pengguna->countBy('profesi')->sortDesc()->all(),
            'domisili' => $pengguna->countBy(fn ($u) => $u->wilayahPublik() ?: 'Belum diisi')->sortDesc()->all(),
            'pemateri' => $pengguna->whereIn('bersedia_pemateri', ['ya', 'mungkin'])->sortBy(fn ($u) => $u->bersedia_pemateri === 'ya' ? 0 : 1)->values(),
            'pengurus' => $pengguna->whereIn('bersedia_pengurus', ['ya', 'mungkin'])->sortBy(fn ($u) => $u->bersedia_pengurus === 'ya' ? 0 : 1)->values(),
        ]);
    }
}
