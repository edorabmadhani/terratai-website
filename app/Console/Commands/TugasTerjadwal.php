<?php

namespace App\Console\Commands;

use App\Models\Acara;
use App\Models\Pembayaran;
use App\Models\PendaftaranAcara;
use App\Notifications\Pemberitahuan;
use App\Services\LayananPembayaran;
use App\Services\LayananPendaftaran;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Tugas rutin (dijadwalkan di routes/console.php):
 *   tagihan  — kedaluwarsakan tagihan lewat batas bayar + naikkan daftar tunggu (tiap menit)
 *   pengingat — email pengingat H-1 ke peserta terdaftar (tiap jam, sekali per acara)
 *   bukti    — hapus berkas bukti transfer lama (harian)
 */
class TugasTerjadwal extends Command
{
    protected $signature = 'komunitas:tugas {tugas : tagihan|pengingat|bukti}';

    protected $description = 'Jalankan tugas rutin komunitas';

    public function handle(LayananPendaftaran $pendaftaran, LayananPembayaran $pembayaran): int
    {
        match ($this->argument('tugas')) {
            'tagihan' => $this->info('Tagihan kedaluwarsa: '.$pendaftaran->kedaluwarsakan()),
            'pengingat' => $this->pengingat(),
            'bukti' => $this->bersihkanBukti($pembayaran),
            default => $this->error('Tugas tidak dikenal.'),
        };

        return self::SUCCESS;
    }

    private function pengingat(): void
    {
        $acara = Acara::where('status', Acara::TERBIT)->whereBetween('mulai_at', [now()->addHours(20), now()->addHours(28)])->get();
        foreach ($acara as $a) {
            if (! Cache::add('pengingat-acara:'.$a->id, true, now()->addDays(3))) {
                continue;
            }
            $peserta = $a->pendaftaran()->where('status', PendaftaranAcara::TERDAFTAR)->with('user')->get();
            foreach ($peserta as $p) {
                $p->user?->notify(new Pemberitahuan('Besok: '.$a->judul, array_filter([
                    'Pengingat: '.$a->judul.' — '.$a->waktuLabel().'.',
                    $a->format !== 'online' && $a->lokasi ? 'Lokasi: '.$a->lokasi.'.' : null,
                    $a->format !== 'offline' ? 'Tautan online ada di dasbormu.' : null,
                ]), route('saya.dasbor'), 'Buka dasbor'));
            }
            $this->info("Pengingat {$a->judul}: {$peserta->count()} peserta");
        }
    }

    private function bersihkanBukti(LayananPembayaran $layanan): void
    {
        $lama = Pembayaran::whereNotNull('bukti_berkas')->where('status', '!=', Pembayaran::MENUNGGU)
            ->where('updated_at', '<', now()->subMonths(config('pembayaran.simpan_bukti_bulan')))->get();
        $lama->each(fn ($p) => $layanan->hapusBukti($p));
        $this->info('Bukti dihapus: '.$lama->count());
    }
}
