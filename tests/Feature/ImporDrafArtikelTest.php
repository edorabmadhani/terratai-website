<?php

namespace Tests\Feature;

use App\Models\Artikel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ImporDrafArtikelTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = sys_get_temp_dir().'/impor-draf-'.uniqid();
        File::makeDirectory($this->folder.'/gambar', 0755, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        File::deleteDirectory(public_path('foto/unggahan'));
        parent::tearDown();
    }

    private function tulisan(string $nama, string $judul, string $ringkasan, string $kategori = 'produktivitas'): void
    {
        $isi = "## Pembuka\n\n".str_repeat('Kalimat isi tulisan tentang AI yang cukup panjang untuk lolos validasi. ', 6)."\n\n- butir satu\n- butir dua";
        File::put("{$this->folder}/{$nama}", "---\njudul: \"{$judul}\"\nringkasan: {$ringkasan}\nkategori: {$kategori}\nikon: bot\n---\n{$isi}\n");
    }

    public function test_impor_membuat_draf_dengan_sampul_dan_aman_diulang(): void
    {
        $edo = $this->anggota(atribut: ['email' => 'penulis@contoh.test']);
        $this->tulisan('01-satu.md', 'AI untuk UMKM: Cara Hemat Waktu', str_repeat('Ringkasan tulisan pertama tentang AI. ', 3));
        $this->tulisan('02-dua.md', 'Apa Itu LLM? Dijelaskan Sederhana', str_repeat('Ringkasan tulisan kedua tentang LLM. ', 3), '');
        $g = imagecreatetruecolor(1600, 900);
        imagejpeg($g, "{$this->folder}/gambar/01.jpg");

        $this->artisan('blog:impor-draf', ['folder' => $this->folder, '--penulis' => 'penulis@contoh.test', '--uji' => true])->assertSuccessful();
        $this->assertSame(0, Artikel::count(), 'mode uji tidak menyimpan');

        $this->artisan('blog:impor-draf', ['folder' => $this->folder, '--penulis' => 'penulis@contoh.test'])->assertSuccessful();
        $this->artisan('blog:impor-draf', ['folder' => $this->folder, '--penulis' => 'penulis@contoh.test'])->assertSuccessful();

        $this->assertSame(2, Artikel::count(), 'impor ulang tidak menggandakan');
        $satu = Artikel::where('judul', 'AI untuk UMKM: Cara Hemat Waktu')->firstOrFail();
        $this->assertSame([Artikel::DRAF, $edo->id, 'produktivitas'], [$satu->status, $satu->user_id, $satu->kategori]);
        $this->assertStringStartsWith('/foto/unggahan/', $satu->foto_sampul);
        $this->assertFileExists(public_path($satu->foto_sampul));
        $this->assertNull(Artikel::where('judul', 'Apa Itu LLM? Dijelaskan Sederhana')->value('foto_sampul'));
        $this->assertNull(Artikel::where('judul', 'Apa Itu LLM? Dijelaskan Sederhana')->value('kategori'));
        $this->get('/blog/'.$satu->slug)->assertNotFound();
        $this->assertDatabaseHas('log_audit', ['aksi' => 'artikel.impor_draf']);
    }

    public function test_berkas_tidak_valid_dilaporkan_dan_penulis_wajib_ada(): void
    {
        $this->anggota(atribut: ['email' => 'penulis@contoh.test']);
        $this->tulisan('01-pendek.md', 'Judul yang cukup panjang', 'Terlalu pendek');

        $this->artisan('blog:impor-draf', ['folder' => $this->folder, '--penulis' => 'tidak-ada@contoh.test'])->assertFailed();
        $this->artisan('blog:impor-draf', ['folder' => $this->folder, '--penulis' => 'penulis@contoh.test'])->assertFailed();
        $this->assertSame(0, Artikel::count());
    }

    public function test_draf_asli_lolos_validasi(): void
    {
        $this->anggota(atribut: ['email' => 'penulis@contoh.test']);

        $this->artisan('blog:impor-draf', ['folder' => 'database/konten/artikel-awal', '--penulis' => 'penulis@contoh.test', '--uji' => true])
            ->expectsOutputToContain('Uji: 15 draf, 0 gagal.')->assertSuccessful();
    }
}
