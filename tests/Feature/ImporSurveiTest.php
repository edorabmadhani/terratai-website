<?php

namespace Tests\Feature;

use App\Models\MinatAnggota;
use App\Models\Pengaturan;
use App\Models\User;
use App\Support\Situs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** Impor jawaban Google Form (CSV ekspor Google Sheets) — data FIKTIF, kolom sama dengan form asli. */
class ImporSurveiTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private function csv(array $baris): string
    {
        $kategori = ['1. Produktivitas & Kerja Kantor', '2. Bisnis & UMKM', '3. Konten & Media Sosial', '4. Desain & Gambar AI', '5. Video & Audio AI',
            '6. Coding & Bikin Aplikasi', '7. Otomasi & AI Agent', '8. Pendidikan & Belajar', '9. Karier & Freelance', '10. Teknis & Riset AI',
            '11. Etika, Hukum & Dampak AI', '12. Kehidupan Sehari-hari'];
        $kepala = ['Timestamp', 'Nama lengkap', 'Nomor WhatsApp', 'Username / link Instagram', 'Domisili', 'Usia', 'Profesi / kesibukan utama',
            ...array_map(fn ($k) => "Seberapa tertarik dan di level mana kamu untuk tiap kategori? [{$k}]", $kategori),
            'Dari semua kategori, mana 3 yang PALING ingin kamu ikuti?', 'Tools AI yang sudah pernah kamu pakai', 'Ada topik AI lain yang ingin kamu pelajari?',
            'Apa yang kamu harapkan dengan bergabung di komunitas ini?', 'Format meetup yang kamu suka', 'Hari yang paling memungkinkan',
            'Waktu yang paling memungkinkan', 'Bersedia jadi pemateri atau mentor di komunitas?', 'Kalau bersedia, topik apa yang bisa kamu bawakan?',
            'Bersedia jadi pengurus komunitas?', 'Email Address'];
        $berkas = tempnam(sys_get_temp_dir(), 'survei').'.csv';
        $f = fopen($berkas, 'w');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, $kepala, escape: '');
        foreach ($baris as $b) {
            fputcsv($f, $b, escape: '');
        }
        fclose($f);

        return $berkas;
    }

    private function jawaban(string $email, string $nama, string $waktu, array $timpa = []): array
    {
        $level = array_fill(0, 12, 'Pemula');
        $level[10] = 'Lanjut';     // Etika, Hukum & Dampak AI
        $level[5] = 'Tidak minat'; // Coding

        return array_replace([
            $waktu, $nama, '0812-3456-7890', 'instagram.com/Contoh.Akun', 'Purwokerto', '25-34', 'Konsultan Sistem Bisnis',
            ...$level,
            '3. Konten & Media Sosial, 11. Etika, Hukum & Dampak AI, 5. Video & Audio AI', 'ChatGPT, Claude, Suno ai', '', 'Belajar bareng',
            'Dua-duanya oke', 'Sabtu, Minggu', 'Malam (19.00-21.00)', 'Mungkin, kalau topiknya pas', 'Prompting', 'Mungkin, kalau tugasnya cocok', $email,
        ], $timpa);
    }

    public function test_impor_memetakan_jawaban_dan_memakai_jawaban_terakhir_per_email(): void
    {
        $berkas = $this->csv([
            $this->jawaban('Rina.Contoh@gmail.com', 'Rina Lama', '11/11/2026 09:00:00'),
            $this->jawaban('rina.contoh@gmail.com', 'Rina Contoh', '11/12/2026 10:00:00'),
            $this->jawaban('budi.contoh@gmail.com', 'Budi Contoh', '11/13/2026 10:00:00', [4 => 'Wonosobo', 6 => 'Karyawan swasta']),
        ]);

        $this->assertSame(0, Artisan::call('anggota:impor-survei', ['berkas' => $berkas]));

        $this->assertSame(2, User::count());
        $rina = User::where('email', 'rina.contoh@gmail.com')->firstOrFail();
        $this->assertSame('Rina Contoh', $rina->nama, 'jawaban terakhir yang dipakai');
        $this->assertSame('6281234567890', $rina->wa);
        $this->assertSame('contoh.akun', $rina->instagram);
        $this->assertSame('Lainnya', $rina->profesi);
        $this->assertSame(['ChatGPT', 'Claude'], $rina->tools, 'tools di luar daftar dibuang');
        $this->assertSame(['keduanya', ['Sabtu', 'Minggu'], 'mungkin', 'mungkin'], [$rina->format_meetup, $rina->hari, $rina->bersedia_pemateri, $rina->bersedia_pengurus]);
        $this->assertNull($rina->profil_lengkap_at, 'belum dikonfirmasi pemiliknya');
        $this->assertTrue($rina->tampil_di_direktori, 'responden sudah tergabung → tampil di direktori');
        $this->assertFalse($rina->tampil_instagram, 'Instagram tetap tersembunyi');
        $this->assertTrue($rina->menungguKonfirmasi());
        $this->assertSame(11, $rina->minat()->count(), '12 kategori dikurangi 1 "Tidak minat"');
        $this->assertSame('lanjut', $rina->minat()->where('kategori', 'etika-hukum')->value('level'), 'label ber-koma terbaca');
        $this->assertEqualsCanonicalizing(['konten-medsos', 'etika-hukum', 'video-audio'], $rina->minat()->where('prioritas', true)->pluck('kategori')->all());
        $this->assertSame('Lainnya', User::where('email', 'budi.contoh@gmail.com')->value('domisili'));
    }

    public function test_akun_impor_tampil_di_direktori_tanpa_data_kontak_dan_tanpa_diindeks(): void
    {
        Artisan::call('anggota:impor-survei', ['berkas' => $this->csv([
            $this->jawaban('rina.contoh@gmail.com', 'Rina Contoh', '11/12/2026 10:00:00'),
            $this->jawaban('dika.pelajar@gmail.com', 'Dika Pelajar', '11/12/2026 10:05:00', [5 => 'Di bawah 18']),
            $this->jawaban('tanpa.usia@gmail.com', 'Tanpa Usia', '11/12/2026 10:10:00', [5 => '']),
        ])]);
        User::where('email', 'rina.contoh@gmail.com')->update(['username' => 'rina-contoh']);
        $this->anggota(atribut: ['username' => 'sudah-konfirmasi', 'tampil_di_direktori' => true]);
        Pengaturan::updateOrCreate(['kunci' => 'sembunyikan_dari_google'], ['nilai' => '0']);
        Situs::lupakanCache();

        $this->get('/anggota')->assertSee('Rina Contoh')->assertDontSee('Dika Pelajar')->assertDontSee('Tanpa Usia');
        $this->get('/anggota/rina-contoh')->assertOk()->assertSee('Rina Contoh')->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertDontSee('6281234567890')->assertDontSee('rina.contoh@gmail.com')->assertDontSee('contoh.akun')->assertDontSee('25-34');
        $this->get('/anggota/sudah-konfirmasi')->assertSee('content="index, follow', false);
        $this->get('/sitemap-anggota.xml')->assertSee('sudah-konfirmasi')->assertDontSee('rina-contoh');
    }

    public function test_akun_impor_bisa_menyembunyikan_profil_saat_konfirmasi(): void
    {
        Artisan::call('anggota:impor-survei', ['berkas' => $this->csv([$this->jawaban('rina.contoh@gmail.com', 'Rina Contoh', '11/12/2026 10:00:00')])]);
        $rina = User::where('email', 'rina.contoh@gmail.com')->firstOrFail();

        $this->actingAs($rina)->get(route('saya.profil.awal'))->assertSee('Profilmu sudah tampil di')
            ->assertSee('name="tampil_di_direktori" value="1" checked', false);
        $this->post(route('saya.profil.simpan-awal'), $this->isianProfil(['nama' => 'Rina Contoh', 'tampil_di_direktori' => '0']))->assertRedirect(route('saya.dasbor'));

        $this->assertFalse($rina->fresh()->tampil_di_direktori);
        $this->get('/anggota')->assertDontSee('<p class="truncate text-white">Rina Contoh</p>', false);
    }

    public function test_akun_impor_masuk_ringkasan_pengurus(): void
    {
        Artisan::call('anggota:impor-survei', ['berkas' => $this->csv([$this->jawaban('rina.contoh@gmail.com', 'Rina Contoh', '11/12/2026 10:00:00')])]);

        $this->actingAs($this->anggota(User::PENGURUS))->get(route('admin.minat'))->assertSee('impor Google Form')->assertSee('Rina Contoh')
            ->assertSee('Tidak ada di Google Form lama'); // Jaringan & Keamanan: penyebut persen tanpa akun impor
        $this->get(route('admin.anggota.index', ['status' => 'impor']))->assertSee('Rina Contoh')->assertSee('Impor GForm');
    }

    public function test_ringkasan_minat_diurutkan_menurut_prioritas_bukan_jumlah_peminat(): void
    {
        $pengurus = $this->anggota(User::PENGURUS); // konten-medsos, prioritas
        $this->anggota(); // konten-medsos, prioritas
        foreach (User::all() as $u) {
            MinatAnggota::create(['user_id' => $u->id, 'kategori' => 'desain-gambar', 'level' => 'pemula', 'prioritas' => false]);
        }
        $c = User::factory()->lengkap()->create();
        MinatAnggota::create(['user_id' => $c->id, 'kategori' => 'desain-gambar', 'level' => 'pemula', 'prioritas' => false]);

        // Desain: 3 memilih level, 0 prioritas. Konten: 2 memilih level, 2 prioritas → Konten di atas
        $this->actingAs($pengurus)->get(route('admin.minat'))->assertOk()
            ->assertSeeInOrder(['Kategori menurut prioritas', 'Konten &amp; Media Sosial', 'Desain &amp; Gambar AI'], false);
    }

    public function test_login_pertama_menampilkan_form_terisi_lalu_pemilik_mengonfirmasi(): void
    {
        Artisan::call('anggota:impor-survei', ['berkas' => $this->csv([$this->jawaban('rina.contoh@gmail.com', 'Rina Contoh', '11/12/2026 10:00:00')])]);
        $rina = User::where('email', 'rina.contoh@gmail.com')->firstOrFail();

        $this->actingAs($rina)->get('/saya')->assertRedirect(route('saya.profil.awal'));
        $this->get(route('saya.profil.awal'))->assertOk()->assertSee('Jawaban Google Form survei')->assertSee('value="081234567890"', false)
            ->assertSee('value="pemula" checked', false);

        $isian = $this->isianProfil(['nama' => 'Rina Contoh', 'wa' => '081234567890', 'tampil_di_direktori' => '1']);
        $this->post(route('saya.profil.simpan-awal'), $isian)->assertRedirect(route('saya.dasbor'));
        $this->assertNotNull($rina->fresh()->profil_lengkap_at);
        $this->assertNotNull($rina->fresh()->setuju_privasi_at);
    }

    public function test_impor_ulang_tidak_menimpa_akun_yang_sudah_dikonfirmasi_dan_mode_uji_tidak_menyimpan(): void
    {
        $sudah = $this->anggota(atribut: ['email' => 'sudah@gmail.com', 'nama' => 'Nama Pilihan Sendiri']);
        $berkas = $this->csv([$this->jawaban('sudah@gmail.com', 'Nama Dari Form', '11/12/2026 10:00:00'), $this->jawaban('baru@gmail.com', 'Orang Baru', '11/12/2026 11:00:00')]);

        Artisan::call('anggota:impor-survei', ['berkas' => $berkas, '--uji' => true]);
        $this->assertFalse(User::where('email', 'baru@gmail.com')->exists());

        Artisan::call('anggota:impor-survei', ['berkas' => $berkas]);
        Artisan::call('anggota:impor-survei', ['berkas' => $berkas]);
        $this->assertSame('Nama Pilihan Sendiri', $sudah->fresh()->nama);
        $this->assertSame(1, User::where('email', 'baru@gmail.com')->count());
        $this->assertDatabaseHas('log_audit', ['aksi' => 'anggota.impor_survei']);
    }
}
