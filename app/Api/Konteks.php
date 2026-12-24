<?php

namespace App\Api;

use App\Models\TokenApi;
use App\Models\User;

/** Siapa yang memanggil aksi: pemilik token dan tokennya. */
final class Konteks
{
    public function __construct(public User $user, public TokenApi $token) {}

    /** Boleh melihat email/WA/usia anggota dan kontak pengaju kemitraan. */
    public function bolehPribadi(): bool
    {
        return $this->token->boleh('anggota-pribadi');
    }
}
