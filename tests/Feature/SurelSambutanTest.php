<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\Situs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SurelSambutanTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_anggota_baru_dapat_email_sambutan_sekali_saat_profil_pertama_lengkap(): void
    {
        Pengaturan::updateOrCreate(['kunci' => 'wa_grup_url'], ['nilai' => 'https://chat.whatsapp.com/RahasiaGrup123']);
        Situs::lupakanCache();
        $this->acara(['judul' => 'Meetup Sambutan']);
        $baru = User::factory()->create(['email' => 'baru@gmail.com']);

        $this->actingAs($baru)->post(route('saya.profil.simpan-awal'), $this->isianProfil())->assertRedirect(route('saya.dasbor'));
        $this->post(route('saya.profil.simpan-awal'), $this->isianProfil());
        $this->put(route('saya.profil.update'), $this->isianProfil(['bio' => 'Ubah bio']));

        Notification::assertSentToTimes($baru, Pemberitahuan::class, 1);
        Notification::assertSentTo($baru, Pemberitahuan::class, function (Pemberitahuan $n) use ($baru) {
            $teks = implode("\n", $n->toMail($baru)->introLines);

            return str_starts_with($n->subjek, 'Selamat datang di ')
                && $n->tautan === route('saya.dasbor')
                && str_contains($teks, 'Meetup Sambutan')
                && str_contains($teks, 'grup WhatsApp anggota')
                && ! str_contains($teks, 'RahasiaGrup123');
        });
        $this->assertNotNull($baru->fresh()->disambut_at);
    }

    public function test_akun_impor_dapat_sambutan_saat_mengonfirmasi_dan_anggota_lama_tidak(): void
    {
        $impor = User::factory()->create(['email' => 'impor@gmail.com']);
        $impor->forceFill(['diimpor_at' => now()->subDay()])->save();
        $lama = $this->anggota();

        $this->actingAs($impor)->post(route('saya.profil.simpan-awal'), $this->isianProfil())->assertRedirect(route('saya.dasbor'));
        $this->actingAs($lama)->put(route('saya.profil.update'), $this->isianProfil(['bio' => 'Bio baru']));

        Notification::assertSentToTimes($impor, Pemberitahuan::class, 1);
        Notification::assertNotSentTo($lama, Pemberitahuan::class);
    }

    public function test_perintah_kirim_sambutan_hanya_ke_anggota_aktif_yang_belum_disambut_dan_tidak_mengulang(): void
    {
        $belum = $this->anggota();
        $sudah = $this->anggota(atribut: ['disambut_at' => now()->subDay()]);
        $impor = User::factory()->create();
        $impor->forceFill(['diimpor_at' => now()])->save();
        $diblokir = $this->anggota(atribut: ['diblokir_at' => now()]);

        $this->artisan('anggota:kirim-sambutan', ['--uji' => true])->expectsOutputToContain('Penerima: 1')->assertSuccessful();
        Notification::assertNothingSent();

        $this->artisan('anggota:kirim-sambutan')->assertSuccessful();
        $this->artisan('anggota:kirim-sambutan')->expectsOutputToContain('Penerima: 0')->assertSuccessful();

        Notification::assertSentToTimes($belum, Pemberitahuan::class, 1);
        foreach ([$sudah, $impor, $diblokir] as $u) {
            Notification::assertNotSentTo($u, Pemberitahuan::class);
        }
        $this->assertDatabaseHas('log_audit', ['aksi' => 'anggota.kirim_sambutan']);
    }
}
