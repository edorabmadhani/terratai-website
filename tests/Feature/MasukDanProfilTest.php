<?php

namespace Tests\Feature;

use App\Models\Karya;
use App\Models\PendaftaranAcara;
use App\Models\User;
use App\Support\Minat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as UserGoogle;
use Tests\TestCase;

class MasukDanProfilTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private function googleKembali(string $email, string $id = 'g-123', string $nama = 'Rina Kartika', ?bool $terverifikasi = true): void
    {
        config(['services.google.client_id' => 'x', 'services.google.client_secret' => 'y']);
        $g = (new UserGoogle)->setRaw($terverifikasi === null ? [] : ['email_verified' => $terverifikasi])->map([
            'id' => $id, 'name' => $nama, 'email' => $email, 'avatar' => 'https://lh3.googleusercontent.com/a/foto',
        ]);
        Socialite::shouldReceive('driver->user')->andReturn($g);
    }

    public function test_tombol_google_nonaktif_tanpa_kredensial(): void
    {
        config(['services.google.client_id' => null]);
        $this->get('/masuk')->assertOk()->assertSee('belum diaktifkan');
        $this->get('/masuk/google')->assertNotFound();
    }

    public function test_email_google_tanpa_tanda_terverifikasi_ditolak(): void
    {
        foreach ([false, null] as $terverifikasi) {
            $this->googleKembali('rina@contoh.test', terverifikasi: $terverifikasi);

            $this->get('/masuk/google/callback')->assertRedirect(route('masuk'))
                ->assertSessionHasErrors(['masuk' => 'Email akun Google belum terverifikasi.']);
            $this->assertGuest();
        }
        $this->assertSame(0, User::where('email', 'rina@contoh.test')->count());
    }

    public function test_masuk_google_pertama_membuat_akun_lalu_diarahkan_ke_profil_awal(): void
    {
        $this->googleKembali('Rina@Contoh.test');

        $this->get('/masuk/google/callback')->assertRedirect(route('saya.profil.awal'));

        $u = User::where('email', 'rina@contoh.test')->firstOrFail();
        $this->assertSame('g-123', $u->google_id);
        $this->assertSame(User::ANGGOTA, $u->peran);
        $this->assertSame('rina-kartika', $u->username);
        $this->assertAuthenticatedAs($u);
        // Fitur anggota tertutup sampai profil lengkap
        $this->get('/saya')->assertRedirect(route('saya.profil.awal'));
    }

    public function test_masuk_google_menyambungkan_akun_dengan_email_yang_sama(): void
    {
        $lama = $this->anggota(atribut: ['email' => 'lama@contoh.test', 'google_id' => null]);
        $this->googleKembali('lama@contoh.test', 'g-999');

        $this->get('/masuk/google/callback')->assertRedirect(route('saya.dasbor'));
        $this->assertSame('g-999', $lama->fresh()->google_id);
        $this->assertSame(1, User::count());
    }

    public function test_akun_diblokir_tidak_bisa_masuk_dan_sesi_aktif_dikeluarkan(): void
    {
        $u = $this->anggota(atribut: ['email' => 'blok@contoh.test']);
        $u->forceFill(['diblokir_at' => now()])->save();
        $this->googleKembali('blok@contoh.test', $u->google_id);

        $this->get('/masuk/google/callback')->assertRedirect(route('masuk'));
        $this->assertGuest();

        $this->actingAs($u)->get('/saya')->assertRedirect(route('masuk'));
        $this->assertGuest();
    }

    public function test_tautan_masuk_cli_bertanda_tangan_dan_sekali_pakai(): void
    {
        $u = $this->anggota(atribut: ['email' => 'cli@contoh.test']);
        Artisan::call('masuk:tautan', ['email' => 'cli@contoh.test']);
        $url = trim(explode("\n", Artisan::output())[0]);

        $this->get($url)->assertRedirect(route('saya.dasbor'));
        $this->assertAuthenticatedAs($u);
        $this->post('/keluar');
        $this->get($url)->assertForbidden();
        // Tanpa tanda tangan ditolak
        $this->get('/masuk/tautan/'.$u->id)->assertForbidden();
    }

    public function test_survei_profil_disimpan_dan_dinormalkan(): void
    {
        $u = User::factory()->create();

        $this->actingAs($u)->post(route('saya.profil.simpan-awal'), $this->isianProfil())->assertRedirect(route('saya.dasbor'));

        $u->refresh();
        $this->assertNotNull($u->profil_lengkap_at);
        $this->assertNotNull($u->setuju_privasi_at);
        $this->assertSame('6281234567890', $u->wa);
        $this->assertSame('rina.k', $u->instagram);
        $this->assertSame(['ChatGPT', 'Canva AI'], $u->tools);
        $this->assertSame(['bisnis-umkm' => 'menengah', 'konten-medsos' => 'pemula'], $u->minat()->orderBy('kategori')->pluck('level', 'kategori')->all());
        $this->assertTrue($u->minat()->where('kategori', 'konten-medsos')->value('prioritas'));
    }

    public function test_survei_minat_dicentang_dulu_baru_level(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get(route('saya.profil.awal'))->assertSee('name="minati[otomasi-agent]"', false)->assertDontSee('Tidak minat');

        // Bentuk kiriman form baru: kotak tak dicentang = 0. Level yang tersisa di kategori tak dicentang diabaikan.
        $minati = array_fill_keys(Minat::slug(), '0');
        $isian = $this->isianProfil([
            'minati' => ['otomasi-agent' => '1', 'konten-medsos' => '1'] + $minati,
            'minat' => ['otomasi-agent' => 'lanjut', 'konten-medsos' => 'pemula', 'desain-gambar' => 'pemula'],
            'prioritas' => ['otomasi-agent'],
        ]);
        $this->post(route('saya.profil.simpan-awal'), $isian)->assertRedirect(route('saya.dasbor'));

        $this->assertSame(['konten-medsos' => 'pemula', 'otomasi-agent' => 'lanjut'], $u->minat()->orderBy('kategori')->pluck('level', 'kategori')->all());
    }

    public function test_survei_minat_dicentang_tanpa_level_ditolak(): void
    {
        $u = User::factory()->create();
        $isian = $this->isianProfil([
            'minati' => ['otomasi-agent' => '1', 'konten-medsos' => '1'] + array_fill_keys(Minat::slug(), '0'),
            'minat' => ['konten-medsos' => 'pemula'],
            'prioritas' => ['konten-medsos'],
        ]);

        $this->actingAs($u)->post(route('saya.profil.simpan-awal'), $isian)
            ->assertSessionHasErrors(['minat.otomasi-agent' => 'Pilih level untuk setiap kategori yang kamu centang (atau hapus centangnya).']);
        $this->assertNull($u->fresh()->profil_lengkap_at);
    }

    public function test_survei_menolak_isian_tidak_valid(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u);

        $this->post(route('saya.profil.simpan-awal'), $this->isianProfil(['setuju_privasi' => null]))->assertSessionHasErrors('setuju_privasi');
        $this->post(route('saya.profil.simpan-awal'), $this->isianProfil(['wa' => '12345']))->assertSessionHasErrors('wa');
        $this->post(route('saya.profil.simpan-awal'), $this->isianProfil(['prioritas' => ['etika-hukum']]))->assertSessionHasErrors('prioritas.0');
        $this->post(route('saya.profil.simpan-awal'), $this->isianProfil(['prioritas' => ['konten-medsos', 'bisnis-umkm', 'produktivitas', 'pendidikan']]))->assertSessionHasErrors('prioritas');
        $this->post(route('saya.profil.simpan-awal'), $this->isianProfil(['hari' => []]))->assertSessionHasErrors('hari');
        $this->assertNull($u->fresh()->profil_lengkap_at);
    }

    public function test_anggota_di_bawah_18_wajib_persetujuan_wali_dan_tidak_tampil_di_direktori(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u);

        $this->post(route('saya.profil.simpan-awal'), $this->isianProfil(['rentang_usia' => 'Di bawah 18']))->assertSessionHasErrors(['nama_wali', 'setuju_wali']);

        $this->post(route('saya.profil.simpan-awal'), $this->isianProfil(['rentang_usia' => 'Di bawah 18', 'nama_wali' => 'Bapak Rina', 'setuju_wali' => '1']))->assertRedirect();
        $u->refresh();
        $this->assertNotNull($u->setuju_wali_at);
        $this->assertFalse($u->tampil_di_direktori);
        $this->get('/anggota')->assertDontSee('Rina Kartika');
    }

    public function test_hapus_akun_menghapus_data_pribadi_tapi_riwayat_tetap(): void
    {
        $u = $this->anggota(atribut: ['email' => 'hapus@contoh.test', 'wa' => '6281200000001']);
        $acara = $this->acara();
        PendaftaranAcara::create(['acara_id' => $acara->id, 'user_id' => $u->id, 'status' => 'terdaftar']);
        $karya = new Karya(['judul' => 'Karya uji', 'ringkasan' => str_repeat('a', 30)]);
        $karya->forceFill(['user_id' => $u->id, 'slug' => 'karya-uji', 'status' => 'tayang'])->save();

        $this->actingAs($u)->delete(route('saya.hapus.proses'), ['konfirmasi' => 'salah@contoh.test'])->assertSessionHasErrors('konfirmasi');
        $this->actingAs($u)->delete(route('saya.hapus.proses'), ['konfirmasi' => 'hapus@contoh.test'])->assertRedirect(route('beranda'));

        $this->assertGuest();
        $sisa = User::withTrashed()->find($u->id);
        $this->assertTrue($sisa->trashed());
        $this->assertNull($sisa->wa);
        $this->assertNull($sisa->google_id);
        $this->assertStringEndsWith('@hapus.invalid', $sisa->email);
        $this->assertSame(1, PendaftaranAcara::where('acara_id', $acara->id)->count());
        $this->assertSoftDeleted($karya);
    }
}
