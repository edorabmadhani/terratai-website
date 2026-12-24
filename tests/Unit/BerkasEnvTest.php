<?php

namespace Tests\Unit;

use App\Support\BerkasEnv;
use Dotenv\Dotenv;
use PHPUnit\Framework\TestCase;

class BerkasEnvTest extends TestCase
{
    public function test_mengganti_dan_menambah_kunci_tanpa_merusak_baris_lain(): void
    {
        $f = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($f, "APP_NAME=\"Komunitas\"\nMAIL_MAILER=log\nMAIL_PASSWORD=\n");

        BerkasEnv::tulis($f, ['MAIL_MAILER' => 'smtp', 'MAIL_PASSWORD' => 'a"b$c\\d e', 'MAIL_HOST' => 'smtp.stackmail.com']);
        $isi = file_get_contents($f);

        $this->assertStringContainsString("APP_NAME=\"Komunitas\"\n", $isi);
        $this->assertStringContainsString("MAIL_MAILER=smtp\n", $isi);
        $this->assertStringContainsString('MAIL_PASSWORD="a\\"b\\$c\\\\d e"', $isi);
        $this->assertStringContainsString("MAIL_HOST=smtp.stackmail.com\n", $isi);
        $this->assertSame(1, substr_count($isi, 'MAIL_MAILER='));
        $this->assertSame('0600', substr(sprintf('%o', fileperms($f)), -4));
    }

    public function test_nilai_hasil_kutip_dibaca_kembali_persis_oleh_phpdotenv(): void
    {
        $sandi = 'Pa$$w0rd "rahasia" \\ #1';
        $dir = sys_get_temp_dir().'/envuji'.uniqid();
        mkdir($dir);
        file_put_contents($dir.'/.env', 'MAIL_PASSWORD='.BerkasEnv::kutip($sandi)."\n");

        $nilai = Dotenv::createArrayBacked($dir)->load();
        $this->assertSame($sandi, $nilai['MAIL_PASSWORD']);
    }
}
