<?php

namespace Tests\Unit;

use App\Support\Csv;
use App\Support\Minat;
use App\Support\Rupiah;
use App\Support\Statistik;
use App\Support\Survei;
use App\Support\TeksRingan;
use PHPUnit\Framework\TestCase;

class PendukungTest extends TestCase
{
    public function test_kategori_minat_mencakup_semua_kategori_survei(): void
    {
        $survei = file_get_contents(__DIR__.'/../../docs/buat-form-survei-komunitas-ai.gs');

        // Semua kategori survei lama tetap ada (slug tersimpan di data anggota), ditambah kategori baru
        $this->assertCount(13, Minat::semua());
        preg_match_all("/'\\d+\\. ([^']+)'/", $survei, $m);
        $label = array_column(Minat::semua(), 'label');
        foreach ($m[1] as $kategoriSurvei) {
            $this->assertContains($kategoriSurvei, $label, "kategori survei '{$kategoriSurvei}' hilang");
        }
        $this->assertArrayHasKey('jaringan-keamanan', Minat::semua());
    }

    public function test_rupiah_memakai_titik_ribuan(): void
    {
        $this->assertSame('Rp75.000', Rupiah::format(75000));
        $this->assertSame('Rp0', Rupiah::format(0));
    }

    public function test_kelas_tinggi_batang_selalu_kelipatan_lima_dan_minimal_lima_persen(): void
    {
        $this->assertSame('h-[100%]', Statistik::kelasTinggi(40, 40));
        $this->assertSame('h-[50%]', Statistik::kelasTinggi(20, 40));
        $this->assertSame('h-[5%]', Statistik::kelasTinggi(0, 40));
        $this->assertSame('h-[5%]', Statistik::kelasTinggi(0, 0));
    }

    public function test_teks_ringan_meng_escape_html_mentah(): void
    {
        $html = TeksRingan::html("<script>alert(1)</script>\n\n**tebal** <b>x</b>");

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('<strong>tebal</strong>', $html);
    }

    public function test_teks_ringan_hanya_menerima_tautan_aman(): void
    {
        $this->assertStringContainsString('<a href="/acara">', TeksRingan::html('[acara](/acara)'));
        $this->assertStringContainsString('rel="noopener nofollow"', TeksRingan::html('[situs](https://contoh.id)'));
        $this->assertStringNotContainsString('<a', TeksRingan::html('[klik](javascript:alert(1))'));
        // "//host" sebenarnya tautan eksternal tanpa skema: tidak boleh dianggap internal
        $this->assertStringNotContainsString('<a', TeksRingan::html('[x](//jahat.example)'));
        $this->assertStringNotContainsString('" onmouseover', TeksRingan::html('[x](https://a.id/"onmouseover="alert(1))'));
    }

    public function test_teks_ringan_membuat_subjudul_dan_daftar(): void
    {
        $html = TeksRingan::html("## Materi\n\n- satu\n- dua\n\n1. a\n2. b");

        $this->assertStringContainsString('<h2>Materi</h2>', $html);
        $this->assertStringContainsString('<ul><li>satu</li><li>dua</li></ul>', $html);
        $this->assertStringContainsString('<ol><li>a</li><li>b</li></ol>', $html);
    }

    public function test_tidak_ada_view_yang_mencampur_php_sebaris_dan_blok(): void
    {
        // Blade salah mengurai @php(...) bila berkas yang sama punya blok @php ... @endphp (halaman 500)
        $berkas = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__.'/../../resources/views'));
        foreach ($berkas as $f) {
            if ($f->isFile() && str_ends_with($f->getFilename(), '.blade.php')) {
                $isi = file_get_contents($f->getPathname());
                $this->assertFalse(str_contains($isi, '@php(') && str_contains($isi, '@endphp'), 'Campuran @php di '.$f->getFilename());
            }
        }
    }

    public function test_csv_menetralkan_formula_excel(): void
    {
        $this->assertSame("'=SUM(A1)", Csv::aman('=SUM(A1)'));
        $this->assertSame("'@cmd", Csv::aman('@cmd'));
        $this->assertSame('-5', Csv::aman('-5'));
        $this->assertSame('Rina', Csv::aman('Rina'));
    }

    public function test_normalisasi_wa_dan_instagram(): void
    {
        $this->assertSame('6281234567890', Survei::normalWa('0812-3456-7890'));
        $this->assertSame('6281234567890', Survei::normalWa('+62 812 3456 7890'));
        $this->assertSame('namaku', Survei::normalInstagram('@NamaKu'));
        $this->assertSame('nama.ku', Survei::normalInstagram('https://www.instagram.com/nama.ku/?hl=id'));
        $this->assertNull(Survei::normalInstagram(' '));
    }

    public function test_kode_aplikasi_tidak_memanggil_env_langsung(): void
    {
        // Setelah `config:cache` di produksi, env() di luar config/ bernilai null (proksi Cloudflare, docroot, dsb. diam-diam mati)
        foreach (['app', 'bootstrap', 'routes', 'resources/views'] as $folder) {
            $berkas = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__.'/../../'.$folder));
            foreach ($berkas as $f) {
                if ($f->isFile() && str_ends_with($f->getFilename(), '.php') && ! str_contains($f->getPathname(), 'bootstrap/cache')) {
                    $this->assertDoesNotMatchRegularExpression('/(?<![\w>:])env\(/', file_get_contents($f->getPathname()), 'env() dipanggil di '.$f->getPathname());
                }
            }
        }
    }
}
