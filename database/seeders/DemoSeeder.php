<?php

namespace Database\Seeders;

use App\Models\Acara;
use App\Models\Artikel;
use App\Models\Karya;
use App\Models\MinatAnggota;
use App\Models\PemateriAcara;
use App\Models\PendaftaranAcara;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\User;
use App\Services\LayananPembayaran;
use App\Services\LayananPendaftaran;
use App\Services\LayananSertifikat;
use App\Support\Domisili;
use App\Support\Minat;
use App\Support\Situs;
use App\Support\Statistik;
use App\Support\Survei;
use App\Support\Wilayah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * DATA FIKTIF untuk melihat tampilan: 4 akun peran + 64 anggota, 3 acara mendatang (1 berbayar), 4 acara selesai
 * bersertifikat, tagihan berbagai status, tulisan blog, dan karya. Semua email berakhiran @contoh.test.
 * Masuk tanpa Google: `php artisan masuk:tautan admin@contoh.test`. JANGAN dijalankan di produksi.
 */
class DemoSeeder extends Seeder
{
    public function run(LayananPendaftaran $pendaftaran, LayananPembayaran $pembayaran, LayananSertifikat $sertifikat): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder berisi data fiktif dan tidak boleh dijalankan di produksi.');
        }
        Notification::fake(); // jangan kirim email saat mengisi data contoh

        // ---------- Akun per peran ----------
        $peran = [];
        foreach ([
            [User::SUPERADMIN, 'superadmin@contoh.test', 'Sinta Superadmin'],
            [User::ADMIN, 'admin@contoh.test', 'Agus Admin'],
            [User::PENGURUS, 'pengurus@contoh.test', 'Dimas Saputra'],
            [User::ANGGOTA, 'anggota@contoh.test', 'Rani Anggota'],
        ] as [$p, $email, $nama]) {
            $u = User::factory()->lengkap()->create(['email' => $email, 'nama' => $nama, 'nama_sertifikat' => $nama, 'username' => Str::slug($nama), 'kode_wilayah' => '33.02.27', 'tampil_di_direktori' => true]);
            $u->forceFill(['peran' => $p])->save();
            $this->isiMinat($u, ['otomasi-agent' => 'lanjut', 'coding-aplikasi' => 'menengah', 'konten-medsos' => 'pemula']);
            $peran[$p] = $u;
        }
        $peran[User::PENGURUS]->update(['bio' => 'Suka bikin otomasi n8n untuk UMKM. Pemateri workshop otomasi.', 'instagram' => 'dimas.ngoprek', 'tampil_instagram' => true, 'bersedia_pemateri' => 'ya', 'topik_pemateri' => 'n8n & otomasi WhatsApp']);

        // ---------- 64 anggota ----------
        $bobotDomisili = ['Purwokerto' => 45, 'Banyumas (luar Purwokerto)' => 18, 'Purbalingga' => 12, 'Cilacap' => 10, 'Banjarnegara' => 6, 'Kebumen' => 6, Domisili::LAINNYA => 3];
        $bobotMinat = ['produktivitas' => 9, 'bisnis-umkm' => 8, 'konten-medsos' => 10, 'desain-gambar' => 6, 'video-audio' => 6, 'coding-aplikasi' => 5, 'otomasi-agent' => 9, 'pendidikan' => 5, 'karier-freelance' => 5, 'teknis-riset' => 3, 'etika-hukum' => 3, 'sehari-hari' => 6];
        $anggota = User::factory()->lengkap()->count(64)->create()->each(function (User $u) use ($bobotDomisili, $bobotMinat) {
            $u->update([
                'kode_wilayah' => $this->kecamatanAcak($this->acakBerbobot($bobotDomisili)),
                'tampil_di_direktori' => fake()->boolean(70),
                'tools' => fake()->randomElements(Survei::TOOLS, fake()->numberBetween(1, 4)),
                'hari' => fake()->randomElements(Survei::HARI, fake()->numberBetween(1, 2)),
                'waktu' => fake()->randomElements(Survei::WAKTU, fake()->numberBetween(1, 2)),
                'bersedia_pemateri' => fake()->randomElement(['ya', 'mungkin', 'belum', 'belum', 'belum']),
                'bersedia_pengurus' => fake()->randomElement(['ya', 'mungkin', 'belum', 'belum', 'belum', 'belum']),
                'harapan' => fake()->randomElement(['Belajar AI untuk usaha', 'Cari teman ngoprek', 'Ingin bisa bikin konten lebih cepat', 'Upgrade skill untuk kerja']),
            ]);
            $dipilih = [];
            while (count($dipilih) < fake()->numberBetween(2, 6)) {
                $dipilih[$this->acakBerbobot($bobotMinat)] = fake()->randomElement(array_keys(Minat::LEVEL));
            }
            $this->isiMinat($u, $dipilih);
        });
        // Satu anggota pelajar di bawah 18 (tidak boleh tampil di direktori)
        $anggota->first()->update(['rentang_usia' => Survei::DI_BAWAH_18, 'profesi' => 'Pelajar', 'nama_wali' => 'Orang Tua Contoh', 'setuju_wali_at' => now(), 'tampil_di_direktori' => false]);

        // ---------- Acara mendatang ----------
        $meetup = $this->acara('Meetup #6: AI untuk Konten UMKM', 'Praktik membuat kalender konten sebulan, caption, dan foto produk dengan AI. Cocok untuk pemilik usaha dan admin media sosial.', 'offline', 'konten-medsos', 'pemula', now()->addDays(9)->setTime(13, 0), 0, 40, [['Rina Kartika', 'Kalender konten dengan AI', null], ['Bayu Pratama', 'Foto produk tanpa studio', null]]);
        $workshop = $this->acara('Workshop n8n: Otomasi Pesanan WhatsApp', 'Workshop praktik 3 jam membuat alur otomatis: pesanan masuk, rekap ke spreadsheet, dan balasan otomatis. Bawa laptop.', 'offline', 'otomasi-agent', 'menengah', now()->addDays(16)->setTime(13, 0), 75000, 12, [['Dimas Saputra', 'Membangun alur n8n dari nol', $peran[User::PENGURUS]]], true);
        $kelas = $this->acara('Kelas Online: Prompting Dasar untuk Kerja Kantor', 'Kelas online 90 menit tentang menulis prompt yang jelas untuk email, notulen, dan laporan. Terbuka untuk pemula.', 'online', 'produktivitas', 'pemula', now()->addDays(23)->setTime(19, 0), 0, null, [['Ayu Lestari', 'Prompt untuk pekerjaan sehari-hari', null]]);

        foreach ($anggota->random(18) as $u) {
            $pendaftaran->daftar($meetup, $u);
        }
        foreach ($anggota->random(25) as $u) {
            $pendaftaran->daftar($kelas, $u);
        }
        $pendaftaran->daftar($meetup, $peran[User::ANGGOTA]);
        $pendaftaran->daftar($kelas, $peran[User::ANGGOTA]);

        // Workshop berbayar (kuota 12): lunas, menunggu + bukti, menunggu tanpa bukti, refund, lalu penuh → daftar tunggu
        $calonWorkshop = $anggota->random(14)->values();
        foreach ($calonWorkshop as $i => $u) {
            $p = $pendaftaran->daftar($workshop, $u);
            if ($i < 8 && $p->pembayaran) {
                $pembayaran->tandaiLunas($p->pembayaran, $peran[User::ADMIN]);
            } elseif ($i < 10 && $p->pembayaran) {
                $p->pembayaran->update(['bukti_berkas' => $this->buktiContoh($p->pembayaran->total), 'bukti_diunggah_at' => now()->subHours(3)]);
            }
        }
        $refund = PendaftaranAcara::where('acara_id', $workshop->id)->where('status', PendaftaranAcara::TERDAFTAR)->first();
        $pendaftaran->batal($refund); // lunas & sebelum batas refund → antrean refund, daftar tunggu naik
        $pendaftaran->daftar($workshop, $peran[User::ANGGOTA]);

        // ---------- Acara selesai + presensi + sertifikat ----------
        $selesai = [
            ['Meetup #5: Etika & Hoaks AI', 'Diskusi tentang deepfake, hoaks AI, dan cara mengeceknya bersama warga Banyumas.', 'offline', 'etika-hukum', 'pemula', 12, [['Hendra Wijaya', 'Mengenali konten AI palsu', null]]],
            ['Ngoprek Bareng: Chatbot FAQ Toko', 'Sesi praktik membuat chatbot jawaban pertanyaan pelanggan untuk toko online.', 'offline', 'bisnis-umkm', 'menengah', 33, [['Dimas Saputra', 'Chatbot FAQ sederhana', $peran[User::PENGURUS]]]],
            ['Kelas Online: Desain Poster dengan AI', 'Membuat poster acara dan promosi dengan generator gambar, dari ide sampai siap cetak.', 'online', 'desain-gambar', 'pemula', 47, [['Sari Wulandari', 'Poster cepat dengan AI', null]]],
            ['Meetup #4: Kenalan dengan AI Agent', 'Pengantar AI agent untuk pemula: apa itu, contoh nyata, dan batasannya.', 'hybrid', 'otomasi-agent', 'pemula', 61, [['Fajar Nugroho', 'AI agent untuk pemula', null]]],
        ];
        $acaraSelesai = [];
        foreach ($selesai as [$judul, $ringkasan, $format, $kategori, $level, $hari, $pemateri]) {
            $mulai = now()->subDays($hari)->setTime(13, 0);
            $a = $this->acara($judul, $ringkasan, $format, $kategori, $level, $mulai, 0, 40, $pemateri, true);
            foreach ($anggota->random(fake()->numberBetween(15, 30))->push($peran[User::ANGGOTA]) as $u) {
                PendaftaranAcara::create(['acara_id' => $a->id, 'user_id' => $u->id, 'status' => PendaftaranAcara::TERDAFTAR, 'hadir_at' => $u->is($peran[User::ANGGOTA]) || fake()->boolean(85) ? $mulai : null]);
            }
            $acaraSelesai[] = $a;
        }
        // Program awal; yang punya acara contoh ditandai berjalan
        $this->call(ProgramSeeder::class);
        $idProgram = Program::pluck('id', 'slug');
        Acara::where('judul', 'like', '%Meetup%')->update(['program_id' => $idProgram['terratai-meetup']]);
        Acara::where('judul', 'like', 'Kelas%')->update(['program_id' => $idProgram['terratai-akademi']]);
        Acara::where('judul', 'like', 'Ngoprek%')->orWhere('judul', 'like', 'Workshop%')->update(['program_id' => $idProgram['terratai-ngoprek']]);
        Program::whereIn('slug', ['terratai-meetup', 'terratai-akademi', 'terratai-ngoprek'])->update(['status' => 'berjalan']);

        // Dua acara pertama sudah diterbitkan sertifikatnya; dua lainnya menunggu pengurus
        $sertifikat->terbitkan($acaraSelesai[0]);
        $sertifikat->terbitkan($acaraSelesai[1]);

        // ---------- Blog ----------
        $isiContoh = "Tulisan ini **contoh** untuk melihat tampilan blog komunitas.\n\n## Kenapa topik ini penting\n\nBanyak anggota bertanya hal yang sama di grup. Daripada jawabannya tenggelam, kami rangkum di sini supaya mudah dicari lagi.\n\n## Langkah singkat\n\n1. Tentukan dulu masalah yang mau diselesaikan.\n2. Coba dengan contoh kecil, jangan langsung besar.\n3. Bagikan hasilnya di meetup berikutnya.\n\n## Catatan\n\n- Selalu cek ulang hasil AI sebelum dipakai.\n- Jangan masukkan data pribadi pelanggan ke tools AI publik.\n\nPunya pengalaman lain? Tulis di blog komunitas lewat dasbor anggota.";
        $tulisan = [
            ['5 Prompt untuk Bikin Caption Jualan yang Tidak Kaku', 'Cara menulis prompt caption jualan untuk UMKM supaya hasilnya terdengar seperti pemilik toko, bukan robot. Lengkap dengan contoh.', 'konten-medsos', 3, null],
            ['Rekap Meetup #5: Mengenali Hoaks dan Deepfake AI', 'Rangkuman diskusi Meetup #5 tentang deepfake, hoaks AI, dan langkah praktis mengeceknya sebelum ikut membagikan.', 'etika-hukum', 10, $acaraSelesai[0]],
            ['Mulai Otomasi dengan n8n Tanpa Bisa Coding', 'Panduan pemula memasang n8n dan membuat alur otomatis pertama: dari formulir masuk sampai notifikasi ke WhatsApp.', 'otomasi-agent', 20, null],
            ['Memilih Tools AI Gratis untuk Pelajar dan Mahasiswa', 'Perbandingan singkat tools AI gratis yang berguna untuk tugas sekolah dan kuliah, plus batasan yang perlu diketahui.', 'pendidikan', 35, null],
        ];
        foreach ($tulisan as [$judul, $ringkasan, $kategori, $hariLalu, $acaraRekap]) {
            $this->artikel($peran[User::PENGURUS], $judul, $ringkasan, $isiContoh, $kategori, Artikel::TERBIT, now()->subDays($hariLalu), $acaraRekap);
        }
        $this->artikel($peran[User::ANGGOTA], 'Pengalaman Pertama Ikut Meetup AI di Purwokerto', 'Cerita anggota baru yang awalnya cuma pakai ChatGPT untuk tugas, lalu ikut meetup dan mulai bikin otomasi kecil sendiri.', $isiContoh, 'sehari-hari', Artikel::MENUNGGU, null, null);

        // ---------- Karya ----------
        $karya = [
            ['Chatbot FAQ Warung Kopi', 'Chatbot WhatsApp yang menjawab menu, jam buka, dan lokasi warung kopi secara otomatis.', 'bisnis-umkm'],
            ['Kalender Konten 30 Hari Batik Banyumasan', 'Kalender konten Instagram sebulan untuk toko batik, disusun dengan bantuan AI lalu disunting manual.', 'konten-medsos'],
            ['Rekap Absen Kelas Otomatis', 'Alur n8n yang merekap absen Google Form ke spreadsheet dan mengirim ringkasan ke wali kelas.', 'otomasi-agent'],
            ['Poster Festival Kuliner Purwokerto', 'Seri poster promosi acara kuliner yang dibuat dengan generator gambar dan Canva.', 'desain-gambar'],
            ['Video Profil Desa 60 Detik', 'Video profil desa dengan narasi suara AI dan potongan video warga.', 'video-audio'],
            ['Asisten Notulen Rapat RT', 'Rekaman rapat diubah jadi notulen 5 poin dan dikirim ke grup warga.', 'produktivitas'],
        ];
        $pembuat = $anggota->where('tampil_di_direktori', true)->values();
        foreach ($karya as $i => [$judul, $ringkasan, $kategori]) {
            $k = new Karya(['judul' => $judul, 'ringkasan' => $ringkasan, 'deskripsi' => "## Cerita singkat\n\nKarya **contoh** untuk melihat tampilan etalase.\n\n- Alat: tools AI pilihan pembuat\n- Waktu pengerjaan: satu akhir pekan", 'kategori' => $kategori, 'tautan' => 'https://contoh.test/karya-'.($i + 1)]);
            $k->forceFill(['user_id' => ($i === 2 ? $peran[User::PENGURUS] : $pembuat[$i])->id, 'slug' => Str::slug($judul), 'status' => Karya::TAYANG])->save();
        }
        $k = new Karya(['judul' => 'Generator Ide Nama Usaha', 'ringkasan' => 'Aplikasi kecil yang memberi 10 ide nama usaha dari kata kunci pemilik.', 'kategori' => 'coding-aplikasi']);
        $k->forceFill(['user_id' => $peran[User::ANGGOTA]->id, 'slug' => 'generator-ide-nama-usaha', 'status' => Karya::MENUNGGU])->save();

        // Contoh tautan grup WA (khusus anggota, tampil di dasbor)
        Pengaturan::updateOrCreate(['kunci' => 'wa_grup_url'], ['nilai' => 'https://chat.whatsapp.com/ContohGrupDemo']);
        Situs::lupakanCache();
        Statistik::lupakanCache();
    }

    /** @param array<string, string> $minat kategori => level; tiga pertama jadi prioritas */
    private function isiMinat(User $u, array $minat): void
    {
        $i = 0;
        foreach ($minat as $kategori => $level) {
            MinatAnggota::create(['user_id' => $u->id, 'kategori' => $kategori, 'level' => $level, 'prioritas' => $i++ < 3]);
        }
    }

    /** @param list<array{0: string, 1: string, 2: ?User}> $pemateri */
    private function acara(string $judul, string $ringkasan, string $format, string $kategori, string $level, Carbon $mulai, int $harga, ?int $kuota, array $pemateri, bool $sertifikat = false): Acara
    {
        $acara = Acara::create([
            'slug' => Str::slug($judul),
            'judul' => $judul,
            'ringkasan' => $ringkasan,
            'deskripsi' => "## Yang akan dipelajari\n\n- Konsep dasar dan contoh nyata\n- Praktik langsung bersama pemateri\n- Tanya jawab\n\n## Yang perlu dibawa\n\nLaptop atau HP dengan akun Google. Tidak perlu pengalaman sebelumnya untuk level **pemula**.",
            'mulai_at' => $mulai,
            'selesai_at' => $mulai->copy()->addHours($format === 'online' ? 1 : 3)->addMinutes($format === 'online' ? 30 : 0),
            'format' => $format,
            'lokasi' => $format === 'online' ? null : 'Ruang serbaguna (contoh), Purwokerto',
            'tautan_online' => $format === 'offline' ? null : 'https://meet.google.com/contoh-demo-kom',
            'kuota' => $kuota,
            'harga' => $harga,
            'sertifikat_aktif' => $sertifikat,
            'kategori' => $kategori,
            'level' => $level,
            'status' => Acara::TERBIT,
        ]);
        foreach ($pemateri as $i => [$nama, $topik, $user]) {
            PemateriAcara::create(['acara_id' => $acara->id, 'user_id' => $user?->id, 'nama' => $nama, 'topik' => $topik, 'urutan' => $i]);
        }

        return $acara;
    }

    private function artikel(User $penulis, string $judul, string $ringkasan, string $isi, string $kategori, string $status, ?Carbon $terbit, ?Acara $acara): void
    {
        $a = new Artikel(['judul' => $judul, 'ringkasan' => $ringkasan, 'isi' => $isi, 'kategori' => $kategori, 'terbit_at' => $terbit, 'acara_id' => $acara?->id]);
        $a->forceFill(['user_id' => $penulis->id, 'slug' => Str::slug($judul), 'status' => $status])->save();
    }

    /** Gambar "bukti transfer" palsu (disimpan privat seperti bukti asli). */
    private function buktiContoh(int $total): string
    {
        $g = imagecreatetruecolor(480, 300);
        imagefill($g, 0, 0, imagecolorallocate($g, 245, 247, 250));
        $hitam = imagecolorallocate($g, 30, 41, 59);
        imagestring($g, 5, 30, 40, 'BUKTI TRANSFER (CONTOH)', $hitam);
        imagestring($g, 4, 30, 100, 'Nominal: Rp'.number_format($total, 0, ',', '.'), $hitam);
        imagestring($g, 3, 30, 140, 'Data fiktif dari DemoSeeder', $hitam);
        $relatif = 'bukti/demo-'.Str::lower(Str::random(16)).'.webp';
        Storage::disk('local')->makeDirectory('bukti');
        imagewebp($g, Storage::disk('local')->path($relatif), 80);

        return $relatif;
    }

    /** @param array<string, int> $bobot */
    /** Kecamatan acak untuk area peta demo ("Lainnya" = luar Banyumas Raya). */
    private function kecamatanAcak(string $area): string
    {
        $kab = array_search($area, Domisili::AREA_KABUPATEN, true);
        $calon = match (true) {
            $area === 'Purwokerto' => Wilayah::PURWOKERTO,
            $kab !== false => array_values(array_diff(array_keys(Wilayah::anak($kab)), Wilayah::PURWOKERTO)),
            default => array_keys(Wilayah::anak(fake()->randomElement(['33.74', '34.71', '32.73']))),
        };

        return (string) fake()->randomElement($calon);
    }

    private function acakBerbobot(array $bobot): string
    {
        $angka = fake()->numberBetween(1, array_sum($bobot));
        foreach ($bobot as $kunci => $b) {
            if (($angka -= $b) <= 0) {
                return $kunci;
            }
        }

        return array_key_first($bobot);
    }
}
