<?php

namespace App\Services;

use App\Models\BerkasKiriman;
use App\Models\JuriLomba;
use App\Models\KirimanLomba;
use App\Models\Lomba;
use App\Models\NilaiJuri;
use App\Models\PendaftaranAcara;
use App\Models\User;
use App\Models\Voting;
use App\Notifications\Pemberitahuan;
use App\Support\Audit;
use App\Support\Slug;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Aturan bisnis lomba: siapa boleh mengirim, kapan kiriman lengkap, nomor anonim, nilai juri, finalis, pengumuman. */
class LayananLomba
{
    public const MIN_FILOSOFI = 50;

    public function __construct(private LayananPendaftaran $pendaftaran, private PemrosesFoto $foto) {}

    public function bolehKirim(Lomba $lomba, User $user): bool
    {
        return $this->alasanTidakBoleh($lomba, $user) === null;
    }

    /** null = boleh; selain itu pesan untuk peserta. */
    public function alasanTidakBoleh(Lomba $lomba, User $user): ?string
    {
        return match (true) {
            ! $lomba->dibukaUntukKirim() && ! $this->batasKhususBerjalan($lomba, $user) => 'Pengumpulan karya sudah ditutup.',
            (bool) $user->diblokir_at => 'Akunmu dinonaktifkan pengurus.',
            ! $user->profilLengkap() => 'Lengkapi profil dulu sebelum mengirim karya.',
            JuriLomba::untuk($user, $lomba) !== null => 'Kamu terdaftar sebagai juri lomba ini, jadi tidak bisa mengirim karya.',
            default => null,
        };
    }

    /** Panitia memberi $user perpanjangan waktu unggah yang belum lewat (kolom kiriman_lomba.batas_khusus_at). */
    public function batasKhususBerjalan(Lomba $lomba, User $user): bool
    {
        return (bool) KirimanLomba::where('lomba_id', $lomba->id)->where('user_id', $user->id)->first()?->dalamBatasKhusus();
    }

    /** Lempar ValidationException (kunci $kunci) bila $user tidak boleh mengirim/mengubah kiriman. */
    public function pastikanBolehKirim(Lomba $lomba, User $user, string $kunci = 'berkas'): void
    {
        if ($alasan = $this->alasanTidakBoleh($lomba, $user)) {
            throw ValidationException::withMessages([$kunci => $alasan]);
        }
    }

    /** Kiriman milik $user (dibuat bila belum ada). Kiriman baru = otomatis terdaftar di acara lomba (sertifikat partisipasi). */
    public function kirimanUntuk(Lomba $lomba, User $user): KirimanLomba
    {
        $kiriman = KirimanLomba::firstOrCreate(['lomba_id' => $lomba->id, 'user_id' => $user->id]);
        // Dicek setiap kali (bukan hanya kiriman baru): bila pendaftaran sempat gagal, unggahan berikutnya mencoba lagi
        $terdaftar = PendaftaranAcara::where('acara_id', $lomba->acara_id)->where('user_id', $user->id)->where('status', PendaftaranAcara::TERDAFTAR)->exists();
        if (! $terdaftar) {
            $this->pendaftaran->daftarkanOlehSistem($lomba->acara, $user, $kiriman->dalamBatasKhusus());
        }

        return $kiriman;
    }

    /** @return list<string> kekurangan agar kiriman lengkap (kosong = lengkap). */
    public function kekurangan(KirimanLomba $kiriman): array
    {
        $berkas = $kiriman->berkas()->get();
        $ada = fn (string $jenis) => $berkas->contains(fn (BerkasKiriman $b) => $b->jenis === $jenis);
        $kurang = [];
        if (! $berkas->contains(fn (BerkasKiriman $b) => $b->jenis === 'logo' && $b->raster())) {
            $kurang[] = 'Logo PNG/JPG belum ada';
        }
        if (! $ada('guideline')) {
            $kurang[] = 'Brand guideline belum ada';
        }
        if (! $ada('screenshot')) {
            $kurang[] = 'Screenshot workspace belum ada';
        }
        if (mb_strlen(trim((string) $kiriman->filosofi)) < self::MIN_FILOSOFI) {
            $kurang[] = 'Filosofi logo minimal '.self::MIN_FILOSOFI.' karakter';
        }

        return $kurang;
    }

    /** Isi/kosongkan lengkap_at. Tanda terima email hanya sekali (tanda_terima_at). */
    public function perbaruiStatus(KirimanLomba $kiriman): void
    {
        $lengkap = $this->kekurangan($kiriman) === [];
        if ($lengkap === ($kiriman->lengkap_at !== null)) {
            return;
        }
        $kiriman->forceFill(['lengkap_at' => $lengkap ? now() : null])->save();

        if ($lengkap && $kiriman->tanda_terima_at === null) {
            $kiriman->forceFill(['tanda_terima_at' => now()])->save();
            $kiriman->user->notify(new Pemberitahuan(
                'Karya sayembara logo kamu sudah lengkap',
                [
                    'Kiriman karyamu untuk '.$kiriman->lomba->judul.' sudah lengkap dan tersimpan.',
                    'Kamu masih bisa mengganti berkas atau filosofi sampai '.($kiriman->batas_khusus_at ?? $kiriman->lomba->tenggat_at)->timezone('Asia/Jakarta')->translatedFormat('j F Y, H.i').' WIB.',
                    'Karyamu hanya bisa dilihat kamu, dewan juri, dan panitia. Penilaian juri dilakukan tanpa nama.',
                ],
                route('lomba.kiriman', $kiriman->lomba),
                'Lihat kiriman',
            ));
        }
    }

    /**
     * Nomor anonim acak untuk kiriman lengkap, hanya setelah tenggat (isi kiriman sudah tidak berubah).
     * Idempoten: nomor yang sudah ada tidak diubah; kiriman tanpa nomor melanjutkan dari nomor tertinggi.
     */
    public function beriNomor(Lomba $lomba): void
    {
        if ($lomba->dibukaUntukKirim()) {
            return;
        }
        DB::transaction(function () use ($lomba) {
            $tanpaNomor = $lomba->kiriman()->siapDinilai()->whereNull('nomor')->pluck('id')->shuffle();
            $berikut = (int) $lomba->kiriman()->max('nomor');
            foreach ($tanpaNomor as $id) {
                KirimanLomba::whereKey($id)->update(['nomor' => ++$berikut]);
            }
        });
    }

    /** Kiriman lengkap ber-nomor yang dinilai juri, urut nomor. */
    public function kirimanDinilai(Lomba $lomba)
    {
        $this->beriNomor($lomba);

        return $lomba->kiriman()->siapDinilai()->whereNotNull('nomor')->orderBy('nomor');
    }

    /** @param array<string, int> $skor sudah divalidasi terhadap kriteria */
    public function simpanNilai(Lomba $lomba, JuriLomba $juri, KirimanLomba $kiriman, array $skor, ?string $catatan): NilaiJuri
    {
        if ($lomba->kurasi_dikunci_at !== null) {
            throw ValidationException::withMessages(['skor' => 'Kurasi sudah dikunci panitia; nilai tidak bisa diubah lagi.']);
        }
        if (empty($lomba->kriteria)) {
            throw ValidationException::withMessages(['skor' => 'Format penilaian belum diatur panitia.']);
        }
        $bersih = [];
        foreach ($lomba->kriteria as $k) {
            $bersih[$k['kode']] = (int) $skor[$k['kode']];
        }

        return NilaiJuri::updateOrCreate(
            ['kiriman_id' => $kiriman->id, 'juri_id' => $juri->id],
            ['skor' => $bersih, 'catatan' => filled($catatan) ? trim($catatan) : null],
        );
    }

    /**
     * Rekap untuk panitia: per kiriman lengkap, nilai tiap juri (0–100) dan rata-ratanya.
     * Nilai satu juri = Σ(skor/maks × bobot) / Σbobot × 100. Urut rata-rata menurun (yang belum dinilai di bawah).
     *
     * @return Collection<int, array{kiriman: KirimanLomba, nilai: array<int, float>, rata: ?float, jumlah_juri: int}>
     */
    public function rekap(Lomba $lomba): Collection
    {
        $kriteria = collect($lomba->kriteria ?? []);
        $totalBobot = max(1, (int) $kriteria->sum('bobot'));
        // Aturan seri (keputusan pengurus 12 Des 2026): nilai total sama diputus rata-rata kriteria pertama
        // (Filosofi), lalu kedua (Estetika). Masih sama = "seri", diputuskan musyawarah juri.
        $pemutus = $kriteria->take(2)->values();

        $baris = $lomba->kiriman()->siapDinilai()->with(['user', 'nilai', 'berkas'])->get()
            ->map(function (KirimanLomba $k) use ($kriteria, $totalBobot, $pemutus) {
                $nilai = $k->nilai->mapWithKeys(fn (NilaiJuri $n) => [$n->juri_id => $kriteria->sum(
                    fn ($kr) => ($n->skor[$kr['kode']] ?? 0) / max(1, $kr['maks']) * $kr['bobot']
                ) / $totalBobot * 100])->all();

                return [
                    'kiriman' => $k,
                    'nilai' => $nilai,
                    'rata' => $nilai ? round(array_sum($nilai) / count($nilai), 1) : null,
                    'jumlah_juri' => count($nilai),
                    'pemutus' => $pemutus->map(fn ($kr) => $k->nilai->isEmpty() ? -1.0
                        : round($k->nilai->avg(fn (NilaiJuri $n) => ($n->skor[$kr['kode']] ?? 0) / max(1, $kr['maks'])), 4))->all(),
                ];
            });

        $kunci = fn ($b) => [$b['rata'] ?? -1.0, ...$b['pemutus']];
        $urut = $baris->sort(fn ($x, $y) => $kunci($y) <=> $kunci($x))->values();
        $jumlahKunci = $urut->countBy(fn ($b) => json_encode($kunci($b)));

        return $urut->map(fn ($b) => $b + ['seri' => $b['rata'] !== null && $jumlahKunci[json_encode($kunci($b))] > 1]);
    }

    /** Teks textarea "Nama | bobot | maks | fokus" (satu baris per kriteria) jadi array kriteria. Bobot wajib berjumlah 100. */
    public function aturKriteria(Lomba $lomba, string $teks): void
    {
        if (NilaiJuri::whereIn('kiriman_id', $lomba->kiriman()->select('id'))->exists()) {
            throw ValidationException::withMessages(['kriteria' => 'Sudah ada nilai juri; rubrik tidak bisa diubah lagi.']);
        }
        $kriteria = [];
        foreach (preg_split('/\R/', trim($teks)) as $i => $baris) {
            if (trim($baris) === '') {
                continue;
            }
            $kolom = array_map('trim', explode('|', $baris, 4));
            $kode = Str::slug($kolom[0] ?? '');
            if ($kode === '' || ! ctype_digit($kolom[1] ?? '') || ! ctype_digit($kolom[2] ?? '') || (int) $kolom[2] < 2 || (int) $kolom[2] > 100) {
                throw ValidationException::withMessages(['kriteria' => 'Baris '.($i + 1).' tidak sesuai format "Nama | bobot | skor maks | fokus".']);
            }
            $kriteria[] = ['kode' => $kode, 'nama' => $kolom[0], 'bobot' => (int) $kolom[1], 'maks' => (int) $kolom[2], 'fokus' => $kolom[3] ?? ''];
        }
        if (array_sum(array_column($kriteria, 'bobot')) !== 100 || count(array_unique(array_column($kriteria, 'kode'))) !== count($kriteria)) {
            throw ValidationException::withMessages(['kriteria' => 'Jumlah bobot harus 100 dan nama kriteria tidak boleh kembar.']);
        }
        $lomba->forceFill(['kriteria' => $kriteria])->save();
        Audit::catat('lomba.kriteria', $lomba, ['kriteria' => array_column($kriteria, 'nama')]);
    }

    public function tambahJuri(Lomba $lomba, string $email): JuriLomba
    {
        $email = mb_strtolower(trim($email));
        $peserta = User::where('email', $email)->first();
        if ($peserta && $lomba->kiriman()->where('user_id', $peserta->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'Email ini punya kiriman karya; peserta tidak bisa menjadi juri.']);
        }
        $juri = JuriLomba::firstOrCreate(['lomba_id' => $lomba->id, 'email' => $email]);
        Audit::catat('lomba.juri-tambah', $lomba, ['email' => $email]);

        return $juri;
    }

    /** @param list<int> $idKiriman */
    public function aturFinalis(Lomba $lomba, array $idKiriman): void
    {
        if ($idKiriman !== [] && ! $this->penilaianSelesai($lomba)) {
            throw ValidationException::withMessages(['kiriman' => 'Finalis baru bisa ditetapkan setelah semua juri menilai semua karya.']);
        }
        DB::transaction(function () use ($lomba, $idKiriman) {
            $lomba->kiriman()->whereNotIn('id', $idKiriman)->update(['finalis_at' => null, 'juara' => null]);
            $lomba->kiriman()->whereIn('id', $idKiriman)->whereNotNull('lengkap_at')->whereNull('finalis_at')->update(['finalis_at' => now()]);
        });
        Audit::catat('lomba.finalis', $lomba, ['kiriman' => array_values($idKiriman)]);
    }

    /** Draf voting di portal (anonim: "Karya A/B/C", urutan acak) dengan gambar logo finalis. */
    public function buatVoting(Lomba $lomba, User $oleh): Voting
    {
        if ($lomba->voting_id && Voting::whereKey($lomba->voting_id)->exists()) {
            throw ValidationException::withMessages(['voting' => 'Voting finalis sudah dibuat. Ubah lewat menu Voting.']);
        }
        $finalis = $lomba->kiriman()->whereNotNull('finalis_at')->get()->shuffle()->values();
        if ($finalis->count() < 2) {
            throw ValidationException::withMessages(['voting' => 'Tetapkan minimal 2 finalis dulu.']);
        }
        $voting = DB::transaction(function () use ($lomba, $oleh, $finalis) {
            $voting = new Voting([
                'judul' => 'Voting Finalis '.$lomba->judul,
                'deskripsi' => 'Pilih satu logo terbaik dari finalis hasil kurasi dewan juri. Nama pembuat dirahasiakan sampai pengumuman.',
                'jenis' => 'satu',
                'rahasia' => true,
                'tampil_hasil' => 'setelah_selesai',
                'selesai_at' => now()->addDays(2),
            ]);
            $voting->forceFill(['slug' => Slug::unik(Voting::class, 'voting-finalis-'.$lomba->slug), 'status' => Voting::DRAF, 'dibuat_oleh' => $oleh->id])->save();
            foreach ($finalis as $i => $k) {
                // Salinan sendiri per opsi: menghapus/mengganti gambar voting tidak merusak gambar pengumuman
                $voting->opsi()->create(['label' => 'Karya '.chr(65 + $i), 'gambar' => $this->salinLogoPublik($k), 'urutan' => $i]);
            }
            $lomba->forceFill(['voting_id' => $voting->id])->save();

            return $voting;
        });
        Audit::catat('lomba.voting', $lomba, ['voting_id' => $voting->id]);

        return $voting;
    }

    /** @param array<int|string, int|string|null> $juara [kiriman_id => 1|2|3|kosong] */
    public function aturJuara(Lomba $lomba, array $juara): void
    {
        $juara = array_filter(array_map(fn ($v) => $v === null || $v === '' ? null : (int) $v, $juara), fn ($v) => $v !== null);
        $finalis = $lomba->kiriman()->whereNotNull('finalis_at')->pluck('id')->all();
        foreach ($juara as $id => $peringkat) {
            if (! in_array((int) $id, $finalis, true) || $peringkat < 1 || $peringkat > 3) {
                throw ValidationException::withMessages(['juara' => 'Juara hanya untuk finalis, dengan peringkat 1–3.']);
            }
        }
        if (count($juara) !== count(array_unique($juara))) {
            throw ValidationException::withMessages(['juara' => 'Satu peringkat hanya untuk satu karya.']);
        }
        DB::transaction(function () use ($lomba, $juara) {
            $lomba->kiriman()->update(['juara' => null]);
            foreach ($juara as $id => $peringkat) {
                KirimanLomba::whereKey($id)->update(['juara' => $peringkat]);
            }
        });
        Audit::catat('lomba.juara', $lomba, ['juara' => $juara]);
    }

    /** Umumkan (atau tarik kembali) pemenang di halaman publik lomba. */
    public function umumkan(Lomba $lomba): bool
    {
        if ($lomba->diumumkan()) {
            $lomba->forceFill(['pengumuman_at' => null])->save();
            Audit::catat('lomba.tarik-pengumuman', $lomba);

            return false;
        }
        $juara = $lomba->kiriman()->whereNotNull('juara')->get();
        if (! $juara->contains(fn ($k) => $k->juara === 1)) {
            throw ValidationException::withMessages(['juara' => 'Tetapkan Juara 1 dulu sebelum mengumumkan.']);
        }
        foreach ($juara as $k) {
            $this->pastikanGambarPublik($k);
        }
        $lomba->forceFill(['pengumuman_at' => now()])->save();
        Audit::catat('lomba.umumkan', $lomba);

        return true;
    }

    /** Gambar publik untuk pengumuman; dibuat ulang bila berkasnya hilang. */
    private function pastikanGambarPublik(KirimanLomba $kiriman): void
    {
        if ($kiriman->gambar_publik && is_file(public_path(ltrim($kiriman->gambar_publik, '/')))) {
            return;
        }
        $kiriman->forceFill(['gambar_publik' => $this->salinLogoPublik($kiriman)])->save();
    }

    /** Salin pratinjau logo raster pertama ke folder publik (lewat PemrosesFoto). @return string path publik */
    private function salinLogoPublik(KirimanLomba $kiriman): string
    {
        $logo = $kiriman->berkas()->where('jenis', 'logo')->get()->first(fn (BerkasKiriman $b) => $b->raster() && $b->pratinjau);
        if (! $logo) {
            throw ValidationException::withMessages(['voting' => $kiriman->kode().' tidak punya logo PNG/JPG.']);
        }
        $path = Storage::disk('local')->path($logo->pratinjau);

        return $this->foto->simpan(new UploadedFile($path, 'logo.webp', 'image/webp', null, true), 1000, transparan: true);
    }

    /** Semua juri sudah menilai semua kiriman lengkap (syarat nilai & peringkat tampil; keputusan pengurus 12 Des). */
    public function penilaianSelesai(Lomba $lomba): bool
    {
        [$sudah, $perlu] = $this->progresPenilaian($lomba);

        return $perlu > 0 && $sudah >= $perlu;
    }

    /** @return array{0: int, 1: int} [nilai yang sudah masuk, nilai yang dibutuhkan] */
    public function progresPenilaian(Lomba $lomba): array
    {
        $idKiriman = $lomba->kiriman()->siapDinilai()->pluck('id');
        $idJuri = $lomba->juri()->pluck('id');

        return [
            NilaiJuri::whereIn('kiriman_id', $idKiriman)->whereIn('juri_id', $idJuri)->count(),
            $idKiriman->count() * $idJuri->count(),
        ];
    }
}
