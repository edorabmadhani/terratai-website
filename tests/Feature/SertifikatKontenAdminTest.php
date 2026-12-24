<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PembayaranController;
use App\Models\Artikel;
use App\Models\Karya;
use App\Models\LogAudit;
use App\Models\PemateriAcara;
use App\Models\PendaftaranAcara;
use App\Models\Sertifikat;
use App\Models\User;
use App\Support\Situs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SertifikatKontenAdminTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    // ---------- Sertifikat ----------

    private function acaraSelesaiDenganPeserta(): array
    {
        $acara = $this->acara(['slug' => 'selesai', 'sertifikat_aktif' => true, 'mulai_at' => now()->subDays(2)->setTime(13, 0), 'selesai_at' => now()->subDays(2)->setTime(16, 0)]);
        $hadir = $this->anggota(atribut: ['nama_sertifikat' => 'Rina Kartika, S.Kom.']);
        $absen = $this->anggota();
        PendaftaranAcara::create(['acara_id' => $acara->id, 'user_id' => $hadir->id, 'status' => 'terdaftar', 'hadir_at' => now()->subDays(2)]);
        PendaftaranAcara::create(['acara_id' => $acara->id, 'user_id' => $absen->id, 'status' => 'terdaftar']);
        PemateriAcara::create(['acara_id' => $acara->id, 'nama' => 'Pemateri Tamu', 'topik' => 'AI']);

        return [$acara, $hadir, $absen];
    }

    public function test_sertifikat_hanya_untuk_yang_hadir_dan_pemateri_aman_diulang(): void
    {
        [$acara, $hadir, $absen] = $this->acaraSelesaiDenganPeserta();
        $pengurus = $this->anggota(User::PENGURUS);

        $this->actingAs($pengurus)->post(route('admin.sertifikat.terbitkan', $acara))->assertRedirect();
        $this->actingAs($pengurus)->post(route('admin.sertifikat.terbitkan', $acara));

        $this->assertSame(2, Sertifikat::count());
        $s = Sertifikat::where('user_id', $hadir->id)->firstOrFail();
        $this->assertSame('Rina Kartika, S.Kom.', $s->nama_tercetak);
        $this->assertMatchesRegularExpression('#^AIPWT/\d{4}/\d{2}/0001$#', $s->nomor);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{12}$/', $s->kode_verifikasi);
        $this->assertTrue(Sertifikat::where('peran', 'pemateri')->where('nama_tercetak', 'Pemateri Tamu')->exists());
        $this->assertFalse(Sertifikat::where('user_id', $absen->id)->exists());
    }

    public function test_sertifikat_tidak_bisa_terbit_sebelum_acara_selesai(): void
    {
        $acara = $this->acara(['sertifikat_aktif' => true]);
        $this->actingAs($this->anggota(User::PENGURUS))->post(route('admin.sertifikat.terbitkan', $acara))->assertSessionHasErrors('sertifikat');
        $this->assertSame(0, Sertifikat::count());
    }

    public function test_verifikasi_publik_minimal_dan_pencabutan_terlihat(): void
    {
        [$acara, $hadir] = $this->acaraSelesaiDenganPeserta();
        $this->actingAs($this->anggota(User::PENGURUS))->post(route('admin.sertifikat.terbitkan', $acara));
        $s = Sertifikat::where('user_id', $hadir->id)->first();
        auth()->logout();

        $this->get('/sertifikat/'.$s->kode_verifikasi)->assertOk()->assertSee('Sertifikat asli')->assertSee('Rina Kartika, S.Kom.')
            ->assertDontSee($hadir->email)->assertDontSee($hadir->wa);
        $this->get('/sertifikat/ZZZZZZZZZZZZ')->assertNotFound();
        $this->get('/sertifikat?kode='.strtolower($s->kode_verifikasi))->assertRedirect('/sertifikat/'.$s->kode_verifikasi);

        $this->actingAs($this->anggota(User::PENGURUS))->patch(route('admin.sertifikat.cabut', $s), ['alasan' => 'Salah nama peserta'])->assertRedirect();
        $this->get('/sertifikat/'.$s->kode_verifikasi)->assertSee('sudah dicabut');
    }

    public function test_pdf_sertifikat_hanya_untuk_pemiliknya(): void
    {
        [$acara, $hadir, $absen] = $this->acaraSelesaiDenganPeserta();
        $this->actingAs($this->anggota(User::PENGURUS))->post(route('admin.sertifikat.terbitkan', $acara));
        $s = Sertifikat::where('user_id', $hadir->id)->first();

        $res = $this->actingAs($hadir)->get(route('saya.sertifikat.unduh', $s));
        $res->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->actingAs($absen)->get(route('saya.sertifikat.unduh', $s))->assertForbidden();
    }

    // ---------- Karya, blog, direktori ----------

    public function test_karya_baru_menunggu_moderasi_lalu_tayang_setelah_disetujui(): void
    {
        $u = $this->anggota();
        $this->actingAs($u)->post(route('saya.karya.store'), ['judul' => 'Chatbot Warung', 'ringkasan' => 'Chatbot yang menjawab menu dan jam buka warung.'])->assertRedirect();
        $karya = Karya::firstOrFail();
        $this->assertSame('menunggu', $karya->status);
        $this->get('/karya/chatbot-warung')->assertNotFound();

        $this->actingAs($this->anggota(User::PENGURUS))->patch(route('admin.karya.setujui', $karya))->assertRedirect();
        $this->get('/karya/chatbot-warung')->assertOk()->assertSee('Chatbot Warung');

        // Ubah karya → moderasi ulang
        $this->actingAs($u)->put(route('saya.karya.update', $karya), ['judul' => 'Chatbot Warung v2', 'ringkasan' => 'Chatbot yang menjawab menu dan jam buka warung.'])->assertRedirect();
        $this->assertSame('menunggu', $karya->fresh()->status);
        $this->assertSame('chatbot-warung', $karya->fresh()->slug);
        // Orang lain tidak bisa mengubah
        $this->actingAs($this->anggota())->get(route('saya.karya.edit', $karya))->assertForbidden();
    }

    public function test_tulisan_anggota_dimoderasi_dan_tulisan_terjadwal_belum_tampil(): void
    {
        $u = $this->anggota();
        $isian = ['judul' => 'Tips Prompt untuk UMKM', 'ringkasan' => str_repeat('Ringkasan tulisan tentang prompt untuk UMKM. ', 2), 'isi' => str_repeat('Isi tulisan yang cukup panjang. ', 10), 'aksi' => 'kirim'];
        $this->actingAs($u)->post(route('saya.tulisan.store'), $isian)->assertRedirect();
        $artikel = Artikel::firstOrFail();
        $this->assertSame('menunggu', $artikel->status);
        $this->get('/blog/tips-prompt-untuk-umkm')->assertNotFound();

        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->patch(route('admin.blog.setujui', $artikel));
        $this->get('/blog/tips-prompt-untuk-umkm')->assertOk()->assertSee('"@type":"BlogPosting"', false);
        // Tulisan terbit tidak bisa diubah anggota
        $this->actingAs($u)->get(route('saya.tulisan.edit', $artikel))->assertForbidden();

        $this->actingAs($pengurus)->post(route('admin.blog.store'), ['judul' => 'Pengumuman Meetup Desember', 'ringkasan' => str_repeat('Ringkasan pengumuman meetup bulan depan. ', 2), 'isi' => str_repeat('Isi pengumuman. ', 20), 'terbit_at' => now()->addWeek()->format('Y-m-d\TH:i'), 'aksi' => 'terbit']);
        $this->get('/blog/pengumuman-meetup-desember')->assertNotFound();
        $this->get('/blog')->assertDontSee('Pengumuman Meetup Desember');
        $this->get('/blog/feed.xml')->assertOk()->assertSee('Tips Prompt untuk UMKM');
    }

    public function test_direktori_hanya_anggota_yang_memilih_tampil_tanpa_data_pribadi(): void
    {
        $tampil = $this->anggota(atribut: ['nama' => 'Budi Tampil', 'username' => 'budi-tampil', 'tampil_di_direktori' => true, 'wa' => '6281211110000', 'instagram' => 'budi.ig', 'tampil_instagram' => false]);
        $this->anggota(atribut: ['nama' => 'Sari Sembunyi', 'tampil_di_direktori' => false]);
        $blokir = $this->anggota(atribut: ['nama' => 'Doni Diblokir', 'username' => 'doni', 'tampil_di_direktori' => true]);
        $blokir->forceFill(['diblokir_at' => now()])->save();

        $this->get('/anggota')->assertSee('Budi Tampil')->assertDontSee('Sari Sembunyi')->assertDontSee('Doni Diblokir');
        $this->get('/anggota/budi-tampil')->assertOk()->assertDontSee('6281211110000')->assertDontSee($tampil->email)->assertDontSee('budi.ig');
        $this->get('/anggota/doni')->assertNotFound();
        $this->get('/anggota?minat=konten-medsos&level=pemula')->assertSee('Budi Tampil');
        $this->get('/anggota?minat=etika-hukum')->assertDontSee('Budi Tampil');
    }

    // ---------- Hak akses admin ----------

    /** @return array<string, array{0: string, 1: array<string, int>}> */
    public static function matriksAkses(): array
    {
        // rute => [anggota, pengurus, admin, superadmin]
        return [
            'dasbor admin' => ['admin.dasbor', [403, 200, 200, 200]],
            'acara' => ['admin.acara.index', [403, 200, 200, 200]],
            'program' => ['admin.program.index', [403, 200, 200, 200]],
            'chapter' => ['admin.chapter.index', [403, 403, 200, 200]],
            'blog' => ['admin.blog.index', [403, 200, 200, 200]],
            'karya' => ['admin.karya.index', [403, 200, 200, 200]],
            'ringkasan minat' => ['admin.minat', [403, 200, 200, 200]],
            'peta minat' => ['admin.peta-minat', [403, 403, 200, 200]],
            'kemitraan' => ['admin.kemitraan.index', [403, 200, 200, 200]],
            'kepengurusan' => ['admin.kepengurusan.index', [403, 403, 200, 200]],
            'anggota' => ['admin.anggota.index', [403, 200, 200, 200]],
            'pembayaran' => ['admin.pembayaran.index', [403, 403, 200, 200]],
            'pengaturan' => ['admin.pengaturan', [403, 403, 200, 200]],
            'ekspor anggota' => ['admin.anggota.ekspor', [403, 403, 200, 200]],
            'audit' => ['admin.audit', [403, 403, 403, 200]],
            'token api' => ['admin.token-api.index', [403, 200, 200, 200]],
            'lomba' => ['admin.lomba.index', [403, 403, 200, 200]],
        ];
    }

    /** @param list<int> $harapan */
    #[DataProvider('matriksAkses')]
    public function test_matriks_hak_akses_panel(string $rute, array $harapan): void
    {
        foreach ([User::ANGGOTA, User::PENGURUS, User::ADMIN, User::SUPERADMIN] as $i => $peran) {
            $this->actingAs($this->anggota($peran))->get(route($rute))->assertStatus($harapan[$i]);
        }
        $this->app['auth']->logout();
        $this->get(route($rute))->assertRedirect(route('masuk'));
    }

    public function test_aturan_ubah_peran_dan_blokir(): void
    {
        $admin = $this->anggota(User::ADMIN);
        $super = $this->anggota(User::SUPERADMIN);
        $target = $this->anggota();

        $this->actingAs($admin)->patch(route('admin.anggota.peran', $target), ['peran' => 'pengurus'])->assertRedirect();
        $this->assertSame('pengurus', $target->fresh()->peran);
        $this->actingAs($admin)->patch(route('admin.anggota.peran', $target), ['peran' => 'admin'])->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.anggota.peran', $admin), ['peran' => 'anggota'])->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.anggota.peran', $super), ['peran' => 'anggota'])->assertForbidden();
        $this->actingAs($super)->patch(route('admin.anggota.peran', $target), ['peran' => 'admin'])->assertRedirect();
        $this->assertSame('admin', $target->fresh()->peran);
        $this->actingAs($super)->patch(route('admin.anggota.peran', $target), ['peran' => 'superadmin'])->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.anggota.blokir', $super), ['blokir' => 1])->assertForbidden();
        $biasa = $this->anggota();
        $this->actingAs($admin)->patch(route('admin.anggota.blokir', $biasa), ['blokir' => 1])->assertRedirect();
        $this->assertNotNull($biasa->fresh()->diblokir_at);
        $this->assertTrue(LogAudit::where('aksi', 'anggota.blokir')->exists());
    }

    public function test_ekspor_csv_tercatat_di_audit_dan_aman_dari_formula_excel(): void
    {
        $this->anggota(atribut: ['nama' => '=HYPERLINK("http://jahat")', 'wa' => '6281200000009']);
        $res = $this->actingAs($this->anggota(User::ADMIN))->get(route('admin.anggota.ekspor'));

        $res->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('6281200000009', $csv);
        $this->assertTrue(LogAudit::where('aksi', 'ekspor.anggota')->exists());
    }

    public function test_pengaturan_tersimpan_dan_langsung_dipakai_situs(): void
    {
        $this->actingAs($this->anggota(User::ADMIN))->put(route('admin.pengaturan.update'), [
            'nama_komunitas' => 'Komunitas AI Banyumas', 'nama_pendek' => 'AI BANYUMAS', 'tagline' => 'Belajar bareng.', 'tentang_singkat' => 'Komunitas belajar AI.', 'tentang_isi' => 'Isi.',
            'hero_judul' => 'Belajar AI', 'hero_judul_gradien' => 'di Banyumas', 'hero_deskripsi' => 'Deskripsi.', 'lencana_bawaan' => 'Gabung',
            'rekening_bank' => 'BRI', 'rekening_nomor' => '0123 4567 89', 'rekening_nama' => 'Bendahara',
            'sertifikat_prefiks' => 'AIBMS', 'penandatangan_jabatan' => 'Ketua',
            'seo_judul' => 'Judul', 'seo_deskripsi' => 'Deskripsi', 'sembunyikan_dari_google' => '0', 'ambang_statistik' => '5',
            'instagram_url' => 'https://bukan-instagram.com/x',
        ])->assertSessionHasErrors('instagram_url');

        $this->put(route('admin.pengaturan.update'), [
            'nama_komunitas' => 'Komunitas AI Banyumas', 'nama_pendek' => 'AI BANYUMAS', 'tagline' => 'Belajar bareng.', 'tentang_singkat' => 'Komunitas belajar AI.', 'tentang_isi' => 'Isi.',
            'hero_judul' => 'Belajar AI', 'hero_judul_gradien' => 'di Banyumas', 'hero_deskripsi' => 'Deskripsi.', 'lencana_bawaan' => 'Gabung',
            'sertifikat_prefiks' => 'AIBMS', 'penandatangan_jabatan' => 'Ketua',
            'seo_judul' => 'Judul', 'seo_deskripsi' => 'Deskripsi', 'sembunyikan_dari_google' => '0', 'ambang_statistik' => '5',
            'geo_tempat' => 'Purwokerto', 'geo_wilayah' => 'ID-JT', 'geo_koordinat' => '-7.4244, 109.2302',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('AI BANYUMAS', app(Situs::class)->nama_pendek);
        $this->assertFalse(app(Situs::class)->disembunyikan());
        $this->get('/')->assertSee('AI BANYUMAS');
    }

    public function test_semua_halaman_anggota_dan_admin_tampil_untuk_superadmin(): void
    {
        [$acara] = $this->acaraSelesaiDenganPeserta();
        $super = $this->anggota(User::SUPERADMIN);
        $this->actingAs($super)->post(route('admin.sertifikat.terbitkan', $acara));
        $this->actingAs($super);

        foreach (['saya.dasbor', 'saya.profil', 'saya.hapus', 'saya.karya.index', 'saya.karya.create', 'saya.tulisan.index', 'saya.tulisan.create',
            'admin.dasbor', 'admin.acara.create', 'admin.blog.create', 'admin.minat', 'admin.pengaturan', 'admin.audit', 'admin.pembayaran.index'] as $rute) {
            $this->get(route($rute))->assertOk();
        }
        $this->get(route('admin.acara.edit', $acara))->assertOk();
        $this->get(route('admin.peserta.index', $acara))->assertOk()->assertSee('Rina Kartika');
        $this->get(route('admin.anggota.show', $super))->assertOk();
        foreach (array_keys(PembayaranController::TAB) as $tab) {
            $this->get(route('admin.pembayaran.index', ['tab' => $tab]))->assertOk();
        }
    }
}
