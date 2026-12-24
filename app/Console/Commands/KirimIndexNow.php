<?php

namespace App\Console\Commands;

use App\Models\Pengaturan;
use App\Services\IndexNow;
use App\Support\PetaSitus;
use App\Support\Situs;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/** Kirim URL sitemap yang baru/berubah sejak kiriman terakhir ke IndexNow (dijadwalkan tiap jam di produksi). */
class KirimIndexNow extends Command
{
    protected $signature = 'seo:indexnow {--semua : Kirim semua URL sitemap} {--uji : Tampilkan URL saja, tidak mengirim}';

    protected $description = 'Beri tahu mesin pencari (IndexNow) tentang halaman baru atau yang berubah';

    public function handle(IndexNow $indexNow, PetaSitus $peta, Situs $situs): int
    {
        if ($situs->disembunyikan()) {
            $this->info('Situs disembunyikan dari mesin pencari: tidak ada yang dikirim.');

            return self::SUCCESS;
        }
        $mulai = now();
        $terakhir = (string) Pengaturan::whereKey('indexnow_terakhir')->value('nilai');
        $sejak = $this->option('semua') || $terakhir === '' ? null : Carbon::parse($terakhir);
        $url = collect($peta->semua())
            ->filter(fn ($e) => $sejak === null || ($e['lastmod'] && $e['lastmod']->gt($sejak)))
            ->pluck('loc')->unique()->values()->all();

        $this->info(count($url).' URL '.($sejak ? 'berubah sejak '.$sejak->toDateTimeString() : '(semua)').'.');
        if ($this->option('uji')) {
            array_map(fn ($u) => $this->line($u), $url);

            return self::SUCCESS;
        }
        if ($url !== [] && ! $indexNow->kirim($url)) {
            $this->error('Gagal mengirim ke IndexNow (lihat log). Dicoba lagi pada jadwal berikutnya.');

            return self::FAILURE;
        }
        Pengaturan::updateOrCreate(['kunci' => 'indexnow_terakhir'], ['nilai' => $mulai->toIso8601String()]);
        $this->info($url === [] ? 'Tidak ada yang perlu dikirim.' : 'Terkirim.');

        return self::SUCCESS;
    }
}
