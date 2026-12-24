<?php

namespace Tests\Feature;

use App\Models\MinatAnggota;
use App\Models\PendaftaranAcara;
use App\Models\User;
use App\Support\Minat;
use App\Support\PetaMinat;
use App\Support\Survei;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Hitungan Peta minat (App\Support\PetaMinat) tanpa HTTP. */
class PetaMinatHitungTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    /** @param list<array{0: string, 1: string, 2: bool}> $minat [kategori, level, prioritas] */
    private function orang(array $atribut, array $minat): User
    {
        $u = User::factory()->lengkap()->create($atribut);
        foreach ($minat as [$kategori, $level, $prioritas]) {
            MinatAnggota::create(['user_id' => $u->id, 'kategori' => $kategori, 'level' => $level, 'prioritas' => $prioritas]);
        }

        return $u;
    }

    public function test_saringan_aneh_dibuang(): void
    {
        $p = PetaMinat::dariPermintaan(['kategori' => ['x'], 'level' => 'ahli', 'wilayah' => '../etc', 'usia' => 'bayi', 'hari' => 'Senin', 'prioritas' => '1']);
        $this->assertSame([], $p->aktif());
        $this->assertNull(PetaMinat::dariPermintaan(['level' => 'lanjut'])->saringan['level']);
    }

    public function test_matriks_menghitung_level_dan_prioritas_sesuai_saringan(): void
    {
        $this->orang(['hari' => ['Sabtu']], [['coding-aplikasi', 'lanjut', true]]);
        $this->orang(['hari' => ['Minggu']], [['coding-aplikasi', 'pemula', false]]);
        $this->orang(['hari' => ['Sabtu'], 'diblokir_at' => now()], [['coding-aplikasi', 'lanjut', true]]);

        $semua = PetaMinat::dariPermintaan([])->matriks();
        $this->assertSame(['pemula' => 1, 'menengah' => 0, 'lanjut' => 1, 'prioritas' => 1], $semua['coding-aplikasi']);
        $this->assertCount(count(Minat::slug()), $semua);
        $this->assertSame('coding-aplikasi', array_key_first($semua));

        $sabtu = PetaMinat::dariPermintaan(['hari' => 'Sabtu'])->matriks();
        $this->assertSame(['pemula' => 0, 'menengah' => 0, 'lanjut' => 1, 'prioritas' => 1], $sabtu['coding-aplikasi']);
    }

    public function test_kelompok_menyaring_kategori_level_dan_prioritas(): void
    {
        $a = $this->orang([], [['otomasi-agent', 'menengah', true]]);
        $b = $this->orang([], [['otomasi-agent', 'menengah', false]]);
        $this->orang([], [['otomasi-agent', 'pemula', true]]);

        $this->assertEqualsCanonicalizing([$a->id, $b->id], PetaMinat::dariPermintaan(['kategori' => 'otomasi-agent', 'level' => 'menengah'])->kelompok()->pluck('id')->all());
        $this->assertSame([$a->id], PetaMinat::dariPermintaan(['kategori' => 'otomasi-agent', 'level' => 'menengah', 'prioritas' => '1'])->kelompok()->pluck('id')->all());
    }

    public function test_anak_tidak_cocok_dengan_saringan_wilayah_dan_profesi(): void
    {
        $dewasa = $this->orang(['kode_wilayah' => '33.02.27', 'profesi' => 'Pelajar', 'rentang_usia' => '18-24'], []);
        $this->orang(['kode_wilayah' => '33.02.27', 'profesi' => 'Pelajar', 'rentang_usia' => Survei::DI_BAWAH_18], []);
        $tanpaUsia = $this->orang(['kode_wilayah' => '33.02.27'], []);
        $tanpaUsia->forceFill(['rentang_usia' => null])->save();

        $this->assertEqualsCanonicalizing([$dewasa->id, $tanpaUsia->id], PetaMinat::dariPermintaan(['wilayah' => '33.02'])->populasi()->pluck('id')->all());
        $this->assertSame([$dewasa->id], PetaMinat::dariPermintaan(['profesi' => 'Pelajar'])->populasi()->pluck('id')->all());
    }

    public function test_rincian_jadwal_format_wilayah_dan_pemateri(): void
    {
        $this->orang(['hari' => ['Sabtu', 'Minggu'], 'waktu' => ['Pagi (08.00-11.00)'], 'format_meetup' => 'offline', 'kode_wilayah' => '33.02.27', 'bersedia_pemateri' => 'ya', 'topik_pemateri' => 'RAG'], [['teknis-riset', 'lanjut', true]]);
        $this->orang(['hari' => ['Sabtu'], 'waktu' => ['Pagi (08.00-11.00)', 'Malam (19.00-21.00)'], 'format_meetup' => 'online', 'kode_wilayah' => '33.03.01', 'bersedia_pemateri' => 'belum'], [['teknis-riset', 'lanjut', false]]);
        $this->orang(['hari' => null, 'waktu' => null, 'tools' => null], [['teknis-riset', 'pemula', false]]);

        $r = PetaMinat::dariPermintaan(['kategori' => 'teknis-riset', 'level' => 'lanjut'])->rincian();
        $this->assertSame(2, $r['jumlah']);
        $this->assertSame(1, $r['jumlahPrioritas']);
        $this->assertSame(2, $r['jadwal']['Sabtu']['Pagi (08.00-11.00)']);
        $this->assertSame(1, $r['jadwal']['Minggu']['Pagi (08.00-11.00)']);
        $this->assertSame(['hari' => 'Sabtu', 'waktu' => 'Pagi (08.00-11.00)', 'n' => 2], $r['jadwalTerbaik']);
        $this->assertSame(1, $r['format']['offline']);
        $this->assertSame(['Purwokerto Utara' => 1], $r['kecamatanBanyumas']);
        $this->assertSame(1, $r['kabupaten']['Kabupaten Banyumas']);
        $this->assertSame(['pemula' => 1, 'menengah' => 0, 'lanjut' => 2], $r['levelLain']);
        $this->assertSame([['nama' => User::where('topik_pemateri', 'RAG')->value('nama'), 'kesediaan' => 'ya', 'topik' => 'RAG']], $r['pemateri']);
    }

    public function test_rincian_kelompok_kosong_berisi_nol(): void
    {
        $r = PetaMinat::dariPermintaan(['kategori' => 'etika-hukum', 'level' => 'lanjut'])->rincian();
        $this->assertSame(0, $r['jumlah']);
        $this->assertNull($r['jadwalTerbaik']);
        $this->assertSame([], $r['pemateri']);
        $this->assertNull(PetaMinat::dariPermintaan([])->rincian());
    }

    public function test_rincian_tidak_menghitung_wilayah_dan_profesi_anak(): void
    {
        $this->orang(['rentang_usia' => Survei::DI_BAWAH_18, 'kode_wilayah' => '33.02.27', 'profesi' => 'Pelajar'], [['pendidikan', 'pemula', true]]);
        $r = PetaMinat::dariPermintaan(['kategori' => 'pendidikan'])->rincian();
        $this->assertSame(1, $r['jumlah']);
        $this->assertSame([], $r['kecamatanBanyumas']);
        $this->assertSame([], $r['profesi']);
    }

    public function test_daftar_mengurutkan_prioritas_dulu_dan_menghitung_kehadiran(): void
    {
        $b = $this->orang(['nama' => 'Budi'], [['bisnis-umkm', 'menengah', false]]);
        $this->orang(['nama' => 'Zaki'], [['bisnis-umkm', 'menengah', true]]);
        $acara = $this->acara();
        PendaftaranAcara::create(['acara_id' => $acara->id, 'user_id' => $b->id, 'status' => PendaftaranAcara::TERDAFTAR, 'hadir_at' => now()]);

        $hal = PetaMinat::dariPermintaan(['kategori' => 'bisnis-umkm'])->daftar();
        $this->assertSame(['Zaki', 'Budi'], collect($hal->items())->pluck('nama')->all());
        $this->assertSame(1, $hal->getCollection()->firstWhere('id', $b->id)->jumlah_hadir);
        $this->assertArrayNotHasKey('email', $hal->items()[0]->getAttributes());
        $this->assertArrayNotHasKey('wa', $hal->items()[0]->getAttributes());
    }

    public function test_gambaran_pertumbuhan_dua_belas_bulan(): void
    {
        $this->orang(['created_at' => now()->subMonths(2)], []);
        $this->orang([], []);
        $g = PetaMinat::dariPermintaan(['kategori' => 'bisnis-umkm'])->gambaran();
        $this->assertSame(2, $g['total']);
        $this->assertCount(12, $g['pertumbuhan']);
        $this->assertSame(1, $g['pertumbuhan'][now()->format('Y-m')]);
        $this->assertSame(1, $g['pertumbuhan'][now()->subMonths(2)->format('Y-m')]);
        $this->assertSame(1, $g['baru30Hari']);
    }
}
