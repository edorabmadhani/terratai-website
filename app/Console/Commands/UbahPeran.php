<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Command;

/** Satu-satunya cara mengangkat superadmin (web hanya sampai admin). */
class UbahPeran extends Command
{
    protected $signature = 'anggota:peran {email} {peran : anggota|pengurus|admin|superadmin}';

    protected $description = 'Ubah peran anggota (termasuk superadmin) dari server';

    public function handle(): int
    {
        $peran = (string) $this->argument('peran');
        if (! in_array($peran, User::PERAN, true)) {
            $this->error('Peran harus salah satu: '.implode(', ', User::PERAN));

            return self::FAILURE;
        }
        $user = User::where('email', strtolower((string) $this->argument('email')))->first();
        if (! $user) {
            $this->error('Email belum terdaftar. Pemilik harus masuk dengan Google sekali dulu.');

            return self::FAILURE;
        }
        $lama = $user->peran;
        $user->forceFill(['peran' => $peran])->save();
        Audit::catat('anggota.peran', $user, ['dari' => $lama, 'ke' => $peran, 'lewat' => 'cli']);
        $this->info("{$user->email}: {$lama} → {$peran}");

        return self::SUCCESS;
    }
}
