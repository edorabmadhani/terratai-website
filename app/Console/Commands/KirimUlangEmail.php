<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Kirim ulang email yang gagal karena SMTP (mis. batas harian StackCP "550 daily limit"), dijadwalkan tiap jam.
 * Hanya job berumur < 72 jam (dihitung dari pertama kali dibuat, bukan dari gagal terakhir) agar email yang gagal
 * permanen tidak diulang selamanya. Kegagalan lain (bug) dibiarkan untuk diperiksa manual.
 */
class KirimUlangEmail extends Command
{
    protected $signature = 'email:kirim-ulang {--uji : Tampilkan jumlah saja}';

    protected $description = 'Kirim ulang email yang gagal karena kendala SMTP (maks. 72 jam sejak dibuat)';

    private const POLA_SMTP = '/Symfony\\\\Component\\\\Mailer|TransportException|daily limit|\b(421|450|451|452|550|554)\b/i';

    /**
     * Job email yang tertahan: SMTP menolak lalu pencatatan ke failed_jobs gagal (SQLite "disk I/O error" di NFS StackCP),
     * sehingga job diambil lagi dan dicatat sebagai "attempted too many times" tanpa jejak SMTP.
     */
    private const POLA_TERTAHAN = '/MaxAttemptsExceededException|TimeoutExceededException/';

    private const POLA_JOB_EMAIL = '/\\\\(Notifications|Mail)\\\\/';

    public function handle(): int
    {
        $batas = now()->subHours(72)->getTimestamp();
        $uuid = [];
        foreach (DB::table('failed_jobs')->orderBy('id')->get(['uuid', 'payload', 'exception']) as $f) {
            $payload = json_decode($f->payload, true);
            $dibuat = (int) ($payload['createdAt'] ?? 0);
            $galat = (string) strtok($f->exception, "\n");
            $tertahan = preg_match(self::POLA_TERTAHAN, $galat) && preg_match(self::POLA_JOB_EMAIL, (string) ($payload['displayName'] ?? ''));
            if ($dibuat >= $batas && (preg_match(self::POLA_SMTP, $galat) || $tertahan)) {
                $uuid[] = $f->uuid;
            }
        }

        $this->info(count($uuid).' email akan dikirim ulang.');
        if ($uuid !== [] && ! $this->option('uji')) {
            $this->call('queue:retry', ['id' => $uuid]);
        }

        return self::SUCCESS;
    }
}
