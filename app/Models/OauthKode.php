<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kode otorisasi OAuth: sekali pakai, 10 menit, terikat klien + redirect_uri + PKCE. Hanya hash yang disimpan. */
class OauthKode extends Model
{
    protected $table = 'oauth_kode';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['izin' => 'array', 'kedaluwarsa_at' => 'datetime', 'dipakai_at' => 'datetime'];
    }

    /** @return BelongsTo<OauthKlien, $this> */
    public function klien(): BelongsTo
    {
        return $this->belongsTo(OauthKlien::class, 'klien_id');
    }

    /** @return BelongsTo<User, $this> */
    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
