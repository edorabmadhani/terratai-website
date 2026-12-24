<?php

namespace App\Console\Commands;

use App\Models\KunciPwtAi;
use App\Services\GatewayPwtAi;
use Illuminate\Console\Command;

/**
 * Cabut kunci PWT AI yang masih aktif padahal pemiliknya sudah dihapus, diblokir, atau profilnya tidak lengkap
 * (cadangan bila pencabutan saat blokir/hapus akun gagal karena Token Manager tidak bisa dihubungi).
 * Saklar `pwt_ai_aktif` sengaja tidak dihitung: mematikannya hanya menghentikan penerbitan kunci baru.
 */
class CocokkanPwtAi extends Command
{
    protected $signature = 'pwt-ai:cocokkan';

    protected $description = 'Cabut kunci PWT AI milik akun yang dihapus, diblokir, atau profilnya tidak lengkap';

    public function handle(GatewayPwtAi $gateway): int
    {
        $dicabut = $gagal = 0;
        foreach (KunciPwtAi::aktif()->with('pemilik')->lazyById(100) as $kunci) {
            $pemilik = $kunci->pemilik;
            if ($pemilik && ! $pemilik->diblokir_at && $pemilik->profilLengkap()) {
                continue;
            }
            $gateway->cabut($kunci) ? $dicabut++ : $gagal++;
        }
        $this->info("Dicabut: {$dicabut}. Gagal: {$gagal}.");

        return $gagal === 0 ? self::SUCCESS : self::FAILURE;
    }
}
