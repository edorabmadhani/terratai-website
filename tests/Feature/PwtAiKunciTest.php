<?php

namespace Tests\Feature;

use App\Models\KunciPwtAi;
use App\Models\LogAudit;
use App\Models\OauthKlien;
use App\Models\TokenApi;
use App\Models\User;
use App\Services\GatewayPwtAi;
use App\Support\Situs;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as Permintaan;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Kunci gateway PWT AI milik anggota: klien OAuth, penyimpanan ID kunci, pengambilan, dan pencabutan. */
class PwtAiKunciTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    public function test_klien_pwt_ai_tersedia_dengan_redirect_editor(): void
    {
        $klien = OauthKlien::where('client_id', OauthKlien::PWT_AI)->sole();

        $this->assertSame('PWT AI', $klien->nama);
        $this->assertNull($klien->secret_hash);
        $this->assertTrue($klien->punyaRedirect('vscode://pwt-ai.pwt-ai/auth-callback'));
        $this->assertTrue($klien->punyaRedirect('vscode-insiders://pwt-ai.pwt-ai/auth-callback'));
        $this->assertTrue($klien->punyaRedirect('antigravity://pwt-ai.pwt-ai/auth-callback'));
        $this->assertFalse($klien->punyaRedirect('https://jahat.test/cb'));
    }

    public function test_kunci_tetap_ada_tanpa_pemilik_setelah_akun_dihapus(): void
    {
        $u = User::factory()->create();
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 77]);
        $u->delete(); // soft delete: baris tetap, pemilik tidak lagi terlihat
        $this->assertNull(KunciPwtAi::sole()->pemilik);

        $u->forceDelete();
        $this->assertNull(KunciPwtAi::sole()->user_id);
    }

    public function test_satu_baris_per_user(): void
    {
        $u = User::factory()->create();
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 77]);

        $this->expectException(UniqueConstraintViolationException::class);
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 78]);
    }

    public function test_konfigurasi_dan_pengaturan_bawaan(): void
    {
        $this->assertSame('https://gateway.example.com', config('services.pwt_ai.url'));
        $this->assertSame(2, config('services.pwt_ai.project'));
        $this->assertSame('1', app(Situs::class)->ambil('pwt_ai_aktif'));
    }

    // ---------- GET /api/ai/kunci ----------

    private const ATM = 'https://gateway.example.com/api/admin';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.pwt_ai.token' => 'layanan-uji', 'services.pwt_ai.url' => 'https://gateway.example.com', 'services.pwt_ai.project' => 2]);
        Http::preventStrayRequests();
    }

    /** @return array{0: User, 1: string} anggota + token OAuth scope ai */
    private function anggotaDenganToken(): array
    {
        $u = $this->anggota();
        [, $teks] = TokenApi::terbitkanAi($u, OauthKlien::where('client_id', OauthKlien::PWT_AI)->sole());

        return [$u, $teks];
    }

    private function ambil(string $token)
    {
        return $this->getJson('/api/ai/kunci', ['Authorization' => "Bearer {$token}"]);
    }

    public function test_anggota_pertama_kali_mendapat_kunci_baru(): void
    {
        [$u, $token] = $this->anggotaDenganToken();
        Http::fake([self::ATM.'/api-keys' => Http::response(['api_key' => ['id' => 41], 'plain_key' => 'atm_live_x'], 201)]);

        $this->ambil($token)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('data.kunci', 'atm_live_x')->assertJsonPath('data.base_url', 'https://gateway.example.com/v1');

        $baris = KunciPwtAi::sole();
        $this->assertSame([$u->id, 41, null], [$baris->user_id, $baris->atm_key_id, $baris->dicabut_at]);
        Http::assertSent(fn (Permintaan $r) => $r->method() === 'POST' && $r->hasHeader('Authorization', 'Bearer layanan-uji')
            && $r->data() === ['project_id' => 2, 'name' => "anggota:{$u->id}"]);
    }

    public function test_panggilan_kedua_mereveal_kunci_yang_sama(): void
    {
        [$u, $token] = $this->anggotaDenganToken();
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 41]);
        Http::fake([
            self::ATM.'/api-keys/41' => Http::response(['id' => 41, 'revoked_at' => null]),
            self::ATM.'/api-keys/41/reveal' => Http::response(['plain_key' => 'atm_live_x']),
        ]);

        $this->ambil($token)->assertOk()->assertJsonPath('data.kunci', 'atm_live_x');
        Http::assertNotSent(fn (Permintaan $r) => $r->url() === self::ATM.'/api-keys' && $r->method() === 'POST');
        $this->assertSame(41, KunciPwtAi::sole()->atm_key_id);
    }

    public function test_kunci_yang_dicabut_di_token_manager_diganti_baru(): void
    {
        [$u, $token] = $this->anggotaDenganToken();
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 41]);
        Http::fake([
            self::ATM.'/api-keys/41' => Http::response(['id' => 41, 'revoked_at' => '2026-12-03T00:00:00Z']),
            self::ATM.'/api-keys' => Http::response(['api_key' => ['id' => 42], 'plain_key' => 'atm_live_y'], 201),
        ]);

        $this->ambil($token)->assertOk()->assertJsonPath('data.kunci', 'atm_live_y');
        $baris = KunciPwtAi::sole();
        $this->assertSame([42, null], [$baris->atm_key_id, $baris->dicabut_at]);
    }

    public function test_token_manager_mati_menjawab_503_dan_data_utuh(): void
    {
        [$u, $token] = $this->anggotaDenganToken();
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 41]);
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $this->ambil($token)->assertStatus(503)->assertJsonPath('galat.kode', 'gateway_tidak_tersedia');

        Http::fake([self::ATM.'/*' => Http::response('Bad gateway', 502)]);
        $this->ambil($token)->assertStatus(503);

        $this->assertSame([41, null], [KunciPwtAi::sole()->atm_key_id, KunciPwtAi::sole()->dicabut_at]);
    }

    public function test_tanpa_token_token_mcp_atau_kedaluwarsa_ditolak(): void
    {
        $this->getJson('/api/ai/kunci')->assertUnauthorized()->assertJsonPath('galat.kode', 'token_tidak_sah');

        $pengurus = $this->anggota(User::PENGURUS);
        [, $mcp] = TokenApi::terbitkan($pengurus, 'mcp', ['baca'], 30);
        $this->ambil($mcp)->assertUnauthorized();

        [, $token] = $this->anggotaDenganToken();
        $this->travel(61)->minutes();
        $this->ambil($token)->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_pemilik_diblokir_ditolak(): void
    {
        [$u, $token] = $this->anggotaDenganToken();
        $u->forceFill(['diblokir_at' => now()])->save();

        $this->ambil($token)->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_kunci_tidak_pernah_masuk_audit(): void
    {
        [, $token] = $this->anggotaDenganToken();
        Http::fake([self::ATM.'/api-keys' => Http::response(['api_key' => ['id' => 41], 'plain_key' => 'atm_live_rahasia'], 201)]);
        $this->ambil($token)->assertOk();

        $this->assertTrue(LogAudit::where('aksi', 'pwt_ai.kunci_dibuat')->exists());
        $this->assertStringNotContainsString('atm_live_rahasia', LogAudit::all()->toJson());
    }

    public function test_satu_baris_per_anggota_dan_balapan_mencabut_key_ekstra(): void
    {
        $u = $this->anggota();
        Http::fake(function (Permintaan $r) use ($u) {
            if ($r->method() === 'POST' && $r->url() === self::ATM.'/api-keys') {
                // Permintaan lain menang balapan tepat saat key ini dibuat
                KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 41]);

                return Http::response(['api_key' => ['id' => 42], 'plain_key' => 'atm_live_ekstra'], 201);
            }

            return match ($r->method().' '.$r->url()) {
                'DELETE '.self::ATM.'/api-keys/42' => Http::response(null, 204),
                'GET '.self::ATM.'/api-keys/41' => Http::response(['id' => 41, 'revoked_at' => null]),
                'POST '.self::ATM.'/api-keys/41/reveal' => Http::response(['plain_key' => 'atm_live_pemenang']),
            };
        });

        $this->assertSame('atm_live_pemenang', app(GatewayPwtAi::class)->kunciUntuk($u));
        Http::assertSent(fn (Permintaan $r) => $r->method() === 'DELETE' && $r->url() === self::ATM.'/api-keys/42');
        $this->assertSame(1, KunciPwtAi::where('user_id', $u->id)->count());
    }

    // ---------- Pencabutan ----------

    public function test_blokir_mencabut_kunci(): void
    {
        $u = $this->anggota();
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 41]);
        Http::fake([self::ATM.'/api-keys/41' => Http::response(null, 204)]);

        $this->actingAs($this->anggota(User::ADMIN))->patch(route('admin.anggota.blokir', $u), ['blokir' => 1])->assertRedirect();

        Http::assertSent(fn (Permintaan $r) => $r->method() === 'DELETE' && $r->url() === self::ATM.'/api-keys/41');
        $this->assertNotNull(KunciPwtAi::sole()->dicabut_at);
    }

    public function test_blokir_tetap_jalan_saat_token_manager_mati(): void
    {
        $u = $this->anggota();
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 41]);
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->actingAs($this->anggota(User::ADMIN))->patch(route('admin.anggota.blokir', $u), ['blokir' => 1])->assertRedirect();

        $this->assertNotNull($u->fresh()->diblokir_at);
        $this->assertNull(KunciPwtAi::sole()->dicabut_at);
        $this->assertTrue(LogAudit::where('aksi', 'pwt_ai.cabut_gagal')->exists());
    }

    public function test_hapus_akun_mencabut_kunci(): void
    {
        $u = $this->anggota(User::ANGGOTA, ['email' => 'pergi@contoh.test']);
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 41]);
        Http::fake([self::ATM.'/api-keys/41' => Http::response(null, 204)]);

        $this->actingAs($u)->delete(route('saya.hapus.proses'), ['konfirmasi' => 'pergi@contoh.test'])->assertRedirect(route('beranda'));

        Http::assertSent(fn (Permintaan $r) => $r->method() === 'DELETE' && $r->url() === self::ATM.'/api-keys/41');
        $this->assertNotNull(KunciPwtAi::sole()->dicabut_at);
    }

    public function test_cocokkan_mencabut_sisa_yang_gagal(): void
    {
        $diblokir = $this->anggota();
        $diblokir->forceFill(['diblokir_at' => now()])->save();
        $terhapus = $this->anggota();
        $sehat = $this->anggota();
        KunciPwtAi::create(['user_id' => $diblokir->id, 'atm_key_id' => 41]);
        KunciPwtAi::create(['user_id' => $terhapus->id, 'atm_key_id' => 42]);
        KunciPwtAi::create(['user_id' => $sehat->id, 'atm_key_id' => 43]);
        $terhapus->delete();
        Http::fake([self::ATM.'/api-keys/*' => Http::response(null, 204)]);

        $this->artisan('pwt-ai:cocokkan')->expectsOutputToContain('Dicabut: 2')->assertSuccessful();

        $this->assertNotNull(KunciPwtAi::where('atm_key_id', 41)->sole()->dicabut_at);
        $this->assertNotNull(KunciPwtAi::where('atm_key_id', 42)->sole()->dicabut_at);
        $this->assertNull(KunciPwtAi::where('atm_key_id', 43)->sole()->dicabut_at);
        Http::assertSentCount(2);
    }

    public function test_cocokkan_gagal_dilaporkan_dan_keluar_tidak_nol(): void
    {
        $u = $this->anggota();
        $u->forceFill(['diblokir_at' => now()])->save();
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 41]);
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->artisan('pwt-ai:cocokkan')->expectsOutputToContain('Gagal: 1')->assertFailed();
    }

    // ---------- Perbaikan review akhir ----------

    public static function kunciMati(): array
    {
        return [
            'kedaluwarsa' => [['id' => 41, 'revoked_at' => null, 'expires_at' => '2026-01-01T00:00:00Z', 'revealable' => true]],
            'tidak bisa direveal' => [['id' => 41, 'revoked_at' => null, 'expires_at' => null, 'revealable' => false]],
        ];
    }

    #[DataProvider('kunciMati')]
    public function test_kunci_kedaluwarsa_atau_tidak_bisa_direveal_diganti_baru(array $info): void
    {
        [$u, $token] = $this->anggotaDenganToken();
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 41]);
        Http::fake([
            self::ATM.'/api-keys/41' => Http::response($info),
            self::ATM.'/api-keys' => Http::response(['api_key' => ['id' => 42], 'plain_key' => 'atm_live_y'], 201),
        ]);

        $this->ambil($token)->assertOk()->assertJsonPath('data.kunci', 'atm_live_y');
        Http::assertNotSent(fn (Permintaan $r) => str_ends_with($r->url(), '/reveal'));
        $this->assertSame(42, KunciPwtAi::sole()->atm_key_id);
    }

    public function test_balapan_mengganti_baris_lama_mencabut_key_ekstra(): void
    {
        $u = $this->anggota();
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 41, 'dicabut_at' => now()]);
        Http::fake(function (Permintaan $r) use ($u) {
            if ($r->method() === 'POST' && $r->url() === self::ATM.'/api-keys') {
                // Permintaan lain mengganti baris yang sama tepat saat key ini dibuat
                KunciPwtAi::where('user_id', $u->id)->update(['atm_key_id' => 43, 'dicabut_at' => null]);

                return Http::response(['api_key' => ['id' => 42], 'plain_key' => 'atm_live_ekstra'], 201);
            }

            return match ($r->method().' '.$r->url()) {
                'DELETE '.self::ATM.'/api-keys/42' => Http::response(null, 204),
                'GET '.self::ATM.'/api-keys/43' => Http::response(['id' => 43, 'revoked_at' => null, 'expires_at' => null, 'revealable' => true]),
                'POST '.self::ATM.'/api-keys/43/reveal' => Http::response(['plain_key' => 'atm_live_pemenang']),
            };
        });

        $this->assertSame('atm_live_pemenang', app(GatewayPwtAi::class)->kunciUntuk($u));
        Http::assertSent(fn (Permintaan $r) => $r->method() === 'DELETE' && $r->url() === self::ATM.'/api-keys/42');
        $this->assertSame(43, KunciPwtAi::sole()->atm_key_id);
    }

    public function test_key_ekstra_yang_gagal_dicabut_dicatat_di_audit(): void
    {
        $u = $this->anggota();
        Http::fake(function (Permintaan $r) use ($u) {
            if ($r->method() === 'POST' && $r->url() === self::ATM.'/api-keys') {
                KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 41]);

                return Http::response(['api_key' => ['id' => 42], 'plain_key' => 'atm_live_ekstra'], 201);
            }
            if ($r->method() === 'DELETE') {
                throw new ConnectionException('timeout');
            }

            return match ($r->method().' '.$r->url()) {
                'GET '.self::ATM.'/api-keys/41' => Http::response(['id' => 41, 'revoked_at' => null, 'expires_at' => null, 'revealable' => true]),
                'POST '.self::ATM.'/api-keys/41/reveal' => Http::response(['plain_key' => 'atm_live_pemenang']),
            };
        });

        $this->assertSame('atm_live_pemenang', app(GatewayPwtAi::class)->kunciUntuk($u));
        $this->assertSame(42, LogAudit::where('aksi', 'pwt_ai.cabut_gagal')->sole()->data['atm_key_id']);
    }

    public function test_batas_permintaan_kunci_5_per_menit_per_anggota(): void
    {
        [$u, $token] = $this->anggotaDenganToken();
        KunciPwtAi::create(['user_id' => $u->id, 'atm_key_id' => 41]);
        Http::fake([
            self::ATM.'/api-keys/41' => Http::response(['id' => 41, 'revoked_at' => null, 'expires_at' => null, 'revealable' => true]),
            self::ATM.'/api-keys/41/reveal' => Http::response(['plain_key' => 'atm_live_x']),
        ]);

        foreach (range(1, 5) as $_) {
            $this->ambil($token)->assertOk();
        }
        $this->ambil($token)->assertTooManyRequests();
    }

    public function test_batas_waktu_panggilan_token_manager_pendek(): void
    {
        [$u, $token] = $this->anggotaDenganToken();
        Http::fake([self::ATM.'/api-keys' => Http::response(['api_key' => ['id' => 41], 'plain_key' => 'atm_live_x'], 201)]);
        $this->ambil($token)->assertOk();

        $this->assertLessThanOrEqual(5, (new \ReflectionClass(GatewayPwtAi::class))->getConstant('BATAS_DETIK'));
    }
}
