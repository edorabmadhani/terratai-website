<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\Pemberitahuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MintaDomisiliTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    public function test_email_hanya_ke_yang_belum_memilih_kecamatan_dan_tidak_terkirim_dua_kali(): void
    {
        Notification::fake();
        $lama = $this->anggota(atribut: ['kode_wilayah' => '33.02']);
        $kosong = $this->anggota(atribut: ['kode_wilayah' => null]);
        $sudah = $this->anggota(atribut: ['kode_wilayah' => '33.02.27']);
        $impor = User::factory()->create(['kode_wilayah' => '33.02']);
        $impor->forceFill(['diimpor_at' => now()])->save();
        $diblokir = $this->anggota(atribut: ['kode_wilayah' => '33.02', 'diblokir_at' => now()]);
        $belumIsi = User::factory()->create();

        $this->artisan('anggota:minta-domisili', ['--uji' => true])->expectsOutputToContain('Penerima: 3 (1 akun impor')->assertSuccessful();
        Notification::assertNothingSent();

        $this->artisan('anggota:minta-domisili')->assertSuccessful();
        $this->artisan('anggota:minta-domisili')->expectsOutputToContain('Penerima: 0')->assertSuccessful();

        foreach ([$lama, $kosong] as $u) {
            Notification::assertSentToTimes($u, Pemberitahuan::class, 1);
            Notification::assertSentTo($u, Pemberitahuan::class, fn ($n) => str_starts_with($n->subjek, 'Perbarui domisilimu') && $n->tautan === route('saya.profil'));
        }
        Notification::assertSentTo($impor, Pemberitahuan::class, fn ($n) => str_starts_with($n->subjek, 'Lengkapi profilmu') && $n->tautan === route('saya.profil.awal'));
        foreach ([$sudah, $diblokir, $belumIsi] as $u) {
            Notification::assertNotSentTo($u, Pemberitahuan::class);
        }
    }
}
