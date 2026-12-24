<?php

namespace App\Jobs;

use App\Models\Artikel;
use App\Models\Karya;
use App\Services\Moderasi\LayananModerasi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Moderasi otomatis satu karya/tulisan. Dikerjakan cron (queue:work tiap menit, max-time 50 dtk), jadi total
 * pemeriksaan dibatasi ±40 dtk. $versi = updated_at saat dijadwalkan: kalau anggota mengubah lagi sebelum job
 * jalan, job lama dilewati (job baru sudah dijadwalkan untuk versi terbaru).
 */
class PeriksaKiriman implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 45;

    public function __construct(public string $tipe, public int $id, public string $versi) {}

    public function handle(LayananModerasi $moderasi): void
    {
        $subjek = $this->tipe === 'karya' ? Karya::find($this->id) : Artikel::find($this->id);
        if (! $subjek || $subjek->status !== 'menunggu' || (string) $subjek->updated_at?->toIso8601String() !== $this->versi) {
            return;
        }
        $moderasi->terapkan($subjek, $moderasi->periksa($subjek));
    }
}
