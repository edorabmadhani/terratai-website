<?php

namespace Tests\Feature;

use App\Models\JuriLomba;
use App\Models\KirimanLomba;
use App\Models\LogAudit;
use App\Models\Lomba;
use App\Models\PeriodeKepengurusan;
use App\Models\User;
use App\Models\Voting;
use App\Models\VotingOpsi;
use App\Services\LayananKepengurusan;
use App\Services\LayananLomba;
use App\Services\PemrosesFoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LombaAdminTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private Lomba $lomba;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        $acara = $this->acara(['mulai_at' => now()->subDay(), 'selesai_at' => now()->addDays(7), 'harga' => 0]);
        $this->artisan('lomba:siapkan', ['acara' => $acara->id]);
        $this->lomba = Lomba::first();
    }

    protected function tearDown(): void
    {
        // Gambar finalis ditulis ke public/foto/unggahan oleh PemrosesFoto: bersihkan
        $gambar = [...KirimanLomba::whereNotNull('gambar_publik')->pluck('gambar_publik'), ...VotingOpsi::whereNotNull('gambar')->pluck('gambar')];
        foreach ($gambar as $p) {
            app(PemrosesFoto::class)->hapus($p);
        }
        parent::tearDown();
    }

    private function berjabatan(string $jabatan, array $atribut = []): User
    {
        $periode = PeriodeKepengurusan::first() ?? PeriodeKepengurusan::create(['nama' => '2026/2027', 'mulai' => now()->subMonth()->toDateString(), 'selesai' => now()->addYear()->toDateString()]);
        $user = $this->anggota(atribut: $atribut);
        $j = app(LayananKepengurusan::class)->undang($this->anggota(User::SUPERADMIN), $periode, $user, $jabatan, true);
        app(LayananKepengurusan::class)->terima($j, false);

        return $user->fresh();
    }

    private function peserta(string $nama): KirimanLomba
    {
        $u = $this->anggota(atribut: ['nama' => $nama]);
        $png = fn (string $n) => UploadedFile::fake()->createWithContent($n, BerkasLombaTest::pngTransparan());
        $kirim = fn (string $jenis, UploadedFile $f) => $this->actingAs($u)->post(route('lomba.berkas.unggah', $this->lomba), ['jenis' => $jenis, 'berkas' => $f]);
        $kirim('logo', $png('logo.png'));
        $kirim('guideline', UploadedFile::fake()->createWithContent('guideline.pdf', "%PDF-1.4\n%%EOF"));
        $kirim('screenshot', $png('workspace.png'));
        $this->actingAs($u)->put(route('lomba.kiriman.simpan', $this->lomba), ['filosofi' => 'Filosofi karya '.$nama.' tentang teratai dan kolaborasi AI.']);

        return KirimanLomba::where('user_id', $u->id)->firstOrFail();
    }

    private function setelahTenggat(): void
    {
        $this->travelTo($this->lomba->tenggat_at->copy()->addMinute());
    }

    /** Satu juri menilai semua karya lengkap (syarat sebelum finalis bisa ditetapkan). */
    private function semuaDinilai(): void
    {
        $layanan = app(LayananLomba::class);
        $lomba = $this->lomba->fresh();
        $layanan->beriNomor($lomba);
        $juri = JuriLomba::create(['lomba_id' => $lomba->id, 'email' => 'penilai@contoh.test']);
        $skor = collect($lomba->kriteria)->mapWithKeys(fn ($k) => [$k['kode'] => $k['maks']])->all();
        foreach ($lomba->kiriman()->whereNotNull('lengkap_at')->get() as $kiriman) {
            $layanan->simpanNilai($lomba, $juri, $kiriman, $skor, null);
        }
    }

    public function test_rekap_menghitung_rata_berbobot(): void
    {
        $panitia = $this->anggota(User::ADMIN);
        $this->actingAs($panitia)->put(route('admin.lomba.kriteria', $this->lomba), ['kriteria' => "Konsep | 60 | 10 | Makna\nEstetika | 40 | 10 | Visual"])->assertSessionHasNoErrors();
        $kiriman = $this->peserta('Rina Kartika');
        $this->setelahTenggat();
        $layanan = app(LayananLomba::class);
        $layanan->beriNomor($this->lomba);
        foreach ([[8, 5], [6, 10]] as $i => [$konsep, $estetika]) {
            $juri = JuriLomba::create(['lomba_id' => $this->lomba->id, 'email' => "juri{$i}@contoh.test"]);
            $layanan->simpanNilai($this->lomba->fresh(), $juri, $kiriman->fresh(), ['konsep' => $konsep, 'estetika' => $estetika], null);
        }

        $baris = $layanan->rekap($this->lomba->fresh())->first();

        $this->assertSame(72.0, $baris['rata']);
        $this->assertSame(2, $baris['jumlah_juri']);
        $this->actingAs($panitia)->get(route('admin.lomba.index'))->assertOk()->assertSee('Rina Kartika')->assertSee('72,0');
    }

    public function test_nilai_seri_diputus_filosofi_lalu_estetika_sisanya_ditandai_seri(): void
    {
        $panitia = $this->anggota(User::ADMIN);
        $this->actingAs($panitia)->put(route('admin.lomba.kriteria', $this->lomba), ['kriteria' => "Filosofi | 40 | 10 | Makna\nEstetika | 40 | 10 | Visual\nFungsi | 20 | 10 | Skala"])->assertSessionHasNoErrors();
        $a = $this->peserta('Rina Kartika');
        $b = $this->peserta('Budi Santoso');
        $c = $this->peserta('Citra Lestari');
        $this->setelahTenggat();
        $layanan = app(LayananLomba::class);
        $layanan->beriNomor($this->lomba);
        $juri = JuriLomba::create(['lomba_id' => $this->lomba->id, 'email' => 'juri@contoh.test']);
        // Total sama (70,0). B unggul di Filosofi; A dan C identik di semua kriteria pemutus = tetap seri
        $layanan->simpanNilai($this->lomba->fresh(), $juri, $a->fresh(), ['filosofi' => 6, 'estetika' => 8, 'fungsi' => 7], null);
        $layanan->simpanNilai($this->lomba->fresh(), $juri, $b->fresh(), ['filosofi' => 8, 'estetika' => 6, 'fungsi' => 7], null);
        $layanan->simpanNilai($this->lomba->fresh(), $juri, $c->fresh(), ['filosofi' => 6, 'estetika' => 8, 'fungsi' => 7], null);

        $rekap = $layanan->rekap($this->lomba->fresh());

        $this->assertSame($b->id, $rekap[0]['kiriman']->id);
        $this->assertFalse($rekap[0]['seri']);
        $this->assertTrue($rekap[1]['seri']);
        $this->assertTrue($rekap[2]['seri']);
    }

    public function test_kriteria_ditolak_bila_bobot_tidak_100(): void
    {
        $this->actingAs($this->anggota(User::ADMIN))->put(route('admin.lomba.kriteria', $this->lomba), ['kriteria' => "Konsep | 60 | 10 | Makna\nEstetika | 30 | 10 | Visual"])
            ->assertSessionHasErrors('kriteria');
        $this->assertCount(4, $this->lomba->fresh()->kriteria);
    }

    public function test_buat_voting_dari_finalis_membuat_draf_anonim_bergambar(): void
    {
        $panitia = $this->anggota(User::ADMIN);
        $a = $this->peserta('Rina Kartika');
        $b = $this->peserta('Budi Santoso');
        $this->peserta('Citra Lestari');
        $this->setelahTenggat();
        $this->semuaDinilai();

        $this->actingAs($panitia)->put(route('admin.lomba.finalis', $this->lomba), ['kiriman' => [$a->id, $b->id]])->assertSessionHasNoErrors();
        $this->actingAs($panitia)->post(route('admin.lomba.voting', $this->lomba))->assertSessionHasNoErrors();

        $voting = Voting::with('opsi')->sole();
        $this->assertSame(Voting::DRAF, $voting->status);
        $this->assertTrue((bool) $voting->rahasia);
        $this->assertEqualsCanonicalizing(['Karya A', 'Karya B'], $voting->opsi->pluck('label')->all());
        foreach ($voting->opsi as $opsi) {
            $this->assertStringStartsWith('/foto/unggahan/', $opsi->gambar);
        }
        $this->assertSame($voting->id, $this->lomba->fresh()->voting_id);
        // Kedua kali ditolak (voting sudah dibuat)
        $this->actingAs($panitia)->post(route('admin.lomba.voting', $this->lomba))->assertSessionHasErrors('voting');
        $this->assertSame(1, Voting::count());
    }

    public function test_umumkan_menampilkan_juara_dan_menyembunyikan_lainnya(): void
    {
        $panitia = $this->anggota(User::ADMIN);
        $a = $this->peserta('Rina Kartika');
        $b = $this->peserta('Budi Santoso');
        $this->setelahTenggat();
        $this->semuaDinilai();
        $this->actingAs($panitia)->put(route('admin.lomba.finalis', $this->lomba), ['kiriman' => [$a->id, $b->id]]);

        $this->actingAs($panitia)->patch(route('admin.lomba.umumkan', $this->lomba))->assertSessionHasErrors('juara');
        $this->actingAs($panitia)->put(route('admin.lomba.juara', $this->lomba), ['juara' => [$a->id => 1]])->assertSessionHasNoErrors();
        $this->app['auth']->logout();
        $this->get(route('lomba.show', $this->lomba))->assertDontSee('Rina Kartika');

        $this->actingAs($panitia)->patch(route('admin.lomba.umumkan', $this->lomba))->assertSessionHasNoErrors();
        $this->app['auth']->logout();

        $this->get(route('lomba.show', $this->lomba))->assertOk()->assertSee('Rina Kartika')->assertSee('Juara 1')
            ->assertDontSee('Budi Santoso')->assertDontSee('Filosofi karya Budi');
        $this->assertNotNull($a->fresh()->gambar_publik);
    }

    public function test_juara_hanya_untuk_finalis_dan_tidak_boleh_kembar(): void
    {
        $panitia = $this->anggota(User::ADMIN);
        $a = $this->peserta('Rina Kartika');
        $b = $this->peserta('Budi Santoso');
        $this->setelahTenggat();
        $this->semuaDinilai();
        $this->actingAs($panitia)->put(route('admin.lomba.finalis', $this->lomba), ['kiriman' => [$a->id]]);

        $this->actingAs($panitia)->put(route('admin.lomba.juara', $this->lomba), ['juara' => [$b->id => 1]])->assertSessionHasErrors('juara');
        $this->actingAs($panitia)->put(route('admin.lomba.finalis', $this->lomba), ['kiriman' => [$a->id, $b->id]]);
        $this->actingAs($panitia)->put(route('admin.lomba.juara', $this->lomba), ['juara' => [$a->id => 1, $b->id => 1]])->assertSessionHasErrors('juara');
        $this->assertNull($a->fresh()->juara);
    }

    public function test_email_peserta_tidak_bisa_dijadikan_juri(): void
    {
        $kiriman = $this->peserta('Rina Kartika');

        $this->actingAs($this->anggota(User::ADMIN))->post(route('admin.lomba.juri.simpan', $this->lomba), ['email' => $kiriman->user->email])->assertSessionHasErrors('email');
        $this->actingAs($this->anggota(User::ADMIN))->post(route('admin.lomba.juri.simpan', $this->lomba), ['email' => 'Juri@Contoh.test'])->assertSessionHasNoErrors();

        $this->assertSame(['juri@contoh.test'], JuriLomba::pluck('email')->all());
        $this->assertTrue(LogAudit::where('aksi', 'lomba.juri-tambah')->exists());
    }

    public function test_unduh_berkas_admin_tercatat_di_audit(): void
    {
        $kiriman = $this->peserta('Rina Kartika');
        $berkas = $kiriman->berkas()->first();

        $res = $this->actingAs($this->anggota(User::ADMIN))->get(route('admin.lomba.berkas', [$this->lomba, $berkas]));

        $res->assertOk();
        $this->assertStringContainsString('attachment', $res->headers->get('Content-Disposition'));
        $this->assertTrue(LogAudit::where('aksi', 'lomba.unduh')->exists());
    }

    public function test_panitia_media_dan_event_bisa_membuka_panel_lomba(): void
    {
        $this->actingAs($this->berjabatan('media'))->get(route('admin.lomba.index'))->assertOk();
        $this->actingAs($this->berjabatan('event'))->get(route('admin.lomba.index'))->assertOk();
        $this->actingAs($this->berjabatan('akademi'))->get(route('admin.lomba.index'))->assertForbidden();
    }

    public function test_juri_tanpa_hak_kelola_lomba_ditolak_dari_panel_lomba(): void
    {
        $kiriman = $this->peserta('Rina Kartika');
        $juri = $this->berjabatan('sekretaris');
        JuriLomba::create(['lomba_id' => $this->lomba->id, 'email' => $juri->email]);

        $this->actingAs($juri)->get(route('admin.lomba.index'))->assertForbidden();
        $this->actingAs($juri)->get(route('admin.lomba.berkas', [$this->lomba, $kiriman->berkas()->first()]))->assertForbidden();
    }

    public function test_superadmin_juri_tetap_bisa_membuka_panel(): void
    {
        $edo = $this->anggota(User::SUPERADMIN);
        JuriLomba::create(['lomba_id' => $this->lomba->id, 'email' => $edo->email]);

        $this->actingAs($edo)->get(route('admin.lomba.index'))->assertOk();
    }

    public function test_nilai_tersembunyi_sampai_semua_juri_menilai_semua_karya(): void
    {
        $panitia = $this->anggota(User::ADMIN);
        $a = $this->peserta('Rina Kartika');
        $b = $this->peserta('Budi Santoso');
        $this->setelahTenggat();
        $layanan = app(LayananLomba::class);
        $layanan->beriNomor($this->lomba);
        $skor = ['filosofi' => 8, 'estetika' => 8, 'fungsi' => 8, 'guideline' => 8];
        $j1 = JuriLomba::create(['lomba_id' => $this->lomba->id, 'email' => 'j1@contoh.test']);
        $j2 = JuriLomba::create(['lomba_id' => $this->lomba->id, 'email' => 'j2@contoh.test']);
        $layanan->simpanNilai($this->lomba, $j1, $a->fresh(), $skor, null);
        $layanan->simpanNilai($this->lomba, $j1, $b->fresh(), $skor, null);
        $layanan->simpanNilai($this->lomba, $j2, $a->fresh(), $skor, null);

        $this->assertFalse($layanan->penilaianSelesai($this->lomba));
        $this->actingAs($panitia)->get(route('admin.lomba.index'))->assertOk()->assertDontSee('80,0')->assertSee('3 dari 4 penilaian');
        $this->actingAs($panitia)->put(route('admin.lomba.finalis', $this->lomba), ['kiriman' => [$a->id]])->assertSessionHasErrors('kiriman');

        $layanan->simpanNilai($this->lomba, $j2, $b->fresh(), $skor, null);

        $this->assertTrue($layanan->penilaianSelesai($this->lomba));
        $this->actingAs($panitia)->get(route('admin.lomba.index'))->assertSee('80,0');
    }

    public function test_hapus_draf_voting_lalu_buat_ulang_gambar_juara_tetap_ada(): void
    {
        $panitia = $this->anggota(User::ADMIN);
        $a = $this->peserta('Rina Kartika');
        $b = $this->peserta('Budi Santoso');
        $this->setelahTenggat();
        $this->semuaDinilai();
        $this->actingAs($panitia)->put(route('admin.lomba.finalis', $this->lomba), ['kiriman' => [$a->id, $b->id]]);
        $this->actingAs($panitia)->post(route('admin.lomba.voting', $this->lomba));
        $voting = Voting::sole();

        $this->actingAs($panitia)->delete(route('admin.voting.destroy', $voting))->assertRedirect();

        $this->actingAs($panitia)->get(route('admin.lomba.index'))->assertSee('Buat voting dari finalis');
        $this->actingAs($panitia)->post(route('admin.lomba.voting', $this->lomba))->assertSessionHasNoErrors();
        $opsiBaru = Voting::latest('id')->first()->opsi;
        foreach ($opsiBaru as $opsi) {
            $this->assertTrue(is_file(public_path(ltrim($opsi->gambar, '/'))));
        }

        // Pengumuman memakai salinan sendiri: tidak ikut terhapus bersama gambar voting
        $this->actingAs($panitia)->put(route('admin.lomba.juara', $this->lomba), ['juara' => [$a->id => 1]]);
        $this->actingAs($panitia)->patch(route('admin.lomba.umumkan', $this->lomba))->assertSessionHasNoErrors();
        $gambarJuara = $a->fresh()->gambar_publik;
        $this->assertNotContains($gambarJuara, $opsiBaru->pluck('gambar')->all());
        $this->actingAs($panitia)->delete(route('admin.voting.destroy', Voting::latest('id')->first()));
        $this->assertTrue(is_file(public_path(ltrim($gambarJuara, '/'))));
    }

    public function test_panel_menampilkan_thumbnail_berkas_dengan_lightbox(): void
    {
        $panitia = $this->berjabatan('media');
        $kiriman = $this->peserta('Rina Kartika');
        $logo = $kiriman->berkas()->where('jenis', 'logo')->sole();
        $pdf = $kiriman->berkas()->where('jenis', 'guideline')->sole();
        $urlPratinjau = route('lomba.berkas.lihat', [$this->lomba, $logo, 'pratinjau' => 1]);

        $this->actingAs($panitia)->get(route('admin.lomba.index'))->assertOk()
            ->assertSee('data-galeri', false)->assertSee('data-lightbox', false)
            ->assertSee('src="'.e($urlPratinjau).'"', false)
            ->assertDontSee(route('lomba.berkas.lihat', [$this->lomba, $pdf, 'pratinjau' => 1]), false);
        $this->actingAs($panitia)->get($urlPratinjau)->assertOk()->assertHeader('Content-Type', 'image/webp');
    }

    public function test_panel_punya_tombol_buka_pdf(): void
    {
        $panitia = $this->berjabatan('event');
        $kiriman = $this->peserta('Rina Kartika');
        $pdf = $kiriman->berkas()->where('jenis', 'guideline')->sole();

        $this->actingAs($panitia)->get(route('admin.lomba.index'))->assertOk()
            ->assertSee('data-penampil-pdf', false)
            ->assertSee('href="'.e(route('lomba.berkas.lihat', [$this->lomba, $pdf, 'baca' => 1])).'"', false);
    }
}
