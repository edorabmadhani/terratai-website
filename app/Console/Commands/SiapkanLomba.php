<?php

namespace App\Console\Commands;

use App\Models\Acara;
use App\Models\Lomba;
use Illuminate\Console\Command;

/**
 * Mengaktifkan lomba untuk sebuah acara: tenggat = selesai acara, rubrik juri = Lomba::RUBRIK_LOGO
 * (hanya bila rubrik masih kosong, agar perubahan dari panel tidak tertimpa). Aman diulang.
 */
class SiapkanLomba extends Command
{
    protected $signature = 'lomba:siapkan {acara : ID acara} {--slug=logo : Alamat /lomba/{slug}}';

    protected $description = 'Siapkan lomba (pengumpulan karya tertutup) untuk sebuah acara';

    public function handle(): int
    {
        $acara = Acara::find($this->argument('acara'));
        if (! $acara) {
            $this->error('Acara tidak ditemukan.');

            return self::FAILURE;
        }

        $lomba = Lomba::firstOrNew(['slug' => $this->option('slug')]);
        $lomba->fill(['acara_id' => $acara->id, 'judul' => $acara->judul, 'tenggat_at' => $acara->selesai_at]);
        if (empty($lomba->kriteria)) {
            $lomba->kriteria = Lomba::RUBRIK_LOGO;
        }
        $lomba->save();

        $this->info("Lomba \"{$lomba->judul}\" siap di /lomba/{$lomba->slug}, tenggat {$lomba->tenggat_at->timezone('Asia/Jakarta')->format('d M Y H:i')} WIB.");

        return self::SUCCESS;
    }
}
