<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\URL;

/** Tautan masuk sekali pakai tanpa Google (pengembangan, atau darurat saat OAuth bermasalah). Butuh akses server. */
class BuatTautanMasuk extends Command
{
    protected $signature = 'masuk:tautan {email} {--menit=10 : Masa berlaku} {--buat : Buat akun jika email belum terdaftar} {--nama= : Nama untuk akun baru}';

    protected $description = 'Buat tautan masuk sekali pakai untuk satu akun';

    public function handle(): int
    {
        $email = strtolower((string) $this->argument('email'));
        $user = User::where('email', $email)->first();
        if (! $user && $this->option('buat')) {
            $nama = $this->option('nama') ?: ucwords(str_replace(['.', '_'], ' ', strstr($email, '@', true)));
            $user = User::create(['email' => $email, 'nama' => $nama, 'nama_sertifikat' => $nama, 'username' => User::buatUsername($nama)]);
            $this->info("Akun baru dibuat untuk {$email}.");
        }
        if (! $user) {
            $this->error("Email {$email} belum terdaftar. Tambahkan --buat untuk membuat akun.");

            return self::FAILURE;
        }

        $menit = max(1, (int) $this->option('menit'));
        $this->line(URL::temporarySignedRoute('masuk.tautan', now()->addMinutes($menit), ['user' => $user->id]));
        $this->comment("Berlaku {$menit} menit, sekali pakai.");

        return self::SUCCESS;
    }
}
