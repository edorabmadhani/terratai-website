<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Cadangan database harian, dikompres gzip, izin 600, disimpan di storage/app/private/cadangan, 14 terbaru dipertahankan.
 * - SQLite: VACUUM INTO (salinan konsisten walau situs sedang dipakai) → db-*.sqlite.gz
 * - MySQL/MariaDB: mariadb-dump/mysqldump --single-transaction (konsisten tanpa mengunci tabel) → db-*.sql.gz.
 *   Kata sandi lewat berkas opsi sementara (600), tidak pernah di baris perintah (terlihat di `ps`).
 * Ini cadangan di server yang sama: untuk cadangan di luar server, unduh berkasnya secara berkala.
 */
class CadanganDatabase extends Command
{
    protected $signature = 'komunitas:cadangan {--simpan=14 : Jumlah cadangan yang dipertahankan}';

    protected $description = 'Buat cadangan database (SQLite atau MySQL/MariaDB) terkompres di folder privat';

    public function handle(): int
    {
        $dir = storage_path('app/private/cadangan');
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        $tujuan = match (DB::getDriverName()) {
            'sqlite' => $this->cadanganSqlite($dir),
            'mysql', 'mariadb' => $this->cadanganMysql($dir),
            default => null,
        };
        if ($tujuan === null) {
            $this->error('Cadangan gagal (driver '.DB::getDriverName().').');

            return self::FAILURE;
        }
        chmod($tujuan, 0600);

        $semua = glob($dir.'/db-*.gz') ?: [];
        rsort($semua);
        foreach (array_slice($semua, max(1, (int) $this->option('simpan'))) as $lama) {
            @unlink($lama);
        }
        $this->info('Cadangan: '.basename($tujuan).' ('.round(filesize($tujuan) / 1024).' KB), total '.min(count($semua), max(1, (int) $this->option('simpan'))).' berkas.');

        return self::SUCCESS;
    }

    private function cadanganSqlite(string $dir): string
    {
        $sementara = $dir.'/sementara-'.bin2hex(random_bytes(6)).'.sqlite';
        DB::statement('VACUUM INTO ?', [$sementara]);
        $tujuan = $dir.'/db-'.now()->format('Ymd-His').'.sqlite.gz';
        file_put_contents($tujuan, gzencode((string) file_get_contents($sementara), 9));
        @unlink($sementara);

        return $tujuan;
    }

    private function cadanganMysql(string $dir): ?string
    {
        $alat = collect(['mariadb-dump', 'mysqldump'])->first(fn ($a) => trim((string) shell_exec('command -v '.$a.' 2>/dev/null')) !== '');
        if ($alat === null) {
            $this->error('mariadb-dump/mysqldump tidak ditemukan.');

            return null;
        }
        $c = DB::connection()->getConfig();
        $nilai = fn ($v) => '"'.addcslashes((string) $v, '\\"').'"';
        $opsi = $dir.'/sementara-'.bin2hex(random_bytes(6)).'.cnf';
        touch($opsi);
        chmod($opsi, 0600);
        file_put_contents($opsi, "[client]\nuser=".$nilai($c['username'])."\npassword=".$nilai($c['password'] ?? '')."\n"
            .(! empty($c['unix_socket']) ? 'socket='.$nilai($c['unix_socket'])."\n" : 'host='.$nilai($c['host'])."\nport=".(int) $c['port']."\n"));

        $tujuan = $dir.'/db-'.now()->format('Ymd-His').'.sql.gz';
        try {
            $proses = proc_open([$alat, '--defaults-extra-file='.$opsi, '--single-transaction', '--quick', '--no-tablespaces',
                '--default-character-set=utf8mb4', $c['database']], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipa);
            if (! is_resource($proses)) {
                return null;
            }
            $gz = gzopen($tujuan, 'wb9');
            while (! feof($pipa[1])) {
                gzwrite($gz, (string) fread($pipa[1], 65536));
            }
            gzclose($gz);
            $galat = trim((string) stream_get_contents($pipa[2]));
            if (proc_close($proses) !== 0) {
                @unlink($tujuan);
                $this->error($alat.': '.$galat);

                return null;
            }
        } finally {
            @unlink($opsi);
        }

        return $tujuan;
    }
}
