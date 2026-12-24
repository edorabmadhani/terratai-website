<?php

namespace Tests\Feature;

use App\Models\PendaftaranAcara;
use App\Models\PeriodeKepengurusan;
use App\Models\SiaranEmail;
use App\Models\TokenApi;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Services\LayananKepengurusan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Email dari pengurus (panel & MCP): hak per sasaran, penerima, berhenti berlangganan, tautan, dan batas. */
class EmailTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function pengurus(string $jabatan): User
    {
        $periode = PeriodeKepengurusan::first() ?? PeriodeKepengurusan::create(['nama' => '2026/2027', 'mulai' => now()->subMonth()->toDateString(), 'selesai' => now()->addYear()->toDateString()]);
        $user = $this->anggota();
        $j = app(LayananKepengurusan::class)->undang($this->anggota(User::SUPERADMIN), $periode, $user, $jabatan, true);
        app(LayananKepengurusan::class)->terima($j, false);

        return $user->fresh();
    }

    private function host(): string
    {
        return (string) parse_url((string) config('app.url'), PHP_URL_HOST);
    }

    /** @param array<string, mixed> $timpa */
    private function isian(array $timpa = []): array
    {
        return array_replace([
            'sasaran' => 'semua', 'subjek' => 'Meetup Desember dibuka',
            'isi' => "Halo semua, meetup Desember sudah dibuka.\n\nDaftar lewat situs ya: https://".$this->host().'/acara',
            'tautan' => 'https://'.$this->host().'/acara', 'label_tautan' => 'Lihat acara',
        ], $timpa);
    }

    public function test_siaran_ke_semua_melewati_yang_berhenti_diblokir_dan_belum_lengkap(): void
    {
        $ketua = $this->pengurus('ketua');
        $aktif = $this->anggota();
        $berhenti = $this->anggota(atribut: ['tolak_siaran_at' => now()]);
        $diblokir = $this->anggota();
        $diblokir->forceFill(['diblokir_at' => now()])->save();
        $belum = User::factory()->create();

        $this->actingAs($ketua)->post(route('admin.email.kirim'), $this->isian())->assertSessionHasNoErrors()->assertRedirect(route('admin.email.index'));

        Notification::assertSentTo($aktif, Pemberitahuan::class, function (Pemberitahuan $n) use ($aktif) {
            $surat = $n->toMail($aktif);

            return $n->subjek === 'Meetup Desember dibuka' && $n->berhenti !== null && str_contains($n->berhenti, 'signature=')
                && collect($surat->introLines)->contains(fn ($l) => str_contains($l, 'meetup Desember'));
        });
        Notification::assertNotSentTo([$berhenti, $diblokir, $belum], Pemberitahuan::class);
        $siaran = SiaranEmail::sole();
        $this->assertSame(User::aktif()->whereNull('tolak_siaran_at')->count(), $siaran->jumlah_penerima);
        $this->assertDatabaseHas('log_audit', ['aksi' => 'email.kirim']);
        $this->actingAs($ketua)->get(route('admin.email.index'))->assertOk()->assertSee('Meetup Desember dibuka');
    }

    public function test_hak_per_sasaran(): void
    {
        $event = $this->pengurus('event');
        $sekjen = $this->pengurus('sekretaris');
        $acara = $this->acara();
        $target = $this->anggota();

        // Divisi Event: hanya peserta acara (dan uji)
        $this->actingAs($event)->get(route('admin.email.index'))->assertOk()->assertDontSee('Semua anggota aktif');
        $this->post(route('admin.email.kirim'), $this->isian())->assertForbidden();
        $this->post(route('admin.email.kirim'), $this->isian(['sasaran' => 'anggota', 'user_id' => $target->id]))->assertForbidden();
        $this->post(route('admin.email.kirim'), $this->isian(['sasaran' => 'acara', 'acara_id' => $acara->id]))->assertSessionHasErrors(['isi' => 'Tidak ada penerima untuk sasaran ini.']);

        // Sekretaris Jenderal: anggota & semua, tidak peserta acara
        $this->actingAs($sekjen)->post(route('admin.email.kirim'), $this->isian(['sasaran' => 'anggota', 'user_id' => $target->id]))->assertSessionHasNoErrors();
        Notification::assertSentTo($target, Pemberitahuan::class, fn ($n) => $n->berhenti === null);
        $this->post(route('admin.email.kirim'), $this->isian(['sasaran' => 'acara', 'acara_id' => $acara->id]))->assertForbidden();

        // Anggota biasa & divisi tanpa hak tidak bisa membuka halaman
        $this->actingAs($this->anggota())->get(route('admin.email.index'))->assertForbidden();
        $this->actingAs($this->pengurus('bendahara'))->get(route('admin.email.index'))->assertForbidden();
    }

    public function test_peserta_acara_sesuai_status_dan_uji_hanya_ke_pengirim(): void
    {
        $event = $this->pengurus('event');
        $acara = $this->acara();
        [$terdaftar, $tunggu, $hadir, $batal] = [$this->anggota(), $this->anggota(), $this->anggota(), $this->anggota()];
        PendaftaranAcara::create(['acara_id' => $acara->id, 'user_id' => $terdaftar->id, 'status' => 'terdaftar']);
        PendaftaranAcara::create(['acara_id' => $acara->id, 'user_id' => $tunggu->id, 'status' => 'daftar_tunggu']);
        PendaftaranAcara::create(['acara_id' => $acara->id, 'user_id' => $hadir->id, 'status' => 'terdaftar', 'hadir_at' => now()]);
        PendaftaranAcara::create(['acara_id' => $acara->id, 'user_id' => $batal->id, 'status' => 'batal']);

        $this->actingAs($event)->post(route('admin.email.kirim'), $this->isian(['sasaran' => 'acara', 'acara_id' => $acara->id, 'status_peserta' => 'hadir']))->assertSessionHasNoErrors();
        Notification::assertSentTo($hadir, Pemberitahuan::class);
        Notification::assertNotSentTo([$terdaftar, $tunggu, $batal], Pemberitahuan::class);

        $this->post(route('admin.email.kirim'), $this->isian(['sasaran' => 'acara', 'acara_id' => $acara->id, 'status_peserta' => 'aktif']))->assertSessionHasNoErrors();
        Notification::assertSentTo($tunggu, Pemberitahuan::class);
        Notification::assertNotSentTo($batal, Pemberitahuan::class);
        $this->assertSame(3, SiaranEmail::latest('id')->first()->jumlah_penerima);

        $this->post(route('admin.email.kirim'), $this->isian(['sasaran' => 'uji']))->assertSessionHasNoErrors();
        Notification::assertSentTo($event, Pemberitahuan::class, fn ($n) => str_contains($n->baris[0], 'Email uji'));
    }

    public function test_tautan_luar_ditolak_dan_batas_harian(): void
    {
        $admin = $this->anggota(User::ADMIN);
        $this->actingAs($admin);
        foreach ([
            ['isi' => 'Klik [hadiah](https://evil.example/login) sekarang juga ya teman-teman.'],
            ['isi' => 'Info lengkap ada di www.evil.example ya teman-teman semua.'],
            ['tautan' => 'https://'.$this->host().'.evil.example/acara'],
        ] as $timpa) {
            $this->post(route('admin.email.kirim'), $this->isian($timpa))->assertSessionHasErrors('isi');
        }
        // whatsapp.com diizinkan; domain mirip (whatsapp.com.evil.example, evilwhatsapp.com) tetap ditolak
        foreach (['https://whatsapp.com.evil.example/channel/x', 'https://evilwhatsapp.com/channel/x'] as $palsu) {
            $this->post(route('admin.email.kirim'), $this->isian(['tautan' => $palsu]))->assertSessionHasErrors('isi');
        }
        $this->post(route('admin.email.kirim'), $this->isian(['tautan' => 'http://'.$this->host().'/acara']))->assertSessionHasErrors('tautan');
        $this->assertSame(0, SiaranEmail::count());
        Notification::assertNothingSent();

        $this->post(route('admin.email.kirim'), $this->isian([
            'isi' => 'Grup sedang ditinjau. Ikuti saluran kami: https://whatsapp.com/channel/0029VbEE73NKGGGMiCe1Sq2p ya teman-teman.',
            'tautan' => 'https://whatsapp.com/channel/0029VbEE73NKGGGMiCe1Sq2p',
        ]))->assertSessionHasNoErrors();
        SiaranEmail::query()->delete();

        $this->post(route('admin.email.kirim'), $this->isian())->assertSessionHasNoErrors();
        $this->post(route('admin.email.kirim'), $this->isian())->assertSessionHasNoErrors();
        $this->post(route('admin.email.kirim'), $this->isian())->assertSessionHasErrors(['isi' => 'Siaran ke semua anggota maksimal 2 kali per 24 jam.']);
        $this->assertSame(2, SiaranEmail::count());
    }

    public function test_tautan_rilis_multimuse_diizinkan_tapi_github_lain_ditolak(): void
    {
        $this->actingAs($this->anggota(User::ADMIN));
        foreach ([
            'https://github.com/evil/phishing',
            'https://github.com/edorabma9304/multimuse-releases-palsu',
            'https://github.com.evil.example/edorabma9304/multimuse-releases',
            'https://raw.githubusercontent.com/edorabma9304/multimuse-releases/main/x',
        ] as $palsu) {
            $this->post(route('admin.email.kirim'), $this->isian(['tautan' => $palsu]))->assertSessionHasErrors('isi');
        }
        $this->assertSame(0, SiaranEmail::count());

        $this->post(route('admin.email.kirim'), $this->isian([
            'sasaran' => 'uji',
            'isi' => 'Unduh MultiMuse di https://github.com/edorabma9304/multimuse-releases/releases/latest ya teman-teman.',
            'tautan' => 'https://github.com/edorabma9304/multimuse-releases',
        ]))->assertSessionHasNoErrors();
        $this->assertSame(1, SiaranEmail::count());
    }

    public function test_berhenti_berlangganan_lewat_tautan_bertanda_tangan_dan_profil(): void
    {
        $u = $this->anggota();
        $url = URL::signedRoute('siaran.berhenti', $u);

        $this->get(route('siaran.berhenti', $u))->assertForbidden();
        $this->get($url)->assertOk()->assertSee('Berhenti menerima siaran?');
        $this->assertNull($u->fresh()->tolak_siaran_at, 'GET (pemindai tautan) tidak memberhentikan');

        $this->post(str_replace('/siaran/berhenti/', '/siaran/berhenti/', $url))->assertOk()->assertSee('tidak lagi menerima siaran');
        $this->assertNotNull($u->fresh()->tolak_siaran_at);
        $this->post(URL::signedRoute('siaran.berhenti', $this->anggota()).'x')->assertForbidden();

        // Nyalakan lagi dari profil
        $this->actingAs($u->fresh())->put(route('saya.profil.update'), $this->isianProfil(['terima_siaran' => '1']))->assertSessionHasNoErrors();
        $this->assertNull($u->fresh()->tolak_siaran_at);
        $this->put(route('saya.profil.update'), $this->isianProfil())->assertSessionHasNoErrors();
        $this->assertNotNull($u->fresh()->tolak_siaran_at);
    }

    public function test_mcp_kirim_email_butuh_izin_email(): void
    {
        $sekjen = $this->pengurus('sekretaris');
        $target = $this->anggota();
        $tanpa = TokenApi::terbitkan($sekjen, 'Tes', ['baca'], 30)[1];
        $dengan = TokenApi::terbitkan($sekjen, 'Tes', ['baca', 'email'], 30)[1];
        $h = fn ($t) => ['Authorization' => 'Bearer '.$t, 'Accept' => 'application/json'];

        $this->withHeaders($h($tanpa))->postJson('/api/v1/kirim_email', $this->isian(['sasaran' => 'uji']))->assertForbidden();

        $this->withHeaders($h($dengan))->postJson('/api/v1/kirim_email', $this->isian(['sasaran' => 'anggota', 'anggota_id' => $target->id]))
            ->assertOk()->assertJsonPath('data.sasaran', 'anggota')->assertJsonPath('data.jumlah_penerima', 1);
        Notification::assertSentTo($target, Pemberitahuan::class);
        $this->withHeaders($h($dengan))->postJson('/api/v1/kirim_email', $this->isian(['isi' => 'Daftar di https://evil.example sekarang juga ya.']))
            ->assertStatus(422);
        $this->withHeaders($h($dengan))->getJson('/api/v1/daftar_email')->assertOk()->assertJsonPath('data.item.0.subjek', 'Meetup Desember dibuka');

        $alat = collect($this->withHeaders($h($dengan) + ['Accept' => 'application/json, text/event-stream'])
            ->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => (object) []])->json('result.tools'))->firstWhere('name', 'kirim_email');
        $this->assertNotNull($alat);
        $this->assertTrue($alat['annotations']['destructiveHint']);
    }
}
