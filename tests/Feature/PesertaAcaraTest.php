<?php

namespace Tests\Feature;

use App\Models\Acara;
use App\Models\PendaftaranAcara;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesertaAcaraTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private function ikut(Acara $acara, User $u, string $status = PendaftaranAcara::TERDAFTAR, bool $hadir = false): void
    {
        PendaftaranAcara::create(['acara_id' => $acara->id, 'user_id' => $u->id, 'status' => $status, 'hadir_at' => $hadir ? now() : null]);
    }

    public function test_daftar_acara_dan_beranda_menampilkan_jumlah_yang_sudah_join(): void
    {
        $acara = $this->acara(['judul' => 'Meetup Agent']);
        foreach (range(1, 3) as $i) {
            $this->ikut($acara, $this->anggota());
        }
        $this->ikut($acara, $this->anggota(), PendaftaranAcara::MENUNGGU_BAYAR);
        $this->ikut($acara, $this->anggota(), PendaftaranAcara::BATAL);
        $this->ikut($acara, $this->anggota(), PendaftaranAcara::DAFTAR_TUNGGU);

        $this->get('/acara')->assertOk()->assertSee('3 sudah join');
        $this->get('/')->assertOk()->assertSee('3 sudah join');
    }

    public function test_detail_menampilkan_foto_peserta_publik_dan_sisanya_sebagai_angka(): void
    {
        $acara = $this->acara(['slug' => 'meetup-wajah']);
        $this->ikut($acara, $this->anggota(atribut: ['nama' => 'Rina Tampil', 'username' => 'rina-tampil', 'tampil_di_direktori' => true]));
        $this->ikut($acara, $this->anggota(atribut: ['nama' => 'Bayu Sembunyi', 'tampil_di_direktori' => false]));
        $this->ikut($acara, $this->anggota(atribut: ['nama' => 'Dika Pelajar', 'rentang_usia' => 'Di bawah 18', 'tampil_di_direktori' => true]));
        $this->ikut($acara, $this->anggota(atribut: ['nama' => 'Belum Bayar', 'tampil_di_direktori' => true]), PendaftaranAcara::MENUNGGU_BAYAR);

        $this->get('/acara/meetup-wajah')->assertOk()
            ->assertSee('Yang sudah join · 3 orang')->assertSee('3 orang sudah join')
            ->assertSee(route('anggota.show', 'rina-tampil'))->assertSee('title="Rina Tampil"', false)
            ->assertSee('+2')->assertDontSee('Bayu')->assertDontSee('Dika')->assertDontSee('Belum Bayar');
    }

    public function test_pengurus_mengeluarkan_peserta_dan_ia_hilang_dari_halaman_acara(): void
    {
        $acara = $this->acara(['slug' => 'meetup-keluar']);
        $u = $this->anggota(atribut: ['nama' => 'Salah Daftar', 'username' => 'salah-daftar', 'tampil_di_direktori' => true]);
        $this->ikut($acara, $u);
        $p = PendaftaranAcara::where('user_id', $u->id)->first();
        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->get(route('admin.peserta.index', $acara))->assertOk()
            ->assertSee(route('admin.peserta.keluarkan', $p), false)->assertSee('Keluarkan');

        $this->actingAs($pengurus)->delete(route('admin.peserta.keluarkan', $p))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(PendaftaranAcara::BATAL, $p->fresh()->status);
        $this->get('/acara/meetup-keluar')->assertOk()->assertDontSee('title="Salah Daftar"', false)->assertDontSee('1 orang sudah join');
        $this->actingAs($pengurus)->get(route('admin.peserta.index', $acara))->assertDontSee(route('admin.peserta.keluarkan', $p), false);
    }

    public function test_peserta_tersembunyi_diberi_tahu_kenapa_fotonya_tidak_muncul(): void
    {
        $acara = $this->acara(['slug' => 'meetup-saya']);
        $saya = $this->anggota(atribut: ['tampil_di_direktori' => false]);
        $this->ikut($acara, $saya);

        $this->actingAs($saya)->get('/acara/meetup-saya')->assertSee('Fotomu tidak muncul di sini');
    }

    public function test_acara_selesai_dengan_presensi_menampilkan_yang_hadir(): void
    {
        $mulai = now()->subDays(3);
        $acara = $this->acara(['slug' => 'sudah-lewat', 'mulai_at' => $mulai, 'selesai_at' => $mulai->copy()->addHours(3)]);
        $this->ikut($acara, $this->anggota(atribut: ['nama' => 'Hadir Datang', 'tampil_di_direktori' => true]), hadir: true);
        $this->ikut($acara, $this->anggota(atribut: ['nama' => 'Absen Saja', 'tampil_di_direktori' => true]));

        $this->get('/acara/sudah-lewat')->assertOk()->assertSee('Yang hadir · 1 orang')->assertSee('Hadir Datang')->assertDontSee('Absen Saja');
        $this->get('/acara')->assertSee('1 hadir');
    }

    public function test_acara_tanpa_peserta_tidak_menampilkan_bagian_peserta(): void
    {
        $this->acara(['slug' => 'masih-sepi']);

        $this->get('/acara/masih-sepi')->assertOk()->assertDontSee('judul-peserta', false);
        $this->get('/acara')->assertDontSee('sudah join');
    }
}
