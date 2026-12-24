<?php

namespace Tests\Feature;

use App\Models\MinatAnggota;
use App\Models\PeriodeKepengurusan;
use App\Models\User;
use App\Services\LayananKepengurusan;
use App\Support\PetaMinat;
use App\Support\Survei;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Halaman Peta minat (divisi Akademi): akses, privasi, saringan. Hitungannya diuji di PetaMinatHitungTest. */
class PetaMinatTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private function periode(): PeriodeKepengurusan
    {
        return PeriodeKepengurusan::first() ?? PeriodeKepengurusan::create(['nama' => '2026/2027', 'mulai' => now()->subMonth()->toDateString(), 'selesai' => now()->addYear()->toDateString()]);
    }

    private function pengurus(string $jabatan): User
    {
        $user = $this->anggota();
        $j = app(LayananKepengurusan::class)->undang($this->anggota(User::SUPERADMIN), $this->periode(), $user, $jabatan, true);
        app(LayananKepengurusan::class)->terima($j, false);

        return $user->fresh();
    }

    /** @param list<array{0: string, 1: string, 2: bool}> $minat [kategori, level, prioritas] */
    private function orang(array $atribut, array $minat): User
    {
        $u = User::factory()->lengkap()->create($atribut);
        foreach ($minat as [$kategori, $level, $prioritas]) {
            MinatAnggota::create(['user_id' => $u->id, 'kategori' => $kategori, 'level' => $level, 'prioritas' => $prioritas]);
        }

        return $u;
    }

    public function test_hanya_akademi_event_ketua_yang_bisa_membuka(): void
    {
        foreach (['akademi' => 200, 'event' => 200, 'ketua' => 200, 'media' => 403, 'bendahara' => 403, 'member-care' => 403] as $kode => $status) {
            $this->actingAs($this->pengurus($kode))->get(route('admin.peta-minat'))->assertStatus($status);
        }
    }

    public function test_menu_peta_minat_hanya_untuk_pemegang_hak(): void
    {
        $this->actingAs($this->pengurus('akademi'))->get(route('admin.dasbor'))->assertSee(route('admin.peta-minat'), false);
        $this->actingAs($this->pengurus('media'))->get(route('admin.dasbor'))->assertDontSee(route('admin.peta-minat'), false);
    }

    public function test_halaman_menampilkan_nama_tanpa_kontak(): void
    {
        $this->orang(['nama' => 'Sinta Prompt', 'email' => 'sinta@contoh.id', 'wa' => '6281299990001', 'instagram' => 'https://instagram.com/sinta'], [['konten-medsos', 'menengah', true]]);
        $res = $this->actingAs($this->pengurus('akademi'))->get(route('admin.peta-minat', ['kategori' => 'konten-medsos', 'level' => 'menengah']))->assertOk();
        $res->assertSee('Sinta Prompt')->assertDontSee('sinta@contoh.id')->assertDontSee('6281299990001')->assertDontSee('0812-9999-0001')->assertDontSee('instagram.com/sinta');
    }

    public function test_anak_tampil_nama_publik_tanpa_profesi_dan_wilayah(): void
    {
        $this->orang(['nama' => 'Dimas Anak Sekolah', 'rentang_usia' => Survei::DI_BAWAH_18, 'profesi' => 'Pelajar', 'kode_wilayah' => '33.02.27'], [['pendidikan', 'pemula', true]]);
        $akademi = $this->pengurus('akademi');
        $res = $this->actingAs($akademi)->get(route('admin.peta-minat', ['kategori' => 'pendidikan']))->assertOk();
        $res->assertSee('Dimas (anggota pelajar)')->assertDontSee('Dimas Anak Sekolah');
        // "Purwokerto Utara" dan "Pelajar" juga ada di pilihan saringan, jadi periksa baris anak itu saja
        preg_match('#<tr data-baris-anggota>(?:(?!</tr>).)*Dimas(?:(?!</tr>).)*</tr>#s', $res->getContent(), $baris);
        $this->assertNotEmpty($baris);
        $this->assertStringNotContainsString('Purwokerto', $baris[0]);
        $this->assertStringNotContainsString('Pelajar', $baris[0]);
        $this->actingAs($akademi)->get(route('admin.peta-minat', ['kategori' => 'pendidikan', 'wilayah' => '33.02.27']))->assertOk()->assertDontSee('Dimas');
    }

    public function test_tautan_detail_anggota_hanya_untuk_pemegang_data_pribadi(): void
    {
        $u = $this->orang([], [['coding-aplikasi', 'lanjut', true]]);
        $q = ['kategori' => 'coding-aplikasi'];
        $this->actingAs($this->pengurus('akademi'))->get(route('admin.peta-minat', $q))->assertOk()->assertDontSee(route('admin.anggota.show', $u), false);
        $this->actingAs($this->pengurus('event'))->get(route('admin.peta-minat', $q))->assertOk()->assertSee(route('admin.anggota.show', $u), false);
    }

    public function test_saringan_aneh_dan_kelompok_kosong_tidak_galat(): void
    {
        $akademi = $this->pengurus('akademi');
        $this->actingAs($akademi)->get('/admin/peta-minat?kategori=x&level=ahli&wilayah=../x&hari=1&usia=bayi&prioritas=ya')->assertOk();
        // Query berbentuk array ditolak middleware global KueriSkalar (400), bukan 500
        $this->actingAs($akademi)->get('/admin/peta-minat?kategori[]=x&hari[]=1')->assertStatus(400);
        $this->actingAs($akademi)->get(route('admin.peta-minat', ['kategori' => 'etika-hukum', 'level' => 'lanjut']))->assertOk()->assertSee('0 orang');
    }

    public function test_paginasi_membawa_saringan(): void
    {
        foreach (range(1, PetaMinat::PER_HALAMAN + 1) as $i) {
            $this->orang(['hari' => ['Jumat']], [['video-audio', 'pemula', false]]);
        }
        $this->actingAs($this->pengurus('akademi'))->get(route('admin.peta-minat', ['kategori' => 'video-audio', 'hari' => 'Jumat']))
            ->assertOk()->assertSee('hari=Jumat', false)->assertSee('page=2', false);
    }

    public function test_ringkasan_minat_hanya_menampilkan_wa_ke_pemegang_data_pribadi(): void
    {
        $u = $this->orang(['nama' => 'Calon Pemateri', 'wa' => '6281277770001', 'bersedia_pemateri' => 'ya'], [['coding-aplikasi', 'lanjut', true]]);
        $this->actingAs($this->pengurus('media'))->get(route('admin.minat'))->assertOk()
            ->assertSee('Calon Pemateri')->assertDontSee('6281277770001')->assertDontSee(route('admin.anggota.show', $u->id), false);
        $this->actingAs($this->anggota(User::ADMIN))->get(route('admin.minat'))->assertSee('6281277770001')->assertSee(route('admin.anggota.show', $u->id), false);
    }
}
