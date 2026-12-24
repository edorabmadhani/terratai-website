<?php

namespace App\Console\Commands;

use App\Support\Audit;
use App\Support\BerkasEnv;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Pasang SMTP tanpa sandi lewat chat: sandi diketik tersembunyi di terminal server,
 * dicoba kirim email uji DULU, baru ditulis ke .env jika berhasil.
 *   ssh -t <server> 'cd <folder-aplikasi> && php84 artisan surel:atur'
 */
class AturSurel extends Command
{
    protected $signature = 'surel:atur
        {--alamat= : Kotak surat pengirim (bawaan: MAIL_FROM_ADDRESS)}
        {--balas= : Alamat balasan (bawaan: alamat pengirim)}
        {--host=smtp.stackmail.com} {--port=587}
        {--uji= : Kirim email uji ke alamat ini (bawaan: alamat balasan)}';

    protected $description = 'Atur SMTP email notifikasi (sandi diketik tersembunyi, diuji sebelum disimpan)';

    public function handle(): int
    {
        $alamat = (string) ($this->option('alamat') ?: config('mail.from.address'));
        $balas = (string) ($this->option('balas') ?: $alamat);
        $port = (int) $this->option('port');
        $uji = (string) ($this->option('uji') ?: $balas);
        // Sandi diketik tersembunyi; boleh coba ulang (salah ketik paling sering terjadi di kolom tersembunyi)
        for ($coba = 1; ; $coba++) {
            $sandi = (string) $this->secret("Sandi kotak surat {$alamat} (tidak tampil saat diketik)");
            if ($sandi === '') {
                $this->error('Sandi kosong, dibatalkan.');

                return self::FAILURE;
            }
            $this->line('Sandi diterima ('.mb_strlen($sandi).' karakter). Mencoba kirim email uji ke '.$uji.' lewat '.$this->option('host').":{$port}…");
            try {
                $this->kirimUji($alamat, $sandi, $port, $uji);
                break;
            } catch (Throwable $e) {
                $ditolak = str_contains($e->getMessage(), '535');
                $this->error($ditolak ? 'Ditolak server email: email atau sandi tidak cocok (535).' : 'Gagal: '.$e->getMessage());
                if (! $ditolak || $coba >= 3) {
                    $this->line('Tidak ada yang diubah. Cek dengan masuk ke webmail StackCP memakai '.$alamat.'. Jika webmail juga gagal, atur ulang sandi kotak surat di panel StackCP. Kotak surat yang baru dibuat kadang perlu 10–15 menit sebelum bisa dipakai.');

                    return self::FAILURE;
                }
                $this->warn('Coba lagi ('.(3 - $coba).' kesempatan tersisa).');
            }
        }

        BerkasEnv::tulis(base_path('.env'), [
            'MAIL_MAILER' => 'smtp',
            'MAIL_SCHEME' => $port === 465 ? 'smtps' : 'smtp',
            'MAIL_HOST' => (string) $this->option('host'),
            'MAIL_PORT' => (string) $port,
            'MAIL_USERNAME' => $alamat,
            'MAIL_PASSWORD' => $sandi,
            'MAIL_FROM_ADDRESS' => $alamat,
            'MAIL_REPLY_TO_ADDRESS' => $balas,
        ]);
        if (app()->configurationIsCached()) {
            Artisan::call('config:cache');
        }
        Audit::catat('surel.atur', null, ['alamat' => $alamat, 'host' => $this->option('host')]);
        $this->info("Berhasil. Email uji terkirim ke {$uji}; pengaturan SMTP disimpan di .env.");

        return self::SUCCESS;
    }

    private function kirimUji(string $alamat, string $sandi, int $port, string $uji): void
    {
        Mail::build([
            'transport' => 'smtp',
            'scheme' => $port === 465 ? 'smtps' : 'smtp',
            'host' => $this->option('host'),
            'port' => $port,
            'username' => $alamat,
            'password' => $sandi,
            'timeout' => 20,
        ])->raw(
            'Email uji dari '.config('app.name').'. Jika pesan ini sampai, email notifikasi situs sudah berfungsi.',
            fn ($m) => $m->to($uji)->from($alamat, config('app.name'))->subject('Uji email notifikasi '.config('app.name'))
        );
    }
}
