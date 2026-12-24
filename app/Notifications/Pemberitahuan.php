<?php

namespace App\Notifications;

use DateTimeInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Middleware\RateLimited;

/**
 * Satu kelas email untuk semua pemberitahuan (daftar acara, tagihan, lunas, daftar tunggu, sertifikat, moderasi).
 * Lewat antrean: produksi butuh `queue:work` atau cron schedule:run; lokal bisa QUEUE_CONNECTION=sync.
 *
 * Pengiriman dibatasi limiter `email` (Stackmail memutus koneksi bila puluhan email dikirim sekaligus,
 * mis. antrean menumpuk setelah situs mati). Galat SMTP sementara dicoba ulang dengan jeda; email
 * yang tertahan limiter tidak dihitung sebagai galat, hanya dibatasi oleh retryUntil().
 */
class Pemberitahuan extends Notification implements ShouldQueue
{
    use Queueable;

    /** Galat SMTP (bukan tertahan limiter) paling banyak 3 kali sebelum masuk failed_jobs. */
    public int $maxExceptions = 3;

    /** Jeda antar-percobaan setelah galat, dalam detik. */
    public array $backoff = [60, 300, 900];

    /** @param list<string> $baris @param ?string $berhenti tautan berhenti berlangganan (hanya siaran ke semua anggota) */
    public function __construct(
        public string $subjek,
        public array $baris,
        public ?string $tautan = null,
        public string $labelTautan = 'Buka',
        public ?string $berhenti = null,
    ) {}

    /** @return list<object> */
    public function middleware(object $notifiable, string $channel): array
    {
        // Antrean sync (lokal/tes) tidak bisa menunda: email yang tertahan limiter akan hilang
        return config('queue.default') === 'sync' ? [] : [new RateLimited('email')];
    }

    /** Batas akhir percobaan; antrean besar yang tertahan limiter tetap terkirim dalam rentang ini. */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours(12);
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $pesan = (new MailMessage)->subject($this->subjek)->greeting('Halo '.$notifiable->nama.',');
        foreach ($this->baris as $b) {
            $pesan->line($b);
        }
        if ($this->tautan) {
            $pesan->action($this->labelTautan, $this->tautan);
        }
        $pesan->salutation('Salam, '.config('app.name'));
        if ($this->berhenti) {
            $berhenti = $this->berhenti;
            $pesan->line('Kamu menerima email ini sebagai anggota '.config('app.name').'. [Berhenti menerima siaran]('.$berhenti.')');
            // Tombol "berhenti berlangganan" bawaan Gmail/Outlook (RFC 8058, satu klik lewat POST)
            $pesan->withSymfonyMessage(function ($m) use ($berhenti) {
                $m->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$berhenti.'>');
                $m->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });
        }

        return $pesan;
    }
}
