<?php

namespace Tests\Feature;

use App\Api\Izin;
use App\Api\Katalog;
use App\Jobs\PeriksaKiriman;
use App\Models\Artikel;
use App\Models\Chapter;
use App\Models\JabatanPengurus;
use App\Models\Karya;
use App\Models\Komentar;
use App\Models\LogAudit;
use App\Models\Pembayaran;
use App\Models\PendaftaranAcara;
use App\Models\Pengaturan;
use App\Models\PeriodeKepengurusan;
use App\Models\PermintaanKemitraan;
use App\Models\TokenApi;
use App\Models\User;
use App\Models\Voting;
use App\Notifications\Pemberitahuan;
use App\Services\LayananKepengurusan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** API & MCP panel pengurus: token, izin, data pribadi, aksi ubah lewat controller panel, dan MCP. */
class ApiPanelTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    /** @param list<string> $izin */
    private function token(User $u, array $izin = ['baca']): string
    {
        return TokenApi::terbitkan($u, 'Tes', $izin, 30)[1];
    }

    private function api(string $token, string $aksi, array $data = [], string $metode = 'GET')
    {
        $h = ['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'];

        return $metode === 'GET'
            ? $this->withHeaders($h)->getJson('/api/v1/'.$aksi.($data ? '?'.http_build_query($data) : ''))
            : $this->withHeaders($h)->postJson('/api/v1/'.$aksi, $data);
    }

    private function mcp(string $token, string $metode, array $param = [])
    {
        return $this->withHeaders(['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json, text/event-stream'])
            ->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $metode, 'params' => (object) $param]);
    }

    // ---------- Token ----------

    public function test_halaman_token_menampilkan_teks_sekali_dan_menyimpan_hash(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $res = $this->actingAs($pengurus)->post(route('admin.token-api.store'), ['nama' => 'Claude laptop', 'izin' => ['baca', 'konten'], 'masa' => 90])->assertOk();
        $token = TokenApi::firstOrFail();
        preg_match('/kaip_[A-Za-z0-9]{40}/', $res->getContent(), $m);

        $this->assertNotEmpty($m, 'teks token tampil di respons pembuatan');
        $this->assertSame(hash('sha256', $m[0]), $token->hash);
        $this->assertSame(['baca', 'konten'], $token->izin);
        $this->assertTrue(now()->addDays(89)->lt($token->kedaluwarsa_at));
        $this->actingAs($pengurus)->get(route('admin.token-api.index'))->assertOk()->assertDontSee($m[0]);
        $this->assertTrue(LogAudit::where('aksi', 'token_api.buat')->exists());
    }

    public function test_izin_di_luar_peran_ditolak_saat_membuat_token(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->post(route('admin.token-api.store'), ['nama' => 'Coba', 'izin' => ['baca', 'pembayaran'], 'masa' => 30])
            ->assertSessionHasErrors('izin.1');
        $this->assertSame(0, TokenApi::count());
        // Lapisan model juga menyaring
        [$t] = TokenApi::terbitkan($pengurus, 'Langsung', ['baca', 'pembayaran', 'tidak-ada'], 30);
        $this->assertSame(['baca'], $t->izin);
    }

    public function test_token_tidak_sah_ditolak(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $this->getJson('/api/v1')->assertUnauthorized()->assertJsonPath('galat.kode', 'token_tidak_sah');
        $this->withHeaders(['Authorization' => 'Bearer kaip_salah'])->getJson('/api/v1')->assertUnauthorized();

        [$dicabut, $teks1] = TokenApi::terbitkan($pengurus, 'a', ['baca'], 30);
        $dicabut->forceFill(['dicabut_at' => now()])->save();
        $this->api($teks1, '')->assertUnauthorized();

        [$lewat, $teks2] = TokenApi::terbitkan($pengurus, 'b', ['baca'], 30);
        $lewat->forceFill(['kedaluwarsa_at' => now()->subMinute()])->save();
        $this->api($teks2, '')->assertUnauthorized();
    }

    public function test_pemilik_diblokir_atau_turun_peran_tokennya_mati(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $teks = $this->token($pengurus);
        $this->api($teks, '')->assertOk();

        $pengurus->forceFill(['peran' => User::ANGGOTA])->save();
        $this->api($teks, '')->assertUnauthorized();

        $pengurus->forceFill(['peran' => User::PENGURUS, 'diblokir_at' => now()])->save();
        $this->api($teks, '')->assertUnauthorized();
    }

    public function test_anggota_biasa_tidak_bisa_membuat_atau_memakai_token(): void
    {
        $anggota = $this->anggota();
        $this->actingAs($anggota)->get(route('admin.token-api.index'))->assertForbidden();
        $this->api($this->token($anggota), '')->assertUnauthorized();
    }

    public function test_cabut_token_oleh_pemilik_dan_superadmin_saja(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        [$t] = TokenApi::terbitkan($pengurus, 'x', ['baca'], 30);

        $this->actingAs($this->anggota(User::ADMIN))->delete(route('admin.token-api.destroy', $t))->assertForbidden();
        $this->actingAs($this->anggota(User::SUPERADMIN))->delete(route('admin.token-api.destroy', $t))->assertRedirect();
        $this->assertNotNull($t->fresh()->dicabut_at);
    }

    // ---------- Katalog & izin ----------

    public function test_katalog_hanya_berisi_aksi_yang_diizinkan(): void
    {
        $nama = fn ($res) => collect($res->json('data.aksi'))->pluck('nama');

        $baca = $nama($this->api($this->token($this->anggota(User::PENGURUS)), '')->assertOk());
        $this->assertTrue($baca->contains('daftar_acara'));
        $this->assertFalse($baca->contains('daftar_pembayaran'), 'pengurus tidak punya hak pembayaran');
        $this->assertFalse($baca->contains('setujui_karya'), 'tanpa izin konten');

        $admin = $nama($this->api($this->token($this->anggota(User::ADMIN), ['baca', 'pembayaran']), '')->assertOk());
        $this->assertTrue($admin->contains('daftar_pembayaran'));
        $this->assertTrue($admin->contains('tandai_lunas'));
        $this->assertFalse($admin->contains('log_audit'), 'audit hanya superadmin');
    }

    public function test_tanpa_izin_baca_dan_metode_salah_ditolak(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $this->api($this->token($pengurus, ['konten']), 'daftar_karya')->assertForbidden()->assertJsonPath('galat.kode', 'izin_token');

        $teks = $this->token($pengurus, ['baca', 'konten']);
        $this->api($teks, 'setujui_karya', ['karya_id' => 1])->assertStatus(405);
        $this->api($teks, 'daftar_karya', [], 'POST')->assertStatus(405);
        $this->api($teks, 'tidak_ada')->assertNotFound();
    }

    public function test_setiap_aksi_katalog_punya_gate_dan_izin_yang_dikenal(): void
    {
        foreach (Katalog::semua() as $aksi) {
            $this->assertArrayHasKey($aksi->izinDibutuhkan(), Izin::DAFTAR, $aksi->nama);
            $this->assertTrue(Gate::has($aksi->gate), $aksi->nama.': gate '.$aksi->gate);
            if ($aksi->jenis === 'ubah') {
                $this->assertTrue(method_exists($aksi->controller[0], $aksi->controller[1]), $aksi->nama);
            }
        }
    }

    // ---------- Data pribadi ----------

    public function test_data_pribadi_hanya_dengan_izin_anggota_pribadi(): void
    {
        $this->anggota(atribut: ['nama' => 'Rina Kartika', 'email' => 'rina@contoh.test', 'wa' => '6281234567890']);
        $pengurus = $this->anggota(User::PENGURUS);

        $tanpa = $this->api($this->token($pengurus), 'daftar_anggota', ['cari' => 'Rina'])->assertOk();
        $this->assertSame('Rina Kartika', $tanpa->json('data.item.0.nama'));
        $this->assertStringNotContainsString('rina@contoh.test', $tanpa->getContent());
        $this->assertStringNotContainsString('6281234567890', $tanpa->getContent());
        // Tanpa izin pribadi, pencarian nomor WA diabaikan (hasil = semua anggota), jadi tidak mengungkap pemilik nomor
        $semua = $this->api($this->token($pengurus), 'daftar_anggota')->json('data.total');
        $this->assertSame($semua, $this->api($this->token($pengurus), 'daftar_anggota', ['cari' => '81234567890'])->json('data.total'));
        $this->assertSame(['Rina Kartika'], collect($this->api($this->token($pengurus, ['baca', 'anggota-pribadi']), 'daftar_anggota', ['cari' => '81234567890'])->json('data.item'))->pluck('nama')->all());

        $dengan = $this->api($this->token($pengurus, ['baca', 'anggota-pribadi']), 'daftar_anggota', ['cari' => 'Rina'])->assertOk();
        $this->assertSame('rina@contoh.test', $dengan->json('data.item.0.email'));
        $this->assertSame('6281234567890', $dengan->json('data.item.0.wa'));
    }

    public function test_detail_anggota_tercatat_di_audit_dengan_nama_token(): void
    {
        $target = $this->anggota();
        $this->api($this->token($this->anggota(User::PENGURUS)), 'detail_anggota', ['anggota_id' => $target->id])->assertOk()->assertJsonPath('data.id', $target->id);

        $log = LogAudit::where('aksi', 'anggota.lihat')->firstOrFail();
        $this->assertSame('Tes', $log->data['lewat_token']);
    }

    // ---------- Aksi ubah ----------

    public function test_buat_dan_ubah_sebagian_acara(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $teks = $this->token($pengurus, ['baca', 'acara']);

        $buat = $this->api($teks, 'buat_acara', [
            'judul' => 'Meetup Prompt UMKM', 'ringkasan' => 'Belajar menulis prompt untuk jualan online bersama pelaku UMKM.',
            'mulai_at' => now()->addDays(10)->format('Y-m-d 09:00'), 'selesai_at' => now()->addDays(10)->format('Y-m-d 12:00'),
            'format' => 'offline', 'lokasi' => 'Purwokerto', 'harga' => 0, 'batas_bayar_jam' => 24, 'status' => 'draf',
            'pemateri' => 'Budi Santoso | Prompt untuk UMKM',
        ], 'POST')->assertOk()->assertJsonPath('data.judul', 'Meetup Prompt UMKM');
        $id = $buat->json('data.id');
        $this->assertSame('Budi Santoso', $buat->json('data.pemateri.0.nama'));

        $this->api($teks, 'ubah_acara', ['acara_id' => $id, 'judul' => 'Meetup Prompt UMKM Batch 2', 'kuota' => 30], 'POST')
            ->assertOk()->assertJsonPath('data.judul', 'Meetup Prompt UMKM Batch 2')->assertJsonPath('data.kuota', 30)
            ->assertJsonPath('data.lokasi', 'Purwokerto')->assertJsonPath('data.pemateri.0.nama', 'Budi Santoso');
        $this->assertTrue(LogAudit::where('aksi', 'api.ubah_acara')->exists());
    }

    public function test_galat_validasi_controller_diteruskan(): void
    {
        $teks = $this->token($this->anggota(User::PENGURUS), ['baca', 'acara']);
        $acara = $this->acara();

        $this->api($teks, 'ubah_acara', ['acara_id' => $acara->id, 'judul' => 'abc'], 'POST')
            ->assertStatus(422)->assertJsonPath('galat.kode', 'validasi')->assertJsonStructure(['galat' => ['bidang' => ['judul']]]);
        $this->api($teks, 'hapus_acara', ['acara_id' => 999999], 'POST')->assertNotFound();
    }

    public function test_setujui_karya_lewat_api_sama_dengan_panel(): void
    {
        Notification::fake();
        $pemilik = $this->anggota();
        $k = new Karya(['judul' => 'Chatbot Warung', 'ringkasan' => 'Chatbot WhatsApp yang menjawab menu dan harga.']);
        $k->forceFill(['user_id' => $pemilik->id, 'slug' => 'chatbot-warung', 'status' => Karya::MENUNGGU])->save();

        $this->api($this->token($this->anggota(User::PENGURUS), ['baca', 'konten']), 'setujui_karya', ['karya_id' => $k->id], 'POST')
            ->assertOk()->assertJsonPath('data.status', Karya::TAYANG)->assertJsonPath('pesan', 'Karya disetujui dan tayang.');
        Notification::assertSentTo($pemilik, Pemberitahuan::class);
        $this->assertSame('Tes', LogAudit::where('aksi', 'karya.setujui')->firstOrFail()->data['lewat_token']);
    }

    public function test_aksi_uang_butuh_izin_dan_alasan(): void
    {
        $peserta = $this->anggota();
        $acara = $this->acara(['harga' => 50000, 'slug' => 'kelas']);
        $this->actingAs($peserta)->post(route('saya.acara.daftar', 'kelas'));
        auth()->logout();
        $tagihan = Pembayaran::firstOrFail();
        $admin = $this->anggota(User::ADMIN);

        $this->api($this->token($admin, ['baca']), 'tandai_lunas', ['pembayaran_id' => $tagihan->id], 'POST')->assertForbidden();
        $teks = $this->token($admin, ['baca', 'pembayaran']);
        $this->api($teks, 'tandai_lunas', ['pembayaran_id' => $tagihan->id], 'POST')->assertStatus(422)->assertJsonPath('galat.kode', 'parameter_tidak_valid');
        $this->api($teks, 'tandai_lunas', ['pembayaran_id' => $tagihan->id, 'alasan_api' => 'Cocok dengan mutasi BCA 2 Des'], 'POST')
            ->assertOk()->assertJsonPath('data.status', Pembayaran::LUNAS);

        $log = LogAudit::where('aksi', 'api.tandai_lunas')->firstOrFail();
        $this->assertSame('Cocok dengan mutasi BCA 2 Des', $log->data['alasan']);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($admin->id, $tagihan->fresh()->diverifikasi_oleh);
    }

    public function test_aturan_ubah_peran_sama_dengan_panel(): void
    {
        $admin = $this->anggota(User::ADMIN);
        $target = $this->anggota();
        $teks = $this->token($admin, ['baca', 'anggota-kelola']);
        $alasan = ['alasan_api' => 'Pengurus baru periode 2027'];

        $this->api($teks, 'ubah_peran', ['anggota_id' => $target->id, 'peran' => 'pengurus'] + $alasan, 'POST')->assertOk()->assertJsonPath('data.peran', 'pengurus');
        $this->api($teks, 'ubah_peran', ['anggota_id' => $target->id, 'peran' => 'admin'] + $alasan, 'POST')->assertForbidden();
        $this->api($teks, 'ubah_peran', ['anggota_id' => $admin->id, 'peran' => 'anggota'] + $alasan, 'POST')->assertForbidden();
    }

    public function test_kepengurusan_lewat_api_sama_dengan_panel(): void
    {
        Notification::fake();
        $super = $this->anggota(User::SUPERADMIN);
        $periode = PeriodeKepengurusan::create(['nama' => '2026/2027', 'mulai' => now()->subDay()->toDateString(), 'selesai' => now()->addYear()->toDateString()]);
        $calon = $this->anggota(atribut: ['wa' => '6281299990000']);
        $alasan = ['alasan_api' => 'Susun pengurus periode baru'];

        // Izin baca saja: tidak bisa mengundang
        $baca = $this->token($super);
        $this->api($baca, 'undang_pengurus', ['periode_id' => $periode->id, 'anggota_id' => $calon->id, 'jabatan' => 'event'] + $alasan, 'POST')->assertForbidden();

        $teks = $this->token($super, ['baca', 'kepengurusan']);
        $this->api($teks, 'undang_pengurus', ['periode_id' => $periode->id, 'anggota_id' => $calon->id, 'jabatan' => 'event', 'koordinator' => true], 'POST')->assertStatus(422);
        $res = $this->api($teks, 'undang_pengurus', ['periode_id' => $periode->id, 'anggota_id' => $calon->id, 'jabatan' => 'event', 'koordinator' => true] + $alasan, 'POST')->assertOk();
        $res->assertJsonPath('data.label', 'Koordinator Event')->assertJsonPath('data.status', 'diundang')->assertJsonMissingPath('data.wa');
        $jabatanId = $res->json('data.id');

        // Undangan dijawab anggota sendiri, lalu dicopot lewat API
        app(LayananKepengurusan::class)->terima(JabatanPengurus::find($jabatanId), true);
        $this->api($teks, 'daftar_kepengurusan')->assertOk()->assertJsonPath('data.jabatan.0.status', 'aktif')->assertJsonPath('data.periode.berjalan', true);
        $this->api($teks, 'copot_pengurus', ['jabatan_id' => $jabatanId, 'alasan' => 'Pindah kota'] + $alasan, 'POST')->assertOk()->assertJsonPath('data.status', 'berakhir');
        $this->assertSame(User::ANGGOTA, $calon->fresh()->peran);
        $this->assertFalse($calon->fresh()->can('akses-admin'));
    }

    public function test_ubah_pengaturan_satu_kunci_tidak_mengubah_yang_lain(): void
    {
        Pengaturan::updateOrCreate(['kunci' => 'logo_dengan_teks'], ['nilai' => '0']);
        Pengaturan::updateOrCreate(['kunci' => 'rekening_bank'], ['nilai' => 'BRI']);
        $teks = $this->token($this->anggota(User::ADMIN), ['baca', 'pengaturan']);

        $this->api($teks, 'ubah_pengaturan', ['kunci' => 'tagline', 'nilai' => 'Belajar AI bareng di Banyumas.', 'alasan_api' => 'Tagline baru dari rapat'], 'POST')->assertOk();

        $this->assertSame('Belajar AI bareng di Banyumas.', Pengaturan::where('kunci', 'tagline')->value('nilai'));
        $this->assertSame('0', Pengaturan::where('kunci', 'logo_dengan_teks')->value('nilai'), 'saklar lain tidak ikut berubah');
        $this->assertSame('BRI', Pengaturan::where('kunci', 'rekening_bank')->value('nilai'));
        $this->api($teks, 'ubah_pengaturan', ['kunci' => 'logo_gambar', 'nilai' => 'x', 'alasan_api' => 'coba gambar'], 'POST')->assertStatus(422);
    }

    public function test_semua_aksi_baca_jalan_untuk_superadmin(): void
    {
        $super = $this->anggota(User::SUPERADMIN);
        $teks = $this->token($super, array_keys(Izin::DAFTAR));
        $acara = $this->acara();
        $k = new Karya(['judul' => 'Karya uji', 'ringkasan' => 'Ringkasan karya uji yang cukup panjang.']);
        $k->forceFill(['user_id' => $super->id, 'slug' => 'karya-uji', 'status' => Karya::MENUNGGU])->save();
        $a = new Artikel(['judul' => 'Tulisan uji', 'ringkasan' => str_repeat('r', 80), 'isi' => str_repeat('i', 220)]);
        $a->forceFill(['user_id' => $super->id, 'slug' => 'tulisan-uji', 'status' => 'draf'])->save();
        $v = new Voting(['judul' => 'Voting uji', 'jenis' => 'satu', 'tampil_hasil' => 'setelah_memilih', 'mulai_at' => now(), 'selesai_at' => now()->addDay()]);
        $v->forceFill(['slug' => 'voting-uji', 'status' => 'terbit', 'dibuat_oleh' => $super->id])->save();
        $id = ['acara_id' => $acara->id, 'karya_id' => $k->id, 'artikel_id' => $a->id, 'voting_id' => $v->id, 'anggota_id' => $super->id];

        foreach (Katalog::semua() as $aksi) {
            if ($aksi->jenis !== 'baca') {
                continue;
            }
            $param = array_intersect_key($id, $aksi->param);
            $param += isset($aksi->param['email']) ? ['email' => $super->email] : [];
            $res = $this->api($teks, $aksi->nama, $param, $aksi->metode());
            $this->assertSame(200, $res->status(), $aksi->nama.': '.$res->getContent());
            $this->assertTrue($res->json('ok'), $aksi->nama);
        }
    }

    public function test_aksi_ubah_lain_memakai_controller_panel(): void
    {
        Queue::fake();
        $super = $this->anggota(User::SUPERADMIN);
        $teks = $this->token($super, array_keys(Izin::DAFTAR));

        // Voting: buat lalu ubah sebagian (pilihan tetap)
        $v = $this->api($teks, 'buat_voting', ['judul' => 'Tema meetup Januari', 'jenis' => 'satu', 'tampil_hasil' => 'setelah_memilih',
            'opsi' => "Agent AI\nPrompt UMKM\nVideo AI", 'mulai_at' => now()->format('Y-m-d H:i'), 'selesai_at' => now()->addWeek()->format('Y-m-d H:i'), 'aksi' => 'terbit'], 'POST')
            ->assertOk()->assertJsonCount(3, 'data.opsi');
        $this->api($teks, 'ubah_voting', ['voting_id' => $v->json('data.id'), 'judul' => 'Tema meetup Januari 2027'], 'POST')
            ->assertOk()->assertJsonPath('data.judul', 'Tema meetup Januari 2027')->assertJsonCount(3, 'data.opsi')->assertJsonPath('data.status', 'terbit');

        // Tulisan pengurus: terbit, lalu ubah judul saja tetap terbit dan tanggal terbit tidak bergeser
        $t = $this->api($teks, 'buat_tulisan', ['judul' => 'Rekap meetup Desember', 'ringkasan' => str_repeat('Ringkasan rekap. ', 5), 'isi' => str_repeat('Isi rekap meetup. ', 15),
            'terbit_at' => now()->subHour()->format('Y-m-d H:i'), 'aksi' => 'terbit'], 'POST')->assertOk()->assertJsonPath('data.status', 'terbit');
        $terbitAt = $t->json('data.terbit_at');
        $this->travel(5)->minutes();
        $this->api($teks, 'ubah_tulisan', ['artikel_id' => $t->json('data.id'), 'judul' => 'Rekap meetup Desember 2026'], 'POST')
            ->assertOk()->assertJsonPath('data.status', 'terbit')->assertJsonPath('data.terbit_at', $terbitAt);

        // Kemitraan: ubah catatan saja, status tetap
        $p = new PermintaanKemitraan(['nama' => 'Bu Sari', 'lembaga' => 'SMK 1', 'jenis_lembaga' => 'Sekolah', 'email' => 'sari@contoh.test', 'kebutuhan' => ['pelatihan'], 'pesan' => 'Ingin pelatihan AI untuk guru.']);
        $p->forceFill(['status' => 'diproses'])->save();
        $this->api($teks, 'ubah_kemitraan', ['permintaan_id' => $p->id, 'catatan_internal' => 'Sudah ditelepon.'], 'POST')
            ->assertOk()->assertJsonPath('data.status', 'diproses')->assertJsonPath('data.catatan_internal', 'Sudah ditelepon.')->assertJsonPath('data.email', 'sari@contoh.test');

        // Periksa ulang moderasi (argumen biasa, bukan model)
        $this->api($teks, 'periksa_ulang_moderasi', ['tipe' => 'artikel', 'id' => $t->json('data.id')], 'POST')->assertOk();
        Queue::assertPushed(PeriksaKiriman::class);

        // Presensi hanya untuk peserta terdaftar (aturan panel)
        $acara = $this->acara(['slug' => 'meetup-presensi']);
        $peserta = $this->anggota();
        $this->actingAs($peserta)->post(route('saya.acara.daftar', 'meetup-presensi'));
        auth()->logout();
        $daftar = PendaftaranAcara::firstOrFail();
        $this->api($teks, 'tandai_hadir', ['pendaftaran_id' => $daftar->id, 'hadir' => true], 'POST')->assertOk()->assertJsonPath('data.hadir', true);

        // Hapus komentar milik orang lain: tercatat audit
        $komentar = new Komentar(['isi' => 'Promosi']);
        $komentar->forceFill(['user_id' => $peserta->id, 'tipe' => 'acara', 'objek_id' => $acara->id])->save();
        $this->api($teks, 'hapus_komentar', ['komentar_id' => $komentar->id], 'POST')->assertOk();
        $this->assertNull($komentar->fresh());
        $this->assertSame('Tes', LogAudit::where('aksi', 'komentar.hapus')->firstOrFail()->data['lewat_token']);
    }

    // ---------- Cek email (docs.<domain>) ----------

    public function test_cek_email_hanya_menjawab_status_keanggotaan(): void
    {
        $admin = $this->anggota(User::ADMIN);
        $teks = $this->token($admin, ['cek-email']);
        $this->anggota(atribut: ['email' => 'aktif@contoh.test', 'nama' => 'Rina Rahasia', 'wa' => '6281234567890']);
        User::factory()->create(['email' => 'baru@contoh.test']);
        $this->anggota(atribut: ['email' => 'blokir@contoh.test'])->forceFill(['diblokir_at' => now()])->save();

        foreach (['  Aktif@Contoh.test ' => [true, 'aktif'], 'baru@contoh.test' => [false, 'belum_lengkap'], 'blokir@contoh.test' => [false, 'tidak_ada'], 'asing@contoh.test' => [false, 'tidak_ada']] as $email => [$anggota, $status]) {
            $this->api($teks, 'cek_email', ['email' => $email], 'POST')->assertOk()
                ->assertExactJson(['ok' => true, 'data' => ['email' => strtolower(trim($email)), 'anggota' => $anggota, 'status' => $status], 'pesan' => null]);
        }
        $this->api($teks, 'cek_email', ['email' => 'bukan-email'], 'POST')->assertStatus(422)->assertJsonPath('galat.kode', 'parameter_tidak_valid');
        $this->api($teks, 'cek_email', [], 'POST')->assertStatus(422);
        // Email tidak boleh masuk URL (tercatat di log server)
        $this->api($teks, 'cek_email', ['email' => 'aktif@contoh.test'])->assertStatus(405);
    }

    public function test_token_cek_email_tidak_bisa_membaca_data_lain(): void
    {
        $super = $this->anggota(User::SUPERADMIN);
        $teks = $this->token($super, ['cek-email']);
        $this->assertSame(['cek_email'], collect($this->api($teks, '')->assertOk()->json('data.aksi'))->pluck('nama')->all());
        foreach (['daftar_anggota', 'ringkasan_panel', 'log_audit'] as $aksi) {
            $this->api($teks, $aksi)->assertForbidden()->assertJsonPath('galat.kode', 'izin_token');
        }

        // Sebaliknya, izin Baca saja tidak cukup; pengurus tanpa hak data pribadi tidak mendapat izin ini
        $this->api($this->token($super), 'cek_email', ['email' => 'a@contoh.test'], 'POST')->assertForbidden();
        $this->assertSame([], TokenApi::terbitkan($this->anggota(), 'x', ['cek-email'], 30)[0]->izin);
    }

    // ---------- MCP ----------

    public function test_mcp_tanpa_token_ditolak(): void
    {
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
    }

    public function test_mcp_daftar_tool_mengikuti_izin_dan_memanggil_aksi(): void
    {
        $acara = $this->acara(['judul' => 'Meetup MCP Perdana']);
        $teks = $this->token($this->anggota(User::PENGURUS), ['baca']);

        $daftar = $this->mcp($teks, 'tools/list')->assertOk();
        $nama = collect($daftar->json('result.tools'))->pluck('name');
        $this->assertTrue($nama->contains('daftar_acara'));
        $this->assertFalse($nama->contains('buat_acara'), 'tanpa izin acara, tool ubah tidak terlihat');
        $this->assertTrue(collect($daftar->json('result.tools'))->firstWhere('name', 'daftar_acara')['annotations']['readOnlyHint']);

        $panggil = $this->mcp($teks, 'tools/call', ['name' => 'detail_acara', 'arguments' => ['acara_id' => $acara->id]])->assertOk();
        $this->assertFalse($panggil->json('result.isError'));
        $this->assertStringContainsString('Meetup MCP Perdana', $panggil->json('result.content.0.text'));

        $galat = $this->mcp($teks, 'tools/call', ['name' => 'detail_acara', 'arguments' => ['acara_id' => 999999]])->assertOk();
        $this->assertTrue($galat->json('result.isError'));
    }

    public function test_program_lewat_api(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $isian = ['nama' => 'Terratai Ngoprek', 'ringkasan' => 'Bawa laptop dan kerjakan satu proyek AI bareng.', 'untuk_siapa' => 'Yang mau praktik',
            'bentuk' => 'Satu proyek bersama', 'hasil' => 'Karya', 'ikon' => 'laptop', 'ajakan' => 'acara', 'status' => 'segera', 'urutan' => 1];
        $this->api($this->token($pengurus), 'buat_program', $isian, 'POST')->assertForbidden();

        $teks = $this->token($pengurus, ['baca', 'acara']);
        $id = $this->api($teks, 'buat_program', $isian, 'POST')->assertOk()->json('data.id');
        $this->assertNotNull($id);
        $this->api($teks, 'ubah_program', ['program_id' => $id, 'status' => 'berjalan'], 'POST')->assertOk()
            ->assertJsonPath('data.status', 'berjalan')->assertJsonPath('data.nama', 'Terratai Ngoprek');
        $acara = $this->acara();
        $this->api($teks, 'ubah_acara', ['acara_id' => $acara->id, 'program_id' => $id], 'POST')->assertOk();
        $this->api($teks, 'ubah_acara', ['acara_id' => $acara->id, 'judul' => 'Judul Baru Acara'], 'POST')->assertOk();
        $this->assertSame($id, $acara->fresh()->program_id, 'ubah sebagian tidak melepas program');
        $this->api($teks, 'daftar_program')->assertOk()->assertJsonPath('data.0.jumlah_acara', 1);
        $this->api($teks, 'hapus_program', ['program_id' => $id], 'POST')->assertOk();
        $this->assertNull($acara->fresh()->program_id);
    }

    public function test_chapter_lewat_api(): void
    {
        $pengaju = $this->anggota(atribut: ['email' => 'tono@contoh.test', 'rentang_usia' => '25-34']);
        $c = new Chapter(['kode_wilayah' => '33.76', 'jumlah_peminat' => 5, 'alasan' => 'Alasan yang cukup panjang.', 'rencana' => 'Rencana yang cukup panjang.']);
        $c->forceFill(['user_id' => $pengaju->id])->save();
        $this->api($this->token($this->anggota(User::PENGURUS)), 'daftar_chapter')->assertForbidden();

        $admin = $this->anggota(User::ADMIN);
        $teks = $this->token($admin, ['baca', 'kepengurusan']);
        $this->assertStringNotContainsString('tono@contoh.test', $this->api($teks, 'daftar_chapter')->assertOk()->getContent());
        $this->api($teks, 'putuskan_chapter', ['chapter_id' => $c->id, 'status' => 'disetujui'], 'POST')->assertStatus(422); // tanpa alasan_api
        $this->api($teks, 'putuskan_chapter', ['chapter_id' => $c->id, 'status' => 'disetujui', 'alasan_api' => 'Diputuskan rapat pengurus.'], 'POST')
            ->assertOk()->assertJsonPath('data.status', 'disetujui');
    }
}
