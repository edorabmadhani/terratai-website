<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Jaring pengaman deploy. scripts/deploy/server.sh membuat penanda storage/framework/deploy-berjalan sebelum
 * `artisan down` dan menghapusnya setelah `artisan up`. Kalau proses deploy mati di tengah jalan (StackCP
 * mematikan proses begitu sesi SSH tertutup) dan Mac tidak bisa menyambung lagi, situs akan tertahan di mode
 * perawatan. Perintah ini (dijadwalkan tiap menit, tetap jalan saat mode perawatan) menaikkan situs bila penanda
 * berumur lebih dari --menit. Mode perawatan yang dipasang manual (tanpa penanda) tidak disentuh.
 */
class JagaDeploy extends Command
{
    protected $signature = 'deploy:jaga {--menit=10 : Umur penanda sebelum situs dinaikkan}';

    protected $description = 'Naikkan situs bila deploy mati di tengah jalan dan meninggalkan mode perawatan';

    public static function penanda(): string
    {
        return storage_path('framework/deploy-berjalan');
    }

    public function handle(): int
    {
        $penanda = self::penanda();
        if (! is_file($penanda)) {
            return self::SUCCESS;
        }
        $umur = time() - (int) filemtime($penanda);
        if ($umur < 60 * (int) $this->option('menit')) {
            return self::SUCCESS;
        }

        if (app()->isDownForMaintenance()) {
            Artisan::call('up');
            Log::critical('deploy:jaga menaikkan situs: deploy berhenti di tengah jalan', ['umur_penanda_detik' => $umur]);
            $this->warn('Situs dinaikkan: deploy berhenti di tengah jalan.');
        }
        @unlink($penanda);

        return self::SUCCESS;
    }
}
