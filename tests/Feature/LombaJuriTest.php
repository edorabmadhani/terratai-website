<?php

namespace Tests\Feature;

use App\Models\JuriLomba;
use App\Models\KirimanLomba;
use App\Models\Lomba;
use App\Models\NilaiJuri;
use App\Models\User;
use App\Services\LayananLomba;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LombaJuriTest extends TestCase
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

    /** Peserta dengan kiriman lengkap; nama berkas logo memuat namanya (harus disembunyikan dari juri). */
    private function peserta(string $nama): User
    {
        $u = $this->anggota(atribut: ['nama' => $nama]);
        $png = fn (string $n) => UploadedFile::fake()->createWithContent($n, BerkasLombaTest::pngTransparan());
        $kirim = fn (string $jenis, UploadedFile $f) => $this->actingAs($u)->post(route('lomba.berkas.unggah', $this->lomba), ['jenis' => $jenis, 'berkas' => $f]);
        $kirim('logo', $png(strtolower(explode(' ', $nama)[0]).'-final.png'));
        $kirim('guideline', UploadedFile::fake()->createWithContent('guideline.pdf', "%PDF-1.4\n%%EOF"));
        $kirim('screenshot', $png('workspace.png'));
        $this->actingAs($u)->put(route('lomba.kiriman.simpan', $this->lomba), ['filosofi' => str_repeat('Kelopak teratai melambangkan kolaborasi. ', 2)]);

        return $u;
    }

    /** Juri yang belum pernah mengisi survei profil (bisa jadi bukan anggota). */
    private function juri(array $atribut = []): User
    {
        $u = User::factory()->create($atribut);
        JuriLomba::create(['lomba_id' => $this->lomba->id, 'email' => $u->email]);

        return $u;
    }

    private function setelahTenggat(): void
    {
        $this->travelTo($this->lomba->tenggat_at->copy()->addMinute());
    }

    public function test_juri_tanpa_profil_lengkap_bisa_membuka_halaman_juri(): void
    {
        $this->peserta('Rina Kartika');
        $juri = $this->juri();
        $this->setelahTenggat();

        $this->actingAs($juri)->get(route('lomba.juri.index', $this->lomba))->assertOk()->assertSee('Karya #01');
    }

    public function test_login_juri_baru_diarahkan_ke_halaman_juri(): void
    {
        $juri = $this->juri(['email' => 'juri@contoh.test']);
        Artisan::call('masuk:tautan', ['email' => 'juri@contoh.test']);
        $url = trim(explode("\n", Artisan::output())[0]);

        $this->get($url)->assertRedirect(route('lomba.juri.index', $this->lomba));
        $this->assertAuthenticatedAs($juri);
    }

    public function test_halaman_juri_tertutup_sebelum_tenggat(): void
    {
        $this->peserta('Rina Kartika');
        $juri = $this->juri();

        $this->actingAs($juri)->get(route('lomba.juri.index', $this->lomba))->assertOk()->assertSee('Penilaian dibuka')->assertDontSee('Karya #01');
        $this->actingAs($juri)->get(route('lomba.juri.nilai', [$this->lomba, 1]))->assertNotFound();
    }

    public function test_juri_tidak_melihat_nama_peserta_maupun_nama_berkas_asli(): void
    {
        $peserta = $this->peserta('Rina Kartika');
        $juri = $this->juri();
        $this->setelahTenggat();

        $this->actingAs($juri)->get(route('lomba.juri.index', $this->lomba))->assertOk()->assertDontSee('Rina');
        $res = $this->actingAs($juri)->get(route('lomba.juri.nilai', [$this->lomba, 1]));
        $res->assertOk()->assertDontSee('Rina')->assertDontSee('rina-final.png')->assertDontSee($peserta->email)
            ->assertSee('logo-1.png')->assertSee('Kelopak teratai')->assertSee('Filosofi &amp; Relevansi', false);

        $berkasLogo = KirimanLomba::first()->berkas()->where('jenis', 'logo')->first();
        $unduh = $this->actingAs($juri)->get(route('lomba.berkas.lihat', [$this->lomba, $berkasLogo]));
        $unduh->assertOk();
        $this->assertStringNotContainsString('rina', strtolower($unduh->headers->get('Content-Disposition')));
    }

    public function test_nomor_acak_stabil_dan_unik(): void
    {
        foreach (['Rina Kartika', 'Budi Santoso', 'Citra Lestari'] as $nama) {
            $this->peserta($nama);
        }
        $this->setelahTenggat();
        $layanan = app(LayananLomba::class);

        $layanan->beriNomor($this->lomba);
        $pertama = KirimanLomba::orderBy('id')->pluck('nomor')->all();
        $layanan->beriNomor($this->lomba);

        $this->assertSame($pertama, KirimanLomba::orderBy('id')->pluck('nomor')->all());
        $this->assertEqualsCanonicalizing([1, 2, 3], $pertama);
    }

    public function test_nomor_tidak_diberikan_sebelum_tenggat(): void
    {
        $this->peserta('Rina Kartika');

        app(LayananLomba::class)->beriNomor($this->lomba);

        $this->assertNull(KirimanLomba::first()->nomor);
    }

    public function test_skor_di_luar_rentang_ditolak_dan_kunci_kurasi_menolak_ubah_nilai(): void
    {
        $this->peserta('Rina Kartika');
        $juri = $this->juri();
        $this->setelahTenggat();
        $url = route('lomba.juri.simpan', [$this->lomba, 1]);
        $this->actingAs($juri)->get(route('lomba.juri.index', $this->lomba));

        $this->actingAs($juri)->post($url, ['skor' => ['filosofi' => 11, 'estetika' => 8, 'fungsi' => 7, 'guideline' => 6]])->assertSessionHasErrors('skor.filosofi');
        $this->actingAs($juri)->post($url, ['skor' => ['filosofi' => 8, 'estetika' => 8]])->assertSessionHasErrors('skor.fungsi');
        $this->assertSame(0, NilaiJuri::count());

        $this->actingAs($juri)->post($url, ['skor' => ['filosofi' => 8, 'estetika' => 7, 'fungsi' => 9, 'guideline' => 6], 'catatan' => 'Rapi'])->assertSessionHasNoErrors();
        // Tanpa memeriksa urutan kunci: MySQL menata ulang isi kolom JSON
        $this->assertEquals(['filosofi' => 8, 'estetika' => 7, 'fungsi' => 9, 'guideline' => 6], NilaiJuri::first()->skor);

        $this->lomba->forceFill(['kurasi_dikunci_at' => now()])->save();
        $this->actingAs($juri)->post($url, ['skor' => ['filosofi' => 1, 'estetika' => 1, 'fungsi' => 1, 'guideline' => 1]])->assertSessionHasErrors('skor');
        $this->assertSame(8, NilaiJuri::first()->skor['filosofi']);
    }

    public function test_anggota_biasa_403_di_halaman_juri(): void
    {
        $this->setelahTenggat();

        $this->actingAs($this->anggota())->get(route('lomba.juri.index', $this->lomba))->assertForbidden();
    }

    public function test_juri_menerima_pratinjau_tanpa_metadata_bukan_berkas_asli(): void
    {
        $this->peserta('Rina Kartika');
        $juri = $this->juri();
        $this->setelahTenggat();
        $logo = KirimanLomba::first()->berkas()->where('jenis', 'logo')->first();

        $res = $this->actingAs($juri)->get(route('lomba.berkas.lihat', [$this->lomba, $logo]));

        $res->assertOk();
        $this->assertSame('image/webp', $res->headers->get('Content-Type'));
    }

    public function test_juri_mendapat_tautan_halaman_juri_di_dasbor_dan_halaman_lomba(): void
    {
        $juri = $this->anggota();
        JuriLomba::create(['lomba_id' => $this->lomba->id, 'email' => $juri->email]);

        $this->actingAs($juri)->get(route('saya.dasbor'))->assertOk()
            ->assertSee(route('lomba.juri.index', $this->lomba))
            ->assertDontSee(route('lomba.kiriman', $this->lomba));
        $this->actingAs($juri)->get(route('lomba.show', $this->lomba))->assertOk()
            ->assertSee(route('lomba.juri.index', $this->lomba));

        $anggota = $this->anggota();
        $this->actingAs($anggota)->get(route('lomba.show', $this->lomba))->assertDontSee(route('lomba.juri.index', $this->lomba));
    }

    public function test_halaman_nilai_juri_membuka_gambar_di_lightbox_tanpa_nama_peserta(): void
    {
        $this->peserta('Rina Kartika');
        $juri = $this->juri();
        $this->setelahTenggat();

        $this->actingAs($juri)->get(route('lomba.juri.nilai', [$this->lomba, 1]))->assertOk()
            ->assertSee('data-galeri', false)->assertSee('data-lightbox', false)
            ->assertSee('data-foto="logo-1.png"', false)->assertDontSee('data-foto="guideline-1.pdf"', false)
            ->assertDontSee('Rina');
    }

    public function test_juri_membaca_pdf_utuh_dan_melihat_pratinjau_halaman_pertama(): void
    {
        $peserta = $this->peserta('Rina Kartika');
        // Unggahan PDF dari peramban membawa pratinjau halaman 1 (dibuat pdf.js)
        $this->actingAs($peserta)->post(route('lomba.berkas.unggah', $this->lomba), [
            'jenis' => 'guideline',
            'berkas' => UploadedFile::fake()->createWithContent('guideline-2.pdf', "%PDF-1.4\n%%EOF"),
            'pratinjau' => UploadedFile::fake()->createWithContent('halaman-1.png', BerkasLombaTest::pngTransparan()),
        ])->assertSessionHasNoErrors();
        $juri = $this->juri();
        $this->setelahTenggat();
        $pdf = KirimanLomba::first()->berkas()->where('jenis', 'guideline')->whereNotNull('pratinjau')->sole();

        $halaman = $this->actingAs($juri)->get(route('lomba.juri.nilai', [$this->lomba, 1]));
        $halaman->assertOk()->assertSee('data-penampil-pdf', false)
            ->assertSee('href="'.e(route('lomba.berkas.lihat', [$this->lomba, $pdf, 'baca' => 1])).'"', false)
            ->assertSee('data-foto="guideline-2.pdf"', false);

        // Tanpa penanda: PDF asli tetap diunduh (bukan pratinjau webp)
        $unduh = $this->actingAs($juri)->get(route('lomba.berkas.lihat', [$this->lomba, $pdf]));
        $unduh->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('attachment', $unduh->headers->get('Content-Disposition'));

        $baca = $this->actingAs($juri)->get(route('lomba.berkas.lihat', [$this->lomba, $pdf, 'baca' => 1]));
        $baca->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('inline', $baca->headers->get('Content-Disposition'));
        $this->assertStringContainsString('guideline-2.pdf', $baca->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("default-src 'none'", $baca->headers->get('Content-Security-Policy'));

        $this->actingAs($juri)->get(route('lomba.berkas.lihat', [$this->lomba, $pdf, 'pratinjau' => 1]))
            ->assertOk()->assertHeader('Content-Type', 'image/webp');
    }

    public function test_mode_baca_hanya_untuk_pdf(): void
    {
        $this->peserta('Rina Kartika');
        $juri = $this->juri();
        $this->setelahTenggat();
        $logo = KirimanLomba::first()->berkas()->where('jenis', 'logo')->sole();

        // Logo raster tetap pratinjau webp dengan CSP sandbox
        $res = $this->actingAs($juri)->get(route('lomba.berkas.lihat', [$this->lomba, $logo, 'baca' => 1]));
        $res->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertStringStartsWith('sandbox', $res->headers->get('Content-Security-Policy'));
    }
}
