<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\PetaIndonesia;
use App\Support\Survei;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ChapterTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private const TEGAL = '33.76'; // Kota Tegal

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Notification::fake();
    }

    private function isian(array $timpa = []): array
    {
        return array_replace([
            'kode_wilayah' => self::TEGAL, 'jumlah_peminat' => 12,
            'alasan' => 'Banyak pelaku UMKM di Tegal yang ingin belajar AI bersama.',
            'rencana' => 'Meetup perdana di kafe dekat alun-alun dengan tema konten produk.',
        ], $timpa);
    }

    private function ajukan(?User $u = null, array $timpa = []): Chapter
    {
        $u ??= $this->anggota(atribut: ['rentang_usia' => '25-34']);
        $this->actingAs($u)->post(route('chapter.ajukan'), $this->isian($timpa))->assertSessionHasNoErrors();

        return Chapter::latest('id')->firstOrFail();
    }

    public function test_formulir_hanya_untuk_anggota_berprofil_lengkap(): void
    {
        $this->get('/chapter')->assertOk()->assertDontSee('name="alasan"', false);
        $this->post(route('chapter.ajukan'), $this->isian())->assertRedirect(route('masuk'));
        $this->actingAs($this->anggota(atribut: ['rentang_usia' => '25-34']))->get('/chapter')->assertSee('name="alasan"', false);
        $this->assertSame(0, Chapter::count());
    }

    public function test_pengajuan_tersimpan_dan_pengurus_dikabari(): void
    {
        $admin = $this->anggota(User::ADMIN);
        $biasa = $this->anggota(User::PENGURUS);
        $c = $this->ajukan();
        $this->assertSame([Chapter::DIAJUKAN, self::TEGAL], [$c->status, $c->kode_wilayah]);
        Notification::assertSentTo($admin, Pemberitahuan::class);
        Notification::assertNotSentTo($biasa, Pemberitahuan::class);
        $this->assertDatabaseHas('log_audit', ['aksi' => 'chapter.ajukan']);
    }

    public function test_pengajuan_yang_ditolak_aturan(): void
    {
        $u = $this->anggota(atribut: ['rentang_usia' => '25-34']);
        $this->actingAs($u)->post(route('chapter.ajukan'), $this->isian(['kode_wilayah' => PetaIndonesia::KODE_PUSAT]))->assertSessionHasErrors('kode_wilayah');
        $this->actingAs($u)->post(route('chapter.ajukan'), $this->isian(['kode_wilayah' => '33']))->assertSessionHasErrors('kode_wilayah');
        $this->actingAs($u)->post(route('chapter.ajukan'), $this->isian(['kode_wilayah' => ['33.76']]))->assertSessionHasErrors('kode_wilayah');
        $this->actingAs($u)->post(route('chapter.ajukan'), $this->isian(['alasan' => 'pendek']))->assertSessionHasErrors('alasan');
        $anak = $this->anggota(atribut: ['rentang_usia' => Survei::DI_BAWAH_18]);
        $this->actingAs($anak)->post(route('chapter.ajukan'), $this->isian())->assertSessionHasErrors('kode_wilayah');
        $this->assertSame(0, Chapter::count());

        $this->ajukan($u);
        $this->actingAs($u)->post(route('chapter.ajukan'), $this->isian(['kode_wilayah' => '33.28']))->assertSessionHasErrors('kode_wilayah'); // satu pengajuan aktif
        $this->assertSame(1, Chapter::count());
    }

    public function test_keputusan_hanya_oleh_yang_berhak_dan_pengaju_dikabari(): void
    {
        $pengaju = $this->anggota(atribut: ['rentang_usia' => '25-34', 'nama' => 'Tono Pengaju']);
        $c = $this->ajukan($pengaju);
        $this->actingAs($this->anggota(User::PENGURUS))->patch(route('admin.chapter.putuskan', $c), ['status' => 'disetujui'])->assertForbidden();
        $this->assertSame(Chapter::DIAJUKAN, $c->fresh()->status);

        $admin = $this->anggota(User::ADMIN);
        $this->actingAs($admin)->get(route('admin.chapter.index'))->assertOk()->assertSee('Tono Pengaju');
        $this->actingAs($admin)->patch(route('admin.chapter.putuskan', $c), ['status' => 'ditolak'])->assertSessionHasErrors('pesan'); // tolak wajib beralasan
        $this->actingAs($admin)->patch(route('admin.chapter.putuskan', $c), ['status' => 'disetujui'])->assertSessionHasNoErrors();
        $this->assertSame(Chapter::DISETUJUI, $c->fresh()->status);
        $this->assertSame($admin->id, $c->fresh()->ditangani_oleh);
        Notification::assertSentTo($pengaju, Pemberitahuan::class);
        $this->assertDatabaseHas('log_audit', ['aksi' => 'chapter.disetujui']);
        // Keputusan yang sama dua kali tidak mengirim email lagi
        $this->actingAs($admin)->patch(route('admin.chapter.putuskan', $c), ['status' => 'disetujui'])->assertSessionHasErrors('status');
        Notification::assertSentToTimes($pengaju, Pemberitahuan::class, 1);
    }

    public function test_satu_chapter_aktif_per_daerah(): void
    {
        $a = $this->ajukan();
        $b = $this->ajukan();
        $admin = $this->anggota(User::ADMIN);
        $this->actingAs($admin)->patch(route('admin.chapter.putuskan', $a), ['status' => 'disetujui'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch(route('admin.chapter.putuskan', $b), ['status' => 'disetujui'])->assertSessionHasErrors('status');
        $this->actingAs($this->anggota(atribut: ['rentang_usia' => '25-34']))->post(route('chapter.ajukan'), $this->isian())->assertSessionHasErrors('kode_wilayah');

        // Dinonaktifkan → daerahnya terbuka lagi
        $this->actingAs($admin)->patch(route('admin.chapter.putuskan', $a), ['status' => 'nonaktif', 'pesan' => 'Tidak ada kegiatan enam bulan.'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch(route('admin.chapter.putuskan', $b), ['status' => 'disetujui'])->assertSessionHasNoErrors();
    }

    public function test_hanya_chapter_disetujui_yang_tampil_tanpa_nama_pengaju(): void
    {
        $c = $this->ajukan($this->anggota(atribut: ['rentang_usia' => '25-34', 'nama' => 'Tono Pengaju']));
        auth()->logout();
        $daftar = fn () => $this->get('/chapter')->assertOk()->viewData('daftarChapter')->pluck('kode_wilayah')->all();
        $this->assertSame([], $daftar());
        $c->forceFill(['status' => Chapter::DISETUJUI])->save();
        $this->assertSame([self::TEGAL], $daftar());
        $this->get('/chapter')->assertSee('Kota Tegal')->assertDontSee('Tono Pengaju')->assertDontSee($c->alasan);
    }

    public function test_peta_menandai_provinsi_yang_punya_chapter(): void
    {
        $tata = PetaIndonesia::tata(['33.02' => 5, '33.76' => 1], [self::TEGAL, '51.71']);
        $simpul = collect($tata['simpul'])->keyBy('kode');
        $this->assertCount(1, $simpul['33']['chapter']);
        $this->assertNull($simpul['33']['jumlah'], 'ambang privasi tetap berlaku');
        $this->assertCount(1, $simpul['51']['chapter'], 'chapter tampil walau belum ada anggota berdomisili di sana');
    }
}
