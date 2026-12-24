<?php

namespace Tests\Feature;

use App\Models\Acara;
use App\Models\Artikel;
use App\Models\Karya;
use App\Models\PemateriAcara;
use App\Models\Pembayaran;
use App\Models\PendaftaranAcara;
use App\Models\Sertifikat;
use App\Models\User;
use App\Services\LayananPembayaran;
use App\Services\LayananPendaftaran;
use App\Services\LayananSertifikat;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as UserGoogle;
use Tests\TestCase;

/** Regresi untuk temuan audit 18 Nov 2026 (docs/AUDIT-2026-11-18.md). */
class AuditPerbaikanTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function tagihanUntuk(User $u, Acara $acara): Pembayaran
    {
        app(LayananPendaftaran::class)->daftar($acara, $u);

        return Pembayaran::where('user_id', $u->id)->latest('id')->firstOrFail();
    }

    public function test_detail_admin_anggota_di_bawah_18_tidak_error(): void
    {
        $anak = $this->anggota(atribut: ['rentang_usia' => 'Di bawah 18', 'nama_wali' => 'Bapak', 'setuju_wali_at' => now()]);

        $this->actingAs($this->anggota(User::PENGURUS))->get(route('admin.anggota.show', $anak))->assertOk()->assertSee('Bapak');
    }

    public function test_bayar_setelah_membatalkan_pendaftaran_masuk_refund_bukan_kursi(): void
    {
        $acara = $this->acara(['harga' => 50000, 'kuota' => 1]);
        [$a, $b] = [$this->anggota(), $this->anggota()];
        $tagihanA = $this->tagihanUntuk($a, $acara);
        app(LayananPendaftaran::class)->daftar($acara, $b); // daftar tunggu
        app(LayananPendaftaran::class)->batal(PendaftaranAcara::where('user_id', $a->id)->first()); // kursi pindah ke B

        app(LayananPembayaran::class)->tandaiLunas($tagihanA->fresh(), null); // A ternyata sudah transfer

        $this->assertSame('minta_refund', $tagihanA->fresh()->status);
        $this->assertSame('batal', PendaftaranAcara::where('user_id', $a->id)->value('status'));
        $this->assertSame(1, $acara->pendaftaran()->whereIn('status', Acara::MEMAKAI_KURSI)->count(), 'kuota tidak terlampaui');
    }

    public function test_bayar_terlambat_saat_kuota_penuh_masuk_refund(): void
    {
        $acara = $this->acara(['harga' => 50000, 'kuota' => 1]);
        [$a, $b] = [$this->anggota(), $this->anggota()];
        $tagihanA = $this->tagihanUntuk($a, $acara);
        app(LayananPendaftaran::class)->daftar($acara, $b);
        $this->travel(25)->hours();
        Artisan::call('komunitas:tugas', ['tugas' => 'tagihan']); // A kedaluwarsa, B naik

        app(LayananPembayaran::class)->tandaiLunas($tagihanA->fresh(), null);

        $this->assertSame('minta_refund', $tagihanA->fresh()->status);
        $this->assertSame('menunggu_bayar', PendaftaranAcara::where('user_id', $b->id)->value('status'));
    }

    public function test_kunci_baris_berurutan_acara_pendaftaran_pembayaran(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('SQLite mengabaikan FOR UPDATE; urutan kunci hanya berarti di MySQL/MariaDB.');
        }
        $acara = $this->acara(['harga' => 50000, 'kuota' => 5]);
        [$a, $b] = [$this->anggota(), $this->anggota()];
        $tagihanA = $this->tagihanUntuk($a, $acara);
        $this->tagihanUntuk($b, $acara);
        $kunci = [];
        DB::listen(function ($q) use (&$kunci) {
            if (str_ends_with($q->sql, 'for update') && preg_match('/from `(\w+)`/', $q->sql, $m)) {
                $kunci[] = $m[1];
            }
        });

        // Urutan sama dengan daftar() dan batal(); urutan beda membuat dua proses saling menunggu (deadlock)
        app(LayananPembayaran::class)->tandaiLunas($tagihanA->fresh(), null);
        $this->assertSame(['acara', 'pendaftaran_acara', 'pembayaran'], array_values(array_unique($kunci)));

        $kunci = [];
        $this->travel(25)->hours();
        $this->assertSame(1, app(LayananPendaftaran::class)->kedaluwarsakan());
        $this->assertSame(['acara', 'pendaftaran_acara', 'pembayaran'], array_values(array_unique($kunci)));
    }

    public function test_tagihan_lama_dibayar_setelah_daftar_ulang_tidak_membuat_peserta_lunas_dikeluarkan(): void
    {
        $acara = $this->acara(['harga' => 50000, 'kuota' => 5]);
        $u = $this->anggota();
        $lama = $this->tagihanUntuk($u, $acara);
        $this->travel(25)->hours();
        Artisan::call('komunitas:tugas', ['tugas' => 'tagihan']);
        $baru = $this->tagihanUntuk($u, $acara); // daftar ulang → tagihan baru

        app(LayananPembayaran::class)->tandaiLunas($lama->fresh(), null); // ternyata tagihan lama yang dibayar

        $this->assertSame('lunas', $lama->fresh()->status);
        $this->assertSame('kedaluwarsa', $baru->fresh()->status, 'tagihan baru digantikan');
        $this->travel(25)->hours();
        Artisan::call('komunitas:tugas', ['tugas' => 'tagihan']);
        $this->assertSame('terdaftar', PendaftaranAcara::where('user_id', $u->id)->value('status'), 'penjadwal tidak mengeluarkan peserta lunas');
    }

    public function test_kode_unik_kembar_ditolak_database(): void
    {
        $acara = $this->acara(['harga' => 50000]);
        $t = $this->tagihanUntuk($this->anggota(), $acara);

        $this->expectException(UniqueConstraintViolationException::class);
        Pembayaran::create($t->only(['pendaftaran_acara_id', 'user_id', 'harga', 'kode_unik', 'total', 'metode', 'status', 'batas_bayar_at']));
    }

    public function test_sertifikat_ganda_ditolak_database(): void
    {
        $acara = $this->acara(['sertifikat_aktif' => true, 'mulai_at' => now()->subDay(), 'selesai_at' => now()->subDay()->addHours(2)]);
        $u = $this->anggota();
        PendaftaranAcara::create(['acara_id' => $acara->id, 'user_id' => $u->id, 'status' => 'terdaftar', 'hadir_at' => now()->subDay()]);
        app(LayananSertifikat::class)->terbitkan($acara);
        $s = Sertifikat::first();

        $this->expectException(UniqueConstraintViolationException::class);
        Sertifikat::create(['acara_id' => $acara->id, 'user_id' => $u->id, 'peran' => 'peserta', 'nomor' => 'X/1', 'kode_verifikasi' => 'ABCDEFGHIJKL', 'nama_tercetak' => $s->nama_tercetak, 'diterbitkan_at' => now()]);
    }

    public function test_sertifikat_tidak_terbit_untuk_acara_batal_dan_acara_selesai_tidak_bisa_dibatalkan(): void
    {
        $lewat = ['sertifikat_aktif' => true, 'mulai_at' => now()->subDay(), 'selesai_at' => now()->subDay()->addHours(2)];
        $batal = $this->acara($lewat + ['status' => Acara::BATAL]);
        $selesai = $this->acara($lewat);
        $pengurus = $this->anggota(User::PENGURUS);

        $this->actingAs($pengurus)->post(route('admin.sertifikat.terbitkan', $batal))->assertSessionHasErrors('sertifikat');
        $this->actingAs($pengurus)->patch(route('admin.acara.batal', $selesai), ['alasan' => 'Salah klik'])->assertSessionHasErrors('alasan');
        $this->assertSame(Acara::TERBIT, $selesai->fresh()->status);
    }

    public function test_pengurus_mengeluarkan_peserta_lunas_selalu_direfund_dan_daftar_tunggu_naik(): void
    {
        $acara = $this->acara(['harga' => 50000, 'kuota' => 1, 'mulai_at' => now()->addDay(), 'selesai_at' => now()->addDay()->addHours(2)]);
        [$a, $b] = [$this->anggota(), $this->anggota()];
        app(LayananPembayaran::class)->tandaiLunas($this->tagihanUntuk($a, $acara), null);
        app(LayananPendaftaran::class)->daftar($acara, $b);

        // Sudah lewat batas refund H-3, tapi dikeluarkan pengurus → tetap direfund
        $this->actingAs($this->anggota(User::PENGURUS))->delete(route('admin.peserta.keluarkan', PendaftaranAcara::where('user_id', $a->id)->first()))->assertRedirect();

        $this->assertSame('minta_refund', Pembayaran::where('user_id', $a->id)->value('status'));
        $this->assertSame('menunggu_bayar', PendaftaranAcara::where('user_id', $b->id)->value('status'));
        $this->assertDatabaseHas('log_audit', ['aksi' => 'peserta.keluarkan']);
        $this->actingAs($this->anggota())->delete(route('admin.peserta.keluarkan', PendaftaranAcara::where('user_id', $b->id)->first()))->assertForbidden();
    }

    public function test_pengurus_bisa_mengunduh_sertifikat_pemateri_luar(): void
    {
        $acara = $this->acara(['sertifikat_aktif' => true, 'mulai_at' => now()->subDay(), 'selesai_at' => now()->subDay()->addHours(2)]);
        PemateriAcara::create(['acara_id' => $acara->id, 'nama' => 'Pemateri Tamu']);
        app(LayananSertifikat::class)->terbitkan($acara);
        $s = Sertifikat::firstOrFail();

        $this->actingAs($this->anggota(User::PENGURUS))->get(route('admin.sertifikat.unduh', $s))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($this->anggota())->get(route('admin.sertifikat.unduh', $s))->assertForbidden();
    }

    public function test_acara_berpendaftar_tidak_bisa_dijadikan_draf(): void
    {
        $acara = $this->acara()->fresh();
        app(LayananPendaftaran::class)->daftar($acara, $this->anggota());
        $isian = $acara->only(['judul', 'ringkasan', 'format', 'lokasi', 'harga', 'batas_bayar_jam']) + [
            'mulai_at' => $acara->mulai_at->format('Y-m-d\TH:i'), 'selesai_at' => $acara->selesai_at->format('Y-m-d\TH:i'), 'status' => 'draf',
        ];

        $this->actingAs($this->anggota(User::PENGURUS))->put(route('admin.acara.update', $acara), $isian)->assertSessionHasErrors('status');
        $this->assertSame(Acara::TERBIT, $acara->fresh()->status);
    }

    public function test_cari_anggota_dengan_nama_tidak_mengembalikan_semua_orang(): void
    {
        $this->anggota(atribut: ['nama' => 'Rina Kartika', 'wa' => '6281211112222']);
        $this->anggota(atribut: ['nama' => 'Budi Santoso', 'wa' => '6281233334444']);
        $admin = $this->anggota(User::ADMIN, ['nama' => 'Admin Satu']);

        $this->actingAs($admin)->get(route('admin.anggota.index', ['cari' => 'Rina']))->assertSee('Rina Kartika')->assertDontSee('Budi Santoso');
        $this->actingAs($admin)->get(route('admin.anggota.index', ['cari' => '0812 3333']))->assertSee('Budi Santoso')->assertDontSee('Rina Kartika');
    }

    public function test_login_google_tidak_mengambil_alih_akun_yang_terikat_google_lain(): void
    {
        $pemilik = $this->anggota(atribut: ['email' => 'rina@contoh.test', 'google_id' => 'g-asli']);
        config(['services.google.client_id' => 'x', 'services.google.client_secret' => 'y']);
        Socialite::shouldReceive('driver->user')->andReturn((new UserGoogle)->setRaw(['email_verified' => true])->map(['id' => 'g-lain', 'name' => 'Penyusup', 'email' => 'rina@contoh.test']));

        $this->get('/masuk/google/callback')->assertRedirect(route('masuk'));
        $this->assertGuest();
        $this->assertSame('g-asli', $pemilik->fresh()->google_id);
    }

    public function test_hapus_akun_ditolak_jika_ada_uang_tertahan_dan_melepas_kursi_jika_tidak(): void
    {
        $berbayar = $this->acara(['harga' => 50000, 'kuota' => 5]);
        $gratis = $this->acara(['kuota' => 1]);
        $u = $this->anggota(atribut: ['email' => 'pergi@contoh.test']);
        $antre = $this->anggota();
        app(LayananPembayaran::class)->tandaiLunas($this->tagihanUntuk($u, $berbayar), null);
        app(LayananPendaftaran::class)->daftar($gratis, $u);
        app(LayananPendaftaran::class)->daftar($gratis, $antre);

        $this->actingAs($u)->delete(route('saya.hapus.proses'), ['konfirmasi' => 'pergi@contoh.test'])->assertSessionHasErrors('konfirmasi');
        $this->assertNotSoftDeleted($u);

        app(LayananPendaftaran::class)->batal(PendaftaranAcara::where('user_id', $u->id)->where('acara_id', $berbayar->id)->first());
        app(LayananPembayaran::class)->tandaiDikembalikan(Pembayaran::where('user_id', $u->id)->first());
        $this->actingAs($u)->delete(route('saya.hapus.proses'), ['konfirmasi' => 'pergi@contoh.test'])->assertRedirect(route('beranda'));

        $this->assertSoftDeleted($u);
        $this->assertSame('terdaftar', PendaftaranAcara::where('user_id', $antre->id)->value('status'), 'kursi diberikan ke daftar tunggu');
    }

    public function test_anak_di_bawah_18_hanya_nama_depan_dan_tanpa_foto_di_halaman_publik(): void
    {
        $anak = $this->anggota(atribut: ['nama' => 'Dika Pratama', 'rentang_usia' => 'Di bawah 18', 'foto_url' => 'https://lh3.googleusercontent.com/a/anak']);
        $karya = new Karya(['judul' => 'Robot Sampah', 'ringkasan' => 'Robot pemilah sampah buatan pelajar SMP.']);
        $karya->forceFill(['user_id' => $anak->id, 'slug' => 'robot-sampah', 'status' => Karya::TAYANG])->save();

        $this->get('/karya/robot-sampah')->assertOk()->assertSee('Dika (anggota pelajar)')->assertDontSee('Pratama')->assertDontSee('googleusercontent.com/a/anak');
        $this->get('/karya')->assertDontSee('Pratama');
    }

    public function test_halaman_anggota_dan_admin_tidak_boleh_dicache(): void
    {
        $u = $this->anggota(User::ADMIN);
        foreach ([route('saya.dasbor'), route('admin.dasbor')] as $url) {
            $this->assertStringContainsString('no-store', $this->actingAs($u)->get($url)->headers->get('Cache-Control'));
        }
    }

    public function test_sqlite_memakai_transaksi_immediate(): void
    {
        $this->assertSame('IMMEDIATE', config('database.connections.sqlite.transaction_mode'));
    }

    public function test_mysql_dan_mariadb_memakai_read_committed(): void
    {
        $this->assertSame('READ COMMITTED', config('database.connections.mysql.isolation_level'));
        $this->assertSame('READ COMMITTED', config('database.connections.mariadb.isolation_level'));
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            // MySQL 8+ memakai transaction_isolation; MariaDB 10.11 masih tx_isolation
            $variabel = DB::getDriverName() === 'mariadb' ? '@@session.tx_isolation' : '@@session.transaction_isolation';
            $this->assertSame('READ-COMMITTED', DB::selectOne("select {$variabel} as v")->v);
        }
    }

    public function test_tulisan_terbit_anggota_terhapus_tetap_tampil_tanpa_nama(): void
    {
        $u = $this->anggota();
        $a = new Artikel(['judul' => 'Tulisan Lama Anggota', 'ringkasan' => str_repeat('r', 80), 'isi' => str_repeat('i', 250), 'terbit_at' => now()->subDay()]);
        $a->forceFill(['user_id' => $u->id, 'slug' => 'tulisan-lama', 'status' => Artikel::TERBIT])->save();
        $u->delete();

        $this->get('/blog/tulisan-lama')->assertOk()->assertDontSee($u->nama);
    }
}
