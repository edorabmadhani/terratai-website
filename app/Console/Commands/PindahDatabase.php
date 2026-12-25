<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Salin seluruh data dari SQLite ke database tujuan (MySQL/MariaDB) yang skemanya SUDAH dibuat lewat
 * `migrate --database=<tujuan>`. Semua tabel (kecuali `migrations`) dikosongkan lalu diisi ulang dengan id yang sama,
 * di dalam SATU transaksi: kalau satu baris saja gagal (teks terlalu panjang, unik bentrok karena kolasi
 * tidak peka huruf besar, dsb.) semuanya dibatalkan dan tujuan tidak berubah.
 * --uji menjalankan seluruh penyalinan + pencocokan lalu membatalkannya (latihan tanpa efek).
 * Jalankan saat situs dalam mode perawatan agar tidak ada tulisan baru di sumber selama penyalinan.
 */
class PindahDatabase extends Command
{
    protected $signature = 'komunitas:pindah-database
        {tujuan : Nama koneksi tujuan di config/database.php (mis. mariadb)}
        {--dari=sqlite : Nama koneksi sumber}
        {--uji : Salin dan cocokkan, lalu batalkan (tujuan tidak berubah)}
        {--timpa : Izinkan menimpa tujuan yang sudah berisi anggota}';

    protected $description = 'Pindahkan data dari SQLite ke MySQL/MariaDB (satu transaksi, dicocokkan per baris)';

    private const LEWATI = ['migrations', 'sqlite_sequence'];

    public function handle(): int
    {
        $dari = DB::connection($this->option('dari'));
        $ke = DB::connection($this->argument('tujuan'));
        if (! in_array($ke->getDriverName(), ['mysql', 'mariadb'], true) || $dari->getName() === $ke->getName()) {
            $this->error('Tujuan harus koneksi MySQL/MariaDB yang berbeda dari sumber.');

            return self::FAILURE;
        }
        if (($masalah = $this->periksaSkema($dari, $ke)) !== null) {
            $this->error($masalah);

            return self::FAILURE;
        }
        if (! $this->option('uji') && ! $this->option('timpa') && $ke->table('users')->exists()) {
            $this->error('Tujuan sudah berisi anggota. Pakai --timpa jika memang ingin menimpanya.');

            return self::FAILURE;
        }

        $tabel = array_values(array_diff(array_column($dari->getSchemaBuilder()->getTables(), 'name'), self::LEWATI));
        sort($tabel);
        $laporan = [];
        $ke->statement('SET FOREIGN_KEY_CHECKS=0');
        $ke->beginTransaction();
        try {
            foreach ($tabel as $t) {
                $kolom = $this->kolomSalin($dari, $ke, $t);
                $ke->table($t)->delete();
                // cursor (bukan chunk/offset): urutan kolom pertama belum tentu unik, offset bisa melompati baris
                $ukuran = max(1, min(500, intdiv(60000, count($kolom))));
                $antre = [];
                foreach ($dari->table($t)->select($kolom)->cursor() as $b) {
                    $antre[] = (array) $b;
                    if (count($antre) >= $ukuran) {
                        $ke->table($t)->insert($antre);
                        $antre = [];
                    }
                }
                if ($antre !== []) {
                    $ke->table($t)->insert($antre);
                }
                $laporan[] = [$t, ...$this->cocokkan($dari, $ke, $t, $kolom)];
            }
            $gagal = array_filter($laporan, fn ($b) => $b[3] !== 'cocok');
            $this->table(['Tabel', 'Baris sumber', 'Baris tujuan', 'Isi'], $laporan);
            if ($gagal !== [] || $this->option('uji')) {
                $ke->rollBack();
                $this->line($gagal !== [] ? '<error>Ada tabel yang tidak cocok: semua dibatalkan.</error>' : 'Mode uji: semua cocok, lalu dibatalkan (tujuan tidak berubah).');

                return $gagal !== [] ? self::FAILURE : self::SUCCESS;
            }
            $ke->commit();
        } catch (Throwable $e) {
            $ke->rollBack();
            $this->error('Dibatalkan, tujuan tidak berubah. '.($t ?? '').': '.$this->pesanAman($e));

            return self::FAILURE;
        } finally {
            $ke->statement('SET FOREIGN_KEY_CHECKS=1');
        }
        $this->info(count($tabel).' tabel dipindahkan dan dicocokkan per baris.');

        return self::SUCCESS;
    }

    /** Pesan driver saja: pesan QueryException memuat isi baris (email, WA), begitu juga nilai kembar yang disebut MySQL. */
    private function pesanAman(Throwable $e): string
    {
        $pesan = $e instanceof QueryException ? (string) $e->getPrevious()?->getMessage() : $e->getMessage();

        return (string) preg_replace("/Duplicate entry '.*' for key/s", 'Duplicate entry (nilai disembunyikan) for key', $pesan);
    }

    /** Skema tujuan harus sudah dimigrasi sampai migrasi terakhir sumber. */
    private function periksaSkema(Connection $dari, Connection $ke): ?string
    {
        if (! $ke->getSchemaBuilder()->hasTable('migrations')) {
            return 'Tujuan belum dimigrasi. Jalankan dulu: php artisan migrate --database='.$ke->getName();
        }
        $kurang = array_diff($dari->table('migrations')->pluck('migration')->all(), $ke->table('migrations')->pluck('migration')->all());

        return $kurang === [] ? null : 'Migrasi tujuan tertinggal: '.implode(', ', $kurang);
    }

    /** @return list<string> kolom sumber; semua harus ada di tujuan (kolom turunan/generated tujuan diisi otomatis). */
    private function kolomSalin(Connection $dari, Connection $ke, string $t): array
    {
        $tujuan = collect($ke->getSchemaBuilder()->getColumns($t))->reject(fn ($k) => ! empty($k['generation']))->pluck('name')->all();
        $sumber = array_column($dari->getSchemaBuilder()->getColumns($t), 'name');
        if ($hilang = array_diff($sumber, $tujuan)) {
            throw new \RuntimeException('kolom tidak ada di tujuan: '.implode(', ', $hilang));
        }

        return $sumber;
    }

    /** @return array{int, int, string} jumlah baris sumber, tujuan, dan hasil pencocokan isi per baris. */
    private function cocokkan(Connection $dari, Connection $ke, string $t, array $kolom): array
    {
        $sidik = function (Connection $db) use ($t, $kolom) {
            $hasil = [];
            foreach ($db->table($t)->select($kolom)->cursor() as $b) {
                $hasil[] = md5(json_encode(array_map($this->normal(...), (array) $b)));
            }
            sort($hasil);

            return $hasil;
        };
        $a = $sidik($dari);
        $b = $sidik($ke);

        return [count($a), count($b), $a === $b ? 'cocok' : 'BEDA'];
    }

    /** Samakan representasi: angka sebagai string, JSON dengan kunci terurut (MySQL menata ulang kolom JSON), tanggal tanpa jam nol. */
    private function normal(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        if (is_string($v) && ($v[0] ?? '') !== '' && in_array($v[0], ['{', '['], true) && is_array($j = json_decode($v, true))) {
            $urut = function (array $x) use (&$urut) {
                ksort($x);

                return array_map(fn ($y) => is_array($y) ? $urut($y) : $y, $x);
            };

            return 'json:'.json_encode($urut($j));
        }

        // Kolom DATE: "2026-12-07 00:00:00" (SQLite) = "2026-12-07" (MySQL). Jam selain tengah malam tetap dianggap beda.
        return (string) preg_replace('/^(\d{4}-\d{2}-\d{2}) 00:00:00$/', '$1', (string) $v);
    }
}
