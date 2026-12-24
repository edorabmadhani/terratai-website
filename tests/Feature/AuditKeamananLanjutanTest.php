<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voting;
use App\Services\LayananVoting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Audit keamanan 19 Nov 2026: voting, hapus akun, batas endpoint publik. */
class AuditKeamananLanjutanTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private function voting(): Voting
    {
        $v = new Voting(['judul' => 'Topik meetup', 'jenis' => 'satu', 'tampil_hasil' => 'langsung', 'mulai_at' => now()->subHour(), 'selesai_at' => now()->addDay()]);
        $v->forceFill(['slug' => 'topik-meetup', 'status' => Voting::TERBIT])->save();
        $v->opsi()->create(['label' => 'A', 'urutan' => 0]);
        $v->opsi()->create(['label' => 'B', 'urutan' => 1]);

        return $v->load('opsi');
    }

    public function test_hapus_akun_menghapus_pilihan_voting_tapi_jumlah_suara_tetap(): void
    {
        $v = $this->voting();
        $u = $this->anggota(atribut: ['email' => 'pergi@contoh.test']);
        app(LayananVoting::class)->pilih($v, $u, [$v->opsi[1]->id]);

        $this->actingAs($u)->delete(route('saya.hapus.proses'), ['konfirmasi' => 'pergi@contoh.test'])->assertRedirect(route('beranda'));

        $this->assertSame(0, DB::table('voting_suara')->where('user_id', $u->id)->count());
        $this->assertSame(0, DB::table('voting_pemilih')->where('user_id', $u->id)->count());
        $this->assertSame(1, $v->opsi()->where('label', 'B')->value('jumlah'), 'jumlah suara anonim tetap');
    }

    public function test_aturan_waktu_voting_tidak_bisa_disisipi_input(): void
    {
        $this->actingAs($this->anggota(User::PENGURUS))->post(route('admin.voting.store'), [
            'judul' => 'Voting sisipan aturan', 'jenis' => 'satu', 'opsi' => "Satu\nDua", 'tampil_hasil' => 'langsung',
            'mulai_at' => '2026-12-01 10:00|required', 'selesai_at' => '2026-12-02 10:00', 'aksi' => 'draf',
        ])->assertSessionHasErrors('mulai_at');
        $this->assertSame(0, Voting::count());
    }

    public function test_endpoint_publik_berat_dibatasi_frekuensinya(): void
    {
        foreach (['/sitemap.xml', '/llms.txt', '/wilayah/cari.json?q=purwo'] as $url) {
            $kode = collect(range(1, 61))->map(fn () => $this->get($url)->getStatusCode())->last();
            $this->assertSame(429, $kode, $url.' harus dibatasi');
        }
    }
}
