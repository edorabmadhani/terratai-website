<?php

namespace Tests\Feature;

use App\Console\Commands\JagaDeploy;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** Jaring pengaman deploy: situs dinaikkan bila server.sh mati dan meninggalkan mode perawatan. */
class JagaDeployTest extends TestCase
{
    protected function tearDown(): void
    {
        @unlink(JagaDeploy::penanda());
        if (app()->isDownForMaintenance()) {
            Artisan::call('up');
        }
        parent::tearDown();
    }

    private function turunkan(int $menitLalu): void
    {
        Artisan::call('down');
        touch(JagaDeploy::penanda(), time() - 60 * $menitLalu);
    }

    public function test_menaikkan_situs_bila_penanda_deploy_basi(): void
    {
        $this->turunkan(11);

        $this->artisan('deploy:jaga')->assertSuccessful();

        $this->assertFalse(app()->isDownForMaintenance());
        $this->assertFileDoesNotExist(JagaDeploy::penanda());
    }

    public function test_tidak_mengganggu_deploy_yang_sedang_berjalan(): void
    {
        $this->turunkan(2);

        $this->artisan('deploy:jaga')->assertSuccessful();

        $this->assertTrue(app()->isDownForMaintenance());
        $this->assertFileExists(JagaDeploy::penanda());
    }

    public function test_mode_perawatan_manual_tanpa_penanda_tidak_disentuh(): void
    {
        Artisan::call('down');

        $this->artisan('deploy:jaga')->assertSuccessful();

        $this->assertTrue(app()->isDownForMaintenance());
    }

    public function test_terjadwal_tiap_menit_termasuk_saat_mode_perawatan(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'deploy:jaga'));

        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
        $this->assertTrue($event->runsInMaintenanceMode());
    }
}
