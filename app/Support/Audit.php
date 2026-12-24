<?php

namespace App\Support;

use App\Models\LogAudit;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    /** Catat aksi penting (peran, blokir, ekspor, pembayaran, sertifikat, moderasi, acara). */
    public static function catat(string $aksi, ?Model $subjek = null, array $data = []): void
    {
        LogAudit::create([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'subjek_tipe' => $subjek ? class_basename($subjek) : null,
            'subjek_id' => $subjek?->getKey(),
            // Aksi lewat API/MCP ditandai nama tokennya
            'data' => ($data + array_filter(['lewat_token' => request()?->attributes->get('token_api')?->nama])) ?: null,
            'ip' => request()?->ip(),
        ]);
    }
}
