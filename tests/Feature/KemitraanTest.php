<?php

namespace Tests\Feature;

use App\Models\PermintaanKemitraan;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class KemitraanTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function isian(array $timpa = []): array
    {
        return array_replace([
            'jejak' => Crypt::encryptString((string) now()->subMinute()->timestamp),
            'situs_web' => '',
            'nama' => 'Bu Sari', 'lembaga' => 'SMK Negeri Contoh', 'jenis_lembaga' => 'Sekolah', 'email' => 'sari@sekolah.test',
            'wa' => '0812-3456-7890', 'kebutuhan' => ['kelas', 'tempat'], 'pesan' => 'Kami ingin kelas AI untuk 40 guru pada bulan Januari.', 'setuju' => '1',
        ], $timpa);
    }

    public function test_beranda_dan_footer_mengarah_ke_form_kemitraan(): void
    {
        $this->get('/')->assertSee(route('kemitraan'))->assertSee('Ajukan kemitraan');
        $this->get('/kemitraan')->assertOk()->assertSee('Kirim pengajuan');
    }

    public function test_pengajuan_tersimpan_dan_admin_dikabari(): void
    {
        $admin = $this->anggota(User::ADMIN);
        $super = $this->anggota(User::SUPERADMIN);
        $pengurus = $this->anggota(User::PENGURUS);

        $this->post('/kemitraan', $this->isian())->assertRedirect(route('kemitraan'))->assertSessionHas('terkirim');

        $p = PermintaanKemitraan::firstOrFail();
        $this->assertSame('SMK Negeri Contoh', $p->lembaga);
        $this->assertSame('6281234567890', $p->wa);
        $this->assertSame(['kelas', 'tempat'], $p->kebutuhan);
        $this->assertSame('baru', $p->status);
        Notification::assertSentTo([$admin, $super], Pemberitahuan::class);
        Notification::assertNotSentTo($pengurus, Pemberitahuan::class);
        $this->get('/kemitraan')->assertSee('Pengajuan terkirim');
    }

    public function test_validasi_berbahasa_indonesia(): void
    {
        $this->post('/kemitraan', $this->isian(['email' => 'bukan-email', 'kebutuhan' => [], 'setuju' => null, 'pesan' => 'pendek']))
            ->assertSessionHasErrors(['email', 'kebutuhan', 'setuju', 'pesan']);
        $this->post('/kemitraan', $this->isian(['wa' => ['0812']]))->assertSessionHasErrors('wa'); // dulu 500 di normalWa
        $this->assertSame(0, PermintaanKemitraan::count());
    }

    public function test_bot_honeypot_dan_terlalu_cepat_dibalas_sukses_palsu_tanpa_disimpan(): void
    {
        $this->post('/kemitraan', $this->isian(['situs_web' => 'http://spam.test']))->assertSessionHas('terkirim');
        $this->post('/kemitraan', $this->isian(['jejak' => Crypt::encryptString((string) now()->timestamp)]))->assertSessionHas('terkirim');
        $this->post('/kemitraan', $this->isian(['jejak' => 'palsu']))->assertSessionHas('terkirim');
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9']) // IP lain: tiga kiriman di atas sudah memenuhi batas laju
            ->post('/kemitraan', $this->isian(['jejak' => ['palsu']]))->assertSessionHas('terkirim'); // dulu 500

        $this->assertSame(0, PermintaanKemitraan::count());
        Notification::assertNothingSent();
    }

    public function test_batas_laju_tiga_pengajuan_per_sepuluh_menit(): void
    {
        foreach (range(1, 3) as $i) {
            $this->post('/kemitraan', $this->isian(['lembaga' => "Lembaga {$i}"]))->assertRedirect();
        }
        $this->post('/kemitraan', $this->isian())->assertStatus(429);
        $this->assertSame(3, PermintaanKemitraan::count());
    }

    public function test_pengurus_mengelola_pengajuan_anggota_biasa_tidak_bisa(): void
    {
        $this->post('/kemitraan', $this->isian());
        $p = PermintaanKemitraan::firstOrFail();

        $this->actingAs($this->anggota())->get(route('admin.kemitraan.index'))->assertForbidden();

        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->get(route('admin.kemitraan.index'))->assertOk()->assertSee('SMK Negeri Contoh')->assertSee('sari@sekolah.test');
        $this->actingAs($pengurus)->patch(route('admin.kemitraan.update', $p), ['status' => 'diproses', 'catatan_internal' => 'Sudah ditelepon'])->assertRedirect();
        $this->assertSame('diproses', $p->fresh()->status);
        $this->assertSame($pengurus->id, $p->fresh()->ditangani_oleh);
        $this->assertDatabaseHas('log_audit', ['aksi' => 'kemitraan.ubah']);

        $this->actingAs($pengurus)->delete(route('admin.kemitraan.destroy', $p))->assertRedirect();
        $this->assertSoftDeleted($p);
    }

    public function test_data_pengaju_tidak_bocor_ke_halaman_publik(): void
    {
        $this->post('/kemitraan', $this->isian());
        foreach (['/', '/kemitraan', '/sitemap.xml'] as $url) {
            $this->get($url)->assertDontSee('sari@sekolah.test');
        }
    }
}
