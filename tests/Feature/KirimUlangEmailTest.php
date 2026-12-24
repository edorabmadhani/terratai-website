<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class KirimUlangEmailTest extends TestCase
{
    use RefreshDatabase;

    private function gagal(string $pesan, int $jamLalu, string $job = 'App\Notifications\Pemberitahuan'): string
    {
        $uuid = (string) Str::uuid();
        DB::table('failed_jobs')->insert([
            'uuid' => $uuid, 'connection' => 'database', 'queue' => 'default',
            'payload' => json_encode(['uuid' => $uuid, 'displayName' => $job, 'job' => 'x', 'data' => [], 'createdAt' => now()->subHours($jamLalu)->getTimestamp(), 'attempts' => 1]),
            'exception' => $pesan."\n#0 jejak", 'failed_at' => now(),
        ]);

        return $uuid;
    }

    public function test_hanya_email_gagal_smtp_yang_masih_baru_yang_dikirim_ulang(): void
    {
        Queue::fake();
        $batas = $this->gagal('Symfony\Component\Mailer\Exception\UnexpectedResponseException: Expected response code "250/251/252" but got code "550", with message "550-You have reached your daily limit', 2);
        $lama = $this->gagal('Symfony\Component\Mailer\Exception\TransportException: Connection could not be established', 80);
        $bug = $this->gagal('ErrorException: Undefined variable $x', 1);

        $this->artisan('email:kirim-ulang', ['--uji' => true])->expectsOutputToContain('1 email akan dikirim ulang.')->assertSuccessful();
        $this->assertSame(3, DB::table('failed_jobs')->count(), 'mode uji tidak mengubah apa pun');

        $this->artisan('email:kirim-ulang')->assertSuccessful();
        $this->assertDatabaseMissing('failed_jobs', ['uuid' => $batas]);
        $this->assertDatabaseHas('failed_jobs', ['uuid' => $lama]);
        $this->assertDatabaseHas('failed_jobs', ['uuid' => $bug]);
    }

    public function test_email_tertahan_tanpa_jejak_smtp_ikut_dikirim_ulang_tapi_job_lain_tidak(): void
    {
        // Kasus produksi 19 Nov: SMTP 550, lalu insert failed_jobs kena "disk I/O error" → tercatat sebagai MaxAttempts
        Queue::fake();
        $email = $this->gagal('Illuminate\Queue\MaxAttemptsExceededException: App\Notifications\Pemberitahuan has been attempted too many times.', 3);
        $bukanEmail = $this->gagal('Illuminate\Queue\MaxAttemptsExceededException: App\Jobs\Hitung has been attempted too many times.', 3, 'App\Jobs\Hitung');

        $this->artisan('email:kirim-ulang')->expectsOutputToContain('1 email akan dikirim ulang.')->assertSuccessful();

        $this->assertDatabaseMissing('failed_jobs', ['uuid' => $email]);
        $this->assertDatabaseHas('failed_jobs', ['uuid' => $bukanEmail]);
    }
}
