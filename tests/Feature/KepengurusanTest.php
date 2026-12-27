<?php

namespace Tests\Feature;

use App\Api\Katalog;
use App\Models\JabatanPengurus;
use App\Models\LogAudit;
use App\Models\PeriodeKepengurusan;
use App\Models\TokenApi;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Services\LayananKepengurusan;
use App\Support\PanduanPengurus;
use App\Support\PetaSitus;
use App\Support\Survei;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Kepengurusan: undangan, RBAC per jabatan, tampil di beranda (nama + WA hanya dengan persetujuan). */
class KepengurusanTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private function periode(array $atribut = []): PeriodeKepengurusan
    {
        return PeriodeKepengurusan::create($atribut + ['nama' => '2026/2027', 'mulai' => now()->subMonth()->toDateString(), 'selesai' => now()->addYear()->toDateString()]);
    }

    /** Langsung jadikan pengurus aktif lewat layanan (undang + terima). */
    private function pengurus(string $jabatan, bool $tampil = false, bool $koordinator = true, ?PeriodeKepengurusan $periode = null, array $atribut = []): User
    {
        $periode ??= PeriodeKepengurusan::first() ?? $this->periode();
        $user = $this->anggota(atribut: $atribut);
        $j = app(LayananKepengurusan::class)->undang($this->anggota(User::SUPERADMIN), $periode, $user, $jabatan, $koordinator);
        app(LayananKepengurusan::class)->terima($j, $tampil);

        return $user->fresh();
    }

    public function test_alur_undang_terima_memberi_hak_sesuai_jabatan(): void
    {
        Notification::fake();
        $super = $this->anggota(User::SUPERADMIN);
        $calon = $this->anggota();

        $this->actingAs($super)->post(route('admin.kepengurusan.periode'), ['nama' => '2026/2027', 'mulai' => now()->subDay()->toDateString(), 'selesai' => now()->addYear()->toDateString()])->assertRedirect();
        $periode = PeriodeKepengurusan::sole();
        // Tombol undang ada di tiap kartu jabatan; pencarian tampil di kartu yang dibuka
        $this->get(route('admin.kepengurusan.index'))->assertOk()->assertSee('Undang Bendahara')->assertSee('Undang Member Care')->assertSee('name="untuk" value="bendahara"', false);
        $this->get(route('admin.kepengurusan.index', ['untuk' => 'bendahara', 'cari' => mb_substr($calon->nama, 0, 4)]))->assertOk()
            ->assertSee($calon->nama)->assertSee('name="jabatan" value="bendahara"', false)->assertDontSee('name="jabatan" value="ketua"', false);
        $this->post(route('admin.kepengurusan.undang', $periode), ['user_id' => $calon->id, 'jabatan' => 'bendahara'])->assertRedirect()->assertSessionHasNoErrors();

        $j = JabatanPengurus::sole();
        $this->assertSame(JabatanPengurus::DIUNDANG, $j->status);
        Notification::assertSentTo($calon, Pemberitahuan::class, fn ($n) => str_contains($n->subjek, 'Bendahara'));

        // Belum diterima: belum ada hak
        $this->actingAs($calon->fresh())->get(route('admin.dasbor'))->assertForbidden();
        $this->get(route('saya.dasbor'))->assertOk()->assertSee('Undangan pengurus: Bendahara');
        $this->get(route('saya.kepengurusan.show', $j))->assertOk()->assertSee('Memverifikasi pembayaran');

        $this->post(route('saya.kepengurusan.terima', $j), ['tampil_publik' => '1'])->assertRedirect();
        $calon = $calon->fresh();
        $this->assertSame(User::PENGURUS, $calon->peran);
        $this->assertSame(JabatanPengurus::AKTIF, $j->fresh()->status);

        $this->actingAs($calon)->get(route('admin.dasbor'))->assertOk();
        $this->actingAs($calon->fresh())->get(route('admin.pembayaran.index'))->assertOk();
        $this->actingAs($calon->fresh())->get(route('admin.acara.index'))->assertForbidden();
        $this->actingAs($calon->fresh())->get(route('admin.anggota.index'))->assertForbidden();
        $this->actingAs($calon->fresh())->get(route('admin.kepengurusan.index'))->assertForbidden();
        $this->assertTrue(LogAudit::where('aksi', 'kepengurusan.undang')->exists());
        $this->assertTrue(LogAudit::where('aksi', 'kepengurusan.terima')->exists());
    }

    public function test_setiap_jabatan_mendapat_hak_persis_sesuai_daftar(): void
    {
        $semuaHak = ['akses-admin', 'lihat-ringkasan', 'kelola-acara', 'kelola-konten', 'kelola-sertifikat', 'kelola-kemitraan', 'kelola-voting',
            'lihat-data-pribadi', 'kelola-pembayaran', 'kelola-anggota', 'kelola-pengaturan', 'ekspor-data', 'kelola-kepengurusan', 'lihat-audit', 'kirim-email', 'lihat-peta-minat'];
        $periode = $this->periode();
        foreach (['akademi', 'event', 'ketua'] as $kode) {
            $this->assertContains('lihat-peta-minat', JabatanPengurus::hakUntuk($kode), $kode);
        }

        foreach (array_keys(JabatanPengurus::semuaJabatan()) as $kode) {
            $u = $this->pengurus($kode, periode: $periode);
            foreach ($semuaHak as $hak) {
                $this->assertSame(in_array($hak, JabatanPengurus::hakUntuk($kode), true), $u->fresh()->can($hak), "$kode / $hak");
            }
        }
        // Hak data pribadi tidak lagi untuk semua pengurus
        $this->assertFalse($this->pengurus('kemitraan', koordinator: false, periode: $periode)->can('lihat-data-pribadi'));
    }

    public function test_beranda_menampilkan_nama_dan_wa_hanya_yang_setuju(): void
    {
        $periode = $this->periode();
        $setuju = $this->pengurus('ketua', true, periode: $periode, atribut: ['nama' => 'Bima Ketua', 'wa' => '6281234567890']);
        $tidak = $this->pengurus('event', false, periode: $periode, atribut: ['nama' => 'Sari Event', 'wa' => '6289876543210']);
        $biasa = $this->anggota(atribut: ['nama' => 'Anggota Biasa', 'wa' => '6281111222333']);

        $res = $this->get(route('beranda'))->assertOk();
        $res->assertSee('Bima Ketua')->assertSee('0812-3456-7890')->assertSee('https://wa.me/6281234567890', false);
        $res->assertDontSee('Sari Event')->assertDontSee('6289876543210')->assertDontSee('0898-7654-3210');
        $res->assertDontSee('6281111222333');

        // Ditarik dari /saya: hilang dari beranda
        $j = $setuju->jabatanBerlaku();
        $this->actingAs($setuju)->patch(route('saya.kepengurusan.tampil', $j), ['tampil_publik' => '0'])->assertRedirect();
        $this->app['auth']->logout();
        $this->get(route('beranda'))->assertDontSee('Bima Ketua')->assertDontSee('0812-3456-7890');
    }

    public function test_halaman_publik_pengurus_dan_ringkasan_beranda(): void
    {
        $this->get(route('pengurus'))->assertOk()->assertSee('Struktur kepengurusan sedang disusun');
        $this->get(route('beranda'))->assertSee(route('pengurus'), false); // link di menu situs

        $periode = $this->periode();
        $this->pengurus('ketua', true, periode: $periode, atribut: ['nama' => 'Bima Ketua', 'wa' => '6281234567890']);
        $this->pengurus('media', true, true, $periode, ['nama' => 'Rani Koordinator']);
        $this->pengurus('media', true, false, $periode, ['nama' => 'Tono Anggota Divisi', 'wa' => '6285555666777']);

        $halaman = $this->get(route('pengurus'))->assertOk();
        $halaman->assertSee('Pengurus inti')->assertSee('Divisi Media &amp; Content', false)
            ->assertSee('Bima Ketua')->assertSee('0812-3456-7890')->assertSee('Rani Koordinator')->assertSee('Tono Anggota Divisi')->assertSee('0855-5566-6777');

        // Beranda hanya ringkasan: inti + koordinator, anggota divisi di halaman /pengurus
        $this->get(route('beranda'))->assertSee('Bima Ketua')->assertSee('Rani Koordinator')->assertDontSee('Tono Anggota Divisi')->assertSee('Lihat semua pengurus');

        // Periode lalu: nama + jabatan saja, tanpa nomor
        $this->travel(2)->years();
        $riwayat = $this->get(route('pengurus'))->assertOk();
        $riwayat->assertSee('Pengurus periode sebelumnya')->assertSee('Bima Ketua')->assertDontSee('0812-3456-7890')->assertDontSee('6281234567890');
        $this->assertContains(route('pengurus'), collect(app(PetaSitus::class)->bagian('halaman'))->pluck('loc')->all());
    }

    public function test_beranda_versi_hp_hanya_menampilkan_tiga_pengurus_pertama(): void
    {
        $periode = $this->periode();
        foreach (['ketua', 'sekretaris', 'bendahara', 'event', 'media'] as $jabatan) {
            $this->pengurus($jabatan, true, periode: $periode);
        }

        // Kartu ke-4 dan seterusnya disembunyikan di HP; di halaman /pengurus semuanya tetap tampil
        $this->assertSame(2, substr_count($this->get(route('beranda'))->assertOk()->getContent(), 'max-sm:hidden'));
        $this->assertStringNotContainsString('max-sm:hidden', $this->get(route('pengurus'))->assertOk()->getContent());
    }

    public function test_menu_kepengurusan_di_saya_hanya_untuk_yang_terlibat(): void
    {
        Notification::fake();
        $biasa = $this->anggota();
        $this->actingAs($biasa)->get(route('saya.dasbor'))->assertOk()->assertDontSee(route('saya.kepengurusan.index'), false);

        $calon = $this->anggota();
        app(LayananKepengurusan::class)->undang($this->anggota(User::SUPERADMIN), $this->periode(), $calon, 'event', true);
        $this->actingAs($calon)->get(route('saya.dasbor'))->assertSee(route('saya.kepengurusan.index'), false);
        $this->get(route('saya.kepengurusan.index'))->assertOk()->assertSee('Koordinator Event')->assertSee('Menunggu jawaban');
        $this->actingAs($biasa)->get(route('saya.kepengurusan.index'))->assertOk()->assertSee('Belum ada undangan atau jabatan')->assertDontSee('Koordinator Event');
    }

    public function test_beranda_tanpa_pengurus_tidak_menampilkan_bagian_kepengurusan(): void
    {
        $this->get(route('beranda'))->assertOk()->assertDontSee('id="kepengurusan"', false);
    }

    public function test_sekretaris_boleh_undang_divisi_tapi_tidak_ketua(): void
    {
        $periode = $this->periode();
        $sekretaris = $this->pengurus('sekretaris', periode: $periode);
        $calon = $this->anggota();

        $this->actingAs($sekretaris)->post(route('admin.kepengurusan.undang', $periode), ['user_id' => $calon->id, 'jabatan' => 'ketua'])->assertForbidden();
        $this->actingAs($sekretaris->fresh())->post(route('admin.kepengurusan.undang', $periode), ['user_id' => $calon->id, 'jabatan' => 'media', 'koordinator' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue(JabatanPengurus::where('user_id', $calon->id)->where('jabatan', 'media')->exists());

        $ketua = $this->pengurus('ketua', periode: $periode);
        $calon2 = $this->anggota();
        $this->actingAs($ketua)->post(route('admin.kepengurusan.undang', $periode), ['user_id' => $calon2->id, 'jabatan' => 'event'])->assertSessionHasNoErrors();
        // Tidak bisa mencopot diri sendiri lewat panel
        $this->actingAs($ketua->fresh())->patch(route('admin.kepengurusan.copot', $ketua->jabatanBerlaku()), ['alasan' => 'coba copot diri'])->assertForbidden();
    }

    public function test_syarat_undangan_dan_kursi_inti_tunggal(): void
    {
        $super = $this->anggota(User::SUPERADMIN);
        $periode = $this->periode();
        $anak = $this->anggota(atribut: ['rentang_usia' => Survei::DI_BAWAH_18]);
        $diblokir = $this->anggota(atribut: ['diblokir_at' => now()]);
        $belumLengkap = User::factory()->create();

        $this->actingAs($super);
        foreach ([$anak, $diblokir, $belumLengkap] as $u) {
            $this->post(route('admin.kepengurusan.undang', $periode), ['user_id' => $u->id, 'jabatan' => 'event'])->assertSessionHasErrors('user_id');
        }

        $this->post(route('admin.kepengurusan.undang', $periode), ['user_id' => $this->anggota()->id, 'jabatan' => 'bendahara'])->assertSessionHasNoErrors();
        $this->post(route('admin.kepengurusan.undang', $periode), ['user_id' => $this->anggota()->id, 'jabatan' => 'bendahara'])->assertSessionHasErrors('jabatan');
        // Anggota divisi boleh banyak, koordinator hanya satu
        $this->post(route('admin.kepengurusan.undang', $periode), ['user_id' => $this->anggota()->id, 'jabatan' => 'event', 'koordinator' => '1'])->assertSessionHasNoErrors();
        $this->post(route('admin.kepengurusan.undang', $periode), ['user_id' => $this->anggota()->id, 'jabatan' => 'event', 'koordinator' => '1'])->assertSessionHasErrors('jabatan');
        $this->post(route('admin.kepengurusan.undang', $periode), ['user_id' => $this->anggota()->id, 'jabatan' => 'event'])->assertSessionHasNoErrors();
        $this->post(route('admin.kepengurusan.undang', $periode), ['user_id' => $this->anggota()->id, 'jabatan' => 'event'])->assertSessionHasNoErrors();
        $this->get(route('admin.kepengurusan.index'))->assertOk()->assertSee('Koordinator')->assertSee('Anggota divisi')->assertSee('Batalkan undangan')
            // Kursi inti yang sudah terisi tidak menawarkan undangan lagi; divisi tetap bisa menambah anggota
            ->assertDontSee('Undang Bendahara')->assertSee('Undang Event');
    }

    public function test_undangan_hanya_untuk_yang_diundang_dan_kedaluwarsa_tidak_bisa_diterima(): void
    {
        Notification::fake();
        $periode = $this->periode();
        $calon = $this->anggota();
        $j = app(LayananKepengurusan::class)->undang($this->anggota(User::SUPERADMIN), $periode, $calon, 'media', true);

        $this->actingAs($this->anggota())->get(route('saya.kepengurusan.show', $j))->assertForbidden();
        $this->actingAs($this->anggota())->post(route('saya.kepengurusan.terima', $j))->assertForbidden();

        $this->travel(JabatanPengurus::MASA_UNDANGAN_HARI + 1)->days();
        $this->actingAs($calon)->post(route('saya.kepengurusan.terima', $j))->assertSessionHasErrors('undangan');
        $this->assertSame(User::ANGGOTA, $calon->fresh()->peran);
        $this->assertFalse($calon->fresh()->can('akses-admin'));
    }

    public function test_copot_mundur_dan_periode_selesai_mencabut_hak(): void
    {
        $periode = $this->periode(['selesai' => now()->addDays(3)->toDateString()]);
        $super = $this->anggota(User::SUPERADMIN);

        $dicopot = $this->pengurus('event', periode: $periode);
        $this->actingAs($super)->patch(route('admin.kepengurusan.copot', $dicopot->jabatanBerlaku()), ['alasan' => 'Tidak aktif lagi'])->assertRedirect();
        $this->assertSame(User::ANGGOTA, $dicopot->fresh()->peran);
        $this->assertFalse($dicopot->fresh()->can('akses-admin'));

        $mundur = $this->pengurus('media', periode: $periode);
        $this->actingAs($mundur)->post(route('saya.kepengurusan.mundur', $mundur->jabatanBerlaku()))->assertRedirect(route('saya.dasbor'));
        $this->assertFalse($mundur->fresh()->can('akses-admin'));
        $this->assertTrue(LogAudit::where('aksi', 'kepengurusan.mundur')->exists());

        // Periode selesai: hak langsung hilang, peran diturunkan oleh tugas harian
        $bendahara = $this->pengurus('bendahara', true, periode: $periode, atribut: ['nama' => 'Dewi Bendahara']);
        $this->assertTrue($bendahara->can('kelola-pembayaran'));
        $this->travel(5)->days();
        $this->assertFalse($bendahara->fresh()->can('kelola-pembayaran'));
        $this->app['auth']->logout();
        $this->get(route('beranda'))->assertDontSee('Dewi Bendahara');
        $this->artisan('kepengurusan:sinkron')->assertSuccessful();
        $this->assertSame(User::ANGGOTA, $bendahara->fresh()->peran);
    }

    public function test_peran_pengurus_lama_tanpa_jabatan_tetap_punya_hak_lama(): void
    {
        $lama = $this->anggota(User::PENGURUS);
        $this->assertTrue($lama->can('kelola-acara'));
        $this->assertTrue($lama->can('lihat-data-pribadi'));
        $this->assertFalse($lama->can('kelola-pembayaran'));
        $this->assertFalse($lama->can('kelola-kepengurusan'));
    }

    public function test_sertifikat_hanya_untuk_pemegang_hak_sertifikat(): void
    {
        $this->assertFalse($this->pengurus('sekretaris')->can('kelola-sertifikat'));
        $this->assertTrue($this->pengurus('event', koordinator: false)->can('kelola-sertifikat'));
        $this->assertSame([], array_diff(JabatanPengurus::HAK['event'], ['kelola-acara', 'kelola-sertifikat', 'lihat-data-pribadi', 'kelola-lomba', 'lihat-peta-minat']));

        // Hak acara tanpa hak sertifikat: halaman peserta terbuka, tombol & rute sertifikat tertutup
        $this->app['router']->getRoutes()->refreshNameLookups();
        $rute = $this->app['router']->getRoutes();
        $this->assertContains('can:kelola-sertifikat', $rute->getByName('admin.sertifikat.terbitkan')->gatherMiddleware());
        $this->assertContains('can:kelola-sertifikat', $rute->getByName('admin.sertifikat.cabut')->gatherMiddleware());
        $this->assertSame('kelola-sertifikat', Katalog::cari('terbitkan_sertifikat')->gate);
        $this->assertSame('kelola-sertifikat', Katalog::cari('cabut_sertifikat')->gate);
    }

    public function test_bendahara_bisa_ekspor_pembayaran_tanpa_data_anggota(): void
    {
        $bendahara = $this->pengurus('bendahara');
        $this->actingAs($bendahara)->get(route('admin.pembayaran.ekspor'))->assertOk();
        $this->actingAs($bendahara)->get(route('admin.anggota.ekspor'))->assertForbidden();
    }

    public function test_ketua_bisa_blokir_anggota_biasa_saja(): void
    {
        $ketua = $this->pengurus('ketua');
        $anggota = $this->anggota();
        $pengurusLain = $this->pengurus('media', koordinator: false);

        $this->assertTrue($ketua->can('blokir', $anggota));
        $this->assertFalse($ketua->can('blokir', $pengurusLain));
        $this->assertFalse($ketua->can('blokir', $this->anggota(User::ADMIN)));
        $this->assertFalse($this->pengurus('sekretaris')->can('blokir', $anggota));
        $this->assertFalse($ketua->can('ubah-peran', [$anggota, User::PENGURUS]));

        $this->actingAs($ketua)->patch(route('admin.anggota.blokir', $anggota), ['blokir' => 1])->assertRedirect();
        $this->assertNotNull($anggota->fresh()->diblokir_at);
    }

    public function test_admin_tidak_bisa_turunkan_pemegang_jabatan_lewat_peran(): void
    {
        $admin = $this->anggota(User::ADMIN);
        $media = $this->pengurus('media');
        $this->assertFalse($admin->can('ubah-peran', [$media, User::ANGGOTA]));

        $this->actingAs($admin)->patch(route('admin.anggota.peran', $media), ['peran' => User::ANGGOTA])->assertForbidden();
        $this->assertSame(User::PENGURUS, $media->fresh()->peran);
    }

    public function test_copot_mencabut_token_panel_tapi_bukan_token_ai(): void
    {
        $media = $this->pengurus('media');
        [$panel] = TokenApi::terbitkan($media, 'Panel', ['baca', 'konten'], 30);
        $ai = TokenApi::forceCreate(['user_id' => $media->id, 'nama' => 'PWT AI', 'hash' => hash('sha256', 'x'), 'awalan' => 'kaip_xxxxxxx', 'izin' => ['ai'], 'kedaluwarsa_at' => now()->addHour()]);
        $this->assertNotEmpty($panel->fresh()->izin);

        app(LayananKepengurusan::class)->akhiri($media->jabatan()->first(), 'Tidak aktif lagi');

        $this->assertNotNull($panel->fresh()->dicabut_at);
        $this->assertNull($ai->fresh()->dicabut_at);
    }

    public function test_email_kemitraan_ke_ketua_dan_divisi_kemitraan(): void
    {
        $this->assertSame([], array_diff(['kelola-kemitraan'], JabatanPengurus::HAK['kemitraan']));
        $ketua = $this->pengurus('ketua');
        $kemitraan = $this->pengurus('kemitraan', koordinator: false);
        $media = $this->pengurus('media');
        Notification::fake();

        $this->post(route('kemitraan.kirim'), [
            'jejak' => Crypt::encryptString((string) now()->subMinute()->timestamp), 'situs_web' => '',
            'nama' => 'Bu Sari', 'lembaga' => 'SMK Contoh', 'jenis_lembaga' => 'Sekolah', 'email' => 'sari@sekolah.test',
            'wa' => '0812-3456-7890', 'kebutuhan' => ['kelas'], 'pesan' => 'Kami ingin kelas AI untuk 40 guru bulan depan.', 'setuju' => '1',
        ])->assertRedirect();

        Notification::assertSentTo([$ketua, $kemitraan], Pemberitahuan::class);
        Notification::assertNotSentTo($media, Pemberitahuan::class);
    }

    public function test_panduan_pengurus_sesuai_jabatan(): void
    {
        foreach (array_keys(JabatanPengurus::semuaJabatan()) as $kode) {
            $this->assertNotEmpty(PanduanPengurus::tugas($kode), "Tugas {$kode} belum ditulis");
        }
        foreach (PanduanPengurus::CARA as $hak => $cara) {
            $this->assertArrayHasKey($hak, JabatanPengurus::KETERANGAN_HAK);
            if ($cara['rute']) {
                $this->assertTrue(Route::has($cara['rute']), $cara['rute']);
            }
        }

        $bendahara = $this->pengurus('bendahara');
        $this->actingAs($bendahara)->get(route('admin.panduan'))->assertOk()
            ->assertSee('Bendahara · periode')->assertSee('Memeriksa bukti transfer')->assertSee('Tab Antrean refund')
            ->assertDontSee('Terbitkan sertifikat');
        $this->actingAs($bendahara)->get(route('admin.dasbor'))->assertSee(route('admin.panduan'), false);

        // Calon pengurus melihat tugas jabatan sebelum menerima undangan
        $calon = $this->anggota();
        $j = app(LayananKepengurusan::class)->undang($this->anggota(User::SUPERADMIN), PeriodeKepengurusan::first(), $calon, 'event', true);
        $this->actingAs($calon)->get(route('saya.kepengurusan.show', $j))->assertOk()->assertSee('Tugas Koordinator Event')->assertSee('Merencanakan dan membuat acara');
        $this->get(route('admin.panduan'))->assertForbidden();
    }
}
