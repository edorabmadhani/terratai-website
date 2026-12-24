<?php

namespace Tests\Feature;

use App\Models\KirimanLomba;
use App\Models\Lomba;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LombaTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    public function test_siapkan_lomba_memakai_selesai_acara_sebagai_tenggat(): void
    {
        $acara = $this->acara(['judul' => 'Sayembara Logo', 'mulai_at' => now()->addDay(), 'selesai_at' => now()->addDays(7)]);

        $this->artisan('lomba:siapkan', ['acara' => $acara->id])->assertSuccessful();
        $this->artisan('lomba:siapkan', ['acara' => $acara->id])->assertSuccessful();

        $this->assertSame(1, Lomba::count());
        $lomba = Lomba::first();
        $this->assertSame('logo', $lomba->slug);
        $this->assertTrue($lomba->tenggat_at->equalTo($acara->selesai_at));
        $this->assertCount(4, $lomba->kriteria);
        $this->assertSame(100, array_sum(array_column($lomba->kriteria, 'bobot')));
    }

    public function test_siapkan_lomba_menolak_acara_yang_tidak_ada(): void
    {
        $this->artisan('lomba:siapkan', ['acara' => 999])->assertFailed();
        $this->assertSame(0, Lomba::count());
    }

    public function test_satu_kiriman_per_peserta_per_lomba(): void
    {
        $acara = $this->acara();
        $this->artisan('lomba:siapkan', ['acara' => $acara->id]);
        $lomba = Lomba::first();
        $peserta = $this->anggota();

        KirimanLomba::create(['lomba_id' => $lomba->id, 'user_id' => $peserta->id]);

        $this->expectException(QueryException::class);
        KirimanLomba::create(['lomba_id' => $lomba->id, 'user_id' => $peserta->id]);
    }
}
