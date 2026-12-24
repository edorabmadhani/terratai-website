<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\LayananSambutan;
use App\Support\Audit;
use Illuminate\Console\Command;

/** Kirim email sambutan ke anggota aktif yang belum pernah menerimanya (mis. yang bergabung sebelum fitur ini ada). */
class KirimSambutan extends Command
{
    protected $signature = 'anggota:kirim-sambutan {--uji : Hanya tampilkan jumlah penerima, tidak mengirim}';

    protected $description = 'Kirim email sambutan ke anggota aktif yang belum pernah menerimanya';

    public function handle(LayananSambutan $sambutan): int
    {
        $penerima = User::query()->aktif()->whereNull('disambut_at')->orderBy('id')->get();
        $this->info("Penerima: {$penerima->count()} anggota aktif tanpa email sambutan.");
        if ($this->option('uji') || $penerima->isEmpty()) {
            return self::SUCCESS;
        }

        $terkirim = $penerima->filter(fn (User $u) => $sambutan->kirim($u))->count();
        Audit::catat('anggota.kirim_sambutan', null, ['jumlah' => $terkirim, 'lewat' => 'cli']);
        $this->info("Masuk antrean: {$terkirim} email (terkirim lewat cron queue:work dalam ±1 menit).");

        return self::SUCCESS;
    }
}
