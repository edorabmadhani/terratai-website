<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\PendaftaranAcara;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Services\LayananPembayaran;
use App\Services\LayananPendaftaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PendaftaranPembayaranTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_daftar_acara_gratis_langsung_terdaftar_dan_tautan_online_terbuka(): void
    {
        $u = $this->anggota();
        $acara = $this->acara(['slug' => 'kelas', 'format' => 'online', 'lokasi' => null, 'tautan_online' => 'https://meet.google.com/abc-defg-hij']);

        $this->actingAs($u)->post(route('saya.acara.daftar', 'kelas'))->assertRedirect($acara->url());

        $this->assertSame('terdaftar', PendaftaranAcara::first()->status);
        $this->get('/acara/kelas')->assertSee('meet.google.com/abc-defg-hij');
        Notification::assertSentTo($u, Pemberitahuan::class);
        // Tidak bisa daftar dua kali
        $this->post(route('saya.acara.daftar', 'kelas'))->assertSessionHasErrors('daftar');
    }

    public function test_tamu_dan_profil_belum_lengkap_tidak_bisa_mendaftar(): void
    {
        $this->acara(['slug' => 'meetup']);
        $this->post(route('saya.acara.daftar', 'meetup'))->assertRedirect(route('masuk'));
        $this->actingAs(User::factory()->create())->post(route('saya.acara.daftar', 'meetup'))->assertRedirect(route('saya.profil.awal'));
        $this->assertSame(0, PendaftaranAcara::count());
    }

    public function test_kuota_penuh_masuk_daftar_tunggu_dan_naik_saat_ada_yang_batal(): void
    {
        $acara = $this->acara(['slug' => 'kecil', 'kuota' => 1]);
        [$a, $b, $c] = [$this->anggota(), $this->anggota(), $this->anggota()];
        $this->actingAs($a)->post(route('saya.acara.daftar', 'kecil'));
        $this->actingAs($b)->post(route('saya.acara.daftar', 'kecil'));
        $this->actingAs($c)->post(route('saya.acara.daftar', 'kecil'));

        $status = fn (User $u) => PendaftaranAcara::where('user_id', $u->id)->value('status');
        $this->assertSame(['terdaftar', 'daftar_tunggu', 'daftar_tunggu'], [$status($a), $status($b), $status($c)]);

        $this->actingAs($a)->delete(route('saya.acara.batal', 'kecil'))->assertRedirect();
        $this->assertSame(['batal', 'terdaftar', 'daftar_tunggu'], [$status($a), $status($b), $status($c)]);

        // Yang batal bisa daftar lagi, tapi antre di belakang
        $this->actingAs($a)->post(route('saya.acara.daftar', 'kecil'));
        $this->assertSame('daftar_tunggu', $status($a));
        $this->assertSame(2, $acara->pendaftaran()->where('status', 'daftar_tunggu')->count());
    }

    public function test_acara_berbayar_membuat_tagihan_nominal_unik_dan_kursi_ditahan(): void
    {
        $acara = $this->acara(['slug' => 'workshop', 'harga' => 75000, 'kuota' => 2, 'batas_bayar_jam' => 24]);
        $a = $this->anggota();
        $b = $this->anggota();

        $this->actingAs($a)->post(route('saya.acara.daftar', 'workshop'))->assertRedirect();
        $this->actingAs($b)->post(route('saya.acara.daftar', 'workshop'));

        $tagihan = Pembayaran::orderBy('id')->get();
        $this->assertCount(2, $tagihan);
        $this->assertSame('menunggu_bayar', PendaftaranAcara::where('user_id', $a->id)->value('status'));
        foreach ($tagihan as $t) {
            $this->assertSame(75000 + $t->kode_unik, $t->total);
            $this->assertTrue($t->kode_unik >= 1 && $t->kode_unik <= 999);
            $this->assertTrue($t->batas_bayar_at->between(now()->addHours(23), now()->addHours(25)));
        }
        $this->assertNotSame($tagihan[0]->kode_unik, $tagihan[1]->kode_unik);
        $this->assertSame(0, $acara->fresh()->sisaKursi());
        // Tautan online belum terlihat sebelum lunas
        $this->actingAs($a)->get(route('saya.tagihan', $tagihan[0]))->assertOk()->assertSee($tagihan[0]->totalLabel());
        $this->actingAs($b)->get(route('saya.tagihan', $tagihan[0]))->assertForbidden();
    }

    public function test_tagihan_lewat_batas_kedaluwarsa_dan_daftar_tunggu_naik_dengan_tagihan_baru(): void
    {
        $acara = $this->acara(['slug' => 'ws', 'harga' => 50000, 'kuota' => 1]);
        [$a, $b] = [$this->anggota(), $this->anggota()];
        $this->actingAs($a)->post(route('saya.acara.daftar', 'ws'));
        $this->actingAs($b)->post(route('saya.acara.daftar', 'ws'));
        $this->assertSame('daftar_tunggu', PendaftaranAcara::where('user_id', $b->id)->value('status'));

        $this->travel(25)->hours();
        Artisan::call('komunitas:tugas', ['tugas' => 'tagihan']);

        $this->assertSame('kedaluwarsa', PendaftaranAcara::where('user_id', $a->id)->value('status'));
        $this->assertSame('kedaluwarsa', Pembayaran::where('user_id', $a->id)->value('status'));
        $this->assertSame('menunggu_bayar', PendaftaranAcara::where('user_id', $b->id)->value('status'));
        $this->assertSame('menunggu', Pembayaran::where('user_id', $b->id)->value('status'));
        Notification::assertSentTo($b, Pemberitahuan::class, fn ($n) => str_contains(implode(' ', $n->baris), 'kursi kosong'));
    }

    public function test_bukti_disimpan_privat_lalu_admin_menandai_lunas_secara_idempoten(): void
    {
        Storage::fake('local');
        $acara = $this->acara(['slug' => 'ws', 'harga' => 50000, 'format' => 'hybrid', 'tautan_online' => 'https://meet.google.com/rahasia-xyz']);
        $u = $this->anggota();
        $admin = $this->anggota(User::ADMIN);
        $this->actingAs($u)->post(route('saya.acara.daftar', 'ws'));
        $tagihan = Pembayaran::first();

        $this->actingAs($u)->post(route('saya.tagihan.bukti', $tagihan), ['bukti' => UploadedFile::fake()->image('bukti.jpg', 600, 400)])->assertRedirect();
        $tagihan->refresh();
        $this->assertStringStartsWith('bukti/', $tagihan->bukti_berkas);
        Storage::disk('local')->assertExists($tagihan->bukti_berkas);
        $this->assertFileDoesNotExist(public_path($tagihan->bukti_berkas));
        $this->actingAs($u)->get(route('acara.show', 'ws'))->assertDontSee('rahasia-xyz');

        // Bukti hanya bisa dibuka admin
        $this->actingAs($this->anggota(User::PENGURUS))->get(route('admin.pembayaran.bukti', $tagihan))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.pembayaran.bukti', $tagihan))->assertOk();

        $this->actingAs($admin)->patch(route('admin.pembayaran.lunas', $tagihan))->assertRedirect();
        $this->actingAs($admin)->patch(route('admin.pembayaran.lunas', $tagihan))->assertRedirect();
        $this->assertSame('lunas', $tagihan->fresh()->status);
        $this->assertSame($admin->id, $tagihan->fresh()->diverifikasi_oleh);
        $this->assertSame('terdaftar', PendaftaranAcara::first()->status);
        $this->assertDatabaseCount('log_audit', 1);
        $this->actingAs($u)->get(route('acara.show', 'ws'))->assertSee('rahasia-xyz');
        $this->actingAs($u)->get(route('saya.tagihan.kuitansi', $tagihan))->assertOk()->assertSee($tagihan->nomor());
    }

    public function test_anggota_tidak_bisa_menandai_lunas_sendiri(): void
    {
        $this->acara(['slug' => 'ws', 'harga' => 50000]);
        $u = $this->anggota();
        $this->actingAs($u)->post(route('saya.acara.daftar', 'ws'));

        $this->actingAs($u)->patch(route('admin.pembayaran.lunas', Pembayaran::first()))->assertForbidden();
        $this->assertSame('menunggu', Pembayaran::first()->status);
    }

    public function test_batal_sebelum_batas_refund_masuk_antrean_refund_sesudahnya_tidak(): void
    {
        $acara = $this->acara(['slug' => 'ws', 'harga' => 50000, 'mulai_at' => now()->addDays(10), 'selesai_at' => now()->addDays(10)->addHours(3)]);
        $admin = $this->anggota(User::ADMIN);
        [$a, $b] = [$this->anggota(), $this->anggota()];
        foreach ([$a, $b] as $u) {
            $this->actingAs($u)->post(route('saya.acara.daftar', 'ws'));
            app(LayananPembayaran::class)->tandaiLunas(Pembayaran::where('user_id', $u->id)->first(), $admin);
        }

        $this->actingAs($a)->delete(route('saya.acara.batal', 'ws'));
        $this->assertSame('minta_refund', Pembayaran::where('user_id', $a->id)->value('status'));

        $this->travelTo($acara->mulai_at->copy()->subDay()); // lewat batas H-3
        $this->actingAs($b)->delete(route('saya.acara.batal', 'ws'));
        $this->assertSame('lunas', Pembayaran::where('user_id', $b->id)->value('status'));
        $this->assertSame('batal', PendaftaranAcara::where('user_id', $b->id)->value('status'));

        // Admin mencatat refund selesai
        $refund = Pembayaran::where('user_id', $a->id)->first();
        $this->actingAs($admin)->patch(route('admin.pembayaran.dikembalikan', $refund))->assertRedirect();
        $this->assertSame('dikembalikan', $refund->fresh()->status);
    }

    public function test_pembatalan_acara_oleh_pengurus_mengembalikan_semua_yang_lunas(): void
    {
        $acara = $this->acara(['slug' => 'ws', 'harga' => 50000]);
        $pengurus = $this->anggota(User::PENGURUS);
        [$a, $b] = [$this->anggota(), $this->anggota()];
        foreach ([$a, $b] as $u) {
            $this->actingAs($u)->post(route('saya.acara.daftar', 'ws'));
        }
        app(LayananPembayaran::class)->tandaiLunas(Pembayaran::where('user_id', $a->id)->first(), null);

        $this->actingAs($pengurus)->patch(route('admin.acara.batal', $acara), ['alasan' => 'Pemateri sakit'])->assertRedirect();

        $this->assertSame('batal', $acara->fresh()->status);
        $this->assertSame('minta_refund', Pembayaran::where('user_id', $a->id)->value('status'));
        $this->assertSame('kedaluwarsa', Pembayaran::where('user_id', $b->id)->value('status'));
        $this->assertSame(0, PendaftaranAcara::whereIn('status', PendaftaranAcara::AKTIF)->count());
        Notification::assertSentTo([$a, $b], Pemberitahuan::class, fn ($n) => str_contains($n->subjek, 'dibatalkan'));
    }

    public function test_kursi_tidak_bisa_terjual_melebihi_kuota_walau_admin_menaikkan_dari_daftar_tunggu(): void
    {
        $acara = $this->acara(['kuota' => 2]);
        $layanan = app(LayananPendaftaran::class);
        $peserta = collect(range(1, 5))->map(fn () => $this->anggota());
        $peserta->each(fn ($u) => $layanan->daftar($acara, $u));

        $this->assertSame(2, $acara->pendaftaran()->where('status', 'terdaftar')->count());
        $acara->update(['kuota' => 3]);
        $layanan->naikkanDaftarTunggu($acara->fresh());
        $this->assertSame(3, $acara->pendaftaran()->where('status', 'terdaftar')->count());
        $this->assertSame(2, $acara->pendaftaran()->where('status', 'daftar_tunggu')->count());
    }
}
