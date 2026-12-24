<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wilayah as ModelWilayah;
use App\Support\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DomisiliWilayahTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    public function test_data_kemendagri_termuat_lengkap_dan_bertingkat(): void
    {
        $this->assertSame(38, ModelWilayah::whereNull('induk')->count());
        $this->assertSame(514, ModelWilayah::whereRaw('length(kode) = 5')->count());
        $this->assertSame(7285, ModelWilayah::whereRaw('length(kode) = 8')->count());
        $this->assertSame('Kabupaten Banyumas', Wilayah::nama('33.02'));
        $this->assertSame('Purwokerto Utara', Wilayah::nama('33.02.27'));
    }

    public function test_endpoint_anak_wilayah_untuk_pilihan_bertingkat(): void
    {
        $this->getJson('/wilayah/33.json')->assertOk()->assertJsonFragment(['kode' => '33.02', 'nama' => 'Kabupaten Banyumas'])
            ->assertHeader('Cache-Control', 'max-age=604800, public');
        $kecamatan = $this->getJson('/wilayah/33.02.json')->assertOk()->json();
        $this->assertCount(27, $kecamatan);
        $this->assertSame('Ajibarang', $kecamatan[0]['nama'], 'urut abjad');
        $this->get('/wilayah/99.json')->assertNotFound();
        $this->get('/wilayah/33.02.27.json')->assertNotFound();
    }

    public function test_profil_menyimpan_kecamatan_dan_publik_hanya_melihat_kabupaten(): void
    {
        $u = User::factory()->create(['username' => 'rina-kartika']);

        $this->actingAs($u)->post(route('saya.profil.simpan-awal'), $this->isianProfil(['kecamatan' => '33.02.04', 'tampil_di_direktori' => '1']))
            ->assertRedirect(route('saya.dasbor'));

        $u->refresh();
        $this->assertSame(['33.02.04', 'Banyumas (luar Purwokerto)'], [$u->kode_wilayah, $u->domisili], 'area peta diturunkan otomatis');
        $this->get('/anggota/rina-kartika')->assertOk()->assertSee('Banyumas')->assertDontSee('Rawalo');
        $this->actingAs($this->anggota(User::PENGURUS))->get(route('admin.anggota.show', $u))->assertSee('Rawalo, Kabupaten Banyumas, Jawa Tengah');
    }

    public function test_kecamatan_purwokerto_tampil_sebagai_purwokerto(): void
    {
        $u = $this->anggota(atribut: ['kode_wilayah' => '33.02.25', 'tampil_di_direktori' => true]);

        $this->assertSame(['Purwokerto', 'Purwokerto'], [$u->domisili, $u->wilayahPublik()]);
        $this->assertSame('Kota Semarang', Wilayah::labelPublik('33.74.01'));
        $this->assertSame('Jakarta Selatan', Wilayah::labelPublik('31.74.01'));
    }

    public function test_kecamatan_harus_milik_kabupaten_dan_kabupaten_milik_provinsi(): void
    {
        $u = User::factory()->create();

        $this->actingAs($u)->post(route('saya.profil.simpan-awal'), $this->isianProfil(['kecamatan' => '33.03.01']))
            ->assertSessionHasErrors(['kecamatan' => 'Pilih kecamatan yang ada di kabupaten/kota tersebut.']);
        $this->post(route('saya.profil.simpan-awal'), $this->isianProfil(['provinsi' => '34']))->assertSessionHasErrors('kabupaten');
        $this->post(route('saya.profil.simpan-awal'), $this->isianProfil(['kecamatan' => '']))->assertSessionHasErrors('kecamatan');
        $this->assertNull($u->fresh()->kode_wilayah);
    }

    public function test_tanpa_javascript_kirim_ulang_memunculkan_tingkat_berikutnya(): void
    {
        $u = User::factory()->create();

        $this->actingAs($u)->from(route('saya.profil.awal'))
            ->post(route('saya.profil.simpan-awal'), $this->isianProfil(['provinsi' => '34', 'kabupaten' => '', 'kecamatan' => '']));
        $this->get(route('saya.profil.awal'))->assertSee('<option value="34.71" >Kota Yogyakarta</option>', false);

        $this->post(route('saya.profil.simpan-awal'), $this->isianProfil(['provinsi' => '34', 'kabupaten' => '34.71', 'kecamatan' => '']));
        $this->get(route('saya.profil.awal'))->assertSee('value="34.71.01"', false);
    }

    public function test_data_lama_tanpa_kecamatan_tetap_tampil_dan_diminta_melengkapi(): void
    {
        $lama = $this->anggota(atribut: ['tampil_di_direktori' => true, 'username' => 'anggota-lama']);
        DB::table('users')->where('id', $lama->id)->update(['domisili' => 'Purwokerto', 'kode_wilayah' => null]);
        (require database_path('migrations/2026_11_20_000300_isi_kode_wilayah_dari_domisili_lama.php'))->up();

        $lama->refresh();
        $this->assertSame(['33.02', 'Purwokerto', 'Purwokerto'], [$lama->kode_wilayah, $lama->domisili, $lama->wilayahPublik()]);
        $this->actingAs($lama)->get(route('saya.profil'))
            ->assertSee('<option value="33.02" selected>Kabupaten Banyumas</option>', false)
            ->assertSee('<option value="">Pilih kecamatan</option>', false)->assertSee('<option value="33.02.27" >Purwokerto Utara</option>', false);
    }

    public function test_direktori_bisa_disaring_per_kabupaten(): void
    {
        $this->anggota(atribut: ['nama' => 'Warga Purwokerto', 'kode_wilayah' => '33.02.27', 'tampil_di_direktori' => true]);
        $this->anggota(atribut: ['nama' => 'Warga Cilacap', 'kode_wilayah' => '33.01.01', 'tampil_di_direktori' => true]);

        $this->get('/anggota')->assertSee('<option value="33.01" >Cilacap</option>', false)->assertSee('<option value="33.02" >Banyumas</option>', false);
        $this->get('/anggota?kota=33.02')->assertSee('Warga Purwokerto')->assertDontSee('Warga Cilacap');
        $this->get('/anggota?kota=bukan-kode')->assertOk()->assertSee('Warga Cilacap');
    }

    public function test_cari_cepat_lintas_tingkat_dengan_peringkat(): void
    {
        $hasil = $this->getJson('/wilayah/cari.json?q=purwokerto ut')->assertOk()->json();
        $this->assertSame(['kode' => '33.02.27', 'nama' => 'Purwokerto Utara', 'keterangan' => 'Kabupaten Banyumas, Jawa Tengah', 'tingkat' => 'Kecamatan'], $hasil[0]);

        $banyumas = $this->getJson('/wilayah/cari.json?q=banyumas')->json();
        $this->assertSame(['33.02', 'Kabupaten'], [$banyumas[0]['kode'], $banyumas[0]['tingkat']], 'kabupaten bernama sama didahulukan');
        $this->assertSame('33.02.11', $banyumas[1]['kode'], 'lalu kecamatan Banyumas');

        $this->assertSame('34.71', $this->getJson('/wilayah/cari.json?q=kota yogya')->json('0.kode'));
        $this->assertSame('Provinsi', $this->getJson('/wilayah/cari.json?q=jawa tengah')->json('0.tingkat'));
        $this->assertSame('33.02.04', $this->getJson('/wilayah/cari.json?q=rawalo banyumas')->json('0.kode'), 'kata kedua cocok lewat nama induk');
    }

    public function test_cari_cepat_aman_dari_masukan_aneh(): void
    {
        $this->getJson('/wilayah/cari.json?q=a')->assertOk()->assertExactJson([]);
        $this->getJson('/wilayah/cari.json?q=%25%25')->assertOk()->assertExactJson([]);
        $this->getJson('/wilayah/cari.json?q='.urlencode("purwo'; drop table wilayah;--"))->assertOk();
        $this->assertSame(7837, ModelWilayah::count());
        $this->assertLessThanOrEqual(15, count($this->getJson('/wilayah/cari.json?q=ka')->json()));
    }

    public function test_kotak_cari_ada_di_form_dan_tersembunyi_tanpa_javascript(): void
    {
        $this->actingAs(User::factory()->create())->get(route('saya.profil.awal'))
            ->assertSee('data-wilayah-cari hidden', false)->assertSee('role="combobox"', false);
    }
}
