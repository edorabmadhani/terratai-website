<?php

namespace App\Console\Commands;

use App\Services\LayananKepengurusan;
use Illuminate\Console\Command;

class SinkronKepengurusan extends Command
{
    protected $signature = 'kepengurusan:sinkron';

    protected $description = 'Turunkan peran pengurus yang tidak lagi punya jabatan berlaku (periode selesai) menjadi anggota';

    public function handle(LayananKepengurusan $layanan): int
    {
        $this->info($layanan->sinkronPeran().' pengurus kembali menjadi anggota.');

        return self::SUCCESS;
    }
}
