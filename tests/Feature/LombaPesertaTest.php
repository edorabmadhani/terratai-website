<?php

namespace Tests\Feature;

use App\Models\Acara;
use App\Models\BerkasKiriman;
use App\Models\JuriLomba;
use App\Models\KirimanLomba;
use App\Models\Lomba;
use App\Models\PendaftaranAcara;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Services\LayananLomba;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LombaPesertaTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private Acara $acaraLomba;

    private Lomba $lomba;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        // Seperti acara #4: "mulai" sudah lewat (pendaftaran biasa tertutup), pengumpulan masih berjalan
        $this->acaraLomba = $this->acara(['mulai_at' => now()->subDay(), 'selesai_at' => now()->addDays(7), 'harga' => 0, 'kuota' => null]);
        $this->artisan('lomba:siapkan', ['acara' => $this->acaraLomba->id]);
        $this->lomba = Lomba::first();
    }

    private function png(string $nama = 'logo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, BerkasLombaTest::pngTransparan());
    }

    private function unggah(User $u, string $jenis, ?UploadedFile $berkas = null)
    {
        return $this->actingAs($u)->post(route('lomba.berkas.unggah', $this->lomba), ['jenis' => $jenis, 'berkas' => $berkas ?? $this->png()]);
    }

    private function kirimanLengkap(User $u): KirimanLomba
    {
        $this->unggah($u, 'logo');
        $this->unggah($u, 'guideline', UploadedFile::fake()->createWithContent('guideline.pdf', "%PDF-1.4\n%%EOF"));
        $this->unggah($u, 'screenshot', $this->png('workspace.png'));
        $this->actingAs($u)->put(route('lomba.kiriman.simpan', $this->lomba), ['filosofi' => str_repeat('Teratai melambangkan tumbuh. ', 3)]);

        return KirimanLomba::where('user_id', $u->id)->firstOrFail();
    }

    public function test_halaman_publik_lomba_bisa_dibuka_tamu(): void
    {
        $this->get(route('lomba.show', $this->lomba))->assertOk()->assertSee($this->lomba->judul);
    }

    public function test_anggota_belum_terdaftar_bisa_mengirim_dan_otomatis_terdaftar(): void
    {
        $peserta = $this->anggota();

        $this->unggah($peserta, 'logo')->assertSessionHasNoErrors()->assertRedirect(route('lomba.kiriman', $this->lomba));

        $this->assertSame(1, BerkasKiriman::count());
        $this->assertSame(PendaftaranAcara::TERDAFTAR, PendaftaranAcara::where('user_id', $peserta->id)->where('acara_id', $this->acaraLomba->id)->value('status'));
    }

    public function test_kiriman_lengkap_butuh_logo_raster_guideline_screenshot_filosofi(): void
    {
        $peserta = $this->anggota();
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><circle r="4"/></svg>');
        $this->unggah($peserta, 'logo', $svg);
        $this->unggah($peserta, 'guideline', UploadedFile::fake()->createWithContent('guideline.pdf', "%PDF-1.4\n%%EOF"));
        $this->unggah($peserta, 'screenshot', $this->png('workspace.png'));
        $this->actingAs($peserta)->put(route('lomba.kiriman.simpan', $this->lomba), ['filosofi' => str_repeat('Teratai melambangkan tumbuh. ', 3)]);

        $kiriman = KirimanLomba::where('user_id', $peserta->id)->first();
        $this->assertNull($kiriman->lengkap_at, 'Logo SVG saja tidak cukup');
        $this->actingAs($peserta)->get(route('lomba.kiriman', $this->lomba))->assertSee('Logo PNG/JPG belum ada');
        Notification::assertNothingSentTo($peserta);

        $this->unggah($peserta, 'logo');

        $this->assertNotNull($kiriman->fresh()->lengkap_at);
        Notification::assertSentTo($peserta, Pemberitahuan::class, fn ($n) => $n->subjek === 'Karya sayembara logo kamu sudah lengkap');

        // Hapus lalu tambah lagi: status ikut berubah, tanda terima tidak dikirim dua kali
        $logo = BerkasKiriman::where('jenis', 'logo')->where('mime', 'image/png')->first();
        $this->actingAs($peserta)->delete(route('lomba.berkas.hapus', [$this->lomba, $logo]));
        $this->assertNull($kiriman->fresh()->lengkap_at);
        $this->unggah($peserta, 'logo');
        Notification::assertSentToTimes($peserta, Pemberitahuan::class, 1);
    }

    public function test_peserta_lain_mendapat_404_untuk_berkas_orang_lain(): void
    {
        $a = $this->anggota();
        $b = $this->anggota();
        $this->unggah($a, 'logo');
        $berkasA = BerkasKiriman::first();

        $this->actingAs($b)->get(route('lomba.berkas.lihat', [$this->lomba, $berkasA]))->assertNotFound();
        $this->actingAs($b)->get(route('lomba.berkas.lihat', [$this->lomba, $berkasA, 'pratinjau' => 1]))->assertNotFound();
        $this->actingAs($b)->delete(route('lomba.berkas.hapus', [$this->lomba, $berkasA]))->assertNotFound();
        $this->assertSame(1, BerkasKiriman::count());
        $this->actingAs($b)->get(route('lomba.kiriman', $this->lomba))->assertOk()->assertDontSee($berkasA->nama_asli);
        $this->app['auth']->logout();
        $this->get(route('lomba.berkas.lihat', [$this->lomba, $berkasA]))->assertRedirect(route('masuk'));

        $this->actingAs($a)->get(route('lomba.berkas.lihat', [$this->lomba, $berkasA]))->assertOk();
    }

    public function test_unggah_setelah_tenggat_ditolak(): void
    {
        $peserta = $this->anggota();
        $this->travelTo($this->lomba->tenggat_at->copy()->addSecond());

        $this->unggah($peserta, 'logo')->assertSessionHasErrors(['berkas' => 'Pengumpulan karya sudah ditutup.']);
        $this->actingAs($peserta)->put(route('lomba.kiriman.simpan', $this->lomba), ['filosofi' => 'x'])->assertSessionHasErrors('filosofi');

        $this->assertSame(0, BerkasKiriman::count());
        $this->assertSame([], Storage::disk('local')->allFiles('lomba'));
    }

    public function test_batas_khusus_membuka_unggah_untuk_satu_peserta_dan_menahan_dari_juri(): void
    {
        $khusus = $this->anggota();
        $lain = $this->anggota();
        $this->kirimanLengkap($lain);
        $kiriman = KirimanLomba::create(['lomba_id' => $this->lomba->id, 'user_id' => $khusus->id]);
        $kiriman->forceFill(['batas_khusus_at' => $this->lomba->tenggat_at->copy()->addHours(12)])->save();

        $this->travelTo($this->lomba->tenggat_at->copy()->addHour());
        $this->unggah($lain, 'logo')->assertSessionHasErrors(['berkas' => 'Pengumpulan karya sudah ditutup.']);
        $this->kirimanLengkap($khusus);
        $this->assertNotNull($kiriman->fresh()->lengkap_at);
        $this->assertTrue(PendaftaranAcara::where('user_id', $khusus->id)->where('status', PendaftaranAcara::TERDAFTAR)->exists());
        $this->actingAs($khusus)->get(route('lomba.kiriman', $this->lomba))->assertOk()->assertSee('Batas khusus untukmu');

        // Selama batas khusus berjalan: belum masuk penilaian juri
        $layanan = app(LayananLomba::class);
        $this->assertSame([KirimanLomba::where('user_id', $lain->id)->value('id')], $layanan->kirimanDinilai($this->lomba)->pluck('id')->all());
        $this->assertSame(1, $layanan->rekap($this->lomba)->count());

        // Setelah batas khusus lewat: tertutup, dan masuk penilaian
        $this->travelTo($this->lomba->tenggat_at->copy()->addHours(13));
        $this->unggah($khusus, 'logo')->assertSessionHasErrors(['berkas' => 'Pengumpulan karya sudah ditutup.']);
        $this->assertCount(2, $layanan->kirimanDinilai($this->lomba)->get());
    }

    public function test_dua_belas_berkas_berturut_turut_tidak_kena_throttle(): void
    {
        $peserta = $this->anggota();
        for ($i = 1; $i <= 12; $i++) {
            $this->unggah($peserta, 'lainnya', $this->png("berkas-{$i}.png"))->assertSessionHasNoErrors();
        }
        $this->unggah($peserta, 'lainnya', $this->png('ke-13.png'))->assertSessionHasErrors(['berkas' => 'Maksimal 12 berkas per kiriman. Hapus berkas yang tidak perlu dulu.']);
        $this->assertSame(12, BerkasKiriman::count());
    }

    public function test_unggah_lewat_fetch_mendapat_json(): void
    {
        $peserta = $this->anggota();

        $this->actingAs($peserta)->postJson(route('lomba.berkas.unggah', $this->lomba), ['jenis' => 'logo', 'berkas' => $this->png()])
            ->assertOk()->assertJson(['ok' => true]);
        $this->actingAs($peserta)->postJson(route('lomba.berkas.unggah', $this->lomba), ['jenis' => 'screenshot', 'berkas' => UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n%%EOF")])
            ->assertStatus(422)->assertJsonValidationErrors('berkas');
    }

    public function test_juri_tidak_bisa_mengirim_karya(): void
    {
        $juri = $this->anggota();
        JuriLomba::create(['lomba_id' => $this->lomba->id, 'email' => strtoupper($juri->email)]);

        $this->assertFalse($juri->can('kirim-lomba', $this->lomba));
        $this->unggah($juri, 'logo')->assertSessionHasErrors('berkas');
        $this->assertSame(0, BerkasKiriman::count());
    }

    public function test_halaman_berkas_memakai_csp_sandbox(): void
    {
        $peserta = $this->anggota();
        $this->unggah($peserta, 'logo');

        $res = $this->actingAs($peserta)->get(route('lomba.berkas.lihat', [$this->lomba, BerkasKiriman::first()]));

        $res->assertOk();
        $this->assertStringStartsWith('sandbox', $res->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $res->headers->get('X-Content-Type-Options'));
    }

    public function test_pendaftaran_otomatis_dicoba_lagi_bila_sebelumnya_gagal(): void
    {
        $peserta = $this->anggota();
        KirimanLomba::create(['lomba_id' => $this->lomba->id, 'user_id' => $peserta->id]);

        $this->unggah($peserta, 'logo')->assertSessionHasNoErrors();

        $this->assertSame(PendaftaranAcara::TERDAFTAR, PendaftaranAcara::where('user_id', $peserta->id)->value('status'));
    }

    public function test_pendaftaran_acara_lomba_dibuka_sampai_acara_selesai(): void
    {
        $u = $this->anggota();
        $this->get(route('acara.show', $this->acaraLomba->slug))->assertOk()->assertDontSee('Pendaftaran sudah ditutup.');
        $this->actingAs($u)->post(route('saya.acara.daftar', $this->acaraLomba->slug))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(PendaftaranAcara::TERDAFTAR, PendaftaranAcara::where('user_id', $u->id)->value('status'));

        // Setelah acara selesai: tertutup
        $this->acaraLomba->update(['selesai_at' => now()->subMinute()]);
        $this->assertFalse($this->acaraLomba->fresh()->bukaPendaftaran());
        // Acara biasa yang sudah mulai tetap tertutup
        $this->assertFalse($this->acara(['mulai_at' => now()->subDay(), 'selesai_at' => now()->addDays(7)])->bukaPendaftaran());
    }

    public function test_halaman_acara_lomba_menautkan_halaman_unggah(): void
    {
        $this->get(route('acara.show', $this->acaraLomba->slug))->assertOk()->assertSee(route('lomba.show', $this->lomba), false);
    }

    public function test_anggota_baru_kembali_ke_halaman_lomba_setelah_mengisi_survei(): void
    {
        $baru = User::factory()->create();

        $this->actingAs($baru)->get(route('lomba.kiriman', $this->lomba))->assertRedirect(route('saya.profil.awal'));
        $this->actingAs($baru)->post(route('saya.profil.simpan-awal'), $this->isianProfil())->assertRedirect(route('lomba.kiriman', $this->lomba));
    }

    public function test_simpan_filosofi_lewat_fetch_mendapat_json(): void
    {
        $peserta = $this->anggota();

        $this->actingAs($peserta)->putJson(route('lomba.kiriman.simpan', $this->lomba), ['filosofi' => 'Draf filosofi'])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('Draf filosofi', KirimanLomba::where('user_id', $peserta->id)->value('filosofi'));
    }

    public function test_dasbor_menautkan_halaman_unggah_selama_lomba_dibuka(): void
    {
        $u = $this->anggota();

        $this->actingAs($u)->get(route('saya.dasbor'))->assertOk()
            ->assertSee(route('lomba.kiriman', $this->lomba))->assertSee($this->lomba->judul);

        $this->travelTo($this->lomba->tenggat_at->copy()->addMinute());
        $this->actingAs($u)->get(route('saya.dasbor'))->assertOk()->assertDontSee(route('lomba.kiriman', $this->lomba));
    }
}
