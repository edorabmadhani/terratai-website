<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\User;
use App\Models\Wilayah;
use App\Support\PetaIndonesia;
use App\Support\Sebaran;
use App\Support\Situs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SebaranTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Pengaturan::updateOrCreate(['kunci' => 'ambang_statistik'], ['nilai' => '3']);
        Situs::lupakanCache();
        Cache::flush();
    }

    private function warga(string $kode, int $n): void
    {
        User::factory()->lengkap()->count($n)->create(['kode_wilayah' => $kode]);
    }

    public function test_ubin_kecamatan_menyala_hanya_di_atas_ambang(): void
    {
        $this->warga('33.02.27', 4);  // Purwokerto Utara: menyala
        $this->warga('33.02.04', 2);  // Rawalo: < 3 → tidak dibedakan dari kosong
        $this->warga('33.02', 3);     // data lama tanpa kecamatan
        $this->warga('33.01.01', 3);  // Kedungreja, Cilacap
        User::factory()->lengkap()->create(['kode_wilayah' => '33.02.27', 'diblokir_at' => now()]);
        User::factory()->create(['kode_wilayah' => '33.02.27']); // belum lengkap: tidak dihitung

        $data = app(Sebaran::class)->data(true);
        $banyumas = collect($data['baris'])->firstWhere('kode', '33.02');

        $this->assertSame([9, 27, 2, 3], [$banyumas['jumlah'], $banyumas['semua'], $banyumas['terisi'], $banyumas['belum_pilih']]);
        $ubin = collect($banyumas['ubin'])->keyBy('kode');
        $this->assertSame([4, 1], [$ubin['33.02.27']['jumlah'], $ubin['33.02.27']['tingkat']]);
        $this->assertSame([null, 0], [$ubin['33.02.04']['jumlah'], $ubin['33.02.04']['tingkat']], 'Rawalo tidak boleh terlihat beda dari kecamatan kosong');
        $this->assertSame([12, 2, 3], [$data['total'], $data['jumlah_kabupaten'], $data['jumlah_kecamatan']]);
        $this->assertSame(['Purwokerto Utara', 'Kedungreja'], array_column($data['teratas'], 'nama'));
    }

    public function test_peta_berpusat_di_banyumas_dan_menggabungkan_kabupaten_per_provinsi(): void
    {
        foreach (['33.02.27' => 5, '33.03.01' => 2, '33.01.01' => 2, '34.71.01' => 2, '32.73.01' => 3] as $kode => $n) {
            $this->warga($kode, $n);
        }
        $peta = app(Sebaran::class)->data(false)['peta'];
        $simpul = collect($peta['simpul'])->keyBy('kode');

        $this->assertSame(5, $peta['pusat']['jumlah'], 'Banyumas = pusat, tidak ikut Jawa Tengah');
        $this->assertSame(['33', '32', '34'], $simpul->keys()->map(fn ($k) => (string) $k)->all());
        $this->assertSame([4, 3, null], [$simpul['33']['jumlah'], $simpul['32']['jumlah'], $simpul['34']['jumlah']], 'di bawah ambang tanpa angka');
        $this->assertSame('Jawa Tengah (luar Banyumas)', $simpul['33']['nama']);
        foreach ($peta['simpul'] as $s) {
            $this->assertTrue($s['x'] > 0 && $s['x'] < PetaIndonesia::LEBAR && $s['y'] > 0 && $s['y'] < PetaIndonesia::TINGGI);
        }
    }

    public function test_setiap_provinsi_punya_titik_di_peta(): void
    {
        $kode = Wilayah::query()->whereRaw('length(kode) = 2')->pluck('kode');
        $this->assertCount(38, $kode);
        $peta = PetaIndonesia::tata($kode->mapWithKeys(fn ($k) => [$k.'.99' => 3])->all());

        $this->assertCount(38, $peta['simpul']);
    }

    public function test_beranda_publik_tanpa_kecamatan_dan_tanpa_angka_kecil_di_html(): void
    {
        $this->warga('33.02.27', 4);
        $this->warga('33.03.01', 1);

        $html = $this->get('/')->assertOk()->assertSee('Berpusat di Banyumas')->assertSee('class="peta', false)->getContent();
        $this->assertStringNotContainsString('Purwokerto Utara', $html);
        $this->assertStringContainsString('data-kode="33" data-jumlah="0"', $html, 'jumlah kecil tidak bocor lewat atribut');
        $this->assertStringContainsString('Jawa Tengah (luar Banyumas): ada anggota', $html);
        $json = $this->getJson('/sebaran.json')->assertOk()->assertJsonStructure(['versi', 'waktu', 'html'])->json('html');
        $this->assertStringNotContainsString('Purwokerto Utara', $json);
    }

    public function test_ubin_hanya_untuk_anggota_dan_tidak_membocorkan_angka_kecil(): void
    {
        $this->warga('33.02.27', 3);
        $this->warga('33.02.04', 1);

        $this->get('/saya/sebaran.json')->assertRedirect(route('masuk'));
        $html = $this->actingAs($this->anggota(atribut: ['kode_wilayah' => '34.71.01']))->get(route('saya.dasbor'))->assertSee('Sebaran anggota')->assertSee('Purwokerto Utara · 3 anggota')->getContent();
        $this->assertStringContainsString('Rawalo · belum ramai', $html);
        $this->assertStringNotContainsString('data-kode="33.02.04"', $html);
        $this->getJson('/saya/sebaran.json')->assertOk()->assertJsonPath('versi', app(Sebaran::class)->data(true)['versi']);
    }

    public function test_sebaran_tersembunyi_sebelum_ambang_statistik(): void
    {
        Pengaturan::updateOrCreate(['kunci' => 'ambang_statistik'], ['nilai' => '50']);
        Situs::lupakanCache();
        $this->warga('33.02.27', 3);

        $this->get('/')->assertSee('Peta sebaran tampil setelah 50 anggota bergabung')->assertDontSee('data-sebaran-isi', false);
        $this->get('/sebaran.json')->assertNotFound();
    }
}
