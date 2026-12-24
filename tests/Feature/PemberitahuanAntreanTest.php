<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\Pemberitahuan;
use Illuminate\Cache\RateLimiter;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** Email lewat antrean: dibatasi limiter `email` dan dicoba ulang bila SMTP putus sementara. */
class PemberitahuanAntreanTest extends TestCase
{
    public function test_email_dicoba_ulang_dengan_jeda_dan_batas_waktu(): void
    {
        $n = new Pemberitahuan('Subjek', ['Isi']);

        $this->assertSame(3, $n->maxExceptions);
        $this->assertSame([60, 300, 900], $n->backoff);
        $this->assertTrue($n->retryUntil()->greaterThan(now()->addHours(11)));
    }

    public function test_limiter_hanya_dipakai_pada_antrean_sungguhan(): void
    {
        $n = new Pemberitahuan('Subjek', ['Isi']);
        $user = new User;

        config(['queue.default' => 'sync']);
        $this->assertSame([], $n->middleware($user, 'mail'));

        config(['queue.default' => 'database']);
        $mw = $n->middleware($user, 'mail');
        $this->assertCount(1, $mw);
        $this->assertInstanceOf(RateLimited::class, $mw[0]);
    }

    public function test_limiter_email_sepuluh_per_menit_untuk_seluruh_situs(): void
    {
        $limiter = app(RateLimiter::class)->limiter('email');
        $batas = $limiter();

        $this->assertSame(10, $batas->maxAttempts);
        $this->assertSame(60, $batas->decaySeconds);
        $this->assertSame('smtp', $batas->key);
    }

    public function test_job_antrean_membawa_opsi_coba_ulang(): void
    {
        Queue::fake();
        Notification::route('mail', 'contoh@example.com')->notify(new Pemberitahuan('Subjek', ['Isi']));

        Queue::assertPushed(SendQueuedNotifications::class, function (SendQueuedNotifications $job) {
            return $job->maxExceptions === 3 && $job->backoff() === [60, 300, 900] && $job->retryUntil() !== null;
        });
    }
}
