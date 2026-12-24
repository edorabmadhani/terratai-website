<?php

namespace App\Console\Commands;

use App\Models\Acara;
use App\Services\PemrosesFoto;
use Illuminate\Console\Command;

/**
 * Buat ulang og:image (o-xxx.jpg) dan thumbnail kartu (m-xxx.webp) poster acara dari WebP yang tersimpan.
 * Dipakai sekali setelah og:image poster tegak berubah dari "dipotong tengah" menjadi "poster utuh", dan
 * untuk acara lama yang belum punya thumbnail. Aman diulang.
 */
class BuatUlangFotoAcara extends Command
{
    protected $signature = 'acara:buat-ulang-foto';

    protected $description = 'Buat ulang og:image dan thumbnail poster semua acara';

    public function handle(PemrosesFoto $foto): int
    {
        $berhasil = 0;
        $gagal = [];
        Acara::withTrashed()->whereNotNull('foto')->orderBy('id')->each(function (Acara $acara) use ($foto, &$berhasil, &$gagal) {
            $foto->buatUlangVarian($acara->foto) ? $berhasil++ : $gagal[] = $acara->id;
        });
        $this->info("Selesai: {$berhasil} poster diperbarui.");
        if ($gagal) {
            $this->warn('Dilewati (berkas tidak ada/bukan WebP unggahan): acara #'.implode(', #', $gagal));
        }

        return self::SUCCESS;
    }
}
