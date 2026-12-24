<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirektoriAjakanTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    public function test_direktori_menampilkan_jumlah_tanpa_membuka_data_yang_belum_setuju(): void
    {
        $this->anggota(atribut: ['nama' => 'Tampil Satu', 'tampil_di_direktori' => true]);
        $this->anggota(atribut: ['nama' => 'Sembunyi Dua', 'tampil_di_direktori' => false]);
        User::factory()->create(['nama' => 'Impor Tiga', 'diimpor_at' => now()]);

        $this->get('/anggota')
            ->assertSeeInOrder(['<strong>1</strong> anggota tampil di sini', '<strong>2</strong> anggota lain belum menampilkan profilnya'], false)
            ->assertSee('Tampil Satu')->assertDontSee('Sembunyi Dua')->assertDontSee('Impor Tiga')
            ->assertSee('Gabung &amp; tampilkan profilmu', false);
    }

    public function test_anggota_tersembunyi_bisa_tampil_dengan_satu_klik(): void
    {
        $u = $this->anggota(atribut: ['nama' => 'Rina Sembunyi', 'username' => 'rina-sembunyi', 'tampil_di_direktori' => false]);

        $this->actingAs($u)->get('/saya')->assertSee('Profilmu belum tampil di direktori anggota');
        $this->get('/anggota')->assertSee('Tampilkan profil saya');

        $this->patch(route('saya.direktori'))->assertRedirect()->assertSessionHas('status');
        $this->assertTrue($u->fresh()->tampil_di_direktori);
        $this->get('/anggota')->assertSee('Rina Sembunyi');
        $this->get('/saya')->assertDontSee('Profilmu belum tampil di direktori anggota');
    }

    public function test_anggota_di_bawah_18_tidak_bisa_tampil_dan_tidak_diajak(): void
    {
        $anak = $this->anggota(atribut: ['rentang_usia' => 'Di bawah 18', 'tampil_di_direktori' => false]);

        $this->actingAs($anak)->get('/saya')->assertDontSee('Profilmu belum tampil di direktori anggota');
        $this->patch(route('saya.direktori'))->assertSessionHasErrors('direktori');
        $this->assertFalse($anak->fresh()->tampil_di_direktori);
    }

    public function test_tamu_tidak_bisa_memakai_tombol_tampilkan(): void
    {
        $this->patch(route('saya.direktori'))->assertRedirect(route('masuk'));
    }
}
