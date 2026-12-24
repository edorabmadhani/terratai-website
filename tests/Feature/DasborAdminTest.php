<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ringkasan admin: rincian keanggotaan (bukan hanya anggota aktif). */
class DasborAdminTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    public function test_rincian_keanggotaan_menghitung_semua_jenis_akun(): void
    {
        $admin = $this->anggota(User::ADMIN);
        $this->anggota();
        User::factory()->count(2)->create(); // login, survei belum diisi
        User::factory()->create(['diimpor_at' => now()->subDays(10), 'nama' => 'Impor Belum Konfirmasi']);
        $this->anggota(atribut: ['diblokir_at' => now()]);

        $this->actingAs($admin)->get(route('admin.dasbor'))->assertOk()
            ->assertSeeInOrder(['Keanggotaan', 'Aktif (profil lengkap)', '2', 'Sudah login, survei belum diisi', '2', 'Impor Google Form, belum konfirmasi', '1', 'Diblokir', '1', 'Total akun', '6'])
            ->assertSee('Bergabung per hari');

        // Filter "belum lengkap" di daftar anggota tidak mencampur akun impor (angkanya sama dengan panel)
        $this->get(route('admin.anggota.index', ['status' => 'belum-lengkap']))->assertOk()->assertDontSee('Impor Belum Konfirmasi');
    }

    public function test_anggota_biasa_tidak_bisa_membuka_ringkasan_admin(): void
    {
        $this->actingAs($this->anggota())->get(route('admin.dasbor'))->assertForbidden();
    }
}
