<?php

namespace Tests\Feature;

use App\Models\OauthKlien;
use App\Models\Pengaturan;
use App\Models\TokenApi;
use App\Models\User;
use App\Support\Situs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** OAuth scope "ai": extension PWT AI disetujui anggota biasa, token 1 jam tanpa refresh, tidak berlaku di API panel. */
class OAuthPwtAiTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private const REDIRECT = 'antigravity://pwt-ai.pwt-ai/auth-callback';

    private string $verifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->verifier = str_repeat('a', 30).'-._~'.str_repeat('b', 20);
    }

    private function param(array $timpa = []): array
    {
        $tantangan = rtrim(strtr(base64_encode(hash('sha256', $this->verifier, true)), '+/', '-_'), '=');

        return array_replace(['response_type' => 'code', 'client_id' => OauthKlien::PWT_AI, 'redirect_uri' => self::REDIRECT,
            'code_challenge' => $tantangan, 'code_challenge_method' => 'S256', 'state' => 'abc123', 'scope' => 'ai'], $timpa);
    }

    /** @return string|null kode dari halaman perantara */
    private function setujui(User $u, array $timpa = []): ?string
    {
        $res = $this->actingAs($u)->post(route('oauth.authorize.setuju'), $this->param($timpa) + ['keputusan' => 'izinkan']);
        auth()->logout();
        preg_match('/[?&]code=([A-Za-z0-9]+)/', html_entity_decode((string) $res->getContent()), $m);

        return $m[1] ?? null;
    }

    private function tukar(string $kode)
    {
        return $this->post('/oauth/token', ['grant_type' => 'authorization_code', 'code' => $kode, 'client_id' => OauthKlien::PWT_AI,
            'redirect_uri' => self::REDIRECT, 'code_verifier' => $this->verifier]);
    }

    public function test_anggota_biasa_menyetujui_dan_menerima_token_ai_tanpa_refresh(): void
    {
        $this->freezeSecond();
        $anggota = $this->anggota();
        $this->actingAs($anggota)->get(route('oauth.authorize', $this->param()))->assertOk()
            ->assertSee('PWT AI')->assertSee('diteruskan ke penyedia model pihak ketiga')->assertSee('Izinkan');
        auth()->logout();

        $res = $this->actingAs($anggota)->post(route('oauth.authorize.setuju'), $this->param() + ['keputusan' => 'izinkan'])->assertOk();
        $this->assertStringContainsString(self::REDIRECT.'?code=', html_entity_decode($res->getContent()));
        $this->assertStringContainsString('state=abc123', html_entity_decode($res->getContent()));
        auth()->logout();
        preg_match('/[?&]code=([A-Za-z0-9]+)/', html_entity_decode($res->getContent()), $m);

        $token = $this->tukar($m[1])->assertOk()
            ->assertJsonPath('scope', 'ai')->assertJsonPath('token_type', 'Bearer')->assertJsonPath('expires_in', 3600)
            ->assertJsonMissingPath('refresh_token')->json('access_token');

        $baris = TokenApi::cari($token);
        $this->assertSame(['ai'], $baris->izin);
        $this->assertSame($anggota->id, $baris->user_id);
        $this->assertNull($baris->refresh_hash);
        $this->assertTrue($baris->kedaluwarsa_at->between(now()->addMinutes(59), now()->addMinutes(61)));
    }

    public function test_scope_ai_ditolak_untuk_klien_lain(): void
    {
        $clientId = $this->postJson('/oauth/register', ['client_name' => 'Lain', 'redirect_uris' => ['https://lain.test/cb']])->assertCreated()->json('client_id');
        $param = ['client_id' => $clientId, 'redirect_uri' => 'https://lain.test/cb'];

        $this->actingAs($this->anggota(User::PENGURUS))->get(route('oauth.authorize', $this->param($param)))
            ->assertSee('Scope tidak didukung untuk aplikasi ini.')->assertDontSee('Izinkan');
        $this->assertNull($this->setujui($this->anggota(User::PENGURUS), $param));
    }

    public function test_klien_pwt_ai_tidak_bisa_meminta_scope_mcp(): void
    {
        $this->actingAs($this->anggota(User::PENGURUS))->get(route('oauth.authorize', $this->param(['scope' => 'mcp'])))
            ->assertSee('Scope tidak didukung untuk aplikasi ini.');
        $this->assertNull($this->setujui($this->anggota(User::PENGURUS), ['scope' => 'mcp']));
    }

    public function test_anggota_diblokir_atau_profil_belum_lengkap_tidak_bisa_menyetujui(): void
    {
        $diblokir = $this->anggota();
        $diblokir->forceFill(['diblokir_at' => now()])->save();
        $this->assertNull($this->setujui($diblokir));

        $baru = $this->anggota(User::ANGGOTA, ['profil_lengkap_at' => null]);
        $this->assertNull($this->setujui($baru));

        $this->assertSame(0, TokenApi::count());
    }

    public function test_pemilik_diblokir_setelah_setuju_tidak_mendapat_token(): void
    {
        $anggota = $this->anggota();
        $kode = $this->setujui($anggota);
        $anggota->forceFill(['diblokir_at' => now()])->save();

        $this->tukar($kode)->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
        $this->assertSame(0, TokenApi::count());
    }

    public function test_pwt_ai_nonaktif_menolak_persetujuan(): void
    {
        Pengaturan::create(['kunci' => 'pwt_ai_aktif', 'nilai' => '0']);
        Situs::lupakanCache();
        $this->app->forgetInstance(Situs::class);

        $this->actingAs($this->anggota())->get(route('oauth.authorize', $this->param()))->assertSee('PWT AI sedang dinonaktifkan')->assertDontSee('Izinkan');
        auth()->logout();
        $this->assertNull($this->setujui($this->anggota()));
    }

    public function test_token_ai_ditolak_di_api_panel_dan_mcp(): void
    {
        $kode = $this->setujui($this->anggota(User::ADMIN));
        $token = $this->tukar($kode)->assertOk()->json('access_token');

        $this->assertContains($this->getJson('/api/v1/ringkasan_panel', ['Authorization' => "Bearer {$token}"])->status(), [401, 403]);
        $this->assertContains($this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], ['Authorization' => "Bearer {$token}"])->status(), [401, 403]);
    }

    public function test_metadata_menyebut_scope_ai(): void
    {
        $this->getJson('/.well-known/oauth-authorization-server')->assertOk()->assertJsonPath('scopes_supported', ['mcp', 'ai']);
    }
}
