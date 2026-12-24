<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voting;
use App\Services\LayananVoting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VotingTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    /** @param array<string, mixed> $timpa */
    private function buat(array $timpa = []): Voting
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->post(route('admin.voting.store'), array_replace([
            'judul' => 'Topik meetup Desember',
            'deskripsi' => 'Pilih topik yang paling kamu mau.',
            'jenis' => 'satu',
            'opsi' => "Otomasi n8n\nAI untuk UMKM\nPrompting dasar",
            'tampil_hasil' => 'setelah_memilih',
            'mulai_at' => now()->subHour()->format('Y-m-d\TH:i'),
            'selesai_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'aksi' => 'terbit',
        ], $timpa))->assertRedirect()->assertSessionHasNoErrors();

        return Voting::latest('id')->firstOrFail();
    }

    public function test_pengurus_membuat_voting_dan_anggota_biasa_tidak_bisa(): void
    {
        $v = $this->buat();

        $this->assertSame(['Otomasi n8n', 'AI untuk UMKM', 'Prompting dasar'], $v->opsi->pluck('label')->all());
        $this->actingAs($this->anggota())->get(route('admin.voting.index'))->assertForbidden();
        $this->assertDatabaseHas('log_audit', ['aksi' => 'voting.buat']);
    }

    public function test_anggota_memilih_sekali_dan_pengurus_melihat_siapa_memilih_apa(): void
    {
        $v = $this->buat();
        $rina = $this->anggota(atribut: ['nama' => 'Rina Memilih']);
        $opsi = $v->opsi[1];

        $this->actingAs($rina)->get($v->url())->assertSee('Hasil terlihat setelah kamu memilih')->assertSee('Pengurus dapat melihat pilihanmu');
        $this->post(route('saya.voting.pilih', $v->slug), ['opsi' => [$opsi->id]])->assertRedirect($v->url());
        $this->post(route('saya.voting.pilih', $v->slug), ['opsi' => [$v->opsi[0]->id]])->assertSessionHasErrors(['opsi' => 'Kamu sudah memilih di voting ini.']);

        $this->assertSame([0, 1, 0], $v->opsi()->pluck('jumlah')->all());
        $this->get($v->url())->assertSee('Pilihanmu')->assertSee('1 anggota sudah memilih');
        $this->actingAs($this->anggota(User::PENGURUS))->get(route('admin.voting.edit', $v))->assertSee('Rina Memilih')
            ->assertSeeInOrder(['AI untuk UMKM', 'Rina Memilih'], false);
    }

    public function test_voting_rahasia_tidak_menyimpan_siapa_memilih_apa(): void
    {
        $v = $this->buat(['rahasia' => '1']);
        $rina = $this->anggota(atribut: ['nama' => 'Rina Rahasia']);

        $this->actingAs($rina)->get($v->url())->assertSee('Voting rahasia');
        $this->post(route('saya.voting.pilih', $v->slug), ['opsi' => [$v->opsi[2]->id]])->assertRedirect();

        $this->assertSame(0, DB::table('voting_suara')->count(), 'tidak ada baris siapa-memilih-apa');
        $this->assertSame(1, $v->opsi()->where('id', $v->opsi[2]->id)->value('jumlah'));
        $this->assertTrue($v->sudahMemilih($rina));
        $this->actingAs($this->anggota(User::PENGURUS))->get(route('admin.voting.edit', $v))
            ->assertSee('Daftar yang sudah memilih (1)')->assertSee('sistem tidak menyimpan siapa memilih apa');
    }

    public function test_pilihan_banyak_dibatasi_dan_opsi_voting_lain_ditolak(): void
    {
        $v = $this->buat(['jenis' => 'banyak', 'maks_pilihan' => 2]);
        $lain = $this->buat(['judul' => 'Voting lain sama sekali']);
        $u = $this->anggota();

        $this->actingAs($u)->post(route('saya.voting.pilih', $v->slug), ['opsi' => $v->opsi->pluck('id')->all()])
            ->assertSessionHasErrors(['opsi' => 'Pilih 1 sampai 2 jawaban.']);
        $this->post(route('saya.voting.pilih', $v->slug), ['opsi' => [$v->opsi[0]->id, $lain->opsi[0]->id]])->assertSessionHasErrors('opsi');
        $this->post(route('saya.voting.pilih', $v->slug), ['opsi' => [$v->opsi[0]->id, $v->opsi[2]->id]])->assertSessionHasNoErrors();

        $this->assertSame([1, 0, 1], $v->opsi()->pluck('jumlah')->all());
        $this->assertSame([0, 0, 0], $lain->opsi()->pluck('jumlah')->all());
    }

    public function test_hasil_hanya_untuk_anggota_dan_sesuai_pengaturan(): void
    {
        $v = $this->buat(['tampil_hasil' => 'setelah_selesai']);
        $this->app['auth']->forgetGuards(); // keluar dari sesi pengurus pembuat voting

        $this->get($v->url())->assertRedirect(route('masuk'));
        $belumLengkap = User::factory()->create();
        $this->actingAs($belumLengkap)->get($v->url())->assertRedirect(route('saya.profil.awal'));

        $u = $this->anggota();
        $this->actingAs($u)->post(route('saya.voting.pilih', $v->slug), ['opsi' => [$v->opsi[0]->id]]);
        $this->get($v->url())->assertSee('Hasil terlihat setelah voting ditutup')->assertDontSee('1 · 100%');

        $this->actingAs($this->anggota(User::PENGURUS))->patch(route('admin.voting.tutup', $v))->assertRedirect();
        $this->actingAs($u)->get($v->url())->assertSee('1 · 100%');
        $this->post(route('saya.voting.pilih', $v->slug), ['opsi' => [$v->opsi[1]->id]])->assertSessionHasErrors(['opsi' => 'Voting ini sudah ditutup atau belum dibuka.']);
    }

    public function test_draf_tidak_terlihat_dan_jawaban_terkunci_setelah_ada_suara(): void
    {
        $draf = $this->buat(['aksi' => 'draf', 'judul' => 'Masih draf saja']);
        $u = $this->anggota();
        $this->actingAs($u)->get($draf->url())->assertNotFound();
        $this->get(route('saya.voting.index'))->assertDontSee('Masih draf saja');

        $v = $this->buat();
        $this->actingAs($u)->post(route('saya.voting.pilih', $v->slug), ['opsi' => [$v->opsi[0]->id]]);
        $this->actingAs($this->anggota(User::PENGURUS))->put(route('admin.voting.update', $v), [
            'judul' => 'Judul diperbaiki', 'opsi' => "Ganti semua\nJawaban baru", 'tampil_hasil' => 'langsung',
            'selesai_at' => now()->addDays(5)->format('Y-m-d\TH:i'), 'aksi' => 'terbit',
        ])->assertSessionHasNoErrors();

        $v->refresh();
        $this->assertSame('Judul diperbaiki', $v->judul);
        $this->assertSame(['Otomasi n8n', 'AI untuk UMKM', 'Prompting dasar'], $v->opsi()->pluck('label')->all(), 'jawaban tidak berubah');
        $this->assertSame(1, (int) $v->opsi()->sum('jumlah')); // MySQL mengembalikan SUM sebagai string desimal
    }

    public function test_suara_yang_masuk_saat_pengurus_menyimpan_tidak_merusak_jawaban(): void
    {
        $v = $this->buat();
        $u = $this->anggota();
        $pengurus = $this->anggota(User::PENGURUS);
        $opsiId = $v->opsi[1]->id;
        $sekali = false;
        // Tiru balapan: anggota memilih tepat setelah pengurus mengecek "sudah ada suara?", sebelum transaksi simpan
        DB::listen(function ($q) use (&$sekali, $v, $u, $opsiId) {
            if (! $sekali && str_contains($q->sql, 'exists') && str_contains($q->sql, 'voting_pemilih')) {
                $sekali = true;
                app(LayananVoting::class)->pilih($v, $u, [$opsiId]);
            }
        });

        $this->actingAs($pengurus)->put(route('admin.voting.update', $v), [
            'judul' => 'Judul diperbaiki', 'jenis' => 'satu', 'opsi' => "Ganti semua\nJawaban baru", 'tampil_hasil' => 'langsung',
            'mulai_at' => now()->subHour()->format('Y-m-d\TH:i'), 'selesai_at' => now()->addDays(5)->format('Y-m-d\TH:i'), 'aksi' => 'terbit',
        ])->assertSessionHasErrors('opsi');

        $this->assertTrue($sekali, 'balapan benar-benar terjadi');
        $v->refresh();
        $this->assertSame('Topik meetup Desember', $v->judul, 'simpanan pengurus dibatalkan seluruhnya');
        $this->assertSame(['Otomasi n8n', 'AI untuk UMKM', 'Prompting dasar'], $v->opsi()->pluck('label')->all());
        $this->assertSame([0, 1, 0], $v->opsi()->pluck('jumlah')->all());
        $this->assertSame(1, DB::table('voting_suara')->where('opsi_id', $opsiId)->count());
    }

    public function test_dasbor_mengajak_memilih_voting_yang_belum_dipilih(): void
    {
        $v = $this->buat();
        $u = $this->anggota();

        $this->actingAs($u)->get(route('saya.dasbor'))->assertSee('Voting: Topik meetup Desember');
        $this->post(route('saya.voting.pilih', $v->slug), ['opsi' => [$v->opsi[0]->id]]);
        $this->get(route('saya.dasbor'))->assertDontSee('Voting: Topik meetup Desember');
    }

    public function test_validasi_form_voting(): void
    {
        $this->actingAs($this->anggota(User::PENGURUS))->post(route('admin.voting.store'), [
            'judul' => 'Satu pilihan saja', 'jenis' => 'banyak', 'maks_pilihan' => 5, 'opsi' => "Cuma satu\ncuma satu",
            'tampil_hasil' => 'langsung', 'mulai_at' => now()->format('Y-m-d\TH:i'), 'selesai_at' => now()->subDay()->format('Y-m-d\TH:i'), 'aksi' => 'terbit',
        ])->assertSessionHasErrors(['opsi.1.label', 'selesai_at']);
        $this->assertSame(0, Voting::count());
    }
}
