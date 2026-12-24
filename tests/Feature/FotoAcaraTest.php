<?php

namespace Tests\Feature;

use App\Models\FotoAcara;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Foto kegiatan acara: unggah (form biasa & per foto lewat JSON), tampil publik, hapus beserta berkasnya. */
class FotoAcaraTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    protected function tearDown(): void
    {
        foreach (FotoAcara::all() as $f) {
            foreach ([$f->path, $f->mini] as $p) {
                @unlink(public_path(ltrim($p, '/')));
            }
        }
        parent::tearDown();
    }

    private function berkas(): string
    {
        return public_path(ltrim(FotoAcara::latest('id')->value('path'), '/'));
    }

    public function test_pengurus_mengunggah_beberapa_foto_dan_tampil_di_halaman_acara(): void
    {
        $acara = $this->acara(['mulai_at' => now()->subDays(2), 'selesai_at' => now()->subDays(2)->addHours(2)]);

        $this->actingAs($this->anggota(User::PENGURUS))->post(route('admin.acara.foto.simpan', $acara), [
            'foto' => [UploadedFile::fake()->image('meetup-1.jpg', 2000, 1500), UploadedFile::fake()->image('meetup-2.png', 800, 800)],
        ])->assertRedirect()->assertSessionHas('status', '2 foto ditambahkan.');

        $f = FotoAcara::firstOrFail();
        $this->assertMatchesRegularExpression('#^/foto/unggahan/[a-z0-9]{24}\.webp$#', $f->path);
        $this->assertFileExists(public_path(ltrim($f->mini, '/')));
        $this->assertSame([480, 360], [$f->lebar, $f->tinggi], 'versi mini sisi terpanjang 480');
        $this->get($acara->url())->assertOk()->assertSee('Foto kegiatan · 2 foto')->assertSee($f->mini)
            ->assertSee('data-lightbox', false)->assertSee('href="'.$f->path.'"', false)->assertDontSee('target="_blank" rel="noopener" class="block overflow-hidden', false);
        $this->assertDatabaseHas('log_audit', ['aksi' => 'acara.foto_tambah']);
    }

    public function test_unggah_per_foto_lewat_json_untuk_tempel_dari_clipboard(): void
    {
        $acara = $this->acara();

        $res = $this->actingAs($this->anggota(User::PENGURUS))->postJson(route('admin.acara.foto.simpan', $acara), [
            'foto' => [UploadedFile::fake()->image('image.png', 1200, 900)],
        ])->assertCreated()->assertJsonPath('success', true);

        $this->assertSame(FotoAcara::value('mini'), $res->json('data.0.mini'));
        $this->postJson(route('admin.acara.foto.simpan', $acara), ['foto' => [UploadedFile::fake()->create('catatan.pdf', 10, 'application/pdf')]])
            ->assertUnprocessable()->assertJsonValidationErrors('foto.0');
        $this->assertSame(1, FotoAcara::count());
    }

    public function test_anggota_biasa_tidak_bisa_mengunggah_atau_menghapus(): void
    {
        $acara = $this->acara();
        $this->actingAs($this->anggota(User::PENGURUS))->post(route('admin.acara.foto.simpan', $acara), ['foto' => [UploadedFile::fake()->image('a.jpg')]]);
        $foto = FotoAcara::firstOrFail();

        $anggota = $this->anggota();
        $this->actingAs($anggota)->get(route('admin.acara.foto', $acara))->assertForbidden();
        $this->post(route('admin.acara.foto.simpan', $acara), ['foto' => [UploadedFile::fake()->image('b.jpg')]])->assertForbidden();
        $this->delete(route('admin.acara.foto.hapus', $foto))->assertForbidden();
        $this->assertSame(1, FotoAcara::count());
    }

    public function test_hapus_foto_menghapus_berkas_penuh_dan_mini(): void
    {
        $acara = $this->acara();
        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->post(route('admin.acara.foto.simpan', $acara), ['foto' => [UploadedFile::fake()->image('a.jpg')]]);
        $foto = FotoAcara::firstOrFail();
        $penuh = $this->berkas();
        $mini = public_path(ltrim($foto->mini, '/'));

        $this->get(route('admin.acara.foto', $acara))->assertOk()->assertSee($foto->mini)->assertSee('Tempel dari clipboard');
        $this->delete(route('admin.acara.foto.hapus', $foto))->assertRedirect()->assertSessionHas('status', 'Foto dihapus.');

        $this->assertSame(0, FotoAcara::count());
        $this->assertFileDoesNotExist($penuh);
        $this->assertFileDoesNotExist($mini);
        $this->get($acara->url())->assertDontSee('Foto kegiatan ·');
    }

    private function jpegDengan(string $sisip = '', string $ekor = ''): UploadedFile
    {
        $g = imagecreatetruecolor(2400, 1600);
        for ($i = 0; $i < 4000; $i++) { // tekstur agar ukuran mirip foto, bukan bidang polos
            imagefilledrectangle($g, random_int(0, 2400), random_int(0, 1600), random_int(0, 2400), random_int(0, 1600), imagecolorallocate($g, random_int(0, 255), random_int(0, 255), random_int(0, 255)));
        }
        ob_start();
        imagejpeg($g, null, 95);
        $isi = (string) ob_get_clean();
        $berkas = tempnam(sys_get_temp_dir(), 'uji').'.jpg';
        file_put_contents($berkas, substr($isi, 0, 2).$sisip.substr($isi, 2).$ekor);

        return new UploadedFile($berkas, '../../shell.php.jpg', 'image/jpeg', null, true);
    }

    public function test_foto_dikompres_ulang_ke_webp_tanpa_exif_gps_dan_tanpa_kode_sisipan(): void
    {
        $exif = "Exif\0\0GPS-RAHASIA-LAT-7.42-LON-109.24";
        $berkas = $this->jpegDengan("\xFF\xE1".pack('n', strlen($exif) + 2).$exif, '<?php system($_GET["c"]); ?>');
        $asli = $berkas->getSize();

        $this->actingAs($this->anggota(User::PENGURUS))->postJson(route('admin.acara.foto.simpan', $this->acara()), ['foto' => [$berkas]])->assertCreated();

        $f = FotoAcara::firstOrFail();
        foreach (['penuh' => $f->path, 'mini' => $f->mini] as $versi => $path) {
            $isi = file_get_contents(public_path(ltrim($path, '/')));
            $this->assertStringStartsWith('RIFF', $isi, "{$versi}: WebP hasil encode ulang");
            $this->assertStringNotContainsString('<?php', $isi, $versi);
            $this->assertStringNotContainsString('GPS-RAHASIA', $isi, $versi);
        }
        $this->assertMatchesRegularExpression('#^/foto/unggahan/[a-z0-9]{24}\.webp$#', $f->path, 'nama acak, bukan nama asli');
        $this->assertLessThan($asli, filesize(public_path(ltrim($f->path, '/'))), 'lebih kecil dari aslinya');
        $this->assertSame([1600, 1067], array_slice(getimagesize(public_path(ltrim($f->path, '/'))), 0, 2));
    }

    public function test_berkas_berbahaya_ditolak_tanpa_galat_server(): void
    {
        $acara = $this->acara();
        $this->actingAs($this->anggota(User::PENGURUS));
        $baris = str_repeat("\x00".str_repeat("\x00", 20000 * 3), 50);
        $potong = fn (string $t, string $d) => pack('N', strlen($d)).$t.$d.pack('N', crc32($t.$d));
        $bom = "\x89PNG\r\n\x1a\n".$potong('IHDR', pack('NNCCCCC', 20000, 20000, 8, 2, 0, 0, 0)).$potong('IDAT', gzcompress($baris, 9)).$potong('IEND', '');

        foreach ([
            UploadedFile::fake()->createWithContent('foto.jpg', '<?php echo 1; ?>'),
            UploadedFile::fake()->createWithContent('gambar.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('halaman.html', '<html><script>alert(1)</script></html>'),
            UploadedFile::fake()->image('animasi.gif'),
            UploadedFile::fake()->createWithContent('bom.png', $bom), // header 20.000 × 20.000 piksel
        ] as $berkas) {
            $this->postJson(route('admin.acara.foto.simpan', $acara), ['foto' => [$berkas]])->assertUnprocessable();
        }
        $this->assertSame(0, FotoAcara::count());
    }

    public function test_batas_foto_per_acara(): void
    {
        $acara = $this->acara();
        foreach (range(1, FotoAcara::MAKS_PER_ACARA) as $i) {
            $acara->dokumentasi()->create(['path' => "/foto/unggahan/x{$i}.webp", 'mini' => "/foto/unggahan/m-x{$i}.webp", 'lebar' => 480, 'tinggi' => 360]);
        }

        $this->actingAs($this->anggota(User::PENGURUS))->postJson(route('admin.acara.foto.simpan', $acara), ['foto' => [UploadedFile::fake()->image('a.jpg')]])
            ->assertUnprocessable();
        $this->assertSame(FotoAcara::MAKS_PER_ACARA, FotoAcara::count());
    }
}
