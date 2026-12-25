<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Butuh MySQL/MariaDB sungguhan, jadi dilewati pada `php artisan test` biasa (SQLite).
 * Jalankan: UJI_MYSQL_DATABASE=kaip_uji_pindah php artisan test --filter=PindahDatabase
 * (database itu dikosongkan oleh tes; host/user/sandi dari UJI_MYSQL_HOST/USERNAME/PASSWORD, bawaan 127.0.0.1/root/kosong)
 */
class PindahDatabaseTest extends TestCase
{
    private string $berkas;

    protected function setUp(): void
    {
        parent::setUp();
        if (! env('UJI_MYSQL_DATABASE')) {
            $this->markTestSkipped('UJI_MYSQL_DATABASE tidak diisi.');
        }
        $this->berkas = tempnam(sys_get_temp_dir(), 'sumber').'.sqlite';
        touch($this->berkas);
        config([
            // Kunci asing sumber mati: baris contoh boleh tanpa induk (tujuan juga menyalin dengan FOREIGN_KEY_CHECKS=0)
            'database.connections.sumber_uji' => ['driver' => 'sqlite', 'database' => $this->berkas, 'prefix' => '', 'foreign_key_constraints' => false],
            'database.connections.mysql_uji' => array_merge(config('database.connections.mysql'), [
                'host' => env('UJI_MYSQL_HOST', '127.0.0.1'), 'database' => env('UJI_MYSQL_DATABASE'),
                'username' => env('UJI_MYSQL_USERNAME', 'root'), 'password' => env('UJI_MYSQL_PASSWORD', ''),
            ]),
        ]);
        Artisan::call('migrate', ['--database' => 'sumber_uji', '--force' => true]);
        Artisan::call('migrate:fresh', ['--database' => 'mysql_uji', '--force' => true]);
    }

    protected function tearDown(): void
    {
        if (isset($this->berkas)) {
            DB::purge('sumber_uji');
            @unlink($this->berkas);
        }
        parent::tearDown();
    }

    private function isiSumber(): void
    {
        $s = DB::connection('sumber_uji');
        $s->table('users')->insert([
            ['id' => 7, 'nama' => 'Ani', 'email' => 'ani@contoh.test', 'peran' => 'anggota', 'tools' => '{"b":1,"a":[2,3]}', 'created_at' => '2026-11-18 10:00:00', 'updated_at' => '2026-11-18 10:00:00'],
            ['id' => 12, 'nama' => 'Budi Ünal', 'email' => 'budi@contoh.test', 'peran' => 'pengurus', 'tools' => '["ChatGPT","n8n"]', 'created_at' => '2026-11-19 08:30:00', 'updated_at' => '2026-11-19 08:30:00'],
        ]);
        $s->table('pengaturan')->insert(['kunci' => 'contoh_json', 'nilai' => '{"b":1,"a":[2,3]}', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_mode_uji_mencocokkan_lalu_membatalkan(): void
    {
        $this->isiSumber();

        $this->assertSame(0, Artisan::call('komunitas:pindah-database', ['tujuan' => 'mysql_uji', '--dari' => 'sumber_uji', '--uji' => true]));

        $this->assertStringContainsString('Mode uji: semua cocok', Artisan::output());
        $this->assertFalse(DB::connection('mysql_uji')->table('users')->exists(), 'tujuan tidak berubah');
    }

    public function test_memindahkan_semua_baris_dengan_id_sama_dan_kolom_turunan_terisi(): void
    {
        $this->isiSumber();
        DB::connection('sumber_uji')->table('pembayaran')->insert(['id' => 3, 'pendaftaran_acara_id' => 1, 'user_id' => 7, 'harga' => 50000, 'kode_unik' => 123,
            'total' => 50123, 'metode' => 'transfer', 'status' => 'menunggu', 'batas_bayar_at' => '2026-11-20 10:00:00', 'created_at' => now(), 'updated_at' => now()]);

        $this->assertSame(0, Artisan::call('komunitas:pindah-database', ['tujuan' => 'mysql_uji', '--dari' => 'sumber_uji']));

        $ke = DB::connection('mysql_uji');
        $this->assertSame(['Ani', 'Budi Ünal'], $ke->table('users')->orderBy('id')->pluck('nama')->all());
        $this->assertSame([7, 12], $ke->table('users')->orderBy('id')->pluck('id')->map(fn ($i) => (int) $i)->all());
        $this->assertSame(123, (int) $ke->table('pembayaran')->value('kode_unik_menunggu'), 'kolom turunan MySQL dihitung sendiri');
        $this->assertSame(1, $ke->table('wilayah')->where('kode', '33.02')->count(), 'data migrasi tidak berlipat');
        $ke->table('users')->insert(['nama' => 'Baru', 'email' => 'baru@contoh.test', 'peran' => 'anggota', 'created_at' => now(), 'updated_at' => now()]);
        $this->assertSame(13, (int) $ke->table('users')->where('email', 'baru@contoh.test')->value('id'), 'auto increment lanjut dari id terbesar');
    }

    public function test_menolak_tujuan_berisi_anggota_tanpa_timpa_dan_membatalkan_semua_jika_satu_baris_gagal(): void
    {
        $this->isiSumber();
        Artisan::call('komunitas:pindah-database', ['tujuan' => 'mysql_uji', '--dari' => 'sumber_uji']);

        $this->assertSame(1, Artisan::call('komunitas:pindah-database', ['tujuan' => 'mysql_uji', '--dari' => 'sumber_uji']));
        $this->assertStringContainsString('--timpa', Artisan::output());

        // SQLite tidak membatasi panjang teks; MySQL strict menolak → seluruh penyalinan dibatalkan
        DB::connection('sumber_uji')->table('users')->where('id', 7)->update(['nama' => str_repeat('x', 300)]);
        $this->assertSame(1, Artisan::call('komunitas:pindah-database', ['tujuan' => 'mysql_uji', '--dari' => 'sumber_uji', '--timpa' => true]));
        $this->assertSame('Ani', DB::connection('mysql_uji')->table('users')->where('id', 7)->value('nama'), 'isi lama tujuan utuh');
    }

    public function test_alamat_foto_google_yang_panjang_ikut_pindah(): void
    {
        $this->isiSumber();
        // Alamat foto Google bisa lebih dari 1.000 karakter (ditemukan saat latihan pindah, 25 Des 2026)
        $foto = 'https://lh3.googleusercontent.com/a-/'.str_repeat('x', 1200).'=s96-c';
        DB::connection('sumber_uji')->table('users')->where('id', 7)->update(['foto_url' => $foto]);

        $this->assertSame(0, Artisan::call('komunitas:pindah-database', ['tujuan' => 'mysql_uji', '--dari' => 'sumber_uji']));

        $this->assertSame($foto, DB::connection('mysql_uji')->table('users')->where('id', 7)->value('foto_url'));
    }

    public function test_kolom_tanggal_cocok_walau_ditulis_berbeda_tetapi_jam_yang_hilang_ketahuan(): void
    {
        $this->isiSumber();
        // Cast `date` Laravel menyimpan "Y-m-d 00:00:00" di SQLite, kolom DATE MySQL menyimpan "Y-m-d"
        DB::connection('sumber_uji')->table('periode_kepengurusan')->insert(['id' => 1, 'nama' => 'Contoh', 'mulai' => '2026-12-07 00:00:00',
            'selesai' => '2031-12-07 00:00:00', 'created_at' => now(), 'updated_at' => now()]);
        $this->assertSame(0, Artisan::call('komunitas:pindah-database', ['tujuan' => 'mysql_uji', '--dari' => 'sumber_uji', '--uji' => true]), Artisan::output());

        DB::connection('sumber_uji')->table('periode_kepengurusan')->update(['mulai' => '2026-12-07 10:30:00']);
        $this->assertSame(1, Artisan::call('komunitas:pindah-database', ['tujuan' => 'mysql_uji', '--dari' => 'sumber_uji', '--uji' => true]));
        $this->assertStringContainsString('BEDA', Artisan::output());
    }

    public function test_pesan_galat_tidak_mencetak_data_anggota(): void
    {
        $this->isiSumber();
        DB::connection('sumber_uji')->table('users')->where('id', 7)->update(['nama' => str_repeat('x', 300)]);
        $this->assertSame(1, Artisan::call('komunitas:pindah-database', ['tujuan' => 'mysql_uji', '--dari' => 'sumber_uji']));
        $keluaran = Artisan::output();
        $this->assertStringContainsString("column 'nama'", $keluaran, 'kolom penyebab tetap disebut');
        $this->assertStringNotContainsString('@contoh.test', $keluaran);

        // Email kembar beda huruf besar: sah di SQLite, bentrok di MySQL
        DB::connection('sumber_uji')->table('users')->where('id', 7)->update(['nama' => 'Ani', 'email' => 'BUDI@contoh.test']);
        $this->assertSame(1, Artisan::call('komunitas:pindah-database', ['tujuan' => 'mysql_uji', '--dari' => 'sumber_uji']));
        $keluaran = Artisan::output();
        $this->assertStringContainsString('Duplicate entry', $keluaran);
        $this->assertStringNotContainsStringIgnoringCase('budi@contoh.test', $keluaran);
    }

    public function test_cadangan_mysql_berupa_dump_privat(): void
    {
        $this->isiSumber();
        Artisan::call('komunitas:pindah-database', ['tujuan' => 'mysql_uji', '--dari' => 'sumber_uji']);
        $dir = storage_path('app/private/cadangan');
        array_map('unlink', glob($dir.'/db-*.sql.gz') ?: []);
        config(['database.default' => 'mysql_uji']);

        $this->assertSame(0, Artisan::call('komunitas:cadangan'));

        $berkas = glob($dir.'/db-*.sql.gz');
        $this->assertCount(1, $berkas);
        $this->assertSame('0600', substr(sprintf('%o', fileperms($berkas[0])), -4));
        $isi = gzdecode((string) file_get_contents($berkas[0]));
        $this->assertStringContainsString('CREATE TABLE `users`', $isi);
        $this->assertStringContainsString('Budi Ünal', $isi);
        $this->assertSame([], glob($dir.'/sementara-*') ?: [], 'berkas sandi sementara dihapus');
        array_map('unlink', $berkas);
    }
}
