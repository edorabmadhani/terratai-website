<?php

namespace Tests\Feature;

use App\Models\OauthKlien;
use App\Models\TokenApi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** OAuth 2.1 untuk konektor MCP (claude.ai): DCR, persetujuan, PKCE, token, refresh, dan penolakan. */
class OAuthMcpTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private const REDIRECT = 'https://claude.ai/api/mcp/auth_callback';

    private string $verifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->verifier = str_repeat('v', 20).'-._~'.str_repeat('w', 30);
    }

    private function tantangan(): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $this->verifier, true)), '+/', '-_'), '=');
    }

    private function daftarKlien(): string
    {
        return $this->postJson('/oauth/register', ['client_name' => 'Claude', 'redirect_uris' => [self::REDIRECT], 'token_endpoint_auth_method' => 'none'])
            ->assertCreated()->json('client_id');
    }

    private function paramOtorisasi(string $clientId): array
    {
        return ['response_type' => 'code', 'client_id' => $clientId, 'redirect_uri' => self::REDIRECT, 'code_challenge' => $this->tantangan(),
            'code_challenge_method' => 'S256', 'state' => 'abc123', 'scope' => 'mcp', 'resource' => url('/mcp')];
    }

    /** Persetujuan → kode dari halaman perantara. */
    private function setujui(User $u, string $clientId, array $izin = ['baca']): string
    {
        $res = $this->actingAs($u)->post(route('oauth.authorize.setuju'), $this->paramOtorisasi($clientId) + ['keputusan' => 'izinkan', 'izin' => $izin, 'masa' => 30])->assertOk();
        preg_match('/code=([A-Za-z0-9]+)/', $res->getContent(), $m);
        $this->assertStringContainsString('state=abc123', html_entity_decode($res->getContent()));
        auth()->logout();

        return $m[1];
    }

    private function tukar(string $clientId, string $kode, array $timpa = [])
    {
        return $this->post('/oauth/token', array_replace(['grant_type' => 'authorization_code', 'code' => $kode, 'client_id' => $clientId,
            'redirect_uri' => self::REDIRECT, 'code_verifier' => $this->verifier], $timpa));
    }

    public function test_metadata_dan_401_menunjuk_server_oauth(): void
    {
        $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk()
            ->assertJsonPath('resource', url('/mcp'))->assertJsonPath('authorization_servers.0', url('/'));
        $this->getJson('/.well-known/oauth-authorization-server')->assertOk()
            ->assertJsonPath('code_challenge_methods_supported.0', 'S256')->assertJsonPath('registration_endpoint', url('/oauth/register'));

        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer realm="mcp", resource_metadata="'.url('/.well-known/oauth-protected-resource/mcp').'"');
        $this->getJson('/api/v1')->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer resource_metadata="'.url('/.well-known/oauth-protected-resource/mcp').'"');
    }

    public function test_alur_lengkap_sampai_memanggil_mcp_dan_refresh(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $clientId = $this->daftarKlien();

        // Tamu diarahkan login dulu
        $this->get(route('oauth.authorize', $this->paramOtorisasi($clientId)))->assertRedirect(route('masuk'));
        $this->actingAs($pengurus)->get(route('oauth.authorize', $this->paramOtorisasi($clientId)))->assertOk()
            ->assertSee('Claude')->assertSee('claude.ai')->assertSee('Izinkan')->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $kode = $this->setujui($pengurus, $clientId, ['baca']);
        $token = $this->tukar($clientId, $kode)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('token_type', 'Bearer')->json();
        $this->assertStringStartsWith('kaip_', $token['access_token']);

        $tools = $this->withHeaders(['Authorization' => 'Bearer '.$token['access_token'], 'Accept' => 'application/json, text/event-stream'])
            ->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => (object) []])->assertOk()->json('result.tools');
        $this->assertContains('ringkasan_panel', array_column($tools, 'name'));
        $this->assertNotContains('buat_acara', array_column($tools, 'name'), 'izin hanya baca');

        // Token terlihat di panel sebagai OAuth
        $this->actingAs($pengurus)->get(route('admin.token-api.index'))->assertSee('OAuth: Claude');
        auth()->logout();

        // Refresh: token lama mati, yang baru jalan
        $baru = $this->post('/oauth/token', ['grant_type' => 'refresh_token', 'refresh_token' => $token['refresh_token'], 'client_id' => $clientId])->assertOk()->json();
        $this->withHeaders(['Authorization' => 'Bearer '.$token['access_token']])->getJson('/api/v1')->assertUnauthorized();
        $this->withHeaders(['Authorization' => 'Bearer '.$baru['access_token']])->getJson('/api/v1')->assertOk();
        $this->post('/oauth/token', ['grant_type' => 'refresh_token', 'refresh_token' => $token['refresh_token'], 'client_id' => $clientId])->assertStatus(400);
        $this->assertSame(1, TokenApi::count(), 'rotasi memakai baris token yang sama');
    }

    public function test_kode_sekali_pakai_dan_pakai_ulang_mencabut_token(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $clientId = $this->daftarKlien();
        $kode = $this->setujui($pengurus, $clientId);

        $akses = $this->tukar($clientId, $kode)->assertOk()->json('access_token');
        $this->tukar($clientId, $kode)->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
        $this->withHeaders(['Authorization' => 'Bearer '.$akses])->getJson('/api/v1')->assertUnauthorized();
    }

    public function test_pkce_redirect_dan_klien_harus_cocok(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $clientId = $this->daftarKlien();

        $this->tukar($clientId, $this->setujui($pengurus, $clientId), ['code_verifier' => str_repeat('x', 50)])->assertStatus(400);
        $this->tukar($clientId, $this->setujui($pengurus, $clientId), ['redirect_uri' => 'https://claude.ai/lain'])->assertStatus(400);
        $lain = $this->daftarKlien();
        $this->tukar($lain, $this->setujui($pengurus, $clientId))->assertStatus(400);
        $this->tukar('kaipc_tidakada', 'x')->assertStatus(401)->assertJsonPath('error', 'invalid_client');
        $this->assertSame(0, TokenApi::count());
    }

    public function test_kode_kedaluwarsa_setelah_10_menit(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $clientId = $this->daftarKlien();
        $kode = $this->setujui($pengurus, $clientId);
        $this->travel(11)->minutes();

        $this->tukar($clientId, $kode)->assertStatus(400);
    }

    public function test_tanpa_pkce_atau_redirect_asing_tidak_dialihkan(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $clientId = $this->daftarKlien();

        $asing = $this->actingAs($pengurus)->get(route('oauth.authorize', ['redirect_uri' => 'https://jahat.test/cb'] + $this->paramOtorisasi($clientId)))->assertOk();
        $asing->assertSee('tidak dikenal')->assertDontSee('jahat.test')->assertDontSee('Izinkan');

        $tanpaPkce = $this->get(route('oauth.authorize', ['code_challenge_method' => 'plain'] + $this->paramOtorisasi($clientId)))->assertOk();
        $tanpaPkce->assertSee('PKCE S256')->assertDontSee('Izinkan');
        $this->post(route('oauth.authorize.setuju'), ['code_challenge_method' => 'plain', 'keputusan' => 'izinkan', 'izin' => ['baca'], 'masa' => 30] + $this->paramOtorisasi($clientId))->assertStatus(400);
    }

    public function test_pendaftaran_klien_menolak_redirect_tidak_aman(): void
    {
        foreach (['http://claude.ai/cb', 'javascript:alert(1)', 'https://u:p@claude.ai/cb', 'https://claude.ai/cb#x'] as $uri) {
            $this->postJson('/oauth/register', ['client_name' => 'X', 'redirect_uris' => [$uri]])->assertStatus(400);
        }
        $this->postJson('/oauth/register', ['client_name' => 'CLI', 'redirect_uris' => ['http://localhost:33418/callback']])->assertCreated();
        $rahasia = $this->postJson('/oauth/register', ['client_name' => 'Rahasia', 'redirect_uris' => [self::REDIRECT], 'token_endpoint_auth_method' => 'client_secret_post'])
            ->assertCreated()->assertJsonStructure(['client_secret']);
        $this->assertNotNull(OauthKlien::where('client_id', $rahasia->json('client_id'))->value('secret_hash'));
    }

    public function test_tolak_dan_anggota_biasa_tidak_bisa_menyetujui(): void
    {
        $clientId = $this->daftarKlien();
        $tolak = $this->actingAs($this->anggota(User::PENGURUS))->post(route('oauth.authorize.setuju'), $this->paramOtorisasi($clientId) + ['keputusan' => 'tolak'])->assertOk();
        $this->assertStringContainsString('error=access_denied', html_entity_decode($tolak->getContent()));

        $anggota = $this->anggota();
        $this->actingAs($anggota)->get(route('oauth.authorize', $this->paramOtorisasi($clientId)))->assertSee('Hanya pengurus')->assertDontSee('Izinkan');
        $res = $this->actingAs($anggota)->post(route('oauth.authorize.setuju'), $this->paramOtorisasi($clientId) + ['keputusan' => 'izinkan', 'izin' => ['baca'], 'masa' => 30]);
        $this->assertStringContainsString('error=access_denied', html_entity_decode($res->getContent()));
        $this->assertSame(0, TokenApi::count());
    }

    public function test_refresh_ditolak_setelah_dicabut_atau_turun_peran(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $clientId = $this->daftarKlien();
        $token = $this->tukar($clientId, $this->setujui($pengurus, $clientId))->json();

        $pengurus->forceFill(['peran' => User::ANGGOTA])->save();
        $this->post('/oauth/token', ['grant_type' => 'refresh_token', 'refresh_token' => $token['refresh_token'], 'client_id' => $clientId])->assertStatus(400);

        $pengurus->forceFill(['peran' => User::PENGURUS])->save();
        TokenApi::query()->update(['dicabut_at' => now()]);
        $this->post('/oauth/token', ['grant_type' => 'refresh_token', 'refresh_token' => $token['refresh_token'], 'client_id' => $clientId])->assertStatus(400);
    }

    public function test_izin_dibatasi_peran_saat_persetujuan(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $clientId = $this->daftarKlien();
        $this->actingAs($pengurus)->post(route('oauth.authorize.setuju'), $this->paramOtorisasi($clientId) + ['keputusan' => 'izinkan', 'izin' => ['baca', 'pembayaran'], 'masa' => 30])
            ->assertSessionHasErrors('izin.1');
    }
}
