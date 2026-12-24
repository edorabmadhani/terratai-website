<?php

namespace App\Console\Commands;

use App\Models\MinatAnggota;
use App\Models\User;
use App\Support\Audit;
use App\Support\Domisili;
use App\Support\Minat;
use App\Support\Statistik;
use App\Support\Survei;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Impor jawaban Google Form survei (CSV ekspor Google Sheets, header asli) menjadi akun yang disiapkan.
 * Akun TIDAK langsung aktif: profil terisi tetapi belum dikonfirmasi. Saat login Google pertama,
 * pemilik melihat form terisi, mengecek, mencentang persetujuan privasi, lalu menyimpan.
 * Aman diulang: akun yang sudah dikonfirmasi pemiliknya tidak pernah ditimpa.
 */
class ImporSurvei extends Command
{
    protected $signature = 'anggota:impor-survei {berkas : CSV jawaban Google Form} {--uji : Tampilkan ringkasan tanpa menyimpan}';

    protected $description = 'Impor jawaban Google Form survei minat menjadi akun yang disiapkan (perlu konfirmasi pemilik)';

    private const LEVEL = ['Pemula' => 'pemula', 'Menengah' => 'menengah', 'Lanjut' => 'lanjut'];

    private const FORMAT = ['Offline (tatap muka)' => 'offline', 'Online (Zoom/Meet)' => 'online', 'Dua-duanya oke' => 'keduanya'];

    private const KESEDIAAN = ['Ya, bersedia' => 'ya', 'Mungkin, kalau topiknya pas' => 'mungkin', 'Mungkin, kalau tugasnya cocok' => 'mungkin', 'Belum dulu' => 'belum'];

    public function handle(): int
    {
        $berkas = (string) $this->argument('berkas');
        if (! is_readable($berkas)) {
            $this->error("Berkas tidak bisa dibaca: {$berkas}");

            return self::FAILURE;
        }
        $baris = $this->bacaCsv($berkas);
        if ($baris === []) {
            $this->error('Berkas kosong atau format tidak dikenali.');

            return self::FAILURE;
        }

        // Satu email = satu orang: pakai jawaban TERAKHIR
        $perEmail = [];
        foreach ($baris as $b) {
            $email = strtolower(trim((string) ($b['Email Address'] ?? '')));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->warn('Dilewati: email kosong/tidak valid pada salah satu baris.');

                continue;
            }
            $waktu = $this->waktu($b['Timestamp'] ?? null);
            if (! isset($perEmail[$email]) || $waktu->gte($perEmail[$email]['_waktu'])) {
                $perEmail[$email] = $b + ['_waktu' => $waktu];
            }
        }

        $hasil = ['baru' => 0, 'diperbarui' => 0, 'dilewati' => 0];
        DB::transaction(function () use ($perEmail, &$hasil) {
            foreach ($perEmail as $email => $b) {
                $user = User::where('email', $email)->first();
                if ($user?->profilLengkap()) {
                    $hasil['dilewati']++; // sudah dikonfirmasi pemiliknya: jangan ditimpa

                    continue;
                }
                $hasil[$user ? 'diperbarui' : 'baru']++;
                if ($this->option('uji')) {
                    continue;
                }
                $this->simpan($user, $email, $b);
            }
        });

        $this->table(['Baris CSV', 'Orang unik', 'Akun baru', 'Diperbarui', 'Dilewati (sudah konfirmasi)'], [[count($baris), count($perEmail), $hasil['baru'], $hasil['diperbarui'], $hasil['dilewati']]]);
        if ($this->option('uji')) {
            $this->comment('Mode uji: tidak ada yang disimpan.');

            return self::SUCCESS;
        }
        Statistik::lupakanCache();
        Audit::catat('anggota.impor_survei', null, $hasil + ['orang' => count($perEmail)]);
        $this->info('Selesai. Akun menunggu konfirmasi pemilik saat login Google pertama.');

        return self::SUCCESS;
    }

    /** @param array<string, string> $b */
    private function simpan(?User $user, string $email, array $b): void
    {
        $nama = trim((string) ($b['Nama lengkap'] ?? '')) ?: strstr($email, '@', true);
        $user ??= new User(['email' => $email, 'username' => User::buatUsername($nama)]);
        $wa = Survei::normalWa((string) ($b['Nomor WhatsApp'] ?? ''));
        $ig = Survei::normalInstagram($b['Username / link Instagram'] ?? null);
        $domisili = trim((string) ($b['Domisili'] ?? ''));
        $profesi = trim((string) ($b['Profesi / kesibukan utama'] ?? ''));
        $usia = trim((string) ($b['Usia'] ?? ''));

        $user->fill([
            'nama' => mb_substr($nama, 0, 100),
            'nama_sertifikat' => $user->nama_sertifikat ?: mb_substr($nama, 0, 120),
            'wa' => preg_match('/^628[0-9]{7,12}$/', $wa) ? $wa : null,
            'instagram' => $ig && preg_match('/^[a-z0-9._]{1,30}$/', $ig) ? $ig : null,
            'domisili' => in_array($domisili, Domisili::pilihan(), true) ? $domisili : Domisili::LAINNYA,
            'kode_wilayah' => Domisili::KODE_LAMA[$domisili] ?? null, // kecamatan dipilih pemilik saat konfirmasi
            'rentang_usia' => in_array($usia, Survei::USIA, true) ? $usia : null,
            'profesi' => in_array($profesi, Survei::PROFESI, true) ? $profesi : 'Lainnya',
            'tools' => array_values(array_intersect($this->pisah($b['Tools AI yang sudah pernah kamu pakai'] ?? ''), Survei::TOOLS)),
            'topik_lain' => $this->teks($b['Ada topik AI lain yang ingin kamu pelajari?'] ?? null, 300),
            'harapan' => $this->teks($b['Apa yang kamu harapkan dengan bergabung di komunitas ini?'] ?? null, 500),
            'format_meetup' => self::FORMAT[trim((string) ($b['Format meetup yang kamu suka'] ?? ''))] ?? null,
            'hari' => array_values(array_intersect($this->pisah($b['Hari yang paling memungkinkan'] ?? ''), Survei::HARI)),
            'waktu' => array_values(array_intersect($this->pisah($b['Waktu yang paling memungkinkan'] ?? ''), Survei::WAKTU)),
            'bersedia_pemateri' => self::KESEDIAAN[trim((string) ($b['Bersedia jadi pemateri atau mentor di komunitas?'] ?? ''))] ?? null,
            'topik_pemateri' => $this->teks($b['Kalau bersedia, topik apa yang bisa kamu bawakan?'] ?? null, 160),
            'bersedia_pengurus' => self::KESEDIAAN[trim((string) ($b['Bersedia jadi pengurus komunitas?'] ?? ''))] ?? null,
            // Responden sudah tergabung di komunitas → tampil di direktori (nama, profesi, domisili, minat).
            // Anak di bawah 18 dan usia tak diketahui tidak tampil. Pemilik bisa menyembunyikannya kapan saja.
            'tampil_di_direktori' => in_array($usia, Survei::USIA, true) && $usia !== Survei::DI_BAWAH_18,
            'tampil_instagram' => false,
        ]);
        $user->forceFill(['diimpor_at' => $b['_waktu']])->save();

        // Minat per kategori: header "Seberapa tertarik … [N. Label]"
        $prioritas = array_map(fn ($p) => preg_replace('/^\d+\.\s*/', '', $p), preg_split('/,\s*(?=\d+\.\s)/', (string) ($b['Dari semua kategori, mana 3 yang PALING ingin kamu ikuti?'] ?? '')) ?: []);
        $slugDariLabel = array_combine(array_column(Minat::semua(), 'label'), Minat::slug());
        $user->minat()->delete();
        foreach ($b as $kolom => $nilai) {
            if (! preg_match('/\[\d+\.\s*(.+)\]$/', (string) $kolom, $m) || ! isset(self::LEVEL[trim((string) $nilai)])) {
                continue;
            }
            $slug = $slugDariLabel[trim($m[1])] ?? null;
            if ($slug) {
                MinatAnggota::create(['user_id' => $user->id, 'kategori' => $slug, 'level' => self::LEVEL[trim((string) $nilai)], 'prioritas' => in_array(trim($m[1]), $prioritas, true)]);
            }
        }
    }

    /** @return list<array<string, string>> baris dengan kunci = judul kolom */
    private function bacaCsv(string $berkas): array
    {
        $f = fopen($berkas, 'r');
        $kepala = fgetcsv($f, escape: '');
        if (! $kepala) {
            return [];
        }
        $kepala = array_map(fn ($k) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $k)), $kepala);
        $baris = [];
        while (($r = fgetcsv($f, escape: '')) !== false) {
            if (count(array_filter($r, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $baris[] = array_combine($kepala, array_pad(array_slice($r, 0, count($kepala)), count($kepala), ''));
        }
        fclose($f);

        return $baris;
    }

    /** @return list<string> */
    private function pisah(?string $nilai): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $nilai))));
    }

    private function teks(?string $nilai, int $maks): ?string
    {
        $nilai = trim((string) $nilai);

        return $nilai === '' ? null : mb_substr($nilai, 0, $maks);
    }

    private function waktu(?string $nilai): Carbon
    {
        try {
            return Carbon::parse((string) $nilai, 'Asia/Jakarta');
        } catch (\Throwable) {
            return now();
        }
    }
}
