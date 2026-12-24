<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Klien OAuth yang mendaftar sendiri (RFC 7591), misal konektor claude.ai. Nama dari klien = tidak tepercaya. */
#[Fillable(['nama'])]
class OauthKlien extends Model
{
    /** Klien tetap extension PWT AI (VS Code / Antigravity), dibuat lewat migrasi. */
    public const PWT_AI = 'pwt-ai-extension';

    protected $table = 'oauth_klien';

    protected function casts(): array
    {
        return ['redirect_uris' => 'array'];
    }

    public function punyaRedirect(?string $uri): bool
    {
        return is_string($uri) && in_array($uri, $this->redirect_uris ?? [], true);
    }

    /** Hanya https, atau http ke komputer sendiri (klien desktop/CLI). */
    public static function redirectAman(string $uri): bool
    {
        $bagian = parse_url($uri);
        if (! $bagian || empty($bagian['scheme']) || empty($bagian['host']) || isset($bagian['fragment']) || isset($bagian['user'])) {
            return false;
        }

        return $bagian['scheme'] === 'https'
            || ($bagian['scheme'] === 'http' && in_array($bagian['host'], ['localhost', '127.0.0.1', '[::1]'], true));
    }
}
