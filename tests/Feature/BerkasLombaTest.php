<?php

namespace Tests\Feature;

use App\Models\BerkasKiriman;
use App\Models\KirimanLomba;
use App\Models\Lomba;
use App\Services\BerkasLomba;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class BerkasLombaTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private KirimanLomba $kiriman;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $acara = $this->acara(['mulai_at' => now()->addDay(), 'selesai_at' => now()->addDays(7)]);
        $this->artisan('lomba:siapkan', ['acara' => $acara->id]);
        $this->kiriman = KirimanLomba::create(['lomba_id' => Lomba::first()->id, 'user_id' => $this->anggota()->id]);
    }

    /** PNG transparan 40×20 asli (bukan hasil fake()->image) agar sha256 bisa dibandingkan. */
    public static function pngTransparan(): string
    {
        $g = imagecreatetruecolor(40, 20);
        imagesavealpha($g, true);
        imagefill($g, 0, 0, imagecolorallocatealpha($g, 0, 0, 0, 127));
        imagefilledrectangle($g, 5, 5, 15, 15, imagecolorallocate($g, 200, 30, 30));
        ob_start();
        imagepng($g);

        return (string) ob_get_clean();
    }

    public function test_svg_berskrip_disimpan_tanpa_skrip(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" onload="x()"><script>alert(1)</script><circle cx="5" cy="5" r="4" fill="red"/></svg>';
        $berkas = app(BerkasLomba::class)->simpan($this->kiriman, UploadedFile::fake()->createWithContent('logo.svg', $svg), 'logo');

        $isi = Storage::disk('local')->get($berkas->path);
        $this->assertStringNotContainsString('script', $isi);
        $this->assertStringNotContainsString('onload', $isi);
        $this->assertStringContainsString('circle', $isi);
        $this->assertStringStartsWith('lomba/'.$this->kiriman->lomba_id.'/', $berkas->path);
    }

    public function test_pdf_palsu_ditolak(): void
    {
        $this->expectException(ValidationException::class);
        app(BerkasLomba::class)->simpan($this->kiriman, UploadedFile::fake()->createWithContent('guideline.pdf', self::pngTransparan()), 'guideline');
    }

    public function test_pdf_asli_diterima(): void
    {
        $berkas = app(BerkasLomba::class)->simpan($this->kiriman, UploadedFile::fake()->createWithContent('guideline.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF"), 'guideline');

        $this->assertSame('application/pdf', $berkas->mime);
        $this->assertNull($berkas->pratinjau);
    }

    public function test_format_di_luar_jenis_ditolak(): void
    {
        $this->expectException(ValidationException::class);
        app(BerkasLomba::class)->simpan($this->kiriman, UploadedFile::fake()->createWithContent('shot.pdf', "%PDF-1.4\n%%EOF"), 'screenshot');
    }

    public function test_png_disimpan_asli_dan_punya_pratinjau_webp(): void
    {
        $png = self::pngTransparan();
        $berkas = app(BerkasLomba::class)->simpan($this->kiriman, UploadedFile::fake()->createWithContent('Logo Rina.png', $png), 'logo');

        $this->assertSame(hash('sha256', $png), hash('sha256', Storage::disk('local')->get($berkas->path)));
        $this->assertSame(hash('sha256', $png), $berkas->sha256);
        $this->assertStringEndsWith('.webp', $berkas->pratinjau);
        $this->assertTrue(Storage::disk('local')->exists($berkas->pratinjau));
        $this->assertSame('Logo Rina.png', $berkas->nama_asli);
        $this->assertStringNotContainsString('Rina', $berkas->path);
    }

    public function test_berkas_dihapus_bila_simpan_db_gagal(): void
    {
        BerkasKiriman::creating(fn () => throw new RuntimeException('disk I/O error'));

        try {
            app(BerkasLomba::class)->simpan($this->kiriman, UploadedFile::fake()->createWithContent('logo.png', self::pngTransparan()), 'logo');
            $this->fail('Seharusnya melempar exception.');
        } catch (RuntimeException $e) {
            $this->assertSame('disk I/O error', $e->getMessage());
        }
        $this->assertSame([], Storage::disk('local')->allFiles('lomba'));
    }

    public function test_hapus_membersihkan_berkas_dan_pratinjau(): void
    {
        $layanan = app(BerkasLomba::class);
        $berkas = $layanan->simpan($this->kiriman, UploadedFile::fake()->createWithContent('logo.png', self::pngTransparan()), 'logo');

        $layanan->hapus($berkas);

        $this->assertSame([], Storage::disk('local')->allFiles('lomba'));
        $this->assertSame(0, BerkasKiriman::count());
    }

    public function test_baris_tidak_dibuat_bila_tulis_berkas_gagal(): void
    {
        $asli = Storage::disk('local');
        $tiruan = \Mockery::mock($asli)->makePartial();
        $tiruan->shouldReceive('put')->andReturnFalse();
        Storage::set('local', $tiruan);

        try {
            app(BerkasLomba::class)->simpan($this->kiriman, UploadedFile::fake()->createWithContent('logo.png', self::pngTransparan()), 'logo');
            $this->fail('Seharusnya melempar exception.');
        } catch (RuntimeException) {
        }
        $this->assertSame(0, BerkasKiriman::count());
    }

    public function test_polyglot_html_bernama_png_ditolak(): void
    {
        $this->expectException(ValidationException::class);
        app(BerkasLomba::class)->simpan($this->kiriman, UploadedFile::fake()->createWithContent('logo.png', '<html><script>alert(1)</script></html>'), 'logo');
    }

    public function test_svg_foreignobject_dan_tautan_luar_dibuang(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><foreignObject><body xmlns="http://www.w3.org/1999/xhtml"><iframe src="https://jahat.test"></iframe></body></foreignObject>'
            .'<image xlink:href="https://jahat.test/x.png"/><a href="javascript:alert(1)"><rect width="5" height="5"/></a></svg>';
        $berkas = app(BerkasLomba::class)->simpan($this->kiriman, UploadedFile::fake()->createWithContent('logo.svg', $svg), 'logo');

        $isi = Storage::disk('local')->get($berkas->path);
        $this->assertStringNotContainsString('foreignObject', $isi);
        $this->assertStringNotContainsString('jahat.test', $isi);
        $this->assertStringNotContainsString('javascript:', $isi);
    }

    public function test_pdf_disajikan_sebagai_unduhan(): void
    {
        $layanan = app(BerkasLomba::class);
        $berkas = $layanan->simpan($this->kiriman, UploadedFile::fake()->createWithContent('guideline.pdf', "%PDF-1.4\n%%EOF"), 'guideline');

        $this->assertStringStartsWith('attachment', $layanan->respons($berkas)->headers->get('Content-Disposition'));
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('guideline.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF");
    }

    public function test_pdf_dibaca_di_halaman_tanpa_sandbox_tapi_tidak_bisa_dibingkai_situs_lain(): void
    {
        $berkas = app(BerkasLomba::class)->simpan($this->kiriman, $this->pdf(), 'guideline');

        $respons = app(BerkasLomba::class)->responsBaca($berkas, 'guideline-1.pdf');

        $this->assertSame('application/pdf', $respons->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline', $respons->headers->get('Content-Disposition'));
        $this->assertStringContainsString('guideline-1.pdf', $respons->headers->get('Content-Disposition'));
        $csp = $respons->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('sandbox', $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("default-src 'none'", $csp);
        $this->assertSame('nosniff', $respons->headers->get('X-Content-Type-Options'));
    }

    public function test_pdf_memakai_pratinjau_dari_peramban_yang_disimpan_ulang_sebagai_webp(): void
    {
        $pratinjau = UploadedFile::fake()->createWithContent('halaman-1.png', self::pngTransparan());

        $berkas = app(BerkasLomba::class)->simpan($this->kiriman, $this->pdf(), 'guideline', $pratinjau);

        $this->assertNotNull($berkas->pratinjau);
        $this->assertStringEndsWith('-p.webp', $berkas->pratinjau);
        Storage::disk('local')->assertExists($berkas->pratinjau);
        $this->assertSame('image/webp', app(BerkasLomba::class)->respons($berkas, true)->headers->get('Content-Type'));
    }

    public function test_pratinjau_pdf_palsu_diabaikan_berkas_tetap_tersimpan(): void
    {
        $palsu = UploadedFile::fake()->createWithContent('halaman-1.png', '<html><script>alert(1)</script></html>');

        $berkas = app(BerkasLomba::class)->simpan($this->kiriman, $this->pdf(), 'guideline', $palsu);

        $this->assertNull($berkas->pratinjau);
        $this->assertSame([$berkas->path], Storage::disk('local')->files('lomba/'.$this->kiriman->lomba_id));
    }

    public function test_pratinjau_kiriman_peramban_diabaikan_untuk_gambar(): void
    {
        // PNG/JPG: pratinjau selalu dibuat server dari berkas asli, bukan dari kiriman peramban
        $lain = imagecreatetruecolor(300, 300);
        ob_start();
        imagepng($lain);
        $pratinjauLain = UploadedFile::fake()->createWithContent('lain.png', (string) ob_get_clean());

        $berkas = app(BerkasLomba::class)->simpan($this->kiriman, UploadedFile::fake()->createWithContent('logo.png', self::pngTransparan()), 'logo', $pratinjauLain);

        [$lebar] = getimagesize(Storage::disk('local')->path($berkas->pratinjau));
        $this->assertSame(40, $lebar);
    }
}
