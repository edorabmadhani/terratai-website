<?php

namespace Tests\Feature;

use App\Models\FotoAcara;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\User;
use Database\Seeders\ProgramSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ProgramTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private function isian(array $timpa = []): array
    {
        return array_replace([
            'nama' => 'Terratai Akademi', 'ringkasan' => 'Kelas berseri untuk belajar AI dari pemula sampai lanjut.',
            'untuk_siapa' => 'Pemula sampai lanjut', 'bentuk' => 'Kelas berseri', 'hasil' => 'Sertifikat',
            'deskripsi' => "## Isi kelas\n\nPraktik tiap pekan.", 'ikon' => 'graduation-cap', 'ajakan' => 'acara', 'status' => 'berjalan', 'urutan' => 1,
        ], $timpa);
    }

    private function program(array $atribut = []): Program
    {
        $p = new Program($this->isian($atribut));
        $p->slug = $atribut['slug'] ?? 'terratai-akademi';
        $p->save();

        return $p;
    }

    public function test_pengurus_acara_membuat_mengubah_dan_menghapus_program(): void
    {
        $this->actingAs($this->anggota())->get(route('admin.program.index'))->assertForbidden();
        $this->actingAs($this->anggota())->post(route('admin.program.store'), $this->isian())->assertForbidden();

        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->get(route('admin.program.create'))->assertOk();
        $this->actingAs($pengurus)->post(route('admin.program.store'), $this->isian())->assertSessionHasNoErrors()->assertRedirect();
        $program = Program::firstOrFail();
        $this->assertSame('terratai-akademi', $program->slug);

        $this->actingAs($pengurus)->get(route('admin.program.edit', $program))->assertOk()->assertSee('Terratai Akademi');
        $this->actingAs($pengurus)->put(route('admin.program.update', $program), $this->isian(['nama' => 'Akademi Terratai']))->assertSessionHasNoErrors();
        $this->assertSame(['Akademi Terratai', 'terratai-akademi'], [$program->fresh()->nama, $program->fresh()->slug]);

        $acara = $this->acara(['program_id' => $program->id]);
        $this->actingAs($pengurus)->delete(route('admin.program.destroy', $program))->assertRedirect(route('admin.program.index'));
        $this->assertSoftDeleted($program);
        $this->assertNull($acara->fresh()->program_id, 'acara tetap ada, hanya lepas dari program');
        foreach (['program.buat', 'program.ubah', 'program.hapus'] as $aksi) {
            $this->assertDatabaseHas('log_audit', ['aksi' => $aksi]);
        }
    }

    public function test_isian_program_divalidasi(): void
    {
        $this->actingAs($this->anggota(User::PENGURUS))
            ->post(route('admin.program.store'), $this->isian(['nama' => '', 'ikon' => '../rahasia', 'status' => 'lain', 'ajakan' => 'x']))
            ->assertSessionHasErrors(['nama', 'ikon', 'status', 'ajakan']);
        $this->assertSame(0, Program::count());
    }

    public function test_halaman_publik_menyembunyikan_draf(): void
    {
        $this->program();
        $this->program(['nama' => 'Program Rahasia', 'slug' => 'program-rahasia', 'status' => 'draf']);
        $this->program(['nama' => 'Terratai Goes To', 'slug' => 'goes-to', 'status' => 'segera', 'ajakan' => 'kemitraan']);

        $this->get('/program')->assertOk()->assertSee('Terratai Akademi')->assertSee('Berjalan')->assertSee('Segera')->assertDontSee('Program Rahasia');
        $this->get('/program/program-rahasia')->assertNotFound();
        $this->get('/program/goes-to')->assertOk()->assertSee(route('kemitraan'), false);
        $this->get('/program/terratai-akademi')->assertOk()->assertSee('Isi kelas');
        $this->get('/')->assertSee('Terratai Akademi')->assertDontSee('Program Rahasia');
    }

    public function test_sitemap_memuat_program_tanpa_draf(): void
    {
        $this->program();
        $this->program(['nama' => 'Program Rahasia', 'slug' => 'program-rahasia', 'status' => 'draf']);
        Pengaturan::updateOrCreate(['kunci' => 'sembunyikan_dari_google'], ['nilai' => '0']);
        Cache::flush();
        $this->get('/sitemap-halaman.xml')->assertSee('/program/terratai-akademi', false)->assertDontSee('program-rahasia', false);
    }

    public function test_acara_terhubung_ke_program(): void
    {
        $program = $this->program();
        $draf = $this->program(['nama' => 'Program Rahasia', 'slug' => 'program-rahasia', 'status' => 'draf']);
        $acara = $this->acara(['judul' => 'Kelas Prompting Dasar', 'slug' => 'kelas-prompting']);
        $this->acara(['judul' => 'Acara Tanpa Program', 'slug' => 'tanpa-program']);
        $pengurus = $this->anggota(User::PENGURUS);
        $isian = collect($acara->only('judul', 'ringkasan', 'format', 'lokasi', 'harga', 'status', 'tautan_online'))->filter(fn ($v) => $v !== null)->all()
            + ['batas_bayar_jam' => 24, 'mulai_at' => $acara->mulai_at->format('Y-m-d\TH:i'), 'selesai_at' => $acara->selesai_at->format('Y-m-d\TH:i')];

        $this->actingAs($pengurus)->get(route('admin.acara.edit', $acara))->assertSee('Terratai Akademi');
        $this->actingAs($pengurus)->put(route('admin.acara.update', $acara), $isian + ['program_id' => $program->id])->assertSessionHasNoErrors();
        $this->assertSame($program->id, $acara->fresh()->program_id);
        $this->actingAs($pengurus)->put(route('admin.acara.update', $acara), $isian + ['program_id' => 9999])->assertSessionHasErrors('program_id');

        $this->get('/program/terratai-akademi')->assertSee('Kelas Prompting Dasar')->assertDontSee('Acara Tanpa Program');
        $this->get('/acara/kelas-prompting')->assertSee(route('program.show', 'terratai-akademi'), false);
        $acara->update(['program_id' => $draf->id]);
        $this->get('/acara/kelas-prompting')->assertDontSee('Program Rahasia');
    }

    public function test_halaman_program_menampilkan_acara_selesai_dan_fotonya(): void
    {
        $program = $this->program();
        $acara = $this->acara(['judul' => 'Kelas Lalu', 'slug' => 'kelas-lalu', 'program_id' => $program->id, 'mulai_at' => now()->subDays(3), 'selesai_at' => now()->subDays(3)->addHours(2)]);
        FotoAcara::create(['acara_id' => $acara->id, 'path' => '/foto/acara/x.webp', 'mini' => '/foto/acara/m-x.webp', 'lebar' => 800, 'tinggi' => 600]);
        $this->get('/program/terratai-akademi')->assertOk()->assertSee('Sudah terlaksana')->assertSee('/foto/acara/m-x.webp', false);
    }

    public function test_seeder_program_tidak_menimpa_isian_pengurus(): void
    {
        $this->seed(ProgramSeeder::class);
        $this->assertSame(4, Program::count());
        $this->assertSame(['segera'], Program::pluck('status')->unique()->all(), 'belum ada yang diklaim berjalan');
        Program::first()->update(['nama' => 'Diubah Pengurus']);
        $this->seed(ProgramSeeder::class);
        $this->assertSame(4, Program::count());
        $this->assertSame(1, Program::where('nama', 'Diubah Pengurus')->count());
    }
}
