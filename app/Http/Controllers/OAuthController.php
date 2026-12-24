<?php

namespace App\Http\Controllers;

use App\Api\Izin;
use App\Models\OauthKlien;
use App\Models\OauthKode;
use App\Models\TokenApi;
use App\Support\Audit;
use App\Support\Situs;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Server OAuth 2.1 ringan untuk konektor MCP (claude.ai, dsb.):
 * - metadata RFC 9728 (resource) & RFC 8414 (authorization server)
 * - pendaftaran klien dinamis RFC 7591 (tanpa login, dibatasi per IP)
 * - /oauth/authorize: pengurus login Google lalu menyetujui izin (halaman persetujuan)
 * - /oauth/token: kode + PKCE S256 → token_api biasa (1 hari) + refresh token berotasi
 */
class OAuthController extends Controller
{
    public const SCOPE = 'mcp';

    /** Scope extension PWT AI: hanya untuk klien OauthKlien::PWT_AI, boleh disetujui anggota biasa. */
    public const SCOPE_AI = 'ai';

    // ---------- Metadata ----------

    public function metadataSumber(): JsonResponse
    {
        return self::json([
            'resource' => url('/mcp'),
            'authorization_servers' => [url('/')],
            'scopes_supported' => [self::SCOPE],
            'bearer_methods_supported' => ['header'],
            'resource_name' => 'Panel Terratai',
            'resource_documentation' => url('/admin/token-api'),
        ]);
    }

    public function metadataServer(): JsonResponse
    {
        return self::json([
            'issuer' => url('/'),
            'authorization_endpoint' => route('oauth.authorize'),
            'token_endpoint' => route('oauth.token'),
            'registration_endpoint' => route('oauth.register'),
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none', 'client_secret_post', 'client_secret_basic'],
            'scopes_supported' => [self::SCOPE, self::SCOPE_AI],
        ]);
    }

    // ---------- Pendaftaran klien (RFC 7591) ----------

    public function daftar(Request $request): JsonResponse
    {
        $data = $request->json()->all() ?: $request->all();
        $uris = $data['redirect_uris'] ?? null;
        if (! is_array($uris) || $uris === [] || count($uris) > 5) {
            return self::galat('invalid_redirect_uri', 'redirect_uris wajib berisi 1–5 URL.', 400);
        }
        foreach ($uris as $uri) {
            if (! is_string($uri) || strlen($uri) > 500 || ! OauthKlien::redirectAman($uri)) {
                return self::galat('invalid_redirect_uri', 'Redirect URI harus https (atau http ke localhost).', 400);
            }
        }
        $metode = in_array($data['token_endpoint_auth_method'] ?? 'none', ['client_secret_post', 'client_secret_basic'], true)
            ? $data['token_endpoint_auth_method'] : 'none';
        $secret = $metode === 'none' ? null : Str::random(48);

        $klien = new OauthKlien(['nama' => mb_substr(trim(strip_tags((string) ($data['client_name'] ?? ''))) ?: 'Klien MCP', 0, 100)]);
        $klien->forceFill([
            'client_id' => 'kaipc_'.Str::random(32),
            'secret_hash' => $secret ? hash('sha256', $secret) : null,
            'redirect_uris' => array_values(array_unique($uris)),
        ])->save();

        return self::json(array_filter([
            'client_id' => $klien->client_id,
            'client_secret' => $secret,
            'client_id_issued_at' => $klien->created_at->timestamp,
            'client_secret_expires_at' => $secret ? 0 : null,
            'client_name' => $klien->nama,
            'redirect_uris' => $klien->redirect_uris,
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            'token_endpoint_auth_method' => $metode,
            'scope' => self::SCOPE,
        ], fn ($v) => $v !== null), 201);
    }

    // ---------- Persetujuan ----------

    public function izinkanForm(Request $request): View
    {
        [$klien, $param, $galat] = $this->periksaPermintaan($request);
        $user = $request->user();

        if ($klien && $param['scope'] === self::SCOPE_AI) {
            return view('oauth.izinkan-ai', [
                'param' => $param,
                'galat' => $galat ?? (! $user->can('pakai-pwt-ai') ? 'Akunmu belum bisa memakai PWT AI. Lengkapi profil anggota dulu.' : null),
            ]);
        }

        return view('oauth.izinkan', [
            'klien' => $klien,
            'param' => $param,
            'galat' => $galat ?? (! $user->can('akses-admin') ? 'Hanya pengurus yang bisa menyambungkan panel ke aplikasi lain.' : null),
            'izin' => Izin::untuk($user),
            'hostRedirect' => $klien ? parse_url($param['redirect_uri'], PHP_URL_HOST) : null,
        ]);
    }

    public function izinkan(Request $request): View
    {
        [$klien, $param, $galat] = $this->periksaPermintaan($request);
        abort_if($klien === null || $galat !== null, 400, $galat ?? 'Permintaan tidak sah.');
        $user = $request->user();

        if ($param['scope'] === self::SCOPE_AI) {
            return $this->izinkanAi($request, $klien, $param);
        }

        if ($request->input('keputusan') !== 'izinkan' || ! $user->can('akses-admin')) {
            return self::alihkan($param['redirect_uri'], ['error' => 'access_denied', 'state' => $param['state']]);
        }
        $data = $request->validate([
            'izin' => ['required', 'array', 'min:1'],
            'izin.*' => [Rule::in(array_keys(Izin::untuk($user)))],
            'masa' => ['required', Rule::in([30, 90])],
        ], ['izin.required' => 'Centang minimal satu izin.']);

        $kode = Str::random(48);
        $catatan = new OauthKode;
        $catatan->forceFill([
            'hash' => hash('sha256', $kode),
            'klien_id' => $klien->id,
            'user_id' => $user->id,
            'redirect_uri' => $param['redirect_uri'],
            'code_challenge' => $param['code_challenge'],
            'izin' => Izin::saring($user, $data['izin']),
            'hari' => (int) $data['masa'],
            'kedaluwarsa_at' => now()->addMinutes(10),
        ])->save();
        Audit::catat('oauth.izinkan', $klien, ['klien' => $klien->nama, 'redirect' => parse_url($param['redirect_uri'], PHP_URL_HOST), 'izin' => $catatan->izin]);

        return self::alihkan($param['redirect_uri'], ['code' => $kode, 'state' => $param['state'], 'iss' => url('/')]);
    }

    private function izinkanAi(Request $request, OauthKlien $klien, array $param): View
    {
        $user = $request->user();
        if ($request->input('keputusan') !== 'izinkan' || ! $user->can('pakai-pwt-ai')) {
            return self::alihkan($param['redirect_uri'], ['error' => 'access_denied', 'state' => $param['state']]);
        }

        $kode = Str::random(48);
        $catatan = new OauthKode;
        $catatan->forceFill([
            'hash' => hash('sha256', $kode),
            'klien_id' => $klien->id,
            'user_id' => $user->id,
            'redirect_uri' => $param['redirect_uri'],
            'code_challenge' => $param['code_challenge'],
            'izin' => [self::SCOPE_AI],
            'hari' => 0,
            'kedaluwarsa_at' => now()->addMinutes(10),
        ])->save();
        Audit::catat('oauth.izinkan', $klien, ['klien' => $klien->nama, 'redirect' => parse_url($param['redirect_uri'], PHP_URL_SCHEME), 'izin' => [self::SCOPE_AI]]);

        return self::alihkan($param['redirect_uri'], ['code' => $kode, 'state' => $param['state'], 'iss' => url('/')]);
    }

    /** @return array{0: ?OauthKlien, 1: array, 2: ?string} */
    private function periksaPermintaan(Request $request): array
    {
        $param = [
            'client_id' => (string) $request->input('client_id'),
            'redirect_uri' => (string) $request->input('redirect_uri'),
            'response_type' => (string) $request->input('response_type'),
            'code_challenge' => (string) $request->input('code_challenge'),
            'code_challenge_method' => (string) $request->input('code_challenge_method'),
            'state' => $request->input('state') !== null ? (string) $request->input('state') : null,
            'scope' => (string) $request->input('scope', self::SCOPE),
            'resource' => $request->input('resource') !== null ? (string) $request->input('resource') : null,
        ];
        $klien = OauthKlien::where('client_id', $param['client_id'])->first();
        // Tanpa klien/redirect yang cocok, JANGAN mengalihkan ke mana pun (cegah open redirect)
        if (! $klien || ! $klien->punyaRedirect($param['redirect_uri'])) {
            return [null, $param, 'Aplikasi atau alamat kembali tidak dikenal. Mulai ulang penyambungan dari aplikasinya.'];
        }
        $untukAi = $klien->client_id === OauthKlien::PWT_AI;
        $galat = match (true) {
            $untukAi !== ($param['scope'] === self::SCOPE_AI) => 'Scope tidak didukung untuk aplikasi ini.',
            $untukAi && ! in_array($param['resource'] === null ? null : rtrim($param['resource'], '/'), [null, url('/')], true) => 'Sumber yang diminta bukan server ini.',
            $untukAi && app(Situs::class)->ambil('pwt_ai_aktif') !== '1' => 'PWT AI sedang dinonaktifkan oleh pengurus.',
            $param['response_type'] !== 'code' => 'response_type harus "code".',
            $param['code_challenge_method'] !== 'S256' || ! preg_match('/^[A-Za-z0-9_\-]{43,128}$/', $param['code_challenge']) => 'Aplikasi wajib memakai PKCE S256.',
            $param['resource'] !== null && rtrim($param['resource'], '/') !== url('/mcp') && rtrim($param['resource'], '/') !== url('/') => 'Sumber yang diminta bukan server ini.',
            default => null,
        };

        return [$klien, $param, $galat];
    }

    // ---------- Token ----------

    public function token(Request $request): JsonResponse
    {
        $klien = $this->klienDariPermintaan($request);
        if (! $klien) {
            return self::galat('invalid_client', 'Klien tidak dikenal atau rahasia klien salah.', 401);
        }

        return match ($request->input('grant_type')) {
            'authorization_code' => $this->tukarKode($request, $klien),
            'refresh_token' => $this->perbarui($request, $klien),
            default => self::galat('unsupported_grant_type', 'grant_type harus authorization_code atau refresh_token.'),
        };
    }

    private function klienDariPermintaan(Request $request): ?OauthKlien
    {
        $id = $request->input('client_id');
        $rahasia = $request->input('client_secret');
        if ($request->getUser() !== null) {
            $id ??= urldecode((string) $request->getUser());
            $rahasia ??= urldecode((string) $request->getPassword());
        }
        $klien = is_string($id) ? OauthKlien::where('client_id', $id)->first() : null;
        if (! $klien || ($klien->secret_hash && ! hash_equals($klien->secret_hash, hash('sha256', (string) $rahasia)))) {
            return null;
        }

        return $klien;
    }

    private function tukarKode(Request $request, OauthKlien $klien): JsonResponse
    {
        $kode = OauthKode::where('hash', hash('sha256', (string) $request->input('code')))->with('pemilik')->first();
        if (! $kode || $kode->klien_id !== $klien->id || $kode->kedaluwarsa_at->isPast()) {
            return self::galat('invalid_grant', 'Kode otorisasi tidak sah atau kedaluwarsa.');
        }
        if ($kode->dipakai_at) {
            // Kode dipakai ulang: kemungkinan dicuri. Cabut token yang pernah diterbitkan dari kode ini.
            TokenApi::whereKey($kode->token_id)->whereNull('dicabut_at')->update(['dicabut_at' => now()]);

            return self::galat('invalid_grant', 'Kode otorisasi sudah dipakai.');
        }
        $verifier = (string) $request->input('code_verifier');
        $tantangan = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        if ($request->input('redirect_uri') !== $kode->redirect_uri || ! preg_match('/^[A-Za-z0-9._~\-]{43,128}$/', $verifier) || ! hash_equals($kode->code_challenge, $tantangan)) {
            return self::galat('invalid_grant', 'redirect_uri atau code_verifier tidak cocok.');
        }

        $hasil = DB::transaction(function () use ($kode, $klien) {
            // Tandai dipakai secara atomik: dua penukaran bersamaan, hanya satu yang menang
            if (OauthKode::whereKey($kode->id)->whereNull('dipakai_at')->update(['dipakai_at' => now()]) !== 1) {
                return null;
            }
            $pemilik = $kode->pemilik;
            if ($kode->izin === [self::SCOPE_AI]) {
                if (! $pemilik || $pemilik->diblokir_at || ! $pemilik->can('pakai-pwt-ai')) {
                    return null;
                }
                [$token, $akses] = TokenApi::terbitkanAi($pemilik, $klien);
                OauthKode::whereKey($kode->id)->update(['token_id' => $token->id]);

                return [$token, $akses, null, self::SCOPE_AI];
            }
            if (! $pemilik || $pemilik->diblokir_at || ! $pemilik->can('akses-admin')) {
                return null;
            }
            [$token, $akses, $refresh] = TokenApi::terbitkanOauth($pemilik, $klien, $kode->izin, $kode->hari);
            OauthKode::whereKey($kode->id)->update(['token_id' => $token->id]);

            return [$token, $akses, $refresh];
        });
        if (! $hasil) {
            return self::galat('invalid_grant', 'Kode otorisasi tidak bisa dipakai.');
        }

        return self::jawabanToken(...$hasil);
    }

    private function perbarui(Request $request, OauthKlien $klien): JsonResponse
    {
        $token = TokenApi::where('refresh_hash', hash('sha256', (string) $request->input('refresh_token')))->with('pemilik')->first();
        $pemilik = $token?->pemilik;
        if (! $token || $token->klien_id !== $klien->id || $token->dicabut_at || ! $token->refresh_kedaluwarsa_at?->isFuture()
            || ! $pemilik || $pemilik->diblokir_at || ! $pemilik->can('akses-admin')) {
            return self::galat('invalid_grant', 'Refresh token tidak sah, dicabut, atau kedaluwarsa. Sambungkan ulang.');
        }
        // Izin disaring ulang sesuai peran sekarang
        $token->izin = Izin::saring($pemilik, $token->izin ?? []);
        [$akses, $refresh] = $token->putar();

        return self::jawabanToken($token, $akses, $refresh);
    }

    private static function jawabanToken(TokenApi $token, string $akses, ?string $refresh, string $scope = self::SCOPE): JsonResponse
    {
        return self::json(array_filter([
            'access_token' => $akses,
            'token_type' => 'Bearer',
            'expires_in' => max(60, (int) round(now()->diffInSeconds($token->kedaluwarsa_at))),
            'refresh_token' => $refresh,
            'scope' => $scope,
        ], fn ($v) => $v !== null));
    }

    private static function alihkan(string $uri, array $param): View
    {
        $param = array_filter($param, fn ($v) => $v !== null);
        $tujuan = $uri.(str_contains($uri, '?') ? '&' : '?').http_build_query($param);

        // Halaman perantara (bukan 302): CSP form-action tidak mengizinkan redirect form ke domain lain
        return view('oauth.alihkan', ['tujuan' => $tujuan, 'host' => parse_url($uri, PHP_URL_HOST)]);
    }

    private static function json(array $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache'], JSON_UNESCAPED_SLASHES);
    }

    private static function galat(string $kode, string $pesan, int $status = 400): JsonResponse
    {
        return self::json(['error' => $kode, 'error_description' => $pesan], $status);
    }
}
